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
    $z = tileIndex('z', $land ? 4 : 1, $land ? 8 : 6);
    $units = 8 << $z;
    $x = tileIndex('x', 4, 2 * $units - 4);
    $y = tileIndex('y', 4, $units - 4);
    $step = 180 / $units;
    $bounds = [($x - 4) * $step - 180, ($y - 4) * $step - 90,
               ($x + 4) * $step - 180, ($y + 4) * $step - 90];
    // Widescreen crop for desktop. Skip the poles where WELD has no useful detail.
    if ($land) {
        if (abs($y * $step - 90) > 75) tileError(400);
        $bounds[1] += 2 * $step;
        $bounds[3] -= 2 * $step;
    }
    // Keep the persistent cache bounded even if every grid cell is requested.
    [$width, $slots, $maxMiB] = match ($quality) {
        'land' => [3072, 16, 5],
        'hd' => [2048, 40, 2],
        default => [1024, 96, 1],
    };
    $height = $land ? intdiv($width, 2) : $width;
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
$stored = @file_get_contents($slot, false, null, 0, $limit + 64);
if (is_string($stored) && substr($stored, 0, 64) === $key && time() - filemtime($slot) < 2592000) {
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
