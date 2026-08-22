<?php

namespace App\Controllers;

use Core\Controller;
use Core\Http\Client\Http;
use Core\Http\Request;
use Core\Http\Response;

class HomeController extends Controller
{
    public function home(Request $request): Response
    {
        return $this->view('home', [
            'uri' => $request->uri(),
            'method' => $request->method(),
        ]);
    }
}
