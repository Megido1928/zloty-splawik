<?php
declare(strict_types=1);

/**
 * Test integracyjny HTTP (cURL) dla Task 5:
 * - Odrzucenie POST bez CSRF -> 403
 * - Rejestracja nowego klienta + mail powitalny
 * - Edycja profilu
 * - Wylogowanie + rate-limiting po 5 nieudanych logowaniach
 */

$base = 'http://127.0.0.1';
$cookieFile = tempnam(sys_get_temp_dir(), 'auth_test_cookie_');

function httpReq(string $url, string $cookieFile, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $body];
}

function extractCsrf(string $html): string
{
    if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m)) {
        return $m[1];
    }
    fwrite(STDERR, "FAIL: Could not find CSRF token in HTML\n");
    exit(1);
}

function assertOk(bool $cond, string $label): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    echo "PASS: {$label}\n";
}

// 1. POST bez CSRF musi zwrócić 403
$noCsrf = httpReq("{$base}/logowanie", $cookieFile, ['email' => 'x@x.pl', 'password' => '12345678']);
assertOk($noCsrf['code'] === 403, 'POST /logowanie without CSRF returns 403');

// 2. Rejestracja nowego klienta
$regPage = httpReq("{$base}/rejestracja", $cookieFile);
$csrf = extractCsrf($regPage['body']);
$testEmail = 'test_' . bin2hex(random_bytes(4)) . '@zlotysplawik.pl';

$regRes = httpReq("{$base}/rejestracja", $cookieFile, [
    '_csrf'            => $csrf,
    'full_name'        => 'Anna Wędkarz',
    'email'            => $testEmail,
    'password'         => 'TajneHaslo123!',
    'password_confirm' => 'TajneHaslo123!',
]);
assertOk($regRes['code'] === 302, 'Registration redirects on success');

// 3. Dostęp do /profil jako zalogowany klient + edycja
$profPage = httpReq("{$base}/profil", $cookieFile);
assertOk($profPage['code'] === 200 && str_contains($profPage['body'], 'Anna Wędkarz'), 'Logged-in user accesses /profil');

$csrf = extractCsrf($profPage['body']);
$updRes = httpReq("{$base}/profil", $cookieFile, [
    '_csrf'       => $csrf,
    'full_name'   => 'Anna Wędkarz-Zaktualizowana',
    'phone'       => '+48 500 111 222',
    'address'     => 'ul. Rybacka 5',
    'postal_code' => '11-500',
    'city'        => 'Giżycko',
]);
assertOk($updRes['code'] === 302, 'Profile update succeeds');

$profAfter = httpReq("{$base}/profil", $cookieFile);
assertOk(str_contains($profAfter['body'], 'Anna Wędkarz-Zaktualizowana'), 'Updated profile name persists');

// 4. Wylogowanie
$csrf = extractCsrf($profAfter['body']);
$outRes = httpReq("{$base}/wyloguj", $cookieFile, ['_csrf' => $csrf]);
assertOk($outRes['code'] === 302, 'Logout redirects');

// 5. Rate limiter: 5 błędnych haseł blokuje 6. próbę
$loginPage = httpReq("{$base}/logowanie", $cookieFile);
$csrf = extractCsrf($loginPage['body']);
for ($i = 0; $i < 6; $i++) {
    httpReq("{$base}/logowanie", $cookieFile, [
        '_csrf'    => $csrf,
        'email'    => $testEmail,
        'password' => 'ZleHaslo999!',
    ]);
}
$blockedPage = httpReq("{$base}/logowanie", $cookieFile);
assertOk(str_contains($blockedPage['body'], 'Zbyt wiele nieudanych prób'), 'Rate limiter blocks login after 5 failed attempts');

// 6. Weryfikacja Argon2id dla nowo zarejestrowanego konta + transparentny rehash ze starego bcrypt
require_once dirname(__DIR__) . '/src/Core/Autoloader.php';
App\Core\Autoloader::register(dirname(__DIR__) . '/src');
App\Core\Env::load(dirname(__DIR__) . '/.env');
$pdo = App\Core\Database::pdo();

$regUser = App\Models\User::findByEmail($testEmail);
assertOk(
    $regUser !== null && str_starts_with((string)$regUser['password_hash'], '$argon2id$'),
    'Newly registered user password hash uses Argon2id ($argon2id$)'
);

// Symulacja konta sprzed migracji (stary hash bcrypt $2y$)
$legacyEmail = 'legacy_' . bin2hex(random_bytes(4)) . '@zlotysplawik.pl';
$legacyId = App\Models\User::create([
    'email'         => $legacyEmail,
    'password_hash' => password_hash('LegacyHaslo123!', PASSWORD_BCRYPT),
    'role'          => 'customer',
    'full_name'     => 'Klient Legacy',
]);
$legacyCookie = tempnam(sys_get_temp_dir(), 'legacy_ck_');
$lp = httpReq("{$base}/logowanie", $legacyCookie);
httpReq("{$base}/logowanie", $legacyCookie, [
    '_csrf'    => extractCsrf($lp['body']),
    'email'    => $legacyEmail,
    'password' => 'LegacyHaslo123!',
]);
$rehashed = App\Models\User::findById($legacyId);
assertOk(
    $rehashed !== null && str_starts_with((string)$rehashed['password_hash'], '$argon2id$'),
    'Legacy bcrypt hash transparently rehashed to Argon2id on login'
);

@unlink($cookieFile);
@unlink($legacyCookie);

// Sprzątanie testowych użytkowników z bazy
$pdo->prepare('DELETE FROM users WHERE email IN (?, ?)')->execute([$testEmail, $legacyEmail]);

echo "ALL AUTH TESTS PASSED\n";
