<?php

declare(strict_types=1);

use Core\Application;
use Core\Http\Request;

require __DIR__ . '/../vendor/autoload.php';

$app = new Application(dirname(__DIR__));

// Gán vào global để helper app() dùng được
$GLOBALS['app'] = $app;

$request = Request::capture();

$response = $app->handle($request);

$response->send();
