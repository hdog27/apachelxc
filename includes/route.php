<?php
// A personalized illustration, never an IP address in a shared map URL.
// Close the overlay in place so deep links, query strings and scroll position survive.
$journeyDestination = [
    'index' => 'Cyber Lab', 'homelab' => 'Homelab', 'projects' => 'Projects',
    'network' => 'Network', 'teaching' => 'Workshops', 'contact' => 'Contact',
    'safe' => 'Site Safety', 'shop' => 'Shop', 'start' => 'Get Started',
    'websites' => 'My Other Websites',
][$current_page] ?? null;
$routePayload = [
    'lat' => $latitude,
    'lon' => $longitude,
    'location' => $displayLocation,
    'accuracyKm' => $estimate['accuracyKm'],
    'conflict' => $estimate['conflict'],
    'note' => $estimate['note'],
    'vpn' => $vpnDetected,
    'ipVersion' => strpos($ip, ':') !== false ? 'IPv6' : 'IPv4',
    'cfColo' => $cfColo,
    'traffic24h' => $noise24h['geo_points'] ?? [],
];
?>
<script type="application/json" id="route-data"><?= json_encode($routePayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<dialog id="journey" aria-labelledby="journey-title">
  <div class="journey-top">
    <strong id="journey-title">hmax.space<span class="journey-title-extra"> <span>/</span> Your connection</span></strong>
    <div>
      <button type="button" id="journey-skip">Skip intro</button>
      <button type="button" id="journey-close" autofocus>Close <span aria-hidden="true">×</span></button>
    </div>
  </div>
  <div class="journey-map" aria-hidden="true">
    <canvas id="journey-stars"></canvas>
    <canvas id="journey-earth"></canvas>
    <canvas id="journey-track"></canvas>
  </div>
  <div class="journey-caption" role="status" aria-live="polite" aria-atomic="true">
    <span id="journey-step"></span>
    <h2 id="journey-label">Following your request</h2>
    <p id="journey-detail"></p>
  </div>
  <section class="journey-end" hidden>
    <div class="journey-photo">
      <img data-src="/images/rack.jpg?v=2" alt="Harrison’s 12U rack with the web server marked at number 8" width="820" height="1600">
      <svg viewBox="0 0 820 1600" fill="none" aria-hidden="true">
        <defs>
          <path id="journey-wire" pathLength="100" d="M-10 477 H85 Q113 477 113 505 V628 Q113 654 141 654 H176 C192 697 250 753 279 753 L362 753 C330 712 286 688 263 654 H382 Q405 654 405 676 V760 Q405 786 375 786 H178 Q145 786 145 822 V990 Q145 1024 179 1024 H344"/>
        </defs>
        <use href="#journey-wire" stroke="#5cf6e6" stroke-width="7" class="wire-trace"/>
        <use href="#journey-wire" stroke="#edffff" stroke-width="10" class="wire-packet"/>
        <rect x="202" y="990" width="427" height="90" rx="19" stroke="#98ffcd" stroke-width="5"/>
      </svg>
      <strong aria-hidden="true">8</strong>
    </div>
    <div class="journey-result">
      <span>08 &nbsp; / &nbsp; Proxmox mini PC</span>
      <h2 tabindex="-1">Connection established.</h2>
      <p>This server just delivered the website you’re viewing.</p>
      <p class="journey-path"></p>
      <div>
        <button type="button" id="journey-replay">Replay</button>
        <button type="button" id="journey-continue">Continue<?= $journeyDestination ? ' to ' . htmlspecialchars($journeyDestination) : '' ?> →</button>
      </div>
    </div>
  </section>
  <progress id="journey-progress" max="1" value="0" aria-label="Intro progress"></progress>
  <div class="journey-controls">
    <small>Illustrated route · NASA Blue Marble<span id="journey-credits" hidden> and USGS/NASA Landsat imagery (WELD)</span></small>
  </div>
</dialog>
