<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V8-P1: append-only record of who booked / changed each shift.
 *
 * Deliberately has NO foreign keys. The log must outlive deleted events and
 * guards (it is the source of the admin performance report), and this project
 * has already been bitten once by an ON DELETE CASCADE wiping chaseup notes.
 * event_name and guard_name are snapshotted for the same reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_booking_logs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('event_id');
            $table->string('event_name', 255)->nullable();
            $table->date('date');

            // 'guard' = an event_shifts row; 'temp' = a temp-phone assignment slot.
            $table->string('kind', 10)->default('guard');
            $table->unsignedBigInteger('guard_id')->nullable();
            $table->string('guard_name', 255)->nullable();
            $table->string('temp_phone', 32)->nullable();

            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('break_hours', 5, 2)->default(0);
            $table->integer('slot_no')->nullable();

            // assigned | guard_swapped | time_changed | edited | cancelled | uncancelled | removed
            $table->string('action', 20);

            // Credited hours. Non-zero only for 'assigned' and 'guard_swapped' (V8 A3).
            $table->decimal('hours', 8, 2)->default(0);

            // bulk_save | slot_save | chaseup | import | delete | cancel | event_edit
            $table->string('source', 24)->nullable();

            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name', 255)->nullable();
            $table->string('ip', 45)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at'], 'sbl_user_created_idx');
            $table->index(['event_id', 'date'], 'sbl_event_date_idx');
            $table->index('created_at', 'sbl_created_idx');
            $table->index('action', 'sbl_action_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_booking_logs');
    }
};
