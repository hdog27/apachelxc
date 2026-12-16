<?php
require_once __DIR__ . '/includes/metadata.php';

$page_title       = 'Projects | hmax.space';
$page_description = 'Hands-on security, networking and infrastructure projects from my homelab.';
$page_css         = 'projects.css';
$body_class       = 'projects-page';
$page_js = ['cloudx-project.js'];

$featured_video_name = 'samba-root.mp4';
$featured_video_path = __DIR__ . '/media/' . $featured_video_name;
$featured_video_version = @filemtime($featured_video_path) ?: 1;
$featured_video = '/media/' . rawurlencode($featured_video_name) . '?v=' . $featured_video_version;

$rackthing_video_name = 'rackthing-demo.mp4';
$rackthing_video_path = __DIR__ . '/media/' . $rackthing_video_name;
$rackthing_video_version = @filemtime($rackthing_video_path) ?: 1;
$rackthing_video = '/media/' . rawurlencode($rackthing_video_name) . '?v=' . $rackthing_video_version;

$cloudfox_video_name = 'cloudfoxable-enumeration.mp4';
$cloudfox_video_path = __DIR__ . '/media/' . $cloudfox_video_name;
$cloudfox_video_version = @filemtime($cloudfox_video_path) ?: 1;
$cloudfox_video = '/media/' . rawurlencode($cloudfox_video_name) . '?v=' . $cloudfox_video_version;

$php_video_name = 'php-remediation-terminal.mp4';
$php_video_path = __DIR__ . '/media/' . $php_video_name;
$php_video_version = @filemtime($php_video_path) ?: 1;
$php_video = '/media/' . rawurlencode($php_video_name) . '?v=' . $php_video_version;

require __DIR__ . '/includes/header.php';
?>

