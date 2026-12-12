<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Session;

$currentUser = Auth::user();
$flashes = Session::getFlashes();
$cartCount = cart_count();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Złoty Spławik — Sklep Wędkarski') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-bar">
        <a href="/" class="brand">
            <span class="brand-dot" aria-hidden="true"></span>
            Złoty Spławik
        </a>

        <nav class="nav-links" aria-label="Nawigacja główna">
            <a href="/produkty">Sklep</a>
            <a href="/prognoza-bran">Prognoza brań</a>
            <a href="/o-sklepie">O sklepie</a>
            <a href="/kontakt">Kontakt</a>
            <a href="/koszyk" class="cart-pill">Koszyk (<?= (int)$cartCount ?>)</a>

            <?php if ($currentUser !== null): ?>
                <?php if (Auth::isSeller()): ?>
                    <a href="/panel" class="seller-pill">Panel sprzedawcy</a>
                <?php endif; ?>
                <a href="/zamowienia">Zamówienia</a>
                <a href="/profil"><?= e($currentUser['full_name']) ?></a>
                <form method="post" action="/wyloguj" style="display:inline;margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-btn">Wyloguj</button>
                </form>
            <?php else: ?>
                <a href="/logowanie">Logowanie</a>
                <a href="/rejestracja">Rejestracja</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="site-main">
    <div class="container">
        <?php if ($flashes !== []): ?>
            <div class="flashes" role="status">
                <?php foreach ($flashes as $f): ?>
                    <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <strong>Złoty Spławik</strong> — Sklep Wędkarski &copy; <?= date('Y') ?>
        </div>
        <div class="nav-links">
            <a href="/o-sklepie">O sklepie</a>
            <a href="/regulamin">Regulamin i dostawa</a>
            <a href="/kontakt">Kontakt</a>
            <a href="/prognoza-bran">Prognoza brań</a>
        </div>
    </div>
</footer>
<script src="/assets/js/app.js"></script>
</body>
</html>
