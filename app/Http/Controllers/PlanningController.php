<?php

namespace App\Http\Controllers;

use App\Models\Estimate;
use App\Models\Planning;
use App\Models\PlanningManpower;
use App\Models\User;
use App\Models\Vendor;
use App\Services\EstimateBridge;
use App\Services\PlanningChangeLog;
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
        $filter = (string) $request->query('filter', 'new');

        if ($filter === 'pending') {
            $filter = 'new';
        }

        if (!in_array($filter, ['new', 'progress', 'completed'], true)) {
            $filter = 'new';
        }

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
        $counts = ['new' => 0, 'progress' => 0, 'completed' => 0];

        foreach ($sorted as $estimate) {
            $eventRaw = estimate_extract_event_date($estimate['data'] ?? '');
            $plan = $plans->get($estimate['id']);
            $figures = $plan ? PlanningSheet::listFigures($plan) : null;
            $stage = $this->stage($plan, $figures);
            $counts[$stage]++;
            $rows[] = [
                'id' => $estimate['id'],
                'company' => $this->companyName($estimate),
                'event' => estimate_format_event_date($eventRaw),
                'event_ymd' => estimate_parse_event_date_ymd($eventRaw),
                'plan' => $plan,
                'figures' => $figures,
                'stage' => $stage,
            ];
        }

        $rows = array_values(array_filter($rows, fn (array $row) => $row['stage'] === $filter));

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
            'kept' => $filter === 'completed' ? $kept : [],
            'filter' => $filter,
            'counts' => $counts,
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

    public function complete(string $id)
    {
        $estimate = $this->estimateOrAbort($id);

        if (estimate_workflow_status_normalize((string) $estimate->workflow_status) !== 'accepted') {
            return redirect()
                ->route('planning.index', ['filter' => 'new'])
                ->withErrors(['access' => 'Only an accepted quotation can be marked complete.']);
        }

        $planning = Planning::query()->firstOrCreate(
            ['estimate_id' => $estimate->id],
            ['company_name' => $estimate->company_name]
        );
        $wasComplete = (bool) $planning->marked_complete;
        $startedAsNew = $planning->wasRecentlyCreated;
        $planning->marked_complete = true;
        $planning->save();

        if (!$wasComplete) {
            PlanningChangeLog::write(
                $planning,
                PlanningChangeLog::status($startedAsNew ? 'Not started' : 'In progress', 'Completed')
            );
        }

        return redirect()
            ->route('planning.index', ['filter' => 'completed'])
            ->with('status', $this->companyName($this->estimateArray($estimate)).' marked complete.');
    }

    public function reopen(Planning $planning)
    {
        $wasComplete = (bool) $planning->marked_complete;
        $planning->marked_complete = false;
        $planning->save();

        if ($wasComplete) {
            PlanningChangeLog::write($planning, PlanningChangeLog::status('Completed', 'In progress'));
        }

        return redirect()
            ->route('planning.index', ['filter' => 'progress'])
            ->with('status', ($planning->company_name ?: 'Quotation').' moved back to in progress.');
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
            'changes.user',
        ]);

        $row = $this->estimateArray($estimate);
        $tab = session('tab', 'items');

        if (!in_array($tab, ['items', 'manpower', 'summary', 'changes'], true)) {
            $tab = 'items';
        }

        return view('planning.edit', [
            'planning' => $planning,
            'groups' => $this->groups($planning),
            'vendors' => Vendor::query()->where('is_global', false)->orderBy('name')->get(),
            'people' => $this->people($planning),
            'manpowerRows' => $this->manpowerRows($planning),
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
        ], [], [
            'lines.*.vendor_id' => 'vendor',
            'lines.*.agreed_rate' => 'agreed rate',
            'lines.*.gst_rate' => 'GST',
            'manpower.*.user_id' => 'person',
            'manpower.*.role' => 'role',
            'manpower.*.days' => 'days',
            'manpower.*.rate' => 'daily rate',
        ]);

        if ($validator->fails()) {
            return $this->back($planning, $tab, $validator);
        }

        $errors = [];
        $people = $this->people($planning)->keyBy('id');
        $manpower = $this->manpowerPayload($request, $people, $errors);

        if ($errors !== []) {
            return $this->back($planning, $tab, $errors);
        }

        DB::transaction(function () use ($request, $planning, $manpower, $people) {
            $entries = PlanningChangeLog::entries($planning, $request, $manpower, $people);
            $notes = trim((string) $request->input('notes', ''));
            $planning->notes = $notes === '' ? null : $notes;
            $planning->save();
            $this->saveLines($planning, $request);
            $planning->manpower()->delete();

            foreach ($manpower as $row) {
                $planning->manpower()->create($row);
            }

            PlanningChangeLog::write($planning, $entries);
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

        return in_array($tab, ['items', 'manpower', 'summary', 'changes'], true) ? $tab : 'items';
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

    private function stage(?Planning $plan, ?array $figures): string
    {
        if ($figures && ($figures['planned'] ?? false)) {
            return 'completed';
        }

        return $plan ? 'progress' : 'new';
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
