<?php

namespace App\Http\Controllers;

use App\Models\Estimate;
use App\Models\Planning;
use App\Services\EstimateBridge;
use App\Services\PlanningSheet;
use Carbon\Carbon;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (!$user || !$user->allows('estimates.list')) {
            return app(EstimatePageController::class)->home();
        }

        EstimateBridge::actingAs($user);
        EstimateBridge::boot();

        $canRates = $user->allows('estimates.rates');
        $canPlanning = $user->allows('planning.manage');
        $zone = new DateTimeZone('Asia/Kolkata');
        $now = new DateTimeImmutable('now', $zone);
        $today = $now->format('Y-m-d');
        $in7 = $now->modify('+7 days')->format('Y-m-d');
        $in30 = $now->modify('+30 days')->format('Y-m-d');
        $monthStart = $now->format('Y-m-01');
        $monthEnd = $now->format('Y-m-t');
        $staleBefore = $now->modify('-7 days')->format('Y-m-d H:i:s');

        $estimates = Estimate::query()
            ->where('is_deleted', 0)
            ->orderByDesc('updated_at')
            ->get(['id', 'quotation_number', 'company_name', 'workflow_status', 'grand_total', 'data', 'updated_at']);

        $rows = [];

        foreach ($estimates as $estimate) {
            $status = estimate_workflow_status_normalize($estimate->workflow_status ?? 'open');
            $rows[] = [
                'id' => $estimate->id,
                'number' => trim((string) $estimate->quotation_number),
                'company' => trim((string) $estimate->company_name) ?: 'Untitled',
                'status' => $status,
                'total' => (float) $estimate->grand_total,
                'event' => estimate_parse_event_date_ymd(estimate_extract_event_date($estimate->data ?? '')),
                'updated' => (string) $estimate->updated_at,
            ];
        }

        $statuses = [];

        foreach (['open', 'accepted', 'rejected'] as $key) {
            $statuses[$key] = ['key' => $key, 'label' => estimate_workflow_status_label($key), 'count' => 0, 'value' => 0.0];
        }

        foreach ($rows as $row) {
            $statuses[$row['status']]['count']++;
            $statuses[$row['status']]['value'] += $row['total'];
        }

        $acceptedIds = array_column(array_filter($rows, fn ($row) => $row['status'] === 'accepted'), 'id');

        $plans = $canPlanning && $acceptedIds !== []
            ? Planning::query()->with(['lines', 'advances'])->whereIn('estimate_id', $acceptedIds)->get()->keyBy('estimate_id')
            : collect();

        $figures = [];

        foreach ($plans as $estimateId => $plan) {
            $figures[$estimateId] = PlanningSheet::listFigures($plan);
        }

        $isPlanned = fn (array $row) => (bool) ($figures[$row['id']]['planned'] ?? false);

        $acceptedRows = array_values(array_filter($rows, fn ($row) => $row['status'] === 'accepted'));

        $monthEvents = array_filter($acceptedRows, fn ($row) => $row['event'] !== '' && $row['event'] >= $monthStart && $row['event'] <= $monthEnd);

        $upcoming = array_values(array_filter($acceptedRows, fn ($row) => $row['event'] !== '' && $row['event'] >= $today));
        usort($upcoming, fn ($a, $b) => strcmp($a['event'], $b['event']));

        $upcoming30 = array_filter($upcoming, fn ($row) => $row['event'] <= $in30);

        $pendingPlans = array_filter($upcoming, fn ($row) => !$isPlanned($row));

        $balanceDue = 0.0;

        foreach ($figures as $figure) {
            $balanceDue += max(0.0, (float) $figure['balance']);
        }

        $money = fn ($amount) => '₹'.number_format((float) $amount, 0, '.', ',');
        $listUrl = function (string $tab, array $extra = []) use ($user) {
            if ($user->isManager()) {
                return route('estimates.manager');
            }

            return route('estimates.index', array_merge(['tab' => $tab], $extra));
        };

        $sum = fn (array $set) => array_sum(array_column($set, 'total'));

        $tiles = [
            [
                'label' => $canRates ? 'Open pipeline' : 'Open quotations',
                'value' => $canRates ? $money($statuses['open']['value']) : (string) $statuses['open']['count'],
                'sub' => $statuses['open']['count'].' open '.($statuses['open']['count'] === 1 ? 'quotation' : 'quotations'),
                'dark' => true,
                'url' => $listUrl('open'),
            ],
            [
                'label' => 'Accepted this month',
                'value' => $canRates ? $money($sum($monthEvents)) : (string) count($monthEvents),
                'sub' => count($monthEvents).' '.(count($monthEvents) === 1 ? 'event' : 'events').' in '.$now->format('F'),
                'url' => $listUrl('accepted', ['range' => 'this_month']),
            ],
            [
                'label' => 'Upcoming events',
                'value' => (string) count($upcoming30),
                'sub' => 'accepted, next 30 days',
                'url' => $listUrl('accepted', ['range' => 'upcoming']),
            ],
        ];

        if ($canPlanning) {
            $tiles[] = [
                'label' => 'Planning pending',
                'value' => (string) count($pendingPlans),
                'sub' => 'upcoming events not fully planned',
                'url' => route('planning.index', ['filter' => 'pending']),
            ];

            if ($canRates) {
                $tiles[] = [
                    'label' => 'Vendor balance due',
                    'value' => $money($balanceDue),
                    'sub' => 'after advances',
                    'url' => route('planning.index', ['filter' => 'balance_due']),
                ];
            }
        }

        $barMax = 0.0;

        foreach ($statuses as $status) {
            $barMax = max($barMax, $canRates ? $status['value'] : (float) $status['count']);
        }

        $bars = [];

        foreach ($statuses as $status) {
            $measure = $canRates ? $status['value'] : (float) $status['count'];
            $bars[] = $status + [
                'percent' => $barMax > 0 ? max(2, round($measure / $barMax * 100)) : 0,
                'display' => $canRates ? $money($status['value']) : (string) $status['count'],
                'url' => $listUrl($status['key']),
            ];
        }

        $upcomingList = [];

        foreach (array_slice($upcoming, 0, 6) as $row) {
            $date = new DateTimeImmutable($row['event'], $zone);
            $days = (int) $now->setTime(0, 0)->diff($date->setTime(0, 0))->format('%r%a');
            $upcomingList[] = [
                'company' => $row['company'],
                'day' => $date->format('d'),
                'month' => $date->format('M'),
                'when' => $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : 'In '.$days.' days'),
                'planned' => $isPlanned($row),
                'url' => isset($plans[$row['id']]) && $canPlanning
                    ? route('planning.show', $plans[$row['id']])
                    : route('quotations.show', $row['id']),
                'hasPlan' => isset($plans[$row['id']]),
                'number' => $row['number'],
            ];
        }

        $recent = [];

        foreach (array_slice($rows, 0, 6) as $row) {
            $recent[] = [
                'company' => $row['company'],
                'number' => $row['number'] !== '' ? $row['number'] : '—',
                'status' => $row['status'],
                'statusLabel' => estimate_workflow_status_label($row['status']),
                'when' => $row['updated'] !== '' ? Carbon::parse($row['updated'], 'Asia/Kolkata')->diffForHumans() : '',
                'url' => route('quotations.show', $row['id']),
                'amount' => $canRates ? $money($row['total']) : null,
            ];
        }

        $attention = [];

        foreach ($rows as $row) {
            if ($row['status'] === 'open' && $row['updated'] !== '' && $row['updated'] < $staleBefore) {
                $attention[] = [
                    'tone' => 'warning',
                    'title' => $row['company'],
                    'text' => 'Open for '.Carbon::parse($row['updated'], 'Asia/Kolkata')->diffForHumans(null, true).' with no change',
                    'url' => route('quotations.show', $row['id']),
                    'rank' => 2,
                ];
            }
        }

        if ($canPlanning) {
            foreach ($acceptedRows as $row) {
                if ($row['event'] !== '' && $row['event'] >= $today && $row['event'] <= $in7 && !$isPlanned($row)) {
                    $attention[] = [
                        'tone' => 'danger',
                        'title' => $row['company'],
                        'text' => 'Event on '.(new DateTimeImmutable($row['event'], $zone))->format('d M').' and planning is not complete',
                        'url' => isset($plans[$row['id']]) ? route('planning.show', $plans[$row['id']]) : route('planning.index'),
                        'rank' => 1,
                    ];
                }

                if ($canRates && $row['event'] !== '' && $row['event'] < $today && ($figures[$row['id']]['balance'] ?? 0) > 0.004) {
                    $attention[] = [
                        'tone' => 'warning',
                        'title' => $row['company'],
                        'text' => $money($figures[$row['id']]['balance']).' still payable to vendors',
                        'url' => route('planning.show', $plans[$row['id']]),
                        'rank' => 3,
                    ];
                }
            }
        }

        usort($attention, fn ($a, $b) => $a['rank'] <=> $b['rank']);

        $hour = (int) $now->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        return view('dashboard.index', [
            'greeting' => $greeting,
            'dateLabel' => $now->format('l, j F Y'),
            'tiles' => $tiles,
            'bars' => $bars,
            'upcoming' => $upcomingList,
            'recent' => $recent,
            'attention' => array_slice($attention, 0, 6),
            'canPlanning' => $canPlanning,
            'canCreate' => $user->allows('estimates.create'),
            'listUrl' => $listUrl('open'),
            'hasQuotations' => $rows !== [],
        ]);
    }
}
