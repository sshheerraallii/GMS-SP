<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V9-P1: which shell a user sees.
 *
 *   classic = the existing look, unchanged
 *   v2      = the new look
 *
 * Everyone starts on classic and opts in from the header button, so nobody
 * is moved mid-shift. Rolling the whole thing back is one UPDATE:
 *   UPDATE users SET ui_theme = 'classic';
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'ui_theme')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('ui_theme', 10)->default('classic')->after('contact_email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'ui_theme')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('ui_theme');
            });
        }
    }
};
