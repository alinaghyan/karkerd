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
use App\Models\User;
use App\Services\UserExcelImporter;

final class UsersController extends Controller
{
    public function index(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $db = $this->container->get(Database::class);
        $users = User::list($db);
        $this->view('users/index', ['users' => $users]);
    }

    public function createForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $db = $this->container->get(Database::class);
        $units = OrganizationalUnit::all($db);
        $this->view('users/form', ['userItem' => null, 'units' => $units]);
    }

    public function create(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        if (!$this->validateCsrf($request)) {
            Response::redirect('/users');
        }

        $db = $this->container->get(Database::class);
        [$ok, $payload, $error] = $this->extractPayload($request, $db, false);
        if (!$ok) {
            $this->container->get(Flash::class)->set('danger', $error);
            Response::redirect('/users/create');
        }

        try {
            User::create($db, $payload);
            $this->container->get(Flash::class)->set('success', 'کاربر ایجاد شد.');
        } catch (\Throwable) {
            $this->container->get(Flash::class)->set('danger', 'ایجاد کاربر ناموفق بود (احتمالا نام کاربری تکراری است).');
        }
        Response::redirect('/users');
    }

    public function editForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $id = (int)($request->query['id'] ?? 0);
        $db = $this->container->get(Database::class);
        $user = User::findById($db, $id);
        if ($user === null) {
            Response::redirect('/users');
        }
        $units = OrganizationalUnit::all($db);
        $this->view('users/form', ['userItem' => $user, 'units' => $units]);
    }

    public function update(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        if (!$this->validateCsrf($request)) {
            Response::redirect('/users');
        }

        $id = (int)($request->post['id'] ?? 0);
        $db = $this->container->get(Database::class);
        $existing = User::findById($db, $id);
        if ($existing === null) {
            Response::redirect('/users');
        }

        [$ok, $payload, $error] = $this->extractPayload($request, $db, true, $existing);
        if (!$ok) {
            $this->container->get(Flash::class)->set('danger', $error);
            Response::redirect('/users/edit?id=' . $id);
        }

        try {
            User::update($db, $id, $payload);
            $this->container->get(Flash::class)->set('success', 'کاربر ویرایش شد.');
        } catch (\Throwable) {
            $this->container->get(Flash::class)->set('danger', 'ویرایش کاربر ناموفق بود.');
        }
        Response::redirect('/users');
    }

    public function toggleStatus(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        if (!$this->validateCsrf($request)) {
            Response::redirect('/users');
        }

        $id = (int)($request->post['id'] ?? 0);
        $status = (string)($request->post['status'] ?? '');
        if ($id <= 0 || !in_array($status, ['active', 'inactive'], true)) {
            Response::redirect('/users');
        }
        $db = $this->container->get(Database::class);
        User::setStatus($db, $id, $status);
        $this->container->get(Flash::class)->set('success', 'وضعیت کاربر تغییر کرد.');
        Response::redirect('/users');
    }

    public function delete(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        if (!$this->validateCsrf($request)) {
            Response::redirect('/users');
        }
        $id = (int)($request->post['id'] ?? 0);
        if ($id <= 0) {
            Response::redirect('/users');
        }
        $db = $this->container->get(Database::class);
        User::delete($db, $id);
        $this->container->get(Flash::class)->set('success', 'کاربر حذف شد.');
        Response::redirect('/users');
    }

    public function importForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $this->view('users/import', []);
    }

    public function import(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        if (!$this->validateCsrf($request)) {
            Response::redirect('/users');
        }

        $file = $request->files['file'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->container->get(Flash::class)->set('danger', 'فایل نامعتبر است.');
            Response::redirect('/users/import');
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            $this->container->get(Flash::class)->set('danger', 'فرمت فایل باید Excel باشد.');
            Response::redirect('/users/import');
        }

        $dest = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'users_import_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($tmpName, $dest)) {
            $this->container->get(Flash::class)->set('danger', 'آپلود فایل ناموفق بود.');
            Response::redirect('/users/import');
        }

        $db = $this->container->get(Database::class);
        try {
            $report = (new UserExcelImporter())->import($db, $dest);
            @unlink($dest);
        } catch (\Throwable) {
            @unlink($dest);
            $this->container->get(Flash::class)->set('danger', 'خطا در پردازش فایل اکسل کاربران.');
            Response::redirect('/users/import');
        }

        $this->view('users/import_report', ['report' => $report]);
    }

    /**
     * @return array{0:bool,1:array<string,mixed>,2:string}
     */
    private function extractPayload(Request $request, Database $db, bool $isUpdate, ?User $existing = null): array
    {
        $username = preg_replace('/\D+/', '', trim((string)($request->post['username'] ?? '')));
        $role = (string)($request->post['role'] ?? '');
        $status = (string)($request->post['status'] ?? 'active');
        $unitId = (int)($request->post['unit_id'] ?? 0);
        $password = trim((string)($request->post['password'] ?? ''));

        if (!preg_match('/^\d{10}$/', $username)) {
            return [false, [], 'نام کاربری باید کد ملی ۱۰ رقمی باشد.'];
        }
        if (!in_array($role, Roles::all(), true)) {
            return [false, [], 'نقش انتخابی معتبر نیست.'];
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            return [false, [], 'وضعیت نامعتبر است.'];
        }

        if (in_array($role, [Roles::PROJECT_MANAGER, Roles::PROJECT_ADMIN_OFFICER], true)) {
            if ($unitId <= 0 || OrganizationalUnit::find($db, $unitId) === null) {
                return [false, [], 'برای این نقش باید واحد سازمانی معتبر انتخاب شود.'];
            }
        } else {
            $unitId = null;
        }

        $passwordHash = $existing?->password_hash ?? '';
        if ($password !== '') {
            if (!preg_match('/^\d{10}$/', $password)) {
                return [false, [], 'گذرواژه باید کد ملی ۱۰ رقمی باشد.'];
            }
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        } elseif (!$isUpdate) {
            $passwordHash = password_hash($username, PASSWORD_DEFAULT);
        }

        return [true, [
            'username' => $username,
            'password_hash' => $passwordHash,
            'role' => $role,
            'unit_id' => $unitId,
            'personnel_id' => null,
            'status' => $status,
        ], ''];
    }

    private function validateCsrf(Request $request): bool
    {
        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        return $csrf->validate($session, (string)($request->post['_csrf'] ?? ''));
    }
}
