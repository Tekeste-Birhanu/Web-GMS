<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\HomepageContentController;
use App\Http\Controllers\Admin\TestimonialModerationController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ChapaPaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomepageController::class)->name('homepage');
Route::get('/terms', [LegalPageController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [LegalPageController::class, 'privacy'])->name('legal.privacy');
Route::get('/support', [LegalPageController::class, 'support'])->name('legal.support');
Route::post('/locale', LocaleController::class)->name('locale.switch');
Route::get('/payments/chapa/callback/{invoice}', [ChapaPaymentController::class, 'callback'])
    ->whereNumber('invoice')
    ->name('payments.chapa.callback');
Route::post('/payments/chapa/webhook', [ChapaPaymentController::class, 'webhook'])
    ->name('payments.chapa.webhook');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified', 'profile.completed'])->name('dashboard');

Route::middleware(['auth', 'verified', 'profile.completed'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'profile.completed', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/print', [UserManagementController::class, 'print'])->name('users.print');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/export', [AuditLogController::class, 'exportCsv'])->name('audit-logs.export');

    Route::get('/website/homepage', [HomepageContentController::class, 'edit'])->name('website.homepage.edit');
    Route::put('/website/homepage', [HomepageContentController::class, 'update'])->name('website.homepage.update');
    Route::put('/website/settings', [HomepageContentController::class, 'updateSettings'])->name('website.settings.update');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::put('/transactions/payment-methods', [TransactionController::class, 'updatePaymentMethods'])->name('transactions.payment-methods.update');

    Route::get('/testimonials', [TestimonialModerationController::class, 'index'])->name('testimonials.index');
    Route::patch('/testimonials/{feedback}/approve', [TestimonialModerationController::class, 'approve'])->name('testimonials.approve');
    Route::patch('/testimonials/{feedback}/unapprove', [TestimonialModerationController::class, 'unapprove'])->name('testimonials.unapprove');
});

Route::middleware(['auth', 'verified', 'profile.completed'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::middleware('role:customer')->group(function () {
        Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
        Route::post('/payments/chapa/initialize/{invoice}', [ChapaPaymentController::class, 'initialize'])
            ->whereNumber('invoice')
            ->name('payments.chapa.initialize');
        Route::post('/payments/offline/submit/{invoice}', [InvoiceController::class, 'submitCustomerPayment'])
            ->whereNumber('invoice')
            ->name('payments.offline.submit');

        Route::patch('/service-requests/{serviceRequest}/cancel', [ServiceRequestController::class, 'cancel'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.cancel');

        Route::post('/service-requests/{serviceRequest}/feedback', [ServiceRequestController::class, 'submitFeedback'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.feedback.submit');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::middleware('role:customer,receptionist,chief_mechanic')->group(function () {
        Route::get('/service-requests/create', [ServiceRequestController::class, 'create'])->name('service-requests.create');
        Route::post('/service-requests', [ServiceRequestController::class, 'store'])->name('service-requests.store');
    });

    Route::middleware('role:receptionist,chief_mechanic')->group(function () {
        Route::get('/service-requests/customer-search', [ServiceRequestController::class, 'customerSearch'])
            ->name('service-requests.customer-search');
    });

    Route::middleware('role:customer,receptionist,chief_mechanic,mechanic')->group(function () {
        Route::get('/service-requests', [ServiceRequestController::class, 'index'])->name('service-requests.index');
        Route::get('/service-requests/{serviceRequest}', [ServiceRequestController::class, 'show'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.show');
    });

    Route::middleware('role:customer,receptionist,admin')->group(function () {
        Route::get('/receipts/{invoice}', [InvoiceController::class, 'showReceipt'])
            ->whereNumber('invoice')
            ->name('receipts.show');
        Route::get('/receipts/{invoice}/download', [InvoiceController::class, 'downloadReceipt'])
            ->whereNumber('invoice')
            ->name('receipts.download');
    });

    Route::middleware('role:customer,receptionist,admin')->group(function () {
        Route::get('/payments/offline/proof/{invoice}', [InvoiceController::class, 'showCustomerPaymentProof'])
            ->whereNumber('invoice')
            ->name('payments.offline.proof.show');
    });

    Route::middleware('role:mechanic,chief_mechanic')->group(function () {
        Route::post('/service-requests/{serviceRequest}/part-requests', [ServiceRequestController::class, 'requestPart'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.part-requests.store');
        Route::patch('/part-requests/{partRequest}/receive', [ServiceRequestController::class, 'receivePartRequest'])
            ->whereNumber('partRequest')
            ->name('service-requests.part-requests.receive');
    });

    Route::middleware('role:receptionist')->group(function () {
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    });

    Route::middleware('role:receptionist,chief_mechanic')->group(function () {
        Route::patch('/service-requests/{serviceRequest}/assign', [ServiceRequestController::class, 'assign'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.assign');
    });

    Route::middleware('role:inventory_manager')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/requests', [InventoryController::class, 'requests'])->name('requests');
        Route::get('/create', [InventoryController::class, 'create'])->name('create');
        Route::post('/', [InventoryController::class, 'store'])->name('store');
        Route::get('/{part}/ledger', [InventoryController::class, 'ledger'])->name('ledger');
        Route::get('/{part}/edit', [InventoryController::class, 'edit'])->name('edit');
        Route::patch('/{part}', [InventoryController::class, 'update'])->name('update');
        Route::patch('/{part}/status', [InventoryController::class, 'toggleStatus'])->name('toggle-status');
        Route::patch('/part-requests/{partRequest}/issue', [InventoryController::class, 'issuePartRequest'])->name('part-requests.issue');
        Route::patch('/part-requests/{partRequest}/deny', [InventoryController::class, 'denyPartRequest'])->name('part-requests.deny');
    });

    Route::middleware('role:receptionist,chief_mechanic,mechanic')->group(function () {
        Route::patch('/service-requests/{serviceRequest}/status', [ServiceRequestController::class, 'updateStatus'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.update-status');
    });

    Route::middleware('role:receptionist')->group(function () {
        Route::post('/service-requests/{serviceRequest}/invoice', [InvoiceController::class, 'issue'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.invoice.issue');

        Route::patch('/service-requests/{serviceRequest}/invoice/pay', [InvoiceController::class, 'markPaid'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.invoice.pay');
        Route::patch('/payments/offline/approve/{invoice}', [InvoiceController::class, 'approveCustomerPayment'])
            ->whereNumber('invoice')
            ->name('payments.offline.approve');
        Route::patch('/payments/offline/reject/{invoice}', [InvoiceController::class, 'rejectCustomerPayment'])
            ->whereNumber('invoice')
            ->name('payments.offline.reject');
    });
});

require __DIR__.'/auth.php';
