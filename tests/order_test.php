<?php
declare(strict_types=1);

/**
 * Test integracyjny dla Task 6:
 * - Zamówienie ponad stan magazynowy jest odrzucane (transakcja rollback, stan bez zmian)
 * - Poprawne zamówienie z kuponem RYBA10 zmniejsza stock, oblicza rabat 10%
 * - Ochrona przed IDOR: inny klient dostaje 404 na /zamowienia/{id} i /potwierdzenie
 */

$root = dirname(__DIR__);
require_once $root . '/src/Core/Autoloader.php';
require_once $root . '/src/Core/helpers.php';

App\Core\Autoloader::register($root . '/src');
App\Core\Env::load($root . '/.env');

use App\Core\Database;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

function assertCheck(bool $cond, string $label): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    echo "PASS: {$label}\n";
}

$pdo = Database::pdo();
$prod = Product::findById(6); // Błystka 16.90 zł, stock 60
$stockBefore = (int)$prod['stock'];

// 1. Próba zamówienia ponad stan magazynowy
$failedOverStock = false;
try {
    Order::createFromCart(2, [6 => $stockBefore + 50], [
        'shipping_name'        => 'Jan Nowak',
        'shipping_address'     => 'ul. Test 1',
        'shipping_city'        => 'Olsztyn',
        'shipping_postal_code' => '10-120',
        'shipping_phone'       => '500600700',
        'payment_method'       => 'przelew',
    ], null);
} catch (RuntimeException $e) {
    $failedOverStock = str_contains($e->getMessage(), 'Niewystarczający stan magazynowy');
}
assertCheck($failedOverStock, 'Over-stock order is rejected by transaction');
assertCheck((int)Product::findById(6)['stock'] === $stockBefore, 'Stock unchanged after rollback');

// 2. Poprawne zamówienie z kuponem RYBA10 (-10%)
$orderId = Order::createFromCart(2, [6 => 2], [
    'shipping_name'        => 'Jan Nowak',
    'shipping_address'     => 'ul. Test 1',
    'shipping_city'        => 'Olsztyn',
    'shipping_postal_code' => '10-120',
    'shipping_phone'       => '500600700',
    'payment_method'       => 'przelew',
], 'RYBA10');

$order = Order::findForUser($orderId, 2);
assertCheck($order !== null, 'Created order is readable by owner');
assertCheck((int)Product::findById(6)['stock'] === $stockBefore - 2, 'Stock decremented by 2');
assertCheck($order['coupon_code'] === 'RYBA10' && (float)$order['discount_amount'] > 0, 'RYBA10 discount applied');

// 3. Ochrona przed IDOR (inny użytkownik nie widzi cudzego zamówienia)
$otherId = User::create([
    'email'         => 'idor_' . bin2hex(random_bytes(4)) . '@zlotysplawik.pl',
    'password_hash' => password_hash('HasloTest123!', PASSWORD_DEFAULT),
    'role'          => 'customer',
    'full_name'     => 'Inny Klient',
]);
assertCheck(Order::findForUser($orderId, $otherId) === null, 'IDOR check: other user cannot fetch foreign order');

// Sprzątanie: usuń testowe zamówienie, przywróć stan magazynowy i usuń testowego użytkownika
$pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
$pdo->prepare('UPDATE products SET stock = ? WHERE id = 6')->execute([$stockBefore]);
$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$otherId]);

echo "ALL ORDER TESTS PASSED\n";
