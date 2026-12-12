<div class="card" style="max-width:460px;margin:20px auto;">
    <h1>Logowanie</h1>
    <form method="post" action="/logowanie">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next ?? '/') ?>">

        <div class="form-group">
            <label for="email">Adres e-mail</label>
            <input id="email" type="email" name="email" class="form-control" required value="<?= e(old('email')) ?>">
        </div>

        <div class="form-group">
            <label for="password">Hasło</label>
            <input id="password" type="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Zaloguj się</button>
    </form>

    <div class="mt-2" style="text-align:center;">
        <?php if (!empty($googleEnabled)): ?>
            <a href="/auth/google" class="btn btn-outline" style="width:100%;">Zaloguj się przez Google</a>
        <?php else: ?>
            <p class="text-muted" style="font-size:0.84rem;">Logowanie przez Google OAuth 2.0 gotowe po wpisaniu kluczy w <code>.env</code>.</p>
        <?php endif; ?>
    </div>

    <p class="mt-2 text-muted" style="text-align:center;">
        Nie masz jeszcze konta? <a href="/rejestracja">Zarejestruj się</a>
    </p>
</div>
