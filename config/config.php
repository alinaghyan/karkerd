<?php
declare(strict_types=1);

return [
    'app' => [
        'base_path' => dirname(__DIR__),
        'base_url' => rtrim((string)($_ENV['APP_BASE_URL'] ?? ''), '/'),
        'timezone' => 'Asia/Tehran',
        'env' => (string)($_ENV['APP_ENV'] ?? 'local'),
        'debug' => (bool)($_ENV['APP_DEBUG'] ?? true),
    ],
    'security' => [
        'csrf_key' => (string)($_ENV['APP_CSRF_KEY'] ?? 'change-me'),
        'session_name' => (string)($_ENV['APP_SESSION_NAME'] ?? 'karkerd_session'),
    ],
    'db' => [
        'host' => (string)($_ENV['DB_HOST'] ?? '127.0.0.1'),
        'port' => (int)($_ENV['DB_PORT'] ?? 3306),
        'name' => (string)($_ENV['DB_NAME'] ?? 'karkerd'),
        'user' => (string)($_ENV['DB_USER'] ?? 'root'),
        'pass' => (string)($_ENV['DB_PASS'] ?? ''),
        'charset' => 'utf8mb4',
    ],
    'rbac' => [
        'default_personnel_role' => (string)($_ENV['DEFAULT_PERSONNEL_ROLE'] ?? 'Project_Administrative_Officer'),
    ],
];

