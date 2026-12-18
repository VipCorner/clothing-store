<?php
/**
 * Database connection (PDO) — Clothing Store Management System
 *
 * Connection credentials live in config/db_config.php, which is written
 * by install.php during the secure installation process. This file is
 * never edited by hand and db_config.php is excluded from version
 * control (it contains the DB password).
 */

declare(strict_types=1);

/**
 * Returns a shared PDO connection with strict error handling.
 * Native prepared statements (ATTR_EMULATE_PREPARES = false) so every
 * query is sent separately from its data — SQL injection protection.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $configFile = __DIR__ . '/db_config.php';
    if (!is_file($configFile)) {
        // Not installed yet — installer or login will handle this.
        throw new RuntimeException('APP_NOT_INSTALLED');
    }

    $config = require $configFile;

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        (int) $config['port'],
        $config['database']
    );

    try {
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
        // Keep MySQL session clock in sync with PHP (CURRENT_TIMESTAMP,
        // NOW() and DATE_SUB() must agree with date() on the PHP side).
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $e) {
        // Never expose credentials or raw driver messages in production.
        error_log('DB connection failed: ' . $e->getMessage());
        throw new RuntimeException('DB_CONNECTION_FAILED');
    }

    return $pdo;
}

/** True when db_config.php exists and a connection can be opened. */
function db_is_installed(): bool
{
    try {
        db();
        return true;
    } catch (RuntimeException | PDOException $e) {
        return false;
    }
}
