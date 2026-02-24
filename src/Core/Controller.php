<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    public function __construct(protected readonly Container $container) {}

    /**
     * @param array<string, mixed> $params
     */
    protected function view(string $template, array $params = []): void
    {
        extract($params, EXTR_SKIP);
        $csrf = $this->container->get(Csrf::class);
        $auth = $this->container->get(Auth::class);

        require dirname(__DIR__) . "/Views/{$template}.php";
    }
}

