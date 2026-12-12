<?php
// ==========================================================================
// footer.php - closing scripts + tags for every page.
// main.js (shared nav behaviour) loads everywhere. Pages may request extra
// scripts by defining $page_js (array of filenames in /js) before including.
// Social links live inside each page's card (see the Cyber Lab / Contact
// cards) so they are not duplicated here.
// ==========================================================================
?>
<p class="site-disclaimer">This lab processes connection data and logs browser signals. <a href="/safe#privacy">What is collected and shared</a>.</p>
<p class="site-credit">Built by <strong>Harrison</strong>, <a href="https://github.com/1Fragz1" target="_blank" rel="noopener">Zachary Lavornia</a> and <a href="https://www.linkedin.com/in/morgan-stone-90b514419/" target="_blank" rel="noopener">Morgan Stone</a></p>
<?php
require __DIR__ . '/route.php';
$labPage = $body_class === 'cyberlab';
$scripts = ['kitty.js', 'main.js'];
if ($labPage || $body_class === 'projects-page') $scripts[] = 'vendor/htmx.min.js';
$scripts = array_merge($scripts, $page_js ?? [], ['site-polish.js']);
if ($labPage) $scripts[] = 'cyberlab-layout.js';
$scripts[] = 'liquid-glass-webgl.js';
$scripts[] = 'liquid-glass-debug.js';
if ($labPage) {
    $scripts = array_merge($scripts, ['rtc.js', 'flank.js', 'confetti.js', 'rain.js', 'ghosts.js', 'vpn-kitty.js']);
}
$scripts[] = 'route-geometry.js';
$scripts[] = 'route-globe.js';
foreach ($scripts as $js): ?>
<script src="/js/<?= htmlspecialchars($js) ?>?v=<?= filemtime(__DIR__ . "/../js/" . $js) ?>"></script>
<?php endforeach; ?>
<?php if ($labPage): ?>
<script type="module" src="/js/cobe-metadata-globe-v2.js?v=<?= filemtime(__DIR__ . "/../js/cobe-metadata-globe-v2.js") ?>"></script>
<?php endif; ?>
</body>
</html>
