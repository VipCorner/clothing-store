<?php
/**
 * LOGIN PAGE — Clothing Store Management System
 * Hardened: brute-force lockout, CSRF, session regeneration,
 * constant-time password verification, audit logging.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

// The login page must work before installation — it redirects to install.php
$lockFile = __DIR__ . '/config/installed.lock';
if (!is_file($lockFile)) {
    header('Location: install.php');
    exit;
}

require_once __DIR__ . '/includes/auth.php'; // boots the session + security headers

// Already logged in? Straight to the dashboard.
if (is_logged_in()) {
    redirect('');
}

$error = '';
$username = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    post_guard();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $result = auth_login($username, $password);
        if ($result['ok']) {
            $intended = $_SESSION['intended_url'] ?? '';
            unset($_SESSION['intended_url']);
            // Only follow internal URLs — never redirect to off-site links.
            if ($intended !== '' && str_starts_with($intended, app_base_url())) {
                header('Location: ' . $intended);
                exit;
            }
            redirect('');
        }
        $error = $result['error'];
        // Keep only the (possibly trimmed) username for re-display.
        $username = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Login — <?= e(setting('store_name', APP_NAME)) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
  body {
    min-height: 100vh;
    background: linear-gradient(135deg, #1f2937 0%, #111827 60%, #0b1220 100%);
    display: flex; align-items: center; justify-content: center;
  }
  .login-card {
    width: 100%; max-width: 420px; margin: 1.5rem;
    border: 0; border-radius: 1.25rem;
    box-shadow: 0 20px 60px rgba(0,0,0,.45);
    overflow: hidden;
  }
  .login-brand { background: #0f172a; color: #e2e8f0; padding: 2rem 2rem 1.5rem; text-align: center; }
  .login-brand .logo-badge {
    width: 64px; height: 64px; border-radius: 16px; margin: 0 auto .75rem;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    display: flex; align-items: center; justify-content: center; color: #fff;
  }
  .btn-login { background: #d97706; border: 0; }
  .btn-login:hover, .btn-login:focus { background: #b45309; }
  .input-icon { position: relative; }
  .input-icon .bi { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #9ca3af; }
  .input-icon .form-control { padding-left: 2.5rem; }
</style>
</head>
<body>
<div class="card login-card">
  <div class="login-brand">
    <div class="logo-badge"><i class="bi bi-bag-check-fill fs-2"></i></div>
    <h1 class="h5 mb-1 fw-bold"><?= e(setting('store_name', 'Clothing Store')) ?></h1>
    <div class="small text-secondary">Management System Login</div>
  </div>
  <div class="card-body p-4">

    <?php if (!empty($_GET['timeout'])): ?>
      <div class="alert alert-info py-2 small">
        <i class="bi bi-clock-history me-1"></i>Your session expired due to inactivity. Please sign in again.
      </div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash'])): ?>
      <?php foreach (flash_get() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> py-2 small"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger py-2 small">
        <i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" autocomplete="off" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3 input-icon">
        <i class="bi bi-person"></i>
        <input type="text" class="form-control form-control-lg" id="username" name="username"
               placeholder="Username" value="<?= $username ?>" required autofocus autocomplete="off">
      </div>
      <div class="mb-4 input-icon">
        <i class="bi bi-lock"></i>
        <input type="password" class="form-control form-control-lg" id="password" name="password"
               placeholder="Password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-login btn-lg text-white w-100">
        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
      </button>
    </form>
    <p class="text-center text-secondary small mt-3 mb-0">
      <i class="bi bi-shield-check me-1"></i>Access is role-based. After 5 failed attempts the account locks for 15 minutes.
    </p>
  </div>
</div>
</body>
</html>
