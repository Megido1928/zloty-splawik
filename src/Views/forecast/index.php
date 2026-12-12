<div class="flex-between mb-2">
    <div>
        <h1 style="margin:0;">Prognoza brań na żywo</h1>
        <p class="text-muted" style="margin:4px 0 0;">Dane meteorologiczne pobierane w czasie rzeczywistym z Open-Meteo API (cache 30 min).</p>
    </div>

    <form method="get" action="/prognoza-bran" style="display:flex;gap:8px;align-items:center;">
        <select name="lowisko" class="form-control" style="width:auto;">
            <?php foreach ($locations as $loc): ?>
                <option value="<?= e($loc['key']) ?>" <?= $selected === $loc['key'] ? 'selected' : '' ?>>
                    <?= e($loc['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Sprawdź</button>
    </form>
</div>

<?php if (empty($forecast['ok'])): ?>
    <div class="flash flash-warning"><?= e($forecast['error'] ?? 'Brak danych pogodowych.') ?></div>
<?php else: ?>
    <div class="grid grid-2 mb-2">
        <div class="card" style="background:linear-gradient(135deg, var(--forest) 0%, var(--forest-mid) 100%);color:#fff;">
            <span class="badge badge-warning" style="margin-bottom:10px;"><?= e($forecast['location']['water']) ?></span>
            <h2 style="margin:0 0 8px;color:#fff;"><?= e($forecast['location']['name']) ?></h2>
            <div style="font-size:2.6rem;font-weight:800;color:var(--sand);line-height:1.1;">
                <?= (int)$forecast['bite_score'] ?> / 100
            </div>
            <p style="font-size:1.1rem;font-weight:600;margin:6px 0 14px;"><?= e($forecast['bite_label']) ?></p>

            <div class="grid grid-2" style="gap:10px;">
                <div style="background:rgba(255,255,255,0.12);padding:10px;border-radius:8px;">
                    <small>Temperatura</small><br><strong><?= e($forecast['weather']['temperature']) ?> °C</strong>
                </div>
                <div style="background:rgba(255,255,255,0.12);padding:10px;border-radius:8px;">
                    <small>Ciśnienie</small><br><strong><?= e($forecast['weather']['pressure']) ?> hPa</strong>
                </div>
                <div style="background:rgba(255,255,255,0.12);padding:10px;border-radius:8px;">
                    <small>Wiatr</small><br><strong><?= e($forecast['weather']['wind_speed']) ?> km/h</strong>
                </div>
                <div style="background:rgba(255,255,255,0.12);padding:10px;border-radius:8px;">
                    <small>Zachmurzenie / Opady</small><br><strong><?= (int)$forecast['weather']['cloud_cover'] ?>% / <?= e($forecast['weather']['precipitation']) ?> mm</strong>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>Wskazówki na dzisiejszy wypad</h2>
            <ul>
                <?php foreach ($forecast['tips'] as $tip): ?>
                    <li style="margin-bottom:10px;"><?= e($tip) ?></li>
                <?php endforeach; ?>
            </ul>
            <p class="text-muted mt-2" style="font-size:0.85rem;">
                Źródło: Open-Meteo API <?= !empty($forecast['from_cache']) ? '(odczyt z cache DB)' : '(świeże zapytanie HTTP)' ?>.
            </p>
        </div>
    </div>
<?php endif; ?>

<div class="section-header">
    <h2>Polecany sprzęt na te warunki</h2>
    <a href="/produkty">Zobacz cały katalog &rarr;</a>
</div>

<div class="grid grid-3">
    <?php foreach ($forecast['recommended_products'] as $product): ?>
        <article class="card product-card">
            <a href="/produkt/<?= e($product['slug']) ?>">
                <img class="product-thumb" src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>">
            </a>
            <div class="product-body">
                <span class="product-cat"><?= e($product['category_name']) ?></span>
                <h3 class="product-title"><a href="/produkt/<?= e($product['slug']) ?>"><?= e($product['name']) ?></a></h3>
                <div class="product-price"><?= e(money($product['price'])) ?></div>
                <div class="product-actions">
                    <a href="/produkt/<?= e($product['slug']) ?>" class="btn btn-outline btn-sm">Szczegóły</a>
                    <form method="post" action="/koszyk/dodaj" style="display:inline;margin:0;flex:1;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Do koszyka</button>
                    </form>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
