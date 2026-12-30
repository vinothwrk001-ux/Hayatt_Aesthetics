<?php
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/blog_builder.php';
require_once __DIR__ . '/lib/image_optimizer.php';
admin_require_login();

$blogs = admin_load_blogs();
$siteRoot = admin_root();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $origSlug = trim((string)($_POST['orig_slug'] ?? ''));
        $title    = trim((string)($_POST['title'] ?? ''));
        $slugIn   = trim((string)($_POST['slug'] ?? ''));
        $slug     = hayatt_slugify($slugIn !== '' ? $slugIn : $title);
        $date     = trim((string)($_POST['date'] ?? date('Y-m-d')));
        $cat      = trim((string)($_POST['category'] ?? 'Health'));
        $seoTitle = trim((string)($_POST['seo_title'] ?? ''));
        $seoDesc  = trim((string)($_POST['seo_desc'] ?? ''));
        $content  = hayatt_sanitize_blog_html(trim((string)($_POST['content'] ?? '')));
        $excerpt  = trim((string)($_POST['excerpt'] ?? ''));
        $imgPath  = trim((string)($_POST['existing_image'] ?? ''));

        if ($title === '' || $content === '') {
            admin_flash('error', 'Title and content are required.');
            header('Location: blogs.php?new=1');
            exit;
        }

        // Handle optional featured image upload -> auto-convert to WebP
        $imgNote = '';
        if (!empty($_FILES['image']['name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
            $blogImgDir = $siteRoot . '/assets/images/blog';
            $opt = hayatt_save_as_webp($_FILES['image']['tmp_name'], $blogImgDir, $slug . '-' . time(), 1600, 82);
            if (!$opt['ok']) {
                hayatt_log_security('upload_blocked', "Blocked invalid upload on blog save: {$opt['error']}", 'danger');
                admin_flash('error', $opt['error']);
                header('Location: blogs.php?new=1');
                exit;
            }
            $imgPath = 'assets/images/blog/' . $opt['file_name'];
            if ($opt['converted']) {
                $savedPct = $opt['orig_bytes'] > 0 ? round((1 - ($opt['new_bytes'] / $opt['orig_bytes'])) * 100) : 0;
                $imgNote = " Featured image auto-converted to WebP ({$opt['driver']}, saved {$savedPct}%).";
            } else {
                $imgNote = " Image saved ({$opt['driver']}).";
            }
        }

        $record = [
            'id'        => $slug,
            'title'     => $title,
            'slug'      => $slug,
            'date'      => $date ?: date('Y-m-d'),
            'category'  => $cat ?: 'Health',
            'image'     => $imgPath,
            'excerpt'   => $excerpt !== '' ? $excerpt : mb_substr(trim(strip_tags($content)), 0, 160),
            'seo_title' => $seoTitle !== '' ? $seoTitle : ($title . ' | Hayatt Aesthetics'),
            'seo_desc'  => $seoDesc,
            'content'   => $content,
        ];

        $replaced = false;
        $deleteOld = null;
        if ($origSlug !== '') {
            foreach ($blogs as $i => $b) {
                if (($b['slug'] ?? '') === $origSlug) {
                    $blogs[$i] = $record;
                    $replaced = true;
                    if ($origSlug !== $slug) $deleteOld = $origSlug;
                    break;
                }
            }
        }
        if (!$replaced) {
            foreach ($blogs as $i => $b) {
                if (($b['slug'] ?? '') === $slug) {
                    $blogs[$i] = $record;
                    $replaced = true;
                    break;
                }
            }
        }
        if (!$replaced) $blogs[] = $record;

        admin_save_blogs($blogs);
        hayatt_rebuild_blogs($siteRoot, $blogs, $deleteOld);
        hayatt_log_security('blog_saved', "Saved blog post '$slug'.", 'info');
        admin_flash('success', 'Blog post saved and static HTML pages + sitemap.xml updated.' . $imgNote);
        header('Location: blogs.php');
        exit;
    }

    if ($action === 'delete') {
        $delSlug = trim((string)($_POST['slug'] ?? ''));
        $blogs = array_values(array_filter($blogs, fn($b) => ($b['slug'] ?? '') !== $delSlug));
        admin_save_blogs($blogs);
        hayatt_rebuild_blogs($siteRoot, $blogs, $delSlug);
        hayatt_log_security('blog_deleted', "Deleted blog post '$delSlug'.", 'warn');
        admin_flash('success', 'Blog post deleted and listing updated.');
        header('Location: blogs.php');
        exit;
    }
}

