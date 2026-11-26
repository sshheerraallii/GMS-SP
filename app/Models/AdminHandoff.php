<?php

namespace App\Models;

use App\Models\ShiftBookingLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V8-P3: a shift handoff. Free text the admin writes, plus a snapshot of
 * what they booked since their own previous handoff.
 *
 * Cannot be submitted while the author still holds a pending task
 * (V8 decision C15) — that rule lives in AdminHandoffController.
 */
class AdminHandoff extends Model
{
    protected $table = 'admin_handoffs';

    protected $fillable = [
        'user_id', 'user_name', 'body',
        'window_from', 'window_to',
        'shifts_booked', 'hours_booked',
    ];

    protected $casts = [
        'window_from'   => 'datetime',
        'window_to'     => 'datetime',
        'hours_booked'  => 'decimal:2',
        'shifts_booked' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The period a new handoff by this user would account for: from their own
     * previous handoff to now. First ever handoff falls back to 24h.
     *
     * @return array{from: Carbon, to: Carbon, first: bool}
     */
    public static function windowFor(int $userId): array
    {
        $last = static::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->value('created_at');

        $to = now();

        return [
            'from'  => $last ? Carbon::parse($last) : $to->copy()->subDay(),
            'to'    => $to,
            'first' => $last === null,
        ];
    }

    /**
     * What that user booked inside a window: the shifts they assigned or
     * swapped someone onto, and the hours those carried.
     *
     * @return array{shifts: int, hours: float}
     */
    public static function bookingTotals(int $userId, Carbon $from, Carbon $to): array
    {
        $rows = static::entryQuery($userId, $from, $to)->get(['hours']);

        return [
            'shifts' => $rows->count(),
            'hours'  => round((float) $rows->sum(fn ($r) => (float) $r->hours), 2),
        ];
    }

    /**
     * Windows butt up against each other (each starts where the previous one
     * ended), so the start is exclusive and the end inclusive. Every query
     * over a window goes through here, so the snapshot taken at submit and
     * the entries shown later can never disagree.
     */
    private static function entryQuery(int $userId, Carbon $from, Carbon $to)
    {
        return ShiftBookingLog::query()
            ->crediting()
            ->where('credited_user_id', $userId)   // V10-P1: credited, not clicked
            ->where('created_at', '>', $from)
            ->where('created_at', '<=', $to);
    }

    /** The individual entries behind this handoff's numbers. */
    public function bookingEntries(): EloquentCollection
    {
        if (!$this->window_from || !$this->window_to) {
            return ShiftBookingLog::query()->whereRaw('1 = 0')->get();
        }

        return static::entryQuery((int) $this->user_id, $this->window_from, $this->window_to)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Entries for many handoffs in ONE query, for the history page.
     *
     * @param  iterable<int,self>  $handoffs
     * @return array<int,\Illuminate\Support\Collection>
     */
    public static function entriesFor($handoffs): array
    {
        $list = collect($handoffs)->filter(fn ($h) => $h->window_from && $h->window_to)->values();

        if ($list->isEmpty()) {
            return [];
        }

        $rows = ShiftBookingLog::query()
            ->crediting()
            ->whereIn('credited_user_id', $list->pluck('user_id')->unique()->values()->all())
            ->where('created_at', '>', $list->min(fn ($h) => $h->window_from))
            ->where('created_at', '<=', $list->max(fn ($h) => $h->window_to))
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $out = [];

        foreach ($list as $h) {
            $out[(int) $h->id] = $rows
                ->filter(fn ($r) => (int) $r->credited_user_id === (int) $h->user_id
                    && $r->created_at > $h->window_from
                    && $r->created_at <= $h->window_to)
                ->values();
        }

        return $out;
    }

    public function who(): string
    {
        return $this->user?->name ?: ($this->user_name ?: ('User #' . $this->user_id));
    }
}
