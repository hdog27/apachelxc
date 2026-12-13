<?php
declare(strict_types=1);

// Fixed image hosts and layers only. WMS sees a snapped map rectangle and
// the origin server's request. No client address or headers are forwarded.
function tileError(int $status): void {
    http_response_code($status);
    header('Cache-Control: no-store');
    exit;
}
function tileIndex(string $name, int $min, int $max): int {
    $n = filter_var($_GET[$name] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($n === false) tileError(400);
    return $n;
}

function tileURL(array $bounds, int $width, int $height, bool $land): string {
    $endpoint = 'https://gibs.earthdata.nasa.gov/wms/epsg4326/best/wms.cgi?';
    return $endpoint . http_build_query([
        'SERVICE' => 'WMS', 'VERSION' => '1.1.1', 'REQUEST' => 'GetMap',
        'LAYERS' => $land ? 'Landsat_WELD_CorrectedReflectance_TrueColor_Global_Annual' : 'BlueMarble_NextGeneration',
        'STYLES' => '', 'FORMAT' => 'image/jpeg', 'SRS' => 'EPSG:4326',
        'BBOX' => implode(',', $bounds), 'WIDTH' => $width, 'HEIGHT' => $height,
    ], '', '&', PHP_QUERY_RFC3986);
}

function getTile(string $url, int $width, int $height, int $limit): ?string {
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 12,
        CURLOPT_MAXFILESIZE => $limit, CURLOPT_USERAGENT => 'HmaxMap/3.0 (https://hmax.space/contact)',
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($status !== 200 || !is_string($body) || strlen($body) > $limit) return null;
    $info = @getimagesizefromstring($body);
    if (!$info || $info[0] !== $width || $info[1] !== $height || $info[2] !== IMAGETYPE_JPEG) return null;
    return $body;
}

$quality = $_GET['q'] ?? 'base';
if (!in_array($quality, ['base', 'hd', 'land', 'world', 'world4'], true)) tileError(400);
$land = $quality === 'land';
if ($quality === 'world' || $quality === 'world4') {
    $width = $quality === 'world' ? 8192 : 4096;
    $height = intdiv($width, 2);
    $url = $quality === 'world'
        ? 'https://upload.wikimedia.org/wikipedia/commons/d/d6/Nasa_land_ocean_ice_8192.jpg'
        : tileURL([-180, -90, 180, 90], $width, $height, false);
    $limit = 6 * 1048576;
    $slotId = $quality;
} else {
    if ($land && isset($_GET['n'])) {
        // One of three aspect ratios. The longer axis spans 32 grid
        // steps, leaving a margin around the visible area on both axes.
        $n = tileIndex('n', 16, 256);
        if ($n % 4 !== 0) tileError(400);
        $units = 32 * $n;
        $scale = tileIndex('scale', 0, 2);
        $long = [2048,3072,4096][$scale];
        $short = intdiv($long,2);
        $square = [1536,2048,3072][$scale];
        [$dx, $dy, $width, $height] = match ($_GET['shape'] ?? '') {
            'wide' => [16, 8, $long, $short],
            'tall' => [8, 16, $short, $long],
            'square' => [16, 16, $square, $square],
            default => tileError(400),
        };
    } else {
        // Blue Marble levels and the original 2:1 Landsat preset.
        $units = 8 << tileIndex('z', $land ? 4 : 1, $land ? 8 : 6);
        $dx = 4;
        $dy = $land ? 2 : 4;
        $width = $land ? 3072 : ($quality === 'hd' ? 2048 : 1024);
        $height = $land ? 1536 : $width;
    }
    $x = tileIndex('x', $dx, 2 * $units - $dx);
    $y = tileIndex('y', $dy, $units - $dy);
    $step = 180 / $units;
    if ($land && abs($y * $step - 90) > 75) tileError(400);
    $bounds = [($x - $dx) * $step - 180, ($y - $dy) * $step - 90,
               ($x + $dx) * $step - 180, ($y + $dy) * $step - 90];
    // Keep the persistent cache bounded even if every grid cell is requested.
    [$slots, $maxMiB] = match ($quality) {
        'land' => [16, 5],
        'hd' => [40, 2],
        default => [96, 1],
    };
    $limit = $maxMiB * 1048576;
    $url = tileURL($bounds, $width, $height, $land);
    $slotId = $quality . '-' . (hexdec(substr(hash('sha256', $url), 0, 6)) % $slots);
}

// One request per slot at a time. Verify the full key on every cache hit.
$key = hash('sha256', $url);
$dir = sys_get_temp_dir() . '/hmax-earth-v3';
if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) tileError(503);
$slot = $dir . '/' . $slotId;
$lock = @fopen($slot . '.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX)) tileError(503);
// A frequently requested view survives a collision with a one-off view.
// Share one lock across each pair and cap the second bank to regional tiles.
if (isset($slots)) {
    $other = $slot . '.alt';
    if (@file_get_contents($slot,false,null,0,64) !== $key &&
        (@file_get_contents($other,false,null,0,64) === $key ||
         (int)@filemtime($other) < (int)@filemtime($slot))) $slot = $other;
}
$stored = @file_get_contents($slot, false, null, 0, $limit + 64);
if (is_string($stored) && substr($stored, 0, 64) === $key && time() - filemtime($slot) < 2592000) {
    // Static mosaics stay warm for 30 days after the last use.
    if (time() - filemtime($slot) > 3600) @touch($slot);
    $body = substr($stored, 64);
} else {
    unset($stored);
    $body = getTile($url, $width, $height, $limit);
    if ($body === null) tileError(502);
    if (@file_put_contents($slot . '.part', $key . $body) === strlen($body) + 64) {
        @rename($slot . '.part', $slot);
    }
}
fclose($lock);
header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=2592000, immutable');
echo $body;
