<h1>Finalizacja zamówienia</h1>

<div class="grid grid-2">
    <div class="card">
        <h2>Dane do wysyłki i płatność</h2>
        <form method="post" action="/zamowienie">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="shipping_name">Imię i nazwisko odbiorcy</label>
                <input id="shipping_name" type="text" name="shipping_name" class="form-control" required value="<?= e(old('shipping_name', (string)($user['full_name'] ?? ''))) ?>">
            </div>
            <div class="form-group">
                <label for="shipping_phone">Telefon</label>
                <input id="shipping_phone" type="text" name="shipping_phone" class="form-control" required value="<?= e(old('shipping_phone', (string)($user['phone'] ?? ''))) ?>">
            </div>
            <div class="form-group">
                <label for="shipping_address">Ulica i numer</label>
                <input id="shipping_address" type="text" name="shipping_address" class="form-control" required value="<?= e(old('shipping_address', (string)($user['address'] ?? ''))) ?>">
            </div>
            <div class="grid grid-2">
                <div class="form-group">
                    <label for="shipping_postal_code">Kod pocztowy</label>
                    <input id="shipping_postal_code" type="text" name="shipping_postal_code" class="form-control" required value="<?= e(old('shipping_postal_code', (string)($user['postal_code'] ?? ''))) ?>">
                </div>
                <div class="form-group">
                    <label for="shipping_city">Miasto</label>
                    <input id="shipping_city" type="text" name="shipping_city" class="form-control" required value="<?= e(old('shipping_city', (string)($user['city'] ?? ''))) ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="payment_method">Metoda płatności</label>
                <select id="payment_method" name="payment_method" class="form-control">
                    <option value="przelew">Przelew tradycyjny</option>
                    <option value="za_pobraniem">Płatność przy odbiorze (za pobraniem)</option>
                    <option value="blik_demo">BLIK / Szybki przelew (tryb demo)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="notes">Uwagi do zamówienia (opcjonalnie)</label>
                <textarea id="notes" name="notes" class="form-control" placeholder="np. Proszę o zapakowanie wędki w sztywną tubę"><?= e(old('notes')) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Potwierdzam i zamawiam (<?= e(money($summary['total'])) ?>)</button>
        </form>
    </div>

    <div class="card">
        <h2>Twoje produkty</h2>
        <?php foreach ($summary['items'] as $row): ?>
            <div class="flex-between" style="border-bottom:1px solid var(--border);padding:8px 0;">
                <span><?= e($row['product']['name']) ?> × <?= (int)$row['quantity'] ?></span>
                <strong><?= e(money($row['line_total'])) ?></strong>
            </div>
        <?php endforeach; ?>
        <div class="flex-between mt-2"><span>Suma częściowa:</span><span><?= e(money($summary['subtotal'])) ?></span></div>
        <?php if ($summary['discount'] > 0): ?>
            <div class="flex-between" style="color:var(--success);">
                <span>Rabat (<?= e($summary['coupon']['code']) ?>):</span>
                <span>-<?= e(money($summary['discount'])) ?></span>
            </div>
        <?php endif; ?>
        <div class="flex-between mt-1" style="font-size:1.25rem;font-weight:800;color:var(--forest);">
            <span>Do zapłaty:</span>
            <span><?= e(money($summary['total'])) ?></span>
        </div>
    </div>
</div>
