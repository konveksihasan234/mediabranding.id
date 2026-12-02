<?php
// Endpoint simpan email dari popup "Download Free Guide".
define('MBI_APP', 1);
require __DIR__ . '/../inc/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function mbi_json($code, $arr) { http_response_code($code); echo json_encode($arr); exit; }

$GUIDE = '/panduan-digital-branding-7bab/';

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    mbi_json(405, ['ok' => false, 'error' => 'method']);
}
// Tolak permintaan lintas-situs bila header Origin ada dan tidak cocok.
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $oh = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $hh = isset($_SERVER['HTTP_HOST']) ? preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']) : '';
    if (!$oh || strcasecmp($oh, $hh) !== 0) mbi_json(403, ['ok' => false, 'error' => 'origin']);
}
// Honeypot: bot mengisi kolom tersembunyi. Pura-pura sukses, tidak disimpan.
if (!empty($_POST['website'])) mbi_json(200, ['ok' => true, 'redirect' => $GUIDE]);

$email = isset($_POST['email']) ? strtolower(trim((string)$_POST['email'])) : '';
if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    mbi_json(422, ['ok' => false, 'error' => 'email']);
}
$src = isset($_POST['src']) ? preg_replace('/[^a-z0-9_-]/i', '', (string)$_POST['src']) : '';
$src = substr($src, 0, 40);
if ($src === '') $src = 'free-guide';

$ip = mbi_ip_hash();
if (mbi_rate_count('lead', $ip, 600) >= 20) mbi_json(429, ['ok' => false, 'error' => 'rate']);
mbi_rate_add('lead', $ip);

$res = mbi_add_lead($email, $src, $ip);
if ($res === false) mbi_json(500, ['ok' => false, 'error' => 'server']);
mbi_json(200, ['ok' => true, 'redirect' => $GUIDE]);
