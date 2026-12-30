<?php
/**
 * Regenerates static blog HTML pages (blogs/index.html, blogs/<slug>/index.html)
 * and sitemap.xml from storage/blogs.json so the frontend stays 100% static HTML.
 */

function hayatt_slugify(string $text): string {
    $s = strtolower(trim($text));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim($s, '-');
    return $s !== '' ? $s : 'post-' . time();
}

function hayatt_render_blog_shell(string $base, string $title, string $desc, string $body, string $urlPath = '', string $ogImgRel = '', string $extraHead = ''): string {
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $d = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
    $siteUrl = 'https://hayattaesthetics.com/';
    $canonical = $siteUrl . ltrim($urlPath, '/');
    $logo = $base . 'assets/images/2026/07/5ab118c8-e4d9-4cc3-9dbe-7aafff33ef71.jpeg';
    $ogImg = $ogImgRel !== '' ? $siteUrl . ltrim($ogImgRel, '/') : $siteUrl . 'assets/images/2026/07/5ab118c8-e4d9-4cc3-9dbe-7aafff33ef71.jpeg';
    $footerLogo = $base . 'assets/images/2026/07/5ab118c8-e4d9-4cc3-9dbe-7aafff33ef71-removebg-preview.png';
    $whitecoats = $base . 'assets/images/2026/07/Whitecoats-Logo-2.png';
    $favicon = $base . 'assets/images/2026/07/cropped-download-31.jpg';

    return <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$t}</title>
  <meta name="description" content="{$d}">
  <link rel="canonical" href="{$canonical}">
  <meta name="robots" content="index, follow">
  <meta name="theme-color" content="#0e0d0b">
  <meta property="og:title" content="{$t}">
  <meta property="og:description" content="{$d}">
  <meta property="og:type" content="article">
  <meta property="og:url" content="{$canonical}">
  <meta property="og:site_name" content="Hayatt Aesthetics">
  <meta property="og:locale" content="en_IN">
  <meta property="og:image" content="{$ogImg}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{$t}">
  <meta name="twitter:description" content="{$d}">
  <meta name="twitter:image" content="{$ogImg}">
  {$extraHead}
  <link rel="icon" href="{$favicon}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{$base}assets/css/style.css?v=20261224g">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="{$base}">
        <img src="{$logo}" alt="Hayatt Aesthetics Logo">
        <span>HAYATT AESTHETICS</span>
      </a>
      <button class="menu-toggle" type="button" aria-label="Toggle Menu" aria-expanded="false">&#9776;</button>
      <nav class="main-nav" aria-label="Main Navigation">
        <ul class="nav-list">
          <li><a href="{$base}">Home</a></li>
          <li><a href="{$base}about-us/">About Us</a></li>
          <li class="has-dropdown">
            <button type="button" class="nav-dropdown-toggle">Specialities &#9662;</button>
            <ul class="nav-dropdown">
              <li><a href="{$base}dental-services/">Dental Services</a></li>
              <li><a href="{$base}ent-services/">ENT Services</a></li>
              <li><a href="{$base}facial-plastic-services/">Facial Plastic Services</a></li>
            </ul>
          </li>
          <li><a href="{$base}doctors/">Doctors</a></li>
          <li><a href="{$base}blogs/" class="active">Blogs</a></li>
          <li><a href="{$base}gallery/">Gallery</a></li>
          <li><a href="{$base}contact-us/">Contact Us</a></li>
        </ul>
      </nav>
      <a class="btn btn-primary header-cta" href="{$base}contact-us/">Book Appointment</a>
    </div>
  </header>
  <main>
{$body}
  </main>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-brand-bar">
        <img src="{$base}assets/images/2026/07/5ab118c8-e4d9-4cc3-9dbe-7aafff33ef71.jpeg" alt="Hayatt Aesthetics">
        <span class="footer-crumb-sep">&rsaquo;</span>
        <span>Hayatt Aesthetics</span>
      </div>

      <div class="footer-dir">
        <div class="footer-col">
          <button class="footer-col-toggle" type="button" aria-expanded="false">Specialities</button>
          <ul class="footer-col-list">
            <li><a href="{$base}dental-services/">Dental Services</a></li>
            <li><a href="{$base}ent-services/">ENT Services</a></li>
            <li><a href="{$base}facial-plastic-services/">Facial Plastic Services</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <button class="footer-col-toggle" type="button" aria-expanded="false">Clinic</button>
          <ul class="footer-col-list">
            <li><a href="{$base}">Home</a></li>
            <li><a href="{$base}about-us/">About Us</a></li>
            <li><a href="{$base}doctors/">Doctors</a></li>
            <li><a href="{$base}gallery/">Gallery</a></li>
            <li><a href="{$base}blogs/">Blogs</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <button class="footer-col-toggle" type="button" aria-expanded="false">Patient Care</button>
          <ul class="footer-col-list">
            <li><a href="{$base}contact-us/">Book Appointment</a></li>
            <li><a href="{$base}contact-us/">Contact Us</a></li>
            <li><a href="https://maps.app.goo.gl/8RTT6XsnSB8kPXsJA" target="_blank" rel="noopener">Get Directions</a></li>
            <li><a href="https://wa.me/919790523939" target="_blank" rel="noopener">WhatsApp Support</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <button class="footer-col-toggle" type="button" aria-expanded="false">Contact</button>
          <ul class="footer-col-list">
            <li>No.8, Hussainiya, Maideen Palli St, Karaikal, Puducherry - 609602</li>
            <li><a href="tel:+919790523939">+91-9790523939</a></li>
            <li><a href="mailto:hayattaesthetics@gmail.com">hayattaesthetics@gmail.com</a></li>
            <li class="footer-social-row">
              <div class="topbar-social">
                <a href="https://www.facebook.com/profile.php?id=61570817075045" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg></a>
                <a href="https://www.instagram.com/hayatt_aesthetics" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/></svg></a>
                <a href="https://youtube.com/channel/UCLYQQiz63vXC9DpOsf6LJiw" target="_blank" rel="noopener" aria-label="YouTube"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg></a>
                <a href="https://share.google/aIL3m5d7Yqqjc5nzZ" target="_blank" rel="noopener" aria-label="Google"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.35 11.1h-9.17v2.73h6.51c-.33 3.81-3.5 5.44-6.5 5.44C8.36 19.27 5 16.25 5 12c0-4.1 3.2-7.27 7.2-7.27 3.09 0 4.9 1.97 4.9 1.97L19 4.72S16.56 2 12.1 2C6.42 2 2.03 6.8 2.03 12c0 5.05 4.13 10 10.22 10 5.35 0 9.25-3.67 9.25-9.09 0-1.15-.15-1.81-.15-1.81z"/></svg></a>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <div class="footer-note">
        More ways to reach us: <a href="{$base}contact-us/">Book an appointment</a> or call <a href="tel:+919790523939">+91-9790523939</a>.
      </div>
      <div class="footer-bottom">
        <span>&copy; 2026 Hayatt Aesthetics. All Rights Reserved.</span>
      </div>
    </div>
  </footer>
  <a class="whatsapp-float" href="https://wa.me/919790523939" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16.004 3C8.833 3 3 8.833 3 16.004c0 2.548.742 4.922 2.021 6.924L3 29l6.262-1.981a12.93 12.93 0 0 0 6.742 1.889C23.175 28.908 29 23.175 29 16.004S23.175 3 16.004 3zm0 23.59c-2.208 0-4.26-.649-5.984-1.765l-.429-.276-3.715 1.175 1.2-3.619-.287-.443a10.56 10.56 0 0 1-1.622-5.657c0-5.847 4.757-10.604 10.604-10.604s10.604 4.757 10.604 10.604-4.757 10.585-10.371 10.585zm5.816-7.943c-.318-.159-1.883-.929-2.175-1.035-.292-.106-.504-.159-.717.159-.212.318-.822 1.035-1.008 1.247-.186.212-.371.239-.689.08-.318-.159-1.344-.495-2.56-1.579-.946-.844-1.585-1.887-1.771-2.205-.186-.318-.02-.49.139-.649.143-.143.318-.371.477-.557.159-.186.212-.318.318-.531.106-.212.053-.398-.026-.557-.08-.159-.717-1.727-.982-2.364-.259-.622-.522-.538-.717-.548l-.61-.011c-.212 0-.557.08-.849.398s-1.114 1.089-1.114 2.656 1.14 3.081 1.3 3.293c.159.212 2.244 3.427 5.436 4.805.76.328 1.353.524 1.815.671.763.242 1.457.208 2.006.126.612-.091 1.883-.77 2.148-1.514.265-.743.265-1.38.186-1.514-.08-.133-.292-.212-.61-.371z"/></svg>
  </a>
  <script src="{$base}assets/js/main.js?v=20261224g"></script>
