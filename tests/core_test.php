<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/src/Core/Autoloader.php';
require_once $root . '/src/Core/helpers.php';

use App\Core\Autoloader;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\Validator;

Autoloader::register($root . '/src');
Env::load($root . '/.env');
Session::start();

function assertTrue(bool $cond, string $label): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    echo "PASS: {$label}\n";
}

// 1. Database PDO
$pdo = Database::pdo();
$count = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
assertTrue($count === 15, 'Database PDO connected and sees 15 seeded products');

// 2. CSRF
$tok = Csrf::token();
assertTrue(strlen($tok) === 64, 'CSRF token has 64 hex chars');
assertTrue(Csrf::verify($tok) === true, 'CSRF verify accepts valid token');
assertTrue(Csrf::verify('invalid') === false, 'CSRF verify rejects invalid token');
assertTrue(Csrf::verify(null) === false, 'CSRF verify rejects null token');

// 3. XSS escaping helper
assertTrue(e('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', 'e() escapes HTML/JS');

// 4. RateLimiter
$rlKey = 'test_rl_' . bin2hex(random_bytes(4));
RateLimiter::clear($rlKey);
for ($i = 0; $i < 4; $i++) {
    RateLimiter::hit($rlKey, 60);
}
assertTrue(RateLimiter::tooManyAttempts($rlKey, 5, 60) === false, 'RateLimiter allows 4 attempts');
RateLimiter::hit($rlKey, 60);
assertTrue(RateLimiter::tooManyAttempts($rlKey, 5, 60) === true, 'RateLimiter blocks on 5th attempt');
RateLimiter::clear($rlKey);

// 5. Validator
$v = (new Validator())
    ->required('name', '', 'Imię')
    ->email('email', 'nie-email')
    ->minLen('pass', '123', 8, 'Hasło');
assertTrue($v->fails() && count($v->errors()) === 3, 'Validator catches required, email, minLen');

// 6. Mailer -> Mailpit
$sent = Mailer::send('test@zlotysplawik.pl', 'Test Core Mailer — Złoty Spławik', '<p>Wiadomość testowa <strong>OK</strong></p>');
assertTrue($sent === true, 'Mailer sends HTML email via Mailpit SMTP');

echo "ALL CORE TESTS PASSED\n";
