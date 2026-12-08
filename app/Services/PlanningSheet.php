<?php

namespace App\Services;

use App\Models\EstimateCategory;
use App\Models\Planning;
use App\Models\PlanningLine;

class PlanningSheet
{
    public static function agreedAmount(mixed $unit, mixed $qty, mixed $rate): float
    {
        self::loadCostRules();

        if ($rate === null || trim((string) $rate) === '') {
            return 0.0;
        }

        return round(estimate_calculate_line_amount($unit, $qty, $rate), 2);
    }

    public static function gstAmount(float $amount, mixed $rate): float
    {
        $percent = ($rate === null || $rate === '') ? 0.0 : (float) $rate;

        return round($amount * $percent / 100, 2);
    }

    public static function wage(mixed $days, mixed $rate): float
    {
        if ($days === null || $days === '' || $rate === null || $rate === '') {
            return 0.0;
        }

        return round((float) $days * (float) $rate, 2);
    }

    public static function applyCost(PlanningLine $line): void
    {
        $amount = self::agreedAmount($line->unit, $line->qty, $line->agreed_rate);
        $line->amount = $amount;
        $line->gst_amount = self::gstAmount($amount, $line->gst_rate);
    }

    public static function sync(Planning $planning, array $estimateData, string $companyName): void
    {
        self::loadQuotationRules();

        $estimateData = self::withB2vRates($estimateData);
        $categories = EstimateCategory::query()->pluck('name', 'id');
        $seen = [];
        $sort = 0;

        foreach ($estimateData['groups'] ?? [] as $groupIndex => $group) {
            if (!is_array($group)) {
                continue;
            }

            $categoryId = (int) ($group['categoryId'] ?? 0);
            $items = is_array($group['items'] ?? null) ? $group['items'] : [];

            foreach ($items as $itemIndex => $item) {
                if (!is_array($item) || self::itemIsBlank($item)) {
                    continue;
                }

                $rowId = self::rowId($item, (int) $groupIndex, (int) $itemIndex, $seen);
                $seen[$rowId] = true;
                $line = PlanningLine::query()->firstOrNew([
                    'planning_id' => $planning->id,
                    'row_id' => $rowId,
                ]);
                $isNew = !$line->exists;
                $b2v = self::rateOrNull($item['b2vRate'] ?? null);
                $client = self::rateOrNull($item['rate'] ?? null);

                $line->category_id = $categoryId > 0 ? $categoryId : null;
                $line->sort = $sort;
                $line->item_name = self::text($item['name'] ?? '');
                $line->description = self::text($item['description'] ?? '');
                $line->size = self::clip($item['size'] ?? '', 255);
                $line->unit = self::clip($item['unit'] ?? '', 64);
                $line->qty = self::clip($item['qty'] ?? '', 64);
                $line->client_rate = $client;
                $line->b2v_rate = $b2v;
                $line->removed = false;

                if ($categoryId > 0 && $categories->has($categoryId)) {
                    $line->category_name = (string) $categories[$categoryId];
                } elseif ($isNew) {
                    $line->category_name = '';
                }

                if ($isNew) {
                    $line->vendor_id = null;
                    $line->agreed_rate = $b2v;
                    $line->gst_rate = 0;
                }

                self::applyCost($line);
                $line->save();
                $sort++;
            }
        }

        $removed = PlanningLine::query()->where('planning_id', $planning->id);

        if ($seen !== []) {
            $removed->whereNotIn('row_id', array_keys($seen));
        }

        $removed->update(['removed' => true]);

        $header = is_array($estimateData['header'] ?? null) ? $estimateData['header'] : [];
        $company = trim((string) ($header['companyName'] ?? ''));
        $event = estimate_parse_event_date_ymd($header['eventDate'] ?? '');

        $planning->company_name = $company !== '' ? $company : ($companyName !== '' ? $companyName : null);
        $planning->event_date = $event !== '' ? $event : null;
        $planning->save();
    }

