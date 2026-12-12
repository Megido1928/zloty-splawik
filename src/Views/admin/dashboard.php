<div class="flex-between mb-2">
    <h1 style="margin:0;">Panel sprzedawcy</h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="/panel/produkty" class="btn btn-primary btn-sm">Produkty</a>
        <a href="/panel/produkty/nowy" class="btn btn-sand btn-sm">+ Dodaj produkt</a>
        <a href="/panel/zamowienia" class="btn btn-outline btn-sm">Zamówienia</a>
        <a href="/panel/kupony" class="btn btn-outline btn-sm">Kody rabatowe</a>
    </div>
</div>

<div class="grid grid-4 mb-2">
    <div class="card stat-card">
        <div class="stat-val"><?= (int)$stats['total_orders'] ?></div>
        <div class="stat-label">Wszystkie zamówienia</div>
    </div>
    <div class="card stat-card">
        <div class="stat-val"><?= (int)$stats['new_orders'] ?></div>
        <div class="stat-label">Nowe / do realizacji</div>
    </div>
    <div class="card stat-card">
        <div class="stat-val"><?= e(money($stats['revenue'])) ?></div>
        <div class="stat-label">Obrót (bez anulowanych)</div>
    </div>
    <div class="card stat-card">
        <div class="stat-val"><?= (int)$stats['active_products'] ?> <small class="text-muted" style="font-size:0.9rem;">(<?= (int)$stats['low_stock'] ?> niski stan)</small></div>
        <div class="stat-label">Aktywne produkty</div>
    </div>
</div>

<div class="card">
    <div class="flex-between mb-2">
        <h2 style="margin:0;">Ostatnie zamówienia</h2>
        <a href="/panel/zamowienia">Zobacz wszystkie &rarr;</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Nr</th><th>Klient</th><th>Data</th><th>Status</th><th>Kwota</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td><strong>#<?= (int)$o['id'] ?></strong></td>
                        <td><?= e($o['customer_name']) ?> <small class="text-muted">(<?= e($o['customer_email']) ?>)</small></td>
                        <td><?= e($o['created_at']) ?></td>
                        <td><span class="badge <?= e(status_badge_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span></td>
                        <td><strong><?= e(money($o['total_amount'])) ?></strong></td>
                        <td><a href="/panel/zamowienia/<?= (int)$o['id'] ?>" class="btn btn-outline btn-sm">Zarządzaj</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
