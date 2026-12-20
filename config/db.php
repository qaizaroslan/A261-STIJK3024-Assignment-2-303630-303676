<?php

/**
 * ============================================
 * ThreadLine Studio
 * Database Connection Configuration
 * ============================================
 */

declare(strict_types=1);

// ============================================
// DATABASE CONFIGURATION
// ============================================

// Environment variables can override these defaults.

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');

define('DB_PORT', getenv('DB_PORT') ?: '3306'); /*'3307' Qaiza's port*/

define('DB_NAME', getenv('DB_NAME') ?: 'threadline_studio');

define('DB_USER', getenv('DB_USER') ?: 'root');

define('DB_PASS', getenv('DB_PASS') ?: '');

define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// ============================================
// PDO DATABASE CONNECTION FUNCTION
// ============================================

function getPDO(): PDO
{
    static $pdo = null;

    // Reuse the existing connection if available.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {

        // Create database connection string.
        $dsn = "mysql:host=" . DB_HOST .
               ";port=" . DB_PORT .
               ";dbname=" . DB_NAME .
               ";charset=" . DB_CHARSET;

        // PDO configuration options.
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        // Establish database connection.
        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            $options
        );

        return $pdo;

    } catch (PDOException $e) {

        // Log the actual database error privately.
        error_log('Database Connection Error: ' . $e->getMessage());

        // Display a generic error to the user.
        throw new RuntimeException(
            'Unable to connect to the database. Please try again later.',
            0,
            $e
        );
    }
}

// ============================================
// END OF DATABASE CONFIGURATION
// ============================================

?>