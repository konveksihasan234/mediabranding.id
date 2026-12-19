<?php
// Modul admin: Pengaturan SEO (global + per halaman). Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }

function mbi_in($arr, $k, $max = 300) { return isset($arr[$k]) ? mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$arr[$k])), 0, $max, 'UTF-8') : ''; }
function mbi_in_url($arr, $k, $allowRel = true) { $v = mbi_in($arr, $k, 500); return $v !== '' && mbi_url_ok($v, $allowRel) && !preg_match('#^(mailto|tel):#i', $v) ? $v : ''; }
function mbi_in_token($arr, $k) {
    $v = isset($arr[$k]) ? trim((string)$arr[$k]) : '';
    if (preg_match('#content\s*=\s*["\']([^"\']+)["\']#i', $v, $m)) $v = $m[1]; // boleh tempel seluruh tag <meta>
    return preg_match('/^[A-Za-z0-9_\-]{10,128}$/', $v) ? $v : '';
}
function mbi_adm_seo_post() {
    if ((isset($_POST['action']) ? $_POST['action'] : '') !== 'save') return;
    $cur = mbi_seo_get();
    $G = isset($_POST['g']) && is_array($_POST['g']) ? $_POST['g'] : [];
    $P = isset($_POST['p']) && is_array($_POST['p']) ? $_POST['p'] : [];
    $g = $cur['global'];
    $g['site_name'] = mbi_in($G, 'site_name', 80) ?: $cur['global']['site_name'];
    $g['title_suffix'] = isset($G['title_suffix']) ? mb_substr(preg_replace('/[\r\n<>]/', '', (string)$G['title_suffix']), 0, 80, 'UTF-8') : $g['title_suffix'];
    $g['default_description'] = mbi_in($G, 'default_description', 320);
    $g['default_og_image'] = mbi_in_url($G, 'default_og_image');
    $loc = mbi_in($G, 'locale', 10); $g['locale'] = preg_match('/^[a-z]{2}_[A-Z]{2}$/', $loc) ? $loc : 'id_ID';
    $tw = ltrim(mbi_in($G, 'twitter_handle', 20), '@'); $g['twitter_handle'] = preg_match('/^\w{1,15}$/', $tw) ? '@' . $tw : '';
    $g['gsc_verification'] = mbi_in_token($G, 'gsc_verification');
    $g['bing_verification'] = mbi_in_token($G, 'bing_verification');
    $ga = strtoupper(mbi_in($G, 'ga4_id', 20)); $g['ga4_id'] = preg_match('/^G-[A-Z0-9]{4,}$/', $ga) ? $ga : '';
    $g['noindex_all'] = !empty($G['noindex_all']) ? 1 : 0;
    $rx = [];
    foreach (preg_split('/\R/', (string)(isset($G['robots_extra']) ? $G['robots_extra'] : '')) as $ln) {
        $ln = trim($ln); if ($ln !== '' && preg_match('/^(Disallow|Allow|Crawl-delay):\s*[\w\/\.\*\-\$\?=&%]*$/i', $ln)) $rx[] = $ln;
    }
    $g['robots_extra'] = implode("\n", array_slice($rx, 0, 30));
    $g['org_name'] = mbi_in($G, 'org_name', 80) ?: $cur['global']['org_name'];
    $g['org_logo'] = mbi_in_url($G, 'org_logo') ?: $cur['global']['org_logo'];
    $g['org_founder'] = mbi_in($G, 'org_founder', 80);
    $g['org_job'] = mbi_in($G, 'org_job', 80);
    $same = [];
    foreach (preg_split('/\R/', (string)(isset($G['org_sameas']) ? $G['org_sameas'] : '')) as $ln) { $ln = trim($ln); if ($ln !== '' && preg_match('#^https?://#i', $ln) && filter_var($ln, FILTER_VALIDATE_URL)) $same[] = $ln; }
    $g['org_sameas'] = implode("\n", array_slice($same, 0, 12));
    $ar = strtoupper(mbi_in($G, 'org_area', 2)); $g['org_area'] = preg_match('/^[A-Z]{2}$/', $ar) ? $ar : 'ID';
    $g['author_name'] = mbi_in($G, 'author_name', 80) ?: $cur['global']['author_name'];
    $pages = [];
    foreach (mbi_pages() as $k => $defp) {
        $in = isset($P[$k]) && is_array($P[$k]) ? $P[$k] : [];
        if (!empty($defp['auto'])) { $pages[$k] = ['in_sitemap' => !empty($in['in_sitemap']) ? 1 : 0]; continue; }
        $pages[$k] = ['title' => mbi_in($in, 'title', 120), 'description' => mbi_in($in, 'description', 320), 'og_title' => mbi_in($in, 'og_title', 120),
            'og_description' => mbi_in($in, 'og_description', 320), 'og_image' => mbi_in_url($in, 'og_image'), 'canonical' => mbi_in_url($in, 'canonical', false),
            'noindex' => !empty($in['noindex']) ? 1 : 0, 'in_sitemap' => !empty($in['in_sitemap']) ? 1 : 0];
    }
    $ok = mbi_seo_save(['global' => $g, 'pages' => $pages]);
    mbi_flash($ok ? 'Pengaturan SEO disimpan. Berlaku langsung di semua halaman.' : 'Gagal menyimpan. Periksa izin folder data.', $ok ? 'ok' : 'bad');
    mbi_go('/admin/?m=seo');
}
function mbi_f($name, $val, $label, $hint = '', $max = 0, $type = 'text') {
    $id = 'f_' . preg_replace('/\W+/', '_', $name);
    echo '<label for="' . h($id) . '">' . h($label) . ($max ? '<span class="cnt" data-for="' . h($id) . '" data-max="' . $max . '"></span>' : '') . '</label>'
       . '<input id="' . h($id) . '" type="' . $type . '" name="' . h($name) . '" value="' . h($val) . '"' . ($max ? ' maxlength="' . ($max + 40) . '"' : '') . '>'
       . ($hint !== '' ? '<p class="hint">' . $hint . '</p>' : '');
}
function mbi_adm_seo_view() {
    $s = mbi_seo_get(); $g = $s['global'];
    ?>
  <?php if ($g['noindex_all']): ?><p class="bad" role="alert"><b>Situs sedang diblokir dari Google.</b> Opsi “Blokir seluruh situs” aktif: semua halaman diberi noindex dan sitemap kosong. Hilangkan centangnya di bagian Pengindeksan lalu simpan.</p><?php endif; ?>
  <form method="post" class="seoform">
    <?= mbi_csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="card">
      <h2>Global (berlaku di semua halaman)</h2>
      <div class="grid2">
        <div><?php mbi_f('g[site_name]', $g['site_name'], 'Nama situs', 'Dipakai di Open Graph dan skema.'); ?></div>
        <div><?php mbi_f('g[title_suffix]', $g['title_suffix'], 'Akhiran judul artikel', 'Ditambahkan ke judul artikel blog, mis. “ | Media Branding ID”.'); ?></div>
        <div style="grid-column:1/-1"><label for="f_dd">Deskripsi bawaan<span class="cnt" data-for="f_dd" data-max="160"></span></label><textarea id="f_dd" name="g[default_description]" rows="2"><?= h($g['default_description']) ?></textarea><p class="hint">Dipakai bila halaman atau artikel tidak punya deskripsi sendiri.</p></div>
        <div><?php mbi_f('g[default_og_image]', $g['default_og_image'], 'Gambar bagikan bawaan (URL)', 'Ukuran ideal 1200×630. Dipakai saat halaman tidak punya gambar sendiri.', 0, 'text'); ?></div>
        <div><?php mbi_f('g[locale]', $g['locale'], 'Locale', 'Contoh: id_ID'); ?></div>
        <div><?php mbi_f('g[twitter_handle]', $g['twitter_handle'], 'Akun X/Twitter (opsional)', 'Contoh: @mediabranding'); ?></div>
        <div><?php mbi_f('g[ga4_id]', $g['ga4_id'], 'Google Analytics 4 ID (opsional)', 'Format G-XXXXXXXXXX. Kosongkan bila tidak dipakai.'); ?></div>
        <div><?php mbi_f('g[gsc_verification]', $g['gsc_verification'], 'Verifikasi Google Search Console', 'Tempel kode atau seluruh tag meta dari GSC.'); ?></div>
        <div><?php mbi_f('g[bing_verification]', $g['bing_verification'], 'Verifikasi Bing Webmaster', 'Tempel kode atau seluruh tag meta.'); ?></div>
      </div>
      <h3>Profil bisnis (skema JSON-LD di homepage dan penulis artikel)</h3>
      <div class="grid2">
        <div><?php mbi_f('g[org_name]', $g['org_name'], 'Nama bisnis'); ?></div>
        <div><?php mbi_f('g[org_logo]', $g['org_logo'], 'Logo (URL)', 'Contoh: /icon-512.png'); ?></div>
        <div><?php mbi_f('g[org_founder]', $g['org_founder'], 'Nama pendiri / konsultan'); ?></div>
        <div><?php mbi_f('g[org_job]', $g['org_job'], 'Jabatan'); ?></div>
        <div><?php mbi_f('g[author_name]', $g['author_name'], 'Nama penulis artikel'); ?></div>
        <div><?php mbi_f('g[org_area]', $g['org_area'], 'Kode negara area layanan', 'Contoh: ID'); ?></div>
        <div style="grid-column:1/-1"><label for="f_sa">Profil sosial (satu URL per baris)</label><textarea id="f_sa" name="g[org_sameas]" rows="3"><?= h($g['org_sameas']) ?></textarea></div>
      </div>
      <h3>Pengindeksan</h3>
      <label style="font-weight:400"><input type="checkbox" name="g[noindex_all]" value="1"<?= $g['noindex_all'] ? ' checked' : '' ?>> <b>Blokir seluruh situs dari mesin pencari</b> (noindex semua halaman, sitemap kosong, robots Disallow /). Gunakan hanya saat masa pengembangan.</label>
      <label for="f_rx">Aturan robots.txt tambahan <small>(opsional; hanya baris Disallow, Allow, Crawl-delay)</small></label>
      <textarea id="f_rx" name="g[robots_extra]" rows="3" placeholder="Disallow: /uploads/privat/"><?= h($g['robots_extra']) ?></textarea>
      <p class="hint">Aturan bawaan sudah memblokir <code>/admin/</code> dan <code>/api/</code>. Sitemap otomatis di <a href="/sitemap.xml" target="_blank">/sitemap.xml</a>, robots di <a href="/robots.txt" target="_blank">/robots.txt</a>.</p>
    </div>
    <?php foreach (mbi_pages() as $k => $def): $pg = $s['pages'][$k]; if (!empty($def['auto'])): ?>
    <div class="card">
      <h2><?= h($def['label']) ?> <small class="mute" style="font-weight:400"><?= h($def['path']) ?></small></h2>
      <p class="hint" style="margin-top:0">Halaman baru terdeteksi otomatis. Judul, deskripsi, dan noindex dibaca dari file halamannya sendiri, jadi ubahnya di file itu.</p>
      <p style="margin:0 0 8px"><b>Judul terbaca:</b> <?= h($def['label']) ?><br><b>Deskripsi terbaca:</b> <?= $pg['description'] !== '' ? h($pg['description']) : '<span class="mute">(belum ada meta description)</span>' ?><br><b>noindex:</b> <?= $pg['noindex'] ? 'ya (tidak masuk sitemap)' : 'tidak' ?></p>
      <p style="margin:0"><label style="display:inline;font-weight:400"><input type="checkbox" name="p[<?= h($k) ?>][in_sitemap]" value="1"<?= $pg['in_sitemap'] ? ' checked' : '' ?>> Masukkan ke sitemap</label></p>
    </div>
    <?php continue; endif; ?>
    <div class="card" data-page="<?= h($k) ?>">
      <h2><?= h($def['label']) ?> <small class="mute" style="font-weight:400"><?= h($def['path']) ?></small></h2>
      <div class="grid2">
        <div><?php mbi_f("p[$k][title]", $pg['title'], 'Meta title', 'Ideal 30–60 karakter.', 60); ?></div>
        <div><?php mbi_f("p[$k][canonical]", $pg['canonical'], 'Canonical (opsional)', 'Kosongkan = alamat halaman ini sendiri.'); ?></div>
        <div style="grid-column:1/-1"><label for="p_<?= h($k) ?>_d">Meta description<span class="cnt" data-for="p_<?= h($k) ?>_d" data-max="160"></span></label><textarea id="p_<?= h($k) ?>_d" name="p[<?= h($k) ?>][description]" rows="2"><?= h($pg['description']) ?></textarea><p class="hint">Ideal 120–160 karakter.</p></div>
        <div><?php mbi_f("p[$k][og_title]", $pg['og_title'], 'Judul saat dibagikan (opsional)', 'Kosongkan = sama dengan meta title.'); ?></div>
        <div><?php mbi_f("p[$k][og_image]", $pg['og_image'], 'Gambar saat dibagikan (opsional)', 'URL atau /uploads/…; kosongkan = gambar bawaan.'); ?></div>
        <div style="grid-column:1/-1"><?php mbi_f("p[$k][og_description]", $pg['og_description'], 'Deskripsi saat dibagikan (opsional)'); ?></div>
      </div>
      <div class="serp" style="margin-top:14px" aria-label="Pratinjau Google"><div class="u"><?= h(mbi_base() . $def['path']) ?></div><div class="t" data-t></div><div class="d" data-d></div></div>
      <p style="margin:12px 0 0"><label style="display:inline;font-weight:400"><input type="checkbox" name="p[<?= h($k) ?>][in_sitemap]" value="1"<?= $pg['in_sitemap'] ? ' checked' : '' ?>> Masukkan ke sitemap</label>
      &nbsp;&nbsp;<label style="display:inline;font-weight:400"><input type="checkbox" name="p[<?= h($k) ?>][noindex]" value="1"<?= $pg['noindex'] ? ' checked' : '' ?>> noindex (sembunyikan dari Google)</label></p>
    </div>
    <?php endforeach; ?>
    <div class="actions"><button class="btn" type="submit">Simpan pengaturan SEO</button></div>
  </form>
<script>
(function(){
function $(s,r){return (r||document).querySelector(s)}
function upd(el){var t=$('#'+el.dataset.for);if(!t)return;var n=t.value.length,m=+el.dataset.max,lo=m===60?30:120;
 el.textContent=n+' / '+m;el.className='cnt '+(n>=lo&&n<=m?'good':(n>m?'warn2':''));}
Array.prototype.forEach.call(document.querySelectorAll('.cnt'),function(el){var t=$('#'+el.dataset.for);if(t){t.addEventListener('input',function(){upd(el);serp()});upd(el)}});
function serp(){Array.prototype.forEach.call(document.querySelectorAll('[data-page]'),function(c){
 var t=$('input[name$="[title]"]',c).value||'(tanpa judul)',d=$('textarea',c).value;
 $('[data-t]',c).textContent=t.length>60?t.slice(0,58)+'…':t;$('[data-d]',c).textContent=d.length>160?d.slice(0,158)+'…':d;});}
serp();
})();
</script>
<?php
}
