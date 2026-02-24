<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\MonthlyWorkRecord;
use App\Models\Personnel;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class WorkRecordExcelImporter
{
    /**
     * @return array{created_or_updated:int, errors:int}
     */
    public function import(Database $db, string $filepath, int $year, int $month, int $unitId): array
    {
        $reader = IOFactory::createReaderForFile($filepath);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($filepath)->getActiveSheet();
        $highestRow = (int)$sheet->getHighestDataRow();

        $report = ['created_or_updated' => 0, 'errors' => 0];
        for ($row = 2; $row <= $highestRow; $row++) {
            try {
                $nationalCode = preg_replace('/\D+/', '', trim((string)$sheet->getCell("A{$row}")->getValue()));
                $personnelCode = trim((string)$sheet->getCell("B{$row}")->getValue());

                $person = null;
                if (preg_match('/^\d{10}$/', $nationalCode)) {
                    $person = Personnel::findByNationalCode($db, $nationalCode);
                }
                if ($person === null && $personnelCode !== '') {
                    $person = Personnel::findByPersonnelCode($db, $personnelCode);
                }
                if ($person === null || $person->unit_id !== $unitId) {
                    throw new \RuntimeException('personnel not found in unit');
                }

                $payload = [
                    'personnel_id' => $person->id,
                    'unit_id' => $unitId,
                    'year' => $year,
                    'month' => $month,
                    'status' => 'Draft',
                    'karkerd' => $sheet->getCell("C{$row}")->getValue(),
                    'overtime' => $sheet->getCell("D{$row}")->getValue(),
                    'managerial_overtime' => $sheet->getCell("E{$row}")->getValue(),
                    'holiday_work' => $sheet->getCell("F{$row}")->getValue(),
                    'friday_work' => $sheet->getCell("G{$row}")->getValue(),
                    'night_work' => $sheet->getCell("H{$row}")->getValue(),
                    'shift_1' => $sheet->getCell("I{$row}")->getValue(),
                    'shift_2' => $sheet->getCell("J{$row}")->getValue(),
                    'shift_3' => $sheet->getCell("K{$row}")->getValue(),
                    'hourly_leave' => $sheet->getCell("L{$row}")->getValue(),
                    'daily_leave' => $sheet->getCell("M{$row}")->getValue(),
                    'absence' => $sheet->getCell("N{$row}")->getValue(),
                    'late_penalty' => $sheet->getCell("O{$row}")->getValue(),
                    'mission' => $sheet->getCell("P{$row}")->getValue(),
                    'sick_leave' => $sheet->getCell("Q{$row}")->getValue(),
                    'transport_cost' => $sheet->getCell("R{$row}")->getValue(),
                    'parking_cost' => $sheet->getCell("S{$row}")->getValue(),
                    'food_cost' => $sheet->getCell("T{$row}")->getValue(),
                    'mobile_cost' => $sheet->getCell("U{$row}")->getValue(),
                    'productivity_bonus' => $sheet->getCell("V{$row}")->getValue(),
                    'other_payments' => $sheet->getCell("W{$row}")->getValue(),
                    'supplementary_insurance' => $sheet->getCell("X{$row}")->getValue(),
                    'advance_payment' => $sheet->getCell("Y{$row}")->getValue(),
                    'loan' => $sheet->getCell("Z{$row}")->getValue(),
                    'other_deductions' => $sheet->getCell("AA{$row}")->getValue(),
                    'notes' => trim((string)$sheet->getCell("AB{$row}")->getValue()),
                ];
                MonthlyWorkRecord::upsert($db, $payload);
                $report['created_or_updated']++;
            } catch (\Throwable) {
                $report['errors']++;
            }
        }

        return $report;
    }
}
