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
use App\Models\Personnel;
use App\Services\PersonnelExcelImporter;

final class PersonnelController extends Controller
{
    public function index(Request $request): void
    {
        $auth = $this->container->get(Auth::class);
        $user = $auth->requireLogin();
        $db = $this->container->get(Database::class);

        $unitId = $user->role === Roles::HR_MANAGER ? null : $user->unit_id;
        $items = Personnel::list($db, $unitId);

        $this->view('personnel/index', ['items' => $items, 'unitId' => $unitId]);
    }

    public function createForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $db = $this->container->get(Database::class);
        $units = OrganizationalUnit::all($db);
        $this->view('personnel/form', ['person' => null, 'units' => $units]);
    }

    public function create(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/personnel');
        }

        $data = [
            'personnel_code' => trim((string)($request->post['personnel_code'] ?? '')),
            'first_name' => trim((string)($request->post['first_name'] ?? '')),
            'last_name' => trim((string)($request->post['last_name'] ?? '')),
            'national_code' => trim((string)($request->post['national_code'] ?? '')),
            'unit_id' => (int)($request->post['unit_id'] ?? 0),
            'status' => 'active',
        ];

        if ($data['personnel_code'] === '' || $data['first_name'] === '' || $data['last_name'] === '' || !preg_match('/^\\d{10}$/', $data['national_code']) || $data['unit_id'] <= 0) {
            $this->container->get(Flash::class)->set('danger', 'اطلاعات پرسنل نامعتبر است.');
            Response::redirect('/personnel/create');
        }

        $db = $this->container->get(Database::class);
        try {
            Personnel::create($db, $data);
            $this->container->get(Flash::class)->set('success', 'پرسنل ایجاد شد.');
        } catch (\Throwable) {
            $this->container->get(Flash::class)->set('danger', 'کد ملی تکراری است.');
        }
        Response::redirect('/personnel');
    }

    public function editForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $id = (int)($request->query['id'] ?? 0);
        $db = $this->container->get(Database::class);
        $person = Personnel::find($db, $id);
        if ($person === null) {
            Response::redirect('/personnel');
        }
        $units = OrganizationalUnit::all($db);
        $this->view('personnel/form', ['person' => $person, 'units' => $units]);
    }

    public function update(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/personnel');
        }

        $id = (int)($request->post['id'] ?? 0);
        $data = [
            'personnel_code' => trim((string)($request->post['personnel_code'] ?? '')),
            'first_name' => trim((string)($request->post['first_name'] ?? '')),
            'last_name' => trim((string)($request->post['last_name'] ?? '')),
            'national_code' => trim((string)($request->post['national_code'] ?? '')),
            'unit_id' => (int)($request->post['unit_id'] ?? 0),
        ];

        if ($id <= 0 || $data['personnel_code'] === '' || $data['first_name'] === '' || $data['last_name'] === '' || !preg_match('/^\\d{10}$/', $data['national_code']) || $data['unit_id'] <= 0) {
            $this->container->get(Flash::class)->set('danger', 'اطلاعات پرسنل نامعتبر است.');
            Response::redirect('/personnel');
        }

        $db = $this->container->get(Database::class);
        try {
            Personnel::update($db, $id, $data);
            $this->container->get(Flash::class)->set('success', 'پرسنل بروزرسانی شد.');
        } catch (\Throwable) {
            $this->container->get(Flash::class)->set('danger', 'کد ملی تکراری است.');
        }
        Response::redirect('/personnel');
    }

    public function toggleStatus(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/personnel');
        }

        $id = (int)($request->post['id'] ?? 0);
        $status = (string)($request->post['status'] ?? '');
        if ($id <= 0 || !in_array($status, ['active', 'inactive'], true)) {
            Response::redirect('/personnel');
        }

        $db = $this->container->get(Database::class);
        Personnel::setStatus($db, $id, $status);
        $this->container->get(Flash::class)->set('success', 'وضعیت پرسنل تغییر کرد.');
        Response::redirect('/personnel');
    }

    public function delete(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/personnel');
        }

        $id = (int)($request->post['id'] ?? 0);
        if ($id <= 0) {
            Response::redirect('/personnel');
        }

        $db = $this->container->get(Database::class);
        Personnel::delete($db, $id);
        $this->container->get(Flash::class)->set('success', 'پرسنل حذف شد.');
        Response::redirect('/personnel');
    }

    public function importForm(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $this->view('personnel/import', []);
    }

    public function import(Request $request): void
    {
        $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);

        if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $this->container->get(Flash::class)->set('danger', 'قابلیت اکسل فعال نیست. ابتدا `composer install` را اجرا کنید.');
            Response::redirect('/personnel/import');
        }

        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        if (!$csrf->validate($session, (string)($request->post['_csrf'] ?? ''))) {
            Response::redirect('/personnel');
        }

        $file = $request->files['file'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->container->get(Flash::class)->set('danger', 'فایل نامعتبر است.');
            Response::redirect('/personnel/import');
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            $this->container->get(Flash::class)->set('danger', 'فرمت فایل باید Excel باشد.');
            Response::redirect('/personnel/import');
        }

        $dest = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'personnel_import_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($tmpName, $dest)) {
            $this->container->get(Flash::class)->set('danger', 'آپلود فایل ناموفق بود.');
            Response::redirect('/personnel/import');
        }

        $db = $this->container->get(Database::class);
        $defaultRole = (string)($this->container->config['rbac']['default_personnel_role'] ?? Roles::PROJECT_ADMIN_OFFICER);

        try {
            $report = (new PersonnelExcelImporter())->import($db, $dest, $defaultRole);
            @unlink($dest);
        } catch (\Throwable) {
            @unlink($dest);
            $this->container->get(Flash::class)->set('danger', 'خطا در پردازش فایل.');
            Response::redirect('/personnel/import');
        }

        $this->view('personnel/import_report', ['report' => $report]);
    }
}
