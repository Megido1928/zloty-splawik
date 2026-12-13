<?php
declare(strict_types=1);

/**
 * Idempotentny skrypt inicjalizacji bazy danych przy starcie kontenera (Render / produkcja).
 * Jeśli tabela `users` jeszcze nie istnieje, wykonuje schema.sql oraz seed.sql.
 */

$root = dirname(__DIR__);
require_once $root . '/src/Core/Autoloader.php';

App\Core\Autoloader::register($root . '/src');
App\Core\Env::load($root . '/.env');

use App\Core\Database;

if ((string)App\Core\Env::get('DB_HOST', '') === '') {
    echo "[migrate] DB_HOST not set, skipping auto-migration.\n";
    exit(0);
}

try {
    $pdo = Database::pdo();
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt !== false && $stmt->fetchColumn() !== false) {
        echo "[migrate] Database already initialized.\n";
        exit(0);
    }

    echo "[migrate] Empty database detected — importing schema.sql and seed.sql...\n";

    foreach (['schema.sql', 'seed.sql'] as $file) {
        $sql = file_get_contents($root . '/database/' . $file);
        if ($sql === false) {
            throw new RuntimeException("Cannot read database/{$file}");
        }
        // Usuń komentarze liniowe "-- ..." i podziel po średniku na końcu linii
        $clean = preg_replace('/^\s*--.*$/m', '', $sql);
        $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', (string)$clean)));
        foreach ($statements as $statement) {
            if ($statement !== '') {
                $pdo->exec($statement);
            }
        }
        echo "[migrate] Imported {$file}.\n";
    }

    echo "[migrate] Initialization complete.\n";
} catch (Throwable $e) {
    fwrite(STDERR, '[migrate] Warning: ' . $e->getMessage() . "\n");
    // Nie przerywamy startu Apache, żeby w logach Render było widać szczegóły
    exit(0);
}
