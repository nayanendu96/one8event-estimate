<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\EstimateCategory;
use App\Models\Vendor;
use App\Support\GoogleLogin;
use App\Support\GoogleServiceAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GlobalVendorSheetSync
{
    public function sync(): array
    {
        $started = now('Asia/Kolkata');

        try {
            $rows = $this->fetchRows();
            $result = $this->upsertRows($rows);
            $summary = sprintf(
                '%s · %d created · %d updated · %d skipped',
                $started->format('d M Y H:i'),
                $result['created'],
                $result['updated'],
                $result['skipped']
            );
            AppSetting::write('vendors.sheet_last_sync', $summary);
            AppSetting::write('vendors.sheet_last_error', null);

            return $result + ['status' => $summary, 'ok' => true];
        } catch (Throwable $e) {
            AppSetting::write('vendors.sheet_last_error', $e->getMessage());
            AppSetting::write(
                'vendors.sheet_last_sync',
                'Failed '.$started->format('d M Y H:i').' · '.$e->getMessage()
            );

            throw $e;
        }
    }

    private function fetchRows(): array
    {
        if (is_file(GoogleServiceAccount::credentialsPath())) {
            return $this->rowsFromMatrix($this->fetchViaServiceAccount());
        }

        if (GoogleLogin::hasSheetsToken()) {
            return $this->rowsFromMatrix($this->fetchViaUserOAuth());
        }

        $publishUrl = trim((string) AppSetting::read('vendors.sheet_csv_url', ''));

        if ($publishUrl !== '') {
            return $this->rowsFromMatrix($this->fetchCsvFromUrl($publishUrl));
        }

        return $this->rowsFromMatrix($this->fetchViaCsvExport());
    }

    private function fetchViaServiceAccount(): array
    {
        $token = GoogleServiceAccount::accessToken([
            'https://www.googleapis.com/auth/spreadsheets.readonly',
        ]);
        $spreadsheetId = rawurlencode(GoogleServiceAccount::spreadsheetId());
        $range = rawurlencode(GoogleServiceAccount::sheetTitle().'!A:J');
        $url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}";
        $response = Http::withToken($token)->get($url);

        if (!$response->successful()) {
            throw new RuntimeException('Sheets API failed: '.$response->body());
        }

        $values = $response->json('values');

        return is_array($values) ? $values : [];
    }

    private function fetchViaUserOAuth(): array
    {
        $token = GoogleLogin::sheetsAccessToken();
        $spreadsheetId = rawurlencode(GoogleServiceAccount::spreadsheetId());
        $range = rawurlencode(GoogleServiceAccount::sheetTitle().'!A:J');
        $url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}";
        $response = Http::withToken($token)->get($url);

        if (!$response->successful()) {
            throw new RuntimeException('Sheets API failed: '.$response->body());
        }

        $values = $response->json('values');

        return is_array($values) ? $values : [];
    }

    private function fetchViaCsvExport(): array
    {
        $spreadsheetId = GoogleServiceAccount::spreadsheetId();
        $gid = (string) AppSetting::read('vendors.sheet_gid', '1877015900');
        $url = "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/export?format=csv&gid={$gid}";

        return $this->fetchCsvFromUrl($url);
    }

    private function fetchCsvFromUrl(string $url): array
    {
        $response = Http::withHeaders([
            'User-Agent' => 'estimate-laravel-vendor-sync',
        ])->get($url);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Could not download the Google Sheet. Add storage/app/google-service-account.json, set vendors.sheet_csv_url, or share the sheet as Anyone with the link → Viewer.'
            );
        }

        $body = ltrim($response->body());

        if (str_starts_with($body, '<!DOCTYPE') || str_starts_with($body, '<html')) {
            throw new RuntimeException(
                'Google Sheet download returned a login page. Add a service account key, publish a CSV URL into vendors.sheet_csv_url, or share as Anyone with the link → Viewer.'
            );
        }

        return $this->parseCsv($body);
    }

    public function syncFromCsv(string $csv): array
    {
        $started = now('Asia/Kolkata');

        try {
            $result = $this->upsertRows($this->rowsFromMatrix($this->parseCsv($csv)));
            $summary = sprintf(
                '%s · %d created · %d updated · %d skipped',
                $started->format('d M Y H:i'),
                $result['created'],
                $result['updated'],
                $result['skipped']
            );
            AppSetting::write('vendors.sheet_last_sync', $summary);
            AppSetting::write('vendors.sheet_last_error', null);

            return $result + ['status' => $summary, 'ok' => true];
        } catch (Throwable $e) {
            AppSetting::write('vendors.sheet_last_error', $e->getMessage());
            throw $e;
        }
    }

    private function parseCsv(string $body): array
    {
        $matrix = [];
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $body);
        rewind($stream);

        while (($cols = fgetcsv($stream)) !== false) {
            $matrix[] = array_map(fn ($value) => trim((string) $value), $cols);
        }

        fclose($stream);

        return $matrix;
    }

    private function rowsFromMatrix(array $values): array
    {
        if ($values === []) {
            return [];
        }

        $headers = array_map(fn ($header) => $this->normalizeHeader((string) $header), $values[0]);
        $rows = [];

        for ($i = 1; $i < count($values); $i++) {
            $row = [];

            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $row[$header] = isset($values[$i][$index]) ? trim((string) $values[$i][$index]) : '';
            }

            if ($row !== []) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function upsertRows(array $rows): array
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $phone = $this->value($row, [
                'phone number',
                'phone',
            ]);
            $phoneKey = Vendor::normalizePhoneKey($phone);

            if ($phoneKey === null) {
                $skipped++;
                continue;
            }

            $company = $this->value($row, ['company name']);
            $person = $this->value($row, ['your name', 'name']);
            $name = $company !== '' ? $company : $person;

            if ($name === '') {
                $skipped++;
                continue;
            }

            $categoryName = $this->value($row, [
                'which category does your business belong to',
                'category',
            ]);
            $categoryId = $this->categoryId($categoryName !== '' ? $categoryName : 'GLOBAL');
            $rate = $this->parseRate($this->value($row, [
                'what is the starting price range for your products or services',
                'starting price',
            ]));
            $note = $this->buildNote($row);
            $vendor = Vendor::query()->where('sheet_phone_key', $phoneKey)->first();
            $isNew = !$vendor;

            if (!$vendor) {
                $vendor = new Vendor();
                $vendor->short_name = $this->uniqueShortName($name);
                $vendor->is_global = true;
                $vendor->sheet_phone_key = $phoneKey;
            } elseif (!$vendor->is_global) {
                // Never overwrite a local portal vendor that happens to share a phone.
                $skipped++;
                continue;
            }

            $vendor->fill([
                'name' => $name,
                'category_id' => $categoryId,
                'phone' => $phone !== '' ? $phone : $phoneKey,
                'contact_name' => $person !== '' ? $person : null,
                'contact_phone' => $phone !== '' ? $phone : $phoneKey,
                'rate_price' => $rate,
                'rate_unit' => $rate !== null ? 'event' : null,
                'note' => $note,
                'is_global' => true,
                'sheet_phone_key' => $phoneKey,
            ]);
            $vendor->save();

            if ($isNew) {
                $created++;
            } else {
                $updated++;
            }
        }

        return compact('created', 'updated', 'skipped');
    }

    private function categoryId(string $name): int
    {
        $normalized = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $name) ?? $name));

        $existing = EstimateCategory::query()
            ->whereRaw('UPPER(name) = ?', [$normalized])
            ->first();

        if ($existing) {
            return (int) $existing->id;
        }

        $created = EstimateCategory::query()->create(['name' => $normalized]);

        return (int) $created->id;
    }

    private function uniqueShortName(string $name): string
    {
        $base = Str::upper(Str::slug($name, ''));
        $base = substr(preg_replace('/[^A-Z0-9]/', '', $base) ?? '', 0, 20) ?: 'VENDOR';
        $candidate = $base;
        $suffix = 2;

        while (Vendor::query()->where('short_name', $candidate)->exists()) {
            $tail = (string) $suffix;
            $candidate = substr($base, 0, max(1, 20 - strlen($tail))).$tail;
            $suffix++;
        }

        return $candidate;
    }

    private function parseRate(string $value): ?float
    {
        if ($value === '') {
            return null;
        }

        if (!preg_match('/(\d+(?:\.\d+)?)/', $value, $matches)) {
            return null;
        }

        return round((float) $matches[1], 2);
    }

    private function buildNote(array $row): ?string
    {
        $parts = [];
        $city = $this->value($row, ['in which city is your business located', 'city']);
        $type = $this->value($row, ['what type of business do you operate', 'business type']);
        $extra = $this->value($row, [
            'any additional information you would like to share',
            'additional information',
        ]);
        $photos = $this->value($row, [
            'upload photos of your products or services',
            'photos',
        ]);
        $timestamp = $this->value($row, ['timestamp']);

        if ($city !== '') {
            $parts[] = 'City: '.$city;
        }

        if ($type !== '') {
            $parts[] = 'Type: '.$type;
        }

        if ($extra !== '') {
            $parts[] = $extra;
        }

        if ($photos !== '') {
            $parts[] = 'Photos: '.$photos;
        }

        if ($timestamp !== '') {
            $parts[] = 'Form: '.$timestamp;
        }

        $note = trim(implode("\n", $parts));

        return $note === '' ? null : mb_substr($note, 0, 2000);
    }

    private function value(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            $needle = $this->normalizeHeader($key);

            foreach ($row as $header => $value) {
                if ($this->normalizeHeader((string) $header) === $needle) {
                    return trim((string) $value);
                }
            }
        }

        return '';
    }

    private function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $header) ?? $header;

        return trim(preg_replace('/\s+/', ' ', $header) ?? $header);
    }
}