    public static function listFigures(Planning $planning): array
    {
        $lines = $planning->lines->where('removed', false);
        $cost = round($lines->sum(fn (PlanningLine $line) => (float) $line->amount), 2);
        $gst = round($lines->sum(fn (PlanningLine $line) => (float) $line->gst_amount), 2);
        $advances = round($planning->advances->where('party_type', 'vendor')->sum(fn ($advance) => (float) $advance->amount), 2);
        $vendorsAssigned = $lines->isNotEmpty() && $lines->every(fn (PlanningLine $line) => $line->vendor_id !== null);
        $markedComplete = (bool) $planning->marked_complete;

        return [
            'vendor_cost' => $cost,
            'advances' => $advances,
            'balance' => round($cost + $gst - $advances, 2),
            'vendors_assigned' => $vendorsAssigned,
            'marked_complete' => $markedComplete,
            'planned' => $markedComplete || $vendorsAssigned,
        ];
    }

    public static function summarize(Planning $planning, array $estimateData, bool $showClient): array
    {
        self::loadQuotationRules();

        $subTotal = max(0.0, estimate_calculate_estimate_total($estimateData) - estimate_parse_amount($estimateData['discount'] ?? '0'));
        $clientGst = round($subTotal * ESTIMATE_GST_RATE);
        $vendors = [];

        foreach ($planning->lines as $line) {
            if ($line->removed) {
                continue;
            }

            $key = $line->vendor_id ? 'v'.$line->vendor_id : 'none';
            $vendors[$key] ??= self::vendorBucket(
                $line->vendor?->name ?? 'Not assigned',
                $line->vendor?->credit_days
            );
            $vendors[$key]['taxable'] += (float) $line->amount;
            $vendors[$key]['gst'] += (float) $line->gst_amount;
        }

        $people = [];

        foreach ($planning->manpower as $member) {
            $key = (string) $member->user_id;
            $people[$key] ??= [
                'name' => $member->user?->name ?? 'Person',
                'roles' => [],
                'wage' => 0.0,
                'advances' => 0.0,
            ];
            $people[$key]['roles'][$member->role] = $member->role === 'driver' ? 'Driver' : 'Labour';
            $people[$key]['wage'] += self::wage($member->days, $member->rate);
        }

        foreach ($planning->advances as $advance) {
            if ($advance->party_type === 'vendor') {
                $key = $advance->vendor_id ? 'v'.$advance->vendor_id : 'none';
                $vendors[$key] ??= self::vendorBucket($advance->vendor?->name ?? 'Vendor', $advance->vendor?->credit_days);
                $vendors[$key]['advances'] += (float) $advance->amount;
                continue;
            }

            if (!$advance->user_id) {
                continue;
            }

            $key = (string) $advance->user_id;
            $people[$key] ??= [
                'name' => $advance->user?->name ?? 'Person',
                'roles' => [],
                'wage' => 0.0,
                'advances' => 0.0,
            ];
            $people[$key]['advances'] += (float) $advance->amount;
        }

        $vendorRows = [];

        foreach ($vendors as $bucket) {
            $taxable = round($bucket['taxable'], 2);
            $gst = round($bucket['gst'], 2);
            $gross = round($taxable + $gst, 2);
            $advances = round($bucket['advances'], 2);
            $vendorRows[] = [
                'name' => $bucket['name'],
                'credit_days' => $bucket['credit_days'],
                'due' => self::dueDate($planning, $bucket['credit_days']),
                'taxable' => $taxable,
                'gst' => $gst,
                'gross' => $gross,
                'advances' => $advances,
                'balance' => round($gross - $advances, 2),
                'assigned' => $bucket['name'] !== 'Not assigned',
            ];
        }

        usort($vendorRows, function (array $a, array $b): int {
            if ($a['assigned'] !== $b['assigned']) {
                return $a['assigned'] ? -1 : 1;
            }

            return strcasecmp($a['name'], $b['name']);
        });

        $peopleRows = [];
        $wages = 0.0;
        $peopleAdvances = 0.0;

        foreach ($people as $person) {
            $wage = round($person['wage'], 2);
            $advances = round($person['advances'], 2);
            $wages += $wage;
            $peopleAdvances += $advances;
            $roleLabels = [];

            if (isset($person['roles']['labour'])) {
                $roleLabels[] = 'Labour';
            }

            if (isset($person['roles']['driver'])) {
                $roleLabels[] = 'Driver';
            }

            $peopleRows[] = [
                'name' => $person['name'],
                'role' => $roleLabels === [] ? 'Advance' : implode(', ', $roleLabels),
                'wage' => $wage,
                'advances' => $advances,
                'balance' => round($wage - $advances, 2),
            ];
        }

        usort($peopleRows, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));

