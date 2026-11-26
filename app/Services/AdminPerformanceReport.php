<?php

namespace App\Services;

use App\Models\AdminHandoff;
use App\Models\AdminTask;
use App\Models\AdminTaskEvent;
use App\Models\ShiftBookingLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * V8-P4 — week-by-week admin performance.
 *
 * Weeks run Monday to Sunday on the UK clock (V8 decision D19), the same
 * clock as the Executive page and the homepage. Timestamps are stored in UTC
 * (config/app.php timezone = UTC), so every window is converted before it
 * touches a created_at column — otherwise a British Summer Time week would
 * be an hour out at both ends.
 *
 * Every number is counted from an append-only log, never from current state:
 * a task completed on Monday and reopened on Friday still counts as a Monday
 * completion, which is what the person actually did that week.
 */
class AdminPerformanceReport
{
    public const TZ = 'Europe/London';

    /**
     * The Monday–Sunday week containing $anchor (a Y-m-d string, or now).
     *
     * @return array{from:Carbon,to:Carbon,from_utc:Carbon,to_utc:Carbon,label:string,prev:string,next:string,is_current:bool}
     */
    public static function week(?string $anchor = null): array
    {
        $local = $anchor
            ? Carbon::parse($anchor, self::TZ)->startOfDay()
            : Carbon::now(self::TZ);

        $from = $local->copy()->startOfWeek(Carbon::MONDAY);
        $to   = $from->copy()->addDays(6)->endOfDay();

        $thisWeek = Carbon::now(self::TZ)->startOfWeek(Carbon::MONDAY);

        return [
            'from'       => $from,
            'to'         => $to,
            'from_utc'   => $from->copy()->setTimezone('UTC'),
            'to_utc'     => $to->copy()->setTimezone('UTC'),
            'label'      => $from->format('D j M') . ' – ' . $to->format('D j M Y'),
            'prev'       => $from->copy()->subWeek()->toDateString(),
            'next'       => $from->copy()->addWeek()->toDateString(),
            'is_current' => $from->toDateString() === $thisWeek->toDateString(),
        ];
    }

    /**
     * One row per admin for the week.
     *
     * Always includes every Admin / Super Admin, even those who did nothing —
     * a blank row is a finding, not a reason to hide the person. Anyone else
     * with activity in the window (an Accountant or Moderator who assigned a
     * shift) is appended, with their role shown.
     *
     * @return Collection<int,array<string,mixed>>
     */
    public static function rows(array $week, ?int $onlyUserId = null): Collection
    {
        [$from, $to] = [$week['from_utc'], $week['to_utc']];

        // V10-P1: credited to whoever the row names, not whoever clicked.
        $booked = ShiftBookingLog::query()
            ->crediting()
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('credited_user_id')
            ->selectRaw('credited_user_id, COUNT(*) as shifts, COALESCE(SUM(hours), 0) as hours')
            ->groupBy('credited_user_id')
            ->get()
            ->keyBy('credited_user_id');

        $completed  = self::countTaskEvents('completed', 'user_id', $from, $to);
        $handedOver = self::countTaskEvents('passed_on', 'user_id', $from, $to);
        $received   = self::countTaskEvents('passed_on', 'to_user_id', $from, $to);
        $created    = self::countTaskEvents('created', 'user_id', $from, $to);

        $handoffs = AdminHandoff::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('user_id, COUNT(*) as c')
            ->groupBy('user_id')
            ->pluck('c', 'user_id');

        // Who to show: the admins, plus anyone else who did something.
        $admins = AdminTask::assignableUsers()->keyBy('id');

        $ids = collect($admins->keys())
            ->merge($booked->keys())
            ->merge($completed->keys())
            ->merge($handedOver->keys())
            ->merge($received->keys())
            ->merge($created->keys())
            ->merge($handoffs->keys())
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique();

        if ($onlyUserId) {
            $ids = $ids->filter(fn ($id) => $id === (int) $onlyUserId);
        }

        if ($ids->isEmpty()) {
            return collect();
        }

        $users = User::query()->with('roles:id,name')->whereIn('id', $ids->all())->get()->keyBy('id');

        // A user row can outlive the user: fall back to the name the log kept.
        $fallback = ShiftBookingLog::query()
            ->whereIn('credited_user_id', $ids->all())
            ->whereNotNull('credited_user_name')
            ->pluck('credited_user_name', 'credited_user_id');

        return $ids->map(function (int $id) use ($users, $fallback, $booked, $completed, $handedOver, $received, $created, $handoffs) {
            $user = $users->get($id);

            return [
                'user_id'        => $id,
                'name'           => $user?->name ?? ($fallback[$id] ?? ('User #' . $id)),
                'roles'          => $user ? $user->roles->pluck('name')->implode(', ') : '—',
                'exists'         => $user !== null,
                'hours_booked'   => round((float) ($booked[$id]->hours ?? 0), 2),
                'shifts_booked'  => (int) ($booked[$id]->shifts ?? 0),
                'tasks_created'  => (int) ($created[$id] ?? 0),
                'tasks_done'     => (int) ($completed[$id] ?? 0),
                'tasks_passed'   => (int) ($handedOver[$id] ?? 0),
                'tasks_received' => (int) ($received[$id] ?? 0),
                'handoffs'       => (int) ($handoffs[$id] ?? 0),
            ];
        })
            // Busiest first, then alphabetical, so ties never shuffle
            // between page loads.
            ->sortBy([
                ['hours_booked', 'desc'],
                ['name', 'asc'],
            ])
            ->values();
    }

