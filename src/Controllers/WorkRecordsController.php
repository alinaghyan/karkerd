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
use App\Models\MonthlyWorkRecord;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Services\WorkRecordExcelImporter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class WorkRecordsController extends Controller
{
    public function index(Request $request): void
    {
        $user = $this->container->get(Auth::class)->requireLogin();
        $db = $this->container->get(Database::class);

        $year = (int)($request->query['year'] ?? date('Y'));
        $month = (int)($request->query['month'] ?? date('n'));
        $year = max(1400, min(1600, $year));
        $month = max(1, min(12, $month));

        $filterUnitId = null;
        if ($user->role === Roles::HR_MANAGER) {
            $requestedUnitId = (int)($request->query['unit_id'] ?? 0);
            $filterUnitId = $requestedUnitId > 0 ? $requestedUnitId : null;
        } else {
            $filterUnitId = $user->unit_id;
        }

        $items = MonthlyWorkRecord::listWithPersonnel($db, $year, $month, $filterUnitId);
        $units = OrganizationalUnit::all($db);

        $this->view('work_records/index', [
            'items' => $items,
            'year' => $year,
            'month' => $month,
            'units' => $units,
            'filterUnitId' => $filterUnitId,
            'canCreateManual' => $this->canCreateManual($user->role),
            'canImport' => $this->canImport($user->role),
            'canApprove' => $this->canApprove($user->role),
            'canEdit' => $this->canEdit($user->role),
            'nextApproveLabel' => $this->nextApproveLabel($user->role),
            'fromStatus' => $this->fromStatusForRole($user->role),
        ]);
    }

    public function form(Request $request): void
    {
        $user = $this->container->get(Auth::class)->requireLogin();
        if (!$this->canEdit($user->role)) {
            http_response_code(403);
            echo '403';
            return;
        }

        $db = $this->container->get(Database::class);
        $year = (int)($request->query['year'] ?? date('Y'));
        $month = (int)($request->query['month'] ?? date('n'));
        $recordId = (int)($request->query['id'] ?? 0);

        $record = null;
        $personnel = [];
        if ($recordId > 0) {
            $record = MonthlyWorkRecord::findWithPersonnel($db, $recordId);
            if ($record === null) {
                Response::redirect('/work-records');
            }
            if ($user->role !== Roles::HR_MANAGER && (int)$record['unit_id'] !== (int)$user->unit_id) {
                http_response_code(403);
                echo '403';
                return;
            }
            $year = (int)$record['year'];
            $month = (int)$record['month'];
            $personnel = Personnel::listByUnit($db, (int)$record['unit_id']);
        } else {
            $unitId = $user->role === Roles::HR_MANAGER
                ? (int)($request->query['unit_id'] ?? 0)
                : (int)($user->unit_id ?? 0);
            if ($unitId > 0) {
                $personnel = Personnel::listByUnit($db, $unitId);
            }
        }

        $this->view('work_records/form', [
            'record' => $record,
            'year' => $year,
            'month' => $month,
            'personnel' => $personnel,
        ]);
    }

    public function save(Request $request): void
    {
        $user = $this->container->get(Auth::class)->requireLogin();
        if (!$this->canEdit($user->role)) {
            http_response_code(403);
            echo '403';
            return;
        }
        if (!$this->validateCsrf($request)) {
            Response::redirect('/work-records');
        }

        $db = $this->container->get(Database::class);
        $personnelId = (int)($request->post['personnel_id'] ?? 0);
        $year = (int)($request->post['year'] ?? date('Y'));
        $month = (int)($request->post['month'] ?? date('n'));
        $year = max(1400, min(1600, $year));
        $month = max(1, min(12, $month));

        $person = Personnel::find($db, $personnelId);
        if ($person === null) {
            $this->container->get(Flash::class)->set('danger', 'پرسنل نامعتبر است.');
            Response::redirect('/work-records');
        }
        if ($user->role !== Roles::HR_MANAGER && $person->unit_id !== (int)$user->unit_id) {
            http_response_code(403);
            echo '403';
            return;
        }

        $payload = [
            'personnel_id' => $person->id,
            'unit_id' => $person->unit_id,
            'year' => $year,
            'month' => $month,
            'status' => 'Draft',
        ];
        foreach (MonthlyWorkRecord::NUMERIC_FIELDS as $field) {
            $payload[$field] = $request->post[$field] ?? 0;
        }
        $payload['notes'] = (string)($request->post['notes'] ?? '');

        MonthlyWorkRecord::upsert($db, $payload);
        $this->container->get(Flash::class)->set('success', 'کارکرد ذخیره شد.');
        Response::redirect('/work-records?year=' . $year . '&month=' . $month);
    }

    public function importForm(Request $request): void
    {
        $user = $this->container->get(Auth::class)->requireLogin();
        if (!$this->canImport($user->role)) {
            http_response_code(403);
            echo '403';
            return;
        }
        $this->view('work_records/import', []);
    }

    public function import(Request $request): void
    {
        $user = $this->container->get(Auth::class)->requireLogin();
        if (!$this->canImport($user->role)) {
            http_response_code(403);
            echo '403';
            return;
        }
        if (!$this->validateCsrf($request)) {
            Response::redirect('/work-records');
        }

        $year = (int)($request->post['year'] ?? date('Y'));
        $month = (int)($request->post['month'] ?? date('n'));
        $year = max(1400, min(1600, $year));
        $month = max(1, min(12, $month));

        $unitId = $user->role === Roles::HR_MANAGER ? (int)($request->post['unit_id'] ?? 0) : (int)($user->unit_id ?? 0);
        if ($unitId <= 0) {
            $this->container->get(Flash::class)->set('danger', 'واحد سازمانی معتبر انتخاب نشده است.');
            Response::redirect('/work-records/import');
        }

        $file = $request->files['file'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->container->get(Flash::class)->set('danger', 'فایل نامعتبر است.');
            Response::redirect('/work-records/import');
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            $this->container->get(Flash::class)->set('danger', 'فرمت فایل باید Excel باشد.');
            Response::redirect('/work-records/import');
        }

        $dest = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'work_import_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($tmpName, $dest)) {
            $this->container->get(Flash::class)->set('danger', 'آپلود فایل ناموفق بود.');
            Response::redirect('/work-records/import');
        }

        $db = $this->container->get(Database::class);
        try {
            $report = (new WorkRecordExcelImporter())->import($db, $dest, $year, $month, $unitId);
            @unlink($dest);
        } catch (\Throwable) {
            @unlink($dest);
            $this->container->get(Flash::class)->set('danger', 'پردازش فایل اکسل ناموفق بود.');
            Response::redirect('/work-records/import');
        }

        $this->view('work_records/import_report', ['report' => $report, 'year' => $year, 'month' => $month]);
    }

    public function approve(Request $request): void
    {
        $user = $this->container->get(Auth::class)->requireLogin();
        if (!$this->canApprove($user->role)) {
            http_response_code(403);
            echo '403';
            return;
        }
        if (!$this->validateCsrf($request)) {
            Response::redirect('/work-records');
        }

        $ids = array_map('intval', (array)($request->post['ids'] ?? []));
        $ids = array_values(array_filter($ids, static fn (int $v): bool => $v > 0));
        if ($ids === []) {
            $this->container->get(Flash::class)->set('warning', 'هیچ آیتمی انتخاب نشده است.');
            Response::redirect('/work-records?year=' . (int)($request->post['year'] ?? date('Y')) . '&month=' . (int)($request->post['month'] ?? date('n')));
        }

        $fromStatus = $this->fromStatusForRole($user->role);
        $toStatus = $this->toStatusForRole($user->role);
        if ($fromStatus === null || $toStatus === null) {
            http_response_code(403);
            echo '403';
            return;
        }

        $db = $this->container->get(Database::class);
        $updated = MonthlyWorkRecord::bulkUpdateStatus(
            $db,
            $ids,
            $fromStatus,
            $toStatus,
            $user->role === Roles::HR_MANAGER ? null : $user->unit_id,
        );
        $this->container->get(Flash::class)->set('success', "تعداد {$updated} مورد تایید شد.");
        Response::redirect('/work-records?year=' . (int)($request->post['year'] ?? date('Y')) . '&month=' . (int)($request->post['month'] ?? date('n')));
    }

    public function export(Request $request): void
    {
        $user = $this->container->get(Auth::class)->requireRole([Roles::HR_MANAGER]);
        $db = $this->container->get(Database::class);

        $year = (int)($request->query['year'] ?? date('Y'));
        $month = (int)($request->query['month'] ?? date('n'));
        $unitId = (int)($request->query['unit_id'] ?? 0);
        $items = MonthlyWorkRecord::listWithPersonnel($db, $year, $month, $unitId > 0 ? $unitId : null);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            'کد پرسنلی', 'نام', 'نام خانوادگی', 'کد ملی', 'کد واحد', 'نام واحد', 'سال', 'ماه',
            'کارکرد', 'اضافه کاری', 'اضافه کار مدیریتی', 'تعطیل کاری', 'جمعه کاری', 'شب کاری',
            'نوبتکاری 1', 'نوبتکاری 2', 'نوبتکاری 3', 'مرخصی ساعتی', 'مرخصی روزانه', 'غیبت', 'کسر کار',
            'ماموریت', 'استعلاجی', 'هزینه ایاب و ذهاب', 'هزینه پارکینگ', 'هزینه غذا', 'هزینه موبایل',
            'کارانه بهره وری', 'سایر پرداخت‌ها', 'بیمه تکمیلی', 'مساعده', 'وام', 'سایر کسورات', 'توضیحات', 'وضعیت'
        ], null, 'A1');

        $row = 2;
        foreach ($items as $item) {
            $sheet->fromArray([
                $item['personnel_code'],
                $item['first_name'],
                $item['last_name'],
                $item['national_code'],
                $item['unit_code'],
                $item['unit_name'],
                $item['year'],
                $item['month'],
                $item['karkerd'],
                $item['overtime'],
                $item['managerial_overtime'],
                $item['holiday_work'],
                $item['friday_work'],
                $item['night_work'],
                $item['shift_1'],
                $item['shift_2'],
                $item['shift_3'],
                $item['hourly_leave'],
                $item['daily_leave'],
                $item['absence'],
                $item['late_penalty'],
                $item['mission'],
                $item['sick_leave'],
                $item['transport_cost'],
                $item['parking_cost'],
                $item['food_cost'],
                $item['mobile_cost'],
                $item['productivity_bonus'],
                $item['other_payments'],
                $item['supplementary_insurance'],
                $item['advance_payment'],
                $item['loan'],
                $item['other_deductions'],
                $item['notes'],
                $item['status'],
            ], null, 'A' . $row);
            $row++;
        }

        $filename = sprintf('work-records-%d-%02d.xlsx', $year, $month);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    private function canCreateManual(string $role): bool
    {
        return in_array($role, [Roles::PROJECT_ADMIN_OFFICER, Roles::PROJECT_MANAGER, Roles::HR_MANAGER], true);
    }

    private function canEdit(string $role): bool
    {
        return in_array($role, [Roles::PROJECT_ADMIN_OFFICER, Roles::PROJECT_MANAGER, Roles::HR_MANAGER], true);
    }

    private function canImport(string $role): bool
    {
        return in_array($role, [Roles::PROJECT_ADMIN_OFFICER, Roles::HR_MANAGER], true);
    }

    private function canApprove(string $role): bool
    {
        return in_array($role, [Roles::PROJECT_MANAGER, Roles::HR_MANAGER, Roles::FINANCE_MANAGER, Roles::CEO], true);
    }

    private function fromStatusForRole(string $role): ?string
    {
        return match ($role) {
            Roles::PROJECT_MANAGER => 'Draft',
            Roles::HR_MANAGER => 'Approved_by_Project_Manager',
            Roles::FINANCE_MANAGER => 'Approved_by_HR',
            Roles::CEO => 'Approved_by_Finance',
            default => null,
        };
    }

    private function toStatusForRole(string $role): ?string
    {
        return match ($role) {
            Roles::PROJECT_MANAGER => 'Approved_by_Project_Manager',
            Roles::HR_MANAGER => 'Approved_by_HR',
            Roles::FINANCE_MANAGER => 'Approved_by_Finance',
            Roles::CEO => 'Approved_by_CEO',
            default => null,
        };
    }

    private function nextApproveLabel(string $role): string
    {
        return match ($role) {
            Roles::PROJECT_MANAGER => 'تایید مدیر پروژه',
            Roles::HR_MANAGER => 'تایید مدیر نیروی انسانی',
            Roles::FINANCE_MANAGER => 'تایید مدیر مالی',
            Roles::CEO => 'تایید مدیرعامل',
            default => '',
        };
    }

    private function validateCsrf(Request $request): bool
    {
        $csrf = $this->container->get(Csrf::class);
        $session = $this->container->get(Session::class);
        return $csrf->validate($session, (string)($request->post['_csrf'] ?? ''));
    }
}
