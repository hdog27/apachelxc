<?php
// Geo + network metadata. Expects $ip.
// Sets $city, $region, $country, $latitude, $longitude, $isp,
// $vpn, $vpnDetected, $vpnReason plus Cloudflare request metadata.

$city = $region = $country = $isp = 'Unknown';
require_once __DIR__ . '/route-geo.php';
$maxmindIso = '';
$radiusKm = null;
$latitude = null;
$longitude = null;
$vpn = 'VPN status unknown';
$vpnReason = '';
$vpnDetected = false;

// CF-Ray is useful for correlating a request in Cloudflare logs. The suffix
// is presented only as an edge code because routing can change what the
// origin sees; the UI does not claim it is an exact physical packet path.
$cfRay = isset($_SERVER['HTTP_CF_RAY']) ? trim($_SERVER['HTTP_CF_RAY']) : '';
$cfColo = '';
if ($cfRay && preg_match('/-([A-Z]{3})$/i', $cfRay, $cfm)) {
    $cfColo = strtoupper($cfm[1]);
}
$cfCountry = isset($_SERVER['HTTP_CF_IPCOUNTRY']) ? strtoupper(trim($_SERVER['HTTP_CF_IPCOUNTRY'])) : '';

$HOSTING_ASNS = 'amazon|aws|google|microsoft|azure|digitalocean|linode|akamai|'
              . 'ovh|hetzner|vultr|cloudflare|oracle|choopa|datacamp|m247|'
              . 'leaseweb|contabo|scaleway|alibaba|tencent|hostinger|godaddy|'
              . 'quadranet|psychz|colocrossing|equinix|packet|nforce|zenlayer|'
              . 'datawagon|hostwinds|ionos|servers\.com|host|vpn|proxy|cdn';

if (filter_var($ip, FILTER_VALIDATE_IP)) {
    try {
        $rec       = (new \GeoIp2\Database\Reader('/var/lib/GeoIP/GeoLite2-City.mmdb'))->city($ip);
        $maxmindIso = $rec->country->isoCode ?? '';
        $radiusKm = $rec->location->accuracyRadius ?? null;
        $city      = $rec->city->name    ?: 'Unknown';
        $country   = $rec->country->name ?: 'Unknown';
        $region    = ($rec->mostSpecificSubdivision && $rec->mostSpecificSubdivision->name)
                   ? $rec->mostSpecificSubdivision->name : 'Unknown';
        $latitude  = is_numeric($rec->location->latitude)  ? (float)$rec->location->latitude  : null;
        $longitude = is_numeric($rec->location->longitude) ? (float)$rec->location->longitude : null;
    } catch (\Throwable $e) { /* private/reserved IP */ }

    try {
        $asn = (new \GeoIp2\Database\Reader('/var/lib/GeoIP/GeoLite2-ASN.mmdb'))->asn($ip);
        $isp = $asn->autonomousSystemOrganization ?: 'Unknown';
    } catch (\Throwable $e) { /* not in db */ }

    if ($isp !== 'Unknown' && preg_match('/' . $HOSTING_ASNS . '/i', $isp)) {
        $vpn = 'Likely VPN';
        $vpnDetected = true;
        $vpnReason = '';
    } else {
        $cacheFile = '/var/cache/hmax-geo/' . hash('sha256', $ip) . '.json';
        $d = null;

        if (is_readable($cacheFile) && (time() - filemtime($cacheFile)) < 86400) {
            $d = json_decode(file_get_contents($cacheFile), true);
        }

        if (!is_array($d)) {
            $ctx = stream_context_create(['http' => [
                'timeout'       => 2,
                'ignore_errors' => true,
                'user_agent'    => 'hmax.space metadata lab',
            ]]);
            $raw = @file_get_contents(
                'https://api.ip2location.io/?ip=' . urlencode($ip),
                false, $ctx
            );
            $tmp = $raw ? json_decode($raw, true) : null;
            if (is_array($tmp) && isset($tmp['country_code'])) {
                $d = ['proxy' => (bool)($tmp['is_proxy'] ?? false)];
                @file_put_contents($cacheFile, json_encode($d), LOCK_EX);
            }
        }

        if (is_array($d) && ($d['proxy'] ?? false)) {
            $vpn = 'Likely VPN';
            $vpnDetected = true;
            $vpnReason = '';
        } elseif (is_array($d)) {
            $vpn = 'No proxy detected';
            $vpnReason = '';
        }
    }
}

$estimate = hmaxRouteEstimate(
    hmaxPoint($latitude, $longitude),
    hmaxPoint($_SERVER['HTTP_CF_IPLATITUDE'] ?? null, $_SERVER['HTTP_CF_IPLONGITUDE'] ?? null),
    $radiusKm, $maxmindIso, $cfCountry
);
[$latitude, $longitude] = $estimate['point'] ?? [null, null];
$showCity = $estimate['accuracyKm'] !== null && $estimate['accuracyKm'] <= 100;
$locationParts = array_filter([$showCity ? $city : '', $region, $country],
    static fn ($s) => $s !== 'Unknown' && $s !== '');
$displayLocation = $estimate['conflict'] ? 'Estimates disagree' : implode(', ', array_unique($locationParts));
if (!$displayLocation) $displayLocation = $estimate['point'] ? 'Approximate region' : 'Unknown';
