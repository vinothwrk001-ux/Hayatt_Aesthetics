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
