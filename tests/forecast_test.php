<?php
declare(strict_types=1);

/**
 * Testy integracyjne dla Task 8 (Open-Meteo + cache + fallback błędu sieci).
 */

$root = dirname(__DIR__);
require_once $root . '/src/Core/Autoloader.php';
require_once $root . '/src/Core/helpers.php';

App\Core\Autoloader::register($root . '/src');
App\Core\Env::load($root . '/.env');

use App\Core\Database;
use App\Services\FishingForecastService;

function check(bool $cond, string $label): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    echo "PASS: {$label}\n";
}

// Wyczyść cache dla solina i mazury przed testem
Database::pdo()->exec("DELETE FROM weather_cache WHERE location_key IN ('solina', 'mazury')");

// 1. Symulacja błędu sieci -> brak wyjątku 500, bezpieczny fallback ok=false
$errRes = FishingForecastService::getForecast('solina', static fn(string $url): bool => false);
check($errRes['ok'] === false && !empty($errRes['error']) && count($errRes['recommended_products']) > 0, 'API failure returns safe fallback without crashing');

// 2. Realne pobranie z Open-Meteo (lub mock jeśli brak internetu) + zapis do cache
$live = FishingForecastService::getForecast('mazury');
check($live['ok'] === true && $live['bite_score'] >= 15 && count($live['recommended_products']) > 0, 'Live Open-Meteo forecast works and recommends products');

// 3. Drugie wywołanie musi trafić w cache DB
$cached = FishingForecastService::getForecast('mazury');
check($cached['ok'] === true && $cached['from_cache'] === true, 'Second request served from MariaDB weather_cache');

// 4. Endpoint HTTP /prognoza-bran zwraca 200
$ch = curl_init('http://127.0.0.1/prognoza-bran?lowisko=mazury');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$body = (string)curl_exec($ch);
$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
check($code === 200 && str_contains($body, 'Prognoza brań na żywo'), 'GET /prognoza-bran returns HTTP 200');

echo "ALL FORECAST TESTS PASSED\n";
