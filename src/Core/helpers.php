<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;

/**
 * Globalny helper ochrony przed XSS — escapuje wszystkie znaki specjalne HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formatowanie kwoty w PLN (np. 349,00 zł).
 */
function money(float|int|string $amount): string
{
    return number_format((float)$amount, 2, ',', ' ') . ' zł';
}

/**
 * Ukryte pole formularza z tokenem CSRF.
 */
function csrf_field(): string
{
    return Csrf::field();
}

/**
 * Poprzednia wartość pola formularza po błędzie walidacji.
 */
function old(string $key, string $default = ''): string
{
    return Session::old($key, $default);
}

/**
 * Czytelna polska etykieta statusu zamówienia.
 */
function status_label(string $status): string
{
    return match ($status) {
        'nowe'         => 'Nowe',
        'oplacone'     => 'Opłacone',
        'w_realizacji' => 'W realizacji',
        'wyslane'      => 'Wysłane',
        'dostarczone'  => 'Dostarczone',
        'anulowane'    => 'Anulowane',
        default        => $status,
    };
}

/**
 * Klasa CSS dla odznaki statusu zamówienia.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'nowe'         => 'badge-info',
        'oplacone'     => 'badge-primary',
        'w_realizacji' => 'badge-warning',
        'wyslane'      => 'badge-accent',
        'dostarczone'  => 'badge-success',
        'anulowane'    => 'badge-danger',
        default        => 'badge-muted',
    };
}

/**
 * Liczba sztuk produktów w koszyku (z sesji).
 */
function cart_count(): int
{
    Session::start();
    $cart = $_SESSION['_cart'] ?? [];
    if (!is_array($cart)) {
        return 0;
    }
    return array_sum(array_map('intval', $cart));
}
