<?php

namespace Core\Support;

use Core\Application;

abstract class ServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Đăng ký binding vào container
     */
    public function register(): void
    {
        //
    }

    /**
     * Chạy sau khi tất cả provider đã register
     */
    public function boot(): void
    {
        //
    }

}
