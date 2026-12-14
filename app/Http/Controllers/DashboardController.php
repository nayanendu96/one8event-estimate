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
            $span = estimate_event_date_span(estimate_extract_event_date($estimate->data ?? ''));

            if ($span[0] !== '' && $span[0] === $span[1]) {
                $dayCount = estimate_event_day_count($estimate->data ?? '');

                if ($dayCount > 1) {
                    $span[1] = (new DateTimeImmutable($span[0], $zone))
                        ->modify('+'.($dayCount - 1).' days')
                        ->format('Y-m-d');
                }
            }

            $rows[] = [
                'id' => $estimate->id,
                'number' => trim((string) $estimate->quotation_number),
                'company' => trim((string) $estimate->company_name) ?: 'Untitled',
                'status' => $status,
                'total' => (float) $estimate->grand_total,
                'event' => $span[0],
                'eventEnd' => $span[1],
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

        $money = fn ($amount) => '₹'.number_format((float) $amount, 0, '.', ',');
        $listUrl = function (string $tab, array $extra = []) use ($user) {
            return route(
                $user->isManager() ? 'estimates.manager' : 'estimates.index',
                array_merge(['tab' => $tab], $extra)
            );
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
                'sub' => 'upcoming events missing a vendor',
                'url' => route('planning.index', ['filter' => 'new']),
            ];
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
                        'text' => 'Event on '.(new DateTimeImmutable($row['event'], $zone))->format('d M').' and an item still has no vendor',
                        'url' => isset($plans[$row['id']]) ? route('planning.show', $plans[$row['id']]) : route('planning.index'),
                        'rank' => 1,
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
            'calendar' => $this->eventCalendar($rows, $plans, $canPlanning, $zone, $now),
            'attention' => array_slice($attention, 0, 6),
            'canPlanning' => $canPlanning,
            'canCreate' => $user->allows('estimates.create'),
            'listUrl' => $listUrl('open'),
            'upcomingUrl' => $listUrl('accepted', ['range' => 'upcoming']),
            'hasQuotations' => $rows !== [],
        ]);
    }

    private function eventCalendar(array $rows, $plans, bool $canPlanning, DateTimeZone $zone, DateTimeImmutable $now): array
    {
        $month = $now->modify('first day of this month')->setTime(0, 0);
        $requested = (string) request()->query('month', '');

        if (preg_match('/^\d{4}-\d{2}$/', $requested)) {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $requested.'-01', $zone);
            $errors = DateTimeImmutable::getLastErrors();
            $bad = is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);

            if ($parsed instanceof DateTimeImmutable && !$bad) {
                $month = $parsed->setTime(0, 0);
            }
        }

        $gridStart = $month->modify('-'.((int) $month->format('N') - 1).' days');
        $monthEnd = $month->modify('last day of this month')->setTime(0, 0);
        $gridEnd = $monthEnd->modify('+'.(7 - (int) $monthEnd->format('N')).' days');
        $byDay = [];
        $seen = [];

        foreach ($rows as $row) {
            if ($row['status'] !== 'accepted' || $row['event'] === '' || ($row['eventEnd'] ?? '') === '') {
                continue;
            }

            $start = DateTimeImmutable::createFromFormat('!Y-m-d', $row['event'], $zone);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d', $row['eventEnd'], $zone);

            if (!$start instanceof DateTimeImmutable || !$end instanceof DateTimeImmutable) {
                continue;
            }

            $start = $start->setTime(0, 0);
            $end = $end->setTime(0, 0);

            if ($end < $gridStart || $start > $gridEnd) {
                continue;
            }

            $seen[$row['id']] = true;
            $rangeLabel = $row['event'] === $row['eventEnd']
                ? $start->format('j M Y')
                : ($start->format('Y') === $end->format('Y')
                    ? $start->format('j M').' – '.$end->format('j M Y')
                    : $start->format('j M Y').' – '.$end->format('j M Y'));
            $title = $row['company'].($row['number'] !== '' ? ' · '.$row['number'] : '').' · '.$rangeLabel;
            $url = isset($plans[$row['id']]) && $canPlanning
                ? route('planning.show', $plans[$row['id']])
                : route('quotations.show', $row['id']);
            $entry = [
                'company' => $row['company'],
                'url' => $url,
                'title' => $title,
            ];
            $day = $start < $gridStart ? $gridStart : $start;
            $stop = $end > $gridEnd ? $gridEnd : $end;

            while ($day <= $stop) {
                $byDay[$day->format('Y-m-d')][] = $entry;
                $day = $day->modify('+1 day');
            }
        }

        foreach ($byDay as &$events) {
            usort($events, fn ($a, $b) => strcasecmp($a['company'], $b['company']));
        }
        unset($events);

        $weeks = [];
        $cursor = $gridStart;
        $today = $now->format('Y-m-d');

        while ($cursor <= $gridEnd) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $key = $cursor->format('Y-m-d');
                $events = $byDay[$key] ?? [];
                $extra = array_slice($events, 3);
                $week[] = [
                    'day' => $cursor->format('j'),
                    'inMonth' => $cursor->format('Y-m') === $month->format('Y-m'),
                    'isToday' => $key === $today,
                    'label' => $cursor->format('j F Y'),
                    'events' => array_slice($events, 0, 3),
                    'more' => count($extra),
                    'moreTitle' => implode(', ', array_column($extra, 'company')),
                ];
                $cursor = $cursor->modify('+1 day');
            }

            $weeks[] = $week;
        }

        return [
            'label' => $month->format('F Y'),
            'prevUrl' => route('home', ['month' => $month->modify('-1 month')->format('Y-m')]),
            'nextUrl' => route('home', ['month' => $month->modify('+1 month')->format('Y-m')]),
            'todayUrl' => route('home'),
            'isCurrent' => $month->format('Y-m') === $now->format('Y-m'),
            'eventCount' => count($seen),
            'weekdays' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'weeks' => $weeks,
        ];
    }
}
