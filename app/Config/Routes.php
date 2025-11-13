<?php

namespace Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes = Services::routes();

$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Auth');
$routes->setDefaultMethod('login');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);

// Route untuk Home
$routes->get('/', 'Auth::login');

// Route untuk Auth
$routes->get('auth/login', 'Auth::login');
$routes->post('auth/login', 'Auth::processLogin');
$routes->get('auth/logout', 'Auth::logout');

// Route untuk Dashboard
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);

// Route untuk API using resource
$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'auth'], function ($routes) {
    $routes->resource('users', ['controller' => 'UserController', 'filter' => 'role:admin']);

    // Custom routes for data and delete-all
    $routes->post('users/data', 'UserController::data', ['filter' => 'role:admin']);
    $routes->post('users/delete-all', 'UserController::deleteAll', ['filter' => 'role:admin']);

    // Routes untuk Units API
    $routes->resource('units', ['controller' => 'UnitController', 'filter' => 'role:admin']);
    $routes->post('units/data', 'UnitController::data', ['filter' => 'role:admin']);
    $routes->post('units/delete-all', 'UnitController::deleteAll', ['filter' => 'role:admin']);

    // Routes untuk Bidangs API
    $routes->resource('bidangs', ['controller' => 'BidangController', 'filter' => 'role:admin']);
    $routes->post('bidangs/data', 'BidangController::data', ['filter' => 'role:admin']);
    $routes->post('bidangs/delete-all', 'BidangController::deleteAll', ['filter' => 'role:admin']);

    // Routes untuk Temuans API
    $routes->resource('temuans', ['controller' => 'TemuanController', 'filter' => 'role:admin,auditor,spi,unit_kerja,direktur']);
    $routes->post('temuans/data', 'TemuanController::data', ['filter' => 'role:admin,auditor,spi,unit_kerja,direktur']);
    $routes->post('temuans/delete-all', 'TemuanController::deleteAll', ['filter' => 'role:admin']);
});

// Route untuk UI dengan filter auth dan role
$routes->group('user', ['filter' => ['auth', 'role:admin']], function ($routes) {
    $routes->get('/', 'User::index');
    $routes->get('create', 'User::create');
    $routes->get('edit/(:num)', 'User::edit/$1');
});

// Routes untuk UI Units
$routes->group('unit', ['filter' => ['auth', 'role:admin']], function ($routes) {
    $routes->get('/', 'Unit::index');
    $routes->get('create', 'Unit::create');
    $routes->get('edit/(:num)', 'Unit::edit/$1');
});

// Routes untuk UI Bidangs
$routes->group('bidang', ['filter' => ['auth', 'role:admin']], function ($routes) {
    $routes->get('/', 'Bidang::index');
    $routes->get('create', 'Bidang::create');
    $routes->get('edit/(:num)', 'Bidang::edit/$1');
});

// Routes untuk UI Temuans
$routes->group('temuan', ['filter' => ['auth', 'role:admin,auditor,spi,unit_kerja,direktur']], function ($routes) {
    $routes->get('/', 'Temuan::index');
    $routes->get('create', 'Temuan::create');
    $routes->get('edit/(:num)', 'Temuan::edit/$1');
});