<main class="projects-shell">
  <header class="projects-hero card page-credential-layout">
    <div class="page-credential-copy">
    <p class="projects-eyebrow">BUILD LOG</p>
    <h1>Projects</h1>
    <p>Hands-on security, networking and infrastructure projects from the lab.</p>
      </div>
    <?php require __DIR__ . '/includes/csap-badge.php'; ?>
    <div class="project-actions project-shortcuts" role="group" aria-label="Open the labs">
      <a class="project-btn" href="https://lab.hmax.space/">Student SOC Training Lab →</a>
      <a class="project-btn" href="https://ctf.hmax.space/">CloudX CTF →</a>
    </div>
  </header>

  <article id="cloudx" class="project-card project-featured card">
    <div class="project-copy">
      <p class="project-kicker">CLOUD ARCHITECTURE / SECURITY AUTOMATION</p>
      <h2>Cloudx-CTF | Automated AWS Cybersecurity Training Platform</h2>
      <p>I designed and developed a cybersecurity training platform that provisions temporary AWS environments through CloudFormation. Students practice Linux administration, cloud security and incident response through 25 challenges across four learning paths. Cloudx Coach provides contextual terminal guidance while an independent assessment engine verifies student work and awards completion flags. Automated EC2 termination helps control operating costs.</p>
      <p class="cloudx-credit">Developed as a Rhode Island College Cloud Architecture capstone with mentorship from Wayne Schmidt.</p>
      <ul class="cloudx-stack" aria-label="Technologies">
        <?php foreach (['AWS', 'CloudFormation', 'EC2', 'VPC', 'Python', 'Bash', 'Linux', 'CTFd', 'Proxmox'] as $tech): ?>
          <li><?= htmlspecialchars($tech) ?></li>
        <?php endforeach; ?>
      </ul>
      <div class="project-actions">
        <a class="project-btn primary" href="https://ctf.hmax.space/">Explore Cloudx-CTF →</a>
        <a class="project-btn" href="https://github.com/hdog27/Cloudx-CTF" target="_blank" rel="noopener">View on GitHub →</a>
        <a class="project-btn" href="https://ctf.hmax.space/getting-started">Deployment Guide →</a>
      </div>
    </div>
    <div class="cloudx-showcase">
      <div class="cloudx-switch" role="group" aria-label="Cloudx-CTF media">
        <button type="button" aria-pressed="true" aria-controls="cloudx-map">Architecture</button>
        <button type="button" aria-pressed="false" aria-controls="cloudx-demo">Student Demo · 2:28</button>
      </div>
      <div class="project-media">
        <a id="cloudx-map" href="/images/cloudx-architecture.svg" aria-label="Enlarge AWS architecture diagram" aria-haspopup="dialog">
          <img src="/images/cloudx-architecture.svg" width="1280" height="720" alt="CTFd on Proxmox with 25 challenges and a temporary EC2 lab in an AWS VPC">
          <span aria-hidden="true">⤢</span>
        </a>
        <video id="cloudx-demo" hidden controls playsinline webkit-playsinline preload="none" src="/media/cloudx-student-demo.mp4" aria-label="Narrated Cloudx-CTF student demonstration"></video>
      </div>
      <dl class="cloudx-stats">
        <div><dt>Challenges</dt><dd>25</dd></div>
        <div><dt>Learning paths</dt><dd>4</dd></div>
        <div><dt>Stack creation</dt><dd>49s</dd></div>
        <div><dt>Automatic EC2 termination</dt><dd>90 min</dd></div>
      </dl>
    </div>
  </article>

  <dialog id="cloudx-focus" aria-label="Cloudx-CTF AWS architecture">
    <form method="dialog">
      <button type="button" aria-pressed="false">Zoom in</button>
      <button>Close ×</button>
    </form>
    <div tabindex="0"><img src="/images/cloudx-architecture.svg" alt="Cloudx-CTF AWS architecture diagram"></div>
  </dialog>

  <article class="project-card project-featured card">
    <div class="project-copy">
      <p class="project-kicker">CLOUD SECURITY / AWS</p>
      <h2>AWS Cloud Security Engineering | CloudFoxable</h2>
      <p>A hands-on AWS security assessment built around CloudFoxable. Starting from a constrained IAM identity, I enumerate the cloud environment with CloudFox, identify exposed services and permission paths, validate findings in the authorized lab, and document remediation and retesting.</p>
      <div class="project-actions">
        <a class="project-btn primary" href="https://github.com/hdog27/AWS-Cloud-Security-Engineering" target="_blank" rel="noopener">View assessment on GitHub →</a>
        <a class="project-btn" href="https://github.com/hdog27/AWS-Cloud-Security-Engineering/blob/main/docs/enumeration.md" target="_blank" rel="noopener">Enumeration notes →</a>
      </div>
    </div>
    <div class="project-media">
      <video data-autoplay-video src="<?= htmlspecialchars($cloudfox_video) ?>" autoplay muted loop playsinline webkit-playsinline controls preload="metadata" aria-label="AWS CloudFoxable environment enumeration demonstration"></video>
    </div>
  </article>

  <article id="zeek-dns" class="project-card project-featured card">
    <div class="project-copy">
      <p class="project-kicker">PYTHON / NETWORK SECURITY</p>
      <h2>Script Detecting DNS Tunneling With Zeek</h2>
      <p>I generated DNS queries from my Windows PC to test a Python rule on my Linux sensor. The rule flagged all three test domains. For each one, Zeek recorded 60 distinct subdomains with long labels in a 15 minute window.</p>
      <div class="project-actions">
        <a class="project-btn primary" href="https://github.com/hdog27/Script-Detecting-DNS-Tunneling-With-Zeek" target="_blank" rel="noopener">View the Python rule on GitHub →</a>
      </div>
    </div>
    <div class="project-media terminal-media">
      <video data-autoplay-video src="/media/zeek-dns-demo.mp4" autoplay muted loop playsinline webkit-playsinline controls preload="metadata" aria-label="Python DNS rule and three test findings on a Zeek sensor"></video>
    </div>
  </article>

  <article id="php-remediation" class="project-card project-featured card">
    <div class="project-copy">
      <p class="project-kicker">LINUX / VULNERABILITY MANAGEMENT</p>
      <h2>PHP2Shell | PHP Vulnerability Remediation</h2>
      <p class="project-cves"><strong><u>CVE-2026-109618</u> &amp; <u>CVE-2026-109619</u></strong></p>
      <p>Responding to the AI-discovered PHP2Shell vulnerabilities on my Ubuntu Apache server: pause the Cloudflare tunnel, investigate PHP packages, restore update access through the segmented DMZ, apply updates, and verify services before bringing the website back online.</p>
      <div class="project-actions">
        <a class="project-btn primary" href="https://github.com/hdog27/Linux-Administration-php-Vulnerability" target="_blank" rel="noopener">View the remediation walkthrough →</a>
        <a class="project-btn" href="https://ubuntu.com/security/notices/USN-8948-1" target="_blank" rel="noopener">Ubuntu security advisory →</a>
      </div>
    </div>
    <div class="project-media terminal-media">
      <video data-autoplay-video src="<?= htmlspecialchars($php_video) ?>" poster="/media/php-remediation-terminal.jpg?v=<?= $php_video_version ?>" autoplay muted loop playsinline webkit-playsinline controls preload="metadata" aria-label="PHP2Shell vulnerability remediation terminal walkthrough"></video>
    </div>
  </article>

