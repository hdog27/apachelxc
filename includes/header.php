<?php
// ==========================================================================
// header.php - doctype, <head> (per-page meta + OG/Twitter), nav, open body
// Expects the including page to define, before requiring this file:
//   $page_title        - <title> and OG/Twitter title
//   $page_description   - meta description + OG/Twitter description
//   $page_css           - (optional) page-specific stylesheet in /css
//   $og_image           - (optional) absolute URL for social preview image
// Also expects metadata.php to have been included so $current_page is set.
// ==========================================================================

// Each page now contains a visitor-specific route. Shared caches must skip it.
header('Cache-Control: private, no-store');
if (!isset($page_title))       { $page_title = 'hmax.space | Homelab & Cyber Security Portfolio'; }
if (!isset($page_description)) { $page_description = 'Homelab builds, SIEM/Splunk projects, VLAN design, and a live web metadata security demo.'; }
if (!isset($og_image))         { $og_image = 'https://hmax.space/background.jpg'; }
if (!isset($current_page))     { $current_page = 'index'; }
if (!isset($body_class))       { $body_class = ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?></title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <meta name="theme-color" content="#0d1117">
<?php if (in_array(($body_class ?? ''), ['projects-page', 'cyberlab'], true)): ?>
  <meta name="htmx-config" content='{"includeIndicatorStyles":false,"allowEval":false,"allowScriptTags":false}'>
<?php endif; ?>

  <meta name="description" content="<?= htmlspecialchars($page_description) ?>">

  <meta property="og:type" content="website">
  <meta property="og:url" content="https://hmax.space<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
  <meta property="og:title" content="<?= htmlspecialchars($page_title) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($page_description) ?>">
  <meta property="og:image" content="<?= htmlspecialchars($og_image) ?>">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= htmlspecialchars($page_title) ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($page_description) ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($og_image) ?>">

  <link rel="canonical" href="https://hmax.space<?= htmlspecialchars(strtok($_SERVER["REQUEST_URI"], "?")) ?>">
  <link rel="stylesheet" href="/css/stars.css?v=<?= @filemtime(__DIR__ . "/../css/stars.css") ?>">
  <link rel="stylesheet" href="/css/style.css?v=<?= @filemtime(__DIR__ . '/../css/style.css') ?>">
  <link rel="stylesheet" href="/css/liquid-glass-webgl.css?v=<?= @filemtime(__DIR__ . '/../css/liquid-glass-webgl.css') ?>">
<?php if (!empty($page_css)): ?>
  <link rel="stylesheet" href="/css/<?= htmlspecialchars($page_css) ?>?v=<?= @filemtime(__DIR__ . '/../css/' . $page_css) ?>">
<?php endif; ?>
<?php if (($body_class ?? '') === 'cyberlab'): ?>
  <link rel="stylesheet" data-cyberlab-interactions-css href="/css/cyberlab-interactions.css?v=<?= @filemtime(__DIR__ . '/../css/cyberlab-interactions.css') ?>">
<?php endif; ?>
  <link rel="stylesheet" href="/css/credentials.css?v=<?= @filemtime(__DIR__ . '/../css/credentials.css') ?>">
  <link rel="stylesheet" href="/css/nav.css?v=<?= @filemtime(__DIR__ . "/../css/nav.css") ?>">
  <link rel="stylesheet" data-site-polish href="/css/site-polish.css?v=<?= filemtime(__DIR__ . '/../css/site-polish.css') ?>">
<?php if ($body_class === 'cyberlab'): ?>
  <link rel="stylesheet" data-cyberlab-layout-css href="/css/cyberlab-layout.css?v=<?= filemtime(__DIR__ . '/../css/cyberlab-layout.css') ?>">
  <link rel="stylesheet" data-cyberlab-extras href="/css/cyberlab-extras.css?v=<?= filemtime(__DIR__ . '/../css/cyberlab-extras.css') ?>">
<?php endif; ?>
  <link rel="stylesheet" href="/css/connection.css?v=<?= filemtime(__DIR__ . '/../css/connection.css') ?>">
  <script type="application/ld+json">{"@context":"https://schema.org","@type":"Person","name":"Harrison","url":"https://hmax.space","jobTitle":"Cybersecurity Student","sameAs":["https://github.com/hdog27","https://www.linkedin.com/in/harrison-smith1234/"]}</script>
  <script src="https://analytics.hmax.space/api/script.js?siteId=612688f4a136" defer></script>
</head>
<body class="<?= htmlspecialchars($body_class) ?>">
<div class="stars-layer" aria-hidden="true"><div id="stars"></div><div id="stars2"></div><div id="stars3"></div></div>
<div class="hm-bar">
  <button type="button" class="hm-burger" aria-label="Menu" aria-controls="hm-menu" aria-expanded="false"><span></span><span></span><span></span></button>
  <div class="hm-runner" aria-hidden="true"></div>
  <a class="hm-wordmark" href="/">hmax.space</a>
</div>
<div class="hm-scrim"></div>
<aside class="hm-drawer" id="hm-menu" aria-label="Menu" inert>
  <div class="hm-sneak" aria-hidden="true"></div>
  <button type="button" data-open-route aria-label="Play connection animation" aria-haspopup="dialog">
    <?php require __DIR__ . '/globe-icon.php'; ?>
  </button>
</aside>

<nav class="top-nav" aria-label="Main">
  <a class="hm-brand" href="/"><span class="hm-deskcat" aria-hidden="true"></span>hmax.space</a>
  <div class="hm-links">
    <a class="nav-btn<?= nav_active('projects', $current_page) ?>" href="/projects">Projects</a>
    <div class="hm-lab">
      <a class="nav-btn<?= in_array($current_page, ['homelab', 'network', 'shop', 'start', 'websites'], true) ? ' active' : '' ?>" href="/homelab">Homelab</a>
      <button type="button" aria-label="More homelab links" aria-expanded="false" aria-controls="hm-more"><svg viewBox="0 0 12 8" width="11" height="8" aria-hidden="true"><path d="m1 1 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>
      <div class="hm-more" id="hm-more" hidden>
        <a class="nav-btn<?= nav_active('shop', $current_page) ?>" href="/shop">Shop</a>
        <a class="nav-btn<?= nav_active('start', $current_page) ?>" href="/start">Get Started</a>
      </div>
    </div>
    <a class="nav-btn<?= nav_active('teaching', $current_page) ?>" href="/teaching">Workshops<span> &amp; Talks</span></a>
    <a class="nav-btn<?= nav_active('index', $current_page) ?>" href="/">Cyber Lab</a>
    <a class="nav-btn<?= nav_active('contact', $current_page) ?>" href="/contact">Contact</a>
    <a class="nav-btn<?= nav_active('safe', $current_page) ?>" href="/safe">Is this site safe?</a>
  </div>
  <button class="hm-watch" type="button" data-open-route aria-haspopup="dialog"><?php require __DIR__ . '/globe-icon.php'; ?>Watch the route</button>
</nav>
<?php require __DIR__ . '/route.php'; ?>
<script src="/js/route-geometry.js?v=<?= filemtime(__DIR__ . '/../js/route-geometry.js') ?>"></script>
<script src="/js/route-globe.js?v=<?= filemtime(__DIR__ . '/../js/route-globe.js') ?>"></script>
