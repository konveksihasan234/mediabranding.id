<?php
// Endpoint simpan hasil Business Digital Checkup (halaman privat).
define('MBI_APP', 1);
require __DIR__ . '/../inc/lib.php';
require __DIR__ . '/../inc/checkup.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
function mbi_json($code, $arr) { http_response_code($code); echo json_encode($arr); exit; }

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); mbi_json(405, ['ok' => false, 'error' => 'method']); }
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $oh = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $hh = isset($_SERVER['HTTP_HOST']) ? preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']) : '';
    if (!$oh || strcasecmp($oh, $hh) !== 0) mbi_json(403, ['ok' => false, 'error' => 'origin']);
}
$raw = (string)file_get_contents('php://input');
if (strlen($raw) > 8192) mbi_json(413, ['ok' => false, 'error' => 'size']);
$in = json_decode($raw, true);
if (!is_array($in)) mbi_json(400, ['ok' => false, 'error' => 'format']);
if (!empty($in['website'])) mbi_json(200, ['ok' => true]); // honeypot

$bisnis = trim(preg_replace('/\s+/u', ' ', strip_tags((string)(isset($in['bisnis']) ? $in['bisnis'] : ''))));
$bisnis = function_exists('mb_substr') ? mb_substr($bisnis, 0, 120, 'UTF-8') : substr($bisnis, 0, 120);
$wa = preg_replace('/\D/', '', (string)(isset($in['kontak']) ? $in['kontak'] : ''));
if (strpos($wa, '0') === 0) $wa = '62' . substr($wa, 1); elseif (strpos($wa, '8') === 0) $wa = '62' . $wa;
if ($bisnis === '' || ($wa !== '' && !preg_match('/^628\d{7,12}$/', $wa))) mbi_json(422, ['ok' => false, 'error' => 'data']);

$ans = isset($in['jawaban']) && is_array($in['jawaban']) ? $in['jawaban'] : [];
$clean = []; $perBab = [];
foreach (mbi_checkup_ids() as $id) {
    $v = isset($ans[$id]) ? (int)$ans[$id] : 0;
    if ($v < 1 || $v > 3) mbi_json(422, ['ok' => false, 'error' => 'jawaban']);
    $clean[$id] = $v;
    $b = 'b' . (int)$id; $perBab[$b] = (isset($perBab[$b]) ? $perBab[$b] : 0) + $v;
}
$total = array_sum($clean);

$ip = mbi_ip_hash();
if (mbi_rate_count('checkup', $ip, 600) >= 10) mbi_json(429, ['ok' => false, 'error' => 'rate']);
mbi_rate_add('checkup', $ip);

$ok = mbi_checkup_add(['id' => bin2hex(random_bytes(6)), 'ts' => date('c'), 'bisnis' => $bisnis, 'kontak' => $wa, 'minat' => !empty($in['minat']),
    'total' => $total, 'band' => mbi_checkup_band($total), 'perBab' => $perBab, 'jawaban' => $clean, 'ip' => $ip]);
mbi_json($ok ? 200 : 500, ['ok' => (bool)$ok]);
