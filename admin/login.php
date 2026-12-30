<?php
require_once __DIR__ . '/lib/auth.php';
if (admin_is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$ip = hayatt_client_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string)($_POST['username'] ?? ''));
    $lockIp = hayatt_rate_check('admin_login_ip', $ip, 5, 900);
    $lockUser = $user !== '' ? hayatt_rate_check('admin_login_user', strtolower($user), 5, 900) : ['allowed' => true, 'retry_after' => 0];
    if (!$lockIp['allowed'] || !$lockUser['allowed']) {
        $retry = max($lockIp['retry_after'], $lockUser['retry_after']);
        $mins = (int)ceil($retry / 60);
        $error = "Too many failed login attempts. Account locked for {$mins} minute(s).";
        hayatt_log_security('login_locked', "Blocked login attempt during lockout ({$mins}m remaining).", 'danger', $user ?: 'guest');
    } elseif (!admin_verify_csrf()) {
        $error = 'Invalid session token. Please try again.';
        hayatt_log_security('login_csrf_fail', 'Invalid CSRF token on login form.', 'warn', 'guest');
    } else {
        $pass = (string)($_POST['password'] ?? '');
        $cfg = admin_config();
        if ($user === $cfg['username'] && password_verify($pass, $cfg['password_hash'])) {
            hayatt_rate_clear('admin_login_ip', $ip);
            hayatt_rate_clear('admin_login_user', strtolower($user));
            session_regenerate_id(true);
            $_SESSION['hayatt_admin_user'] = $user;
            $_SESSION['hayatt_ua'] = admin_ua_fingerprint();
            $_SESSION['hayatt_last_activity'] = time();
            hayatt_log_security('login_success', 'Admin signed in successfully.', 'info', $user);
            header('Location: index.php');
            exit;
        }
        $attemptsIp = hayatt_rate_hit('admin_login_ip', $ip, 900);
        $attemptsUser = $user !== '' ? hayatt_rate_hit('admin_login_user', strtolower($user), 900) : 0;
        $attempts = max($attemptsIp, $attemptsUser);
        $remaining = max(0, 5 - $attempts);
        hayatt_log_security('login_failed', "Failed login for username '{$user}' (attempt {$attempts}/5).", $attempts >= 5 ? 'danger' : 'warn', $user ?: 'guest');
        $error = $attempts >= 5
            ? 'Too many failed login attempts. Locked for 15 minutes.'
            : "Invalid username or password. {$remaining} attempt(s) left before 15-minute lockout.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login — Hayatt Aesthetics</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <div class="login-wrap">
    <div class="login-card">
      <h1>Hayatt Aesthetics</h1>
      <p class="hint" style="margin-bottom:1.5rem;">Protected Admin Panel (No WordPress)</p>
      <?php if ($error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <div class="form-group">
          <label for="username">Username</label>
          <input class="form-control" id="username" name="username" required autofocus autocomplete="username">
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%;justify-content:center;">Sign In</button>
      </form>
      <p class="hint" style="margin-top:1.25rem;text-align:center;"><a href="../">&larr; Back to Website</a></p>
    </div>
  </div>
</body>
</html>
