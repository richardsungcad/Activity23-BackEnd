<?php

namespace App;

use PDO;
use PDOException;

class Database
{
    private static $pdo;

    public static function getInstance()
    {
        if (self::$pdo === null) {
            self::connect();
        }
        return self::$pdo;
    }

    private static function connect()
    {
        $config = require __DIR__ . '/../config/database.php';
        $dbConfig = $config['connections']['mysql'];
        
        $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}";
        
        try {
            self::$pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            
            // Set timezone
            self::$pdo->exec("SET SESSION time_zone = '+00:00'");
            
            // Initialize tables
            self::initializeTables();
        } catch (PDOException $e) {
            throw new PDOException("Connection failed: " . $e->getMessage());
        }
    }

    private static function initializeTables()
    {
        try {
            self::$pdo->exec("CREATE TABLE IF NOT EXISTS `user` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(255) NOT NULL,
                `email` VARCHAR(255) NOT NULL UNIQUE,
                `password` VARCHAR(255) NOT NULL,
                `verified` TINYINT(1) DEFAULT 0,
                `verification_code` VARCHAR(255),
                `reset_code` VARCHAR(255),
                `reset_code_expires` DATETIME,
                `phone` VARCHAR(20),
                `profile_picture` VARCHAR(255),
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (PDOException $e) {
            error_log("Error initializing tables: " . $e->getMessage());
        }
    }

    public static function prepare($query)
    {
        return self::getInstance()->prepare($query);
    }

    public static function query($query)
    {
        return self::getInstance()->query($query);
    }

    public static function quote($string)
    {
        return self::getInstance()->quote($string);
    }
}
