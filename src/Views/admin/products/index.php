<div class="flex-between mb-2">
    <div>
        <a href="/panel">&larr; Panel sprzedawcy</a>
        <h1 style="margin:6px 0 0;">Zarządzanie produktami</h1>
    </div>
    <a href="/panel/produkty/nowy" class="btn btn-primary">+ Dodaj nowy produkt</a>
</div>

<div class="card table-wrap">
    <table class="data-table">
        <thead>
            <tr><th>ID</th><th>Produkt</th><th>Kategoria</th><th>Cena</th><th>Stan</th><th>Status</th><th>Akcje</th></tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>#<?= (int)$p['id'] ?></td>
                    <td><strong><?= e($p['name']) ?></strong></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td><?= e(money($p['price'])) ?></td>
                    <td>
                        <span class="badge <?= (int)$p['stock'] <= 5 ? 'badge-warning' : 'badge-success' ?>">
                            <?= (int)$p['stock'] ?> szt.
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= (int)$p['is_active'] ? 'badge-primary' : 'badge-muted' ?>">
                            <?= (int)$p['is_active'] ? 'Aktywny' : 'Ukryty' ?>
                        </span>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="/panel/produkty/<?= (int)$p['id'] ?>/edytuj" class="btn btn-outline btn-sm">Edytuj</a>
                        <form method="post" action="/panel/produkty/<?= (int)$p['id'] ?>/usun" style="display:inline;margin:0;" data-confirm="Usunąć lub ukryć produkt <?= e($p['name']) ?>?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-sm">Usuń</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