</body>
</html>
HTML;
}

function hayatt_rebuild_blogs(string $siteRoot, array $blogs, ?string $deleteSlug = null): void {
    usort($blogs, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));

    // Remove deleted post folder safely
    if ($deleteSlug !== null) {
        $safe = preg_replace('/[^a-z0-9\-]/', '', strtolower($deleteSlug));
        if ($safe !== '') {
            $delFile = $siteRoot . '/blogs/' . $safe . '/index.html';
            $delDir  = $siteRoot . '/blogs/' . $safe;
            if (is_file($delFile)) @unlink($delFile);
            if (is_dir($delDir)) @rmdir($delDir);
        }
    }

    $cards = '';
    foreach ($blogs as $p) {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)$p['slug']));
        if ($slug === '') continue;
        $t = htmlspecialchars((string)$p['title'], ENT_QUOTES, 'UTF-8');
        $date = htmlspecialchars((string)($p['date'] ?? date('Y-m-d')), ENT_QUOTES, 'UTF-8');
        $cat = htmlspecialchars((string)($p['category'] ?? 'Health'), ENT_QUOTES, 'UTF-8');
        $imgRel = ltrim((string)($p['image'] ?? ''), '/');
        $cardImg = $imgRel !== '' ? '../' . $imgRel : '../assets/images/2026/07/breadcrumb.jpg';
        $excerpt = htmlspecialchars(mb_substr(trim(strip_tags((string)($p['excerpt'] ?: $p['content']))), 0, 145), ENT_QUOTES, 'UTF-8');

        $cards .= <<<HTML
          <article class="card">
            <a href="./{$slug}/"><img class="card-img" src="{$cardImg}" alt="{$t}" loading="lazy"></a>
            <div class="card-body">
              <div class="card-meta">{$cat} &bull; {$date}</div>
              <h3><a href="./{$slug}/">{$t}</a></h3>
              <p>{$excerpt}</p>
              <a class="card-link" href="./{$slug}/">Read Article &rarr;</a>
            </div>
          </article>
