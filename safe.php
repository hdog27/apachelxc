<?php
require_once __DIR__ . '/includes/metadata.php';
$current_page     = 'safe';
$page_title       = 'Is this site safe? | hmax.space';
$page_description = 'A plain-English explanation of the security protections on this website, and how you can check them yourself.';
$page_css         = 'content-wide.css';
$body_class       = 'wide-content-page';
$scan_url         = 'https://securityheaders.com/?q=hmax.space&followRedirects=on';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <header class="page-credential-layout safe-heading">
    <div class="page-credential-copy">
  <h1>Is this site safe?</h1>
  <p class="subtext">Check the protections your browser receives and see which data I log.</p>
    </div>
    <?php require __DIR__ . '/includes/csap-badge.php'; ?>
  </header>

  <section class="header-grade" aria-label="Security Headers result">
    <strong>A+</strong>
    <div><h2>Security Headers</h2>
      <p>Verified Dec 12, 2026</p>
      <a href="<?= htmlspecialchars($scan_url) ?>" target="_blank" rel="noopener noreferrer">Check the rating yourself ↗</a>
    </div>
  </section>
  <p class="subtext">This independent grade covers the homepage’s HTTP response headers. It’s only one part of site security.</p>

  <hr class="divider">
  <h2>How did you get my IP?</h2>
  <p><strong>Every website you visit can see a public IP address and request headers.</strong> A VPN can make that address the VPN’s exit point. I show you what reached my server.</p>
  <p>Any website can use JavaScript to ask your browser for device details. Your browser decides what to share. The Cyber Lab displays and logs the results.</p>

  <h2 id="privacy">What is collected and shared</h2>
  <ul class="safe-list">
    <li><strong>Connection logs</strong> | the application writes your IP address, approximate location, network provider, VPN/proxy lookup label and browser description to a server-side visit log.</li>
    <li><strong>Browser signals</strong> | the Cyber Lab sends WebRTC candidates, reported CPU thread count, approximate RAM, GPU description, screen details, timezone and languages to this site's logging endpoint. These are logged with your IP; they do not stay only in your browser.</li>
    <li><strong>Location and proxy lookup</strong> | Local MaxMind databases supply IP-based location and network information. I compare these with Cloudflare location estimates when available. When the provider-name heuristic does not match, the server may send your IP to IP2Location over HTTPS for a proxy lookup. Successful results are reused for up to 24 hours.</li>
    <li><strong>WebRTC</strong> | the browser contacts Google's STUN service to gather connection candidates. That service receives the network address used to contact it. A candidate can be an address or a privacy-preserving local hostname; its presence alone does not prove a VPN leak.</li>
    <li><strong>Other services</strong> | Cloudflare handles web requests. The site also loads analytics from analytics.hmax.space. The first page of a visit shows a connection animation. My server fetches a world map from Wikimedia and regional imagery from NASA GIBS using a map grid. It does not forward your IP to these map services. Project embeds fetch READMEs from GitHub and images from their source hosts. The Cyber Lab includes a Kaspersky map. These services receive connection information when your browser contacts them.</li>
    <li><strong>Counting and retention</strong> | visitor counting stores IP-derived hashes on disk and uses a 30-day repeat-counting window. Hashing is not the same as anonymizing an IP. The application does not set an automatic deletion period for visit logs or cache files; server-side retention settings are not published here.</li>
    <li><strong>Purchases</strong> | Purchases are handled by Stripe, and this site does not store payment details.</li>
  </ul>
  <p>RAM is a browser-provided estimate and CPU count means reported logical processors, not necessarily physical cores. Web storage quota estimates how much storage the browser allows this origin to use; it is not your drive size or free disk space. Values can be limited or unavailable for privacy reasons.</p>
  <p>VPN/proxy labels are fallible hints from a provider-name match or database. A positive result is not proof of VPN use, and a negative result does not rule it out.</p>

  <hr class="divider">

  <h2>What that actually means</h2>
  <p>Response headers tell compatible browsers which content to allow and how to handle connections.</p>

  <h3>The protections on this site</h3>
  <ul class="safe-list">
    <li><strong>Forced encryption</strong> | hmax.space redirects HTTP to HTTPS. After a secure visit, HSTS tells supporting browsers to use HTTPS directly.</li>
    <li><strong>Content Security Policy</strong> | restricts script and resource sources, reducing some injection risks. It does not replace validation, output escaping or safe handling of imported content.</li>
    <li><strong>Inline script restrictions</strong> | the configured script policy permits same-origin script files and does not allow arbitrary inline scripts. This is one layer of protection, not a guarantee against injected code.</li>
    <li><strong>Clickjacking protection</strong> | other sites can't invisibly embed this one to trick you into clicking something.</li>
    <li><strong>No MIME sniffing</strong> | your browser won't guess a file's type and accidentally run something as code.</li>
    <li><strong>Referrer limiting</strong> | sites you click through to don't get told exactly which page you came from.</li>
    <li><strong>Hardware blocked</strong> | camera, microphone and GPS are denied at the page level. This site cannot request them.</li>
  </ul>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
