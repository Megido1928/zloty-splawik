<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\Coupon;
use Throwable;

final class CouponController
{
    public function index(): void
    {
        Auth::requireSeller();
        View::render('admin/coupons/index', [
            'title'   => 'Kody rabatowe — Panel sprzedawcy',
            'coupons' => Coupon::all(),
        ]);
    }

    public function store(): void
    {
        Auth::requireSeller();
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $percent = (string)($_POST['discount_percent'] ?? '');
        $minOrder = (string)($_POST['min_order_amount'] ?? '0');

        $v = (new Validator())
            ->required('code', $code, 'Kod rabatowy')
            ->minLen('code', $code, 3, 'Kod rabatowy')
            ->maxLen('code', $code, 50, 'Kod rabatowy')
            ->numberRange('discount_percent', $percent, 1, 90, 'Rabat (%)')
            ->numberRange('min_order_amount', $minOrder, 0, 99999, 'Minimalna kwota');

        if ($v->fails()) {
            Session::flash('error', (string)$v->firstError());
            View::redirect('/panel/kupony');
        }

        try {
            Coupon::create([
                'code'             => $code,
                'discount_percent' => (int)$percent,
                'min_order_amount' => (float)$minOrder,
                'expires_at'       => !empty($_POST['expires_at']) ? (string)$_POST['expires_at'] . ' 23:59:59' : null,
            ]);
            Session::flash('success', "Dodano kod rabatowy {$code}.");
        } catch (Throwable) {
            Session::flash('error', 'Kod rabatowy o tej nazwie już istnieje.');
        }

        View::redirect('/panel/kupony');
    }

    public function toggle(string $id): void
    {
        Auth::requireSeller();
        Coupon::toggleActive((int)$id);
        Session::flash('info', 'Zmieniono status aktywności kodu rabatowego.');
        View::redirect('/panel/kupony');
    }
}
