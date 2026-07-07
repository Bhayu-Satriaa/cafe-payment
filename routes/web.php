<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Route;

// Landing Page
Route::get('/', [HomeController::class, 'index'])->name('home');

// Public QR code pages (no auth needed — for printing & scanning)
Route::get('/qr/all', [CashierController::class, 'qrCodeAll'])->name('qr.all');
Route::get('/qr/{tableCode}', [CashierController::class, 'qrCode'])->name('qr.public');

// Customer Routes
Route::get('/takeaway', [MenuController::class, 'takeaway'])->name('menu.takeaway');
Route::get('/meja/{tableCode}', [MenuController::class, 'index'])->name('menu.index');
Route::get('/cek-pesanan', [OrderController::class, 'historyPage'])->name('order.history');
Route::get('/order/{orderNumber}', [OrderController::class, 'status'])->name('order.status');
Route::get('/order/{order}/receipt', [OrderController::class, 'receipt'])->name('order.receipt.public');
Route::get('/order/{order}/thermal-receipt', [OrderController::class, 'thermalReceipt'])->name('order.thermal-receipt');
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/api/table/{tableCode}/orders', [OrderController::class, 'tableOrders'])->name('api.tableOrders');
    Route::get('/api/orders/by-phone', [OrderController::class, 'ordersByPhone']);
});

Route::post('/meja/{tableCode}/order', [OrderController::class, 'store'])->middleware('throttle:customer-order')->name('order.store');

Route::middleware('throttle:customer-action')->group(function () {
    Route::post('/order/{order}/cancel', [OrderController::class, 'cancel'])->name('order.cancel');
    Route::post('/order/{order}/confirm-payment', [OrderController::class, 'confirmPayment'])->name('order.confirmPayment');
});

// Stricter rate limit for phone verification (prevent brute-force)
Route::post('/order/{order}/verify-phone', [OrderController::class, 'verifyPhone'])
    ->middleware('throttle:phone-verify')
    ->name('order.verifyPhone');

Route::middleware('throttle:customer-poll')->group(function () {
    Route::get('/order/{order}/check-payment', [OrderController::class, 'checkPayment'])->name('order.checkPayment');
    Route::get('/order/{order}/generate-qr', [OrderController::class, 'generateQr'])->name('order.generateQr');
    Route::match(['get', 'post'], '/api/orders/batch-status', [OrderController::class, 'batchStatus']);
});

// Auth routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Profile — accessible to all authenticated roles
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Cashier Routes
Route::middleware(['auth', 'role:cashier,kitchen,owner,superadmin'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/dashboard', [CashierController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/data', [CashierController::class, 'dashboardData'])->name('dashboard.data');
    Route::post('/order/{order}/bayar', [CashierController::class, 'billPay'])->name('order.bayar');

    // Order status actions
    Route::patch('/order/{order}/status', [CashierController::class, 'updateStatus'])->name('order.status');
    Route::post('/order/{order}/verify-payment', [CashierController::class, 'verifyPayment'])->name('order.verifyPayment');
    Route::post('/order/{order}/cancel', [CashierController::class, 'cancelOrder'])->name('order.cancel');
    Route::post('/orders/{order}/close', [CashierController::class, 'closeOrder'])->name('order.close');
    Route::get('/orders/{order}/receipt', [CashierController::class, 'receipt'])->name('order.receipt');

    // Menu management
    Route::get('/menu', [CashierController::class, 'menu'])->name('menu');
    Route::post('/menu', [CashierController::class, 'menuStore'])->name('menu.store');
    Route::patch('/menu/{menu}', [CashierController::class, 'menuUpdate'])->name('menu.update');
    Route::delete('/menu/{menu}', [CashierController::class, 'menuDelete'])->name('menu.delete');
    Route::post('/addons', [CashierController::class, 'addonStore'])->name('addons.store');
    Route::patch('/addons/{addon}', [CashierController::class, 'addonUpdate'])->name('addons.update');
    Route::delete('/addons/{addon}', [CashierController::class, 'addonDelete'])->name('addons.delete');

    // Menu categories
    Route::post('/categories', [CashierController::class, 'categoryStore'])->name('categories.store');
    Route::patch('/categories/{menuCategory}', [CashierController::class, 'categoryUpdate'])->name('categories.update');
    Route::delete('/categories/{menuCategory}', [CashierController::class, 'categoryDelete'])->name('categories.destroy');

    // Table management
    Route::get('/tables/manage', [CashierController::class, 'tablesManage'])->name('tables.manage');
    Route::post('/tables', [CashierController::class, 'tableStore'])->name('tables.store');
    Route::patch('/tables/{table}', [CashierController::class, 'tableUpdate'])->name('tables.update');
    Route::delete('/tables/{table}', [CashierController::class, 'tableDelete'])->name('tables.delete');
    Route::get('/qr/{tableCode}', [CashierController::class, 'qrCode'])->name('qr');

    // Open Bill
    Route::get('/open-bill', [CashierController::class, 'tables'])->name('open-bill');

    // Order (simple)
    Route::get('/order', [CashierController::class, 'orderSimple'])->name('order');
    Route::post('/order', [CashierController::class, 'orderStoreSimple'])->name('order.store.simple');

    // Item served toggle (shared with kitchen)
    Route::post('/order-item/{orderItem}/served', [KitchenController::class, 'markServed'])->name('item.served');
    Route::delete('/order-item/{id}', [CashierController::class, 'deleteItem'])->name('item.delete');

    // Open Bill order form
    Route::get('/open-bill/{table}', [CashierController::class, 'orderForm'])->name('order.form');
    Route::post('/open-bill/{table}', [CashierController::class, 'orderStore'])->name('order.store');

    // History
    Route::get('/history', [CashierController::class, 'history'])->name('history');
});

