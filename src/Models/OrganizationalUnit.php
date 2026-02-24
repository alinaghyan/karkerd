<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class OrganizationalUnit
{
    private function __construct(
        public readonly int $id,
        public readonly string $unit_name,
        public readonly string $unit_code,
        public readonly string $status,
    ) {}

    /**
     * @return array<int, self>
     */
    public static function all(Database $db): array
    {
        $stmt = $db->pdo()->query('SELECT id, unit_name, unit_code, status FROM organizational_units ORDER BY unit_code');
        $rows = $stmt->fetchAll();
        return array_map(fn ($r) => self::fromRow($r), $rows);
    }

    public static function find(Database $db, int $id): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT id, unit_name, unit_code, status FROM organizational_units WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findByName(Database $db, string $name): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT id, unit_name, unit_code, status FROM organizational_units WHERE unit_name = :n LIMIT 1');
        $stmt->execute(['n' => $name]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findByCode(Database $db, string $code): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT id, unit_name, unit_code, status FROM organizational_units WHERE unit_code = :c LIMIT 1');
        $stmt->execute(['c' => $code]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function create(Database $db, string $name, string $code): int
    {
        $stmt = $db->pdo()->prepare('INSERT INTO organizational_units (unit_name, unit_code, status) VALUES (:n, :c, :s)');
        $stmt->execute(['n' => $name, 'c' => $code, 's' => 'active']);
        return (int)$db->pdo()->lastInsertId();
    }

    public static function update(Database $db, int $id, string $name, string $code): void
    {
        $stmt = $db->pdo()->prepare('UPDATE organizational_units SET unit_name = :n, unit_code = :c WHERE id = :id');
        $stmt->execute(['n' => $name, 'c' => $code, 'id' => $id]);
    }

    public static function setStatus(Database $db, int $id, string $status): void
    {
        $stmt = $db->pdo()->prepare('UPDATE organizational_units SET status = :s WHERE id = :id');
        $stmt->execute(['s' => $status, 'id' => $id]);
    }

    public static function delete(Database $db, int $id): void
    {
        $stmt = $db->pdo()->prepare('DELETE FROM organizational_units WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fromRow(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['unit_name'],
            (string)$row['unit_code'],
            (string)$row['status'],
        );
    }
}
