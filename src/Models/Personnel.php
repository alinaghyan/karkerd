<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Personnel
{
    private function __construct(
        public readonly int $id,
        public readonly string $personnel_code,
        public readonly string $first_name,
        public readonly string $last_name,
        public readonly string $national_code,
        public readonly int $unit_id,
        public readonly string $status,
    ) {}

    /**
     * @return array<int, self>
     */
    public static function list(Database $db, ?int $unitId = null): array
    {
        if ($unitId !== null) {
            $stmt = $db->pdo()->prepare('SELECT * FROM personnel WHERE unit_id = :u ORDER BY last_name, first_name');
            $stmt->execute(['u' => $unitId]);
        } else {
            $stmt = $db->pdo()->query('SELECT * FROM personnel ORDER BY unit_id, last_name, first_name');
        }
        $rows = $stmt->fetchAll();
        return array_map(fn ($r) => self::fromRow($r), $rows);
    }

    public static function find(Database $db, int $id): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT * FROM personnel WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findByNationalCode(Database $db, string $nationalCode): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT * FROM personnel WHERE national_code = :nc LIMIT 1');
        $stmt->execute(['nc' => $nationalCode]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findByPersonnelCode(Database $db, string $personnelCode): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT * FROM personnel WHERE personnel_code = :pc LIMIT 1');
        $stmt->execute(['pc' => $personnelCode]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /**
     * @return array<int, self>
     */
    public static function listByUnit(Database $db, int $unitId): array
    {
        $stmt = $db->pdo()->prepare('SELECT * FROM personnel WHERE unit_id = :u AND status = :s ORDER BY last_name, first_name');
        $stmt->execute(['u' => $unitId, 's' => 'active']);
        $rows = $stmt->fetchAll();
        return array_map(fn ($r) => self::fromRow($r), $rows);
    }

    public static function create(Database $db, array $data): int
    {
        $stmt = $db->pdo()->prepare(
            'INSERT INTO personnel (personnel_code, first_name, last_name, national_code, unit_id, status)
             VALUES (:pc, :fn, :ln, :nc, :uid, :s)'
        );
        $stmt->execute([
            'pc' => $data['personnel_code'],
            'fn' => $data['first_name'],
            'ln' => $data['last_name'],
            'nc' => $data['national_code'],
            'uid' => (int)$data['unit_id'],
            's' => $data['status'] ?? 'active',
        ]);
        return (int)$db->pdo()->lastInsertId();
    }

    public static function update(Database $db, int $id, array $data): void
    {
        $stmt = $db->pdo()->prepare(
            'UPDATE personnel
             SET personnel_code = :pc, first_name = :fn, last_name = :ln, national_code = :nc, unit_id = :uid
             WHERE id = :id'
        );
        $stmt->execute([
            'pc' => $data['personnel_code'],
            'fn' => $data['first_name'],
            'ln' => $data['last_name'],
            'nc' => $data['national_code'],
            'uid' => (int)$data['unit_id'],
            'id' => $id,
        ]);
    }

    public static function setStatus(Database $db, int $id, string $status): void
    {
        $stmt = $db->pdo()->prepare('UPDATE personnel SET status = :s WHERE id = :id');
        $stmt->execute(['s' => $status, 'id' => $id]);
    }

    public static function deactivateMissingFromTempTable(Database $db): void
    {
        $db->pdo()->exec(
            "UPDATE personnel p
             LEFT JOIN tmp_import_codes t ON t.national_code = p.national_code
             SET p.status = 'inactive'
             WHERE t.national_code IS NULL"
        );
    }

    public static function delete(Database $db, int $id): void
    {
        $stmt = $db->pdo()->prepare('DELETE FROM personnel WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fromRow(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['personnel_code'],
            (string)$row['first_name'],
            (string)$row['last_name'],
            (string)$row['national_code'],
            (int)$row['unit_id'],
            (string)$row['status'],
        );
    }
}
