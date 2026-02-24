<?php
declare(strict_types=1);

namespace App\Core;

final class Flash
{
    public function __construct(private readonly Session $session) {}

    public function set(string $type, string $message): void
    {
        $this->session->set('_flash', ['type' => $type, 'message' => $message]);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    public function pull(): ?array
    {
        $val = $this->session->get('_flash');
        if (!is_array($val) || !isset($val['type'], $val['message'])) {
            return null;
        }
        $this->session->forget('_flash');
        return ['type' => (string)$val['type'], 'message' => (string)$val['message']];
    }
}

