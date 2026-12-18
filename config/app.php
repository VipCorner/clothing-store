<?php
/**
 * Application configuration — Clothing Store Management System
 *
 * This file is loaded on every request. It sets error reporting,
 * security headers and hardened session parameters.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Error reporting
// In production (live server) display_errors must stay off and errors
// are logged instead, so stack traces never leak to visitors.
// ---------------------------------------------------------------------
define('APP_ENV', 'production');            // 'development' | 'production'
define('APP_NAME', 'Clothing Store Management System');
define('APP_VERSION', '1.0.0');

if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}

define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads');

// ---------------------------------------------------------------------
// Timezone
// ---------------------------------------------------------------------
date_default_timezone_set('Asia/Dhaka');

// ---------------------------------------------------------------------
// Secure session cookie settings
// Applied before session_start() anywhere in the app.
// ---------------------------------------------------------------------
function app_configure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,               // session cookie, expires on browser close
        'path'     => '/',
        'domain'   => '',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,            // JavaScript must not read the session cookie
        'samesite' => 'Lax',           // CSRF mitigation for cross-site POSTs
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('CSMS_SESSION');
}

// ---------------------------------------------------------------------
// Security headers — sent on every page via app_send_security_headers()
// ---------------------------------------------------------------------
function app_send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
    header_remove('X-Powered-By');
}

// ---------------------------------------------------------------------
// URL helpers — the app lives in a folder that may or may not be the
// web root, so every link is built from BASE_URL.
// ---------------------------------------------------------------------
function app_base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    // Walk up until we find the application root (folder containing config/)
    $rootName = basename(BASE_PATH);
    $pos = strpos($scriptDir, '/' . $rootName);
    $base = ($pos !== false) ? rtrim(substr($scriptDir, 0, $pos + strlen('/' . $rootName)), '/') : rtrim($scriptDir, '/');
    return $base;
}

function url(string $path = ''): string
{
    return app_base_url() . '/' . ltrim($path, '/');
}
