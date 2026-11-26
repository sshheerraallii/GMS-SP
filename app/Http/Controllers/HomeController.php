<?php

namespace App\Http\Controllers;

use App\Models\AdminHandoff;
use App\Models\AdminTask;
use App\Models\EventShift;
use App\Services\AdminPerformanceReport;
use Illuminate\Http\Request;

/**
 * V6-P3: homepage — company-wide hours assigned to guards, from the 1st of
 * the current month up to today (Europe/London, same clock as Executive).
 *
 * No money anywhere on this page; visible to every logged-in role.
 * Hours are computed exactly as on the Executive page: cancelled shifts and
 * shifts without both times are excluded, break is subtracted, overnight
 * shifts roll past midnight. Temporary guards have no shift rows, so they
 * never count (same as Executive).
 *
 * Drill-down: event-wise (event -> guard -> shifts) or client-wise
 * (client -> event -> guard -> shifts).
 */
class HomeController extends Controller
{
    public function index(Request $request)
    {
        $tz    = 'Europe/London';
        $from  = now($tz)->startOfMonth()->toDateString();
        $to    = now($tz)->toDateString();
        $group = $request->input('group') === 'client' ? 'client' : 'event';

        $shifts = EventShift::query()
            ->with([
                'event:id,event_name,client_id',
                'event.client:id,name,color',
                // Soft-deleted guards' past shifts still carry real hours.
                'securityGuard' => fn ($q) => $q->withTrashed()->select('id', 'fullname'),
            ])
            ->whereNull('cancelled_at')
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->whereBetween('date', [$from, $to])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        // event_id => ['id','name','client_id','client_name','client_color','hours','shift_count','guards' => [...]]
        $events = [];

        foreach ($shifts as $shift) {
            $hours = $this->shiftNetHours($shift);
            $eid   = (int) $shift->event_id;
            $gid   = (int) $shift->guard_id;

            if (!isset($events[$eid])) {
                $events[$eid] = [
                    'id'           => $eid,
                    'name'         => $shift->event?->event_name ?? ('Event #' . $eid),
                    'client_id'    => (int) ($shift->event?->client_id ?? 0),
                    'client_name'  => $shift->event?->client?->name ?? '—',
                    'client_color' => $shift->event?->client?->color,
                    'hours'        => 0.0,
                    'shift_count'  => 0,
                    'guards'       => [],
                ];
            }

            if (!isset($events[$eid]['guards'][$gid])) {
                $events[$eid]['guards'][$gid] = [
                    'id'          => $gid,
                    'name'        => $shift->securityGuard?->fullname ?? ('Guard #' . $gid),
                    'hours'       => 0.0,
                    'shift_count' => 0,
                    'shifts'      => [],
                ];
            }

            $events[$eid]['hours']       += $hours;
            $events[$eid]['shift_count'] += 1;
            $events[$eid]['guards'][$gid]['hours']       += $hours;
            $events[$eid]['guards'][$gid]['shift_count'] += 1;
            $events[$eid]['guards'][$gid]['shifts'][] = [
                'date'     => $shift->date?->format('Y-m-d'),
                'start'    => substr((string) $shift->start_time, 0, 5),
                'end'      => substr((string) $shift->end_time, 0, 5),
                'break'    => (float) ($shift->break_hours ?? 0),
                'location' => $shift->location,
                'hours'    => $hours,
            ];
        }

        // Sort: events A-Z, guards A-Z inside each event; round accumulated totals.
        foreach ($events as &$ev) {
            $ev['hours'] = round($ev['hours'], 2);
            foreach ($ev['guards'] as &$g) {
                $g['hours'] = round($g['hours'], 2);
            }
            unset($g);
            $ev['guards'] = collect($ev['guards'])->sortBy(fn ($g) => mb_strtolower($g['name']))->values()->all();
        }
        unset($ev);

        $events = collect($events)->sortBy(fn ($e) => mb_strtolower($e['name']))->values();

        $clients = $events->groupBy('client_id')->map(fn ($evs) => [
            'id'          => (int) $evs->first()['client_id'],
            'name'        => $evs->first()['client_name'],
            'color'       => $evs->first()['client_color'],
            'hours'       => round($evs->sum('hours'), 2),
            'shift_count' => $evs->sum('shift_count'),
            'guard_count' => $evs->flatMap(fn ($e) => collect($e['guards'])->pluck('id'))->unique()->count(),
            'events'      => $evs->values()->all(),
        ])->sortBy(fn ($c) => mb_strtolower($c['name']))->values();

        return view('home', array_merge($this->adminDesk($request), [
            'group'   => $group,
            'from'    => $from,
            'to'      => $to,
            'events'  => $events,
            'clients' => $clients,
            'totals'  => [
                'hours'  => round($events->sum('hours'), 2),
                'shifts' => $shifts->count(),
                'guards' => $shifts->pluck('guard_id')->unique()->count(),
                'events' => $events->count(),
            ],
        ]));
    }

