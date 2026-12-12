<?php
declare(strict_types=1);

// Treat a point as an indivisible pair. Zero is a valid coordinate.
function hmaxPoint($lat, $lon): ?array {
    if (!is_numeric($lat) || !is_numeric($lon)) return null;
    $lat = (float)$lat;
    $lon = (float)$lon;
    return is_finite($lat) && is_finite($lon) && abs($lat) <= 90 && abs($lon) <= 180
        ? [$lat, $lon] : null;
}

function hmaxDistanceKm(array $a, array $b): float {
    $h = sin(deg2rad($b[0] - $a[0]) / 2) ** 2
        + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin(deg2rad($b[1] - $a[1]) / 2) ** 2;
    return 12742 * asin(sqrt(min(1.0, max(0.0, $h))));
}

function hmaxRouteEstimate(?array $local, ?array $edge, ?int $radius, string $iso, string $cf): array {
    $point = $local ?? $edge;
    $source = $local ? 'MaxMind' : ($edge ? 'Cloudflare' : 'Unavailable');
    $radius = $local && $radius > 0 && $radius <= 10000 ? $radius : null;
    $distance = $local && $edge ? hmaxDistanceKm($local, $edge) : null;
    // The 100 km threshold is only a conflict check when there is no radius.
    // Agreement cannot narrow a radius. The feeds may share underlying data.
    $countryConflict = $iso && preg_match('/^[A-Z]{2}$/D', $cf) && $cf !== 'XX' && $cf !== $iso;
    $conflict = $countryConflict || ($distance !== null && $distance > ($radius ?? 100));
    if ($countryConflict || $distance > 2000) {
        $point = null;  // Don't pin a disputed country or a continent-scale guess.
    }
    $note = match (true) {
        $conflict => 'Location estimates disagree. The map stays wide.',
        !$point => 'No reliable IP location is available.',
        $radius !== null => "MaxMind estimates a {$radius} km radius."
            . ($distance !== null ? ' The Cloudflare estimate falls inside it.' : ''),
        default => "$source reports an approximate area without an accuracy radius."
    };
    return [
        'point' => $point,
        'source' => $source,
        'accuracyKm' => $conflict ? null : $radius,
        'conflict' => (bool)$conflict,
        'note' => $note,
    ];
}
