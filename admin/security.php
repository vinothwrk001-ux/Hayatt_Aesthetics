<?php
require_once __DIR__ . '/lib/auth.php';
admin_require_login();

$logs = admin_load_security_logs();
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    hayatt_log_security('security_exported', 'Exported security audit log CSV.', 'info');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="hayatt-security-log.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Timestamp', 'Level', 'Event', 'Actor', 'IP', 'Detail']);
    foreach ($logs as $r) {
        fputcsv($out, [
            hayatt_csv_safe($r['timestamp'] ?? ''),
            hayatt_csv_safe($r['level'] ?? ''),
            hayatt_csv_safe($r['event'] ?? ''),
            hayatt_csv_safe($r['actor'] ?? ''),
            hayatt_csv_safe($r['ip'] ?? ''),
            hayatt_csv_safe($r['detail'] ?? ''),
        ]);
    }
    fclose($out);
    exit;
}

$flash = admin_get_flash();
$warnCount = count(array_filter($logs, fn($r) => in_array($r['level'] ?? 'info', ['warn', 'danger'], true)));
$siteRoot = admin_root();
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == '443');
$mailCfg = file_exists($siteRoot . '/config/mail.php') ? require $siteRoot . '/config/mail.php' : [];
$healthChecks = [
    ['label' => 'Custom Admin Password', 'ok' => !admin_is_default_password(), 'note' => 'Change default in SMTP & Password'],
    ['label' => 'HTTPS / SSL Active', 'ok' => $isHttps, 'note' => 'Enables HSTS & Secure cookies'],
    ['label' => 'SMTP Encrypted Mail', 'ok' => !empty($mailCfg['smtp_enabled']) && !empty($mailCfg['smtp_username']), 'note' => 'Configure TLS SMTP in Settings'],
    ['label' => 'config/.htaccess Lock', 'ok' => file_exists($siteRoot . '/config/.htaccess'), 'note' => 'Blocks direct access to secrets'],
    ['label' => 'storage/.htaccess Lock', 'ok' => file_exists($siteRoot . '/storage/.htaccess'), 'note' => 'Blocks logs & JSON data'],
    ['label' => 'assets/images/.htaccess', 'ok' => file_exists($siteRoot . '/assets/images/.htaccess'), 'note' => 'Blocks PHP scripts in uploads'],
    ['label' => 'admin/lib/.htaccess Lock', 'ok' => file_exists($siteRoot . '/admin/lib/.htaccess'), 'note' => 'Blocks direct helper access'],
    ['label' => 'api/.htaccess Lock', 'ok' => file_exists($siteRoot . '/api/.htaccess'), 'note' => 'Blocks direct smtp_mailer.php'],
    ['label' => 'Session Strict Mode', 'ok' => ini_get('session.use_strict_mode') == '1', 'note' => 'Prevents session fixation'],
    ['label' => 'Error Display Hidden', 'ok' => ini_get('display_errors') == '0' || ini_get('display_errors') === '', 'note' => 'Prevents stack trace leaks'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Security Log — Hayatt Admin</title>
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
      <a href="security.php" class="active">Security Log</a>
      <a href="settings.php">SMTP &amp; Password</a>
      <a href="../" target="_blank">View Website &nearr;</a>
      <a href="logout.php">Sign Out</a>
    </nav>
  </aside>
  <main class="main">
    <div class="page-head">
      <h1>Security Audit Log (<?= count($logs) ?>)</h1>
      <?php if ($logs): ?>
        <a class="btn btn-outline" href="security.php?export=csv">Export CSV</a>
      <?php endif; ?>
    </div>
    <?= admin_default_pw_banner() ?>
    <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

    <div class="stats">
      <div class="stat-card"><div class="label">Total Events</div><div class="val"><?= count($logs) ?></div></div>
      <div class="stat-card"><div class="label">Warnings / Blocked</div><div class="val"><?= $warnCount ?></div></div>
      <div class="stat-card">
        <div class="label">Password Status</div>
        <div class="val" style="font-size:1.15rem;margin-top:0.6rem;">
          <?php if (admin_is_default_password()): ?><span class="badge badge-new">Default (Change!)</span><?php else: ?><span class="badge badge-ok">Custom Strong</span><?php endif; ?>
        </div>
      </div>
      <div class="stat-card">
        <div class="label">Active Protections</div>
        <div class="hint" style="margin-top:0.45rem;">CSP &bull; HSTS &bull; Brute-Force Lockout &bull; Upload MIME Check &bull; CSRF &bull; Rate Limit</div>
      </div>
    </div>

    <div class="card">
      <h2>Live Security Health Checklist</h2>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:0.75rem;">
        <?php foreach ($healthChecks as $hc): ?>
          <div style="padding:0.75rem;border:1px solid var(--border);border-radius:8px;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <div>
              <div style="font-weight:700;font-size:0.86rem;color:var(--primary);"><?= e($hc['label']) ?></div>
              <div class="hint" style="margin:0;"><?= e($hc['note']) ?></div>
            </div>
            <span class="badge <?= $hc['ok'] ? 'badge-ok' : 'badge-new' ?>"><?= $hc['ok'] ? 'PASS' : 'TODO' ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card">
      <?php if (!$logs): ?>
        <p class="hint">No security events logged yet. Logins, failed attempts, blocked bots, and edits will appear here automatically.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>Timestamp</th><th>Level</th><th>Event</th><th>Actor</th><th>IP</th><th>Details</th></tr></thead>
          <tbody>
          <?php foreach (array_slice($logs, 0, 200) as $r):
            $lvl = $r['level'] ?? 'info';
            $cls = $lvl === 'danger' ? 'badge-new' : ($lvl === 'warn' ? 'badge-new' : 'badge-read');
          ?>
            <tr>
              <td style="white-space:nowrap;"><?= e(substr($r['timestamp'] ?? '', 0, 19)) ?></td>
              <td><span class="badge <?= $cls ?>"><?= e(strtoupper($lvl)) ?></span></td>
              <td><code><?= e($r['event'] ?? '') ?></code></td>
              <td><?= e($r['actor'] ?? '') ?></td>
              <td><?= e($r['ip'] ?? '') ?></td>
              <td><?= e($r['detail'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>
