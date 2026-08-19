<?php

use Core\Routing\Router;

/** @var Router $router */
$router = app(Router::class);

$router->group(['middleware' => 'web'], function (Router $router) {
    $router->get('/', [\App\Controllers\HomeController::class, 'home'])
        ->name('home')
        ->middleware('guest');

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
        // $router->put('/{id}', 'UserController@update')->name('update');
        $router->delete('/{id}', 'UserController@destroy')->name('delete');
    });
    $router->any('/error', function () {
        throw new Exception("Đây là lỗi thử nghiệm Exception Handler!");
    });
});
