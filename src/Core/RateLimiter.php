<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Prosty ogranicznik liczby prób (ochrona logowania przed atakami brute-force).
 * Zapisuje znaczniki czasu nieudanych prób w katalogu tymczasowym systemu.
 */
final class RateLimiter
{
    private static function path(string $key): string
    {
        return sys_get_temp_dir() . '/zloty_splawik_rl_' . sha1($key) . '.json';
    }

    /** @return int[] */
    private static function read(string $key, int $windowSec): array
    {
        $file = self::path($key);
        if (!is_file($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        if ($raw === false) {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return [];
        }
        $cutoff = time() - $windowSec;
        return array_values(array_filter(array_map('intval', $data), static fn(int $ts): bool => $ts >= $cutoff));
    }

    public static function tooManyAttempts(string $key, int $max = 5, int $windowSec = 300): bool
    {
        return count(self::read($key, $windowSec)) >= $max;
    }

    public static function hit(string $key, int $windowSec = 300): void
    {
        $attempts = self::read($key, $windowSec);
        $attempts[] = time();
        @file_put_contents(self::path($key), json_encode($attempts), LOCK_EX);
    }

    public static function clear(string $key): void
    {
        $file = self::path($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public static function remainingSeconds(string $key, int $windowSec = 300): int
    {
        $attempts = self::read($key, $windowSec);
        if ($attempts === []) {
            return 0;
        }
        $oldest = min($attempts);
        return max(0, ($oldest + $windowSec) - time());
    }
}
