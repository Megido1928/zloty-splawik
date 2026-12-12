<div class="flex-between mb-2">
    <div>
        <a href="/panel/zamowienia">&larr; Wszystkie zamówienia</a>
        <h1 style="margin:6px 0 0;">Zamówienie #<?= (int)$order['id'] ?></h1>
    </div>
    <span class="badge <?= e(status_badge_class($order['status'])) ?>"><?= e(status_label($order['status'])) ?></span>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3>Zmień status zamówienia</h3>
        <form method="post" action="/panel/zamowienia/<?= (int)$order['id'] ?>/status" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <?= csrf_field() ?>
            <select name="status" class="form-control" style="flex:1;">
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Zapisz i wyślij e-mail</button>
        </form>

        <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">
        <h3>Klient i dostawa</h3>
        <p><strong>Klient:</strong> <?= e($order['customer_name']) ?> (<?= e($order['customer_email']) ?>)</p>
        <p><strong>Odbiorca:</strong> <?= e($order['shipping_name']) ?></p>
        <p><strong>Adres:</strong> <?= e($order['shipping_address']) ?>, <?= e($order['shipping_postal_code']) ?> <?= e($order['shipping_city']) ?></p>
        <p><strong>Telefon:</strong> <?= e($order['shipping_phone']) ?></p>
        <p><strong>Płatność:</strong> <?= e($order['payment_method']) ?></p>
        <?php if (!empty($order['notes'])): ?>
            <p><strong>Uwagi:</strong> <?= e($order['notes']) ?></p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Zamówione pozycje</h3>
        <table class="data-table">
            <thead>
                <tr><th>Produkt</th><th>Ilość</th><th>Cena</th><th>Suma</th></tr>
            </thead>
            <tbody>
                <?php foreach ($order['items'] as $it): ?>
                    <tr>
                        <td><?= e($it['product_name_snapshot']) ?></td>
                        <td><?= (int)$it['quantity'] ?></td>
                        <td><?= e(money($it['unit_price'])) ?></td>
                        <td><strong><?= e(money((float)$it['unit_price'] * (int)$it['quantity'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="mt-2">
            <div class="flex-between"><span>Suma częściowa:</span><span><?= e(money($order['subtotal'])) ?></span></div>
            <?php if ((float)$order['discount_amount'] > 0): ?>
                <div class="flex-between" style="color:var(--success);">
                    <span>Rabat (<?= e($order['coupon_code']) ?>):</span>
                    <span>-<?= e(money($order['discount_amount'])) ?></span>
                </div>
            <?php endif; ?>
            <div class="flex-between mt-1" style="font-size:1.2rem;font-weight:800;color:var(--forest);">
                <span>Razem:</span>
                <span><?= e(money($order['total_amount'])) ?></span>
            </div>
        </div>
        <div class="mt-2">
            <a href="/zamowienia/<?= (int)$order['id'] ?>/potwierdzenie" class="btn btn-sand btn-sm">Otwórz potwierdzenie do druku / PDF</a>
        </div>
    </div>
</div>
