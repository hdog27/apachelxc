<?php
require_once __DIR__ . '/includes/metadata.php';

$page_title = 'My Other Websites | hmax.space';
$page_description = 'Explore the hmax SOC Lab and CloudX CTF.';
$page_css = 'homelab.css';
$body_class = 'homelab-page';

require __DIR__ . '/includes/header.php';
?>
<main class="card homelab-card">
  <header class="homelab-hero">
    <div>
      <h1>My Other Websites</h1>
      <p class="homelab-intro">Two ways to practice cybersecurity. Investigate alerts in the SOC lab or work through challenges in my own capture-the-flag site.</p>
    </div>
  </header>

  <a class="network-explorer-link network-explorer-link-simple" href="https://lab.hmax.space/">
    <span>
      <span class="eyebrow">STUDENT TRAINING</span>
      <strong>hmax SOC Lab</strong>
      <small>Work through a simulated alert queue. Review evidence, investigate what happened, and decide what to escalate.</small>
    </span>
    <span class="network-explorer-arrow" aria-hidden="true">→</span>
  </a>

  <a class="network-explorer-link network-explorer-link-simple" href="https://ctf.hmax.space/">
    <span>
      <span class="eyebrow">CAPTURE THE FLAG</span>
      <strong>CloudX CTF</strong>
      <small>My own capture-the-flag project for hands-on cloud security practice. Open the challenge board to see what’s available.</small>
    </span>
    <span class="network-explorer-arrow" aria-hidden="true">→</span>
  </a>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
