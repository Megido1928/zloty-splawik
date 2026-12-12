<div class="flex-between mb-2">
    <div>
        <a href="/panel">&larr; Panel sprzedawcy</a>
        <h1 style="margin:6px 0 0;">Zamówienia klientów</h1>
    </div>
    <form method="get" action="/panel/zamowienia" style="display:flex;gap:8px;align-items:center;">
        <select name="status" class="form-control" style="width:auto;">
            <option value="">Wszystkie statusy</option>
            <?php foreach ($statuses as $st): ?>
                <option value="<?= e($st) ?>" <?= $activeStatus === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Filtruj</button>
    </form>
</div>

<div class="card table-wrap">
    <table class="data-table">
        <thead>
            <tr><th>Nr</th><th>Klient</th><th>Data</th><th>Sztuk</th><th>Status</th><th>Kwota</th><th>Akcje</th></tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><strong>#<?= (int)$o['id'] ?></strong></td>
                    <td><?= e($o['customer_name']) ?><br><small class="text-muted"><?= e($o['customer_email']) ?></small></td>
                    <td><?= e($o['created_at']) ?></td>
                    <td><?= (int)$o['total_qty'] ?></td>
                    <td><span class="badge <?= e(status_badge_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span></td>
                    <td><strong><?= e(money($o['total_amount'])) ?></strong></td>
                    <td><a href="/panel/zamowienia/<?= (int)$o['id'] ?>" class="btn btn-primary btn-sm">Szczegóły / Status</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
