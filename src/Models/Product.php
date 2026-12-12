<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Product
{
    /** @return array<int, array<string, mixed>> */
    public static function featured(int $limit = 6): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       COALESCE(AVG(r.rating), 0) AS avg_rating,
                       COUNT(r.id) AS review_count
                FROM products p
                JOIN categories c ON c.id = p.category_id
                LEFT JOIN reviews r ON r.product_id = p.id
                WHERE p.is_active = 1
                GROUP BY p.id
                ORDER BY review_count DESC, p.id ASC
                LIMIT ?';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Filtrowanie i sortowanie katalogu produktów (bezpieczne bindowanie parametrów).
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function filter(array $filters = []): array
    {
        $where = ['p.is_active = 1'];
        $params = [];

        if (!empty($filters['category'])) {
            $where[] = 'c.slug = ?';
            $params[] = (string)$filters['category'];
        }

        if (!empty($filters['q'])) {
            $like = '%' . trim((string)$filters['q']) . '%';
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.specs LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $where[] = 'p.price >= ?';
            $params[] = (float)$filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $where[] = 'p.price <= ?';
            $params[] = (float)$filters['max_price'];
        }

        if (!empty($filters['in_stock'])) {
            $where[] = 'p.stock > 0';
        }

        // Biała lista kolumn sortowania (ochrona przed SQLi w ORDER BY)
        $orderBy = match ($filters['sort'] ?? 'newest') {
            'price_asc'  => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'rating'     => 'avg_rating DESC, review_count DESC',
            'name_asc'   => 'p.name ASC',
            default      => 'p.created_at DESC, p.id DESC',
        };

        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       COALESCE(AVG(r.rating), 0) AS avg_rating,
                       COUNT(r.id) AS review_count
                FROM products p
                JOIN categories c ON c.id = p.category_id
                LEFT JOIN reviews r ON r.product_id = p.id
                WHERE ' . implode(' AND ', $where) . '
                GROUP BY p.id
                ORDER BY ' . $orderBy;

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findBySlug(string $slug): ?array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       COALESCE(AVG(r.rating), 0) AS avg_rating,
                       COUNT(r.id) AS review_count
                FROM products p
                JOIN categories c ON c.id = p.category_id
                LEFT JOIN reviews r ON r.product_id = p.id
                WHERE p.slug = ? AND p.is_active = 1
                GROUP BY p.id
                LIMIT 1';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                JOIN categories c ON c.id = p.category_id
                WHERE p.id = ?
                LIMIT 1';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function findByWeatherTag(string $tag, int $limit = 3): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                JOIN categories c ON c.id = p.category_id
                WHERE p.is_active = 1 AND p.stock > 0 AND p.weather_tag IN (?, \'any\')
                ORDER BY (p.weather_tag = ?) DESC, p.id ASC
                LIMIT ?';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->bindValue(1, $tag);
        $stmt->bindValue(2, $tag);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public static function allForAdmin(): array
    {
        $sql = 'SELECT p.*, c.name AS category_name
                FROM products p
                JOIN categories c ON c.id = p.category_id
                ORDER BY p.is_active DESC, p.id DESC';
        return Database::pdo()->query($sql)->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        $sql = 'INSERT INTO products (category_id, name, slug, description, specs, price, stock, image_path, weather_tag, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            (int)$data['category_id'],
            trim((string)$data['name']),
            (string)$data['slug'],
            trim((string)$data['description']),
            trim((string)($data['specs'] ?? '')),
            (float)$data['price'],
            (int)$data['stock'],
            (string)$data['image_path'],
            (string)($data['weather_tag'] ?? 'any'),
            (int)($data['is_active'] ?? 1),
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function update(int $id, array $data): void
    {
        $sql = 'UPDATE products
                SET category_id = ?, name = ?, slug = ?, description = ?, specs = ?,
                    price = ?, stock = ?, image_path = ?, weather_tag = ?, is_active = ?
                WHERE id = ?';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            (int)$data['category_id'],
            trim((string)$data['name']),
            (string)$data['slug'],
            trim((string)$data['description']),
            trim((string)($data['specs'] ?? '')),
            (float)$data['price'],
            (int)$data['stock'],
            (string)$data['image_path'],
            (string)($data['weather_tag'] ?? 'any'),
            (int)($data['is_active'] ?? 1),
            $id,
        ]);
    }

    public static function deleteOrArchive(int $id): string
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
        $stmt->execute([$id]);
        $usedInOrders = (int)$stmt->fetchColumn() > 0;

        if ($usedInOrders) {
            $upd = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
            $upd->execute([$id]);
            return 'archived';
        }

        $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $del->execute([$id]);
        return 'deleted';
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $map = [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
            'Ą' => 'a', 'Ć' => 'c', 'Ę' => 'e', 'Ł' => 'l', 'Ń' => 'n', 'Ó' => 'o', 'Ś' => 's', 'Ź' => 'z', 'Ż' => 'z',
        ];
        $base = strtolower(strtr($name, $map));
        $base = trim((string)preg_replace('/[^a-z0-9]+/', '-', $base), '-');
        if ($base === '') {
            $base = 'produkt';
        }

        $slug = $base;
        $i = 2;
        while (true) {
            $sql = 'SELECT id FROM products WHERE slug = ?' . ($ignoreId !== null ? ' AND id != ?' : '');
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute($ignoreId !== null ? [$slug, $ignoreId] : [$slug]);
            if (!$stmt->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . $i;
            $i++;
        }
    }
}