    /** @return Collection<int,int> keyed by user id */
    private static function countTaskEvents(string $action, string $column, Carbon $from, Carbon $to): Collection
    {
        return AdminTaskEvent::query()
            ->where('action', $action)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull($column)
            ->selectRaw($column . ' as uid, COUNT(*) as c')
            ->groupBy($column)
            ->pluck('c', 'uid');
    }

    /** Totals across every row, for the header tiles. */
    public static function totals(Collection $rows): array
    {
        return [
            'hours_booked'   => round((float) $rows->sum('hours_booked'), 2),
            'shifts_booked'  => (int) $rows->sum('shifts_booked'),
            'tasks_done'     => (int) $rows->sum('tasks_done'),
            'tasks_passed'   => (int) $rows->sum('tasks_passed'),
            'tasks_received' => (int) $rows->sum('tasks_received'),
            'handoffs'       => (int) $rows->sum('handoffs'),
            'admins'         => $rows->count(),
        ];
    }

    /* ----------------------------------------------------------------- */
    /* Drill-downs                                                        */
    /* ----------------------------------------------------------------- */

    /** The shifts this user booked in the week. */
    public static function bookings(int $userId, array $week): Collection
    {
        return ShiftBookingLog::query()
            ->crediting()
            ->where('credited_user_id', $userId)
            ->whereBetween('created_at', [$week['from_utc'], $week['to_utc']])
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Task activity in the week. $side 'actor' = what they did,
     * 'target' = what landed on them.
     */
    public static function taskEvents(int $userId, array $week, string $action, string $side = 'actor'): Collection
    {
        return AdminTaskEvent::query()
            ->with(['task:id,body,status,assigned_to_user_id', 'toUser:id,name', 'user:id,name'])
            ->where('action', $action)
            ->where($side === 'target' ? 'to_user_id' : 'user_id', $userId)
            ->whereBetween('created_at', [$week['from_utc'], $week['to_utc']])
            ->orderBy('created_at')
            ->get();
    }

    public static function handoffs(int $userId, array $week): Collection
    {
        return AdminHandoff::query()
            ->where('user_id', $userId)
            ->whereBetween('created_at', [$week['from_utc'], $week['to_utc']])
            ->orderBy('created_at')
            ->get();
    }
}
