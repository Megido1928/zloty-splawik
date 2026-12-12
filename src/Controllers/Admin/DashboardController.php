<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Models\Order;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireSeller();
        $stats = Order::stats();
        $recentOrders = array_slice(Order::allWithFilters(), 0, 8);

        View::render('admin/dashboard', [
            'title'        => 'Panel sprzedawcy — Złoty Spławik',
            'stats'        => $stats,
            'recentOrders' => $recentOrders,
        ]);
    }
}
