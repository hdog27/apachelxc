<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/route-geo.php';

function checkGeo(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
}

checkGeo(hmaxPoint(0, 0) === [0.0, 0.0], 'zero coordinates');
checkGeo(hmaxPoint(null, -71) === null && hmaxPoint(91, 0) === null, 'incomplete or invalid pair');
$a = [41.8, -71.4];
$agree = hmaxRouteEstimate($a, [41.81, -71.4], 20, 'US', 'US');
checkGeo(!$agree['conflict'] && $agree['accuracyKm'] === 20 && $agree['point'] === $a, 'agreement');
$other = hmaxRouteEstimate($a, [42.8, -71.4], 5, 'US', 'US');
checkGeo($other['conflict'] && $other['accuracyKm'] === null && $other['point'] === $a, 'no averaging');
$wrong = hmaxRouteEstimate($a, null, 5, 'US', 'CA');
checkGeo($wrong['conflict'] && !$wrong['point'], 'disputed country');
$edge = hmaxRouteEstimate(null, $a, 20, '', 'US');
checkGeo($edge['point'] === $a && $edge['accuracyKm'] === null, 'fallback without borrowed radius');
$none = hmaxRouteEstimate(null, null, null, '', '');
checkGeo(!$none['point'] && !$none['conflict'], 'no coordinates');
echo "Geo checks passed\n";
