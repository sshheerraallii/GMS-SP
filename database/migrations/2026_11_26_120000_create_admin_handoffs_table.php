<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V8-P3: end-of-shift handoff from one admin to whoever covers next.
 *
 * window_from / window_to bound the period the handoff accounts for: from
 * that admin's own previous handoff to the moment they submitted this one
 * (V8 decision C14). shifts_booked / hours_booked are snapshotted at submit
 * so the record cannot drift, and the drill-down re-reads
 * shift_booking_logs for that user inside the same window.
 *
 * No foreign key on user_id: a deleted user must not take their handoffs
 * with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_handoffs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');
            $table->string('user_name', 255)->nullable();

            $table->text('body');

            $table->timestamp('window_from')->nullable();
            $table->timestamp('window_to')->nullable();

            $table->integer('shifts_booked')->default(0);
            $table->decimal('hours_booked', 10, 2)->default(0);

            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'ah_user_created_idx');
            $table->index('created_at', 'ah_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_handoffs');
    }
};
