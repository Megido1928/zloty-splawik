<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Prosty silnik szablonów PHP z obsługą wspólnego layoutu i bezpiecznym przekierowaniem.
 */
final class View
{
    private static string $viewsDir = '';

    public static function setViewsDir(string $dir): void
    {
        self::$viewsDir = rtrim($dir, '/\\');
    }

    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $templateFile = self::$viewsDir . '/' . ltrim($template, '/') . '.php';
        if (!is_file($templateFile)) {
            throw new \RuntimeException("Brak szablonu widoku: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $templateFile;
        $content = (string)ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = self::$viewsDir . '/' . ltrim($layout, '/') . '.php';
        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }

        require $layoutFile;
    }

    public static function redirect(string $url): never
    {
        // Zabezpieczenie przed Open Redirect — dozwolone wyłącznie ścieżki względne
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
            $url = '/';
        }
        header('Location: ' . $url);
        exit;
    }
}
