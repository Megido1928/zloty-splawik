<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Mailer;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\Order;
use Throwable;

final class OrderController
{
    public function checkout(): void
    {
        Auth::requireLogin();
        $summary = CartController::buildCartSummary();
        if ($summary['items'] === []) {
            Session::flash('warning', 'Twój koszyk jest pusty.');
            View::redirect('/koszyk');
        }

        View::render('orders/checkout', [
            'title'   => 'Finalizacja zamówienia — Złoty Spławik',
            'summary' => $summary,
            'user'    => Auth::user(),
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        if ($user === null) {
            View::redirect('/logowanie');
        }

        $shipping = [
            'shipping_name'        => trim((string)($_POST['shipping_name'] ?? '')),
            'shipping_address'     => trim((string)($_POST['shipping_address'] ?? '')),
            'shipping_city'        => trim((string)($_POST['shipping_city'] ?? '')),
            'shipping_postal_code' => trim((string)($_POST['shipping_postal_code'] ?? '')),
            'shipping_phone'       => trim((string)($_POST['shipping_phone'] ?? '')),
            'payment_method'       => (string)($_POST['payment_method'] ?? 'przelew'),
            'notes'                => trim((string)($_POST['notes'] ?? '')),
        ];

        Session::flashOld($shipping);

        $v = (new Validator())
            ->required('shipping_name', $shipping['shipping_name'], 'Odbiorca')
            ->required('shipping_address', $shipping['shipping_address'], 'Adres')
            ->required('shipping_city', $shipping['shipping_city'], 'Miasto')
            ->required('shipping_postal_code', $shipping['shipping_postal_code'], 'Kod pocztowy')
            ->required('shipping_phone', $shipping['shipping_phone'], 'Telefon')
            ->inList('payment_method', $shipping['payment_method'], ['przelew', 'za_pobraniem', 'blik_demo'], 'Metoda płatności');

        if ($v->fails()) {
            Session::flash('error', (string)$v->firstError());
            View::redirect('/zamowienie');
        }

        $cartMap = $_SESSION['_cart'] ?? [];
        $couponCode = isset($_SESSION['_coupon']) && is_string($_SESSION['_coupon']) ? $_SESSION['_coupon'] : null;

        try {
            $orderId = Order::createFromCart((int)$user['id'], is_array($cartMap) ? $cartMap : [], $shipping, $couponCode);
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
            View::redirect('/koszyk');
        }

        unset($_SESSION['_cart'], $_SESSION['_coupon']);

        $order = Order::findWithItems($orderId);
        if ($order !== null) {
            $rows = '';
            foreach ($order['items'] as $it) {
                $rows .= '<li>' . e($it['product_name_snapshot']) . ' × ' . (int)$it['quantity'] . ' — ' . e(money($it['unit_price'])) . '</li>';
            }
            $html = '<h2>Potwierdzenie zamówienia #' . $orderId . '</h2>'
                . '<p>Dziękujemy za zakupy w sklepie <strong>Złoty Spławik</strong>!</p>'
                . '<ul>' . $rows . '</ul>'
                . '<p><strong>Do zapłaty: ' . e(money($order['total_amount'])) . '</strong></p>'
                . '<p>Status zamówienia: <strong>Nowe</strong>.</p>';
            Mailer::send((string)$user['email'], "Potwierdzenie zamówienia #{$orderId} — Złoty Spławik", $html);
        }

        Session::flash('success', "Zamówienie #{$orderId} zostało złożone! Wysłaliśmy potwierdzenie na Twój e-mail.");
        View::redirect('/zamowienia/' . $orderId);
    }

    public function index(): void
    {
        Auth::requireLogin();
        $orders = Order::forUser((int)Auth::id());
        View::render('orders/index', [
            'title'  => 'Moje zamówienia — Złoty Spławik',
            'orders' => $orders,
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireLogin();
        $order = Auth::isSeller()
            ? Order::findWithItems((int)$id)
            : Order::findForUser((int)$id, (int)Auth::id());

        if ($order === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Zamówienie nie istnieje']);
            return;
        }

        View::render('orders/show', [
            'title' => 'Zamówienie #' . (int)$order['id'] . ' — Złoty Spławik',
            'order' => $order,
        ]);
    }

    public function receipt(string $id): void
    {
        Auth::requireLogin();
        $order = Auth::isSeller()
            ? Order::findWithItems((int)$id)
            : Order::findForUser((int)$id, (int)Auth::id());

        if ($order === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Zamówienie nie istnieje']);
            return;
        }

        View::render('orders/receipt', [
            'title' => 'Potwierdzenie zamówienia #' . (int)$order['id'],
            'order' => $order,
        ]);
    }
}