<?php if ($featured_video): ?>
  <article class="project-card project-featured card">
    <div class="project-copy">
      <p class="project-kicker">FEATURED BUILD</p>
      <h2>Metasploitable + Suricata + Pushover Alerts</h2>
      <p>An isolated attack-and-detection demo: generate traffic against Metasploitable, let Suricata detect it, then push the alert to my phone through Pushover. It shows the whole path from attack traffic to a defender-visible notification.</p>
      <div class="project-actions">
        <a class="project-btn primary" href="/homelab">See the lab setup →</a>
        <a class="project-btn" href="https://github.com/hdog27/homelab-IDS-alerts" target="_blank" rel="noopener">GitHub →</a>
      </div>
    </div>
    <div class="project-media">
      <video id="featured-build-video" data-autoplay-video src="<?= htmlspecialchars($featured_video) ?>" autoplay muted loop playsinline webkit-playsinline controls preload="auto" aria-label="Metasploitable and Suricata project demonstration"></video>
    </div>
  </article>
<?php endif; ?>

  <section class="project-grid" aria-label="Project list">
    <article class="project-card card">
      <div class="project-copy">
        <p class="project-kicker">CLOUD SECURITY</p>
        <h2>Cloud Firewall Guard | AWS</h2>
        <p>A GitHub Actions pipeline that rejects unsafe SSH rules before deployment, uses temporary AWS credentials through OIDC, and verifies the approved firewall rule in AWS.</p>
        <div class="project-actions">
          <a class="project-btn primary" href="https://github.com/hdog27/cloud-firewall-guard-showcase" target="_blank" rel="noopener">Build walkthrough →</a>
          <a class="project-btn" href="https://github.com/hdog27/cloud-firewall-guard" target="_blank" rel="noopener">View the code →</a>
        </div>
      </div>
      <div class="repo-embed" data-user="hdog27" data-repo="cloud-firewall-guard-showcase">
        <div class="repo-embed-header"><span class="repo-embed-name">hdog27/cloud-firewall-guard-showcase</span><a href="https://github.com/hdog27/cloud-firewall-guard-showcase" target="_blank" rel="noopener" class="repo-embed-link">Open walkthrough →</a></div>
        <div class="repo-embed-body" hx-get="/partials/repo-readme?repo=cloud-firewall-guard-showcase" hx-trigger="revealed once" hx-swap="innerHTML"><p class="repo-embed-loading">Loading README…</p></div>
      </div>
    </article>

    <article class="project-card card">
      <div class="project-copy">
        <p class="project-kicker">SOFTWARE DEVELOPMENT</p>
        <h2>RackThing | Spotify Car Thing Dashboard</h2>
        <p>A custom dashboard that repurposes a Spotify Car Thing as a compact touchscreen for my homelab rack, with Spotify controls, network status, weather, and optional Home Assistant and OPNsense integrations.</p>
        <div class="project-actions">
          <a class="project-btn primary" href="https://github.com/hdog27/RackThing" target="_blank" rel="noopener">View RackThing on GitHub →</a>
        </div>
      </div>
      <div class="project-media rackthing-media">
        <video data-autoplay-video src="<?= htmlspecialchars($rackthing_video) ?>" autoplay muted loop playsinline webkit-playsinline controls preload="auto" aria-label="RackThing running on a Spotify Car Thing"></video>
      </div>
    </article>

    <article class="project-card card">
      <div class="project-copy">
        <p class="project-kicker">WIRELESS SECURITY</p>
        <h2>Evil Twin Captive Portal | Airgeddon</h2>
        <p>Custom captive portal and Airgeddon workflow for demonstrating evil twin Wi-Fi attacks in an isolated, authorized lab.</p>
        <div class="project-actions"><a class="project-btn" href="https://github.com/hdog27/airgeddon-evil-twin-captive-portal" target="_blank" rel="noopener">GitHub →</a></div>
      </div>
      <div class="repo-embed" data-user="hdog27" data-repo="airgeddon-evil-twin-captive-portal">
        <div class="repo-embed-header"><span class="repo-embed-name">hdog27/airgeddon-evil-twin-captive-portal</span><a href="https://github.com/hdog27/airgeddon-evil-twin-captive-portal" target="_blank" rel="noopener" class="repo-embed-link">Open repo →</a></div>
        <div class="repo-embed-body" hx-get="/partials/repo-readme?repo=airgeddon-evil-twin-captive-portal" hx-trigger="revealed once" hx-swap="innerHTML"><p class="repo-embed-loading">Loading README…</p></div>
      </div>
    </article>

    <article class="project-card card">
      <div class="project-copy">
        <p class="project-kicker">NETWORK SECURITY</p>
        <h2>HomeLab Network Security | Protectli V1410</h2>
        <p>The current lab uses OPNsense on the Protectli V1410 for firewall policy, VLAN routing and WireGuard, with workloads on a separate Proxmox machine.</p>
        <p class="project-history">The embedded README documents the current OPNsense architecture, encrypted-egress and remote-access paths, and operational tradeoffs. For the complete rack context, see <a href="/homelab">the homelab overview</a>.</p>
        <div class="project-actions"><a class="project-btn" href="https://github.com/hdog27/Protectli-v1410-HomeLab-Net-Security" target="_blank" rel="noopener">GitHub →</a></div>
      </div>
      <div class="repo-embed" data-user="hdog27" data-repo="Protectli-v1410-HomeLab-Net-Security">
        <div class="repo-embed-header"><span class="repo-embed-name">hdog27/Protectli-v1410-HomeLab-Net-Security</span><a href="https://github.com/hdog27/Protectli-v1410-HomeLab-Net-Security" target="_blank" rel="noopener" class="repo-embed-link">Open repo →</a></div>
        <div class="repo-embed-body" hx-get="/partials/repo-readme?repo=Protectli-v1410-HomeLab-Net-Security" hx-trigger="revealed once" hx-swap="innerHTML"><p class="repo-embed-loading">Loading README…</p></div>
      </div>
    </article>

    <article class="project-card card">
      <div class="project-copy">
        <p class="project-kicker">WEB SECURITY</p>
        <h2>Apache IP Logging | Proxmox</h2>
        <p>Apache and PHP in an Ubuntu LXC on Proxmox, logging request metadata and rough IP geolocation behind Cloudflare. The Cyber Lab runs on this work.</p>
        <div class="project-actions"><a class="project-btn" href="https://github.com/hdog27/Apache-IP-Logging-HomeLab-On-Proxmox" target="_blank" rel="noopener">GitHub →</a></div>
      </div>
      <div class="repo-embed" data-user="hdog27" data-repo="Apache-IP-Logging-HomeLab-On-Proxmox">
        <div class="repo-embed-header"><span class="repo-embed-name">hdog27/Apache-IP-Logging-HomeLab-On-Proxmox</span><a href="https://github.com/hdog27/Apache-IP-Logging-HomeLab-On-Proxmox" target="_blank" rel="noopener" class="repo-embed-link">Open repo →</a></div>
        <div class="repo-embed-body" hx-get="/partials/repo-readme?repo=Apache-IP-Logging-HomeLab-On-Proxmox" hx-trigger="revealed once" hx-swap="innerHTML"><p class="repo-embed-loading">Loading README…</p></div>
      </div>
    </article>

    <article class="project-card card">
      <div class="project-copy">
        <p class="project-kicker">EMBEDDED / LIGHTING</p>
        <h2>ESP32 HyperHDR LED Controller</h2>
        <p>ESP32-based ambient lighting controller driving addressable LEDs from HyperHDR over the network.</p>
        <div class="project-actions"><a class="project-btn" href="https://github.com/hdog27/ESP32-HyperHDR-LED-Controller" target="_blank" rel="noopener">GitHub →</a></div>
      </div>
      <div class="repo-embed" data-user="hdog27" data-repo="ESP32-HyperHDR-LED-Controller">
        <div class="repo-embed-header"><span class="repo-embed-name">hdog27/ESP32-HyperHDR-LED-Controller</span><a href="https://github.com/hdog27/ESP32-HyperHDR-LED-Controller" target="_blank" rel="noopener" class="repo-embed-link">Open repo →</a></div>
        <div class="repo-embed-body" hx-get="/partials/repo-readme?repo=ESP32-HyperHDR-LED-Controller" hx-trigger="revealed once" hx-swap="innerHTML"><p class="repo-embed-loading">Loading README…</p></div>
      </div>
    </article>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

