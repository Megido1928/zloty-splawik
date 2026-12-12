<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Product;

/**
 * Integracja z zewnętrznym API Open-Meteo (darmowe, bez klucza API).
 * Pobiera aktualne warunki pogodowe dla wybranych polskich łowisk,
 * cache'uje odpowiedź w bazie danych (30 minut), wylicza indeks brań (0-100)
 * oraz dobiera polecane produkty ze sklepu na podstawie tagu pogodowego.
 */
final class FishingForecastService
{
    private const CACHE_TTL_SECONDS = 1800; // 30 minut

    /** @return array<string, array{key: string, name: string, lat: float, lon: float, water: string}> */
    public static function getLocations(): array
    {
        return [
            'mazury'   => ['key' => 'mazury', 'name' => 'Mazury — Giżycko (Niegocin)', 'lat' => 54.0381, 'lon' => 21.7644, 'water' => 'Jeziora polodowcowe'],
            'zegrze'   => ['key' => 'zegrze', 'name' => 'Zalew Zegrzyński', 'lat' => 52.4519, 'lon' => 21.0289, 'water' => 'Zbiornik zaporowy'],
            'zywiec'   => ['key' => 'zywiec', 'name' => 'Jezioro Żywieckie', 'lat' => 49.7186, 'lon' => 19.2033, 'water' => 'Zbiornik podgórski'],
            'krakow'   => ['key' => 'krakow', 'name' => 'Wisła — Kraków', 'lat' => 50.0647, 'lon' => 19.9450, 'water' => 'Rzeka nizinna'],
            'wroclaw'  => ['key' => 'wroclaw', 'name' => 'Odra — Wrocław', 'lat' => 51.1079, 'lon' => 17.0385, 'water' => 'Rzeka nizinna'],
            'solina'   => ['key' => 'solina', 'name' => 'Zalew Soliński', 'lat' => 49.3833, 'lon' => 22.4500, 'water' => 'Głęboki zbiornik górski'],
        ];
    }

    /**
     * @param callable|null $httpFetcher Opcjonalny fetcher do testów jednostkowych (symulacja błędu sieci)
     * @return array<string, mixed>
     */
    public static function getForecast(string $locationKey, ?callable $httpFetcher = null): array
    {
        $locations = self::getLocations();
        $location = $locations[$locationKey] ?? $locations['mazury'];
        $key = $location['key'];

        $weather = self::readCache($key);
        $fromCache = $weather !== null;

        if ($weather === null) {
            $weather = self::fetchFromOpenMeteo($location['lat'], $location['lon'], $httpFetcher);
            if ($weather === null) {
                return [
                    'ok'                   => false,
                    'location'             => $location,
                    'error'                => 'Serwis pogodowy Open-Meteo jest chwilowo niedostępny. Spróbuj ponownie za chwilę.',
                    'recommended_products' => Product::featured(3),
                ];
            }
            self::writeCache($key, $weather);
        }

        $analysis = self::analyzeBiteConditions($weather);
        $recommended = Product::findByWeatherTag($analysis['weather_tag'], 3);

        return [
            'ok'                   => true,
            'from_cache'           => $fromCache,
            'location'             => $location,
            'weather'              => $weather,
            'bite_score'           => $analysis['score'],
            'bite_label'           => $analysis['label'],
            'weather_tag'          => $analysis['weather_tag'],
            'tips'                 => $analysis['tips'],
            'recommended_products' => $recommended,
        ];
    }

    /** @return array<string, float|int>|null */
    private static function readCache(string $key): ?array
    {
        try {
            $stmt = Database::pdo()->prepare('SELECT payload_json, fetched_at FROM weather_cache WHERE location_key = ? LIMIT 1');
            $stmt->execute([$key]);
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }
            $age = time() - strtotime((string)$row['fetched_at']);
            if ($age > self::CACHE_TTL_SECONDS) {
                return null;
            }
            $data = json_decode((string)$row['payload_json'], true);
            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string, mixed> $weather */
    private static function writeCache(string $key, array $weather): void
    {
        try {
            $sql = 'INSERT INTO weather_cache (location_key, payload_json, fetched_at)
                    VALUES (?, ?, NOW())
                    ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json), fetched_at = NOW()';
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute([$key, json_encode($weather, JSON_UNESCAPED_UNICODE)]);
        } catch (\Throwable) {
            // Błąd cache nie przerywa działania strony
        }
    }

