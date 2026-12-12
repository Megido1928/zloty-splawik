<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([mb_strtolower(trim($email), 'UTF-8')]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByGoogleId(string $googleId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE google_id = ? LIMIT 1');
        $stmt->execute([$googleId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        $sql = 'INSERT INTO users (email, password_hash, google_id, role, full_name, phone, address, city, postal_code)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            mb_strtolower(trim((string)$data['email']), 'UTF-8'),
            $data['password_hash'] ?? null,
            $data['google_id'] ?? null,
            $data['role'] ?? 'customer',
            trim((string)$data['full_name']),
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['city'] ?? null,
            $data['postal_code'] ?? null,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function linkGoogleId(int $userId, string $googleId): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET google_id = ? WHERE id = ?');
        $stmt->execute([$googleId, $userId]);
    }

    /** @param array<string, mixed> $data */
    public static function updateProfile(int $id, array $data): void
    {
        $sql = 'UPDATE users SET full_name = ?, phone = ?, address = ?, city = ?, postal_code = ? WHERE id = ?';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            trim((string)$data['full_name']),
            trim((string)($data['phone'] ?? '')) ?: null,
            trim((string)($data['address'] ?? '')) ?: null,
            trim((string)($data['city'] ?? '')) ?: null,
            trim((string)($data['postal_code'] ?? '')) ?: null,
            $id,
        ]);
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$passwordHash, $id]);
    }
}
