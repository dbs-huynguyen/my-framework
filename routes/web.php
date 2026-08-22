<?php

use Core\Routing\Router;

/** @var Router $router */
$router = app(Router::class);

$router->group(['middleware' => 'web'], function (Router $router) {
    $router->get('/', '\App\Controllers\HomeController@home')->name('home');

    $router->group([
        'namespace' => '\App\Controllers',
        'middleware' => 'guest',
    ], function (Router $router) {
        $router->get('/login', 'AuthController@showLogin')->name('show-login');
        $router->post('/login', 'AuthController@login')->name('login');
        $router->get('/register', 'AuthController@showRegister')->name('show-register');
        $router->post('/register', 'AuthController@register')->name('register');
    });

    $router->delete('/logout', '\App\Controllers\AuthController@logout')->name('logout')->middleware('auth');

    $router->group([
        'as' => 'users.',
        'prefix' => 'users',
        'namespace' => '\App\Controllers',
        'middleware' => ['auth', 'admin'],
    ], function (Router $router) {
        $router->get('/', 'UserController@index')->name('index');
        $router->get('/create', 'UserController@create')->name('create');
        $router->post('/store', 'UserController@store')->name('store');
        $router->get('/{id}', 'UserController@show')->name('show');
        $router->put('/{id}', 'UserController@update')->name('update');
        $router->delete('/{id}', 'UserController@destroy')->name('delete');
    });

    $router->group([
        'as' => 'products.',
        'prefix' => 'products',
        'namespace' => '\App\Controllers',
        'middleware' => ['auth', 'admin'],
    ], function (Router $router) {
        $router->get('/', 'ProductController@index')->name('index');
        $router->get('/create', 'ProductController@create')->name('create');
        $router->post('/store', 'ProductController@store')->name('store');
        $router->get('/sync', 'ProductController@sync')->name('sync');
        $router->get('/{id}', 'ProductController@show')->name('show');
        $router->put('/{id}', 'ProductController@update')->name('update');
        $router->delete('/{id}', 'ProductController@destroy')->name('delete');
    });

    $router->any('/error', function () {
        throw new Exception("Đây là lỗi thử nghiệm Exception Handler!");
    });
});