    /** @return array<string, float|int>|null */
    private static function fetchFromOpenMeteo(float $lat, float $lon, ?callable $httpFetcher = null): ?array
    {
        $url = sprintf(
            'https://api.open-meteo.com/v1/forecast?latitude=%.4f&longitude=%.4f&current=temperature_2m,precipitation,cloud_cover,pressure_msl,wind_speed_10m&timezone=Europe%%2FWarsaw',
            $lat,
            $lon
        );

        if ($httpFetcher !== null) {
            $raw = $httpFetcher($url);
        } else {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_USERAGENT      => 'ZlotySplawik/1.0',
            ]);
            $raw = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode !== 200) {
                return null;
            }
        }

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $json = json_decode($raw, true);
        $cur = $json['current'] ?? null;
        if (!is_array($cur) || !isset($cur['temperature_2m'], $cur['pressure_msl'], $cur['wind_speed_10m'])) {
            return null;
        }

        return [
            'temperature'   => round((float)$cur['temperature_2m'], 1),
            'pressure'      => round((float)$cur['pressure_msl'], 1),
            'wind_speed'    => round((float)$cur['wind_speed_10m'], 1),
            'precipitation' => round((float)($cur['precipitation'] ?? 0), 1),
            'cloud_cover'   => (int)($cur['cloud_cover'] ?? 50),
        ];
    }

    /**
     * Prosty algorytm oceny warunków wędkarskich i doboru tagu produktowego.
     * @param array<string, float|int> $w
     * @return array{score: int, label: string, weather_tag: string, tips: string[]}
     */
    private static function analyzeBiteConditions(array $w): array
    {
        $score = 60;
        $tips = [];

        $pressure = (float)$w['pressure'];
        $wind = (float)$w['wind_speed'];
        $temp = (float)$w['temperature'];
        $precip = (float)$w['precipitation'];
        $clouds = (int)$w['cloud_cover'];

        if ($pressure >= 1008 && $pressure <= 1024) {
            $score += 20;
            $tips[] = 'Stabilne ciśnienie atmosferyczne sprzyja aktywnemu żerowaniu białorybu i drapieżników.';
        } else {
            $score -= 10;
            $tips[] = 'Ciśnienie poza optymalnym zakresem — warto spowolnić prowadzenie przynęty i szukać ryb głębiej.';
        }

        if ($wind >= 5 && $wind <= 20) {
            $score += 10;
            $tips[] = 'Umiarkowany wiatr dobrze natlenia wodę i maskuje obecność wędkarza na brzegu.';
        } elseif ($wind > 25) {
            $score -= 15;
            $tips[] = 'Silny wiatr — postaw na cięższe przynęty, cienką plecionkę i mocniejszy kij do dalekich rzutów.';
        }

        if ($clouds >= 40 && $clouds <= 85) {
            $score += 10;
            $tips[] = 'Lekkie zachmurzenie zmniejsza płochliwość szczupaków i okoni na płytszych blatach.';
        }

        if ($precip > 0.2) {
            $tips[] = 'Występują opady deszczu — przyda się wodoodporna kurtka membranowa i intensywniejsze kolory przynęt.';
        } elseif ($temp < 7.0) {
            $tips[] = 'Chłodna aura — sięgnij po ciepłą odzież (neopren) i drobny, wysokobiałkowy pellet.';
        }

        $score = max(15, min(98, $score));

        $label = match (true) {
            $score >= 80 => 'Świetne warunki na brania!',
            $score >= 60 => 'Dobre warunki nad wodą',
            $score >= 40 => 'Umiarkowana aktywność ryb',
            default      => 'Trudne warunki — wymagana precyzja',
        };

        // Wybór tagu pogodowego pod rekomendacje produktów
        $weatherTag = 'any';
        if ($precip > 0.2) {
            $weatherTag = 'rain';
        } elseif ($wind > 20) {
            $weatherTag = 'wind';
        } elseif ($temp < 7.0) {
            $weatherTag = 'cold';
        } elseif ($clouds < 35) {
            $weatherTag = 'sun';
        }

        return [
            'score'       => $score,
            'label'       => $label,
            'weather_tag' => $weatherTag,
            'tips'        => $tips,
        ];
    }
}
