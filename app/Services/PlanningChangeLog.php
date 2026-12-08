<?php

namespace App\Services;

use App\Models\Planning;
use App\Models\PlanningChange;
use App\Models\PlanningLine;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PlanningChangeLog
{
    public static function write(Planning $planning, array $entries): void
    {
        if ($entries === []) {
            return;
        }

        $user = auth()->user();
        $batch = (string) Str::uuid();
        $now = now();
        $rows = [];

        foreach ($entries as $entry) {
            $rows[] = [
                'planning_id' => $planning->id,
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'batch' => $batch,
                'subject' => $entry['subject'],
                'field' => $entry['field'],
                'from_value' => $entry['from'],
                'to_value' => $entry['to'],
                'created_at' => $now,
            ];
        }

        PlanningChange::query()->insert($rows);
    }

    public static function entries(Planning $planning, Request $request, array $manpower, Collection $people): array
    {
        $entries = [];
        $notes = trim((string) $request->input('notes', ''));
        $notes = $notes === '' ? null : $notes;
        $previousNotes = $planning->notes === null || trim((string) $planning->notes) === ''
            ? null
            : trim((string) $planning->notes);

        if ($previousNotes !== $notes) {
            $entries[] = [
                'subject' => 'Planning',
                'field' => 'Notes',
                'from' => $previousNotes,
                'to' => $notes,
            ];
        }

        $lines = $planning->lines()->with('vendor')->get()->keyBy('id');
        $posted = $request->input('lines', []);
        $vendorIds = $lines->pluck('vendor_id');

        foreach ($posted as $row) {
            if (is_array($row) && ($row['vendor_id'] ?? null) !== null && $row['vendor_id'] !== '') {
                $vendorIds->push((int) $row['vendor_id']);
            }
        }

        $vendors = Vendor::query()
            ->whereIn('id', $vendorIds->filter()->unique()->values())
            ->pluck('name', 'id');

        foreach ($posted as $id => $row) {
            if (!is_array($row)) {
                continue;
            }

            $line = $lines->get((int) $id);

            if (!$line || $line->removed) {
                continue;
            }

            $subject = self::lineSubject($line);
            $nextVendor = ($row['vendor_id'] ?? null) === null || $row['vendor_id'] === ''
                ? null
                : (int) $row['vendor_id'];
            $currentVendor = $line->vendor_id === null ? null : (int) $line->vendor_id;

            if ($currentVendor !== $nextVendor) {
                $entries[] = [
                    'subject' => $subject,
                    'field' => 'Vendor',
                    'from' => self::vendorName($currentVendor, $line->vendor?->name, $vendors),
                    'to' => self::vendorName($nextVendor, null, $vendors),
                ];
            }

            $nextRate = self::blankToNull($row['agreed_rate'] ?? null);
            $currentRate = self::blankToNull($line->agreed_rate);

            if (!self::sameNumber($currentRate, $nextRate)) {
                $entries[] = [
                    'subject' => $subject,
                    'field' => 'Agreed rate',
                    'from' => self::money($currentRate),
                    'to' => self::money($nextRate),
                ];
            }

            $nextGst = self::blankToNull($row['gst_rate'] ?? null) ?? '0';
            $currentGst = self::blankToNull($line->gst_rate) ?? '0';

            if (!self::sameNumber($currentGst, $nextGst)) {
                $entries[] = [
                    'subject' => $subject,
                    'field' => 'GST %',
                    'from' => self::number($currentGst),
                    'to' => self::number($nextGst),
                ];
            }
        }

        $currentPeople = [];

        foreach ($planning->manpower()->with('user')->get() as $row) {
            $currentPeople[$row->user_id.'|'.$row->role] = $row;
        }

        $nextPeople = [];

        foreach ($manpower as $row) {
            $nextPeople[$row['user_id'].'|'.$row['role']] = $row;
        }

        foreach ($nextPeople as $key => $row) {
            $person = $people->get($row['user_id']);
            $name = $person?->name ?? 'Person';
            $role = $row['role'] === 'driver' ? 'Driver' : 'Labour';

            if (!isset($currentPeople[$key])) {
                $entries[] = [
                    'subject' => $name,
                    'field' => 'Manpower',
                    'from' => null,
                    'to' => self::roster($role, $row['days'], $row['rate']),
                ];
                continue;
            }

            $current = $currentPeople[$key];

            if (!self::sameNumber($current->days, $row['days'])) {
                $entries[] = [
                    'subject' => $name.' ('.$role.')',
                    'field' => 'Days',
                    'from' => self::number($current->days),
                    'to' => self::number($row['days']),
                ];
            }

            if (!self::sameNumber($current->rate, $row['rate'])) {
                $entries[] = [
                    'subject' => $name.' ('.$role.')',
                    'field' => 'Daily rate',
                    'from' => self::money($current->rate),
                    'to' => self::money($row['rate']),
                ];
            }
        }

        foreach ($currentPeople as $key => $current) {
            if (isset($nextPeople[$key])) {
                continue;
            }

            $role = $current->role === 'driver' ? 'Driver' : 'Labour';
            $entries[] = [
                'subject' => $current->user?->name ?? 'Person',
                'field' => 'Manpower',
                'from' => self::roster($role, $current->days, $current->rate),
                'to' => 'Removed',
            ];
        }

        return $entries;
    }

    public static function status(string $from, string $to): array
    {
        return [[
            'subject' => 'Planning',
            'field' => 'Status',
            'from' => $from,
            'to' => $to,
        ]];
    }

    private static function lineSubject(PlanningLine $line): string
    {
        $name = trim((string) $line->item_name);
        $name = $name !== '' ? $name : 'Item';
        $size = trim((string) $line->size);

        if ($size !== '') {
            $name .= ' ('.$size.')';
        }

        $category = trim((string) $line->category_name);

        return $category !== '' ? $category.' · '.$name : $name;
    }

    private static function vendorName(?int $id, ?string $known, Collection $vendors): ?string
    {
        if ($id === null) {
            return null;
        }

        if ($known !== null && $known !== '') {
            return $known;
        }

        $name = $vendors->get($id) ?? $vendors->get((string) $id);

        return $name !== null && $name !== '' ? $name : 'Vendor';
    }

    private static function roster(string $role, mixed $days, mixed $rate): string
    {
        $parts = [$role];
        $dayText = self::number($days);
        $rateText = self::money($rate);

        if ($dayText !== null) {
            $parts[] = $dayText.' days';
        }

        if ($rateText !== null) {
            $parts[] = '₹'.$rateText;
        }

        return implode(', ', $parts);
    }

    private static function blankToNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private static function sameNumber(mixed $left, mixed $right): bool
    {
        $left = self::blankToNull($left);
        $right = self::blankToNull($right);

        if ($left === null && $right === null) {
            return true;
        }

        if ($left === null || $right === null) {
            return false;
        }

        return abs((float) $left - (float) $right) < 0.0001;
    }

    private static function number(mixed $value): ?string
    {
        $value = self::blankToNull($value);

        if ($value === null) {
            return null;
        }

        $number = (float) $value;

        if (abs($number - round($number)) < 0.00001) {
            return (string) (int) round($number);
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }

    private static function money(mixed $value): ?string
    {
        $value = self::blankToNull($value);

        if ($value === null) {
            return null;
        }

        return number_format((float) $value, 2, '.', ',');
    }
}
