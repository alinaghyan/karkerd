<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Roles;
use App\Core\Session;
use App\Models\OrganizationalUnit;

final class UnitsController extends Controller
{
    public function index(Request $request): void
    {
        $auth = $this->container->get(Auth::class);
        $user = $auth->requireLogin();
        $db = $this->container->get(Database::class);

        if ($user->role === Roles::HR_MANAGER) {
            $units = OrganizationalUnit::all($db);
        } else {
            $units = [];
            if ($user->unit_id !== null) {
                $unit = OrganizationalUnit::find($db, $user->unit_id);
                if ($unit !== null) {
                    $units = [$unit];
                }
            }
        }

        $this->view('units/index', ['units' => $units]);
    }

    public function createForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $this->view('units/form', ['unit' => null]);
    }

    public function create(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/units');
        }

        $name = trim((string)($request->post['unit_name'] ?? ''));
        $code = trim((string)($request->post['unit_code'] ?? ''));

        if ($name === '' || !preg_match('/^\\d{2}$/', $code)) {
            $this->container->get(Flash::class)->set('danger', 'اطلاعات واحد نامعتبر است.');
            Response::redirect('/units/create');
        }

        $db = $this->container->get(Database::class);
        OrganizationalUnit::create($db, $name, $code);
        $this->container->get(Flash::class)->set('success', 'واحد ایجاد شد.');
        Response::redirect('/units');
    }

    public function editForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $id = (int)($request->query['id'] ?? 0);
        $db = $this->container->get(Database::class);
        $unit = OrganizationalUnit::find($db, $id);
        if ($unit === null) {
            Response::redirect('/units');
        }
        $this->view('units/form', ['unit' => $unit]);
    }

    public function update(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/units');
        }

        $id = (int)($request->post['id'] ?? 0);
        $name = trim((string)($request->post['unit_name'] ?? ''));
        $code = trim((string)($request->post['unit_code'] ?? ''));
        if ($id <= 0 || $name === '' || !preg_match('/^\\d{2}$/', $code)) {
            $this->container->get(Flash::class)->set('danger', 'اطلاعات واحد نامعتبر است.');
            Response::redirect('/units');
        }

        $db = $this->container->get(Database::class);
        OrganizationalUnit::update($db, $id, $name, $code);
        $this->container->get(Flash::class)->set('success', 'واحد بروزرسانی شد.');
        Response::redirect('/units');
    }

    public function toggleStatus(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/units');
        }

        $id = (int)($request->post['id'] ?? 0);
        $status = (string)($request->post['status'] ?? '');
        if (!in_array($status, ['active', 'inactive'], true)) {
            Response::redirect('/units');
        }

        $db = $this->container->get(Database::class);
        OrganizationalUnit::setStatus($db, $id, $status);
        $this->container->get(Flash::class)->set('success', 'وضعیت واحد تغییر کرد.');
        Response::redirect('/units');
    }

    public function delete(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/units');
        }

        $id = (int)($request->post['id'] ?? 0);
        if ($id <= 0) {
            Response::redirect('/units');
        }

        $db = $this->container->get(Database::class);
        try {
            OrganizationalUnit::delete($db, $id);
            $this->container->get(Flash::class)->set('success', 'واحد حذف شد.');
        } catch (\Throwable) {
            $this->container->get(Flash::class)->set('danger', 'این واحد وابستگی دارد و قابل حذف نیست.');
        }

        Response::redirect('/units');
    }
}