HTML;

        $postImg = $imgRel !== '' ? '../../' . $imgRel : '';
        $coverHtml = $postImg !== '' ? "<img class=\"article-cover\" src=\"{$postImg}\" alt=\"{$t}\">" : '';
        $body = <<<HTML
    <section class="page-banner" style="background-image:url('../../assets/images/2026/07/breadcrumb.jpg')">
      <div class="container">
        <h1>{$t}</h1>
        <div class="breadcrumb"><a href="../../">Home</a> <span>&rsaquo;</span> <span>Blogs</span></div>
      </div>
    </section>
    <section class="section">
      <div class="container article-wrap">
        {$coverHtml}
        <div class="article-meta">Published: {$date} &bull; Category: {$cat}</div>
        <div class="article-content">
          {$p['content']}
        </div>
        <div style="margin-top:3rem;padding-top:1.5rem;border-top:1px solid var(--border);display:flex;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
          <a href="../" class="btn btn-outline">&larr; Back to All Blogs</a>
          <a href="../../contact-us/" class="btn btn-primary">Book Consultation</a>
        </div>
      </div>
    </section>
HTML;
        $postDir = $siteRoot . '/blogs/' . $slug;
        if (!is_dir($postDir)) mkdir($postDir, 0755, true);
        $seoTitle = $p['seo_title'] ?: ($p['title'] . ' | Hayatt Aesthetics');
        $seoDesc  = $p['seo_desc'] ?: mb_substr(strip_tags((string)$p['content']), 0, 155);
        $siteUrl  = 'https://hayattaesthetics.com/';
        $postUrl  = $siteUrl . 'blogs/' . $slug . '/';
        $logoAbs  = $siteUrl . 'assets/images/2026/07/5ab118c8-e4d9-4cc3-9dbe-7aafff33ef71.jpeg';
        $ogAbs    = $imgRel !== '' ? $siteUrl . $imgRel : $logoAbs;
        $bcJson   = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $siteUrl],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blogs', 'item' => $siteUrl . 'blogs/'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $seoTitle, 'item' => $postUrl],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $bpJson = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => (string)$p['title'],
            'description' => $seoDesc,
            'image' => $ogAbs,
            'datePublished' => (string)($p['date'] ?? date('Y-m-d')),
            'dateModified' => (string)($p['date'] ?? date('Y-m-d')),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $postUrl],
            'author' => ['@type' => 'Organization', 'name' => 'Hayatt Aesthetics'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Hayatt Aesthetics', 'logo' => ['@type' => 'ImageObject', 'url' => $logoAbs]],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $extraHead = "<script type=\"application/ld+json\">{$bcJson}</script>\n  <script type=\"application/ld+json\">{$bpJson}</script>";
        file_put_contents($postDir . '/index.html', hayatt_render_blog_shell('../../', $seoTitle, $seoDesc, $body, 'blogs/' . $slug . '/', $imgRel, $extraHead));
    }

    $listingBody = <<<HTML
    <section class="page-banner" style="background-image:url('../assets/images/2026/07/breadcrumb.jpg')">
      <div class="container">
        <h1>Blogs</h1>
        <div class="breadcrumb"><a href="../">Home</a> <span>&rsaquo;</span> <span>Blogs</span></div>
      </div>
    </section>
    <section class="section section-soft">
      <div class="container">
        <div class="section-header">
          <span class="section-subtitle">Health Insights</span>
          <h2>Latest Articles</h2>
        </div>
        <div class="grid-3">
{$cards}
        </div>
      </div>
    </section>
