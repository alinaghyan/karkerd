<?php
declare(strict_types=1);

namespace App\Core;

final class Container
{
    /** @var array<class-string, callable(self):mixed> */
    private array $factories = [];

    /** @var array<class-string, mixed> */
    private array $instances = [];

    public function __construct(public readonly array $config) {}

    /**
     * @param class-string $id
     * @param callable(self):mixed $factory
     */
    public function set(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
    }

    /**
     * @template T
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id)
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }
        if (!array_key_exists($id, $this->factories)) {
            throw new \RuntimeException("Service not registered: {$id}");
        }

        $this->instances[$id] = ($this->factories[$id])($this);
        return $this->instances[$id];
    }
}

