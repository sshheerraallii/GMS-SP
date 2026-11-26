<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SecurityGuardController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventGuardPaymentController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\GuardInvoiceController;

use App\Http\Controllers\Reports\ReportsHomeController;
use App\Http\Controllers\Reports\EventReportController;
use App\Http\Controllers\Reports\GuardReportController;
use App\Http\Controllers\ChaseupController;

/*
|--------------------------------------------------------------------------
| Public / Guest Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login.login');
    Route::post('/login', [AuthController::class, 'loginPost'])->name('login');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    // V4-P6: notification bell + list
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [\App\Http\Controllers\NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read'])->whereNumber('id')->name('notifications.read');

    /*
    |--------------------------------------------------------------------------
    | Home / Dashboard
    |--------------------------------------------------------------------------
    */
    Route::get('/', [SecurityGuardController::class, 'index'])->name('dashboard');
    // V6-P3: homepage = company-wide hours this month (all roles; no finance).
    Route::get('/home', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');

    /*
    |--------------------------------------------------------------------------
    | V8-P2: Admin pending tasks. Create / complete / pass on: Admin +
    | Super Admin. Reopen / edit / delete: Super Admin only.
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:manage-admin-tasks')
        ->prefix('admin-tasks')
        ->name('admin-tasks.')
        ->group(function () {
            Route::post('/', [\App\Http\Controllers\AdminTaskController::class, 'store'])->name('store');

            Route::post('/{adminTask}/complete', [\App\Http\Controllers\AdminTaskController::class, 'complete'])
                ->whereNumber('adminTask')->name('complete');

            Route::post('/{adminTask}/pass-on', [\App\Http\Controllers\AdminTaskController::class, 'passOn'])
                ->whereNumber('adminTask')->name('passOn');

            Route::post('/{adminTask}/reopen', [\App\Http\Controllers\AdminTaskController::class, 'reopen'])
                ->whereNumber('adminTask')->middleware('role:Super Admin')->name('reopen');

            Route::put('/{adminTask}', [\App\Http\Controllers\AdminTaskController::class, 'update'])
                ->whereNumber('adminTask')->middleware('role:Super Admin')->name('update');

            Route::delete('/{adminTask}', [\App\Http\Controllers\AdminTaskController::class, 'destroy'])
                ->whereNumber('adminTask')->middleware('role:Super Admin')->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | V8-P4: Admin Staff's Performance Report — Super Admin only. Admins see
    | their own week on the homepage instead.
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:Super Admin')
        ->prefix('reports/admin-performance')
        ->name('reports.adminPerformance.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\Reports\AdminPerformanceController::class, 'index'])->name('index');
            Route::get('/excel', [\App\Http\Controllers\Reports\AdminPerformanceController::class, 'exportExcel'])->name('excel');
            Route::get('/pdf', [\App\Http\Controllers\Reports\AdminPerformanceController::class, 'exportPdf'])->name('pdf');
        });

    /*
    |--------------------------------------------------------------------------
    | V8-P3: shift handoffs. Submitting is Admin + Super Admin and is blocked
    | while the author holds a pending task. The full history page and
    | deleting are Super Admin only.
    |--------------------------------------------------------------------------
    */
    Route::post('/handoffs', [\App\Http\Controllers\AdminHandoffController::class, 'store'])
        ->middleware('can:manage-admin-tasks')
        ->name('handoffs.store');

    Route::get('/handoffs', [\App\Http\Controllers\AdminHandoffController::class, 'index'])
        ->middleware('role:Super Admin')
        ->name('handoffs.index');

    Route::delete('/handoffs/{adminHandoff}', [\App\Http\Controllers\AdminHandoffController::class, 'destroy'])
        ->whereNumber('adminHandoff')
        ->middleware('role:Super Admin')
        ->name('handoffs.destroy');

    /*
    |--------------------------------------------------------------------------
    | V9: switch between the classic look and the new one. Per user, saved on
    | the user row, default classic.
    |--------------------------------------------------------------------------
    */
    Route::post('/ui-theme', [\App\Http\Controllers\UiThemeController::class, 'switch'])->name('ui-theme.switch');

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */
    Route::delete('/logout', [AuthController::class, 'logout'])->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Register Admin (keep restricted as you wish)
    |--------------------------------------------------------------------------
    */
    Route::get('/register', [AuthController::class, 'register'])->name('login.register');
    Route::post('/register', [AuthController::class, 'store'])->name('login.register.store');

    /*
    |--------------------------------------------------------------------------
    | Invoices (Client Invoices) — Admin / Super Admin only via Gate
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:manage-invoices')
        ->prefix('invoices')
        ->name('invoices.')
        ->group(function () {

            Route::get('/', [InvoiceController::class, 'index'])->name('index');

            // IMPORTANT: static paths BEFORE "/{invoice}"

            Route::get('/{invoice}', [InvoiceController::class, 'show'])
                ->whereNumber('invoice')
                ->name('show');

            Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])
                ->whereNumber('invoice')
                ->name('edit');

            Route::put('/{invoice}', [InvoiceController::class, 'update'])
                ->whereNumber('invoice')
                ->name('update');

            Route::post('/{invoice}/status', [InvoiceController::class, 'updateStatus'])
                ->whereNumber('invoice')
                ->middleware('can:update-invoice-status')
                ->name('status');

            Route::post('/{invoice}/issue', [InvoiceController::class, 'issue'])
                ->whereNumber('invoice')
                ->name('issue');

            Route::get('/{invoice}/pdf', [InvoiceController::class, 'pdf'])
                ->whereNumber('invoice')
                ->name('pdf');

            Route::get('/{invoice}/download', [InvoiceController::class, 'download'])
                ->whereNumber('invoice')
                ->name('download');
        });

    // Generate draft client invoice for an event (kept outside invoices prefix)
    Route::post('/events/{event}/invoices/generate-draft', [InvoiceController::class, 'generateDraftForEvent'])
        ->whereNumber('event')
        ->name('invoices.generateDraftForEvent')
        ->middleware('can:manage-invoices');

    /*
    |--------------------------------------------------------------------------
    | Guard Invoices (Supplier/Payables) — Admin / Super Admin only via Gate
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:manage-invoices')->group(function () {

        Route::prefix('guard-invoices')->name('guard-invoices.')->group(function () {

            Route::get('/', [GuardInvoiceController::class, 'index'])->name('index');

            Route::get('/{guardInvoice}', [GuardInvoiceController::class, 'show'])
                ->whereNumber('guardInvoice')
                ->name('show');

            Route::get('/{guardInvoice}/edit', [GuardInvoiceController::class, 'edit'])
                ->whereNumber('guardInvoice')
                ->name('edit');

            Route::put('/{guardInvoice}', [GuardInvoiceController::class, 'update'])
                ->whereNumber('guardInvoice')
                ->name('update');

            Route::post('/{guardInvoice}/issue', [GuardInvoiceController::class, 'issue'])
                ->whereNumber('guardInvoice')
                ->name('issue');

            Route::post('/{guardInvoice}/mark-paid', [GuardInvoiceController::class, 'markPaid'])
                ->whereNumber('guardInvoice')
                ->name('mark-paid');

            Route::get('/{guardInvoice}/pdf', [GuardInvoiceController::class, 'pdf'])
                ->whereNumber('guardInvoice')
                ->name('pdf');

            Route::get('/{guardInvoice}/download', [GuardInvoiceController::class, 'download'])
                ->whereNumber('guardInvoice')
                ->name('download');
        });

        // From Event page: bulk generate guard invoices
        Route::post('/events/{event}/guard-invoices/generate', [GuardInvoiceController::class, 'generateForEvent'])
            ->whereNumber('event')
            ->name('events.guard-invoices.generate');
    });

    /*
    |--------------------------------------------------------------------------
    | Reports (Admin / Super Admin only via Gate)
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:view-reports')
        ->prefix('reports')
        ->name('reports.')
        ->group(function () {

            Route::get('/', [ReportsHomeController::class, 'index'])->name('home');

            // Event Reports
            Route::get('/events', [EventReportController::class, 'index'])->name('events.index');

            Route::get('/events/{event}', [EventReportController::class, 'show'])
                ->whereNumber('event')
                ->name('events.show');

            Route::get('/events/{event}/detailed', [EventReportController::class, 'detailed'])
                ->whereNumber('event')
                ->name('events.detailed');

            // Guard Reports
            Route::get('/guards', [GuardReportController::class, 'index'])->name('guards.index');

            Route::get('/guards/{guard}/events/{event}', [GuardReportController::class, 'show'])
                ->whereNumber('guard')
                ->whereNumber('event')
                ->name('guards.show');

            // Guard Statement (date-range payroll PDF) — Super Admin + Accountant only
            Route::get('/guard-statement', [\App\Http\Controllers\Reports\GuardStatementController::class, 'form'])
                ->middleware('can:view-guard-statement')
                ->name('guardStatement.form');
            Route::get('/guard-statement/download', [\App\Http\Controllers\Reports\GuardStatementController::class, 'download'])
                ->middleware('can:view-guard-statement')
                ->name('guardStatement.download');

            /*
             * Guard Payment Report — on-screen, per guard, grouped
             * client- or event-wise. Reads and writes the SAME
             * event_guard_payments rows as the event pay sheet (V3-P4).
             * View: view-reports. Edit: edit-guard-payments.
             * Edit history: Super Admin only.
             */
            Route::get('/guard-payments', [\App\Http\Controllers\Reports\GuardPaymentReportController::class, 'index'])
                ->name('guardPayments.index');
            Route::get('/guard-payments/pdf', [\App\Http\Controllers\Reports\GuardPaymentReportController::class, 'exportPdf'])
                ->name('guardPayments.pdf');
            Route::get('/guard-payments/excel', [\App\Http\Controllers\Reports\GuardPaymentReportController::class, 'exportExcel'])
                ->name('guardPayments.excel');
            // V5: guard-facing copy — hours and sites only, no rates/amounts/totals/payment info.
            Route::get('/guard-payments/guard-copy', [\App\Http\Controllers\Reports\GuardPaymentReportController::class, 'exportGuardCopyPdf'])
                ->name('guardPayments.guardCopy');
            Route::post('/guard-payments/save', [\App\Http\Controllers\Reports\GuardPaymentReportController::class, 'save'])
                ->middleware('can:edit-guard-payments')
                ->name('guardPayments.save');
            Route::post('/guard-payments/client-invoice-received', [\App\Http\Controllers\Reports\GuardPaymentReportController::class, 'saveClientInvoiceReceived'])
                ->middleware('can:edit-guard-payments')
                ->name('guardPayments.clientInvoiceReceived');
            Route::get('/guard-payments/history', [\App\Http\Controllers\Reports\GuardPaymentReportController::class, 'history'])
                ->middleware('role:Super Admin')
                ->name('guardPayments.history');
        });

    /*
    |--------------------------------------------------------------------------
    | V5: Month Wise Guard Payment Report — open to every logged-in role.
    | Editing goes through reports.guardPayments.save (edit-guard-payments).
    |--------------------------------------------------------------------------
    */
    Route::get('/reports/month-guard-payments', [\App\Http\Controllers\Reports\MonthGuardPaymentReportController::class, 'index'])
        ->name('reports.monthGuardPayments.index');

    /*
    |--------------------------------------------------------------------------
    | Security Guards
    |--------------------------------------------------------------------------
    */
    Route::prefix('security-guards')->name('security-guards.')->group(function () {

        Route::middleware('permission:guards.view')->group(function () {
            Route::get('/', [SecurityGuardController::class, 'index'])->name('index');

            Route::get('/{security_guard}', [SecurityGuardController::class, 'show'])
                ->whereNumber('security_guard')
                ->name('show');

            Route::get('/{security_guard}/pdf', [SecurityGuardController::class, 'pdf'])
                ->whereNumber('security_guard')
                ->name('pdf');
        });
        
        Route::get('/{security_guard}/custom-pdf', [SecurityGuardController::class, 'customPdf'])
    ->whereNumber('security_guard')
    ->name('customPdf');
        

        Route::middleware('permission:guards.create')->group(function () {
            Route::get('/create', [SecurityGuardController::class, 'create'])->name('create');
            Route::post('/', [SecurityGuardController::class, 'store'])->name('store');
        });

        Route::middleware('permission:guards.edit')->group(function () {
            Route::get('/{security_guard}/edit', [SecurityGuardController::class, 'edit'])
                ->whereNumber('security_guard')
                ->name('edit');

            Route::match(['put', 'patch'], '/{security_guard}', [SecurityGuardController::class, 'update'])
                ->whereNumber('security_guard')
                ->name('update');
        });

        Route::middleware('permission:guards.delete')->group(function () {
            Route::delete('/{security_guard}', [SecurityGuardController::class, 'destroy'])
                ->whereNumber('security_guard')
                ->name('destroy');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Clients
    |--------------------------------------------------------------------------
    */
    Route::prefix('clients')->name('clients.')->group(function () {

        Route::middleware('permission:clients.view')->group(function () {
            Route::get('/', [ClientController::class, 'index'])->name('index');

            Route::get('/{client}', [ClientController::class, 'show'])
                ->whereNumber('client')
                ->name('show');
        });

        Route::middleware('permission:clients.create')->group(function () {
            Route::get('/create', [ClientController::class, 'create'])->name('create');
            Route::post('/', [ClientController::class, 'store'])->name('store');
        });

        Route::middleware('permission:clients.edit')->group(function () {
            Route::get('/{client}/edit', [ClientController::class, 'edit'])
                ->whereNumber('client')
                ->name('edit');

            Route::match(['put', 'patch'], '/{client}', [ClientController::class, 'update'])
                ->whereNumber('client')
                ->name('update');
        });

        Route::middleware('permission:clients.delete')->group(function () {
            Route::delete('/{client}', [ClientController::class, 'destroy'])
                ->whereNumber('client')
                ->name('destroy');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    */
    Route::prefix('events')->name('events.')->group(function () {

        Route::middleware('permission:events.view')->group(function () {

            Route::get('/', [EventController::class, 'index'])->name('index');

            // V7: who changed what on this event (Super Admin only).
            Route::get('/{event}/history', [\App\Http\Controllers\EventHistoryController::class, 'show'])
                ->whereNumber('event')
                ->middleware('role:Super Admin')
                ->name('history');

            // Excel Staff Sheet (MUST be inside /events prefix, so path is "/events/{event}/staff-sheet")
            Route::get('/{event}/staff-sheet', [EventController::class, 'exportStaffSheet'])
                ->whereNumber('event')
                ->name('staffSheet');
                
                Route::get('/{event}/staff-payment-sheet', [EventController::class, 'exportStaffPaymentSheet'])
    ->whereNumber('event')
    ->name('staffPaymentSheet');
    
    
    Route::get('/{event}/time-sheet', [EventController::class, 'exportTimeSheet'])
    ->whereNumber('event')
    ->name('timeSheet');

            Route::get('/{event}/time-sheet-no-details', [EventController::class, 'exportTimeSheetReduced'])
                ->whereNumber('event')
                ->name('timeSheetReduced');

            Route::get('/{event}/staff-payment-sheet-no-details', [EventController::class, 'exportStaffPaymentSheetReduced'])
                ->whereNumber('event')
                ->name('staffPaymentSheetReduced');

            /*
             * V3-P4 — Guard pay & payment sheet.
             * Read (index/export) inherits permission:events.view, so every
             * role that can see events can read it, Moderator included.
             * Write is gated to Super Admin + Accountant.
             */
            Route::get('/{event}/guard-payments', [EventGuardPaymentController::class, 'index'])
                ->whereNumber('event')
                ->name('guardPayments.index');

            Route::get('/{event}/guard-payments/export', [EventGuardPaymentController::class, 'export'])
                ->whereNumber('event')
                ->name('guardPayments.export');

            Route::post('/{event}/guard-payments', [EventGuardPaymentController::class, 'save'])
                ->whereNumber('event')
                ->middleware('can:edit-guard-payments')
                ->name('guardPayments.save');

            // V6-P4: per-event bulk "mark all unpaid guards paid".
            Route::post('/{event}/guard-payments/mark-all-paid', [EventGuardPaymentController::class, 'markAllPaid'])
                ->whereNumber('event')
                ->middleware('can:edit-guard-payments')
                ->name('guardPayments.markAllPaid');
                

            Route::get('/{event}', [EventController::class, 'show'])
                ->whereNumber('event')
                ->name('show');
        });

        Route::middleware('permission:events.create')->group(function () {
            Route::get('/create', [EventController::class, 'create'])->name('create');
            Route::post('/import-preview', [EventController::class, 'importPreview'])->name('importPreview');
            Route::post('/', [EventController::class, 'store'])->name('store');
        });

        Route::middleware('permission:events.edit')->group(function () {
            Route::get('/{event}/edit', [EventController::class, 'edit'])
                ->whereNumber('event')
                ->name('edit');

            Route::match(['put', 'patch'], '/{event}', [EventController::class, 'update'])
                ->whereNumber('event')
                ->name('update');
                
                Route::post('/{event}/additional-days-preview', [EventController::class, 'additionalDaysPreview'])
    ->whereNumber('event')
    ->name('additionalDaysPreview');

Route::post('/{event}/additional-days-import', [EventController::class, 'importAdditionalDays'])
    ->whereNumber('event')
    ->name('importAdditionalDays');
                
                
        });

        Route::middleware('permission:events.delete')->group(function () {
            Route::delete('/{event}', [EventController::class, 'destroy'])
                ->whereNumber('event')
                ->name('destroy');
        });

        /*
        |--------------------------------------------------------------------------
        | Events – Assign Guards & Schedules
        |--------------------------------------------------------------------------
        */
        Route::middleware('permission:shifts.assign')->group(function () {
            Route::get('/{event}/guards', [EventController::class, 'guards'])
                ->whereNumber('event')
                ->name('guards');

            Route::post('/{event}/update-guards', [EventController::class, 'updateGuards'])
                ->whereNumber('event')
                ->name('updateGuards');
                
                Route::post('/{event}/guards/slot/save', [EventController::class, 'saveGuardSlot'])
    ->whereNumber('event')
    ->name('saveGuardSlot');

            // Permanent delete of a mistaken shift entry (removes shift,
            // chaseup and assignment slot; decrements the day's count).
            Route::post('/{event}/guards/delete-shift', [EventController::class, 'deleteShift'])
                ->whereNumber('event')
                ->name('deleteShift');

            Route::post('/{event}/guards/toggle-cancel', [EventController::class, 'toggleCancelShift'])
                ->whereNumber('event')
                ->name('toggleCancelShift');
                
        });
    });

    /*
    |--------------------------------------------------------------------------
    | ChaseUp
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | Executive homepage (Super Admin only)
    |--------------------------------------------------------------------------
    */
    Route::middleware('can:view-executive')
        ->prefix('executive')
        ->name('executive.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\ExecutiveController::class, 'index'])->name('index');
            Route::post('/events/{event}/charge-rate', [\App\Http\Controllers\ExecutiveController::class, 'setChargeRate'])
                ->whereNumber('event')->name('chargeRate');
            Route::post('/events/{event}/expenses', [\App\Http\Controllers\ExecutiveController::class, 'storeExpense'])
                ->whereNumber('event')->name('expenses.store');
            Route::delete('/expenses/{eventExpense}', [\App\Http\Controllers\ExecutiveController::class, 'deleteExpense'])
                ->whereNumber('eventExpense')->name('expenses.destroy');

            // V4-P3 — company-wide general expenses (Super Admin only, via the group gate).
            Route::post('/general-expenses', [\App\Http\Controllers\ExecutiveController::class, 'storeGeneralExpense'])
                ->name('generalExpenses.store');
            Route::delete('/general-expenses/{generalExpense}', [\App\Http\Controllers\ExecutiveController::class, 'deleteGeneralExpense'])
                ->whereNumber('generalExpense')->name('generalExpenses.destroy');

            // V3-P7 — profit receipts (Super Admin only, via the group gate).
            Route::post('/receipts', [\App\Http\Controllers\ExecutiveController::class, 'storeReceipt'])
                ->name('receipts.store');
            Route::delete('/receipts/{profitReceipt}', [\App\Http\Controllers\ExecutiveController::class, 'deleteReceipt'])
                ->whereNumber('profitReceipt')->name('receipts.destroy');
        });

    Route::prefix('chaseup')->name('chaseup.')->group(function () {
        Route::get('/', [ChaseupController::class, 'index'])->name('index');
        Route::get('/reminders', [ChaseupController::class, 'reminders'])->name('reminders');
        // V3-P5: staff pay-date reminders. Sits beside the shift reminder
        // feed and is likewise available to anyone logged in.
        Route::get('/pay-date-reminders', [EventGuardPaymentController::class, 'payDateReminders'])
            ->name('payDateReminders');
        // V4-P4: add a brand-new shift (one more required slot) from the chaseup sheet.
        Route::post('/shift/add', [ChaseupController::class, 'addShift'])
            ->middleware('permission:shifts.assign')
            ->name('addShift');
        Route::post('/shift/{eventShift}/field', [ChaseupController::class, 'updateField'])
            ->whereNumber('eventShift')
            ->name('updateField');

        Route::get('/shift/{eventShift}/latest-actor', [ChaseupController::class, 'latestActor'])
            ->whereNumber('eventShift')
            ->name('latestActor');

        Route::get('/shift/{eventShift}/history', [ChaseupController::class, 'history'])
            ->whereNumber('eventShift')
            ->name('history');
    });



    /*
    |--------------------------------------------------------------------------
    | User Management
    |--------------------------------------------------------------------------
    */
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::patch('/users/{user}/contact-email', [UserManagementController::class, 'updateContactEmail'])->name('users.contactEmail');
    });

    /*
    |--------------------------------------------------------------------------
    | Optional test route
    |--------------------------------------------------------------------------
    */
    Route::get('/test', fn () => view('test'))->name('test');
});
