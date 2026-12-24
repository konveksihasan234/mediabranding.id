<?php
// Admin: Leads | Artikel | Kategori | SEO. Router + autentikasi.
define('MBI_APP', 1);
$inc = __DIR__ . '/../inc/';
require $inc . 'lib.php';
require $inc . 'store.php';
require $inc . 'render.php';
require $inc . 'admin_ui.php';
require $inc . 'admin_leads.php';
require $inc . 'admin_posts.php';
require $inc . 'admin_cats.php';
require $inc . 'admin_seo.php';
require $inc . 'checkup.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; img-src 'self' data: https:; form-action 'self'; frame-ancestors 'none'");

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
session_name('mbadmin');
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

$hash = mbi_admin_hash();
$setup = ($hash === null);
$authed = !$setup && !empty($_SESSION['ok']) && !empty($_SESSION['t']) && (time() - $_SESSION['t'] < 8 * 3600);
$ip = mbi_ip_hash();
$err = '';

$mods = ['leads' => 'Leads', 'posts' => 'Artikel', 'post' => 'Editor artikel', 'cats' => 'Kategori Blog', 'seo' => 'Pengaturan SEO', 'checkup' => 'Checkup', 'upload' => '', 'preview' => ''];
$m = isset($_GET['m']) && isset($mods[$_GET['m']]) ? (string)$_GET['m'] : 'leads';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $okCsrf = isset($_POST['csrf']) && hash_equals($csrf, (string)$_POST['csrf']);
    $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
    if (!$okCsrf) {
        if ($m === 'upload') { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'error' => 'Sesi habis. Muat ulang halaman.']); exit; }
        $err = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($action === 'setup' && $setup) {
        $pw = (string)(isset($_POST['pw']) ? $_POST['pw'] : '');
        $pw2 = (string)(isset($_POST['pw2']) ? $_POST['pw2'] : '');
        if (strlen($pw) < 10) $err = 'Password minimal 10 karakter.';
        elseif ($pw !== $pw2) $err = 'Kedua password tidak sama.';
        elseif (!mbi_admin_create(password_hash($pw, PASSWORD_DEFAULT))) $err = 'Gagal menyimpan. Pastikan folder data bisa ditulis.';
        else {
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            $_SESSION['ok'] = true; $_SESSION['t'] = time();
            header('Location: /admin/'); exit;
        }
    } elseif ($action === 'login' && !$setup) {
        if (mbi_rate_count('login', $ip, 900) >= 5) {
            $err = 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.';
        } elseif (password_verify((string)(isset($_POST['pw']) ? $_POST['pw'] : ''), $hash)) {
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            $_SESSION['ok'] = true; $_SESSION['t'] = time();
            header('Location: /admin/'); exit;
        } else {
            mbi_rate_add('login', $ip);
            $err = 'Password salah.';
        }
    } elseif ($action === 'logout') {
        $_SESSION = []; session_destroy();
        header('Location: /admin/'); exit;
    } elseif ($authed) {
        $fn = 'mbi_adm_' . $m . '_post';
        if (function_exists($fn)) $fn();
        mbi_go('/admin/' . ($m === 'leads' ? '' : '?m=' . $m));
    }
}

if ($setup || !$authed) { mbi_page_auth($setup, $err, $csrf); exit; }

$pre = 'mbi_adm_' . $m . '_pre';
if (function_exists($pre)) $pre();
if ($m === 'upload') { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'error' => 'Gunakan POST.']); exit; }

mbi_shell_start($mods[$m], $m);
$view = 'mbi_adm_' . $m . '_view';
$view();
mbi_shell_end();
