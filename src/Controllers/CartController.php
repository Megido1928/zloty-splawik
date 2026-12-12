<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Models\Coupon;
use App\Models\Product;

final class CartController
{
    /** @return array{items: array<int, array<string, mixed>>, subtotal: float, discount: float, total: float, coupon: ?array} */
    public static function buildCartSummary(): array
    {
        Session::start();
        $raw = $_SESSION['_cart'] ?? [];
        if (!is_array($raw)) {
            $raw = [];
        }

        $items = [];
        $subtotal = 0.0;

        foreach ($raw as $productId => $qty) {
            $product = Product::findById((int)$productId);
            if ($product === null || !(int)$product['is_active']) {
                unset($_SESSION['_cart'][$productId]);
                continue;
            }
            $qty = max(1, (int)$qty);
            $lineTotal = round((float)$product['price'] * $qty, 2);
            $subtotal += $lineTotal;
            $items[] = [
                'product'    => $product,
                'quantity'   => $qty,
                'line_total' => $lineTotal,
            ];
        }

        $couponCode = $_SESSION['_coupon'] ?? null;
        $coupon = is_string($couponCode) ? Coupon::findValid($couponCode, $subtotal) : null;
        if ($couponCode !== null && $coupon === null) {
            unset($_SESSION['_coupon']);
        }

        $discount = $coupon !== null ? round($subtotal * ((int)$coupon['discount_percent'] / 100), 2) : 0.0;
        $total = max(0.0, round($subtotal - $discount, 2));

        return [
            'items'    => $items,
            'subtotal' => round($subtotal, 2),
            'discount' => $discount,
            'total'    => $total,
            'coupon'   => $coupon,
        ];
    }

    public function index(): void
    {
        $summary = self::buildCartSummary();
        View::render('cart/index', [
            'title'   => 'Koszyk — Złoty Spławik',
            'summary' => $summary,
        ]);
    }

    public function add(): void
    {
        Session::start();
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));

        $product = Product::findById($productId);
        if ($product === null || !(int)$product['is_active']) {
            Session::flash('error', 'Wybrany produkt nie istnieje.');
            View::redirect('/produkty');
        }

        $current = (int)($_SESSION['_cart'][$productId] ?? 0);
        $newQty = $current + $qty;

        if ($newQty > (int)$product['stock']) {
            Session::flash('warning', "Dostępna ilość produktu „{$product['name']}” to maksymalnie {$product['stock']} szt.");
            $newQty = (int)$product['stock'];
        }

        if ($newQty > 0) {
            $_SESSION['_cart'][$productId] = $newQty;
            Session::flash('success', "Dodano „{$product['name']}” do koszyka.");
        }

        View::redirect('/koszyk');
    }

    public function update(): void
    {
        Session::start();
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);

        if ($qty <= 0) {
            unset($_SESSION['_cart'][$productId]);
            Session::flash('info', 'Usunięto produkt z koszyka.');
            View::redirect('/koszyk');
        }

        $product = Product::findById($productId);
        if ($product === null) {
            unset($_SESSION['_cart'][$productId]);
            View::redirect('/koszyk');
        }

        if ($qty > (int)$product['stock']) {
            Session::flash('warning', "Maksymalna dostępna ilość to {$product['stock']} szt.");
            $qty = (int)$product['stock'];
        }

        $_SESSION['_cart'][$productId] = $qty;
        Session::flash('success', 'Zaktualizowano ilość w koszyku.');
        View::redirect('/koszyk');
    }

    public function remove(): void
    {
        Session::start();
        $productId = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['_cart'][$productId]);
        Session::flash('info', 'Produkt został usunięty z koszyka.');
        View::redirect('/koszyk');
    }

    public function applyCoupon(): void
    {
        Session::start();
        $code = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
        $summary = self::buildCartSummary();

        $coupon = Coupon::findValid($code, $summary['subtotal']);
        if ($coupon === null) {
            Session::flash('error', 'Kod rabatowy jest nieprawidłowy, nieaktywny lub nie spełnia minimalnej kwoty zamówienia.');
            View::redirect('/koszyk');
        }

        $_SESSION['_coupon'] = $coupon['code'];
        Session::flash('success', "Zastosowano kod rabatowy {$coupon['code']} (-{$coupon['discount_percent']}%).");
        View::redirect('/koszyk');
    }

    public function removeCoupon(): void
    {
        Session::start();
        unset($_SESSION['_coupon']);
        Session::flash('info', 'Usunięto kod rabatowy.');
        View::redirect('/koszyk');
    }
}
