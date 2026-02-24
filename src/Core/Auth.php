<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    public function __construct(
        private readonly Database $db,
        private readonly Session $session,
    ) {}

    public function user(): ?User
    {
        $id = (int)$this->session->get('user_id', 0);
        if ($id <= 0) {
            return null;
        }

        return User::findById($this->db, $id);
    }

    public function attempt(string $username, string $password): bool
    {
        $user = User::findByUsername($this->db, $username);
        if ($user === null || $user->status !== 'active') {
            return false;
        }
        if (!password_verify($password, $user->password_hash)) {
            return false;
        }

        $this->session->regenerate();
        $this->session->set('user_id', $user->id);
        return true;
    }

    public function logout(): void
    {
        $this->session->forget('user_id');
        $this->session->regenerate();
    }

    public function requireLogin(): User
    {
        $user = $this->user();
        if ($user === null) {
            Response::redirect('/login');
        }
        return $user;
    }

    /**
     * @param array<int, string> $roles
     */
    public function requireRole(array $roles): User
    {
        $user = $this->requireLogin();
        if (!in_array($user->role, $roles, true)) {
            http_response_code(403);
            echo '403';
            exit;
        }
        return $user;
    }
}

