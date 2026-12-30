<?php
require_once __DIR__ . '/lib/auth.php';
require_once admin_root() . '/api/smtp_mailer.php';
admin_require_login();

$mailPath = admin_root() . '/config/mail.php';
$mailCfg = file_exists($mailPath) ? require $mailPath : [];
$adminPath = admin_root() . '/config/admin.php';
$adminCfg = admin_config();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_smtp') {
        $newPass = (string)($_POST['smtp_password'] ?? '');
        $cfg = [
            'smtp_enabled'    => !empty($_POST['smtp_enabled']),
            'smtp_host'       => trim((string)($_POST['smtp_host'] ?? 'smtp.gmail.com')),
            'smtp_port'       => (int)($_POST['smtp_port'] ?? 587),
            'smtp_encryption' => in_array($_POST['smtp_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_encryption'] : 'tls',
            'smtp_username'   => trim((string)($_POST['smtp_username'] ?? '')),
            'smtp_password'   => $newPass !== '' ? $newPass : ($mailCfg['smtp_password'] ?? ''),
            'from_email'      => trim((string)($_POST['from_email'] ?? '')),
            'from_name'       => trim((string)($_POST['from_name'] ?? 'Hayatt Aesthetics Website')),
            'to_email'        => trim((string)($_POST['to_email'] ?? 'hayattaesthetics@gmail.com')),
        ];
        $php = "<?php\nreturn " . var_export($cfg, true) . ";\n";
        file_put_contents($mailPath, $php, LOCK_EX);
        hayatt_log_security('smtp_updated', "Updated SMTP settings (enabled=" . ($cfg['smtp_enabled'] ? 'yes' : 'no') . ").", 'info');
        admin_flash('success', 'SMTP settings saved.');
        header('Location: settings.php');
        exit;
    }

    if ($action === 'test_smtp') {
        $to = trim((string)($_POST['test_to'] ?? ($mailCfg['to_email'] ?? '')));
        $res = hayatt_smtp_send(
            $mailCfg,
            $to,
            'SMTP Test — Hayatt Aesthetics',
            "This is a test email sent from your WordPress-free Hayatt Aesthetics admin panel at " . date('c') . ".\n"
        );
        if ($res['ok']) {
            admin_flash('success', "Test email sent successfully to $to!");
        } else {
            admin_flash('error', 'SMTP Test Failed: ' . $res['error']);
        }
        header('Location: settings.php');
        exit;
    }

    if ($action === 'change_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $cfm = (string)($_POST['confirm_password'] ?? '');
        $pwErr = admin_validate_password($new);
        if (!password_verify($cur, $adminCfg['password_hash'])) {
            hayatt_log_security('password_change_failed', 'Incorrect current password entered.', 'warn');
            admin_flash('error', 'Current password is incorrect.');
        } elseif ($pwErr !== null) {
            admin_flash('error', $pwErr);
        } elseif ($new !== $cfm) {
            admin_flash('error', 'New password and confirmation do not match.');
        } else {
            $newCfg = [
                'username'      => $adminCfg['username'],
                'password_hash' => password_hash($new, PASSWORD_DEFAULT),
            ];
            file_put_contents($adminPath, "<?php\nreturn " . var_export($newCfg, true) . ";\n", LOCK_EX);
            hayatt_log_security('password_changed', 'Admin password updated successfully.', 'info');
            admin_flash('success', 'Admin password updated successfully.');
        }
        header('Location: settings.php');
        exit;
    }
}

