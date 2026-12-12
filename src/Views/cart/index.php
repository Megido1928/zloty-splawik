<?php
declare(strict_types=1);

use App\Core\Auth;
?>
<h1>Koszyk</h1>

<?php if ($summary['items'] === []): ?>
    <div class="card" style="text-align:center;padding:36px;">
        <h3>Twój koszyk jest pusty</h3>
        <p class="text-muted">Dodaj wędki, przynęty lub akcesoria, aby złożyć zamówienie.</p>
        <a href="/produkty" class="btn btn-primary mt-1">Przejdź do sklepu</a>
    </div>
<?php else: ?>
    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Produkt</th>
                    <th>Cena</th>
                    <th>Ilość</th>
                    <th>Wartość</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($summary['items'] as $row): $p = $row['product']; ?>
                    <tr>
                        <td>
                            <a href="/produkt/<?= e($p['slug']) ?>"><strong><?= e($p['name']) ?></strong></a>
                            <div class="text-muted" style="font-size:0.84rem;"><?= e($p['category_name']) ?> | Magazyn: <?= (int)$p['stock'] ?> szt.</div>
                        </td>
                        <td><?= e(money($p['price'])) ?></td>
                        <td>
                            <form method="post" action="/koszyk/aktualizuj" style="display:flex;gap:6px;align-items:center;margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <input type="number" name="quantity" value="<?= (int)$row['quantity'] ?>" min="0" max="<?= (int)$p['stock'] ?>" class="form-control" style="width:74px;padding:6px 8px;">
                                <button type="submit" class="btn btn-outline btn-sm">Zmień</button>
                            </form>
                        </td>
                        <td><strong><?= e(money($row['line_total'])) ?></strong></td>
                        <td>
                            <form method="post" action="/koszyk/usun" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Usuń</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="grid grid-2 mt-2">
        <div class="card">
            <h3>Kod rabatowy</h3>
            <?php if ($summary['coupon'] !== null): ?>
                <p>Aktywny kod: <strong><?= e($summary['coupon']['code']) ?></strong> (-<?= (int)$summary['coupon']['discount_percent'] ?>%)</p>
                <form method="post" action="/koszyk/kupon/usun">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Usuń kod</button>
                </form>
            <?php else: ?>
                <form method="post" action="/koszyk/kupon" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <?= csrf_field() ?>
                    <input type="text" name="coupon_code" class="form-control" style="flex:1;" placeholder="np. RYBA10 lub SZCZUPAK15" required>
                    <button type="submit" class="btn btn-outline">Zastosuj</button>
                </form>
                <p class="text-muted mt-1" style="font-size:0.84rem;">Aktywne kody demo: <code>RYBA10</code> (-10%), <code>SZCZUPAK15</code> (-15% od 200 zł).</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3>Podsumowanie</h3>
            <div class="flex-between"><span>Produkty:</span><span><?= e(money($summary['subtotal'])) ?></span></div>
            <?php if ($summary['discount'] > 0): ?>
                <div class="flex-between" style="color:var(--success);"><span>Rabat:</span><span>-<?= e(money($summary['discount'])) ?></span></div>
            <?php endif; ?>
            <hr style="border:none;border-top:1px solid var(--border);margin:12px 0;">
            <div class="flex-between" style="font-size:1.25rem;font-weight:800;color:var(--forest);">
                <span>Razem do zapłaty:</span>
                <span><?= e(money($summary['total'])) ?></span>
            </div>

            <div class="mt-2">
                <?php if (Auth::check()): ?>
                    <a href="/zamowienie" class="btn btn-primary" style="width:100%;">Przejdź do zamówienia &rarr;</a>
                <?php else: ?>
                    <a href="/logowanie?next=/zamowienie" class="btn btn-primary" style="width:100%;">Zaloguj się, aby zamówić &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
