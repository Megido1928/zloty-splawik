<div class="section-header" style="margin-top:0;">
    <h1><?= $activeCategory ? e($activeCategory['name']) : 'Katalog sprzętu wędkarskiego' ?></h1>
    <span class="text-muted">Znaleziono: <strong><?= count($products) ?></strong></span>
</div>

<?php if ($activeCategory && !empty($activeCategory['description'])): ?>
    <p class="text-muted mb-2"><?= e($activeCategory['description']) ?></p>
<?php endif; ?>

<form method="get" action="/produkty" class="card filter-bar">
    <div>
        <label for="q">Szukaj</label>
        <input id="q" type="text" name="q" class="form-control" placeholder="np. spinning, wobler, kurtka..." value="<?= e($filters['q']) ?>">
    </div>
    <div>
        <label for="kategoria">Kategoria</label>
        <select id="kategoria" name="kategoria" class="form-control">
            <option value="">Wszystkie kategorie</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?> (<?= (int)$cat['product_count'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="min_cena">Cena od (zł)</label>
        <input id="min_cena" type="number" step="0.01" min="0" name="min_cena" class="form-control" value="<?= e($filters['min_price']) ?>">
    </div>
    <div>
        <label for="max_cena">Cena do (zł)</label>
        <input id="max_cena" type="number" step="0.01" min="0" name="max_cena" class="form-control" value="<?= e($filters['max_price']) ?>">
    </div>
    <div>
        <label for="sort">Sortowanie</label>
        <select id="sort" name="sort" class="form-control">
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Najnowsze</option>
            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Cena: rosnąco</option>
            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Cena: malejąco</option>
            <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Najwyżej oceniane</option>
            <option value="name_asc" <?= $filters['sort'] === 'name_asc' ? 'selected' : '' ?>>Nazwa A–Z</option>
        </select>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
        <button type="submit" class="btn btn-primary">Filtruj</button>
        <a href="/produkty" class="btn btn-outline btn-sm">Reset</a>
    </div>
</form>

<?php if ($products === []): ?>
    <div class="card" style="text-align:center;padding:36px;">
        <h3>Brak produktów spełniających kryteria</h3>
        <p class="text-muted">Spróbuj zmienić filtr kategorii lub frazę wyszukiwania.</p>
        <a href="/produkty" class="btn btn-primary mt-1">Pokaż wszystkie produkty</a>
    </div>
<?php else: ?>
    <div class="grid grid-3">
        <?php foreach ($products as $product): ?>
            <article class="card product-card">
                <a href="/produkt/<?= e($product['slug']) ?>">
                    <img class="product-thumb" src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>">
                </a>
                <div class="product-body">
                    <span class="product-cat"><?= e($product['category_name']) ?></span>
                    <h3 class="product-title">
                        <a href="/produkt/<?= e($product['slug']) ?>"><?= e($product['name']) ?></a>
                    </h3>
                    <div class="product-meta">
                        <span class="stars">
                            <?= (int)$product['review_count'] > 0 ? '★ ' . number_format((float)$product['avg_rating'], 1) . ' (' . (int)$product['review_count'] . ')' : 'Brak ocen' ?>
                        </span>
                        <span><?= (int)$product['stock'] > 0 ? 'Magazyn: ' . (int)$product['stock'] . ' szt.' : 'Brak w magazynie' ?></span>
                    </div>
                    <div class="product-price"><?= e(money($product['price'])) ?></div>
                    <div class="product-actions">
                        <a href="/produkt/<?= e($product['slug']) ?>" class="btn btn-outline btn-sm">Szczegóły</a>
                        <?php if ((int)$product['stock'] > 0): ?>
                            <form method="post" action="/koszyk/dodaj" style="display:inline;margin:0;flex:1;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Do koszyka</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