        $vendorTaxable = round(array_sum(array_column($vendorRows, 'taxable')), 2);
        $vendorGst = round(array_sum(array_column($vendorRows, 'gst')), 2);
        $vendorAdvances = round(array_sum(array_column($vendorRows, 'advances')), 2);
        $jobCost = round($vendorTaxable + $wages, 2);
        $margin = round($subTotal - $jobCost, 2);

        return [
            'show_client' => $showClient,
            'client_taxable' => $subTotal,
            'client_gst' => $clientGst,
            'client_grand' => $subTotal + $clientGst,
            'vendors' => $vendorRows,
            'people' => $peopleRows,
            'vendor_taxable' => $vendorTaxable,
            'vendor_gst' => $vendorGst,
            'vendor_advances' => $vendorAdvances,
            'vendor_balance' => round($vendorTaxable + $vendorGst - $vendorAdvances, 2),
            'wages' => round($wages, 2),
            'people_advances' => round($peopleAdvances, 2),
            'people_balance' => round($wages - $peopleAdvances, 2),
            'job_cost' => $jobCost,
            'margin' => $margin,
            'margin_percent' => $subTotal > 0 ? round(($margin / $subTotal) * 100, 1) : null,
            'removed_assigned' => $planning->lines->where('removed', true)->whereNotNull('vendor_id')->count(),
        ];
    }

    private static function vendorBucket(string $name, mixed $creditDays): array
    {
        return [
            'name' => $name,
            'credit_days' => $creditDays === null ? null : (int) $creditDays,
            'taxable' => 0.0,
            'gst' => 0.0,
            'advances' => 0.0,
        ];
    }

    private static function dueDate(Planning $planning, ?int $creditDays): string
    {
        if ($planning->event_date === null || $creditDays === null) {
            return '';
        }

        return $planning->event_date->copy()->addDays($creditDays)->format('d M Y');
    }

    private static function withB2vRates(array $estimateData): array
    {
        $connection = EstimateBridge::connection();

        if (!$connection) {
            return $estimateData;
        }

        try {
            return estimate_enrich_b2v_rates($estimateData, $connection);
        } finally {
            $connection->close();
        }
    }

    private static function itemIsBlank(array $item): bool
    {
        foreach (['name', 'description', 'size', 'unit', 'qty', 'rate'] as $key) {
            if (trim((string) ($item[$key] ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    private static function rowId(array $item, int $groupIndex, int $itemIndex, array $seen): string
    {
        $rowId = trim((string) ($item['rowId'] ?? ''));

        if ($rowId === '') {
            $rowId = 'g'.$groupIndex.'i'.$itemIndex;
        }

        $rowId = substr($rowId, 0, 64);

        if (isset($seen[$rowId])) {
            $rowId = substr($rowId, 0, 58).'-'.$itemIndex;
        }

        return $rowId;
    }

    private static function rateOrNull(mixed $value): ?float
    {
        self::loadCostRules();

        if (!estimate_is_calc_field_active($value)) {
            return null;
        }

        return round(estimate_parse_amount($value), 2);
    }

    private static function text(mixed $value): string
    {
        return trim((string) $value);
    }

    private static function clip(mixed $value, int $length): string
    {
        return substr(trim((string) $value), 0, $length);
    }

    private static function loadCostRules(): void
    {
        if (!function_exists('estimate_calculate_line_amount')) {
            require_once dirname(__DIR__).'/Legacy/estimate_sanitize.php';
        }
    }

    private static function loadQuotationRules(): void
    {
        self::loadCostRules();

        if (!function_exists('estimate_parse_event_date_ymd')) {
            require_once dirname(__DIR__).'/Legacy/db.php';
        }
    }
}
