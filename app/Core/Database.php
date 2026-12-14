<?php

declare(strict_types=1);

namespace App\Core;

use Config\Database as DbConfig;

class Database
{
    private static ?\PDO $pdo = null;

    public static function getConnection(): \PDO
    {
        if (self::$pdo === null) {
            $config = DbConfig::getConfig();
            $dsn = "mysql:host={$config['host']};dbname={$config['name']};charset=utf8mb4";

            self::$pdo = new \PDO($dsn, $config['user'], $config['pass'], [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            // Sinkronisasi zona waktu MySQL ke WIT (Asia/Jayapura, UTC+9)
            self::$pdo->exec("SET time_zone = '+09:00'");
        }

        return self::$pdo;
    }
}
