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

function hayatt_render_blog_shell(string $base, string $title, string $desc, string $body): string {
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $d = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
    $logo = $base . 'assets/images/2026/07/5ab118c8-e4d9-4cc3-9dbe-7aafff33ef71.jpeg';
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
  <meta property="og:title" content="{$t}">
  <meta property="og:description" content="{$d}">
  <meta property="og:type" content="article">
  <meta property="og:image" content="{$logo}">
  <link rel="icon" href="{$favicon}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{$base}assets/css/style.css">
</head>
<body>
  <div class="topbar">
    <div class="container topbar-inner">
      <div class="topbar-info">
        <a href="tel:+919790523939">&#9742; +91-9790523939</a>
        <a href="mailto:hayattaesthetics@gmail.com">&#9993; hayattaesthetics@gmail.com</a>
        <a href="https://maps.app.goo.gl/8RTT6XsnSB8kPXsJA" target="_blank" rel="noopener">&#128205; Karaikal, Puducherry - 609602</a>
      </div>
      <div class="topbar-social">
        <a href="https://www.facebook.com/profile.php?id=61570817075045" target="_blank" rel="noopener" aria-label="Facebook">f</a>
        <a href="https://www.instagram.com/hayatt_aesthetics" target="_blank" rel="noopener" aria-label="Instagram">ig</a>
        <a href="https://youtube.com/channel/UCLYQQiz63vXC9DpOsf6LJiw" target="_blank" rel="noopener" aria-label="YouTube">&#9654;</a>
        <a href="https://share.google/aIL3m5d7Yqqjc5nzZ" target="_blank" rel="noopener" aria-label="Google">G</a>
      </div>
    </div>
  </div>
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
      <div class="footer-grid">
        <div>
          <img class="footer-logo" src="{$footerLogo}" alt="Hayatt Aesthetics">
          <p>Hayatt Aesthetics is a premier destination for advanced dental, ENT, facial plastic, and aesthetic treatments, committed to helping every patient achieve optimal health, confidence, and natural beauty.</p>
        </div>
        <div>
          <h4>Quick Links</h4>
          <ul class="footer-links">
            <li><a href="{$base}">Home</a></li>
            <li><a href="{$base}about-us/">About Us</a></li>
            <li><a href="{$base}dental-services/">Dental Services</a></li>
            <li><a href="{$base}ent-services/">ENT Services</a></li>
            <li><a href="{$base}facial-plastic-services/">Facial Plastic Services</a></li>
            <li><a href="{$base}doctors/">Doctors</a></li>
            <li><a href="{$base}gallery/">Gallery</a></li>
            <li><a href="{$base}blogs/">Blogs</a></li>
            <li><a href="{$base}contact-us/">Contact Us</a></li>
          </ul>
        </div>
        <div class="footer-contact">
          <h4>Contact Us</h4>
          <p>&#128205; No.8, Hussainiya, Maideen Palli St, Karaikal, Puducherry - 609602</p>
          <p>&#9742; <a href="tel:+919790523939">+91-9790523939</a></p>
          <p>&#9993; <a href="mailto:hayattaesthetics@gmail.com">hayattaesthetics@gmail.com</a></p>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; 2026 Hayatt Aesthetics. All Rights Reserved.</span>
        <span class="powered-by">Powered By <img src="{$whitecoats}" alt="Whitecoats"></span>
      </div>
    </div>
  </footer>
  <a class="whatsapp-float" href="https://wa.me/919790523939" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16.004 3C8.833 3 3 8.833 3 16.004c0 2.548.742 4.922 2.021 6.924L3 29l6.262-1.981a12.93 12.93 0 0 0 6.742 1.889C23.175 28.908 29 23.175 29 16.004S23.175 3 16.004 3zm0 23.59c-2.208 0-4.26-.649-5.984-1.765l-.429-.276-3.715 1.175 1.2-3.619-.287-.443a10.56 10.56 0 0 1-1.622-5.657c0-5.847 4.757-10.604 10.604-10.604s10.604 4.757 10.604 10.604-4.757 10.585-10.371 10.585zm5.816-7.943c-.318-.159-1.883-.929-2.175-1.035-.292-.106-.504-.159-.717.159-.212.318-.822 1.035-1.008 1.247-.186.212-.371.239-.689.08-.318-.159-1.344-.495-2.56-1.579-.946-.844-1.585-1.887-1.771-2.205-.186-.318-.02-.49.139-.649.143-.143.318-.371.477-.557.159-.186.212-.318.318-.531.106-.212.053-.398-.026-.557-.08-.159-.717-1.727-.982-2.364-.259-.622-.522-.538-.717-.548l-.61-.011c-.212 0-.557.08-.849.398s-1.114 1.089-1.114 2.656 1.14 3.081 1.3 3.293c.159.212 2.244 3.427 5.436 4.805.76.328 1.353.524 1.815.671.763.242 1.457.208 2.006.126.612-.091 1.883-.77 2.148-1.514.265-.743.265-1.38.186-1.514-.08-.133-.292-.212-.61-.371z"/></svg>
  </a>
  <script src="{$base}assets/js/main.js"></script>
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
        file_put_contents($postDir . '/index.html', hayatt_render_blog_shell('../../', $seoTitle, $seoDesc, $body));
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
    file_put_contents($siteRoot . '/blogs/index.html', hayatt_render_blog_shell('../', 'Blogs | Hayatt Aesthetics Karaikal', 'Health, dental, ENT, hair, and skin care articles from Hayatt Aesthetics, Karaikal.', $listingBody));

    // Update sitemap.xml
    $baseUrl = 'https://hayattaesthetics.com/';
    $urls = ['', 'about-us/', 'dental-services/', 'ent-services/', 'facial-plastic-services/', 'doctors/', 'blogs/', 'gallery/', 'contact-us/'];
    foreach ($blogs as $p) {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)$p['slug']));
        if ($slug !== '') $urls[] = 'blogs/' . $slug . '/';
    }
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($urls as $u) {
        $prio = ($u === '') ? '1.0' : (strpos($u, 'blogs/') === 0 && strlen($u) > 6 ? '0.7' : '0.8');
        $xml .= "  <url><loc>{$baseUrl}{$u}</loc><priority>{$prio}</priority></url>\n";
    }
    $xml .= "</urlset>\n";
    file_put_contents($siteRoot . '/sitemap.xml', $xml);
}
