<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V8-P2: pending tasks carried across admin shifts.
 *
 * admin_tasks holds current state; admin_task_events is an append-only
 * activity log. The log is what the weekly performance report counts, so a
 * task that is completed, reopened by Super Admin and completed again keeps
 * both completions on the record instead of overwriting the first.
 *
 * No foreign keys on user columns: a deleted user must not take the history
 * of their work with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_tasks', function (Blueprint $table) {
            $table->id();
            $table->text('body');

            $table->unsignedBigInteger('assigned_to_user_id');
            $table->unsignedBigInteger('created_by_user_id')->nullable();

            // pending | completed
            $table->string('status', 12)->default('pending');

            $table->text('completion_note')->nullable();
            $table->unsignedBigInteger('completed_by_user_id')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->unsignedBigInteger('reopened_by_user_id')->nullable();
            $table->timestamp('reopened_at')->nullable();

            $table->timestamps();

            $table->index(['assigned_to_user_id', 'status'], 'at_assignee_status_idx');
            $table->index('status', 'at_status_idx');
            $table->index('created_at', 'at_created_idx');
        });

        Schema::create('admin_task_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('task_id');

            // created | completed | passed_on | reopened | edited | deleted
            $table->string('action', 16);
            $table->text('note')->nullable();

            // passed_on / created: who it landed on.
            $table->unsignedBigInteger('to_user_id')->nullable();

            // Who did it.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name', 255)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at'], 'ate_user_created_idx');
            $table->index(['to_user_id', 'created_at'], 'ate_to_user_created_idx');
            $table->index(['task_id', 'id'], 'ate_task_idx');
            $table->index(['action', 'created_at'], 'ate_action_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_task_events');
        Schema::dropIfExists('admin_tasks');
    }
};
