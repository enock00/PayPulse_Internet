<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\MpesaCallbackController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerSubscriptionController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminWifiPackageController;
use App\Http\Controllers\AdminPaymentController;
use App\Http\Controllers\AdminSubscriptionController;
use App\Http\Controllers\AdminRouterController;

Route::get('/', [CustomerPortalController::class, 'index'])
    ->name('home');

Route::post('/checkout', [CustomerPortalController::class, 'checkout'])
    ->name('customer.checkout');

Route::post('/mpesa/callback', [MpesaCallbackController::class, 'handle'])
    ->name('mpesa.callback');

Route::get('/payment-status/{payment}', [CustomerPortalController::class, 'paymentStatus'])
    ->middleware('signed')
    ->name('customer.payment.status');

// Customer authentication
Route::prefix('customer')->name('customer.')->group(function () {

    Route::middleware('guest:customer')->group(function () {

        Route::get('/login', [CustomerAuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/login', [CustomerAuthController::class, 'sendOtp'])
            ->middleware('throttle:5,1')
            ->name('otp.send');

        Route::get('/verify-otp', [CustomerAuthController::class, 'showVerify'])
            ->name('otp.form');

        Route::post('/verify-otp', [CustomerAuthController::class, 'verifyOtp'])
            ->middleware('throttle:10,1')
            ->name('otp.verify');
    });

    Route::middleware('auth:customer')->group(function () {

        Route::get('/dashboard', [CustomerAuthController::class, 'dashboard'])
            ->name('dashboard');

        Route::post('/logout', [CustomerAuthController::class, 'logout'])
            ->name('logout');

        // Customer subscriptions
        Route::get('/subscriptions', [CustomerSubscriptionController::class, 'index'])
            ->name('subscriptions.index');

        Route::get('/subscriptions/{subscription}', [CustomerSubscriptionController::class, 'show'])
            ->whereNumber('subscription')
            ->name('subscriptions.show');

        // Change the device connected to a subscription
        Route::post('/subscriptions/{subscription}/device-change', [CustomerSubscriptionController::class, 'changeDevice'])
            ->whereNumber('subscription')
            ->name('subscriptions.device-change');
    });

});



// Admin authentication and dashboard
Route::prefix('admin')->name('admin.')->group(function () {

    // Admin login
    Route::get('/login', [AdminAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');

    // Protected admin pages
    Route::middleware('auth:web')->group(function () {

        // Admin dashboard
        Route::get('/dashboard', [AdminAuthController::class, 'dashboard'])
            ->name('dashboard');

        // Customer management
        Route::get('/customers', [AdminCustomerController::class, 'index'])
            ->name('customers.index');
        
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])
            ->whereNumber('customer')
            ->name('customers.show');

        // Admin logout
        Route::post('/logout', [AdminAuthController::class, 'logout'])
            ->name('logout');

        Route::get('/wifi-packages', [AdminWifiPackageController::class, 'index'])
            ->name('wifi-packages.index');

        Route::get('/wifi-packages/create', [AdminWifiPackageController::class, 'create'])
            ->name('wifi-packages.create');

        Route::post('/wifi-packages', [AdminWifiPackageController::class, 'store'])
            ->name('wifi-packages.store');

        Route::get('/wifi-packages/{wifiPackage}/edit', [AdminWifiPackageController::class, 'edit'])
            ->whereNumber('wifiPackage')
            ->name('wifi-packages.edit');

        Route::put('/wifi-packages/{wifiPackage}', [AdminWifiPackageController::class, 'update'])
            ->whereNumber('wifiPackage')
            ->name('wifi-packages.update');

            // Payment management
        Route::get('/payments', [AdminPaymentController::class, 'index'])
            ->name('payments.index');

        Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])
            ->whereNumber('payment')
            ->name('payments.show');

            // Subscription management
        Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])
            ->name('subscriptions.index');

        Route::get('/subscriptions/{subscription}', [AdminSubscriptionController::class, 'show'])
            ->whereNumber('subscription')
            ->name('subscriptions.show');

        Route::patch(
                '/subscriptions/{subscription}/assign-router',
                [AdminSubscriptionController::class, 'assignRouter']
            )
                ->whereNumber('subscription')
                ->name('subscriptions.assign-router');

        // MikroTik Router Management
        Route::resource('routers', AdminRouterController::class)
            ->except(['destroy']);

        Route::patch('/routers/{router}/toggle-status', [AdminRouterController::class, 'toggleStatus'])
            ->whereNumber('router')
            ->name('routers.toggle-status');

        Route::post(
                '/routers/{router}/test-connection',
                [AdminRouterController::class, 'testConnection']
            )
                ->whereNumber('router')
                ->name('routers.test-connection');


    });
});
