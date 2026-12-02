<?php
// Modul admin: Leads. Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }

function mbi_url($q, $p, $extra = []) {
    $a = [];
    if ($q !== '') $a['q'] = $q;
    if ($p > 1) $a['p'] = $p;
    $a = array_merge($a, $extra);
    return '/admin/' . ($a ? '?' . http_build_query($a) : '');
}
function mbi_leads_filtered() {
    $all = array_reverse(mbi_read_leads()); // terbaru dulu
    $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $rows = $all;
    if ($q !== '') $rows = array_values(array_filter($all, function ($r) use ($q) { return stripos($r['email'], $q) !== false; }));
    return [$all, $rows, $q];
}
function mbi_adm_leads_pre() {
    if (!(isset($_GET['export']) && $_GET['export'] === 'csv')) return;
    list($all, $rows, $q) = mbi_leads_filtered();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leads-' . date('Ymd-His') . '.csv"');
    $cell = function ($v) {
        $v = (string)$v;
        if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) $v = "'" . $v; // cegah formula Excel
        return '"' . str_replace('"', '""', $v) . '"';
    };
    echo "\xEF\xBB\xBF" . "Email,Waktu (WIB),Sumber\r\n";
    foreach ($rows as $r) echo $cell($r['email']) . ',' . $cell(mbi_fmt($r['ts'])) . ',' . $cell(isset($r['src']) ? $r['src'] : '') . "\r\n";
    exit;
}
function mbi_adm_leads_post() {
    if ((isset($_POST['action']) ? $_POST['action'] : '') !== 'delete') return;
    $id = preg_replace('/[^a-f0-9]/', '', (string)(isset($_POST['id']) ? $_POST['id'] : ''));
    $done = mbi_delete_lead($id);
    mbi_flash($done ? 'Email dihapus.' : 'Data tidak ditemukan.', $done ? 'ok' : 'bad');
    $qs = [];
    if (!empty($_POST['q'])) $qs['q'] = (string)$_POST['q'];
    if (!empty($_POST['p'])) $qs['p'] = (int)$_POST['p'];
    mbi_go('/admin/' . ($qs ? '?' . http_build_query($qs) : ''));
}
function mbi_adm_leads_view() {
    list($all, $rows, $q) = mbi_leads_filtered();
    $now = time(); $today = date('Y-m-d');
    $c7 = 0; $c30 = 0; $cToday = 0; $days = [];
    for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
    foreach ($all as $r) {
        $t = strtotime($r['ts']); if (!$t) continue;
        $d = date('Y-m-d', $t);
        if ($d === $today) $cToday++;
        if ($t > $now - 7 * 86400) $c7++;
        if ($t > $now - 30 * 86400) $c30++;
        if (isset($days[$d])) $days[$d]++;
    }
    $maxDay = max(1, max($days));
    $per = 50; $total = count($rows); $pages = max(1, (int)ceil($total / $per));
    $p = isset($_GET['p']) ? max(1, min($pages, (int)$_GET['p'])) : 1;
    $slice = array_slice($rows, ($p - 1) * $per, $per);
    ?>
  <div class="stats">
    <div class="card stat"><b><?= count($all) ?></b><span>Total email</span></div>
    <div class="card stat"><b><?= $cToday ?></b><span>Hari ini</span></div>
    <div class="card stat"><b><?= $c7 ?></b><span>7 hari terakhir</span></div>
    <div class="card stat"><b><?= $c30 ?></b><span>30 hari terakhir</span></div>
  </div>
  <div class="card">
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
          <td class="right">
            <form method="post" onsubmit="return confirm('Hapus email ini? Tidak bisa dibatalkan.')">
              <?= mbi_csrf_field() ?><input type="hidden" name="action" value="delete">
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
<?php
}
