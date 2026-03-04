<?php

use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    if (auth()->user()->role === 'customer') {
        return redirect()->route('service-requests.index');
    }

    if (auth()->user()->role === 'inventory_manager') {
        return redirect()->route('inventory.index');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::middleware('role:customer')->group(function () {
        Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');

        Route::patch('/service-requests/{serviceRequest}/cancel', [ServiceRequestController::class, 'cancel'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.cancel');
    });


    Route::middleware('role:admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });
    Route::middleware('role:customer,admin,receptionist')->group(function () {
        Route::get('/service-requests/create', [ServiceRequestController::class, 'create'])->name('service-requests.create');
        Route::post('/service-requests', [ServiceRequestController::class, 'store'])->name('service-requests.store');
    });

    Route::middleware('role:customer,admin,receptionist,chief_mechanic,mechanic')->group(function () {
        Route::get('/service-requests', [ServiceRequestController::class, 'index'])->name('service-requests.index');
        Route::get('/service-requests/{serviceRequest}', [ServiceRequestController::class, 'show'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.show');
    });

    Route::middleware('role:mechanic,chief_mechanic')->group(function () {
        Route::post('/service-requests/{serviceRequest}/part-requests', [ServiceRequestController::class, 'requestPart'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.part-requests.store');
    });

    Route::middleware('role:receptionist')->group(function () {
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    });


    Route::middleware('role:customer,admin,receptionist,chief_mechanic,mechanic')->group(function () {
        Route::get('/receipts/{invoice}', [InvoiceController::class, 'showReceipt'])
            ->whereNumber('invoice')
            ->name('receipts.show');
    });
    Route::middleware('role:admin,receptionist,chief_mechanic')->group(function () {
        Route::patch('/service-requests/{serviceRequest}/assign', [ServiceRequestController::class, 'assign'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.assign');
    });

    Route::middleware('role:inventory_manager')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/create', [InventoryController::class, 'create'])->name('create');
        Route::post('/', [InventoryController::class, 'store'])->name('store');
        Route::get('/{part}/edit', [InventoryController::class, 'edit'])->name('edit');
        Route::patch('/{part}', [InventoryController::class, 'update'])->name('update');
        Route::patch('/{part}/status', [InventoryController::class, 'toggleStatus'])->name('toggle-status');
        Route::patch('/part-requests/{partRequest}/issue', [InventoryController::class, 'issuePartRequest'])->name('part-requests.issue');
        Route::patch('/part-requests/{partRequest}/deny', [InventoryController::class, 'denyPartRequest'])->name('part-requests.deny');
    });

    Route::middleware('role:admin,receptionist,chief_mechanic,mechanic')->group(function () {
        Route::patch('/service-requests/{serviceRequest}/status', [ServiceRequestController::class, 'updateStatus'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.update-status');
    });


    Route::middleware('role:customer,admin,receptionist,chief_mechanic,mechanic')->group(function () {
        Route::get('/receipts/{invoice}', [InvoiceController::class, 'showReceipt'])
            ->whereNumber('invoice')
            ->name('receipts.show');
    });
    Route::middleware('role:admin,receptionist,chief_mechanic')->group(function () {
        Route::post('/service-requests/{serviceRequest}/invoice', [InvoiceController::class, 'issue'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.invoice.issue');
    });

    Route::middleware('role:admin,receptionist')->group(function () {
        Route::patch('/service-requests/{serviceRequest}/invoice/pay', [InvoiceController::class, 'markPaid'])
            ->whereNumber('serviceRequest')
            ->name('service-requests.invoice.pay');
    });
});

require __DIR__.'/auth.php';
