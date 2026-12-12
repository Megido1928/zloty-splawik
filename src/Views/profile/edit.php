<h1>Mój profil</h1>

<div class="grid grid-2">
    <div class="card">
        <h2>Dane kontaktowe i adres dostawy</h2>
        <p class="text-muted">E-mail: <strong><?= e($user['email']) ?></strong> (rola: <code><?= e($user['role']) ?></code>)</p>

        <form method="post" action="/profil">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="full_name">Imię i nazwisko</label>
                <input id="full_name" type="text" name="full_name" class="form-control" required value="<?= e($user['full_name']) ?>">
            </div>
            <div class="form-group">
                <label for="phone">Telefon</label>
                <input id="phone" type="text" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="address">Ulica i numer</label>
                <input id="address" type="text" name="address" class="form-control" value="<?= e($user['address'] ?? '') ?>">
            </div>
            <div class="grid grid-2">
                <div class="form-group">
                    <label for="postal_code">Kod pocztowy</label>
                    <input id="postal_code" type="text" name="postal_code" class="form-control" value="<?= e($user['postal_code'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="city">Miasto</label>
                    <input id="city" type="text" name="city" class="form-control" value="<?= e($user['city'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Zapisz zmiany</button>
        </form>
    </div>

    <div class="card">
        <h2>Zmiana hasła</h2>
        <form method="post" action="/profil/haslo">
            <?= csrf_field() ?>
            <?php if (!empty($user['password_hash'])): ?>
                <div class="form-group">
                    <label for="current_password">Obecne hasło</label>
                    <input id="current_password" type="password" name="current_password" class="form-control" required>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="new_password">Nowe hasło (min. 8 znaków)</label>
                <input id="new_password" type="password" name="new_password" class="form-control" required minlength="8">
            </div>
            <div class="form-group">
                <label for="new_password_confirm">Powtórz nowe hasło</label>
                <input id="new_password_confirm" type="password" name="new_password_confirm" class="form-control" required minlength="8">
            </div>
            <button type="submit" class="btn btn-outline">Zmień hasło</button>
        </form>
    </div>
</div>
