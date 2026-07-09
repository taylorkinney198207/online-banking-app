<?php
/**
 * Database Configuration
 * Secure database connection setup for online banking application
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'banking_user');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'online_banking');
define('DB_PORT', getenv('DB_PORT') ?: 3306);
define('DEBUG', getenv('DEBUG') ?: false);

function getDBConnection() {
    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        if ($connection->connect_error) {
            throw new Exception('Database connection failed: ' . $connection->connect_error);
        }
        $connection->set_charset('utf8mb4');
        $connection->query("SET sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        return $connection;
    } catch (Exception $e) {
        error_log('Database Error: ' . $e->getMessage());
        die('Database connection error. Please contact support.');
    }
}

function closeDBConnection($connection) {
    if ($connection) {
        $connection->close();
    }
}
?>