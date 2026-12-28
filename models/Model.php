<?php
// Database connection (PDO)
namespace App\Models;

abstract class Model {
    public static function db(): \PDO {
        static $pdo = null;
        if ($pdo === null) {
            $pdo = new \PDO(
                'mysql:host=localhost;dbname=smartcity;charset=utf8mb4',
                'root', '',
                [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                ]
            );
        }
        return $pdo;
    }
}
