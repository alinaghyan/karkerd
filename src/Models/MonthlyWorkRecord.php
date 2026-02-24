<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class MonthlyWorkRecord
{
    public const STATUSES = [
        'Draft',
        'Approved_by_Project_Manager',
        'Approved_by_HR',
        'Approved_by_Finance',
        'Approved_by_CEO',
    ];

    /** @var array<int, string> */
    public const NUMERIC_FIELDS = [
        'karkerd',
        'overtime',
        'managerial_overtime',
        'holiday_work',
        'friday_work',
        'night_work',
        'shift_1',
        'shift_2',
        'shift_3',
        'hourly_leave',
        'daily_leave',
        'absence',
        'late_penalty',
        'mission',
        'sick_leave',
        'transport_cost',
        'parking_cost',
        'food_cost',
        'mobile_cost',
        'productivity_bonus',
        'other_payments',
        'supplementary_insurance',
        'advance_payment',
        'loan',
        'other_deductions',
    ];

    /** @var array<int, string> */
    public const ALL_FIELDS = [
        'karkerd',
        'overtime',
        'managerial_overtime',
        'holiday_work',
        'friday_work',
        'night_work',
        'shift_1',
        'shift_2',
        'shift_3',
        'hourly_leave',
        'daily_leave',
        'absence',
        'late_penalty',
        'mission',
        'sick_leave',
        'transport_cost',
        'parking_cost',
        'food_cost',
        'mobile_cost',
        'productivity_bonus',
        'other_payments',
        'supplementary_insurance',
        'advance_payment',
        'loan',
        'other_deductions',
        'notes',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listWithPersonnel(Database $db, int $year, int $month, ?int $unitId = null): array
    {
        $sql = 'SELECT w.*, p.personnel_code, p.first_name, p.last_name, p.national_code, u.unit_name, u.unit_code
                FROM monthly_work_records w
                INNER JOIN personnel p ON p.id = w.personnel_id
                INNER JOIN organizational_units u ON u.id = w.unit_id
                WHERE w.year = :year AND w.month = :month';
        $params = ['year' => $year, 'month' => $month];
        if ($unitId !== null) {
            $sql .= ' AND w.unit_id = :unit_id';
            $params['unit_id'] = $unitId;
        }
        $sql .= ' ORDER BY w.unit_id, p.last_name, p.first_name';

        $stmt = $db->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findWithPersonnel(Database $db, int $id): ?array
    {
        $stmt = $db->pdo()->prepare(
            'SELECT w.*, p.personnel_code, p.first_name, p.last_name, p.national_code, u.unit_name, u.unit_code
             FROM monthly_work_records w
             INNER JOIN personnel p ON p.id = w.personnel_id
             INNER JOIN organizational_units u ON u.id = w.unit_id
             WHERE w.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function upsert(Database $db, array $payload): void
    {
        $columns = [
            'personnel_id',
            'unit_id',
            'year',
            'month',
            'status',
            ...self::ALL_FIELDS,
        ];
        $insertColumns = implode(', ', $columns);
        $insertValues = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));

        $updateFields = [
            'unit_id',
            'status',
            ...self::ALL_FIELDS,
        ];
        $updateClause = implode(', ', array_map(static fn (string $c): string => "{$c} = VALUES({$c})", $updateFields));

        $sql = "INSERT INTO monthly_work_records ({$insertColumns}) VALUES ({$insertValues})
                ON DUPLICATE KEY UPDATE {$updateClause}";

        $stmt = $db->pdo()->prepare($sql);
        $stmt->execute(self::normalizePayload($payload));
    }

    /**
     * @param array<int, int> $ids
     */
    public static function bulkUpdateStatus(Database $db, array $ids, string $fromStatus, string $toStatus, ?int $unitId = null): int
    {
        if ($ids === []) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = "UPDATE monthly_work_records
                SET status = ?, updated_at = NOW()
                WHERE id IN ({$placeholders}) AND status = ?";
        $params = [$toStatus, ...$ids, $fromStatus];

        if ($unitId !== null) {
            $sql .= ' AND unit_id = ?';
            $params[] = $unitId;
        }

        $stmt = $db->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public static function listByIds(Database $db, array $ids, int $year, int $month, ?int $unitId = null): array
    {
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = "SELECT w.*, p.personnel_code, p.first_name, p.last_name, p.national_code, u.unit_name, u.unit_code
                FROM monthly_work_records w
                INNER JOIN personnel p ON p.id = w.personnel_id
                INNER JOIN organizational_units u ON u.id = w.unit_id
                WHERE w.id IN ({$placeholders}) AND w.year = ? AND w.month = ?";
        $params = [...$ids, $year, $month];
        if ($unitId !== null) {
            $sql .= ' AND w.unit_id = ?';
            $params[] = $unitId;
        }
        $sql .= ' ORDER BY w.unit_id, p.last_name, p.first_name';

        $stmt = $db->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private static function normalizePayload(array $payload): array
    {
        $data = [];
        foreach (self::NUMERIC_FIELDS as $field) {
            $value = $payload[$field] ?? 0;
            if (is_string($value)) {
                $value = str_replace(',', '', $value);
            }
            $data[$field] = (float)$value;
        }

        $data['notes'] = trim((string)($payload['notes'] ?? ''));
        $data['personnel_id'] = (int)($payload['personnel_id'] ?? 0);
        $data['unit_id'] = (int)($payload['unit_id'] ?? 0);
        $data['year'] = (int)($payload['year'] ?? 0);
        $data['month'] = (int)($payload['month'] ?? 0);
        $status = (string)($payload['status'] ?? 'Draft');
        $data['status'] = in_array($status, self::STATUSES, true) ? $status : 'Draft';

        return $data;
    }
}
