<?php

namespace Core\Validation;

use Core\Session\Session;
use Exception;
use Core\Http\Response;

class ValidationException extends Exception
{
    protected array $errors = [];
    protected array $oldInput = [];

    public function __construct(array $errors, array $oldInput = [])
    {
        $this->errors = $errors;
        $this->oldInput = $oldInput;
        parent::__construct('The given data was invalid.');
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function redirectBack(): Response
    {
        Session::flash('errors', $this->errors);
        Session::flash('_old_input', $this->oldInput);

        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        // $current = ($_SERVER['REQUEST_SCHEME'] ?? 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '');

        // // Nếu referer trùng với URL hiện tại -> tránh loop, fallback về trang chủ
        // if (rtrim($referer, '/') === rtrim($current, '/')) {
        //     $referer = '/';
        // }

        return redirect($referer);
    }

}
