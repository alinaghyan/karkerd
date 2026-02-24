<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

final class PersonnelExcelImporter
{
    private const CHUNK_SIZE = 500;

    /**
     * @return array{units_created:int, personnel_created:int, personnel_updated:int, users_created:int, errors:int}
     */
    public function import(Database $db, string $filepath, string $defaultRole): array
    {
        $pdo = $db->pdo();

        $report = [
            'units_created' => 0,
            'personnel_created' => 0,
            'personnel_updated' => 0,
            'users_created' => 0,
            'errors' => 0,
        ];

        $reader = IOFactory::createReaderForFile($filepath);
        $reader->setReadDataOnly(true);

        $filter = new ChunkReadFilter();
        $reader->setReadFilter($filter);

        $pdo->beginTransaction();
        try {
            $pdo->exec('DROP TEMPORARY TABLE IF EXISTS tmp_import_codes');
            $pdo->exec('CREATE TEMPORARY TABLE tmp_import_codes (national_code CHAR(10) NOT NULL PRIMARY KEY) ENGINE=MEMORY');

            $startRow = 2;
            $headerMap = null;
            $sheetRowCount = null;

            while (true) {
                $filter->setRows($startRow, self::CHUNK_SIZE);
                $spreadsheet = $reader->load($filepath);
                $sheet = $spreadsheet->getActiveSheet();

                if ($sheetRowCount === null) {
                    $sheetRowCount = (int)$sheet->getHighestDataRow();
                }

                if ($headerMap === null) {
                    $headerMap = $this->readHeaderMap($sheet);
                }

                $endRow = min($startRow + self::CHUNK_SIZE - 1, $sheetRowCount);
                if ($startRow > $sheetRowCount) {
                    break;
                }

                for ($row = $startRow; $row <= $endRow; $row++) {
                    $data = $this->readRow($sheet, $row, $headerMap);
                    if ($data === null) {
                        continue;
                    }

                    try {
                        $unitId = $this->resolveUnitId($db, $data['unit_name'], $report);

                        $existing = Personnel::findByNationalCode($db, $data['national_code']);
                        if ($existing === null) {
                            $personnelId = Personnel::create($db, [
                                'personnel_code' => $data['personnel_code'],
                                'first_name' => $data['first_name'],
                                'last_name' => $data['last_name'],
                                'national_code' => $data['national_code'],
                                'unit_id' => $unitId,
                                'status' => 'active',
                            ]);
                            $report['personnel_created']++;
                        } else {
                            Personnel::update($db, $existing->id, [
                                'personnel_code' => $data['personnel_code'],
                                'first_name' => $data['first_name'],
                                'last_name' => $data['last_name'],
                                'national_code' => $data['national_code'],
                                'unit_id' => $unitId,
                            ]);
                            Personnel::setStatus($db, $existing->id, 'active');
                            $personnelId = $existing->id;
                            $report['personnel_updated']++;
                        }

                        $pdo->prepare('INSERT IGNORE INTO tmp_import_codes (national_code) VALUES (:nc)')
                            ->execute(['nc' => $data['national_code']]);

                        $this->ensureUserForPersonnel($db, $data['national_code'], $defaultRole, $unitId, $personnelId, $report);
                    } catch (\Throwable) {
                        $report['errors']++;
                        continue;
                    }
                }

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                $startRow += self::CHUNK_SIZE;
            }

            Personnel::deactivateMissingFromTempTable($db);

            $pdo->commit();
        } catch (\Throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw;
        }

        return $report;
    }

