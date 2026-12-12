<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Mailer;
use App\Core\Session;
use App\Core\View;
use App\Models\Order;

final class OrderController
{
    public function index(): void
    {
        Auth::requireSeller();
        $status = trim((string)($_GET['status'] ?? ''));
        $orders = Order::allWithFilters(['status' => $status]);

        View::render('admin/orders/index', [
            'title'        => 'Zarządzanie zamówieniami — Panel sprzedawcy',
            'orders'       => $orders,
            'activeStatus' => $status,
            'statuses'     => Order::STATUSES,
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireSeller();
        $order = Order::findWithItems((int)$id);
        if ($order === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Zamówienie nie istnieje']);
            return;
        }

        View::render('admin/orders/show', [
            'title'    => 'Zamówienie #' . (int)$order['id'] . ' — Panel sprzedawcy',
            'order'    => $order,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateStatus(string $id): void
    {
        Auth::requireSeller();
        $orderId = (int)$id;
        $order = Order::findWithItems($orderId);
        if ($order === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Zamówienie nie istnieje']);
            return;
        }

        $newStatus = (string)($_POST['status'] ?? '');
        if (!in_array($newStatus, Order::STATUSES, true)) {
            Session::flash('error', 'Wybrano nieprawidłowy status zamówienia.');
            View::redirect("/panel/zamowienia/{$orderId}");
        }

        Order::updateStatus($orderId, $newStatus);

        // Powiadomienie e-mail do klienta o zmianie statusu
        $label = status_label($newStatus);
        $html = "<h2>Zmiana statusu zamówienia #{$orderId}</h2>"
            . '<p>Cześć <strong>' . e($order['customer_name']) . '</strong>,</p>'
            . '<p>Twoje zamówienie w sklepie <strong>Złoty Spławik</strong> zmieniło status na: <strong>' . e($label) . '</strong>.</p>'
            . '<p>Kwota zamówienia: ' . e(money($order['total_amount'])) . '</p>';
        Mailer::send((string)$order['customer_email'], "Zamówienie #{$orderId}: status „{$label}” — Złoty Spławik", $html);

        Session::flash('success', "Zmieniono status zamówienia #{$orderId} na „{$label}” i wysłano powiadomienie e-mail do klienta.");
        View::redirect("/panel/zamowienia/{$orderId}");
    }
}
