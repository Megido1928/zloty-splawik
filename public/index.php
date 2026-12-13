<?php
declare(strict_types=1);

/**
 * Front Controller aplikacji „Złoty Spławik”.
 * Wszystkie żądania HTTP (poza statycznymi plikami w public/) trafiają tutaj.
 */

$rootDir = dirname(__DIR__);

require_once $rootDir . '/src/Core/Autoloader.php';
require_once $rootDir . '/src/Core/helpers.php';

use App\Core\Autoloader;
use App\Core\Env;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

Autoloader::register($rootDir . '/src');
Env::load($rootDir . '/.env');
Session::start();
View::setViewsDir($rootDir . '/src/Views');

// Nagłówki bezpieczeństwa HTTP (obrona przed XSS, clickjackingiem, MIME sniffingiem)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; form-action 'self' https://accounts.google.com;");

// Konfiguracja raportowania błędów
if (Env::bool('APP_DEBUG', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

$router = new Router();

// Healthcheck dla Render / chmury
$router->get('/health', static function (): void {
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'ok';
});

// --- Strona główna i strony statyczne ---
$router->get('/', [App\Controllers\HomeController::class, 'index']);
$router->get('/o-sklepie', [App\Controllers\HomeController::class, 'about']);
$router->get('/kontakt', [App\Controllers\HomeController::class, 'contact']);
$router->get('/regulamin', [App\Controllers\HomeController::class, 'terms']);

// --- Katalog produktów i opinie ---
$router->get('/produkty', [App\Controllers\ProductController::class, 'index']);
$router->get('/produkt/{slug}', [App\Controllers\ProductController::class, 'show']);
$router->post('/produkt/{id}/opinia', [App\Controllers\ReviewController::class, 'store']);

// --- Prognoza brań (Open-Meteo API) ---
$router->get('/prognoza-bran', [App\Controllers\ForecastController::class, 'index']);

// --- Autoryzacja i profil klienta ---
$router->get('/logowanie', [App\Controllers\AuthController::class, 'showLogin']);
$router->post('/logowanie', [App\Controllers\AuthController::class, 'login']);
$router->get('/rejestracja', [App\Controllers\AuthController::class, 'showRegister']);
$router->post('/rejestracja', [App\Controllers\AuthController::class, 'register']);
$router->post('/wyloguj', [App\Controllers\AuthController::class, 'logout']);
$router->get('/auth/google', [App\Controllers\AuthController::class, 'googleRedirect']);
$router->get('/auth/google/callback', [App\Controllers\AuthController::class, 'googleCallback']);

$router->get('/profil', [App\Controllers\ProfileController::class, 'edit']);
$router->post('/profil', [App\Controllers\ProfileController::class, 'update']);
$router->post('/profil/haslo', [App\Controllers\ProfileController::class, 'updatePassword']);

// --- Koszyk i zamówienia klienta ---
$router->get('/koszyk', [App\Controllers\CartController::class, 'index']);
$router->post('/koszyk/dodaj', [App\Controllers\CartController::class, 'add']);
$router->post('/koszyk/aktualizuj', [App\Controllers\CartController::class, 'update']);
$router->post('/koszyk/usun', [App\Controllers\CartController::class, 'remove']);
$router->post('/koszyk/kupon', [App\Controllers\CartController::class, 'applyCoupon']);
$router->post('/koszyk/kupon/usun', [App\Controllers\CartController::class, 'removeCoupon']);

$router->get('/zamowienie', [App\Controllers\OrderController::class, 'checkout']);
$router->post('/zamowienie', [App\Controllers\OrderController::class, 'store']);
$router->get('/zamowienia', [App\Controllers\OrderController::class, 'index']);
$router->get('/zamowienia/{id}', [App\Controllers\OrderController::class, 'show']);
$router->get('/zamowienia/{id}/potwierdzenie', [App\Controllers\OrderController::class, 'receipt']);

// --- Panel sprzedawcy ---
$router->get('/panel', [App\Controllers\Admin\DashboardController::class, 'index']);
$router->get('/panel/produkty', [App\Controllers\Admin\ProductController::class, 'index']);
$router->get('/panel/produkty/nowy', [App\Controllers\Admin\ProductController::class, 'create']);
$router->post('/panel/produkty/nowy', [App\Controllers\Admin\ProductController::class, 'store']);
$router->get('/panel/produkty/{id}/edytuj', [App\Controllers\Admin\ProductController::class, 'edit']);
$router->post('/panel/produkty/{id}/edytuj', [App\Controllers\Admin\ProductController::class, 'update']);
$router->post('/panel/produkty/{id}/usun', [App\Controllers\Admin\ProductController::class, 'delete']);

$router->get('/panel/zamowienia', [App\Controllers\Admin\OrderController::class, 'index']);
$router->get('/panel/zamowienia/{id}', [App\Controllers\Admin\OrderController::class, 'show']);
$router->post('/panel/zamowienia/{id}/status', [App\Controllers\Admin\OrderController::class, 'updateStatus']);

$router->get('/panel/kupony', [App\Controllers\Admin\CouponController::class, 'index']);
$router->post('/panel/kupony/nowy', [App\Controllers\Admin\CouponController::class, 'store']);
$router->post('/panel/kupony/{id}/przelacz', [App\Controllers\Admin\CouponController::class, 'toggle']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    error_log('Unhandled exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (Env::bool('APP_DEBUG', false)) {
        echo '<pre>500 Internal Server Error: ' . e($e->getMessage()) . "\n" . e($e->getTraceAsString()) . '</pre>';
    } else {
        echo '<h1>500 — Błąd serwera</h1><p>Przepraszamy, wystąpił nieoczekiwany błąd.</p>';
    }
}
