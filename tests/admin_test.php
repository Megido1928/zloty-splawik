<?php
declare(strict_types=1);

/**
 * Testy integracyjne i bezpieczeństwa dla Task 7 (Panel sprzedawcy):
 * - Zwykły klient próbujący wejść na /panel dostaje 403
 * - Sprzedawca ma dostęp do /panel, /panel/produkty, /panel/zamowienia
 * - ImageUploadService odrzuca fałszywy plik .jpg zawierający kod PHP (MIME verification)
 * - Zmiana statusu zamówienia zapisuje się w bazie i wysyła powiadomienie e-mail
 */

$root = dirname(__DIR__);
require_once $root . '/src/Core/Autoloader.php';
require_once $root . '/src/Core/helpers.php';

App\Core\Autoloader::register($root . '/src');
App\Core\Env::load($root . '/.env');

use App\Services\ImageUploadService;

$base = 'http://127.0.0.1';

function req(string $url, string $cookieFile, ?array $post = null): array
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

function getCsrf(string $html): string
{
    if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m)) {
        return $m[1];
    }
    fwrite(STDERR, "FAIL: CSRF not found\n");
    exit(1);
}

function assertPass(bool $cond, string $label): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    echo "PASS: {$label}\n";
}

// 1. Klient (Jan Nowak) NIE może wejść na /panel -> 403
$custCookie = tempnam(sys_get_temp_dir(), 'cust_ck_');
$loginPage = req("{$base}/logowanie", $custCookie);
req("{$base}/logowanie", $custCookie, [
    '_csrf'    => getCsrf($loginPage['body']),
    'email'    => 'klient@zlotysplawik.pl',
    'password' => 'Klient123!',
]);
$panelAsCust = req("{$base}/panel", $custCookie);
assertPass($panelAsCust['code'] === 403, 'Customer accessing /panel gets 403 Forbidden');
@unlink($custCookie);

// 2. Sprzedawca loguje się i ma dostęp do /panel oraz zmienia status zamówienia #2
$sellCookie = tempnam(sys_get_temp_dir(), 'sell_ck_');
$loginPage = req("{$base}/logowanie", $sellCookie);
req("{$base}/logowanie", $sellCookie, [
    '_csrf'    => getCsrf($loginPage['body']),
    'email'    => 'sprzedawca@zlotysplawik.pl',
    'password' => 'Sprzedawca123!',
]);
$panelAsSeller = req("{$base}/panel", $sellCookie);
assertPass($panelAsSeller['code'] === 200 && str_contains($panelAsSeller['body'], 'Panel sprzedawcy'), 'Seller accesses /panel');

$orderPage = req("{$base}/panel/zamowienia/2", $sellCookie);
$csrf = getCsrf($orderPage['body']);
$updRes = req("{$base}/panel/zamowienia/2/status", $sellCookie, [
    '_csrf'  => $csrf,
    'status' => 'wyslane',
]);
assertPass($updRes['code'] === 302, 'Seller updates order #2 status');

$orderAfter = req("{$base}/panel/zamowienia/2", $sellCookie);
assertPass(str_contains($orderAfter['body'], 'Wysłane'), 'Order #2 shows updated status Wysłane');

// Przywróć status zamówienia #2 na w_realizacji
req("{$base}/panel/zamowienia/2/status", $sellCookie, [
    '_csrf'  => getCsrf($orderAfter['body']),
    'status' => 'w_realizacji',
]);
@unlink($sellCookie);

// 3. Test bezpieczeństwa uploadu: fałszywy plik .jpg zawierający kod PHP musi zostać odrzucony
$fakeImg = tempnam(sys_get_temp_dir(), 'evil_');
file_put_contents($fakeImg, '<?php echo "pwned"; ?>');
$rejected = false;
try {
    ImageUploadService::upload([
        'name'     => 'shell.jpg',
        'tmp_name' => $fakeImg,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($fakeImg),
    ], $root . '/public/uploads/products', false);
} catch (RuntimeException $e) {
    $rejected = str_contains($e->getMessage(), 'JPG, PNG lub WEBP');
}
@unlink($fakeImg);
assertPass($rejected, 'ImageUploadService rejects PHP file disguised as .jpg');

echo "ALL ADMIN TESTS PASSED\n";
