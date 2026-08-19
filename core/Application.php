<?php

namespace Core;

use Core\Container\Container;
use Core\Database\Connection;
use Core\Exceptions\Handler;
use Core\Http\Kernel;
use Core\Http\Request;
use Core\Http\Response;
use Core\Routing\Router;
use Core\Support\Config;
use Core\Support\Env;
use Core\View\View;

class Application
{
    protected Container $container;
    protected string $basePath;
    protected bool $booted = false;
    protected array $providers = [
        \App\Providers\AppServiceProvider::class,
    ];

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;
        $this->container = new Container();

        $this->registerBaseBindings();
    }

    public function registerBaseBindings(): void
    {
        $this->container->instance(Application::class, $this);
        $this->container->instance(Container::class, $this->container);

        // Bind Request && Response
        $this->container->singleton(Request::class, function () {
            return Request::capture();
        });
        $this->container->bind(Response::class, function () {
            return new Response();
        });

        // Đăng ký Router & Kernel
        $this->container->singleton(Router::class, function () {
            return new Router();
        });
        $this->container->singleton(Kernel::class, function (Container $container) {
            return new Kernel(
                $container->make(Application::class),
                $container->make(Router::class),
            );
        });

        // Đăng ký View
        $this->container->singleton(View::class, function (Container $container) {
            /** @var Application $app */
            $app = $container->make(Application::class);
            return new View($app->basePath());
        });

        $this->container->singleton(Handler::class, function () {
            return new Handler();
        });
    }

    public function basePath(string $path = ''): string
    {
        return $this->basePath . ($path ? DIRECTORY_SEPARATOR . ltrim($path, '/\\') : '');
    }

    public function make(string $abstract, array $parameters = []): mixed
    {
        return $this->container->make($abstract, $parameters);
    }

    public function singleton(string $abstract, callable|string|null $concrete = null): void
    {
        $this->container->singleton($abstract, $concrete);
    }

    public function instance(string $abstract, object $instance): void
    {
        $this->container->instance($abstract, $instance);
    }

    /**
     * Load routes
     */
    protected function loadRoutes(): void
    {
        $router = $this->make(Router::class);

        $routesFile = $this->basePath('routes/web.php');
        if (file_exists($routesFile)) {
            require $routesFile;
        }
    }

    /**
     * Bootstrap framework
     */
    public function bootstrap(): void
    {
        if ($this->booted) {
            return;
        }

        // 1. Load .env
        Env::load($this->basePath());

        // 2. Load config
        Config::load($this->basePath('config'));

        // 3. Register + boot providers
        $this->registerProviders();

        // 4. Database
        $this->bootDatabase();

        // 5. Routes
        $this->loadRoutes();

        $this->booted = true;
    }

    protected function registerProviders(): void
    {
        foreach ($this->providers as $providerClass) {
            $provider = new $providerClass($this);
            $provider->register();
            $this->container->instance($providerClass, $provider);
        }

        // Boot phase
        foreach ($this->providers as $providerClass) {
            $provider = $this->make($providerClass);
            $provider->boot();
        }
    }

    protected function bootDatabase(): void
    {
        $default = config('database.default', 'mysql');
        $connectionConfig = config("database.connections.{$default}");

        if ($connectionConfig) {
            Connection::getInstance($connectionConfig);
        }
    }

    /**
     * Handle request (giữ lại để tương thích, thực tế sẽ dùng Kernel)
     */
    public function handle(Request $request): Response
    {
        $this->bootstrap();

        /** @var Kernel $kernel */
        $kernel = $this->make(Kernel::class);

        return $kernel->handle($request);
    }

}
