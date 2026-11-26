<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // Model => Policy mappings (future use)
    ];

    /**
     * Register authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        /**
         * ---------------------------------------------------------
         * SUPER ADMIN BYPASS
         * ---------------------------------------------------------
         * Super Admin can do everything — no exceptions.
         */
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        /**
         * ---------------------------------------------------------
         * REPORTS
         * ---------------------------------------------------------
         * Admins can view reports (Super Admin already allowed)
         */
        Gate::define('view-reports', function ($user) {
            return $user->hasAnyRole(['Admin', 'Accountant']);
        });

        /**
         * ---------------------------------------------------------
         * INVOICES (FINANCIAL / LEGAL)
         * ---------------------------------------------------------
         * Only Admins & Super Admins
         */
        // V4-P2: move a client invoice between Issued / Paid / Staff payments done.
        // Super Admin passes via Gate::before; Accountant explicitly.
        Gate::define('update-invoice-status', function ($user) {
            return $user->hasRole('Accountant');
        });

        Gate::define('manage-invoices', function ($user) {
            return $user->hasAnyRole(['Admin', 'Accountant']);
        });

        /**
         * ---------------------------------------------------------
         * CHARGE RATE (FINANCIAL)
         * ---------------------------------------------------------
         * Super Admin (via bypass) + Accountant only.
         * Admin is intentionally excluded.
         */
        Gate::define('view-charge-rate', function ($user) {
            return $user->hasRole('Accountant');
        });

        /**
         * ---------------------------------------------------------
         * GUARD PERSONAL DETAILS
         * ---------------------------------------------------------
         * Everyone except Moderator (Super Admin via bypass;
         * Admin + Accountant here). Moderator gets the restricted
         * Name / Address / Badge / Expiry guard view in Phase 3.
         */
        Gate::define('view-guard-details', function ($user) {
            return $user->hasAnyRole(['Admin', 'Accountant']);
        });

        /**
         * ---------------------------------------------------------
         * GUARD STATEMENT (PAYROLL PDF)
         * ---------------------------------------------------------
         * Super Admin (via bypass) + Accountant only. Admin excluded.
         */
        Gate::define('view-guard-statement', function ($user) {
            return $user->hasRole('Accountant');
        });

        /**
         * ---------------------------------------------------------
         * GUARD PAYMENTS (V3-P4)
         * ---------------------------------------------------------
         * Write access to the event guard pay & payment sheet.
         * Super Admin (via bypass) + Accountant only.
         *
         * READ access is deliberately NOT gated here: the sheet is
         * readable by any role that can view events, including
         * Moderator, even though it shows bank details. That is a
         * recorded, intentional exception to view-guard-details.
         */
        // V6-P4: Admin added (confirmed). This gate also covers shift Expense
        // (see/edit) everywhere it is used, so Admin now sees expenses too.
        Gate::define('edit-guard-payments', function ($user) {
            return $user->hasAnyRole(['Accountant', 'Admin']);
        });

        /**
         * ---------------------------------------------------------
         * ADMIN DESK (V8)
         * ---------------------------------------------------------
         * Pending tasks and shift handoffs: the people who actually
         * run the shift rota. Admin here, Super Admin via the bypass
         * above. Accountant and Moderator are deliberately excluded.
         */
        Gate::define('manage-admin-tasks', function ($user) {
            return $user->hasRole('Admin');
        });

        /**
         * ---------------------------------------------------------
         * EXECUTIVE HOMEPAGE
         * ---------------------------------------------------------
         * Super Admin only (passes via the bypass above; all other
         * roles are denied).
         */
        Gate::define('view-executive', function ($user) {
            return false;
        });

        /**
         * ---------------------------------------------------------
         * FUTURE EXTENSIONS (placeholders)
         * ---------------------------------------------------------
         * Examples:
         *
         * Gate::define('manage-payroll', fn ($user) => $user->hasRole('Admin'));
         * Gate::define('view-audit-logs', fn ($user) => $user->hasRole('Admin'));
         */
    }
}
