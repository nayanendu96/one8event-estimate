<?php

namespace App\Http\Controllers;

use App\Models\Estimate;
use App\Models\Planning;
use App\Models\PlanningAdvance;
use App\Models\PlanningManpower;
use App\Models\User;
use App\Models\Vendor;
use App\Services\EstimateBridge;
use App\Services\PlanningSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PlanningController extends Controller
{
    public function __construct()
    {
        EstimateBridge::boot();
    }

    public function index(Request $request)
    {
        $filter = (string) $request->query('filter', 'all');

        if (!in_array($filter, ['all', 'pending', 'balance_due'], true)) {
            $filter = 'all';
        }

        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d');

        $estimates = Estimate::query()
            ->where('is_deleted', 0)
            ->where('workflow_status', 'accepted')
            ->get(['id', 'company_name', 'data', 'updated_at', 'workflow_status']);

        $sorted = estimate_sort_estimates_by_event_date(
            $estimates->map(fn (Estimate $estimate) => $this->estimateArray($estimate))->all()
        );

        $ids = array_column($sorted, 'id');
        $plans = Planning::query()
            ->with(['lines', 'advances'])
            ->when(
                $ids === [],
                fn ($query) => $query->whereRaw('0 = 1'),
                fn ($query) => $query->whereIn('estimate_id', $ids)
            )
            ->get()
            ->keyBy('estimate_id');

        $rows = [];

        foreach ($sorted as $estimate) {
            $eventRaw = estimate_extract_event_date($estimate['data'] ?? '');
            $plan = $plans->get($estimate['id']);
            $rows[] = [
                'id' => $estimate['id'],
                'company' => $this->companyName($estimate),
                'event' => estimate_format_event_date($eventRaw),
                'event_ymd' => estimate_parse_event_date_ymd($eventRaw),
                'plan' => $plan,
                'figures' => $plan ? PlanningSheet::listFigures($plan) : null,
            ];
        }

        if ($filter === 'pending') {
            $rows = array_values(array_filter($rows, function (array $row) use ($today) {
                $ymd = (string) ($row['event_ymd'] ?? '');
                $planned = (bool) ($row['figures']['planned'] ?? false);

                return $ymd !== '' && $ymd >= $today && !$planned;
            }));
        } elseif ($filter === 'balance_due') {
            $rows = array_values(array_filter($rows, function (array $row) {
                return ((float) ($row['figures']['balance'] ?? 0)) > 0.004;
            }));
        }

        $keptPlans = Planning::query()
            ->with(['lines', 'advances'])
            ->when($ids !== [], fn ($query) => $query->whereNotIn('estimate_id', $ids))
            ->orderByDesc('updated_at')
            ->get();

        $keptEstimates = Estimate::query()
            ->whereIn('id', $keptPlans->pluck('estimate_id'))
            ->get()
            ->keyBy('id');

        $kept = [];

        foreach ($keptPlans as $plan) {
            $estimate = $keptEstimates->get($plan->estimate_id);
            $row = $estimate ? $this->estimateArray($estimate) : null;
            $kept[] = [
                'plan' => $plan,
                'company' => $row ? $this->companyName($row) : ($plan->company_name ?: '—'),
                'status' => $this->keptStatus($estimate),
                'event' => $row
                    ? estimate_format_event_date(estimate_extract_event_date($row['data'] ?? ''))
                    : ($plan->event_date ? htmlspecialchars($plan->event_date->format('d M Y'), ENT_QUOTES, 'UTF-8') : ''),
            ];
        }

        return view('planning.index', [
            'rows' => $rows,
            'kept' => $filter === 'all' ? $kept : [],
            'filter' => $filter,
        ]);
    }

    public function start(string $id)
    {
        $estimate = $this->estimateOrAbort($id);

        if (estimate_workflow_status_normalize((string) $estimate->workflow_status) !== 'accepted') {
            return redirect()
                ->route('planning.index')
                ->withErrors(['access' => 'Planning starts from an accepted quotation.']);
        }

        $planning = Planning::query()->firstOrCreate(
            ['estimate_id' => $estimate->id],
            ['company_name' => $estimate->company_name]
        );

        return redirect()->route('planning.show', $planning);
    }

    public function show(Planning $planning)
    {
        $estimate = $this->estimateOrAbort($planning->estimate_id);
        $data = $this->payload($estimate);

        PlanningSheet::sync($planning, $data, trim((string) $estimate->company_name));
        $planning->refresh()->load([
            'lines.vendor',
            'manpower.user',
            'advances.vendor',
            'advances.user',
        ]);

        $row = $this->estimateArray($estimate);
        $tab = session('tab', 'items');

        if (!in_array($tab, ['items', 'manpower', 'advances', 'summary'], true)) {
            $tab = 'items';
        }

        return view('planning.edit', [
            'planning' => $planning,
            'groups' => $this->groups($planning),
            'vendors' => Vendor::query()->where('is_global', false)->orderBy('name')->get(),
            'people' => $this->people($planning),
            'manpowerRows' => $this->manpowerRows($planning),
            'advanceRows' => $this->advanceRows($planning),
            'summary' => PlanningSheet::summarize($planning, $data, auth()->user()->allows('estimates.rates')),
            'accepted' => estimate_workflow_status_normalize((string) $estimate->workflow_status) === 'accepted',
            'company' => $this->companyName($row),
            'event' => estimate_format_event_date(estimate_extract_event_date($row['data'] ?? '')),
            'tab' => $tab,
            'quotationUrl' => route('quotations.show', $estimate->id),
        ]);
    }

    public function update(Request $request, Planning $planning)
    {
        $this->estimateOrAbort($planning->estimate_id);
        $tab = $this->tab($request);
        $validator = Validator::make($request->all(), [
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['nullable', 'array'],
            'lines.*.vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->where(fn ($query) => $query->where('is_global', false))],
            'lines.*.agreed_rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.gst_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'manpower' => ['nullable', 'array'],
            'manpower.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'manpower.*.role' => ['nullable', 'in:labour,driver'],
            'manpower.*.days' => ['nullable', 'numeric', 'min:0'],
            'manpower.*.rate' => ['nullable', 'numeric', 'min:0'],
            'advances' => ['nullable', 'array'],
            'advances.*.party_type' => ['nullable', 'in:vendor,user'],
            'advances.*.vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->where(fn ($query) => $query->where('is_global', false))],
            'advances.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'advances.*.amount' => ['nullable', 'numeric', 'min:0'],
            'advances.*.paid_on' => ['nullable', 'date'],
            'advances.*.mode' => ['nullable', 'in:cash,bank,upi'],
            'advances.*.reference' => ['nullable', 'string', 'max:120'],
            'advances.*.remarks' => ['nullable', 'string', 'max:500'],
        ], [], [
            'lines.*.vendor_id' => 'vendor',
            'lines.*.agreed_rate' => 'agreed rate',
            'lines.*.gst_rate' => 'GST',
            'manpower.*.user_id' => 'person',
            'manpower.*.role' => 'role',
            'manpower.*.days' => 'days',
            'manpower.*.rate' => 'daily rate',
            'advances.*.amount' => 'advance amount',
            'advances.*.paid_on' => 'advance date',
            'advances.*.mode' => 'payment mode',
            'advances.*.vendor_id' => 'vendor',
            'advances.*.user_id' => 'person',
        ]);

        if ($validator->fails()) {
            return $this->back($planning, $tab, $validator);
        }

        $errors = [];
        $manpower = $this->manpowerPayload($request, $this->people($planning)->keyBy('id'), $errors);
        $advances = $this->advancePayload($request, $manpower, $errors);

        if ($errors !== []) {
            return $this->back($planning, $tab, $errors);
        }

        DB::transaction(function () use ($request, $planning, $manpower, $advances) {
            $notes = trim((string) $request->input('notes', ''));
            $planning->notes = $notes === '' ? null : $notes;
            $planning->save();
            $this->saveLines($planning, $request);
            $planning->manpower()->delete();

            foreach ($manpower as $row) {
                $planning->manpower()->create($row);
            }

            $planning->advances()->delete();

            foreach ($advances as $row) {
                $row['created_by'] = $request->user()->id;
                $planning->advances()->create($row);
            }
        });

        return redirect()
            ->route('planning.show', $planning)
            ->with('status', 'Planning saved.')
            ->with('tab', $tab);
    }

    private function saveLines(Planning $planning, Request $request): void
    {
        $lines = $planning->lines()->get()->keyBy('id');

        foreach ($request->input('lines', []) as $id => $row) {
            if (!is_array($row)) {
                continue;
            }

            $line = $lines->get((int) $id);

            if (!$line || $line->removed) {
                continue;
            }

            $line->vendor_id = $row['vendor_id'] ?? null;
            $line->agreed_rate = $row['agreed_rate'] ?? null;
            $line->gst_rate = $row['gst_rate'] ?? 0;
            PlanningSheet::applyCost($line);
            $line->save();
        }
    }

    private function manpowerPayload(Request $request, Collection $people, array &$errors): array
    {
        $rows = [];
        $seen = [];

        foreach ($request->input('manpower', []) as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $userId = $row['user_id'] ?? null;
            $role = $row['role'] ?? null;
            $days = $row['days'] ?? null;
            $rate = $row['rate'] ?? null;

            if ($userId === null && $days === null && $rate === null) {
                continue;
            }

            $label = 'Manpower row '.((int) $index + 1);

            if ($userId === null) {
                $errors[] = $label.': choose a person.';
                continue;
            }

            $person = $people->get((int) $userId);

            if (!$person) {
                $errors[] = $label.': choose a labour or driver.';
                continue;
            }

            if (!in_array($role, ['labour', 'driver'], true)) {
                $errors[] = $label.': choose labour or driver.';
                continue;
            }

            if ($role === 'labour' && $person->labourProfile === null) {
                $errors[] = $person->name.' is not set up as labour.';
                continue;
            }

            if ($role === 'driver' && $person->driverProfile === null) {
                $errors[] = $person->name.' is not set up as a driver.';
                continue;
            }

            $pair = $userId.'|'.$role;

            if (isset($seen[$pair])) {
                $errors[] = $person->name.' is already added as '.($role === 'driver' ? 'a driver' : 'labour').'.';
                continue;
            }

            $seen[$pair] = true;
            $rows[] = [
                'user_id' => (int) $userId,
                'role' => $role,
                'days' => $days === null ? null : round((float) $days, 2),
                'rate' => $rate === null ? null : round((float) $rate, 2),
            ];
        }

        return $rows;
    }

    private function advancePayload(Request $request, array $manpower, array &$errors): array
    {
        $roster = [];

        foreach ($manpower as $row) {
            $roster[$row['user_id']] = true;
        }

        $rows = [];

        foreach ($request->input('advances', []) as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $party = $row['party_type'] ?? '';
            $vendorId = $row['vendor_id'] ?? null;
            $userId = $row['user_id'] ?? null;
            $amount = $row['amount'] ?? null;
            $date = $row['paid_on'] ?? null;
            $mode = $row['mode'] ?? null;
            $reference = trim((string) ($row['reference'] ?? ''));
            $remarks = trim((string) ($row['remarks'] ?? ''));
            $touched = $amount !== null || $date !== null || $reference !== '' || $remarks !== '' || $vendorId || $userId;

            if (!$touched) {
                continue;
            }

            $label = 'Advance row '.((int) $index + 1);
            $value = $amount === null ? 0.0 : round((float) $amount, 2);
            $valid = true;

            if ($value <= 0) {
                $errors[] = $label.': enter an amount greater than zero.';
                $valid = false;
            }

            if ($date === null) {
                $errors[] = $label.': choose a date.';
                $valid = false;
            }

            if (!in_array($mode, ['cash', 'bank', 'upi'], true)) {
                $errors[] = $label.': choose cash, bank, or UPI.';
                $valid = false;
            }

            if ($party === 'vendor') {
                if (!$vendorId) {
                    $errors[] = $label.': choose a vendor.';
                    $valid = false;
                }

                $userId = null;
            } elseif ($party === 'user') {
                if (!$userId || !isset($roster[(int) $userId])) {
                    $errors[] = $label.': choose a person who is on manpower.';
                    $valid = false;
                }

                $vendorId = null;
            } else {
                $errors[] = $label.': choose a vendor or a person.';
                $valid = false;
            }

            if (!$valid) {
                continue;
            }

            $rows[] = [
                'party_type' => $party,
                'vendor_id' => $vendorId ? (int) $vendorId : null,
                'user_id' => $userId ? (int) $userId : null,
                'amount' => $value,
                'paid_on' => $date,
                'mode' => $mode,
                'reference' => $reference !== '' ? $reference : null,
                'remarks' => $remarks !== '' ? $remarks : null,
            ];
        }

        return $rows;
    }

    private function people(Planning $planning)
    {
        $assigned = $planning->manpower()->pluck('user_id');

        return User::query()
            ->with(['labourProfile', 'driverProfile'])
            ->where(function ($query) use ($assigned) {
                $query->where(function ($query) {
                    $query->where('is_active', true)->where(function ($query) {
                        $query->whereHas('labourProfile')->orWhereHas('driverProfile');
                    });
                });

                if ($assigned->isNotEmpty()) {
                    $query->orWhereIn('id', $assigned);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function groups(Planning $planning): array
    {
        $groups = [];

        foreach ($planning->lines as $line) {
            $key = ($line->category_id ?? 0).'|'.($line->category_name ?? '');
            $groups[$key]['name'] = ($line->category_name !== null && $line->category_name !== '')
                ? $line->category_name
                : 'Uncategorised';
            $groups[$key]['lines'][] = $line;
        }

        return array_values($groups);
    }

    private function manpowerRows(Planning $planning): array
    {
        if (old('_method') !== null) {
            $posted = old('manpower', []);

            return is_array($posted) ? array_values($posted) : [];
        }

        return $planning->manpower->map(fn (PlanningManpower $row) => [
            'user_id' => $row->user_id,
            'role' => $row->role,
            'days' => $this->numberInput($row->days),
            'rate' => $this->numberInput($row->rate),
        ])->all();
    }

    private function advanceRows(Planning $planning): array
    {
        if (old('_method') !== null) {
            $posted = old('advances', []);

            if (!is_array($posted)) {
                return [];
            }

            $rows = array_values($posted);
            usort($rows, function (array $a, array $b): int {
                $left = (string) ($a['paid_on'] ?? '');
                $right = (string) ($b['paid_on'] ?? '');

                return $right <=> $left;
            });

            return $rows;
        }

        return $planning->advances->map(fn (PlanningAdvance $row) => [
            'party_type' => $row->party_type,
            'vendor_id' => $row->vendor_id,
            'user_id' => $row->user_id,
            'amount' => $this->numberInput($row->amount),
            'paid_on' => $row->paid_on?->format('Y-m-d'),
            'mode' => $row->mode,
            'reference' => $row->reference,
            'remarks' => $row->remarks,
        ])->all();
    }

    private function numberInput(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $number = (float) $value;

        if (abs($number - round($number)) < 0.00001) {
            return (string) (int) round($number);
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }

    private function back(Planning $planning, string $tab, mixed $errors)
    {
        return redirect()
            ->route('planning.show', $planning)
            ->withErrors($errors)
            ->withInput()
            ->with('tab', $tab);
    }

    private function tab(Request $request): string
    {
        $tab = (string) $request->input('return_tab', 'items');

        return in_array($tab, ['items', 'manpower', 'advances', 'summary'], true) ? $tab : 'items';
    }

    private function estimateOrAbort(string $id): Estimate
    {
        $id = strtolower($id);

        if (!preg_match('/^[a-f0-9]+$/', $id)) {
            abort(404);
        }

        $estimate = Estimate::query()->where('id', $id)->where('is_deleted', 0)->first();

        if (!$estimate) {
            abort(404);
        }

        return $estimate;
    }

    private function payload(Estimate $estimate): array
    {
        $data = $estimate->data;

        if (is_array($data)) {
            return $data;
        }

        $decoded = json_decode((string) $data, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function estimateArray(Estimate $estimate): array
    {
        $row = $estimate->getAttributes();

        if (is_array($row['data'] ?? null)) {
            $row['data'] = json_encode($row['data']);
        }

        return $row;
    }

    private function companyName(array $estimate): string
    {
        $company = trim((string) ($estimate['company_name'] ?? ''));

        if ($company !== '') {
            return $company;
        }

        $data = $estimate['data'] ?? '';

        if (is_array($data)) {
            $decoded = $data;
        } else {
            $decoded = json_decode((string) $data, true);
        }

        $company = trim((string) (is_array($decoded) ? ($decoded['header']['companyName'] ?? '') : ''));

        return $company !== '' ? $company : '—';
    }

    private function keptStatus(?Estimate $estimate): string
    {
        if (!$estimate || (int) $estimate->is_deleted === 1) {
            return 'Deleted';
        }

        return estimate_workflow_status_label(
            estimate_workflow_status_normalize((string) $estimate->workflow_status)
        );
    }
}