HTML;
    file_put_contents($siteRoot . '/blogs/index.html', hayatt_render_blog_shell('../', 'Blogs | Hayatt Aesthetics Karaikal', 'Health, dental, ENT, hair, and skin care articles from Hayatt Aesthetics, Karaikal.', $listingBody, 'blogs/'));

    // Update sitemap.xml with <lastmod>
    $baseUrl = 'https://hayattaesthetics.com/';
    $today = date('Y-m-d');
    $entries = [['u' => '', 'd' => $today, 'p' => '1.0']];
    foreach (['about-us/', 'dental-services/', 'ent-services/', 'facial-plastic-services/', 'doctors/', 'blogs/', 'gallery/', 'contact-us/'] as $pg) {
        $entries[] = ['u' => $pg, 'd' => $today, 'p' => '0.8'];
    }
    foreach ($blogs as $p) {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)$p['slug']));
        if ($slug !== '') $entries[] = ['u' => 'blogs/' . $slug . '/', 'd' => ($p['date'] ?? $today), 'p' => '0.7'];
    }
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($entries as $e) {
        $xml .= "  <url><loc>{$baseUrl}{$e['u']}</loc><lastmod>{$e['d']}</lastmod><priority>{$e['p']}</priority></url>\n";
    }
    $xml .= "</urlset>\n";
    file_put_contents($siteRoot . '/sitemap.xml', $xml);
}
