<?php
// Fixed counters only. Never accept a URL, identifier, location or free-form label.
declare(strict_types=1);
$file = '/var/cache/hmax-visits/route-totals.json';
if (PHP_SAPI === 'cli') {
    $stream = @fopen($file,'r');
    if (!$stream || !flock($stream, LOCK_SH)) exit("No samples yet\n");
    echo json_encode(json_decode(stream_get_contents($stream),true),JSON_PRETTY_PRINT),"\n";
    exit;
}
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
    ($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://hmax.space' ||
    (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 40) {
    http_response_code(403); exit;
}
$input = file_get_contents('php://input', false, null, 0, 41);
if (!preg_match('/\A(tiktok|other),(start|finish|skip|leave),(short|low|mid|high)\z/', $input, $m)) {
    http_response_code(400); exit;
}
$stream = @fopen($file,'c+');
if (!$stream || !flock($stream,LOCK_EX)) { http_response_code(503); exit; }
$stats = json_decode(stream_get_contents($stream),true) ?: [];
$bucket = &$stats[$m[1]];
$bucket[$m[2]] = ($bucket[$m[2]] ?? 0)+1;
if ($m[2] === 'finish') $bucket['fps'][$m[3]] = ($bucket['fps'][$m[3]] ?? 0)+1;
rewind($stream);
$bytes = fwrite($stream, json_encode($stats));
if ($bytes) ftruncate($stream,$bytes);
fclose($stream);
http_response_code($bytes ? 204 : 503);
