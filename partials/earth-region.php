<?php
declare(strict_types=1);

// Regional detail for the connection player. Only a fixed Blue Marble layer
// and bounded integer grid indices reach GIBS. No visitor headers are sent.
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

$z = tileIndex('z', 1, 6);
$units = 8 << $z;
$x = tileIndex('x', 4, 2 * $units - 4);
$y = tileIndex('y', 4, $units - 4);
$step = 180 / $units;
$bounds = [($x - 4) * $step - 180, ($y - 4) * $step - 90,
           ($x + 4) * $step - 180, ($y + 4) * $step - 90];

// 256 direct-mapped cache slots, each <= 1 MiB. A lock and atomic rename
// keep concurrent requests from seeing partial data or a different tile.
$key = hash('sha256', "gibs-v2/$z/$x/$y");
$dir = sys_get_temp_dir() . '/hmax-gibs-v2';
if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) tileError(503);
$slot = $dir . '/' . substr($key, 0, 2);
$lock = @fopen($slot . '.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX)) tileError(503);
$stored = @file_get_contents($slot, false, null, 0, 1048640);
if (is_string($stored) && substr($stored, 0, 64) === $key && time() - filemtime($slot) < 2592000) {
    $body = substr($stored, 64);
} else {
    if (!function_exists('curl_init')) tileError(503);
    $params = [
        'SERVICE' => 'WMS', 'VERSION' => '1.1.1', 'REQUEST' => 'GetMap',
        'LAYERS' => 'BlueMarble_NextGeneration', 'STYLES' => '',
        'FORMAT' => 'image/jpeg', 'SRS' => 'EPSG:4326',
        'BBOX' => implode(',', $bounds), 'WIDTH' => 1024, 'HEIGHT' => 1024,
    ];
    $ch = curl_init('https://gibs.earthdata.nasa.gov/wms/epsg4326/best/wms.cgi?' .
        http_build_query($params, '', '&', PHP_QUERY_RFC3986));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 5,
        CURLOPT_MAXFILESIZE => 1048576, CURLOPT_USERAGENT => 'hmax.space connection globe/2.0',
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($status !== 200 || !is_string($body) || strlen($body) > 1048576) tileError(502);
    $info = @getimagesizefromstring($body);
    if (!$info || $info[0] !== 1024 || $info[1] !== 1024 || $info[2] !== IMAGETYPE_JPEG) tileError(502);
    if (@file_put_contents($slot . '.part', $key . $body) === strlen($body) + 64) {
        @rename($slot . '.part', $slot);
    }
}
fclose($lock);
header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=2592000, immutable');
echo $body;
