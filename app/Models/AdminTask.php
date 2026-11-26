<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * V8-P2: a piece of unfinished admin work. Always has an admin on it.
 *
 * A pending task blocks its holder from submitting a shift handoff
 * (V8 decision C15) — they must complete it or pass it on first.
 */
class AdminTask extends Model
{
    protected $table = 'admin_tasks';

    public const PENDING   = 'pending';
    public const COMPLETED = 'completed';

    protected $fillable = [
        'body',
        'assigned_to_user_id',
        'created_by_user_id',
        'status',
        'completion_note',
        'completed_by_user_id',
        'completed_at',
        'reopened_by_user_id',
        'reopened_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'reopened_at'  => 'datetime',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AdminTaskEvent::class, 'task_id')->orderBy('id');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** Does this user currently hold anything unfinished? (handoff block) */
    public static function pendingCountFor(int $userId): int
    {
        return (int) static::query()
            ->where('assigned_to_user_id', $userId)
            ->where('status', self::PENDING)
            ->count();
    }

    /**
     * Who a task may be assigned to: Admin + Super Admin only
     * (V8 decision B8).
     *
     * @return Collection<int,User>
     */
    public static function assignableUsers(): Collection
    {
        return User::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->filter(fn (User $u) => $u->hasAnyRole(['Admin', 'Super Admin']))
            ->values();
    }

    public static function isAssignable(int $userId): bool
    {
        $user = User::find($userId);

        return $user !== null && $user->hasAnyRole(['Admin', 'Super Admin']);
    }
}
