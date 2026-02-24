<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public function __construct(private readonly string $key) {}

    public function token(Session $session): string
    {
        $token = (string)$session->get('csrf_token');
        if ($token !== '') {
            return $token;
        }
        $token = bin2hex(random_bytes(32));
        $session->set('csrf_token', $token);
        return $token;
    }

    public function validate(Session $session, ?string $token): bool
    {
        $expected = (string)$session->get('csrf_token');
        if ($expected === '' || $token === null || $token === '') {
            return false;
        }
        return hash_equals($expected, $token);
    }
}

