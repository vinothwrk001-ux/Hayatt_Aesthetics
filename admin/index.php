<?php
require_once __DIR__ . '/lib/auth.php';
admin_require_login();

$enquiries = admin_load_enquiries();
$newCount = count(array_filter($enquiries, fn($r) => ($r['status'] ?? 'new') === 'new'));
$blogs = admin_load_blogs();
$mailCfg = file_exists(admin_root() . '/config/mail.php') ? require admin_root() . '/config/mail.php' : [];
$smtpOn = !empty($mailCfg['smtp_enabled']) && !empty($mailCfg['smtp_username']);
$flash = admin_get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard — Hayatt Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-brand">HAYATT AESTHETICS</div>
    <div class="sidebar-sub">Admin Panel</div>
    <nav>
      <a href="index.php" class="active">Dashboard</a>
      <a href="enquiries.php">Enquiries<?= $newCount ? " ($newCount)" : '' ?></a>
      <a href="blogs.php">Blog Posts (<?= count($blogs) ?>)</a>
      <a href="images.php">Media &amp; WebP</a>
      <a href="security.php">Security Log</a>
      <a href="settings.php">SMTP &amp; Password</a>
      <a href="../" target="_blank">View Website &nearr;</a>
      <a href="logout.php">Sign Out</a>
    </nav>
  </aside>
  <main class="main">
    <div class="page-head">
      <h1>Dashboard</h1>
      <div class="actions">
        <a class="btn btn-primary" href="blogs.php?new=1">+ New Blog Post</a>
        <a class="btn btn-outline" href="enquiries.php">View Enquiries</a>
      </div>
    </div>
    <?= admin_default_pw_banner() ?>
    <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
    <div class="stats">
      <div class="stat-card"><div class="label">Total Enquiries</div><div class="val"><?= count($enquiries) ?></div></div>
      <div class="stat-card"><div class="label">New / Unread</div><div class="val"><?= $newCount ?></div></div>
      <div class="stat-card"><div class="label">Published Blogs</div><div class="val"><?= count($blogs) ?></div></div>
      <div class="stat-card">
        <div class="label">SMTP Email</div>
        <div class="val" style="font-size:1.25rem;margin-top:0.6rem;">
          <?php if ($smtpOn): ?><span class="badge badge-ok">Configured</span><?php else: ?><span class="badge badge-off">Not Set Up</span><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="card">
      <h2>Recent Enquiries</h2>
      <?php if (!$enquiries): ?>
        <p class="hint">No enquiries yet. Submit the Contact Us form on your website to see leads appear here.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>Date</th><th>Name</th><th>Phone</th><th>Email</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach (array_slice($enquiries, 0, 6) as $row): ?>
            <tr>
              <td><?= e(substr($row['timestamp'] ?? '', 0, 10)) ?></td>
              <td><strong><?= e($row['name'] ?? '') ?></strong></td>
              <td><?= e($row['phone'] ?? '') ?></td>
              <td><?= e($row['email'] ?? '') ?></td>
              <td><span class="badge badge-<?= ($row['status'] ?? 'new') === 'new' ? 'new' : 'read' ?>"><?= e(ucfirst($row['status'] ?? 'new')) ?></span></td>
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
