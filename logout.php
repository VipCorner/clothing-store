<?php
/**
 * LOGOUT — destroys the session, clears the cookie, logs the event.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in() && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    // Logout via GET is allowed but not encouraged; no CSRF-sensitive
    // action is performed here, so the risk is negligible.
}

auth_logout();
redirect('login.php');