    /**
     * V8-P2: the admin desk blocks on the homepage — pending tasks.
     * Admin + Super Admin only; every other role gets an empty set and the
     * blocks are not rendered.
     */
    private function adminDesk(Request $request): array
    {
        $user = $request->user();
        $off  = [
            'showAdminDesk'      => false,
            'myTasks'            => collect(),
            'allTasks'           => collect(),
            'assignableAdmins'   => collect(),
            'showCompletedTasks' => false,
            'taskFilterUser'     => null,
            'recentHandoffs'     => collect(),
            'handoffBlocked'     => 0,
            'handoffPreview'     => null,
            'myWeek'             => null,
            'myWeekRow'          => null,
            'myWeekBookings'     => collect(),
        ];

        if (!$user || !$user->can('manage-admin-tasks')) {
            return $off;
        }

        $isSuper        = $user->hasRole('Super Admin');
        $showCompleted  = $isSuper && $request->input('tasks_completed') === '1';
        $taskFilterUser = $isSuper && $request->filled('tasks_user') ? (int) $request->input('tasks_user') : null;

        $myTasks = AdminTask::query()
            ->with(['creator:id,name', 'assignee:id,name'])
            ->pending()
            ->where('assigned_to_user_id', $user->id)
            ->orderBy('created_at')
            ->get();

        $all = AdminTask::query()
            ->with(['creator:id,name', 'assignee:id,name', 'completer:id,name'])
            ->when($showCompleted,
                fn ($q) => $q->where('status', AdminTask::COMPLETED),
                fn ($q) => $q->pending()
            )
            ->when($taskFilterUser, fn ($q) => $q->where('assigned_to_user_id', $taskFilterUser))
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        // V8-P3: the last 24h of handoffs, newest first, everybody's.
        $recentHandoffs = AdminHandoff::query()
            ->with('user:id,name')
            ->where('created_at', '>=', now()->subDay())
            ->orderByDesc('id')
            ->get();

        // What a handoff submitted right now would account for.
        $window  = AdminHandoff::windowFor((int) $user->id);
        $totals  = AdminHandoff::bookingTotals((int) $user->id, $window['from'], $window['to']);

        // V8-P4: this admin's own week (same figures as the Super Admin report).
        $myWeek = AdminPerformanceReport::week($request->input('week'));
        $myRow  = AdminPerformanceReport::rows($myWeek, (int) $user->id)->first() ?? [
            'user_id'        => (int) $user->id,
            'name'           => $user->name,
            'roles'          => '',
            'exists'         => true,
            'hours_booked'   => 0.0,
            'shifts_booked'  => 0,
            'tasks_created'  => 0,
            'tasks_done'     => 0,
            'tasks_passed'   => 0,
            'tasks_received' => 0,
            'handoffs'       => 0,
        ];

        return [
            'showAdminDesk'      => true,
            'myWeek'             => $myWeek,
            'myWeekRow'          => $myRow,
            'myWeekBookings'     => AdminPerformanceReport::bookings((int) $user->id, $myWeek),
            'myTasks'            => $myTasks,
            'allTasks'           => $all,
            'assignableAdmins'   => AdminTask::assignableUsers(),
            'showCompletedTasks' => $showCompleted,
            'taskFilterUser'     => $taskFilterUser,
            'recentHandoffs'     => $recentHandoffs,
            'handoffBlocked'     => $myTasks->count(),
            'handoffPreview'     => [
                'from'   => $window['from'],
                'to'     => $window['to'],
                'first'  => $window['first'],
                'shifts' => $totals['shifts'],
                'hours'  => $totals['hours'],
            ],
        ];
    }

    /** Identical to ExecutiveController::shiftNetHours so both pages agree. */
    private function shiftNetHours(EventShift $shift): float
    {
        if (!$shift->date || !$shift->start_time || !$shift->end_time) {
            return 0.0;
        }

        $start = strtotime((string) $shift->start_time);
        $end   = strtotime((string) $shift->end_time);

        if ($end < $start) {
            $end += 86400;
        }

        $workedHours = ($end - $start) / 3600;
        $breakHours  = (float) ($shift->break_hours ?? 0);

        return round(max($workedHours - max(0, $breakHours), 0), 2);
    }
}
