<section class="hero">
    <div>
        <h1>Sprzęt wędkarski, który nie zawodzi nad wodą</h1>
        <p>Wędki, przynęty, kołowrotki, zanęty i odzież membranowa wybrane przez praktyków. Szybka wysyłka z Mazur i rabat <strong>RYBA10</strong> (-10%) na start.</p>
        <div class="hero-actions">
            <a href="/produkty" class="btn btn-sand">Przeglądaj sklep</a>
            <a href="/prognoza-bran" class="btn btn-outline-light">Sprawdź prognozę brań</a>
        </div>
    </div>

    <div class="hero-widget">
        <?php if (is_array($forecast) && !empty($forecast['ok'])): ?>
            <h3>Prognoza brań: <?= e($forecast['location']['name']) ?></h3>
            <p><strong>Indeks brań: <?= (int)$forecast['bite_score'] ?>/100</strong> — <?= e($forecast['bite_label']) ?></p>
            <p>Temp.: <?= e($forecast['weather']['temperature']) ?>°C | Ciśnienie: <?= e($forecast['weather']['pressure']) ?> hPa | Wiatr: <?= e($forecast['weather']['wind_speed']) ?> km/h</p>
            <p class="mt-1"><a href="/prognoza-bran" class="btn btn-sand btn-sm">Zobacz polecany sprzęt &rarr;</a></p>
        <?php else: ?>
            <h3>Prognoza brań na żywo</h3>
            <p>Sprawdź warunki pogodowe, ciśnienie i dobierz przynęty oraz odzież pod wybrane polskie łowisko.</p>
            <p class="mt-1"><a href="/prognoza-bran" class="btn btn-sand btn-sm">Otwórz prognozę &rarr;</a></p>
        <?php endif; ?>
    </div>
</section>

<div class="section-header">
    <h2>Kategorie sprzętu</h2>
    <a href="/produkty">Zobacz wszystkie produkty &rarr;</a>
</div>

<div class="grid grid-5">
    <?php foreach ($categories as $cat): ?>
        <a href="/produkty?kategoria=<?= e($cat['slug']) ?>" class="card category-card">
            <img src="/assets/img/cat-<?= e($cat['slug']) ?>.svg" alt="<?= e($cat['name']) ?>">
            <h3><?= e($cat['name']) ?></h3>
            <small><?= (int)$cat['product_count'] ?> produktów</small>
        </a>
    <?php endforeach; ?>
</div>

<div class="section-header">
    <h2>Polecane produkty</h2>
    <a href="/produkty">Pełny katalog &rarr;</a>
</div>

<div class="grid grid-3">
    <?php foreach ($featured as $product): ?>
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
                    <span><?= (int)$product['stock'] > 0 ? 'Dostępny (' . (int)$product['stock'] . ' szt.)' : 'Brak w magazynie' ?></span>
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
