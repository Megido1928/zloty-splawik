<div class="card" style="max-width:500px;margin:20px auto;">
    <h1>Załóż konto klienta</h1>
    <form method="post" action="/rejestracja">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="full_name">Imię i nazwisko</label>
            <input id="full_name" type="text" name="full_name" class="form-control" required minlength="3" value="<?= e(old('full_name')) ?>">
        </div>

        <div class="form-group">
            <label for="email">Adres e-mail</label>
            <input id="email" type="email" name="email" class="form-control" required value="<?= e(old('email')) ?>">
        </div>

        <div class="form-group">
            <label for="phone">Telefon (opcjonalnie)</label>
            <input id="phone" type="text" name="phone" class="form-control" value="<?= e(old('phone')) ?>">
        </div>

        <div class="form-group">
            <label for="password">Hasło (min. 8 znaków)</label>
            <input id="password" type="password" name="password" class="form-control" required minlength="8">
        </div>

        <div class="form-group">
            <label for="password_confirm">Powtórz hasło</label>
            <input id="password_confirm" type="password" name="password_confirm" class="form-control" required minlength="8">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Utwórz konto</button>
    </form>

    <?php if (!empty($googleEnabled)): ?>
        <div class="mt-2">
            <a href="/auth/google" class="btn btn-outline" style="width:100%;">Zarejestruj się przez Google</a>
        </div>
    <?php endif; ?>

    <p class="mt-2 text-muted" style="text-align:center;">
        Masz już konto? <a href="/logowanie">Zaloguj się</a>
    </p>
</div>
