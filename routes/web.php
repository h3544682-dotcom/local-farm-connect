<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\StockImageController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/', [BuyerController::class, 'index'])->name('home');

// Auth Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.submit');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/inbox', [\App\Http\Controllers\SmsInboxController::class, 'index'])->name('inbox');
    Route::get('/inbox/{id}', [\App\Http\Controllers\SmsInboxController::class, 'show'])->name('inbox.show');
});

Route::get('/buyer/register', [AuthController::class, 'showBuyerRegister'])->name('buyer.register');
Route::post('/buyer/register', [AuthController::class, 'buyerRegister']);

Route::get('/farmer/register', [AuthController::class, 'showFarmerRegister'])->name('farmer.register');
Route::post('/farmer/register', [AuthController::class, 'farmerRegister']);
Route::get('/farmer/login', [AuthController::class, 'showLogin'])->name('farmer.login');

// Buyer Routes
Route::middleware(['auth', 'buyer'])->group(function () {
    Route::get('/buyer/dashboard', [BuyerController::class, 'dashboard'])->name('buyer.dashboard');
    Route::get('/buyer/product/{product}', [BuyerController::class, 'showProduct'])->name('buyer.product.show');
    Route::get('/buyer/cart', [BuyerController::class, 'viewCart'])->name('buyer.cart.view');
    Route::post('/buyer/cart/add/{product}', [BuyerController::class, 'addToCart'])->name('buyer.cart.add');
    Route::post('/buyer/cart/update/{id}', [BuyerController::class, 'updateCart'])->name('buyer.cart.update');
    Route::post('/buyer/cart/remove/{id}', [BuyerController::class, 'removeFromCart'])->name('buyer.cart.remove');
    Route::get('/buyer/checkout', [BuyerController::class, 'checkout'])->name('buyer.checkout');
    Route::post('/buyer/checkout', [BuyerController::class, 'placeOrder'])->name('buyer.order.place');
    Route::get('/buyer/orders', [BuyerController::class, 'orders'])->name('buyer.orders');
    Route::get('/buyer/order/{order}', [BuyerController::class, 'showOrder'])->name('buyer.order.show');
    Route::post('/buyer/location', [BuyerController::class, 'updateLocation'])->name('buyer.location.update');
    Route::post('/buyer/order/{order}/rate', [BuyerController::class, 'rateOrder'])->name('buyer.order.rate');
});

// Farmer Routes
Route::middleware(['auth', 'farmer'])->group(function () {
    Route::get('/farmer/dashboard', [FarmerController::class, 'dashboard'])->name('farmer.dashboard');
    Route::get('/farmer/pin-reset', [FarmerController::class, 'showPinReset'])->name('farmer.pin-reset');
    Route::post('/farmer/pin-reset', [FarmerController::class, 'updatePin'])->name('farmer.pin-reset.update');
    
    Route::get('/farmer/farm-setup', [FarmerController::class, 'showFarmSetup'])->name('farmer.farm-setup');
    Route::post('/farmer/farm-setup', [FarmerController::class, 'storeFarmSetup'])->name('farmer.farm-setup.store');
    
    Route::middleware(['approved'])->group(function () {
        Route::get('/farmer/orders', [FarmerController::class, 'orders'])->name('farmer.orders');
        Route::post('/farmer/orders/{order}/accept', [FarmerController::class, 'acceptOrder'])->name('farmer.orders.accept');
        Route::post('/farmer/orders/{order}/reject', [FarmerController::class, 'rejectOrder'])->name('farmer.orders.reject');
        Route::post('/farmer/orders/{order}/deliver', [FarmerController::class, 'markDelivered'])->name('farmer.orders.deliver');
        Route::post('/farmer/order/{order}/confirm-payment', [FarmerController::class, 'confirmPayment'])->name('farmer.order.confirm_payment');
        
        Route::get('/farmer/products', [FarmerController::class, 'products'])->name('farmer.products');
        Route::post('/farmer/products', [FarmerController::class, 'storeProduct'])->name('farmer.products.store');
        Route::post('/farmer/products/{product}/toggle', [FarmerController::class, 'toggleProduct'])->name('farmer.products.toggle');
        
        Route::get('/farmer/money', [FarmerController::class, 'money'])->name('farmer.money');
    });

    Route::post('/farmer/language', [FarmerController::class, 'updateLanguage'])->name('farmer.language');
});

// Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    
    Route::get('/farmers', [AdminController::class, 'farmers'])->name('admin.farmers');
    Route::post('/farmers/{user}/approve', [AdminController::class, 'approveFarmer'])->name('admin.farmers.approve');
    Route::post('/farmers/{user}/suspend', [AdminController::class, 'suspendFarmer'])->name('admin.farmers.suspend');
    Route::post('/farmers/{user}/reset-pin', [AdminController::class, 'resetFarmerPin'])->name('admin.farmers.reset-pin');
    
    Route::get('/buyers', [AdminController::class, 'buyers'])->name('admin.buyers');
    Route::post('/buyers/{user}/suspend', [AdminController::class, 'suspendBuyer'])->name('admin.buyers.suspend');
    
    Route::get('/orders', [AdminController::class, 'orders'])->name('admin.orders');
    Route::post('/orders/{order}/resolve', [AdminController::class, 'resolveDispute'])->name('admin.orders.resolve');
    
    Route::get('/payouts', [AdminController::class, 'payouts'])->name('admin.payouts');
    Route::post('/payouts/{payout}/retry', [AdminController::class, 'retryPayout'])->name('admin.payouts.retry');
    
    Route::get('/settings', [AdminController::class, 'settings'])->name('admin.settings');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('admin.settings.update');

    Route::get('/products', [AdminController::class, 'products'])->name('admin.products');
    Route::post('/products/{product}', [AdminController::class, 'updateProduct'])->name('admin.products.update');

    // Stock Images
    Route::get('/stock-images', [StockImageController::class, 'index'])->name('admin.stock-images.index');
    Route::post('/stock-images/category', [StockImageController::class, 'storeCategory'])->name('admin.stock-images.category.store');
    Route::delete('/stock-images/category/{category}', [StockImageController::class, 'destroyCategory'])->name('admin.stock-images.category.destroy');
    Route::post('/stock-images/image', [StockImageController::class, 'storeImage'])->name('admin.stock-images.image.store');
    Route::delete('/stock-images/image/{image}', [StockImageController::class, 'destroyImage'])->name('admin.stock-images.image.destroy');
});
