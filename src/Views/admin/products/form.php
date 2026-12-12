<?php
declare(strict_types=1);

$isEdit = is_array($product);
$action = $isEdit ? '/panel/produkty/' . (int)$product['id'] . '/edytuj' : '/panel/produkty/nowy';
?>
<p class="mb-2"><a href="/panel/produkty">&larr; Wróć do listy produktów</a></p>

<div class="card" style="max-width:760px;">
    <h1><?= $isEdit ? 'Edytuj produkt #' . (int)$product['id'] : 'Dodaj nowy produkt' ?></h1>

    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="name">Nazwa produktu</label>
            <input id="name" type="text" name="name" class="form-control" required value="<?= e(old('name', (string)($product['name'] ?? ''))) ?>">
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label for="category_id">Kategoria</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <?php $selCat = (int)old('category_id', (string)($product['category_id'] ?? 0)); ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $selCat === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="weather_tag">Dopasowanie pogodowe (Prognoza brań)</label>
                <?php $selTag = old('weather_tag', (string)($product['weather_tag'] ?? 'any')); ?>
                <select id="weather_tag" name="weather_tag" class="form-control">
                    <option value="any" <?= $selTag === 'any' ? 'selected' : '' ?>>Uniwersalny (każda pogoda)</option>
                    <option value="wind" <?= $selTag === 'wind' ? 'selected' : '' ?>>Silny wiatr / fala</option>
                    <option value="rain" <?= $selTag === 'rain' ? 'selected' : '' ?>>Deszcz / opady</option>
                    <option value="sun" <?= $selTag === 'sun' ? 'selected' : '' ?>>Słoneczna pogoda</option>
                    <option value="cold" <?= $selTag === 'cold' ? 'selected' : '' ?>>Chłodna woda / niska temp.</option>
                </select>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label for="price">Cena (zł)</label>
                <input id="price" type="number" step="0.01" min="0.01" name="price" class="form-control" required value="<?= e(old('price', (string)($product['price'] ?? ''))) ?>">
            </div>
            <div class="form-group">
                <label for="stock">Stan magazynowy (szt.)</label>
                <input id="stock" type="number" min="0" name="stock" class="form-control" required value="<?= e(old('stock', (string)($product['stock'] ?? '10'))) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="description">Opis produktu</label>
            <textarea id="description" name="description" class="form-control" required><?= e(old('description', (string)($product['description'] ?? ''))) ?></textarea>
        </div>

        <div class="form-group">
            <label for="specs">Parametry techniczne (np. długość, ciężar wyrzutu, waga)</label>
            <input id="specs" type="text" name="specs" class="form-control" value="<?= e(old('specs', (string)($product['specs'] ?? ''))) ?>">
        </div>

        <div class="form-group">
            <label for="image">Zdjęcie produktu (JPG, PNG, WEBP — maks. 2 MB, opcjonalnie)</label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">
            <?php if ($isEdit && !empty($product['image_path'])): ?>
                <div class="mt-1"><small class="text-muted">Aktualne zdjęcie: <?= e($product['image_path']) ?></small></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || (int)$product['is_active'] === 1) ? 'checked' : '' ?>>
                Produkt widoczny w sklepie (aktywny)
            </label>
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Zapisz zmiany' : 'Dodaj produkt' ?></button>
    </form>
</div>
