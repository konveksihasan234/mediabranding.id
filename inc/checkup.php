<?php
// Business Digital Checkup: penyimpanan hasil + modul admin. Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }

/* Jumlah poin per bab (total 42). Dipakai untuk memvalidasi kiriman dari halaman checkup. */
function mbi_checkup_babs() { return [1 => 8, 2 => 5, 3 => 7, 4 => 7, 5 => 6, 6 => 6, 7 => 3]; }
function mbi_checkup_ids() { $o = []; foreach (mbi_checkup_babs() as $b => $n) for ($i = 1; $i <= $n; $i++) $o[] = $b . '.' . $i; return $o; }
function mbi_checkup_band($t) { return $t <= 71 ? 'low' : ($t <= 100 ? 'mid' : 'high'); }
function mbi_checkup_band_label($b) { return $b === 'low' ? 'Fondasi belum kuat' : ($b === 'mid' ? 'Sudah berjalan' : 'Terkelola baik'); }
function mbi_checkup_file() { return mbi_dir() . '/checkups.jsonl'; }
function mbi_checkup_read() {
    $f = mbi_checkup_file(); if (!is_file($f)) return [];
    $h = @fopen($f, 'r'); if (!$h) return [];
    flock($h, LOCK_SH); $raw = stream_get_contents($h); flock($h, LOCK_UN); fclose($h);
    $out = [];
    foreach (explode("\n", (string)$raw) as $ln) { $r = json_decode(trim($ln), true); if (is_array($r) && !empty($r['id'])) $out[] = $r; }
    return array_reverse($out);
}
function mbi_checkup_add($rec) {
    $f = mbi_checkup_file();
    $h = @fopen($f, 'c+'); if (!$h) return false;
    if (!flock($h, LOCK_EX)) { fclose($h); return false; }
    fseek($h, 0, SEEK_END);
    $ok = fwrite($h, json_encode($rec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n") !== false;
    fflush($h); flock($h, LOCK_UN); fclose($h); @chmod($f, 0600);
    return $ok;
}
function mbi_checkup_delete($id) {
    $f = mbi_checkup_file(); if (!is_file($f)) return false;
    $h = @fopen($f, 'c+'); if (!$h) return false;
    if (!flock($h, LOCK_EX)) { fclose($h); return false; }
    $keep = []; $hit = false;
    foreach (explode("\n", (string)stream_get_contents($h)) as $ln) {
        $ln = trim($ln); if ($ln === '') continue;
        $r = json_decode($ln, true);
        if (is_array($r) && isset($r['id']) && $r['id'] === $id) { $hit = true; continue; }
        $keep[] = $ln;
    }
    if ($hit) { ftruncate($h, 0); rewind($h); fwrite($h, $keep ? implode("\n", $keep) . "\n" : ''); fflush($h); }
    flock($h, LOCK_UN); fclose($h);
    return $hit;
}

function mbi_adm_checkup_post() {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && !empty($_POST['id'])) {
        mbi_flash(mbi_checkup_delete((string)$_POST['id']) ? 'Data checkup dihapus.' : 'Data tidak ditemukan.', 'ok');
    }
}
function mbi_adm_checkup_view() {
    $rows = mbi_checkup_read(); $n = count($rows);
    $avg = $n ? round(array_sum(array_map(function ($r) { return (int)$r['total']; }, $rows)) / $n) : 0;
    $lead = count(array_filter($rows, function ($r) { return !empty($r['minat']); }));
    ?>
    <p class="mute" style="margin:0 0 10px"><?= $n ?> pengisi · rata-rata skor <?= $n ? (int)$avg : '–' ?> · minat audit <?= (int)$lead ?>. Halaman checkup bersifat privat (noindex, tidak ada di menu).</p>
    <?php if (!$rows): ?><p class="mute">Belum ada data.</p><?php else: ?>
    <table>
      <thead><tr><th>Waktu (WIB)</th><th>Bisnis</th><th>WhatsApp</th><th>Skor</th><th>Kesimpulan</th><th>Per bab</th><th>Audit</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $wa = preg_replace('/\D/', '', (string)$r['kontak']); ?>
        <tr>
          <td><?= h(mbi_fmt($r['ts'])) ?></td>
          <td><?= h($r['bisnis']) ?></td>
          <td><?php if ($wa !== ''): ?><a href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener">+<?= h($wa) ?></a><?php endif; ?></td>
          <td><b><?= (int)$r['total'] ?></b>/126</td>
          <td><?= h(mbi_checkup_band_label($r['band'])) ?></td>
          <td class="mute"><?= h(implode(' · ', array_map('intval', isset($r['perBab']) ? array_values($r['perBab']) : []))) ?></td>
          <td><?= !empty($r['minat']) ? 'Minat' : '–' ?></td>
          <td class="right"><form method="post" onsubmit="return confirm('Hapus data ini? Tidak bisa dibatalkan.')"><?= mbi_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= h($r['id']) ?>"><button class="btn d" type="submit">Hapus</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif;
}
