<?php
require_once __DIR__ . '/lib/auth.php';
admin_require_login();

$enquiries = admin_load_enquiries();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    hayatt_log_security('enquiries_exported', 'Exported enquiries CSV.', 'info');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="hayatt-enquiries.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Name', 'Email', 'Phone', 'Message', 'Status', 'Email Sent']);
    foreach ($enquiries as $r) {
        fputcsv($out, [
            hayatt_csv_safe($r['timestamp'] ?? ''),
            hayatt_csv_safe($r['name'] ?? ''),
            hayatt_csv_safe($r['email'] ?? ''),
            hayatt_csv_safe($r['phone'] ?? ''),
            hayatt_csv_safe($r['message'] ?? ''),
            hayatt_csv_safe($r['status'] ?? 'new'),
            !empty($r['mail_sent']) ? 'Yes' : 'No',
        ]);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf()) {
    $action = $_POST['action'] ?? '';
    $id = $_POST['id'] ?? '';
    if ($action === 'toggle_read') {
        foreach ($enquiries as &$r) {
            if (($r['id'] ?? '') === $id) {
                $r['status'] = (($r['status'] ?? 'new') === 'new') ? 'read' : 'new';
                break;
            }
        }
        unset($r);
        admin_save_enquiries($enquiries);
        admin_flash('success', 'Enquiry status updated.');
    } elseif ($action === 'delete') {
        $enquiries = array_values(array_filter($enquiries, fn($r) => ($r['id'] ?? '') !== $id));
        admin_save_enquiries($enquiries);
        hayatt_log_security('enquiry_deleted', "Deleted enquiry ID $id.", 'warn');
        admin_flash('success', 'Enquiry deleted.');
    }
    header('Location: enquiries.php');
    exit;
}

$flash = admin_get_flash();
$newCount = count(array_filter($enquiries, fn($r) => ($r['status'] ?? 'new') === 'new'));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Enquiries — Hayatt Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-brand">HAYATT AESTHETICS</div>
    <div class="sidebar-sub">Admin Panel</div>
    <nav>
      <a href="index.php">Dashboard</a>
      <a href="enquiries.php" class="active">Enquiries<?= $newCount ? " ($newCount)" : '' ?></a>
      <a href="blogs.php">Blog Posts</a>
      <a href="images.php">Media &amp; WebP</a>
      <a href="security.php">Security Log</a>
      <a href="settings.php">SMTP &amp; Password</a>
      <a href="../" target="_blank">View Website &nearr;</a>
      <a href="logout.php">Sign Out</a>
    </nav>
  </aside>
  <main class="main">
    <div class="page-head">
      <h1>Enquiries (<?= count($enquiries) ?>)</h1>
      <?php if ($enquiries): ?>
        <a class="btn btn-outline" href="enquiries.php?export=csv">Export CSV</a>
      <?php endif; ?>
    </div>
    <?= admin_default_pw_banner() ?>
    <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
    <div class="card">
      <?php if (!$enquiries): ?>
        <p class="hint">No enquiries received yet. Enquiries from <code>/contact-us/</code> will appear here automatically.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>Date</th><th>Contact</th><th>Message</th><th>Status</th><th>Email</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($enquiries as $r): ?>
            <tr>
              <td style="white-space:nowrap;"><?= e(substr($r['timestamp'] ?? '', 0, 16)) ?></td>
              <td>
                <strong><?= e($r['name'] ?? '') ?></strong><br>
                <a href="tel:<?= e($r['phone'] ?? '') ?>"><?= e($r['phone'] ?? '') ?></a><br>
                <a href="mailto:<?= e($r['email'] ?? '') ?>"><?= e($r['email'] ?? '') ?></a>
              </td>
              <td style="max-width:340px;white-space:pre-wrap;"><?= e($r['message'] ?? '') ?></td>
              <td><span class="badge badge-<?= ($r['status'] ?? 'new') === 'new' ? 'new' : 'read' ?>"><?= e(ucfirst($r['status'] ?? 'new')) ?></span></td>
              <td><span class="badge badge-<?= !empty($r['mail_sent']) ? 'ok' : 'off' ?>"><?= !empty($r['mail_sent']) ? 'Sent' : 'Logged' ?></span></td>
              <td>
                <div class="actions">
                  <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle_read">
                    <input type="hidden" name="id" value="<?= e($r['id'] ?? '') ?>">
                    <button class="btn btn-outline btn-sm" type="submit"><?= ($r['status'] ?? 'new') === 'new' ? 'Mark Read' : 'Mark New' ?></button>
                  </form>
                  <form method="POST" onsubmit="return confirm('Delete this enquiry?');">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= e($r['id'] ?? '') ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                  </form>
                </div>
              </td>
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
