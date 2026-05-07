<?php
// src/config/database.php


define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'sras');
define('DB_USER',    'root');
define('DB_PASS',    'root');      // hardcoded, no getenv
define('DB_CHARSET', 'utf8mb4');

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                error_log('DB Connection failed: ' . $e->getMessage());
                http_response_code(500);
                die(json_encode(['error' => 'Database unavailable. Please try again later.']));
            }
        }

        return self::$instance;
    }

    private function __clone() {}
    public function __wakeup() {}
}