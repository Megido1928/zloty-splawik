<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Coupon
{
    public static function findValid(string $code, float $subtotal): ?array
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return null;
        }

        $sql = 'SELECT * FROM coupons
                WHERE code = ? AND is_active = 1
                  AND (expires_at IS NULL OR expires_at >= NOW())
                LIMIT 1';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$normalized]);
        $coupon = $stmt->fetch();

        if (!$coupon) {
            return null;
        }
        if ($subtotal < (float)$coupon['min_order_amount']) {
            return null;
        }
        return $coupon;
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return Database::pdo()->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        $sql = 'INSERT INTO coupons (code, discount_percent, min_order_amount, is_active, expires_at)
                VALUES (?, ?, ?, 1, ?)';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            strtoupper(trim((string)$data['code'])),
            (int)$data['discount_percent'],
            (float)($data['min_order_amount'] ?? 0),
            !empty($data['expires_at']) ? (string)$data['expires_at'] : null,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function toggleActive(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE coupons SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
    }
}
