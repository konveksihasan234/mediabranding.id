<?php
// Dashboard admin: daftar email dari popup Free Guide.
define('MBI_APP', 1);
require __DIR__ . '/../inc/lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");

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

function mbi_page_head($title) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<meta name="robots" content="noindex,nofollow"><link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="icon" href="/icon-192.png" type="image/png" sizes="192x192"><link rel="apple-touch-icon" href="/apple-touch-icon.png"><title>' . h($title) . '</title><style>'
       . ':root{--ink:#111;--mute:#5c5c6b;--violet:#7C3AED;--blue:#2F5BFF;--line:#E8E8F0;--tint:#F7F7FC;--red:#b42318}'
       . '*{box-sizing:border-box}body{margin:0;background:var(--tint);color:var(--ink);font:15px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}'
       . '.wrap{max-width:980px;margin:0 auto;padding:24px 20px 60px}h1{font-size:22px;margin:0}h2{font-size:16px;margin:0 0 12px}'
       . '.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:22px}'
       . '.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:20px}'
       . '.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px}'
       . '.stat b{display:block;font-size:28px;letter-spacing:-.02em}.stat span{color:var(--mute);font-size:13px}'
       . '.bars{display:flex;align-items:flex-end;gap:6px;height:90px;margin-top:6px}.bars div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;font-size:11px;color:var(--mute)}'
       . '.bars i{display:block;width:100%;background:var(--violet);border-radius:4px 4px 0 0;min-height:2px}'
       . 'input[type=text],input[type=password],input[type=search]{width:100%;padding:11px 13px;border:1px solid #cfcfdc;border-radius:10px;font:inherit}'
       . 'label{display:block;font-weight:600;margin:14px 0 6px}'
       . '.btn{display:inline-block;padding:10px 18px;border-radius:999px;border:1.5px solid var(--blue);background:var(--blue);color:#fff;font-weight:600;font-size:14px;font-family:inherit;cursor:pointer;text-decoration:none}'
       . '.btn.o{background:#fff;color:var(--ink);border-color:#cfcfdc}.btn.d{background:#fff;color:var(--red);border-color:#f1c4c0;padding:5px 12px;font-size:13px}'
       . '.err{color:var(--red);margin:12px 0 0}.ok{color:#15803d;margin:0 0 12px}.warn{background:#fff3c4;border-radius:10px;padding:10px 14px;margin-bottom:14px}'
       . 'table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px 8px;border-top:1px solid var(--line);vertical-align:middle}th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--mute);border-top:0}'
       . '.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px}.row form{flex:1;min-width:220px;display:flex;gap:8px}'
       . '.pg{display:flex;gap:6px;flex-wrap:wrap;margin-top:16px}.pg a,.pg span{padding:6px 12px;border:1px solid var(--line);border-radius:8px;text-decoration:none;color:var(--ink);background:#fff}.pg span{background:var(--violet);color:#fff;border-color:var(--violet)}'
       . '.tr{display:flex;align-items:center;gap:14px}.clock{color:var(--mute);font-size:14px;font-variant-numeric:tabular-nums;text-align:right}'
       . '.mute{color:var(--mute)}.auth{max-width:380px;margin:12vh auto 0}'
       . '@media(max-width:700px){.stats{grid-template-columns:1fr 1fr}.src{display:none}}'
       . '</style></head><body>';
}
function mbi_page_auth($setup, $err, $csrf) {
    mbi_page_head($setup ? 'Buat password admin' : 'Masuk admin');
    echo '<div class="auth card"><h1>' . ($setup ? 'Buat password admin' : 'Masuk') . '</h1>';
    echo '<p class="mute">mediabranding.id · Leads</p><form method="post" autocomplete="off">';
    echo '<input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="action" value="' . ($setup ? 'setup' : 'login') . '">';
    echo '<label for="pw">Password' . ($setup ? ' (minimal 10 karakter)' : '') . '</label><input id="pw" type="password" name="pw" required autofocus autocomplete="' . ($setup ? 'new-password' : 'current-password') . '">';
    if ($setup) echo '<label for="pw2">Ulangi password</label><input id="pw2" type="password" name="pw2" required autocomplete="new-password">';
    if ($err !== '') echo '<p class="err" role="alert">' . h($err) . '</p>';
    echo '<p style="margin:18px 0 0"><button class="btn" type="submit">' . ($setup ? 'Simpan & masuk' : 'Masuk') . '</button></p></form></div></body></html>';
}

/* ---------- Aksi POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $okCsrf = isset($_POST['csrf']) && hash_equals($csrf, (string)$_POST['csrf']);
    $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
    if (!$okCsrf) {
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
    } elseif ($action === 'delete' && $authed) {
        $id = preg_replace('/[^a-f0-9]/', '', (string)(isset($_POST['id']) ? $_POST['id'] : ''));
        $_SESSION['flash'] = mbi_delete_lead($id) ? 'Email dihapus.' : 'Data tidak ditemukan.';
        $back = '/admin/';
        $qs = [];
        if (!empty($_POST['q'])) $qs['q'] = (string)$_POST['q'];
        if (!empty($_POST['p'])) $qs['p'] = (int)$_POST['p'];
        if ($qs) $back .= '?' . http_build_query($qs);
        header('Location: ' . $back); exit;
    }
}

if ($setup || !$authed) { mbi_page_auth($setup, $err, $csrf); exit; }

/* ---------- Data & filter ---------- */
$all = array_reverse(mbi_read_leads()); // terbaru dulu
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$rows = $all;
if ($q !== '') {
    $rows = array_values(array_filter($all, function ($r) use ($q) { return stripos($r['email'], $q) !== false; }));
}

