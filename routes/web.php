<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfitLossController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TransporterController;
use App\Http\Controllers\TransporterExpenseController;
use App\Http\Controllers\TransporterRateController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorRateController;
use Illuminate\Support\Facades\Route;

// Public Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// Public Tokenized Shareable Receipt Link (for WhatsApp sharing)
Route::get('/share/receipt/{token}', [ReceiptController::class, 'share'])->name('receipts.share');

// Authenticated ERP Routes
Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Rate Lookup API for Booking Engine
    Route::get('/api/rates/calculate', [BookingController::class, 'calculateRate'])
        ->middleware('permission:bookings.create|bookings.view')
        ->name('api.rates.calculate');

    Route::get('/api/bookings/{booking}/destinations', [DispatchController::class, 'bookingDestinationsJson'])
        ->middleware('permission:dispatches.manage|bookings.view')
        ->name('api.bookings.destinations');

    // Vendors
    Route::get('/vendors/{vendor}/statement-pdf', [VendorController::class, 'statementPdf'])
        ->middleware('permission:masters.view|ledgers.view|reports.view')
        ->name('vendors.statement-pdf');

    Route::middleware('permission:masters.view|masters.manage')->group(function () {
        Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
        Route::get('/vendors/create', [VendorController::class, 'create'])->middleware('permission:masters.manage')->name('vendors.create');
        Route::post('/vendors', [VendorController::class, 'store'])->middleware('permission:masters.manage')->name('vendors.store');
        Route::get('/vendors/{vendor}', [VendorController::class, 'show'])->name('vendors.show');
        Route::get('/vendors/{vendor}/edit', [VendorController::class, 'edit'])->middleware('permission:masters.manage')->name('vendors.edit');
        Route::put('/vendors/{vendor}', [VendorController::class, 'update'])->middleware('permission:masters.manage')->name('vendors.update');
        Route::delete('/vendors/{vendor}', [VendorController::class, 'destroy'])->middleware('permission:masters.manage')->name('vendors.destroy');
        Route::post('/vendors/{vendor}/documents', [VendorController::class, 'uploadDocument'])->middleware('permission:masters.manage')->name('vendors.documents.store');
        Route::delete('/vendors/{vendor}/documents/{document}', [VendorController::class, 'deleteDocument'])->middleware('permission:masters.manage')->name('vendors.documents.destroy');

        // Products, Categories & Units
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->middleware('permission:masters.manage')->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->middleware('permission:masters.manage')->name('products.store');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:masters.manage')->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('permission:masters.manage')->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('permission:masters.manage')->name('products.destroy');
        Route::post('/units', [ProductController::class, 'storeUnit'])->middleware('permission:masters.manage')->name('units.store');
        Route::post('/categories', [ProductController::class, 'storeCategory'])->middleware('permission:masters.manage')->name('categories.store');

        // Cities & Locations
        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
        Route::get('/locations/create', [LocationController::class, 'create'])->middleware('permission:masters.manage')->name('locations.create');
        Route::post('/locations', [LocationController::class, 'store'])->middleware('permission:masters.manage')->name('locations.store');
        Route::get('/locations/{location}', [LocationController::class, 'show'])->name('locations.show');
        Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])->middleware('permission:masters.manage')->name('locations.edit');
        Route::put('/locations/{location}', [LocationController::class, 'update'])->middleware('permission:masters.manage')->name('locations.update');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->middleware('permission:masters.manage')->name('locations.destroy');
        Route::post('/cities', [LocationController::class, 'storeCity'])->middleware('permission:masters.manage')->name('cities.store');

        // Transporters
        Route::get('/transporters', [TransporterController::class, 'index'])->name('transporters.index');
        Route::get('/transporters/create', [TransporterController::class, 'create'])->middleware('permission:masters.manage')->name('transporters.create');
        Route::post('/transporters', [TransporterController::class, 'store'])->middleware('permission:masters.manage')->name('transporters.store');
        Route::get('/transporters/{transporter}', [TransporterController::class, 'show'])->name('transporters.show');
        Route::get('/transporters/{transporter}/edit', [TransporterController::class, 'edit'])->middleware('permission:masters.manage')->name('transporters.edit');
        Route::put('/transporters/{transporter}', [TransporterController::class, 'update'])->middleware('permission:masters.manage')->name('transporters.update');
        Route::delete('/transporters/{transporter}', [TransporterController::class, 'destroy'])->middleware('permission:masters.manage')->name('transporters.destroy');

        // Vehicles
        Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/vehicles/create', [VehicleController::class, 'create'])->middleware('permission:masters.manage')->name('vehicles.create');
        Route::post('/vehicles', [VehicleController::class, 'store'])->middleware('permission:masters.manage')->name('vehicles.store');
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
        Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->middleware('permission:masters.manage')->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->middleware('permission:masters.manage')->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->middleware('permission:masters.manage')->name('vehicles.destroy');
    });

    // Rate Masters
    Route::middleware('permission:rates.view|rates.manage')->group(function () {
        Route::get('/vendor-rates', [VendorRateController::class, 'index'])->name('vendor-rates.index');
        Route::get('/vendor-rates/create', [VendorRateController::class, 'create'])->middleware('permission:rates.manage')->name('vendor-rates.create');
        Route::post('/vendor-rates', [VendorRateController::class, 'store'])->middleware('permission:rates.manage')->name('vendor-rates.store');
        Route::get('/vendor-rates/{vendorRate}', [VendorRateController::class, 'show'])->name('vendor-rates.show');
        Route::get('/vendor-rates/{vendorRate}/edit', [VendorRateController::class, 'edit'])->middleware('permission:rates.manage')->name('vendor-rates.edit');
        Route::put('/vendor-rates/{vendorRate}', [VendorRateController::class, 'update'])->middleware('permission:rates.manage')->name('vendor-rates.update');
        Route::delete('/vendor-rates/{vendorRate}', [VendorRateController::class, 'destroy'])->middleware('permission:rates.manage')->name('vendor-rates.destroy');

        Route::get('/transporter-rates', [TransporterRateController::class, 'index'])->name('transporter-rates.index');
        Route::get('/transporter-rates/create', [TransporterRateController::class, 'create'])->middleware('permission:rates.manage')->name('transporter-rates.create');
        Route::post('/transporter-rates', [TransporterRateController::class, 'store'])->middleware('permission:rates.manage')->name('transporter-rates.store');
        Route::get('/transporter-rates/{transporterRate}', [TransporterRateController::class, 'show'])->name('transporter-rates.show');
        Route::get('/transporter-rates/{transporterRate}/edit', [TransporterRateController::class, 'edit'])->middleware('permission:rates.manage')->name('transporter-rates.edit');
        Route::put('/transporter-rates/{transporterRate}', [TransporterRateController::class, 'update'])->middleware('permission:rates.manage')->name('transporter-rates.update');
        Route::delete('/transporter-rates/{transporterRate}', [TransporterRateController::class, 'destroy'])->middleware('permission:rates.manage')->name('transporter-rates.destroy');
    });

    // Bookings & Receipts
    Route::middleware('permission:bookings.view')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [BookingController::class, 'create'])->middleware('permission:bookings.create')->name('bookings.create');
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('permission:bookings.create')->name('bookings.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->middleware('permission:bookings.edit')->name('bookings.edit');
        Route::put('/bookings/{booking}', [BookingController::class, 'update'])->middleware('permission:bookings.edit')->name('bookings.update');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('permission:bookings.cancel')->name('bookings.cancel');
        Route::post('/bookings/{booking}/invoice', [ReceiptController::class, 'generateTaxInvoice'])->middleware('permission:payments.manage')->name('bookings.generate-invoice');

        Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
        Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
        Route::get('/receipts/{receipt}/pdf', [ReceiptController::class, 'downloadPdf'])->name('receipts.pdf');
    });

    // Dispatches
    Route::middleware('permission:dispatches.view|dispatches.manage')->group(function () {
        Route::get('/dispatches', [DispatchController::class, 'index'])->name('dispatches.index');
        Route::get('/dispatches/create', [DispatchController::class, 'create'])->middleware('permission:dispatches.manage')->name('dispatches.create');
        Route::post('/dispatches', [DispatchController::class, 'store'])->middleware('permission:dispatches.manage')->name('dispatches.store');
        Route::get('/dispatches/{dispatch}', [DispatchController::class, 'show'])->name('dispatches.show');
        Route::patch('/dispatches/{dispatch}/status', [DispatchController::class, 'updateStatus'])->middleware('permission:dispatches.manage')->name('dispatches.status');
        Route::get('/dispatches/{dispatch}/challan', [DispatchController::class, 'challanPdf'])->name('dispatches.challan-pdf');
    });

    // Deliveries
    Route::middleware('permission:deliveries.view|deliveries.manage')->group(function () {
        Route::get('/deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('/deliveries/create', [DeliveryController::class, 'create'])->middleware('permission:deliveries.manage')->name('deliveries.create');
        Route::post('/deliveries', [DeliveryController::class, 'store'])->middleware('permission:deliveries.manage')->name('deliveries.store');
        Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->name('deliveries.show');
    });

    // Vendor Collections
    Route::middleware('permission:payments.view|payments.manage')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create', [PaymentController::class, 'create'])->middleware('permission:payments.manage')->name('payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])->middleware('permission:payments.manage')->name('payments.store');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/api/vendors/{vendor}/bookings', [PaymentController::class, 'vendorBookingsJson'])->name('api.vendors.bookings');
    });

    // Transporter Billing & Payments
    Route::middleware('permission:transporter_finance.manage')->group(function () {
        Route::get('/transporter-expenses', [TransporterExpenseController::class, 'index'])->name('transporter-expenses.index');
        Route::get('/transporter-expenses/{transporterExpense}', [TransporterExpenseController::class, 'show'])->name('transporter-expenses.show');
        Route::put('/transporter-expenses/{transporterExpense}', [TransporterExpenseController::class, 'update'])->name('transporter-expenses.update');
        Route::post('/transporter-expenses/{transporterExpense}/pay', [TransporterExpenseController::class, 'storePayment'])->name('transporter-expenses.pay');
    });

    // Operational Expenses
    Route::middleware('permission:expenses.manage')->group(function () {
        Route::resource('/expenses', ExpenseController::class);
    });

    // Ledgers
    Route::middleware('permission:ledgers.view')->group(function () {
        Route::get('/ledgers/vendors', [LedgerController::class, 'vendors'])->name('ledgers.vendors');
        Route::get('/ledgers/transporters', [LedgerController::class, 'transporters'])->name('ledgers.transporters');
    });

    // Profit & Loss & Reports
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/profit-loss', [ProfitLossController::class, 'index'])->name('profit-loss.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->middleware('permission:reports.export')->name('reports.pdf');
        Route::get('/reports/excel', [ReportController::class, 'exportExcel'])->middleware('permission:reports.export')->name('reports.excel');
    });

    // Administration: Users, Roles, Settings, Audit Logs
    Route::middleware('permission:users.view|users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->middleware('permission:users.manage')->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.manage')->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.manage')->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('permission:users.manage')->name('users.toggle-status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.manage')->name('users.destroy');
    });

    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('audit-logs.index');
});
