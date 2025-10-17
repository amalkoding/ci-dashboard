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
});

// Route untuk UI dengan filter auth dan role
$routes->group('user', ['filter' => ['auth', 'role:admin']], function ($routes) {
    $routes->get('/', 'User::index');
    $routes->get('create', 'User::create');
    $routes->get('edit/(:num)', 'User::edit/$1');
});