$editing = null;
$showForm = isset($_GET['new']);
if (isset($_GET['edit'])) {
    foreach ($blogs as $b) {
        if (($b['slug'] ?? '') === $_GET['edit']) {
            $editing = $b;
            $showForm = true;
            break;
        }
    }
}
$flash = admin_get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Blog Posts — Hayatt Admin</title>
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
      <a href="blogs.php" class="active">Blog Posts (<?= count($blogs) ?>)</a>
      <a href="images.php">Media &amp; WebP</a>
      <a href="security.php">Security Log</a>
      <a href="settings.php">SMTP &amp; Password</a>
      <a href="../" target="_blank">View Website &nearr;</a>
      <a href="logout.php">Sign Out</a>
    </nav>
  </aside>
  <main class="main">
    <div class="page-head">
      <h1>Blog Posts (<?= count($blogs) ?>)</h1>
      <?php if ($showForm): ?>
        <a class="btn btn-outline" href="blogs.php">&larr; Back to List</a>
      <?php else: ?>
        <a class="btn btn-primary" href="blogs.php?new=1">+ New Blog Post</a>
      <?php endif; ?>
    </div>
    <?= admin_default_pw_banner() ?>
    <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

    <?php if ($showForm): ?>
      <div class="card">
        <h2><?= $editing ? 'Edit Blog Post' : 'Add New Blog Post' ?></h2>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="orig_slug" value="<?= e($editing['slug'] ?? '') ?>">
          <input type="hidden" name="existing_image" value="<?= e($editing['image'] ?? '') ?>">

          <div class="form-grid">
            <div class="form-group">
              <label for="title">Title *</label>
              <input class="form-control" id="title" name="title" value="<?= e($editing['title'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label for="slug">URL Slug</label>
              <input class="form-control" id="slug" name="slug" value="<?= e($editing['slug'] ?? '') ?>" placeholder="auto-generated-from-title">
            </div>
            <div class="form-group">
              <label for="date">Publish Date</label>
              <input class="form-control" id="date" name="date" type="date" value="<?= e($editing['date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
              <label for="category">Category</label>
              <input class="form-control" id="category" name="category" value="<?= e($editing['category'] ?? 'Health') ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="image">Featured Image (JPG / PNG / WebP &rarr; auto-converted to WebP, max 8 MB)</label>
            <input class="form-control" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp">
            <?php if (!empty($editing['image'])): ?>
              <div class="hint">Current: <code><?= e($editing['image']) ?></code></div>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="excerpt">Short Excerpt</label>
            <textarea class="form-control" id="excerpt" name="excerpt" rows="2"><?= e($editing['excerpt'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label for="content">Article Content (HTML supported: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;strong&gt;, etc.) *</label>
            <textarea class="form-control" id="content" name="content" rows="14" required><?= e($editing['content'] ?? '') ?></textarea>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="seo_title">SEO Title</label>
              <input class="form-control" id="seo_title" name="seo_title" value="<?= e($editing['seo_title'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="seo_desc">SEO Meta Description</label>
              <input class="form-control" id="seo_desc" name="seo_desc" value="<?= e($editing['seo_desc'] ?? '') ?>">
            </div>
          </div>

          <button class="btn btn-primary" type="submit"><?= $editing ? 'Update & Publish' : 'Publish Blog Post' ?></button>
        </form>
      </div>
    <?php else: ?>
      <div class="card">
        <table>
          <thead><tr><th>Date</th><th>Title</th><th>Slug</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($blogs as $b): ?>
            <tr>
              <td style="white-space:nowrap;"><?= e($b['date'] ?? '') ?></td>
              <td><strong><?= e($b['title'] ?? '') ?></strong></td>
              <td><code>/blogs/<?= e($b['slug'] ?? '') ?>/</code></td>
              <td>
                <div class="actions">
                  <a class="btn btn-outline btn-sm" href="../blogs/<?= e($b['slug'] ?? '') ?>/" target="_blank">View</a>
                  <a class="btn btn-outline btn-sm" href="blogs.php?edit=<?= urlencode($b['slug'] ?? '') ?>">Edit</a>
                  <form method="POST" onsubmit="return confirm('Delete this blog post?');">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="slug" value="<?= e($b['slug'] ?? '') ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