    private function readHeaderMap(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        $map = [];
        $highestCol = $sheet->getHighestDataColumn();
        $highestIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);
        for ($col = 1; $col <= $highestIndex; $col++) {
            $value = trim((string)$sheet->getCellByColumnAndRow($col, 1)->getValue());
            if ($value !== '') {
                $map[$this->normalizeHeader($value)] = $col;
            }
        }
        return $map;
    }

    private function normalizeHeader(string $header): string
    {
        $header = str_replace(['ي', 'ك'], ['ی', 'ک'], $header);
        return preg_replace('/\\s+/u', ' ', trim($header));
    }

    /**
     * @return array{personnel_code:string, first_name:string, last_name:string, national_code:string, unit_name:string}|null
     */
    private function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, array $headerMap): ?array
    {
        $personnelCode = $this->cellString($sheet, $this->col($headerMap, ['کد پرسنلی', 'كد پرسنلي'], 1), $row);
        $firstName = $this->cellString($sheet, $this->col($headerMap, ['نام'], 2), $row);
        $lastName = $this->cellString($sheet, $this->col($headerMap, ['نام خانوادگی'], 3), $row);
        $nationalCode = $this->cellString($sheet, $this->col($headerMap, ['کد ملی', 'كد ملي'], 4), $row);
        $unitName = $this->cellString($sheet, $this->col($headerMap, ['واحد سازمانی', 'واحد'], 5), $row);

        if ($nationalCode !== '' && is_numeric($nationalCode)) {
            $nationalCode = str_pad($nationalCode, 10, '0', STR_PAD_LEFT);
        }

        if ($personnelCode === '' && $firstName === '' && $lastName === '' && $nationalCode === '' && $unitName === '') {
            return null;
        }

        $nationalCode = preg_replace('/\\D+/', '', $nationalCode);
        if (!preg_match('/^\\d{10}$/', $nationalCode)) {
            throw new \RuntimeException('Invalid national code');
        }

        if ($unitName === '') {
            throw new \RuntimeException('Missing unit');
        }

        return [
            'personnel_code' => $personnelCode,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'national_code' => $nationalCode,
            'unit_name' => $unitName,
        ];
    }

    private function cellString(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $col, int $row): string
    {
        $cell = $sheet->getCellByColumnAndRow($col, $row);
        $value = $cell->getValue();
        if (is_numeric($value) && ExcelDate::isDateTime($cell)) {
            $value = (string)ExcelDate::excelToDateTimeObject((float)$value)->format('Y-m-d');
        }
        return trim((string)$value);
    }

    /**
     * @param array<int, string> $candidates
     */
    private function col(array $headerMap, array $candidates, int $fallback): int
    {
        foreach ($candidates as $h) {
            $key = $this->normalizeHeader($h);
            if (isset($headerMap[$key])) {
                return (int)$headerMap[$key];
            }
        }
        return $fallback;
    }

    private function resolveUnitId(Database $db, string $unitName, array &$report): int
    {
        $existing = OrganizationalUnit::findByName($db, $unitName);
        if ($existing !== null) {
            return $existing->id;
        }

        $code = $this->nextUnitCode($db);
        $id = OrganizationalUnit::create($db, $unitName, $code);
        $report['units_created']++;
        return $id;
    }

    private function nextUnitCode(Database $db): string
    {
        $stmt = $db->pdo()->query("SELECT unit_code FROM organizational_units ORDER BY unit_code");
        $codes = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        $taken = [];
        foreach ($codes as $c) {
            $c = (string)$c;
            if (preg_match('/^\\d{2}$/', $c)) {
                $taken[(int)$c] = true;
            }
        }
        for ($i = 1; $i <= 99; $i++) {
            if (!isset($taken[$i])) {
                return str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            }
        }
        throw new \RuntimeException('No available unit_code');
    }

    private function ensureUserForPersonnel(Database $db, string $nationalCode, string $role, int $unitId, int $personnelId, array &$report): void
    {
        $user = User::findByUsername($db, $nationalCode);
        if ($user === null) {
            User::create($db, [
                'username' => $nationalCode,
                'password_hash' => password_hash($nationalCode, PASSWORD_DEFAULT),
                'role' => $role,
                'unit_id' => $unitId,
                'personnel_id' => $personnelId,
                'status' => 'active',
            ]);
            $report['users_created']++;
            return;
        }

        User::updateLinks($db, $user->id, $unitId, $personnelId);
        if ($user->status !== 'active') {
            User::setStatus($db, $user->id, 'active');
        }
    }
}