/* ---------- Ekspor CSV ---------- */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leads-' . date('Ymd-His') . '.csv"');
    $cell = function ($v) {
        $v = (string)$v;
        if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) $v = "'" . $v; // cegah formula Excel
        return '"' . str_replace('"', '""', $v) . '"';
    };
    echo "\xEF\xBB\xBF" . "Email,Waktu (WIB),Sumber\r\n";
    foreach ($rows as $r) {
        echo $cell($r['email']) . ',' . $cell(mbi_fmt($r['ts'])) . ',' . $cell(isset($r['src']) ? $r['src'] : '') . "\r\n";
    }
    exit;
}

/* ---------- Statistik ---------- */
$now = time();
$today = date('Y-m-d');
$c7 = 0; $c30 = 0; $cToday = 0; $days = [];
for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach ($all as $r) {
    $t = strtotime($r['ts']);
    if (!$t) continue;
    $d = date('Y-m-d', $t);
    if ($d === $today) $cToday++;
    if ($t > $now - 7 * 86400) $c7++;
    if ($t > $now - 30 * 86400) $c30++;
    if (isset($days[$d])) $days[$d]++;
}
$maxDay = max(1, max($days));

$per = 50;
$total = count($rows);
$pages = max(1, (int)ceil($total / $per));
$p = isset($_GET['p']) ? max(1, min($pages, (int)$_GET['p'])) : 1;
$slice = array_slice($rows, ($p - 1) * $per, $per);
$flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : '';
unset($_SESSION['flash']);

function mbi_url($q, $p, $extra = []) {
    $a = [];
    if ($q !== '') $a['q'] = $q;
    if ($p > 1) $a['p'] = $p;
    $a = array_merge($a, $extra);
    return '/admin/' . ($a ? '?' . http_build_query($a) : '');
}

mbi_page_head('Leads · mediabranding.id');
?>
<div class="wrap">
  <div class="top">
    <h1>Leads Free Guide</h1>
    <div class="tr">
      <span class="clock" id="clock" title="Waktu Indonesia Barat (WIB)"><?= h(mbi_fmt(date('c'))) ?> WIB</span>
      <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="logout"><button class="btn o" type="submit">Keluar</button></form>
    </div>
  </div>
  <?php if (!is_writable(mbi_dir())): ?><div class="warn">Folder data tidak bisa ditulis. Email baru tidak akan tersimpan.</div><?php endif; ?>
  <?php if ($flash !== ''): ?><p class="ok" role="status"><?= h($flash) ?></p><?php endif; ?>

  <div class="stats">
    <div class="card stat"><b><?= count($all) ?></b><span>Total email</span></div>
    <div class="card stat"><b><?= $cToday ?></b><span>Hari ini</span></div>
    <div class="card stat"><b><?= $c7 ?></b><span>7 hari terakhir</span></div>
    <div class="card stat"><b><?= $c30 ?></b><span>30 hari terakhir</span></div>
  </div>

  <div class="card" style="margin-bottom:16px">
    <h2>14 hari terakhir</h2>
    <div class="bars" aria-label="Grafik email per hari">
      <?php foreach ($days as $d => $n): ?>
        <div title="<?= h($d) ?>: <?= $n ?>"><span><?= $n ?></span><i style="height:<?= (int)round($n / $maxDay * 60) ?>px"></i><span><?= h(date('j', strtotime($d))) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <div class="row">
      <form method="get"><input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari email…" aria-label="Cari email"><button class="btn" type="submit">Cari</button><?php if ($q !== ''): ?><a class="btn o" href="/admin/">Reset</a><?php endif; ?></form>
      <a class="btn o" href="<?= h(mbi_url($q, 1, ['export' => 'csv'])) ?>">Unduh CSV<?= $q !== '' ? ' (hasil cari)' : '' ?></a>
    </div>
    <p class="mute" style="margin:0 0 8px"><?= $total ?> email<?= $q !== '' ? ' cocok dengan “' . h($q) . '”' : '' ?></p>
    <?php if (!$slice): ?>
      <p class="mute">Belum ada data.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>Email</th><th>Waktu (WIB)</th><th class="src">Sumber</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($slice as $r): ?>
        <tr>
          <td><?= h($r['email']) ?></td>
          <td><?= h(mbi_fmt($r['ts'])) ?></td>
          <td class="src mute"><?= h(isset($r['src']) ? $r['src'] : '') ?></td>
          <td style="text-align:right">
            <form method="post" onsubmit="return confirm('Hapus email ini? Tidak bisa dibatalkan.')">
              <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= h($r['id']) ?>"><input type="hidden" name="q" value="<?= h($q) ?>"><input type="hidden" name="p" value="<?= (int)$p ?>">
              <button class="btn d" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($pages > 1): ?>
      <div class="pg">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php if ($i === $p): ?><span><?= $i ?></span><?php else: ?><a href="<?= h(mbi_url($q, $i)) ?>"><?= $i ?></a><?php endif; ?>
      <?php endfor; ?>
      </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<script>
(function(){
var el=document.getElementById('clock');if(!el||!window.Intl)return;
var f=new Intl.DateTimeFormat('id-ID',{timeZone:'Asia/Jakarta',weekday:'long',day:'numeric',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false});
function tick(){var o={},p=f.formatToParts(new Date());for(var i=0;i<p.length;i++)o[p[i].type]=p[i].value;
el.textContent=o.weekday+', '+o.day+' '+o.month+' '+o.year+' · '+o.hour+':'+o.minute+':'+o.second+' WIB'}
tick();setInterval(tick,1000);
})();
</script>
</body></html>
