<?php
declare(strict_types=1);

use App\Core\Auth;
?>
<p class="mb-2">
    <a href="/produkty">&larr; Wróć do sklepu</a>
    / <a href="/produkty?kategoria=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a>
</p>

<div class="card product-detail">
    <div>
        <img class="product-detail-img" src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>">
    </div>
    <div>
        <span class="product-cat"><?= e($product['category_name']) ?></span>
        <h1 style="margin:6px 0 10px;"><?= e($product['name']) ?></h1>

        <div class="product-meta mb-2">
            <span class="stars">
                <?= (int)$product['review_count'] > 0
                    ? '★ ' . number_format((float)$product['avg_rating'], 1) . ' / 5 (' . (int)$product['review_count'] . ' opinii)'
                    : 'Brak ocen — bądź pierwszy!' ?>
            </span>
            <span class="badge <?= (int)$product['stock'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                <?= (int)$product['stock'] > 0 ? 'Dostępny: ' . (int)$product['stock'] . ' szt.' : 'Chwilowo niedostępny' ?>
            </span>
        </div>

        <div style="font-size:1.85rem;font-weight:800;color:var(--forest);margin:14px 0;">
            <?= e(money($product['price'])) ?>
        </div>

        <p><?= nl2br(e($product['description'])) ?></p>

        <?php if (!empty($product['specs'])): ?>
            <div style="background:#f3f7f4;border:1px solid var(--border);border-radius:10px;padding:12px 14px;margin:16px 0;">
                <strong>Parametry techniczne:</strong>
                <div class="text-muted mt-1"><?= e($product['specs']) ?></div>
            </div>
        <?php endif; ?>

        <?php if ((int)$product['stock'] > 0): ?>
            <form method="post" action="/koszyk/dodaj" style="display:flex;gap:10px;align-items:center;margin-top:20px;flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <label for="qty" style="font-weight:600;">Ilość:</label>
                <input id="qty" type="number" name="quantity" value="1" min="1" max="<?= (int)$product['stock'] ?>" class="form-control" style="width:90px;">
                <button type="submit" class="btn btn-primary">Dodaj do koszyka</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<section class="mt-3 grid grid-2">
    <div class="card">
        <h2>Opinie klientów (<?= count($reviews) ?>)</h2>
        <?php if ($reviews === []): ?>
            <p class="text-muted">Ten produkt nie ma jeszcze opinii.</p>
        <?php else: ?>
            <?php foreach ($reviews as $rev): ?>
                <div style="border-bottom:1px solid var(--border);padding:12px 0;">
                    <div class="flex-between">
                        <strong><?= e($rev['author_name']) ?></strong>
                        <span class="stars"><?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?></span>
                    </div>
                    <p style="margin:6px 0 4px;"><?= nl2br(e($rev['comment'])) ?></p>
                    <small class="text-muted"><?= e($rev['created_at']) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Dodaj lub zaktualizuj opinię</h2>
        <?php if (Auth::check()): ?>
            <form method="post" action="/produkt/<?= (int)$product['id'] ?>/opinia">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="rating">Ocena (1–5 gwiazdek)</label>
                    <select id="rating" name="rating" class="form-control" required>
                        <option value="5">5 — Rewelacyjny</option>
                        <option value="4">4 — Dobry</option>
                        <option value="3">3 — Przeciętny</option>
                        <option value="2">2 — Słaby</option>
                        <option value="1">1 — Nie polecam</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="comment">Twoja opinia</label>
                    <textarea id="comment" name="comment" class="form-control" required minlength="3" maxlength="1000" placeholder="Podziel się wrażeniami znad wody..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Zapisz opinię</button>
            </form>
        <?php else: ?>
            <p class="text-muted">Aby wystawić ocenę produktu, musisz się zalogować.</p>
            <a href="/logowanie?next=<?= urlencode('/produkt/' . $product['slug']) ?>" class="btn btn-outline">Zaloguj się</a>
        <?php endif; ?>
    </div>
</section>
