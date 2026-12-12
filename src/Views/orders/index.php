<h1>Moje zamówienia</h1>

<?php if ($orders === []): ?>
    <div class="card" style="text-align:center;padding:36px;">
        <h3>Nie masz jeszcze żadnych zamówień</h3>
        <a href="/produkty" class="btn btn-primary mt-1">Rozpocznij zakupy</a>
    </div>
<?php else: ?>
    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nr</th>
                    <th>Data</th>
                    <th>Status</th>
                    <th>Kwota</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong>#<?= (int)$o['id'] ?></strong></td>
                        <td><?= e($o['created_at']) ?></td>
                        <td><span class="badge <?= e(status_badge_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span></td>
                        <td><strong><?= e(money($o['total_amount'])) ?></strong></td>
                        <td>
                            <a href="/zamowienia/<?= (int)$o['id'] ?>" class="btn btn-outline btn-sm">Szczegóły</a>
                            <a href="/zamowienia/<?= (int)$o['id'] ?>/potwierdzenie" class="btn btn-sand btn-sm">Drukuj / PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
