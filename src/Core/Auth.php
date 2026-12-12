<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Obsługa uwierzytelniania i autoryzacji ról (customer / seller).
 */
final class Auth
{
    private const SESSION_USER_ID = '_auth_user_id';
    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    /**
     * Zwraca docelowy algorytm hashowania haseł (Argon2id z fallbackiem na PASSWORD_DEFAULT).
     */
    public static function passwordAlgo(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    public static function hashPassword(string $plainPassword): string
    {
        return password_hash($plainPassword, self::passwordAlgo());
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, self::passwordAlgo());
    }

    public static function login(array $user): void
    {
        Session::start();
        Session::regenerate();
        $_SESSION[self::SESSION_USER_ID] = (int)$user['id'];
        Csrf::rotate();
        self::$cachedUser = $user;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        Session::start();
        unset($_SESSION[self::SESSION_USER_ID]);
        self::$cachedUser = null;
        self::$loaded = true;
        Session::regenerate();
        Csrf::rotate();
    }

    public static function id(): ?int
    {
        Session::start();
        return isset($_SESSION[self::SESSION_USER_ID]) ? (int)$_SESSION[self::SESSION_USER_ID] : null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }
        self::$loaded = true;

        $id = self::id();
        if ($id === null) {
            self::$cachedUser = null;
            return null;
        }

        self::$cachedUser = User::findById($id);
        if (self::$cachedUser === null) {
            unset($_SESSION[self::SESSION_USER_ID]);
        }

        return self::$cachedUser;
    }

    public static function refresh(): void
    {
        self::$loaded = false;
        self::$cachedUser = null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isSeller(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'seller';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Session::flash('warning', 'Zaloguj się, aby uzyskać dostęp do tej strony.');
            $next = $_SERVER['REQUEST_URI'] ?? '/';
            View::redirect('/logowanie?next=' . urlencode($next));
        }
    }

    public static function requireSeller(): void
    {
        if (!self::check()) {
            Session::flash('warning', 'Zaloguj się na konto sprzedawcy.');
            View::redirect('/logowanie?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/panel'));
        }
        if (!self::isSeller()) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Brak uprawnień']);
            exit;
        }
    }
}
