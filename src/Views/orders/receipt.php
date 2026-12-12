<div class="card" style="max-width:780px;margin:0 auto;">
    <div class="flex-between mb-2">
        <div>
            <h1 style="margin:0;">Potwierdzenie zamówienia #<?= (int)$order['id'] ?></h1>
            <p class="text-muted" style="margin:4px 0 0;">Data wystawienia: <?= e($order['created_at']) ?></p>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-primary no-print">Drukuj / Zapisz jako PDF</button>
    </div>

    <div class="grid grid-2 mb-2" style="border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:14px 0;">
        <div>
            <strong>Sprzedawca:</strong><br>
            Złoty Spławik Sp. z o.o.<br>
            ul. Jeziorna 14, 11-500 Giżycko<br>
            sklep@zlotysplawik.pl
        </div>
        <div>
            <strong>Nabywca / Adres dostawy:</strong><br>
            <?= e($order['shipping_name']) ?><br>
            <?= e($order['shipping_address']) ?><br>
            <?= e($order['shipping_postal_code']) ?> <?= e($order['shipping_city']) ?><br>
            Tel.: <?= e($order['shipping_phone']) ?>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr><th>Lp.</th><th>Nazwa produktu</th><th>Ilość</th><th>Cena jedn.</th><th>Wartość</th></tr>
        </thead>
        <tbody>
            <?php foreach ($order['items'] as $idx => $it): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><?= e($it['product_name_snapshot']) ?></td>
                    <td><?= (int)$it['quantity'] ?></td>
                    <td><?= e(money($it['unit_price'])) ?></td>
                    <td><?= e(money((float)$it['unit_price'] * (int)$it['quantity'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="mt-2" style="text-align:right;">
        <div>Suma częściowa: <strong><?= e(money($order['subtotal'])) ?></strong></div>
        <?php if ((float)$order['discount_amount'] > 0): ?>
            <div>Rabat (<?= e($order['coupon_code']) ?>): <strong>-<?= e(money($order['discount_amount'])) ?></strong></div>
        <?php endif; ?>
        <div style="font-size:1.3rem;color:var(--forest);margin-top:6px;">
            Razem do zapłaty: <strong><?= e(money($order['total_amount'])) ?></strong>
        </div>
        <div class="text-muted mt-1">Status: <?= e(status_label($order['status'])) ?> | Metoda płatności: <?= e($order['payment_method']) ?></div>
    </div>

    <div class="mt-3 no-print">
        <a href="/zamowienia/<?= (int)$order['id'] ?>" class="btn btn-outline btn-sm">&larr; Wróć do zamówienia</a>
    </div>
</div>
