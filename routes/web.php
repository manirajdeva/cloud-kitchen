<?php
declare(strict_types=1);

/** @var App\Core\Router $router */

use App\Controllers\Admin;
use App\Controllers\CartController;
use App\Controllers\DeliveryController;
use App\Controllers\HomeController;
use App\Controllers\NewsletterController;
use App\Controllers\PageController;
use App\Controllers\ShopController;

// ---------------------------------------------------------------------------
// Storefront
// ---------------------------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);

// Catalogue
$router->get('/shop', [ShopController::class, 'index']);
$router->get('/category/{slug}', [ShopController::class, 'category']);
$router->get('/product/{slug}', [ShopController::class, 'product']);

// Cart (guest or logged-in; never cached)
$router->get('/cart', [CartController::class, 'show'], ['nocache']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);
$router->post('/cart/coupon', [CartController::class, 'applyCoupon']);
$router->post('/cart/coupon/remove', [CartController::class, 'removeCoupon']);

// Small public actions
$router->post('/pincode-check', [DeliveryController::class, 'check']);
$router->post('/newsletter', [NewsletterController::class, 'subscribe']);

// Information & policy pages (content managed in Admin → Settings)
$router->get('/about', [PageController::class, 'about']);
$router->get('/privacy-policy', [PageController::class, 'privacy']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/refund-policy', [PageController::class, 'refund']);
$router->get('/delivery-policy', [PageController::class, 'delivery']);

// ---------------------------------------------------------------------------
// Admin (every route below except login is forced through AdminMiddleware)
// ---------------------------------------------------------------------------
$router->group(['prefix' => '/admin'], function ($r) {
    $r->get('/login', [Admin\AuthController::class, 'showLogin'], ['nocache']);
    $r->post('/login', [Admin\AuthController::class, 'login'], ['nocache']);
});

$router->group(['prefix' => '/admin', 'middleware' => ['admin']], function ($r) {
    $r->get('/', [Admin\DashboardController::class, 'index']);
    $r->post('/logout', [Admin\AuthController::class, 'logout']);
});
