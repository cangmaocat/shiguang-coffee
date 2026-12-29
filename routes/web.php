<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 页面路由（拾光咖啡 · 到店自提点单）
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'splash']);
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register']);

Route::middleware('auth')->group(function () {
    Route::get('/home', [PageController::class, 'home']);
    Route::get('/home-a', [PageController::class, 'homeA']);
    Route::get('/home-b', [PageController::class, 'homeB']);
    Route::get('/home-c', [PageController::class, 'homeC']);
    Route::get('/menu', [PageController::class, 'menu']);
    Route::get('/product/{id?}', [PageController::class, 'product'])->whereNumber('id');
    Route::get('/product-large', [PageController::class, 'productLarge']);
    Route::get('/spec-modal', [PageController::class, 'specModal']);
    Route::get('/favorite-toast', [PageController::class, 'favoriteToast']);
    Route::get('/cart', [PageController::class, 'cart']);
    Route::get('/checkout', [PageController::class, 'checkout']);
    Route::get('/payment-success/{order}', [PageController::class, 'paymentSuccess'])->whereNumber('order');
    Route::get('/profile', [PageController::class, 'profile']);
    Route::get('/orders', [PageController::class, 'orders']);
    Route::get('/member', [PageController::class, 'member']);
    Route::get('/search', [PageController::class, 'search']);
    Route::get('/launch-icon', [PageController::class, 'launchIcon']);
});

/*
|--------------------------------------------------------------------------
| 公开接口
|--------------------------------------------------------------------------
*/
Route::prefix('api/auth')->middleware('throttle:20,1')->group(function () {
    Route::post('/code', [AuthController::class, 'sendCode']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/demo-login', [AuthController::class, 'demoLogin']);
});

Route::prefix('api')->group(function () {
    Route::get('/home', [CatalogController::class, 'home']);
    Route::get('/menu', [CatalogController::class, 'menu']);
    Route::get('/products/{id}', [CatalogController::class, 'product'])->whereNumber('id');
});

// 后端总入口：直接访问 /api 时展示服务状态、接口目录与测试账号（不再返回 404）。
Route::get('/api', [OverviewController::class, 'index'])->name('api.overview');
Route::get('/api/', [OverviewController::class, 'index']);

/*
|--------------------------------------------------------------------------
| 需登录接口
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('api')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/cart', [CartController::class, 'show']);
    Route::post('/cart/items', [CartController::class, 'add']);
    Route::match(['put', 'patch', 'post'], '/cart/items/{item}', [CartController::class, 'updateItem'])->whereNumber('item');
    Route::delete('/cart/items/{item}', [CartController::class, 'deleteItem'])->whereNumber('item');
    Route::post('/cart/coupon', [CartController::class, 'coupon']);
    Route::post('/cart/note', [CartController::class, 'note']);
    Route::post('/cart/invoice', [CartController::class, 'invoice']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
    Route::post('/orders/{order}/confirm', [OrderController::class, 'confirm'])->whereNumber('order');
    Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder'])->whereNumber('order');
    Route::post('/orders/{order}/after-sale', [OrderController::class, 'afterSale'])->whereNumber('order');

    Route::get('/me', [UserController::class, 'profile']);
    Route::get('/me/favorites', [UserController::class, 'favorites']);
    Route::post('/products/{product}/favorite', [UserController::class, 'toggleFavorite'])->whereNumber('product');
    Route::get('/me/coupons', [UserController::class, 'coupons']);
    Route::post('/me/coupons/claim', [UserController::class, 'claimCoupon']);
    Route::get('/me/addresses', [UserController::class, 'addresses']);
    Route::get('/me/rewards', [UserController::class, 'rewards']);
    Route::post('/me/rewards/{reward}/redeem', [UserController::class, 'redeem'])->whereNumber('reward');

    Route::get('/me/search', [UserController::class, 'search']);
    Route::get('/search', [UserController::class, 'search']);
    Route::delete('/me/search-history', [UserController::class, 'clearHistory']);
    Route::delete('/me/search-history/{history}', [UserController::class, 'deleteHistory'])->whereNumber('history');

    // AI 咖啡顾问（每用户/每分钟最多 30 次提问）
    Route::post('/ai/recommend', [AiController::class, 'recommend'])->middleware('throttle:30,1');
});
