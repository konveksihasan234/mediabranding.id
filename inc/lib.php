<?php
// Pustaka bersama (penyimpanan lead). Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }
date_default_timezone_set('Asia/Jakarta');

/* Data disimpan DI LUAR folder web: /home/<user>/mediabranding-data/ */
function mbi_dir() {
    static $dir = null;
    if ($dir !== null) return $dir;
    $env = getenv('MBI_DATA_DIR');
    $dir = $env ? rtrim($env, '/') : dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/')) . '/mediabranding-data';
    if (!is_dir($dir)) { @mkdir($dir, 0700, true); }
    return $dir;
}
function mbi_secret() {
    $f = mbi_dir() . '/secret.key';
    if (!is_file($f)) { @file_put_contents($f, bin2hex(random_bytes(32)), LOCK_EX); @chmod($f, 0600); }
    $s = @file_get_contents($f);
    return $s ? $s : 'fallback-secret';
}
function mbi_ip_hash() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    return substr(hash_hmac('sha256', $ip, mbi_secret()), 0, 16);
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ---------- Lead (JSON Lines) ---------- */
function mbi_leads_file() { return mbi_dir() . '/leads.jsonl'; }

function mbi_parse_lines($raw) {
    $out = [];
    foreach (explode("\n", (string)$raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $r = json_decode($line, true);
        if (is_array($r) && isset($r['email'], $r['id'])) $out[] = $r;
    }
    return $out;
}
function mbi_read_leads() {
    $f = mbi_leads_file();
    if (!is_file($f)) return [];
    $h = @fopen($f, 'r');
    if (!$h) return [];
    flock($h, LOCK_SH);
    $raw = stream_get_contents($h);
    flock($h, LOCK_UN);
    fclose($h);
    return mbi_parse_lines($raw);
}
/* return 'added' | 'dup' | false */
function mbi_add_lead($email, $src, $ipHash) {
    $f = mbi_leads_file();
    $h = @fopen($f, 'c+');
    if (!$h) return false;
    if (!flock($h, LOCK_EX)) { fclose($h); return false; }
    $raw = stream_get_contents($h);
    foreach (mbi_parse_lines($raw) as $r) {
        if ($r['email'] === $email) { flock($h, LOCK_UN); fclose($h); return 'dup'; }
    }
    $rec = ['id' => bin2hex(random_bytes(6)), 'email' => $email, 'ts' => date('c'), 'src' => $src, 'ip' => $ipHash];
    fseek($h, 0, SEEK_END);
    $ok = fwrite($h, json_encode($rec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n") !== false;
    fflush($h);
    flock($h, LOCK_UN);
    fclose($h);
    @chmod($f, 0600);
    return $ok ? 'added' : false;
}
function mbi_delete_lead($id) {
    $f = mbi_leads_file();
    if (!is_file($f)) return false;
    $h = @fopen($f, 'c+');
    if (!$h) return false;
    if (!flock($h, LOCK_EX)) { fclose($h); return false; }
    $all = mbi_parse_lines(stream_get_contents($h));
    $keep = [];
    foreach ($all as $r) { if ($r['id'] !== $id) $keep[] = $r; }
    $removed = count($keep) !== count($all);
    if ($removed) {
        ftruncate($h, 0);
        rewind($h);
        foreach ($keep as $r) fwrite($h, json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
        fflush($h);
    }
    flock($h, LOCK_UN);
    fclose($h);
    return $removed;
}

/* ---------- Pembatas laju (per IP ter-hash) ---------- */
function mbi_rate_file() { return mbi_dir() . '/rate.json'; }
function mbi_rate_count($bucket, $key, $window) {
    $f = mbi_rate_file();
    $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : [];
    if (!is_array($d) || empty($d[$bucket][$key])) return 0;
    $now = time(); $c = 0;
    foreach ($d[$bucket][$key] as $t) { if ($t > $now - $window) $c++; }
    return $c;
}
function mbi_rate_add($bucket, $key) {
    $h = @fopen(mbi_rate_file(), 'c+');
    if (!$h) return;
    flock($h, LOCK_EX);
    $d = json_decode((string)stream_get_contents($h), true);
    if (!is_array($d)) $d = [];
    $now = time();
    foreach ($d as $b => $keys) {
        foreach ($keys as $k => $ts) {
            $ts = array_values(array_filter($ts, function ($t) use ($now) { return $t > $now - 86400; }));
            if ($ts) $d[$b][$k] = $ts; else unset($d[$b][$k]);
        }
    }
    $d[$bucket][$key][] = $now;
    ftruncate($h, 0); rewind($h);
    fwrite($h, json_encode($d));
    fflush($h); flock($h, LOCK_UN); fclose($h);
}

/* ---------- Konfigurasi admin (hash password, di luar folder web) ---------- */
function mbi_admin_file() { return mbi_dir() . '/admin.json'; }
function mbi_admin_hash() {
    $f = mbi_admin_file();
    if (!is_file($f)) return null;
    $d = json_decode((string)@file_get_contents($f), true);
    return (is_array($d) && !empty($d['hash'])) ? $d['hash'] : null;
}
function mbi_admin_create($hash) {
    $f = mbi_admin_file();
    if (is_file($f) && mbi_admin_hash() === null) @unlink($f); // file rusak/kosong
    $h = @fopen($f, 'x'); // gagal bila sudah ada: setup tidak bisa menimpa
    if (!$h) return false;
    fwrite($h, json_encode(['hash' => $hash, 'created' => date('c')]));
    fclose($h);
    @chmod($f, 0600);
    return true;
}

/* ---------- Format tanggal Indonesia ---------- */
function mbi_fmt($ts) {
    static $bln = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($ts);
    if (!$t) return '';
    return date('j', $t) . ' ' . $bln[(int)date('n', $t) - 1] . ' ' . date('Y H:i', $t);
}
