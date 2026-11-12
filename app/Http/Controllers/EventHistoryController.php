<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\SecurityGuard;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * V7: per-event History. Every change to an event's assignments, read straight
 * from audit_logs and written in plain words: who, what, when, from where.
 * Super Admin only.
 */
class EventHistoryController extends Controller
{
    private const TYPES = [
        'event'  => 'App\\Models\\Event',
        'shift'  => 'App\\Models\\EventShift',
        'slot'   => 'App\\Models\\EventAssignmentSlot',
        'chase'  => 'App\\Models\\Chaseup',
    ];

    public function show(Request $request, Event $event)
    {
        $filterDate = $request->filled('date') ? Carbon::parse($request->input('date'))->toDateString() : null;
        $filterUser = $request->filled('user') ? (int) $request->input('user') : null;

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->where(function ($q) use ($event) {
                $q->where(fn ($e) => $e->where('auditable_type', self::TYPES['event'])->where('auditable_id', $event->id))
                  ->orWhere(fn ($r) => $r->whereIn('auditable_type', [self::TYPES['shift'], self::TYPES['slot'], self::TYPES['chase']])
                      ->where(fn ($j) => $j->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(old_values, '$.event_id')) = ?", [(string) $event->id])
                          ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.event_id')) = ?", [(string) $event->id])));
            })
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        $guardIds = collect();
        foreach ($logs as $log) {
            foreach ([$log->old_values, $log->new_values] as $v) {
                if (!is_array($v)) {
                    continue;
                }
                if (!empty($v['guard_id'])) {
                    $guardIds->push((int) $v['guard_id']);
                }
                foreach (['shifts', 'slots'] as $k) {
                    foreach ((array) ($v[$k] ?? []) as $row) {
                        if (!empty($row['guard_id'])) {
                            $guardIds->push((int) $row['guard_id']);
                        }
                    }
                }
            }
        }

        $names = SecurityGuard::withTrashed()
            ->whereIn('id', $guardIds->unique()->values())
            ->pluck('fullname', 'id');

        $entries = $logs->map(fn ($log) => $this->describe($log, $names))
            ->filter()
            ->filter(fn ($e) => !$filterDate || in_array($filterDate, $e['dates'], true))
            ->filter(fn ($e) => !$filterUser || $e['user_id'] === $filterUser)
            ->values();

        $users = $logs->pluck('user')->filter()->unique('id')->sortBy('name')->values();

        $perPage = 100;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $entries->forPage($page, $perPage)->values(),
            $entries->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('events.history', [
            'event'      => $event,
            'entries'    => $paginator,
            'users'      => $users,
            'filterDate' => $filterDate,
            'filterUser' => $filterUser,
        ]);
    }

    /** One audit row → ['when_uk','when_pk','user','user_id','ip','what','details'[],'dates'[],'kind']. */
    private function describe(AuditLog $log, Collection $names): ?array
    {
        $old = is_array($log->old_values) ? $log->old_values : [];
        $new = is_array($log->new_values) ? $log->new_values : [];
        $g = fn ($id) => $id ? ($names[(int) $id] ?? ('Guard #' . $id)) : null;
        $d = fn ($date) => $date ? Carbon::parse(substr((string) $date, 0, 10))->format('D j M') : '';
        $t = fn ($v) => $v ? substr((string) $v, 0, 5) : '--';
        $rowText = function (?array $r) use ($g, $t) {
            if (!$r) {
                return 'empty';
            }
            $who = $g($r['guard_id'] ?? null) ?? (!empty($r['temp_phone']) ? 'TEMP ' . $r['temp_phone'] : 'no guard');
            return $who . ' ' . $t($r['start_time'] ?? null) . '-' . $t($r['end_time'] ?? null)
                . (!empty($r['location']) ? ' @ ' . $r['location'] : '');
        };

        $what = null;
        $details = [];
        $dates = [];
        $kind = 'change';
        $type = $log->auditable_type;

        switch (true) {
            case $log->action === 'assignment_slot_saved':
                $date = $new['date'] ?? $old['date'] ?? null;
                $dates[] = substr((string) $date, 0, 10);
                $slot = $new['slot_no'] ?? $old['slot_no'] ?? '?';
                $before = $old ? $rowText($old) : 'new row';
                $after = $rowText($new);
                $guardChanged = ($old['guard_id'] ?? null) != ($new['guard_id'] ?? null) && !empty($old['guard_id']);
                $what = $d($date) . ', row ' . $slot . ': ' . $before . '  →  ' . $after
                    . (!empty($new['shift_status']) ? ' [' . $new['shift_status'] . ']' : '');
                $kind = $guardChanged ? 'warn' : 'change';
                break;

            case $log->action === 'assignments_saved':
                $key = fn ($s) => ($s['date'] ?? '') . '|' . ($s['guard_id'] ?? '') . '|' . $t($s['start_time'] ?? null) . '|' . $t($s['end_time'] ?? null);
                $oldS = collect($old['shifts'] ?? [])->keyBy($key);
                $newS = collect($new['shifts'] ?? [])->keyBy($key);
                $removed = $oldS->diffKeys($newS);
                $added = $newS->diffKeys($oldS);
                foreach ($removed as $s) {
                    $details[] = 'REMOVED ' . $d($s['date']) . ' ' . $g($s['guard_id']) . ' ' . $t($s['start_time']) . '-' . $t($s['end_time']);
                    $dates[] = $s['date'];
                }
                foreach ($added as $s) {
                    $details[] = 'added ' . $d($s['date']) . ' ' . $g($s['guard_id']) . ' ' . $t($s['start_time']) . '-' . $t($s['end_time']);
                    $dates[] = $s['date'];
                }
                $what = 'Bulk "Save Assignments": ' . $removed->count() . ' shift(s) removed, ' . $added->count() . ' added';
                $kind = $removed->isNotEmpty() ? 'danger' : 'change';
                break;

            case $type === self::TYPES['event'] && $log->action === 'updated':
                $oldDaily = $old['daily_guards'] ?? [];
                $newDaily = $new['daily_guards'] ?? null;
                $oldDaily = is_string($oldDaily) ? (json_decode($oldDaily, true) ?: []) : (array) $oldDaily;
                $newDaily = is_string($newDaily) ? (json_decode($newDaily, true) ?: []) : $newDaily;
                $fields = array_values(array_diff(array_keys($new), ['daily_guards', 'updated_at']));
                if (is_array($newDaily)) {
                    foreach (array_unique(array_merge(array_keys($oldDaily), array_keys($newDaily))) as $day) {
                        $a = $oldDaily[$day] ?? null;
                        $b = $newDaily[$day] ?? null;
                        if ((string) $a !== (string) $b) {
                            $dates[] = $day;
                            $details[] = $d($day) . ': guards needed ' . ($a ?? 'none') . ' → ' . ($b ?? 'DAY REMOVED');
                            if ($b === null || (int) $b < (int) $a) {
                                $kind = 'warn';
                            }
                        }
                    }
                }
                $what = 'Event edited' . ($fields ? ' (' . implode(', ', $fields) . ')' : '')
                    . ($details ? ': day counts changed' : '');
                if (!$fields && !$details) {
                    return null;
                }
                break;

            case $type === self::TYPES['event'] && $log->action === 'created':
                $what = 'Event created';
                break;

            case $type === self::TYPES['event'] && in_array($log->action, ['shift_cancelled', 'shift_uncancelled'], true):
                $dates[] = $new['date'] ?? null;
                $what = ($log->action === 'shift_cancelled' ? 'Cancelled' : 'Un-cancelled') . ' ' . $d($new['date'] ?? null)
                    . ' ' . $g($new['guard_id'] ?? null) . ' ' . $t($new['start'] ?? null) . '-' . $t($new['end'] ?? null);
                $kind = 'warn';
                break;

            case $type === self::TYPES['event'] && $log->action === 'additional_days_imported':
                $what = 'Excel "Import additional days" run';
                $kind = 'warn';
                break;

            case $log->action === 'deleted' && in_array($type, [self::TYPES['shift'], self::TYPES['slot'], self::TYPES['chase']], true):
                $label = [self::TYPES['shift'] => 'shift', self::TYPES['slot'] => 'assignment row', self::TYPES['chase'] => 'chaseup note'][$type];
                $date = substr((string) ($old['date'] ?? ''), 0, 10);
                $dates[] = $date;
                $why = $new['reason'] ?? null;
                $what = 'DELETED ' . $label . ': ' . $d($date) . ' ' . ($g($old['guard_id'] ?? null) ?? 'no guard')
                    . (isset($old['start_time']) ? ' ' . $t($old['start_time']) . '-' . $t($old['end_time'] ?? null) : '')
                    . ($why ? ' (' . str_replace('_', ' ', $why) . ')' : '');
                $kind = 'danger';
                break;

            case $type === self::TYPES['event'] && $log->action === 'deleted':
                $what = 'EVENT DELETED';
                $kind = 'danger';
                break;

            default:
                if ($type === self::TYPES['chase']) {
                    return null; // chaseup note edits are shown on the chaseup page
                }
                $what = ucfirst(str_replace('_', ' ', $log->action));
        }

        $at = Carbon::parse($log->created_at)->utc();

        return [
            'id'      => $log->id,
            'when_uk' => $at->copy()->setTimezone('Europe/London')->format('D j M Y, H:i:s'),
            'when_pk' => $at->copy()->setTimezone('Asia/Karachi')->format('D j M, H:i'),
            'user'    => $log->user?->name ?? 'System / unknown',
            'user_id' => $log->user_id ? (int) $log->user_id : null,
            'ip'      => $log->ip,
            'what'    => $what,
            'details' => $details,
            'dates'   => array_values(array_filter(array_map(fn ($x) => $x ? substr((string) $x, 0, 10) : null, $dates))),
            'kind'    => $kind,
        ];
    }
}
