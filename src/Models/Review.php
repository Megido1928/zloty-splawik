<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Review
{
    /** @return array<int, array<string, mixed>> */
    public static function forProduct(int $productId): array
    {
        $sql = 'SELECT r.*, u.full_name AS author_name
                FROM reviews r
                JOIN users u ON u.id = r.user_id
                WHERE r.product_id = ?
                ORDER BY r.created_at DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    /**
     * Dodaje nową opinię lub aktualizuje istniejącą opinię danego klienta dla tego produktu.
     */
    public static function createOrUpdate(int $productId, int $userId, int $rating, string $comment): void
    {
        $sql = 'INSERT INTO reviews (product_id, user_id, rating, comment)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = CURRENT_TIMESTAMP';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$productId, $userId, $rating, trim($comment)]);
    }
}