// Super Admin Routes
Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/owners', [SuperAdminController::class, 'owners'])->name('owners');
    Route::post('/owner', [SuperAdminController::class, 'storeOwner'])->name('owner.store');
    Route::patch('/owner/{user}', [SuperAdminController::class, 'updateOwner'])->name('owner.update');
    Route::patch('/owner/{user}/toggle', [SuperAdminController::class, 'toggleOwner'])->name('owner.toggle');
    Route::post('/owner/{user}/reset-password', [SuperAdminController::class, 'resetOwnerPassword'])->name('owner.reset-password');
    Route::get('/transactions', [SuperAdminController::class, 'transactions'])->name('transactions');
    Route::get('/transactions/export', [SuperAdminController::class, 'exportTransactions'])->name('transactions.export');
    Route::get('/audit-logs', [SuperAdminController::class, 'auditLogs'])->name('audit-logs');
    Route::get('/billing', [SuperAdminController::class, 'billing'])->name('billing');
    Route::post('/billing/settings', [SuperAdminController::class, 'billingSettingUpdate'])->name('billing.settings.update');
    Route::post('/billing/{invoice}/verify', [SuperAdminController::class, 'billingVerify'])->name('billing.verify');
});

// Owner Routes
Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerController::class, 'dashboard'])->name('dashboard');
    Route::get('/reports', [OwnerController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [OwnerController::class, 'exportReports'])->name('reports.export');
    Route::get('/reports/export-pdf', [OwnerController::class, 'exportReportsPdf'])->name('reports.export-pdf');
    Route::get('/reports/trend-menu', [OwnerController::class, 'trendMenu'])->name('reports.trend-menu');
    Route::get('/hpp', [OwnerController::class, 'hpp'])->name('hpp');
    Route::get('/qris', [OwnerController::class, 'qrisIndex'])->name('qris.index');
    Route::post('/qris/upload', [OwnerController::class, 'qrisUpload'])->name('qris.upload');
    Route::get('/settings', [OwnerController::class, 'settings'])->name('settings');
    Route::post('/settings', [OwnerController::class, 'settingsUpdate'])->name('settings.update');
    Route::get('/billing', [OwnerController::class, 'billing'])->name('billing');
    Route::get('/billing/{invoice}/qr', [OwnerController::class, 'billingQr'])->name('billing.qr');
    Route::post('/billing/{invoice}/pay', [OwnerController::class, 'billingPay'])->name('billing.pay');
    Route::get('/cashiers', [OwnerController::class, 'cashiers'])->name('cashiers');
    Route::post('/cashiers', [OwnerController::class, 'cashierStore'])->name('cashiers.store');
    Route::patch('/cashiers/{user}/toggle', [OwnerController::class, 'cashierToggle'])->name('cashiers.toggle');
    Route::patch('/cashiers/{user}', [OwnerController::class, 'cashierUpdate'])->name('cashiers.update');
    Route::post('/cashiers/{user}/reset-password', [OwnerController::class, 'cashierResetPassword'])->name('cashiers.reset-password');
    Route::delete('/cashiers/{user}', [OwnerController::class, 'cashierDestroy'])->name('cashiers.destroy');
});

// Kitchen Routes
Route::middleware(['auth', 'role:kitchen,owner,superadmin'])->prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/', [KitchenController::class, 'index'])->name('dashboard');
    Route::get('/data', [KitchenController::class, 'indexData'])->name('dashboard.data');
    Route::post('/batch/done', [KitchenController::class, 'markBatchDone'])->name('batch.done');
    Route::post('/order-item/{orderItem}/done', [KitchenController::class, 'markDone'])->name('item.done');
    Route::post('/order-item/{orderItem}/served', [KitchenController::class, 'markServed'])->name('item.served');
    Route::get('/orders', [KitchenController::class, 'orders'])->name('orders');
});