$flash = admin_get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Settings — Hayatt Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-brand">HAYATT AESTHETICS</div>
    <div class="sidebar-sub">Admin Panel</div>
    <nav>
      <a href="index.php">Dashboard</a>
      <a href="enquiries.php">Enquiries</a>
      <a href="blogs.php">Blog Posts</a>
      <a href="images.php">Media &amp; WebP</a>
      <a href="security.php">Security Log</a>
      <a href="settings.php" class="active">SMTP &amp; Password</a>
      <a href="../" target="_blank">View Website &nearr;</a>
      <a href="logout.php">Sign Out</a>
    </nav>
  </aside>
  <main class="main">
    <div class="page-head"><h1>SMTP &amp; Security Settings</h1></div>
    <?= admin_default_pw_banner() ?>
    <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

    <div class="card">
      <h2>SMTP Email Configuration</h2>
      <p class="hint" style="margin-bottom:1rem;">For Gmail, turn on 2-Step Verification and use a <strong>16-character App Password</strong> (not your regular Gmail password). Host: <code>smtp.gmail.com</code>, Port: <code>587</code>, Encryption: <code>TLS</code>.</p>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save_smtp">

        <div class="form-group">
          <label><input type="checkbox" name="smtp_enabled" value="1" <?= !empty($mailCfg['smtp_enabled']) ? 'checked' : '' ?>> Enable SMTP Email Sending</label>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label for="smtp_host">SMTP Host</label>
            <input class="form-control" id="smtp_host" name="smtp_host" value="<?= e($mailCfg['smtp_host'] ?? 'smtp.gmail.com') ?>">
          </div>
          <div class="form-group">
            <label for="smtp_port">SMTP Port</label>
            <input class="form-control" id="smtp_port" name="smtp_port" type="number" value="<?= e($mailCfg['smtp_port'] ?? 587) ?>">
          </div>
          <div class="form-group">
            <label for="smtp_encryption">Encryption</label>
            <select class="form-control" id="smtp_encryption" name="smtp_encryption">
              <?php foreach (['tls' => 'TLS (Port 587)', 'ssl' => 'SSL (Port 465)', 'none' => 'None'] as $k => $lbl): ?>
                <option value="<?= $k ?>" <?= ($mailCfg['smtp_encryption'] ?? 'tls') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="smtp_username">SMTP Username (Email)</label>
            <input class="form-control" id="smtp_username" name="smtp_username" value="<?= e($mailCfg['smtp_username'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="smtp_password">SMTP Password / App Password</label>
            <input class="form-control" id="smtp_password" name="smtp_password" type="password" placeholder="<?= !empty($mailCfg['smtp_password']) ? 'Leave blank to keep saved password' : 'Enter App Password' ?>">
          </div>
          <div class="form-group">
            <label for="to_email">Recipient Email (Receives Enquiries)</label>
            <input class="form-control" id="to_email" name="to_email" type="email" value="<?= e($mailCfg['to_email'] ?? 'hayattaesthetics@gmail.com') ?>">
          </div>
          <div class="form-group">
            <label for="from_email">From Email</label>
            <input class="form-control" id="from_email" name="from_email" type="email" value="<?= e($mailCfg['from_email'] ?? 'hayattaesthetics@gmail.com') ?>">
          </div>
          <div class="form-group">
            <label for="from_name">From Name</label>
            <input class="form-control" id="from_name" name="from_name" value="<?= e($mailCfg['from_name'] ?? 'Hayatt Aesthetics Website') ?>">
          </div>
        </div>
        <button class="btn btn-primary" type="submit">Save SMTP Settings</button>
      </form>
    </div>

    <div class="card">
      <h2>Send Test Email</h2>
      <form method="POST" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:end;">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="test_smtp">
        <div class="form-group" style="margin:0;flex:1;min-width:240px;">
          <label for="test_to">Send To</label>
          <input class="form-control" id="test_to" name="test_to" type="email" value="<?= e($mailCfg['to_email'] ?? 'hayattaesthetics@gmail.com') ?>" required>
        </div>
        <button class="btn btn-secondary" type="submit">Send Test Email</button>
      </form>
    </div>

    <div class="card">
      <h2>Change Admin Password</h2>
      <p class="hint" style="margin-bottom:1rem;">Must be 10+ characters with uppercase, lowercase, number, and symbol.</p>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="change_password">
        <div class="form-grid">
          <div class="form-group">
            <label for="current_password">Current Password</label>
            <input class="form-control" id="current_password" name="current_password" type="password" required>
          </div>
          <div class="form-group">
            <label for="new_password">New Password</label>
            <input class="form-control" id="new_password" name="new_password" type="password" required>
          </div>
          <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input class="form-control" id="confirm_password" name="confirm_password" type="password" required>
          </div>
        </div>
        <button class="btn btn-primary" type="submit">Update Password</button>
      </form>
    </div>
  </main>
</div>
</body>
</html>
