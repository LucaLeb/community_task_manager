<?php
/**
 * Container - Simple dependency injection container
 */

declare(strict_types=1);

namespace App\Core;

class Container
{
    private array $bindings = [];
    private array $instances = [];

    /**
     * Bind a resolver for a type
     */
    public function bind(string $abstract, callable $concrete): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'singleton' => false,
        ];
    }

    /**
     * Bind a singleton resolver (instantiated once)
     */
    public function singleton(string $abstract, callable $concrete): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'singleton' => true,
        ];
    }

    /**
     * Resolve a dependency from the container
     */
    public function make(string $abstract): mixed
    {
        // Check if already instantiated (singleton)
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Check if binding exists
        if (!isset($this->bindings[$abstract])) {
            // Try to auto-resolve if it's a concrete class
            if (class_exists($abstract)) {
                return $this->resolve($abstract);
            }

            throw new \Exception("No binding found for: {$abstract}");
        }

        $binding = $this->bindings[$abstract];
        $concrete = $binding['concrete'];

        // Resolve the concrete implementation
        $instance = $concrete($this);

        // Store if singleton
        if ($binding['singleton']) {
            $this->instances[$abstract] = $instance;
        }

        return $instance;
    }

    /**
     * Auto-resolve a class using reflection
     */
    private function resolve(string $class): object
    {
        $reflector = new \ReflectionClass($class);

        if (!$reflector->isInstantiable()) {
            throw new \Exception("Class {$class} is not instantiable");
        }

        $constructor = $reflector->getConstructor();

        // No constructor, just instantiate
        if ($constructor === null) {
            return new $class();
        }

        // Get constructor parameters
        $parameters = $constructor->getParameters();

        // Resolve dependencies
        $dependencies = array_map(function ($parameter) {
            $type = $parameter->getType();

            if ($type === null) {
                throw new \Exception("Cannot auto-resolve parameter: {$parameter->getName()}");
            }

            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                return $this->make($type->getName());
            }

            throw new \Exception("Cannot auto-resolve built-in type: {$parameter->getName()}");
        }, $parameters);

        return $reflector->newInstanceArgs($dependencies);
    }

    /**
     * Check if a binding exists
     */
    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }
}
