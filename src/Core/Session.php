<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Bezpieczne zarządzanie sesją PHP (HttpOnly, SameSite=Lax, strict mode)
 * oraz komunikatami jednorazowymi (flash messages) i zapamiętanymi polami formularza.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // W CLI (testy) nie wysyłamy nagłówków ciasteczek
        if (PHP_SAPI !== 'cli') {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');

            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => $isHttps,
            ]);
        }

        session_start();
    }

    public static function regenerate(): void
    {
        self::start();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
    }

    /** @return array<int, array{type: string, message: string}> */
    public static function getFlashes(): array
    {
        self::start();
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return is_array($flashes) ? $flashes : [];
    }

    /** @param array<string, mixed> $input */
    public static function flashOld(array $input): void
    {
        self::start();
        // Nigdy nie zapisuj haseł w sesji
        unset($input['password'], $input['password_confirm'], $input['current_password'], $input['new_password'], $input['_csrf']);
        $_SESSION['_old'] = $input;
    }

    public static function old(string $key, string $default = ''): string
    {
        self::start();
        $val = $_SESSION['_old'][$key] ?? $default;
        return is_scalar($val) ? (string)$val : $default;
    }

    public static function clearOld(): void
    {
        self::start();
        unset($_SESSION['_old']);
    }
}
