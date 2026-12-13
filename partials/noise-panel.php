<?php
declare(strict_types=1);

// HTMX fragment endpoint for the live Internet-noise panel.
// Deliberately does NOT include metadata.php, so polling this fragment never
// increments visitor counters or writes visitor metadata.

require_once __DIR__ . '/../includes/noise.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow');

$noise = hmax_noise_stats();
?>
<div class="panel-heading-row">
  <div>
    <p class="panel-label">LIVE INTERNET NOISE</p>
    <h2>Traffic in the last 24 hours</h2>
  </div>
  <span class="live-dot">LIVE</span>
</div>

<?php if ($noise['available']): ?>
<div class="noise-stats">
  <div><strong><?= number_format($noise['requests']) ?></strong><span>all requests</span></div>
  <div><strong><?= isset($noise['total_networks']) ? number_format($noise['total_networks']) : '—' ?></strong><span>networks</span></div>
  <div><strong><?= number_format(array_sum($noise['taxonomy'])) ?></strong><span>flagged</span></div>
  <div><strong><?= isset($noise['countries']) ? number_format($noise['countries']) : '—' ?></strong><span>countries</span></div>
</div>

<?php
$activity = !empty($noise['activity']) && is_array($noise['activity']) ? $noise['activity'] : [];
$activityMax = 1;
foreach ($activity as $bucket) {
    $activityMax = max($activityMax, (int)($bucket['count'] ?? 0));
}
?>
<section id="noise-activity" class="noise-activity is-loaded" aria-label="Suspicious scanner activity during the last 24 hours">
  <div class="activity-heading">
    <div><span>SCANNER ACTIVITY</span><strong>Suspicious requests by hour</strong></div>
    <small id="noise-activity-status">Live · refreshes every minute</small>
  </div>
  <div class="activity-bars" id="activity-bars">
    <?php if ($activity): ?>
      <?php foreach ($activity as $index => $bucket): ?>
        <?php
          $count = (int)($bucket['count'] ?? 0);
          $networks = (int)($bucket['networks'] ?? 0);
          $height = max(5, (int)round(($count / $activityMax) * 100));
          $label = date('D g:i A', (int)($bucket['ts'] ?? 0)) . ': ' . $count . ' suspicious requests from ' . $networks . ' source networks';
        ?>
        <button type="button"
          class="activity-bar-wrap<?= $index === count($activity) - 1 ? ' is-current' : '' ?>"
          aria-label="<?= htmlspecialchars($label) ?>"
          title="<?= htmlspecialchars($label) ?>"
          data-activity-ts="<?= (int)($bucket['ts'] ?? 0) ?>"
          data-activity-count="<?= $count ?>"
          data-activity-networks="<?= $networks ?>">
          <i class="activity-bar" style="--activity-height:<?= $height ?>%"></i>
        </button>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="activity-empty">No hourly scanner timeline is available yet.</div>
    <?php endif; ?>
  </div>
  <div class="activity-axis"><span>24h ago</span><span>18h</span><span>12h</span><span>6h</span><span>now</span></div>
  <div class="activity-readout" id="noise-activity-readout">Hover or tap a bar to inspect an hour.</div>
</section>

<?php if (!empty($noise['feed'])): ?>
<h3 class="mini-heading">Recent page requests and probes</h3>
<p class="feed-note">Grouped by minute. A flagged request alone doesn’t prove an attack succeeded.</p>
<div class="traffic-feed" role="region" aria-label="Recent traffic sample" tabindex="0">
<?php foreach ($noise['feed'] as $event):
  $type = $event['type'];
  $status = (int)$event['status'];
  $ordinary = $type === 'Page request';
  $reason = match ($type) {
    'Page request' => 'A public page was requested. This could be a person or a bot.',
    'WordPress probes' => 'This path is common on WordPress sites. This site runs custom PHP.',
    'Credential / secret hunting' => 'This path resembles a file that can hold passwords or keys.',
    'Git / source exposure' => 'The path resembles private version history.',
    'Backup / config hunting' => 'The name suggests a backup or configuration file.',
    'PHP / debug probes' => 'The path resembles an administration or diagnostic page.',
    default => 'The path matches a frequently scanned software endpoint.'
  };
  $result = match (true) {
    !$status => 'No response recorded.',
    $status === 404 => 'Resource not found.',
    in_array($status,[401,403],true) => 'Access denied.',
    $status >= 500 => 'Server error.',
    $status >= 400 => 'Request rejected.',
    $status === 304 => 'Cached copy still valid.',
    $status >= 300 => 'Redirect returned.',
    $status >= 200 => $ordinary ? 'Page request succeeded.' : 'Successful HTTP response. Content and impact are unknown.',
    default => 'Interim response.'
  };
  $age = max(0,intdiv(time()-$event['ts'],60));
?>
<details class="traffic-row <?= $ordinary ? 'routine' : 'flagged' ?>">
  <summary><span><?= htmlspecialchars($type) ?><?= $event['count']>1 ? ' × '.(int)$event['count'] : '' ?></span>
    <small><?= htmlspecialchars($event['country']) ?> · <?= !$age ? 'just now' : ($age>=60 ? intdiv($age,60).'h ago' : $age.'m ago') ?></small>
    <b><?= $status ?: '—' ?></b></summary>
  <div><code><?= htmlspecialchars($event['path']) ?></code>
    <p><?= $reason ?></p><strong><?= $status ? 'HTTP '.$status.' · ' : '' ?><?= $result ?></strong></div>
</details>
<?php endforeach; ?>
</div>
<?php endif; ?>
<h3 class="mini-heading">Common probes</h3>
<div class="probe-list">
  <?php if (!empty($noise['top_probes'])): ?>
    <?php $maxProbe = max(array_column($noise['top_probes'], 'count')); ?>
    <?php foreach ($noise['top_probes'] as $probe): ?>
    <div class="probe-row">
      <code><?= htmlspecialchars($probe['path']) ?></code>
      <span class="probe-bar"><i style="width:<?= max(8, round(($probe['count'] / $maxProbe) * 100)) ?>%"></i></span>
      <strong><?= number_format($probe['count']) ?></strong>
    </div>
    <?php endforeach; ?>
  <?php else: ?>
    <p class="empty-state">No matching high-signal probes in the current 24-hour window.</p>
  <?php endif; ?>
</div>

<?php if (!empty($noise['taxonomy'])): ?>
<h3 class="mini-heading taxonomy-title">Scanner taxonomy</h3>
<div class="taxonomy-grid">
  <?php foreach ($noise['taxonomy'] as $type => $count): ?>
    <div><span><?= htmlspecialchars($type) ?></span><strong><?= number_format($count) ?></strong></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<details class="cyber-details noise-explain">
  <summary>What are these?</summary>
  <p><?= number_format($noise['suspected_scanners']) ?> distinct source addresses across <?= number_format($noise['networks']) ?> networks matched probe patterns. One network groups addresses by IPv4 /24 or IPv6 /48. Countries are approximate. The feed samples recent requests and pauses while a row is open.</p>
</details>
<?php else: ?>
  <p class="empty-state">Live parser is ready, but the aggregate telemetry cache is currently unavailable.</p>
<?php endif; ?>

<p class="privacy-note">Public examples omit IP addresses and query strings. <a href="/safe#privacy">How I handle logs ↗</a></p>
