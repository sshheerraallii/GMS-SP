<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V10-P1: who a shift is booked on behalf of.
 *
 * Admins book for each other, so the person credited is chosen on the row,
 * not taken from whoever happens to be signed in. The choice is stored on the
 * row itself (both the slot and the shift, because the save paths write both
 * and event_shifts rows are deleted and recreated constantly), so it survives
 * and is shown back the next time the row is opened.
 *
 * shift_booking_logs gains the credited person alongside the user who
 * actually did it, so the report can credit one and still show the other.
 *
 * No foreign keys: a deleted user must not take the history with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['event_assignment_slots', 'event_shifts'] as $table) {
            if (!Schema::hasColumn($table, 'booked_by_user_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('booked_by_user_id')->nullable()->index();
                });
            }
        }

        Schema::table('shift_booking_logs', function (Blueprint $t) {
            if (!Schema::hasColumn('shift_booking_logs', 'credited_user_id')) {
                $t->unsignedBigInteger('credited_user_id')->nullable()->after('source');
                $t->string('credited_user_name', 255)->nullable()->after('credited_user_id');
            }
        });

        Schema::table('shift_booking_logs', function (Blueprint $t) {
            $t->index(['credited_user_id', 'created_at'], 'sbl_credited_created_idx');
        });
    }

    public function down(): void
    {
        foreach (['event_assignment_slots', 'event_shifts'] as $table) {
            if (Schema::hasColumn($table, 'booked_by_user_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('booked_by_user_id');
                });
            }
        }

        Schema::table('shift_booking_logs', function (Blueprint $t) {
            $t->dropIndex('sbl_credited_created_idx');
            $t->dropColumn(['credited_user_id', 'credited_user_name']);
        });
    }
};
