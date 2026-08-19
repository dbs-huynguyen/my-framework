<?php

namespace Core\Http;

use Closure;
use RuntimeException;
use Core\Http\Middleware\MiddlewareInterface;

class Pipeline
{
    protected mixed $passable;
    protected array $pipes = [];

    public function send(mixed $passable): static
    {
        $this->passable = $passable;
        return $this;
    }

    public function through(array $pipes): static
    {
        $this->pipes = $pipes;
        return $this;
    }

    public function then(Closure $destination): mixed
    {
        $pipeline = array_reduce(
            array_reverse($this->pipes),
            $this->carry(),
            $destination,
        );

        return $pipeline($this->passable);
    }

    public function carry(): Closure
    {
        return function ($stack, $pipe) {
            return function ($passable) use ($stack, $pipe) {
                if (is_string($pipe)) {
                    $pipe = app()->make($pipe);
                }

                if ($pipe instanceof MiddlewareInterface) {
                    return $pipe->handle($passable, $stack);
                }

                // Hỗ trợ Closure middleware
                if ($pipe instanceof Closure) {
                    return $pipe($passable, $stack);
                }

                throw new RuntimeException("Invalid middleware");
            };
        };
    }

}
