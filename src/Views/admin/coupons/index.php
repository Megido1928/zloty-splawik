<p class="mb-2"><a href="/panel">&larr; Panel sprzedawcy</a></p>
<h1>Kody rabatowe</h1>

<div class="grid grid-2">
    <div class="card table-wrap">
        <h2>Aktywne i archiwalne kody</h2>
        <table class="data-table">
            <thead>
                <tr><th>Kod</th><th>Rabat</th><th>Min. kwota</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $c): ?>
                    <tr>
                        <td><strong><code><?= e($c['code']) ?></code></strong></td>
                        <td>-<?= (int)$c['discount_percent'] ?>%</td>
                        <td><?= e(money($c['min_order_amount'])) ?></td>
                        <td>
                            <span class="badge <?= (int)$c['is_active'] ? 'badge-success' : 'badge-muted' ?>">
                                <?= (int)$c['is_active'] ? 'Aktywny' : 'Wyłączony' ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" action="/panel/kupony/<?= (int)$c['id'] ?>/przelacz" style="margin:0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm"><?= (int)$c['is_active'] ? 'Wyłącz' : 'Włącz' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Dodaj nowy kod rabatowy</h2>
        <form method="post" action="/panel/kupony/nowy">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="code">Kod (np. KARPIARZ20)</label>
                <input id="code" type="text" name="code" class="form-control" required minlength="3" maxlength="50">
            </div>
            <div class="form-group">
                <label for="discount_percent">Zniżka (%)</label>
                <input id="discount_percent" type="number" name="discount_percent" min="1" max="90" value="10" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="min_order_amount">Minimalna wartość zamówienia (zł)</label>
                <input id="min_order_amount" type="number" step="0.01" min="0" name="min_order_amount" value="0" class="form-control">
            </div>
            <div class="form-group">
                <label for="expires_at">Data ważności (opcjonalnie)</label>
                <input id="expires_at" type="date" name="expires_at" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Dodaj kod</button>
        </form>
    </div>
</div>
