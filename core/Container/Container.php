<?php

namespace Core\Container;

class Container
{
    protected array $bindings = [];
    protected array $instance = [];

    public function bind(string $abstract, callable|string|null $concrete = null): void
    {
        $this->bindings[$abstract] = $concrete ?? $abstract;
    }

    public function singleton(string $abstract, callable|string|null $concrete = null): void
    {
        $this->bind($abstract, $concrete);
        // Đánh dấu là singleton bằng cách lưu instance sau này
    }

    public function instance(string $abstract, object|array $instance): void
    {
        $this->instance[$abstract] = $instance;
    }

    public function make(string $abstract, array $parameters = [])
    {
        // Nếu đã có instance (singleton)
        if (isset($this->instance[$abstract])) {
            return $this->instance[$abstract];
        }

        $concrete = $this->bindings[$abstract] ?? $abstract;

        if ($concrete instanceof \Closure) {
            $object = $concrete($this, $parameters);
        } else {
            $object = $this->build($concrete, $parameters);
        }

        // Nếu là singleton thì lưu lại
        if (isset($this->bindings[$abstract])) {
            $this->instance[$abstract] = $object;
        }

        return $object;
    }

    public function build(string $concrete, array $parameters = [])
    {
        $reflector = new \ReflectionClass($concrete);

        if (!$reflector->isInstantiable()) {
            throw new \Exception("Class {$concrete} is not instantiable.");
        }

        $constructor = $reflector->getConstructor();

        if (is_null($constructor)) {
            return new $concrete;
        }

        $dependencies = $this->resolveDependencies($constructor->getParameters(), $parameters);

        return $reflector->newInstanceArgs($dependencies);
    }

    /**
     * Summary of resolveDependencies
     * @param \ReflectionParameter[] $parameters
     * @param array $primitives
     * @return array
     */
    public function resolveDependencies(array $parameters, array $primitives = []): array
    {
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $name = $parameter->getName();

            if (array_key_exists($name, $primitives)) {
                $dependencies[] = $primitives[$name];
                continue;
            }

            $type = $parameter->getType();

            if ($type instanceof \ReflectionNamedType && $type->isBuiltin()) {
                $dependencies[] = $this->make($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
            } else {
                throw new \Exception("Unable to resolve dependency: \${$name}");
            }
        }

        return $dependencies;
    }

    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instance[$abstract]);
    }

}
