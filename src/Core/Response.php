<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $to): never
    {
        $baseUrl = rtrim((string)($_ENV['APP_BASE_URL'] ?? ''), '/');
        if ($baseUrl === '') {
            $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
            $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            if ($basePath !== '' && $basePath !== '/') {
                $baseUrl = $basePath;
            }
        }

        if ($to !== '' && str_starts_with($to, '/') && $baseUrl !== '') {
            $to = $baseUrl . $to;
        }

        header("Location: {$to}", true, 302);
        exit;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

