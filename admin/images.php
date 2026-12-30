<?php
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/image_optimizer.php';
require_once __DIR__ . '/lib/blog_builder.php';
admin_require_login();

$siteRoot = admin_root();
$imgRoot  = $siteRoot . '/assets/images';
$webpCap  = hayatt_webp_supported();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf()) {
    $action = $_POST['action'] ?? '';

    // 1. Upload brand new image -> auto WebP
    if ($action === 'upload_new') {
        if (empty($_FILES['image']['name']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
            admin_flash('error', 'Please choose an image file to upload.');
        } else {
            $customName = trim((string)($_POST['name'] ?? ''));
            $baseName = $customName !== '' ? $customName : pathinfo($_FILES['image']['name'], PATHINFO_FILENAME);
            $destDir = $imgRoot . '/uploads';
            $res = hayatt_save_as_webp($_FILES['image']['tmp_name'], $destDir, $baseName . '-' . time(), 1600, 82);
            if (!$res['ok']) {
                hayatt_log_security('upload_blocked', "Media upload blocked: {$res['error']}", 'danger');
                admin_flash('error', $res['error']);
            } else {
                $rel = 'assets/images/uploads/' . $res['file_name'];
                $pct = $res['orig_bytes'] > 0 ? round((1 - ($res['new_bytes'] / $res['orig_bytes'])) * 100) : 0;
                $msg = $res['converted']
                    ? "Uploaded & converted to WebP: $rel (saved {$pct}% via {$res['driver']})."
                    : "Uploaded: $rel ({$res['driver']}).";
                hayatt_log_security('image_uploaded', $msg, 'info');
                admin_flash('success', $msg);
            }
        }
        header('Location: images.php');
        exit;
    }

    // 2. Replace existing website image -> auto WebP + auto-update HTML/blog references
    if ($action === 'replace') {
        $oldRel = ltrim(str_replace('\\', '/', trim((string)($_POST['target'] ?? ''))), '/');
        if (strpos($oldRel, 'assets/images/') !== 0 || strpos($oldRel, '..') !== false) {
            admin_flash('error', 'Invalid target image path.');
            header('Location: images.php');
            exit;
        }
        $oldFull = realpath($siteRoot . '/' . $oldRel);
        $imgReal = realpath($imgRoot);
        if (!$oldFull || !$imgReal || strpos(str_replace('\\', '/', $oldFull), str_replace('\\', '/', $imgReal) . '/') !== 0) {
            admin_flash('error', 'Target image was not found.');
            header('Location: images.php');
            exit;
        }
        if (empty($_FILES['image']['name']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
            admin_flash('error', 'Please choose a replacement image.');
            header('Location: images.php');
            exit;
        }

        $destDir = dirname($oldFull);
        $baseName = pathinfo($oldFull, PATHINFO_FILENAME);
        $res = hayatt_save_as_webp($_FILES['image']['tmp_name'], $destDir, $baseName, 1600, 82);
        if (!$res['ok']) {
            hayatt_log_security('upload_blocked', "Image replace blocked for $oldRel: {$res['error']}", 'danger');
            admin_flash('error', $res['error']);
            header('Location: images.php');
            exit;
        }

        $newRel = ltrim(str_replace('\\', '/', dirname($oldRel) . '/' . $res['file_name']), '/');
        $refsUpdated = 0;
        if ($newRel !== $oldRel) {
            $refsUpdated = hayatt_update_image_references($siteRoot, $oldRel, $newRel);
            @unlink($oldFull);
            $blogs = admin_load_blogs();
            hayatt_rebuild_blogs($siteRoot, $blogs);
        }
        $pct = $res['orig_bytes'] > 0 ? round((1 - ($res['new_bytes'] / $res['orig_bytes'])) * 100) : 0;
        $msg = $res['converted']
            ? "Replaced & converted to WebP: $newRel (saved {$pct}%, updated {$refsUpdated} page(s))."
            : "Replaced: $newRel ({$res['driver']}).";
        hayatt_log_security('image_replaced', $msg, 'info');
        admin_flash('success', $msg);
        header('Location: images.php');
        exit;
    }
}

// Scan all images inside assets/images/
$items = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($imgRoot, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if (!$f->isFile()) continue;
    $ext = strtolower($f->getExtension());
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
    $full = str_replace('\\', '/', $f->getPathname());
    $rel = ltrim(str_replace(str_replace('\\', '/', $siteRoot), '', $full), '/');
    $items[] = [
        'rel'  => $rel,
        'name' => $f->getFilename(),
        'ext'  => strtoupper($ext),
        'kb'   => round($f->getSize() / 1024, 1),
        'mt'   => $f->getMTime(),
    ];
}
usort($items, fn($a, $b) => $b['mt'] <=> $a['mt']);
$webpCount = count(array_filter($items, fn($i) => $i['ext'] === 'WEBP'));
$flash = admin_get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Media &amp; WebP — Hayatt Admin</title>
  <link rel="stylesheet" href="admin.css">
  <style>
    .media-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 1rem; }
    .media-card { border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: #fff; display: flex; flex-direction: column; }
    .media-card img { width: 100%; height: 150px; object-fit: cover; background: var(--bg); }
    .media-meta { padding: 0.75rem; font-size: 0.8rem; display: flex; flex-direction: column; gap: 0.45rem; flex: 1; }
    .media-name { font-weight: 700; word-break: break-all; color: var(--primary); }
    .media-row { display: flex; justify-content: space-between; align-items: center; color: var(--muted); }
    .media-replace { display: flex; flex-direction: column; gap: 0.4rem; margin-top: auto; padding-top: 0.4rem; border-top: 1px solid var(--border); }
    .media-replace input[type="file"] { font-size: 0.74rem; max-width: 100%; }
  </style>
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
      <a href="images.php" class="active">Media &amp; WebP</a>
      <a href="security.php">Security Log</a>
      <a href="settings.php">SMTP &amp; Password</a>
      <a href="../" target="_blank">View Website &nearr;</a>
      <a href="logout.php">Sign Out</a>
    </nav>
  </aside>
  <main class="main">
    <div class="page-head">
      <h1>Media &amp; Auto-WebP Manager</h1>
      <span class="badge <?= $webpCap['supported'] ? 'badge-ok' : 'badge-new' ?>">
        <?= $webpCap['supported'] ? 'Auto-WebP Active (' . e($webpCap['driver']) . ')' : 'WebP Driver Missing (Enable GD in PHP)' ?>
      </span>
    </div>
    <?= admin_default_pw_banner() ?>
    <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

    <div class="stats">
      <div class="stat-card"><div class="label">Total Images</div><div class="val"><?= count($items) ?></div></div>
      <div class="stat-card"><div class="label">WebP Images</div><div class="val"><?= $webpCount ?></div></div>
      <div class="stat-card"><div class="label">Auto-Resize Max</div><div class="val">1600px</div></div>
      <div class="stat-card"><div class="label">WebP Quality</div><div class="val">82%</div></div>
    </div>

    <div class="card">
      <h2>Upload New Image (Auto-Converts to WebP)</h2>
      <p class="hint" style="margin-bottom:1rem;">Any JPG, PNG, or WebP you upload here (or inside Blog Posts) is automatically resized to max 1600px and converted to <strong>.webp</strong>.</p>
      <form method="POST" enctype="multipart/form-data" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:end;">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="upload_new">
        <div class="form-group" style="margin:0;flex:1;min-width:220px;">
          <label for="img_file">Choose Image (JPG / PNG / WebP, max 8 MB)</label>
          <input class="form-control" id="img_file" name="image" type="file" accept=".jpg,.jpeg,.png,.webp" required>
        </div>
        <div class="form-group" style="margin:0;flex:1;min-width:200px;">
          <label for="img_name">Custom Name (optional)</label>
          <input class="form-control" id="img_name" name="name" placeholder="e.g. clinic-banner">
        </div>
        <button class="btn btn-primary" type="submit">Upload &amp; Convert to WebP</button>
      </form>
    </div>

    <div class="card">
      <h2>Replace Any Website Image (Auto-Converts to WebP &amp; Updates Pages)</h2>
      <div class="media-grid">
        <?php foreach ($items as $it): ?>
          <div class="media-card">
            <img src="../<?= e($it['rel']) ?>" alt="<?= e($it['name']) ?>" loading="lazy">
            <div class="media-meta">
              <div class="media-name"><?= e($it['name']) ?></div>
              <div class="media-row">
                <span class="badge <?= $it['ext'] === 'WEBP' ? 'badge-ok' : 'badge-off' ?>"><?= e($it['ext']) ?></span>
                <span><?= e($it['kb']) ?> KB</span>
              </div>
              <code style="font-size:0.7rem;color:var(--muted);word-break:break-all;"><?= e($it['rel']) ?></code>
              <form class="media-replace" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="replace">
                <input type="hidden" name="target" value="<?= e($it['rel']) ?>">
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required>
                <button class="btn btn-outline btn-sm" type="submit">Replace &rarr; WebP</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>
</body>
</html>
