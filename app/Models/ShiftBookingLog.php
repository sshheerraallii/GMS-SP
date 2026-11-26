<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V8-P1: one append-only row per shift action — who did it, to which shift,
 * and how many hours it credited. Never updated, never deleted by the app.
 *
 * Only 'assigned' and 'guard_swapped' carry hours (V8 decision A3).
 */
class ShiftBookingLog extends Model
{
    protected $table = 'shift_booking_logs';

    public $timestamps = false;

    /** Actions that count as booking work and carry credited hours. */
    public const CREDITING = ['assigned', 'guard_swapped'];

    protected $fillable = [
        'event_id', 'event_name', 'date', 'kind',
        'guard_id', 'guard_name', 'temp_phone',
        'start_time', 'end_time', 'break_hours', 'slot_no',
        'action', 'hours', 'source',
        'credited_user_id', 'credited_user_name',
        'user_id', 'user_name', 'ip', 'created_at',
    ];

    protected $casts = [
        'date'        => 'date',
        'break_hours' => 'decimal:2',
        'hours'       => 'decimal:2',
        'created_at'  => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Who the booking is credited to (may differ from who entered it). */
    public function creditedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'credited_user_id');
    }

    /** True when one admin entered this on another's behalf. */
    public function enteredOnBehalf(): bool
    {
        return $this->credited_user_id
            && $this->user_id
            && (int) $this->credited_user_id !== (int) $this->user_id;
    }

    /** Who the shift was for, however it was booked. */
    public function who(): string
    {
        if ($this->kind === 'temp') {
            return 'TEMP ' . ($this->temp_phone ?: '—');
        }

        return $this->guard_name ?: ('Guard #' . $this->guard_id);
    }

    public function scopeCrediting($query)
    {
        return $query->whereIn('action', self::CREDITING);
    }
}
