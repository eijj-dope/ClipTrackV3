<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Analytics for admin and staff.
//   Sales      = the price of every COMPLETED visit.
//   Customers  = different people with at least one completed visit.
// Admin sees the whole shop (and can pick one barber). A staff member only sees their own visits.
class AnalyticsController extends Controller
{
    private const MAX_DAYS = 366;

    // Reads and checks ?from=&to=&staff=. Returns [from, to, staffId|null] or an error message.
    private function params(Request $r): array
    {
        $ok = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && Carbon::createFromFormat('Y-m-d', $d)->format('Y-m-d') === $d;
        $to = $r->query('to', now()->toDateString());
        $from = $r->query('from', $ok($to) ? Carbon::parse($to)->subDays(29)->toDateString() : '');
        if (!$ok($from) || !$ok($to)) {
            return [null, null, null, 'Please choose a valid start and end date.'];
        }
        if ($from > $to) {
            return [null, null, null, 'The start date must be before the end date.'];
        }
        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1 > self::MAX_DAYS) {
            return [null, null, null, 'Please choose a period of one year or less.'];
        }
        $u = Auth::user();
        if ($u->isAdmin()) {
            $staffId = $r->query('staff') ? (int) $r->query('staff') : null;
        } else {
            $staffId = $u->staff_id ?: null;   // the shared staff account has no barber profile, so it sees the whole shop (no barber filter)
        }
        return [$from, $to, $staffId, null];
    }

    private function rows(string $from, string $to, ?int $staffId)
    {
        return Appointment::query()
            ->whereBetween('appt_date', [$from, $to])
            ->when($staffId !== null, fn ($q) => $q->where('staff_id', $staffId))
            ->get(['id', 'client_id', 'service_id', 'staff_id', 'appt_date', 'appt_time', 'status', 'source', 'price']);
    }

    private function totals($rows): array
    {
        $done = $rows->where('status', 'completed');
        return [
            'sales' => round($done->sum(fn ($a) => (float) $a->price), 2),
            'visits' => $done->count(),
            'customers' => $done->pluck('client_id')->unique()->count(),
        ];
    }

    private function change(float $now, float $before): ?float
    {
        if ($before == 0.0) {
            return $now == 0.0 ? 0.0 : null;    // null = "new" (nothing to compare with)
        }
        return round(($now - $before) / $before * 100, 1);
    }

    public function summary(Request $request)
    {
        [$from, $to, $staffId, $err] = $this->params($request);
        if ($err) {
            return response()->json(['error' => $err], 422);
        }
        return response()->json($this->compute($from, $to, $staffId));
    }

    // Every number the Analytics page and the dashboard show, for one period (and optionally one barber).
    private function compute(string $from, string $to, ?int $staffId): array
    {
        $start = Carbon::parse($from);
        $end = Carbon::parse($to);
        $days = $start->diffInDays($end) + 1;

        $rows = $this->rows($from, $to, $staffId);
        $done = $rows->where('status', 'completed');
        $t = $this->totals($rows);

        // The period just before this one, same length (for the "vs previous" arrows)
        $prevTo = $start->copy()->subDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1);
        $p = $this->totals($this->rows($prevFrom->toDateString(), $prevTo->toDateString(), $staffId));

        // New or returning: a customer is "returning" if they had a completed visit at the shop before this period
        $custIds = $done->pluck('client_id')->unique()->values();
        $returning = $custIds->isEmpty() ? 0 : Appointment::where('status', 'completed')->whereIn('client_id', $custIds)
            ->where('appt_date', '<', $from)->distinct()->count('client_id');

        // Sales over time, filled with zeros so empty days show up
        $group = $days <= 45 ? 'day' : ($days <= 200 ? 'week' : 'month');
        $buckets = [];
        $cursor = $start->copy();
        if ($group === 'week') {
            $cursor = $start->copy()->startOfWeek(Carbon::MONDAY);
        } elseif ($group === 'month') {
            $cursor = $start->copy()->startOfMonth();
        }
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $label = $group === 'month' ? $cursor->format('M Y') : $cursor->format('M j');
            $buckets[$key] = ['key' => $key, 'label' => $label, 'sales' => 0.0, 'visits' => 0];
            $group === 'day' ? $cursor->addDay() : ($group === 'week' ? $cursor->addWeek() : $cursor->addMonthNoOverflow());
        }
        foreach ($done as $a) {
            $d = Carbon::parse($a->appt_date);
            $key = $group === 'day' ? $d->toDateString() : ($group === 'week' ? $d->copy()->startOfWeek(Carbon::MONDAY)->toDateString() : $d->copy()->startOfMonth()->toDateString());
            if (isset($buckets[$key])) {
                $buckets[$key]['sales'] += (float) $a->price;
                $buckets[$key]['visits']++;
            }
        }
        $series = array_values(array_map(fn ($b) => ['label' => $b['label'], 'sales' => round($b['sales'], 2), 'visits' => $b['visits'], 'date' => $b['key']], $buckets));

        // By service
        $names = Service::pluck('name', 'id');
        $byService = $done->groupBy('service_id')->map(fn ($g, $id) => [
            'name' => $names[$id] ?? 'Service #' . $id,
            'visits' => $g->count(),
            'sales' => round($g->sum(fn ($a) => (float) $a->price), 2),
        ])->sortByDesc('sales')->values();

        // By barber
        $staffNames = Staff::pluck('name', 'id');
        $byBarber = $done->groupBy('staff_id')->map(function ($g, $id) use ($staffNames) {
            $sales = round($g->sum(fn ($a) => (float) $a->price), 2);
            return [
                'name' => $staffNames[$id] ?? 'Barber #' . $id,
                'visits' => $g->count(),
                'customers' => $g->pluck('client_id')->unique()->count(),
                'sales' => $sales,
                'average' => $g->count() ? round($sales / $g->count(), 2) : 0,
            ];
        })->sortByDesc('sales')->values();

        // Top customers (by money spent)
        $clientNames = Client::whereIn('id', $custIds)->pluck('name', 'id');
        $top = $done->groupBy('client_id')->map(fn ($g, $id) => [
            'name' => $clientNames[$id] ?? 'Customer',
            'visits' => $g->count(),
            'spent' => round($g->sum(fn ($a) => (float) $a->price), 2),
        ])->sortByDesc('spent')->take(5)->values();

        // All bookings by status, and where they came from
        $status = [];
        foreach (['completed', 'confirmed', 'pending', 'cancelled', 'no-show'] as $s) {
            $status[$s] = $rows->where('status', $s)->count();
        }
        $resolved = $status['completed'] + $status['cancelled'] + $status['no-show'];

        // Busiest times: weekday (Mon=0) x hour, counting bookings that were not cancelled / no-show
        $heat = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($rows->whereIn('status', ['completed', 'confirmed', 'pending']) as $a) {
            $wd = Carbon::parse($a->appt_date)->dayOfWeekIso - 1;
            $heat[$wd][(int) substr((string) $a->appt_time, 0, 2)]++;
        }

        // Best day (the single day with the most sales)
        $best = $done->groupBy('appt_date')->map(fn ($g, $d) => ['date' => $d, 'sales' => round($g->sum(fn ($a) => (float) $a->price), 2), 'visits' => $g->count()])->sortByDesc('sales')->first();
        $bestDay = $best ? ['label' => Carbon::parse($best['date'])->format('D, M j'), 'sales' => $best['sales'], 'visits' => $best['visits']] : null;

        // Most visited days: bookings (not cancelled / no-show) per weekday, and the sales of completed visits
        $dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $byDay = [];
        foreach ($dayNames as $i => $dn) {
            $byDay[$i] = ['day' => $dn, 'bookings' => array_sum($heat[$i]), 'visits' => 0, 'sales' => 0.0];
        }
        foreach ($done as $a) {
            $wd = Carbon::parse($a->appt_date)->dayOfWeekIso - 1;
            $byDay[$wd]['visits']++;
            $byDay[$wd]['sales'] += (float) $a->price;
        }
        $byDay = array_map(function ($row) {
            $row['sales'] = round($row['sales'], 2);
            return $row;
        }, $byDay);

        $scopeName = $staffId === null ? 'All barbers' : ($staffId > 0 ? ($staffNames[$staffId] ?? 'Barber') : 'No barber profile');
        return [
            'range' => ['from' => $from, 'to' => $to, 'days' => $days, 'group' => $group],
            'scope' => ['staffId' => $staffId, 'name' => $scopeName, 'admin' => Auth::user()->isAdmin()],
            'kpi' => [
                'sales' => $t['sales'],
                'visits' => $t['visits'],
                'customers' => $t['customers'],
                'averageSale' => $t['visits'] ? round($t['sales'] / $t['visits'], 2) : 0,
                'spendPerCustomer' => $t['customers'] ? round($t['sales'] / $t['customers'], 2) : 0,
                'visitsPerCustomer' => $t['customers'] ? round($t['visits'] / $t['customers'], 2) : 0,
                'customersPerDay' => round($t['visits'] / $days, 2),
                'newCustomers' => $t['customers'] - $returning,
                'returningCustomers' => $returning,
                'lostRate' => $resolved ? round(($status['cancelled'] + $status['no-show']) / $resolved * 100, 1) : 0,
            ],
            'change' => [
                'sales' => $this->change($t['sales'], $p['sales']),
                'visits' => $this->change($t['visits'], $p['visits']),
                'customers' => $this->change($t['customers'], $p['customers']),
            ],
            'previous' => $p + ['from' => $prevFrom->toDateString(), 'to' => $prevTo->toDateString()],
            'series' => $series,
            'byService' => $byService,
            'byBarber' => $byBarber,
            'topCustomers' => $top,
            'status' => $status,
            'source' => ['online' => $rows->where('source', 'online')->count(), 'walkIn' => $rows->where('source', 'walk-in')->count()],
            'heat' => $heat,
            'byDay' => array_values($byDay),
            'bestDay' => $bestDay,
        ];
    }

    // The parts of the Analytics page that can be shown and downloaded one by one.
    private const SECTIONS = ['kpi', 'sales', 'services', 'status', 'mix', 'days', 'times', 'barbers', 'customers'];

    // CSV download.
    //   ?sections=days,kpi   only those parts of the Analytics page (what the person chose to see)
    //   (no sections)        every sale (completed visit) in the period, one row each
    // Opens in Excel.
    public function export(Request $request)
    {
        [$from, $to, $staffId, $err] = $this->params($request);
        if ($err) {
            return response()->json(['error' => $err], 422);
        }
        if ($request->filled('sections')) {
            return $this->exportSections($request, $from, $to, $staffId);
        }
        $rows = Appointment::query()
            ->whereBetween('appt_date', [$from, $to])->where('status', 'completed')
            ->when($staffId !== null, fn ($q) => $q->where('staff_id', $staffId))
            ->orderBy('appt_date')->orderBy('appt_time')->get();
        $clients = Client::whereIn('id', $rows->pluck('client_id')->unique())->pluck('name', 'id');
        $services = Service::pluck('name', 'id');
        $staff = Staff::pluck('name', 'id');
        // A cell starting with = + - @ could run as a formula in Excel, so it is marked as plain text.
        $safe = fn ($v) => (is_string($v) && $v !== '' && strpbrk($v[0], '=+-@')) ? "'" . $v : $v;

        return response()->streamDownload(function () use ($rows, $clients, $services, $staff, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Time', 'Customer', 'Service', 'Barber', 'Booked', 'Price (PHP)']);
            $total = 0.0;
            foreach ($rows as $a) {
                $total += (float) $a->price;
                fputcsv($out, [$a->appt_date, substr((string) $a->appt_time, 0, 5), $safe($clients[$a->client_id] ?? ''), $safe($services[$a->service_id] ?? ''), $safe($staff[$a->staff_id] ?? ''), $a->source, number_format((float) $a->price, 2, '.', '')]);
            }
            fputcsv($out, ['TOTAL', '', '', '', '', $rows->count() . ' visits', number_format($total, 2, '.', '')]);
            fclose($out);
        }, 'sales_' . $from . '_to_' . $to . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // One CSV with only the chosen sections, each with its own title and column headings.
    private function exportSections(Request $request, string $from, string $to, ?int $staffId)
    {
        $want = array_values(array_intersect(self::SECTIONS, array_map('trim', explode(',', (string) $request->query('sections')))));
        if (!Auth::user()->isAdmin()) {
            $want = array_values(array_diff($want, ['barbers']));   // barber figures are for the admin only
        }
        if (!$want) {
            return response()->json(['error' => 'Choose at least one section to download.'], 422);
        }

        $d = $this->compute($from, $to, $staffId);
        $k = $d['kpi'];
        $c = $d['change'];
        $chg = fn ($v) => $v === null ? 'new' : ($v > 0 ? '+' . $v . '%' : $v . '%');
        $n = fn ($v) => number_format((float) $v, 2, '.', '');
        $safe = fn ($v) => (is_string($v) && $v !== '' && strpbrk($v[0], '=+-@')) ? "'" . $v : $v;

        $sections = [];
        foreach ($want as $key) {
            switch ($key) {
                case 'kpi':
                    $sections[] = ['Summary numbers', ['Measure', 'Value', 'Change vs previous period'], [
                        ['Total sales (PHP)', $n($k['sales']), $chg($c['sales'])],
                        ['Completed visits', $k['visits'], $chg($c['visits'])],
                        ['Customers served', $k['customers'], $chg($c['customers'])],
                        ['Average sale per visit (PHP)', $n($k['averageSale']), ''],
                        ['Average spend per customer (PHP)', $n($k['spendPerCustomer']), ''],
                        ['Visits per customer', $k['visitsPerCustomer'], ''],
                        ['Customers per day', $k['customersPerDay'], ''],
                    ]];
                    break;
                case 'sales':
                    $sections[] = ['Sales per ' . $d['range']['group'], ['Period', 'Sales (PHP)', 'Visits'],
                        array_map(fn ($r) => [$r['label'], $n($r['sales']), $r['visits']], $d['series'])];
                    break;
                case 'services':
                    $sections[] = ['Sales by service', ['Service', 'Visits', 'Sales (PHP)'],
                        $d['byService']->map(fn ($r) => [$safe($r['name']), $r['visits'], $n($r['sales'])])->all()];
                    break;
                case 'status':
                    $sections[] = ['Bookings by status', ['Status', 'Bookings'],
                        array_map(fn ($s, $v) => [ucfirst($s), $v], array_keys($d['status']), array_values($d['status']))];
                    break;
                case 'mix':
                    $sections[] = ['New and returning, cancellations, how they booked', ['Measure', 'Value'], [
                        ['New customers', $k['newCustomers']],
                        ['Returning customers', $k['returningCustomers']],
                        ['Cancelled bookings', $d['status']['cancelled']],
                        ['No-shows', $d['status']['no-show']],
                        ['Cancellation and no-show rate (%)', $k['lostRate']],
                        ['Booked online', $d['source']['online']],
                        ['Booked as walk-in', $d['source']['walkIn']],
                    ]];
                    break;
                case 'days':
                    $sections[] = ['Busiest days', ['Day', 'Bookings', 'Completed visits', 'Sales (PHP)'],
                        array_map(fn ($r) => [$r['day'], $r['bookings'], $r['visits'], $n($r['sales'])], $d['byDay'])];
                    break;
                case 'times':
                    $hours = [];
                    foreach ($d['heat'] as $row) {
                        foreach ($row as $h => $v) {
                            if ($v > 0) {
                                $hours[$h] = true;
                            }
                        }
                    }
                    $hours = array_keys($hours);
                    sort($hours);
                    $label = fn ($h) => sprintf('%02d:00', $h);
                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                    $sections[] = ['Busiest times (bookings per day and hour)', array_merge(['Day'], array_map($label, $hours)),
                        array_map(fn ($i) => array_merge([$days[$i]], array_map(fn ($h) => $d['heat'][$i][$h], $hours)), range(0, 6))];
                    break;
                case 'barbers':
                    $sections[] = ['Barbers', ['Barber', 'Visits', 'Customers', 'Average sale (PHP)', 'Sales (PHP)'],
                        $d['byBarber']->map(fn ($r) => [$safe($r['name']), $r['visits'], $r['customers'], $n($r['average']), $n($r['sales'])])->all()];
                    break;
                case 'customers':
                    $sections[] = ['Top customers', ['Customer', 'Visits', 'Spent (PHP)'],
                        $d['topCustomers']->map(fn ($r) => [$safe($r['name']), $r['visits'], $n($r['spent'])])->all()];
                    break;
            }
        }

        $name = 'analytics_' . (count($want) === 1 ? $want[0] . '_' : '') . $from . '_to_' . $to . '.csv';
        return response()->streamDownload(function () use ($sections, $from, $to, $d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [config('clipshop.name') . ' analytics']);
            fputcsv($out, ['Period', $from . ' to ' . $to]);
            fputcsv($out, ['Barber', $d['scope']['name']]);
            foreach ($sections as [$title, $head, $rows]) {
                fputcsv($out, []);
                fputcsv($out, [$title]);
                fputcsv($out, $head);
                foreach ($rows as $r) {
                    fputcsv($out, $r);
                }
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
