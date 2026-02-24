<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthController extends Controller
{
    public function entry(Request $request): void
    {
        if ($this->container->get(Auth::class)->user() !== null) {
            Response::redirect('/dashboard');
        }

        $this->view('auth/login', ['error' => null]);
    }

    public function showLogin(Request $request): void
    {
        $this->entry($request);
    }

    public function login(Request $request): void
    {
        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/');
        }

        $auth = $this->container->get(Auth::class);
        $ok = $auth->attempt(
            trim((string)($request->post['username'] ?? '')),
            (string)($request->post['password'] ?? ''),
        );
        if (!$ok) {
            $this->view('auth/login', ['error' => 'نام کاربری یا رمز عبور اشتباه است.']);
            return;
        }

        Response::redirect('/dashboard');
    }

    public function logout(Request $request): void
    {
        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/dashboard');
        }

        $this->container->get(Auth::class)->logout();
        Response::redirect('/');
    }
}
