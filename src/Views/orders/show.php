<div class="flex-between mb-2">
    <div>
        <a href="/zamowienia">&larr; Moje zamówienia</a>
        <h1 style="margin:6px 0 0;">Zamówienie #<?= (int)$order['id'] ?></h1>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
        <span class="badge <?= e(status_badge_class($order['status'])) ?>"><?= e(status_label($order['status'])) ?></span>
        <a href="/zamowienia/<?= (int)$order['id'] ?>/potwierdzenie" class="btn btn-sand btn-sm">Potwierdzenie / PDF</a>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3>Pozycje zamówienia</h3>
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
    </div>

    <div class="card">
        <h3>Dane dostawy i płatności</h3>
        <p><strong>Odbiorca:</strong> <?= e($order['shipping_name']) ?></p>
        <p><strong>Adres:</strong> <?= e($order['shipping_address']) ?>, <?= e($order['shipping_postal_code']) ?> <?= e($order['shipping_city']) ?></p>
        <p><strong>Telefon:</strong> <?= e($order['shipping_phone']) ?></p>
        <p><strong>Płatność:</strong> <?= e($order['payment_method']) ?></p>
        <p><strong>Data złożenia:</strong> <?= e($order['created_at']) ?></p>
        <?php if (!empty($order['notes'])): ?>
            <p><strong>Uwagi:</strong> <?= e($order['notes']) ?></p>
        <?php endif; ?>
    </div>
</div>
