<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('catalog', 'CatalogController::index');
$routes->get('catalog/grid', 'CatalogController::grid');
$routes->get('item/(:segment)', 'ItemController::show/$1');

// Auth routes
$routes->get('login', 'AuthController::loginRedirect');
$routes->get('register', 'AuthController::registerRedirect');
$routes->post('auth/login', 'AuthController::loginWithEmail');
$routes->post('auth/register', 'AuthController::registerWithEmail');
$routes->get('auth/google', 'AuthController::google');
$routes->get('auth/google/callback', 'AuthController::callback');
$routes->post('logout', 'AuthController::logout');

// Cart (session-based, accessible to guests & authenticated users)
$routes->get('cart', 'CartController::index');
$routes->post('cart/add', 'CartController::add');
$routes->post('cart/remove', 'CartController::remove');

// Public payment gateway webhook (CSRF-exempt in Config\Filters)
$routes->post('payment/midtrans/notification', 'PaymentNotificationController::midtrans');

// Checkout & Orders (authenticated only via 'auth' filter)
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->post('checkout/start', 'CheckoutController::start');
    $routes->get('checkout/(:segment)', 'CheckoutController::show/$1');
    $routes->post('checkout/(:segment)/pay', 'CheckoutController::pay/$1');
    $routes->get('checkout/(:segment)/status', 'CheckoutController::status/$1');

    $routes->get('orders', 'OrderController::index');
    $routes->get('orders/(:segment)', 'OrderController::show/$1');
    $routes->post('orders/(:segment)/complete', 'OrderController::complete/$1');
    $routes->get('orders/(:segment)/proof', 'OrderController::proof/$1');
});

// Admin authentication (outside protected 'admin' group)
$routes->get('admin/login', 'Admin\AuthController::loginForm');
$routes->post('admin/login', 'Admin\AuthController::login');

// Admin area (separate admin session via 'admin' filter)
$routes->group('admin', ['filter' => 'admin', 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    $routes->get('/', 'DashboardController::index');
    $routes->post('logout', 'AuthController::logout');
    $routes->get('account', 'AuthController::account');
    $routes->post('account/password', 'AuthController::updatePassword');

    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/data', 'ReportController::data');
    $routes->get('reports/export', 'ReportController::export');

    $routes->get('products', 'ProductController::index');
    $routes->get('products/(:num)/json', 'ProductController::showJson/$1');
    $routes->post('products', 'ProductController::create');
    $routes->post('products/(:num)/update', 'ProductController::update/$1');
    $routes->post('products/(:num)/delete', 'ProductController::delete/$1');

    $routes->get('orders', 'OrderController::index');
    $routes->get('orders/(:segment)/proof', 'OrderController::proof/$1');
    $routes->post('orders/(:num)/ship', 'OrderController::ship/$1');
    $routes->post('orders/(:num)/complete', 'OrderController::complete/$1');

    $routes->get('categories', 'CategoryController::index');
    $routes->post('categories', 'CategoryController::create');
    $routes->post('categories/(:num)/update', 'CategoryController::update/$1');
    $routes->post('categories/(:num)/delete', 'CategoryController::delete/$1');
});

$routes->set404Override(\App\Controllers\NotFoundController::class . '::index');
