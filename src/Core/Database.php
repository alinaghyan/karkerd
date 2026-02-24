<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private function __construct(private readonly PDO $pdo) {}

    public static function fromConfig(array $config): self
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            (int)$config['port'],
            $config['name'],
            $config['charset'],
        );

        try {
            $pdo = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            $debug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL);
            $message = 'Database connection failed.';
            if ($debug) {
                $message .= ' ' . $e->getMessage();
            }
            echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
            exit;
        }

        return new self($pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }
}

