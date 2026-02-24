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
        $baseUrl = rtrim((string)($this->container->config['app']['base_url'] ?? ''), '/');
        if ($baseUrl === '') {
            $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
            $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            if ($basePath !== '' && $basePath !== '/') {
                $baseUrl = $basePath;
            }
        }

        require dirname(__DIR__) . "/Views/{$template}.php";
    }
}

