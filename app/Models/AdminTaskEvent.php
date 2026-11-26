<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V8-P2: append-only activity on an admin task. The weekly performance
 * report counts these rows, never the task's current state, so completions
 * and hand-overs stay counted in the week they happened.
 */
class AdminTaskEvent extends Model
{
    protected $table = 'admin_task_events';

    public $timestamps = false;

    protected $fillable = [
        'task_id', 'action', 'note', 'to_user_id', 'user_id', 'user_name', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(AdminTask::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /** Record an action. Never throws: logging must not break the action. */
    public static function record(int $taskId, string $action, ?string $note = null, ?int $toUserId = null): void
    {
        try {
            $user = auth()->user();

            static::create([
                'task_id'    => $taskId,
                'action'     => $action,
                'note'       => $note,
                'to_user_id' => $toUserId,
                'user_id'    => $user?->id,
                'user_name'  => $user ? mb_substr((string) $user->name, 0, 255) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('AdminTaskEvent::record failed: ' . $e->getMessage());
        }
    }
}
