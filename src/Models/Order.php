<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use RuntimeException;
use Throwable;

final class Order
{
    public const STATUSES = ['nowe', 'oplacone', 'w_realizacji', 'wyslane', 'dostarczone', 'anulowane'];

    /**
     * Tworzy zamówienie w transakcji PDO z blokadą wierszy (SELECT ... FOR UPDATE),
     * dzięki czemu nie można zamówić większej liczby sztuk niż dostępny stan magazynowy.
     *
     * @param array<int, int> $cartMap Mapa [product_id => quantity]
     * @param array<string, mixed> $shipping
     */
    public static function createFromCart(int $userId, array $cartMap, array $shipping, ?string $couponCode): int
    {
        if ($cartMap === []) {
            throw new RuntimeException('Koszyk jest pusty.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $subtotal = 0.0;
            $itemsToInsert = [];

            $lockStmt = $pdo->prepare('SELECT id, name, price, stock, is_active FROM products WHERE id = ? FOR UPDATE');
            $decStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

            foreach ($cartMap as $productId => $qty) {
                $productId = (int)$productId;
                $qty = (int)$qty;
                if ($qty <= 0) {
                    continue;
                }

                $lockStmt->execute([$productId]);
                $prod = $lockStmt->fetch();

                if (!$prod || !(int)$prod['is_active']) {
                    throw new RuntimeException('Jeden z produktów w koszyku nie jest już dostępny.');
                }
                if ((int)$prod['stock'] < $qty) {
                    throw new RuntimeException(
                        sprintf('Niewystarczający stan magazynowy dla produktu „%s” (dostępne: %d szt.).', $prod['name'], (int)$prod['stock'])
                    );
                }

                $unitPrice = (float)$prod['price'];
                $subtotal += $unitPrice * $qty;

                $itemsToInsert[] = [
                    'product_id' => $productId,
                    'name'       => (string)$prod['name'],
                    'unit_price' => $unitPrice,
                    'quantity'   => $qty,
                ];
            }

            if ($itemsToInsert === []) {
                throw new RuntimeException('Koszyk jest pusty.');
            }

            $discountAmount = 0.0;
            $appliedCode = null;
            if ($couponCode !== null && trim($couponCode) !== '') {
                $coupon = Coupon::findValid($couponCode, $subtotal);
                if ($coupon !== null) {
                    $appliedCode = (string)$coupon['code'];
                    $discountAmount = round($subtotal * ((int)$coupon['discount_percent'] / 100), 2);
                }
            }

            $total = max(0.0, round($subtotal - $discountAmount, 2));

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders (user_id, status, subtotal, discount_amount, total_amount, coupon_code,
                                     shipping_name, shipping_address, shipping_city, shipping_postal_code,
                                     shipping_phone, payment_method, notes)
                 VALUES (?, \'nowe\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $orderStmt->execute([
                $userId,
                round($subtotal, 2),
                $discountAmount,
                $total,
                $appliedCode,
                trim((string)$shipping['shipping_name']),
                trim((string)$shipping['shipping_address']),
                trim((string)$shipping['shipping_city']),
                trim((string)$shipping['shipping_postal_code']),
                trim((string)$shipping['shipping_phone']),
                (string)$shipping['payment_method'],
                trim((string)($shipping['notes'] ?? '')) ?: null,
            ]);

            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name_snapshot, unit_price, quantity)
                 VALUES (?, ?, ?, ?, ?)'
            );

            foreach ($itemsToInsert as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['name'],
                    $item['unit_price'],
                    $item['quantity'],
                ]);
                $decStmt->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public static function forUser(int $userId): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Pobiera zamówienie WYŁĄCZNIE jeśli należy do wskazanego użytkownika (ochrona przed IDOR).
     */
    public static function findForUser(int $orderId, int $userId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = self::items($orderId);
        return $order;
    }

    public static function findWithItems(int $orderId): ?array
    {
        $sql = 'SELECT o.*, u.email AS customer_email, u.full_name AS customer_name
                FROM orders o
                JOIN users u ON u.id = o.user_id
                WHERE o.id = ?
                LIMIT 1';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = self::items($orderId);
        return $order;
    }

    /** @return array<int, array<string, mixed>> */
    public static function items(int $orderId): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    /** @param array<string, mixed> $filters @return array<int, array<string, mixed>> */
    public static function allWithFilters(array $filters = []): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where[] = 'o.status = ?';
            $params[] = $filters['status'];
        }

        $sql = 'SELECT o.*, u.email AS customer_email, u.full_name AS customer_name,
                       (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS total_qty
                FROM orders o
                JOIN users u ON u.id = o.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY o.created_at DESC, o.id DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function updateStatus(int $orderId, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new RuntimeException('Nieprawidłowy status zamówienia.');
        }
        $stmt = Database::pdo()->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
    }

    /** @return array<string, mixed> */
    public static function stats(): array
    {
        $pdo = Database::pdo();
        $totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $newOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('nowe', 'oplacone')")->fetchColumn();
        $revenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'anulowane'")->fetchColumn();
        $activeProducts = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
        $lowStock = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock <= 5')->fetchColumn();

        return [
            'total_orders'    => $totalOrders,
            'new_orders'      => $newOrders,
            'revenue'         => $revenue,
            'active_products' => $activeProducts,
            'low_stock'       => $lowStock,
        ];
    }
}
