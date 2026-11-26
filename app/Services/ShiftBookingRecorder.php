<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAssignmentSlot;
use App\Models\EventShift;
use App\Models\SecurityGuard;
use App\Models\ShiftBookingLog;
use Illuminate\Support\Facades\Log;

/**
 * V8-P1 — records who booked or changed each shift.
 *
 * WHY A DIFF AND NOT A COLUMN
 * ---------------------------
 * Every shift save path in this app deletes rows and recreates them:
 * EventController@updateGuards wipes all slots + shifts for the event,
 * @saveGuardSlot wipes the one row, @importAdditionalDays wipes the day.
 * A created_by column would be overwritten every time anybody pressed Save,
 * so the last person to save would be credited with the whole event.
 *
 * Instead: snapshot the event's bookable rows BEFORE the save, snapshot again
 * AFTER, and log only the differences. A row that comes out of a save
 * unchanged produces no log row at all, so attribution never churns — and
 * delete-and-recreate inside one request is invisible, which is exactly right.
 *
 * Usage, inside the controller's transaction:
 *
 *     $before = ShiftBookingRecorder::snapshot($event->id);
 *     ... existing save logic ...
 *     ShiftBookingRecorder::record($event, $before, 'bulk_save');
 *
 * Never throws: a logging problem must not break a shift save.
 */
class ShiftBookingRecorder
{
    /**
     * Every bookable row on the event, cancelled ones included (so a cancel
     * reads as a status change, not as a removal + re-booking).
     *
     * Guard rows come from event_shifts. Temp-phone rows have no event_shifts
     * row at all, so they come from event_assignment_slots (V8 decision A6).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function snapshot(int $eventId): array
    {
        $rows = [];

        try {
            $shifts = EventShift::query()
                ->where('event_id', $eventId)
                ->whereNotNull('guard_id')
                ->whereNotNull('start_time')
                ->whereNotNull('end_time')
                ->get(['id', 'guard_id', 'date', 'start_time', 'end_time', 'break_hours', 'shift_no', 'cancelled_at', 'booked_by_user_id']);

            foreach ($shifts as $s) {
                $rows[] = [
                    'kind'       => 'guard',
                    'date'       => self::d($s->date),
                    'guard_id'   => (int) $s->guard_id,
                    'temp_phone' => null,
                    'start'      => self::t($s->start_time),
                    'end'        => self::t($s->end_time),
                    'break'      => (float) ($s->break_hours ?? 0),
                    'slot_no'    => $s->shift_no !== null ? (int) $s->shift_no : null,
                    'cancelled'  => $s->cancelled_at !== null,
                    'booked_by'  => $s->booked_by_user_id ? (int) $s->booked_by_user_id : null,
                ];
            }

            $slots = EventAssignmentSlot::query()
                ->where('event_id', $eventId)
                ->whereNotNull('temp_phone')
                ->where('temp_phone', '!=', '')
                ->whereNotNull('start_time')
                ->whereNotNull('end_time')
                ->get(['id', 'date', 'slot_no', 'temp_phone', 'start_time', 'end_time', 'break_hours', 'booked_by_user_id']);

            foreach ($slots as $sl) {
                $rows[] = [
                    'kind'       => 'temp',
                    'date'       => self::d($sl->date),
                    'guard_id'   => null,
                    'temp_phone' => self::phone($sl->temp_phone),
                    'start'      => self::t($sl->start_time),
                    'end'        => self::t($sl->end_time),
                    'break'      => (float) ($sl->break_hours ?? 0),
                    'slot_no'    => $sl->slot_no !== null ? (int) $sl->slot_no : null,
                    'cancelled'  => false,
                    'booked_by'  => $sl->booked_by_user_id ? (int) $sl->booked_by_user_id : null,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('ShiftBookingRecorder::snapshot failed: ' . $e->getMessage());
            return [];
        }

        return $rows;
    }

    /**
     * Diff the snapshot against the event's current state and append the log.
     *
     * $source: bulk_save | slot_save | chaseup | import | delete | cancel | event_edit
     */
    public static function record(Event $event, array $before, string $source): void
    {
        try {
            $after   = self::snapshot($event->id);
            $entries = self::diff($before, $after);

            if (!$entries) {
                return;
            }

            $creditIds = collect($entries)->pluck('booked_by')->filter()->unique()->values();
            $creditNames = $creditIds->isEmpty()
                ? collect()
                : \App\Models\User::whereIn('id', $creditIds)->pluck('name', 'id');

            $guardIds = collect($entries)->pluck('guard_id')->filter()->unique()->values();
            $names    = $guardIds->isEmpty()
                ? collect()
                : SecurityGuard::withTrashed()->whereIn('id', $guardIds)->pluck('fullname', 'id');

            $user = auth()->user();
            $now  = now();
            $ip   = substr((string) request()?->ip(), 0, 45);

            $insert = [];

            foreach ($entries as $e) {
                // Credited to whoever the row says, falling back to the person
                // who made the change when the row carries nobody.
                $creditId   = $e['booked_by'] ?? $user?->id;
                $creditName = $e['booked_by']
                    ? ($creditNames[$e['booked_by']] ?? null)
                    : ($user?->name);

                $insert[] = [
                    'event_id'    => $event->id,
                    'event_name'  => mb_substr((string) $event->event_name, 0, 255),
                    'date'        => $e['date'],
                    'kind'        => $e['kind'],
                    'guard_id'    => $e['guard_id'],
                    'guard_name'  => $e['guard_id'] ? mb_substr((string) ($names[$e['guard_id']] ?? ''), 0, 255) : null,
                    'temp_phone'  => $e['temp_phone'],
                    'start_time'  => $e['start'],
                    'end_time'    => $e['end'],
                    'break_hours' => $e['break'],
                    'slot_no'     => $e['slot_no'],
                    'action'      => $e['action'],
                    'hours'       => $e['hours'],
                    'source'           => $source,
                    'credited_user_id' => $creditId,
                    'credited_user_name' => $creditName ? mb_substr((string) $creditName, 0, 255) : null,
                    'user_id'     => $user?->id,
                    'user_name'   => $user ? mb_substr((string) $user->name, 0, 255) : null,
                    'ip'          => $ip ?: null,
                    'created_at'  => $now,
                ];
            }

            // Chunked raw insert: one statement, no model events, nothing to
            // cascade. The log is append-only by construction.
            foreach (array_chunk($insert, 200) as $chunk) {
                ShiftBookingLog::insert($chunk);
            }
        } catch (\Throwable $e) {
            Log::warning('ShiftBookingRecorder::record failed: ' . $e->getMessage());
        }
    }

