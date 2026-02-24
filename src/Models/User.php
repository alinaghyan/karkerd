<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    private function __construct(
        public readonly int $id,
        public readonly string $username,
        public readonly string $password_hash,
        public readonly string $role,
        public readonly ?int $unit_id,
        public readonly ?int $personnel_id,
        public readonly string $status,
    ) {}

    public static function findById(Database $db, int $id): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findByUsername(Database $db, string $username): ?self
    {
        $stmt = $db->pdo()->prepare('SELECT * FROM users WHERE username = :u LIMIT 1');
        $stmt->execute(['u' => $username]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /**
     * @return array<int, self>
     */
    public static function list(Database $db, ?string $role = null): array
    {
        if ($role !== null) {
            $stmt = $db->pdo()->prepare('SELECT * FROM users WHERE role = :r ORDER BY id DESC');
            $stmt->execute(['r' => $role]);
        } else {
            $stmt = $db->pdo()->query('SELECT * FROM users ORDER BY id DESC');
        }
        $rows = $stmt->fetchAll();
        return array_map(fn ($r) => self::fromRow($r), $rows);
    }

    public static function create(Database $db, array $data): int
    {
        $stmt = $db->pdo()->prepare(
            'INSERT INTO users (username, password_hash, role, unit_id, personnel_id, status)
             VALUES (:u, :p, :r, :uid, :pid, :s)'
        );
        $stmt->execute([
            'u' => $data['username'],
            'p' => $data['password_hash'],
            'r' => $data['role'],
            'uid' => $data['unit_id'] ?? null,
            'pid' => $data['personnel_id'] ?? null,
            's' => $data['status'] ?? 'active',
        ]);
        return (int)$db->pdo()->lastInsertId();
    }

    public static function update(Database $db, int $id, array $data): void
    {
        $stmt = $db->pdo()->prepare(
            'UPDATE users
             SET username = :u, password_hash = :p, role = :r, unit_id = :uid, personnel_id = :pid, status = :s
             WHERE id = :id'
        );
        $stmt->execute([
            'u' => $data['username'],
            'p' => $data['password_hash'],
            'r' => $data['role'],
            'uid' => $data['unit_id'] ?? null,
            'pid' => $data['personnel_id'] ?? null,
            's' => $data['status'] ?? 'active',
            'id' => $id,
        ]);
    }

    public static function updateLinks(Database $db, int $id, ?int $unitId, ?int $personnelId): void
    {
        $stmt = $db->pdo()->prepare('UPDATE users SET unit_id = :uid, personnel_id = :pid WHERE id = :id');
        $stmt->execute(['uid' => $unitId, 'pid' => $personnelId, 'id' => $id]);
    }

    public static function setStatus(Database $db, int $id, string $status): void
    {
        $stmt = $db->pdo()->prepare('UPDATE users SET status = :s WHERE id = :id');
        $stmt->execute(['s' => $status, 'id' => $id]);
    }

    public static function delete(Database $db, int $id): void
    {
        $stmt = $db->pdo()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fromRow(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['username'],
            (string)$row['password_hash'],
            (string)$row['role'],
            $row['unit_id'] !== null ? (int)$row['unit_id'] : null,
            $row['personnel_id'] !== null ? (int)$row['personnel_id'] : null,
            (string)$row['status'],
        );
    }
}
