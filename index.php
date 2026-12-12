<?php
require_once __DIR__ . '/includes/metadata.php';
require_once __DIR__ . '/includes/noise.php';

$noise24h = hmax_noise_stats();

$page_title       = 'Harrison Smith | Cyber Lab · hmax.space';
$page_description = 'Explore the self-hosted security lab behind hmax.space. Follow a request to my rack, watch live traffic and see what your browser shares.';
$body_class       = 'cyberlab';
$page_css         = 'cyberlab.css';
$page_js          = ['cyberlab-interactions.js'];
$og_image         = 'https://hmax.space/images/og-rack-v1.jpg';

// Selected request metadata. This allowlist is intentionally narrow: it shows
// educational HTTP/browser context without turning the page into a raw $_SERVER dump.
$headerAllowlist = [
  'Accept-Language' => $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
  'Accept-Encoding' => $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
  'Sec-CH-UA' => $_SERVER['HTTP_SEC_CH_UA'] ?? '',
  'Sec-CH-UA-Mobile' => $_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? '',
  'Sec-Fetch-Site' => $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '',
  'Sec-Fetch-Mode' => $_SERVER['HTTP_SEC_FETCH_MODE'] ?? '',
  'Sec-Fetch-Dest' => $_SERVER['HTTP_SEC_FETCH_DEST'] ?? '',
  'User-Agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
  'CF-Connecting-IP' => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $ip,
  'CF-IPCountry' => $_SERVER['HTTP_CF_IPCOUNTRY'] ?? '',
  'CF-Ray' => $cfRay,
];
$headerAllowlist = array_filter($headerAllowlist, function ($v) { return $v !== ''; });

$cfVisitor = [];
if (!empty($_SERVER['HTTP_CF_VISITOR'])) {
  $tmp = json_decode($_SERVER['HTTP_CF_VISITOR'], true);
  if (is_array($tmp)) $cfVisitor = $tmp;
}
$isHttps = (($cfVisitor['scheme'] ?? '') === 'https') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

// These response protections are set in this repo's .htaccess. CrowdSec and
// Suricata are backend controls and are deliberately NOT marked as browser-
// verified because the public page should not expose privileged status APIs.
$securityControls = [
  ['name' => 'Cloudflare edge', 'state' => $cfRay ? 'verified' : 'unknown', 'detail' => $cfRay ? 'CF-Ray present' : 'No CF-Ray header'],
  ['name' => 'HTTPS', 'state' => $isHttps ? 'verified' : 'unknown', 'detail' => $isHttps ? 'Encrypted browser connection' : 'Could not verify at origin'],
  ['name' => 'Content Security Policy', 'state' => 'verified', 'detail' => 'default-src self + restricted frame/script policy'],
  ['name' => 'HSTS', 'state' => 'verified', 'detail' => '1 year + includeSubDomains'],
  ['name' => 'Frame protection', 'state' => 'verified', 'detail' => 'CSP frame-ancestors self'],
  ['name' => 'Permissions Policy', 'state' => 'verified', 'detail' => 'GPS/camera/mic disabled for this page'],
  ['name' => 'CrowdSec', 'state' => 'backend', 'detail' => 'Backend control — not publicly queried'],
  ['name' => 'Suricata telemetry', 'state' => 'backend', 'detail' => 'Backend control — not publicly queried'],
];

require __DIR__ . '/includes/header.php';
?>

