<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Singleton połączenia PDO z MariaDB/MySQL.
 * Wyłączona emulacja prepared statements gwarantuje pełną ochronę przed SQL Injection.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = Env::get('DB_HOST', 'db');
        $port = Env::get('DB_PORT', '3306');
        $name = Env::get('DB_NAME', 'app_db');
        $user = Env::get('DB_USER', 'app_user');
        $pass = Env::get('DB_PASS', 'app_pass');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

        self::$pdo = new PDO($dsn, (string)$user, (string)$pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return self::$pdo;
    }
}
