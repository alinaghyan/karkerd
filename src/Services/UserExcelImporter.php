<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Roles;
use App\Models\OrganizationalUnit;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class UserExcelImporter
{
    /**
     * @return array{created:int, updated:int, errors:int}
     */
    public function import(Database $db, string $filepath): array
    {
        $reader = IOFactory::createReaderForFile($filepath);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($filepath)->getActiveSheet();

        $highestRow = (int)$sheet->getHighestDataRow();
        $report = ['created' => 0, 'updated' => 0, 'errors' => 0];

        for ($row = 2; $row <= $highestRow; $row++) {
            try {
                $nationalCode = preg_replace('/\D+/', '', trim((string)$sheet->getCell("A{$row}")->getValue()));
                $role = trim((string)$sheet->getCell("B{$row}")->getValue());
                $unitCode = trim((string)$sheet->getCell("C{$row}")->getValue());
                $status = trim((string)$sheet->getCell("D{$row}")->getValue());

                if (!preg_match('/^\d{10}$/', $nationalCode)) {
                    throw new \RuntimeException('invalid national code');
                }
                if (!in_array($role, Roles::all(), true)) {
                    throw new \RuntimeException('invalid role');
                }

                $unitId = null;
                if ($role !== Roles::HR_MANAGER && $role !== Roles::CEO && $role !== Roles::FINANCE_MANAGER) {
                    if (!preg_match('/^\d{2}$/', $unitCode)) {
                        throw new \RuntimeException('invalid unit code');
                    }
                    $unit = OrganizationalUnit::findByCode($db, $unitCode);
                    if ($unit === null) {
                        throw new \RuntimeException('unit not found');
                    }
                    $unitId = $unit->id;
                }

                if (!in_array($status, ['active', 'inactive'], true)) {
                    $status = 'active';
                }

                $existing = User::findByUsername($db, $nationalCode);
                $payload = [
                    'username' => $nationalCode,
                    'password_hash' => password_hash($nationalCode, PASSWORD_DEFAULT),
                    'role' => $role,
                    'unit_id' => $unitId,
                    'personnel_id' => null,
                    'status' => $status,
                ];

                if ($existing === null) {
                    User::create($db, $payload);
                    $report['created']++;
                } else {
                    // Preserve current password by default for existing users.
                    $payload['password_hash'] = $existing->password_hash;
                    User::update($db, $existing->id, $payload);
                    $report['updated']++;
                }
            } catch (\Throwable) {
                $report['errors']++;
            }
        }

        return $report;
    }
}
