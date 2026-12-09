<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AdminPanelController;
use App\Http\Controllers\Web\MerchantPanelController;
use App\Http\Controllers\Web\PlanMarketplaceController;
use App\Models\Customer;

Route::middleware('auth')->group(function () {
    // Merchant
    Route::get('/merchant/setup', [MerchantPanelController::class, 'setup'])->name('merchant.setup');
    Route::post('/merchant/setup', [MerchantPanelController::class, 'storeSetup']);
    Route::get('/merchant/dashboard', [MerchantPanelController::class, 'dashboard'])->name('merchant.dashboard');
    Route::get('/merchant/plans', [MerchantPanelController::class, 'plans'])->name('merchant.plans');
    Route::post('/merchant/plans', [MerchantPanelController::class, 'storePlan']);
    Route::get('/merchant/customers', [MerchantPanelController::class, 'customers'])->name('merchant.customers');
    Route::get('/merchant/subscriptions/create', [MerchantPanelController::class, 'createSubscription'])->name('merchant.subscriptions.create');
    Route::post('/merchant/subscriptions', [MerchantPanelController::class, 'storeSubscription'])->name('merchant.subscriptions.store');
    Route::get('/merchant/customers/{customer}/generate-invoice', [MerchantPanelController::class, 'generateInvoice'])->name('merchant.invoice.generate');

    // Customer
    Route::get('/plans', [PlanMarketplaceController::class, 'index'])->name('plans.index');
    Route::post('/plans/{plan}/subscribe', [PlanMarketplaceController::class, 'subscribe'])->name('plans.subscribe');
    Route::get('/plans/my-usage', [PlanMarketplaceController::class, 'myUsage'])->name('plans.usage');
    Route::post('/plans/my-usage', [PlanMarketplaceController::class, 'submitUsage'])->name('plans.usage.submit');

    // Admin
    Route::get('/admin/plans', [AdminPanelController::class, 'plans'])->name('admin.plans');
});

Route::view('/', 'welcome')->name('home');
Route::get('/dashboard-ui', function () {return view('dashboard.merchant');})->name('dashboard-ui');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => view('dashboard'))->name('dashboard');
});

require __DIR__.'/settings.php';