    /**
     * Work out what changed between two snapshots.
     *
     *  1. Exact match on date + person + start + end: unchanged. Only a
     *     cancel/un-cancel or a break change is logged (zero hours).
     *  2. Leftovers, within the same date, same person: the times moved —
     *     'time_changed', zero hours, original booker keeps the credit.
     *  3. Leftovers, within the same date, different person: someone was
     *     swapped in — 'guard_swapped', credited (finding cover is work).
     *  4. Still-unmatched new row: 'assigned', credited.
     *  5. Still-unmatched old row: 'removed', zero hours.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function diff(array $before, array $after): array
    {
        $key = fn (array $r) => $r['kind'] . '|' . $r['date'] . '|' . ($r['guard_id'] ?? 'T' . $r['temp_phone'])
            . '|' . $r['start'] . '|' . $r['end'];

        $oldByKey = [];
        foreach ($before as $r) {
            $oldByKey[$key($r)][] = $r;
        }

        $out        = [];
        $newLeft    = [];
        $matchedOld = [];

        foreach ($after as $r) {
            $k = $key($r);

            if (!empty($oldByKey[$k])) {
                $old = array_shift($oldByKey[$k]);
                $matchedOld[] = $old;

                if ($old['cancelled'] !== $r['cancelled']) {
                    $out[] = self::entry($r, $r['cancelled'] ? 'cancelled' : 'uncancelled', 0.0);
                } elseif (abs($old['break'] - $r['break']) > 0.001
                    || ($old['booked_by'] ?? null) !== ($r['booked_by'] ?? null)) {
                    // Break changed, or the booking was re-credited to someone
                    // else. Either way: logged, no hours. Hours already
                    // credited in a past week never move (V8 decision A5).
                    $out[] = self::entry($r, 'edited', 0.0);
                }

                continue;
            }

            $newLeft[] = $r;
        }

        $oldLeft = [];
        foreach ($oldByKey as $rows) {
            foreach ($rows as $r) {
                $oldLeft[] = $r;
            }
        }

        // Pair leftovers date by date.
        $newByDate = [];
        foreach ($newLeft as $i => $r) {
            $newByDate[$r['date']][] = $i;
        }
        $oldByDate = [];
        foreach ($oldLeft as $i => $r) {
            $oldByDate[$r['date']][] = $i;
        }

        $newUsed = [];
        $oldUsed = [];

        // Same person, times moved.
        foreach ($newByDate as $date => $newIdx) {
            foreach ($newIdx as $ni) {
                if (isset($newUsed[$ni])) {
                    continue;
                }
                $person = $newLeft[$ni]['guard_id'] ?? 'T' . $newLeft[$ni]['temp_phone'];

                foreach (($oldByDate[$date] ?? []) as $oi) {
                    if (isset($oldUsed[$oi])) {
                        continue;
                    }
                    $oldPerson = $oldLeft[$oi]['guard_id'] ?? 'T' . $oldLeft[$oi]['temp_phone'];

                    if ($person === $oldPerson && $newLeft[$ni]['kind'] === $oldLeft[$oi]['kind']) {
                        $newUsed[$ni] = true;
                        $oldUsed[$oi] = true;
                        $out[] = self::entry($newLeft[$ni], 'time_changed', 0.0);
                        break;
                    }
                }
            }
        }

        // Different person on a row that existed: a swap.
        foreach ($newByDate as $date => $newIdx) {
            foreach ($newIdx as $ni) {
                if (isset($newUsed[$ni])) {
                    continue;
                }

                foreach (($oldByDate[$date] ?? []) as $oi) {
                    if (isset($oldUsed[$oi])) {
                        continue;
                    }
                    $newUsed[$ni] = true;
                    $oldUsed[$oi] = true;
                    $out[] = self::entry($newLeft[$ni], 'guard_swapped', self::netHours($newLeft[$ni]));
                    break;
                }
            }
        }

        // Genuinely new.
        foreach ($newLeft as $i => $r) {
            if (!isset($newUsed[$i])) {
                $out[] = self::entry($r, 'assigned', self::netHours($r));
            }
        }

        // Gone for good.
        foreach ($oldLeft as $i => $r) {
            if (!isset($oldUsed[$i])) {
                $out[] = self::entry($r, 'removed', 0.0);
            }
        }

        return $out;
    }

    private static function entry(array $r, string $action, float $hours): array
    {
        return [
            'kind'       => $r['kind'],
            'date'       => $r['date'],
            'guard_id'   => $r['guard_id'],
            'temp_phone' => $r['temp_phone'],
            'start'      => $r['start'],
            'end'        => $r['end'],
            'break'      => $r['break'],
            'slot_no'    => $r['slot_no'],
            'action'     => $action,
            'hours'      => round($hours, 2),
            'booked_by'  => $r['booked_by'] ?? null,
        ];
    }

    /** Same formula as HomeController / ExecutiveController, so totals agree. */
    public static function netHours(array $r): float
    {
        if (empty($r['start']) || empty($r['end'])) {
            return 0.0;
        }

        $start = strtotime((string) $r['start']);
        $end   = strtotime((string) $r['end']);

        if ($end === false || $start === false) {
            return 0.0;
        }

        if ($end < $start) {
            $end += 86400;
        }

        $worked = ($end - $start) / 3600;

        return round(max($worked - max(0, (float) ($r['break'] ?? 0)), 0), 2);
    }

    private static function d($date): string
    {
        if ($date instanceof \DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return substr((string) $date, 0, 10);
    }

    private static function t($time): string
    {
        return substr((string) $time, 0, 5);
    }

    private static function phone($phone): string
    {
        return mb_substr(trim((string) $phone), 0, 32);
    }
}