<main class="cyber-shell">
  <section class="identity-hero page-credential-layout">
    <div class="page-credential-copy">
    <div>
      <p class="eyebrow">HARRISON SMITH · CYBERSECURITY &amp; INFRASTRUCTURE</p>
      <p class="identity-copy">I build and secure networks in my 12U homelab. You’re visiting a site running on that rack. CompTIA CySA+ and Security+ certified.</p>
    </div>
    <div class="identity-actions">
      <a href="/homelab">Explore the homelab →</a>
      <a href="/shop">Shop</a>
      <a href="/projects">Projects</a>
    </div>
      </div>
    <?php require __DIR__ . '/includes/csap-badge.php'; ?>
  </section>

  <section class="lab-grid">
    <article class="panel lab-intro-panel">
      <p class="panel-label">LIVE REQUESTS · 24H</p>
      <h1>Metadata Security Lab</h1>

      <div class="banner-row">
        <div class="banner-flank" id="flank-l"></div>
        <button type="button" class="banner-globe-slot" id="banner-globe-slot" data-open-route aria-haspopup="dialog" aria-label="Play connection animation">
          <img class="banner-photo banner-globe-fallback" src="/images/cyber-banner.gif?v=2" alt="Animated cyberspace banner" loading="lazy" width="400" height="400">
          <canvas id="metadata-cobe" class="metadata-cobe" aria-label="Animated request path globe"></canvas>
        </button>
        <div class="banner-flank" id="flank-r"></div>
      </div>

      <p class="subtext">Live traffic to my server. Select the globe to follow your request.</p>
    </article>

    <article class="panel connection-panel">
      <div class="panel-heading-row">
        <p class="panel-label">YOUR CONNECTION</p>
        <span class="live-dot">LIVE</span>
      </div>

      <p class="connection-intro"><strong>Every website you visit can see your connection’s public IP.</strong> Here’s what mine received.</p>
      <span class="ip-highlight"><?= htmlspecialchars($ip) ?></span>

      <dl class="connection-list">
        <div><dt><?= $vpnDetected ? 'Possible VPN exit' : 'Network location' ?></dt><dd><?= htmlspecialchars($displayLocation) ?></dd></div>
        <div><dt>Network</dt><dd><?= htmlspecialchars($isp) ?></dd></div>
        <div><dt>IP protocol</dt><dd><?= strpos($ip, ':') !== false ? 'IPv6' : 'IPv4' ?></dd></div>
        <?php if ($cfColo): ?><div><dt>Cloudflare edge code</dt><dd><?= htmlspecialchars($cfColo) ?></dd></div><?php endif; ?>
      </dl>

      <span class="vpn-badge <?= $vpnDetected ? 'vpn-yes' : 'vpn-no' ?>" data-vpn="<?= $vpnDetected ? 1 : 0 ?>">
        <?= htmlspecialchars($vpn) ?>
      </span>
      <?php if (!empty($vpnReason)): ?><p class="vpn-reason"><?= htmlspecialchars($vpnReason) ?></p><?php endif; ?>

      <p class="geo-note"><?= htmlspecialchars($estimate['note']) ?> IP estimates describe a network. Your GPS stays off.</p>
      <a class="data-note" href="/safe#privacy">What I log and share ↗</a>
    </article>
  </section>

  <section class="panel route-panel">
    <div class="section-copy">
      <p class="panel-label">CONNECTION PATH</p>
      <h2>How your request reached my rack</h2>
    </div>
    <div class="route-summary" aria-label="Connection path summary">
      <div class="route-node"><span class="node-dot visitor"></span><strong>YOUR NETWORK</strong><small><?= htmlspecialchars($displayLocation) ?></small></div>
      <span class="route-line"></span>
      <div class="route-node"><span class="node-dot cloud"></span><strong>CLOUDFLARE</strong><small><?= $cfColo ? 'Edge code ' . htmlspecialchars($cfColo) : 'Tunnel + edge network' ?></small></div>
      <span class="route-line"></span>
      <div class="route-node"><span class="node-dot home"></span><strong>HOMELAB</strong><small>New England · 200-mile region</small></div>
    </div>
    <?php if ($cfRay): ?><p class="ray-id">Request correlation ID: <code><?= htmlspecialchars($cfRay) ?></code></p><?php endif; ?>
  </section>

  <section class="panel fingerprint-panel">
    <p class="panel-label">BROWSER &amp; CONNECTION</p>
    <h2>What your browser shares</h2>
    <p class="signal-intro">I use JavaScript to check device details and log what your browser allows. <a href="/safe#privacy">See what’s stored</a></p>
    <div class="signal-overview">
      <?= $device ?>
      <span id="transport-summary"><?= $isHttps ? 'HTTPS' : 'Checking connection…' ?></span>
    </div>
    <details class="cyber-details">
      <summary>Browser signals <span id="exposure-meter">Checking…</span></summary>
      <div class="exposure-wrap">
        <div class="exposure-track"><i id="exposure-meter-fill"></i></div>
        <p class="privacy-note">Select a signal to learn what it reveals. This count measures availability, not uniqueness.</p>
        <div class="signal-list" id="signal-list"></div>
      </div>
      <div class="device-box" id="device-box"><span id="rtc-info">Checking browser data…</span></div>
      <dl class="capability-grid" id="capability-grid"><div><dt>Status</dt><dd>Checking browser APIs…</dd></div></dl>
    </details>
    <details class="cyber-details">
      <summary>Connection &amp; request headers</summary>
    <div class="protocol-cards">
      <div><span>HTTPS</span><strong><?= $isHttps ? 'Yes' : 'Unknown' ?></strong><small>Browser → Cloudflare</small></div>
      <div><span>HTTP transport</span><strong id="http-transport">Detecting…</strong><small>Browser navigation protocol</small></div>
      <div><span>TLS version</span><strong>Edge-terminated</strong><small>Exact version is not exposed to PHP here</small></div>
      <div><span>Cloudflare Ray</span><strong><?= $cfRay ? htmlspecialchars($cfRay) : 'Not reported' ?></strong><small>Request correlation identifier</small></div>
    </div>

      <div class="header-viewer">
        <?php foreach ($headerAllowlist as $name => $value): ?>
          <div><code><?= htmlspecialchars($name) ?></code><span><?= htmlspecialchars(mb_substr($value, 0, 240)) ?></span></div>
        <?php endforeach; ?>
      </div>
      <p class="privacy-note">Only selected request headers appear here.</p>
    </details>
  </section>

  <section class="dashboard-grid">
    <article class="panel noise-panel"
      hx-get="/partials/noise-panel"
      hx-trigger="load delay:5200ms, every 60s"
      hx-swap="innerHTML"
      hx-sync="this:replace"
      aria-live="polite">
      <div class="panel-heading-row">
        <div>
          <p class="panel-label">LIVE INTERNET NOISE</p>
          <h2>Traffic hitting hmax.space · last 24 hours.</h2>
        </div>
        <span class="live-dot">LOADING</span>
      </div>
      <p class="empty-state">Loading live Internet-noise telemetry…</p>
    </article>

    <article class="panel project-panel">
      <p class="panel-label">FEATURED BUILD</p>
      <div class="featured-build-media">
        <video autoplay muted loop playsinline preload="metadata" aria-label="AWS CloudFoxable security assessment terminal demonstration">
          <source src="/media/cloudfoxable-enumeration.mp4" type="video/mp4">
        </video>
      </div>
      <h2>AWS Cloud Security Engineering</h2>
      <p>A hands-on AWS security assessment using CloudFoxable: enumerate the environment, identify exposed services and permission paths, validate findings in the authorized lab, then document remediation and retesting.</p>
      <div class="project-links">
        <a href="https://github.com/hdog27/AWS-Cloud-Security-Engineering" target="_blank" rel="noopener">View the assessment ↗</a>
        <a href="/projects">See project details →</a>
      </div>
    </article>
  </section>

  <section class="panel controls-panel">
    <div class="section-copy compact">
      <p class="panel-label">SECURITY CONTROLS</p>
      <h2>Protections around this page.</h2>
      <p>Green means this page can verify or directly configure the control. Gray means it exists in the backend but the public site intentionally does not query a privileged status API.</p>
    </div>
    <div class="control-grid">
      <?php foreach ($securityControls as $control): ?>
      <div class="control-item control-<?= htmlspecialchars($control['state']) ?>">
        <span class="control-dot"></span>
        <strong><?= htmlspecialchars($control['name']) ?></strong>
        <small><?= htmlspecialchars($control['detail']) ?></small>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel currently-panel">
    <p class="panel-label">CURRENTLY LEARNING &amp; BUILDING</p>
    <div class="build-chips">
      <span>CISSP certification preparation</span>
      <span>RITA + Zeek integration</span>
      <span>Nessus &amp; Greenbone credentialed vulnerability scanning</span>
      <span>Qualys agent-based vulnerability scanning</span>
      <span>Computer engineering: ESP32 circuit-board video game project</span>
    </div>
  </section>

  <section class="panel education-panel">
    <p>Every site you load receives some information about your connection. This one makes that normally invisible exchange visible.</p>
    <p>Links can lie too. Does this take you to Instagram?<br><a href="https://google.com">Instagram</a><br><em>Hover before you click.</em></p>

    <div class="media-row">
      <div class="threat-map">
        <iframe src="https://cybermap.kaspersky.com/en/widget/dynamic/dark" title="Kaspersky Cyberthreat Live Map" loading="lazy"></iframe>
      </div>
      <div class="gallery-grid gallery-grid--single">
        <a href="https://www.staysafeonline.org/resources/online-safety-and-privacy" target="_blank" rel="noopener">
          <img src="/images/cyber-gallery-2.jpg" alt="Learn about cyber safety" loading="lazy" width="1089" height="1120">
        </a>
      </div>
    </div>

    <p class="visit-counter">This page has been loaded <strong><?= number_format($visit_count) ?></strong> times by <strong><?= number_format($unique_count) ?></strong> unique visitors.</p>

    <div class="social-links">
      <a href="https://github.com/hdog27" target="_blank" rel="noopener">GitHub</a>
      <a href="https://www.linkedin.com/in/harrison-smith1234/" target="_blank" rel="noopener">LinkedIn</a>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
