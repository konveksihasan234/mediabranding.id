<?php
// Modul admin: Artikel (daftar, editor visual, upload, pratinjau). Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }

function mbi_state_label($st) { return ['draft' => 'Draf', 'scheduled' => 'Terjadwal', 'published' => 'Terbit'][$st]; }
function mbi_parse_local_dt($v) {
    $v = trim((string)$v);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v)) return '';
    $t = strtotime(str_replace('T', ' ', $v) . ':00');
    return $t ? date('c', $t) : '';
}

/* ---- Upload gambar (JSON) ---- */
function mbi_adm_upload_post() {
    header('Content-Type: application/json; charset=utf-8');
    $r = isset($_FILES['file']) ? mbi_handle_upload($_FILES['file']) : ['ok' => false, 'error' => 'Tidak ada file.'];
    echo json_encode($r); exit;
}
/* ---- Pratinjau ---- */
function mbi_adm_preview_pre() {
    $p = mbi_post_get(isset($_GET['id']) ? $_GET['id'] : '');
    if (!$p) { http_response_code(404); echo 'Artikel tidak ditemukan.'; exit; }
    header_remove('Content-Security-Policy');
    header("Content-Security-Policy: default-src 'self'; style-src 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'unsafe-inline'; img-src 'self' data: https:; form-action 'self'; frame-ancestors 'none'");
    mbi_render_post($p, true);
    exit;
}

/* ---- Hapus / simpan ---- */
function mbi_adm_posts_post() {
    if ((isset($_POST['action']) ? $_POST['action'] : '') === 'delete') {
        $ok = mbi_post_delete(isset($_POST['id']) ? $_POST['id'] : '');
        mbi_flash($ok ? 'Artikel dihapus.' : 'Artikel tidak ditemukan.', $ok ? 'ok' : 'bad');
    }
    mbi_go('/admin/?m=posts');
}
function mbi_adm_post_post() {
    $id = preg_replace('/[^a-f0-9]/', '', (string)(isset($_POST['id']) ? $_POST['id'] : ''));
    $old = $id !== '' ? mbi_post_get($id) : null;
    if ($id !== '' && !$old) { mbi_flash('Artikel tidak ditemukan.', 'bad'); mbi_go('/admin/?m=posts'); }
    if ($id === '') $id = bin2hex(random_bytes(6));
    $p = $old ? $old : array_replace(mbi_post_defaults(), ['id' => $id, 'created_at' => date('c')]);
    $t = function ($k, $max) { return mb_substr(trim(preg_replace('/\s+/u', ' ', (string)(isset($_POST[$k]) ? $_POST[$k] : ''))), 0, $max, 'UTF-8'); };
    $p['title'] = $t('title', 200);
    $p['excerpt'] = $t('excerpt', 400);
    $p['meta_title'] = $t('meta_title', 120);
    $p['meta_description'] = $t('meta_description', 320);
    $p['focus_keyword'] = $t('focus_keyword', 80);
    $p['cover_alt'] = $t('cover_alt', 200);
    $url = function ($k) use ($t) { $v = $t($k, 500); return $v !== '' && mbi_url_ok($v, true) && !preg_match('#^(mailto|tel):#i', $v) ? $v : ''; };
    $p['cover'] = $url('cover');
    $p['og_image'] = $url('og_image');
    $can = $t('canonical', 500); $p['canonical'] = preg_match('#^https?://#i', $can) ? $can : '';
    $p['noindex'] = !empty($_POST['noindex']) ? 1 : 0;
    $cat = $t('category', 80); $p['category'] = ($cat !== '' && mbi_cat_find($cat)) ? $cat : '';
    $p['content'] = mbi_sanitize_html(isset($_POST['content']) ? $_POST['content'] : '');
    $slugIn = $t('slug', 80);
    $p['slug'] = mbi_unique_post_slug($slugIn !== '' ? $slugIn : ($p['title'] !== '' ? $p['title'] : 'artikel'), $id);
    $do = isset($_POST['do']) && $_POST['do'] === 'publish' ? 'publish' : 'draft';
    $msg = '';
    $when = mbi_parse_local_dt(isset($_POST['publish_at']) ? $_POST['publish_at'] : '');
    if ($do === 'publish' && ($p['title'] === '' || mbi_text_of($p['content']) === '')) {
        $do = 'draft'; $msg = ' Belum diterbitkan: judul dan isi artikel wajib diisi.';
    }
    if ($do === 'publish') {
        $p['status'] = 'published';
        if ($when !== '') $p['publish_at'] = $when;
        elseif ($p['publish_at'] === '' || $old === null || $old['status'] !== 'published') $p['publish_at'] = date('c');
    } else {
        $p['status'] = 'draft';
        $p['publish_at'] = $when;
    }
    if ($p['title'] === '') $p['title'] = 'Tanpa judul';
    $p['updated_at'] = date('c');
    if (!mbi_post_save($p)) { mbi_flash('Gagal menyimpan. Periksa izin folder data.', 'bad'); mbi_go('/admin/?m=post' . ($old ? '&id=' . $id : '')); }
    $st = mbi_post_state($p);
    $label = $st === 'published' ? 'Artikel terbit.' : ($st === 'scheduled' ? 'Artikel dijadwalkan terbit ' . mbi_fmt($p['publish_at']) . ' WIB.' : 'Draf disimpan.');
    mbi_flash($label . $msg, $msg === '' ? 'ok' : 'bad');
    mbi_go('/admin/?m=post&id=' . $id);
}

/* ---- Daftar ---- */
function mbi_adm_posts_view() {
    $filter = isset($_GET['s']) && in_array($_GET['s'], ['draft', 'scheduled', 'published'], true) ? $_GET['s'] : '';
    $all = mbi_post_all(); $cnt = ['draft' => 0, 'scheduled' => 0, 'published' => 0];
    foreach ($all as $p) $cnt[mbi_post_state($p)]++;
    $rows = array_values(array_filter($all, function ($p) use ($filter) { return $filter === '' || mbi_post_state($p) === $filter; }));
    ?>
  <div class="card">
    <div class="row">
      <a class="btn" href="/admin/?m=post">+ Artikel baru</a>
      <span class="mute">Semua <?= count($all) ?> · Terbit <?= $cnt['published'] ?> · Terjadwal <?= $cnt['scheduled'] ?> · Draf <?= $cnt['draft'] ?></span>
      <span style="flex:1"></span>
      <?php foreach ([''=>'Semua','published'=>'Terbit','scheduled'=>'Terjadwal','draft'=>'Draf'] as $k => $l): ?>
        <a class="btn s <?= $filter === $k ? '' : 'o' ?>" href="/admin/?m=posts<?= $k !== '' ? '&s=' . $k : '' ?>"><?= h($l) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if (!$rows): ?><p class="mute">Belum ada artikel<?= $filter ? ' dengan status ini' : '' ?>. Klik “Artikel baru” untuk mulai menulis.</p><?php else: ?>
    <table>
      <thead><tr><th>Judul</th><th>Status</th><th class="src">Kategori</th><th>Tanggal (WIB)</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $p): $st = mbi_post_state($p); $c = $p['category'] !== '' ? mbi_cat_find($p['category']) : null; ?>
        <tr>
          <td><a href="/admin/?m=post&id=<?= h($p['id']) ?>"><b><?= h($p['title']) ?></b></a><br><span class="mute" style="font-size:12.5px">/blog/<?= h($p['slug']) ?>/</span></td>
          <td><span class="badge b-<?= $st ?>"><?= h(mbi_state_label($st)) ?></span></td>
          <td class="src mute"><?= h($c ? $c['name'] : '—') ?></td>
          <td><?= h(mbi_fmt(date('c', mbi_post_ts($p)))) ?></td>
          <td class="right">
            <?php if ($st === 'published'): ?><a class="btn o s" href="/blog/<?= h($p['slug']) ?>/" target="_blank" rel="noopener">Lihat</a><?php else: ?><a class="btn o s" href="/admin/?m=preview&id=<?= h($p['id']) ?>" target="_blank" rel="noopener">Pratinjau</a><?php endif; ?>
            <form method="post" class="inl" onsubmit="return confirm('Hapus artikel ini? Tidak bisa dibatalkan.')"><?= mbi_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= h($p['id']) ?>"><button class="btn d" type="submit">Hapus</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
<?php
}

/* ---- Editor ---- */
function mbi_adm_post_view() {
    global $csrf;
    $id = preg_replace('/[^a-f0-9]/', '', (string)(isset($_GET['id']) ? $_GET['id'] : ''));
    $p = $id !== '' ? mbi_post_get($id) : null;
    if ($id !== '' && !$p) { echo '<div class="card">Artikel tidak ditemukan. <a href="/admin/?m=posts">Kembali</a></div>'; return; }
    $new = $p === null;
    if ($new) $p = mbi_post_defaults();
    $g = mbi_seo_get()['global'];
    $cats = mbi_cats_get();
    $st = $new ? 'draft' : mbi_post_state($p);
    $pubLocal = $p['publish_at'] !== '' ? date('Y-m-d\TH:i', strtotime($p['publish_at'])) : '';
    ?>
  <form method="post" id="pf" class="edit" data-suffix="<?= h($g['title_suffix']) ?>" data-base="<?= h(mbi_base()) ?>" data-csrf="<?= h($csrf) ?>">
    <?= mbi_csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($p['id']) ?>">
    <div>
      <div class="card">
        <?php if (!$new): ?><p style="margin:0 0 6px"><span class="badge b-<?= $st ?>"><?= h(mbi_state_label($st)) ?></span>
          <?php if ($st === 'published'): ?> <a href="/blog/<?= h($p['slug']) ?>/" target="_blank" rel="noopener">Lihat artikel ↗</a><?php endif; ?></p><?php endif; ?>
        <label for="title" style="margin-top:0">Judul</label><input id="title" type="text" name="title" value="<?= h($p['title']) ?>" maxlength="200" required placeholder="Judul artikel">
        <label for="slug">Slug <small>(alamat: <?= h(mbi_base()) ?>/blog/<span id="slugshow"><?= h($p['slug']) ?></span>/)</small></label><input id="slug" type="text" name="slug" value="<?= h($p['slug']) ?>" maxlength="80" placeholder="otomatis dari judul">
        <label>Isi artikel</label>
        <div class="tb" role="toolbar" aria-label="Format teks">
          <button type="button" data-c="h2" title="Judul bagian (H2)">H2</button><button type="button" data-c="h3" title="Sub-judul (H3)">H3</button><button type="button" data-c="p" title="Paragraf">¶</button>
          <button type="button" data-c="bold" title="Tebal"><b>B</b></button><button type="button" data-c="italic" title="Miring"><i>I</i></button>
          <button type="button" data-c="ul" title="Daftar poin">• Daftar</button><button type="button" data-c="ol" title="Daftar nomor">1. Daftar</button>
          <button type="button" data-c="quote" title="Kutipan">❝</button><button type="button" data-c="link" title="Tautan">Link</button><button type="button" data-c="unlink" title="Hapus tautan">Unlink</button>
          <button type="button" data-c="img" title="Sisipkan gambar">Gambar</button><button type="button" data-c="hr" title="Garis pemisah">—</button><button type="button" data-c="clear" title="Hapus format">Tx</button>
        </div>
        <div id="ed" class="ed" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Isi artikel" data-ph="Mulai menulis di sini…"><?= $p['content'] ?></div>
        <textarea name="content" id="content" hidden></textarea>
        <p class="hint" id="wc">0 kata</p>
        <input type="file" id="imgfile" accept="image/jpeg,image/png,image/webp" hidden>
      </div>
      <div class="card">
        <h2>Pengaturan SEO artikel</h2>
        <label for="meta_title">Meta title<span class="cnt" id="c_mt"></span></label><input id="meta_title" type="text" name="meta_title" value="<?= h($p['meta_title']) ?>" placeholder="Kosong = judul + akhiran situs">
        <label for="meta_description">Meta description<span class="cnt" id="c_md"></span></label><textarea id="meta_description" name="meta_description" rows="3" placeholder="Kosong = otomatis dari ringkasan"><?= h($p['meta_description']) ?></textarea>
        <label for="focus_keyword">Kata kunci utama</label><input id="focus_keyword" type="text" name="focus_keyword" value="<?= h($p['focus_keyword']) ?>" placeholder="mis. jasa digital branding">
        <p class="hint">Hanya untuk checklist di samping, tidak ditampilkan ke publik.</p>
        <div class="serp" style="margin-top:14px" aria-label="Pratinjau Google"><div class="u" id="s_u"></div><div class="t" id="s_t"></div><div class="d" id="s_d"></div></div>
        <div class="grid2">
          <div><label for="og_image">Gambar saat dibagikan <small>(kosong = gambar sampul)</small></label><input id="og_image" type="text" name="og_image" value="<?= h($p['og_image']) ?>" placeholder="/uploads/…"></div>
          <div><label for="canonical">Canonical <small>(opsional)</small></label><input id="canonical" type="text" name="canonical" value="<?= h($p['canonical']) ?>" placeholder="https://…"></div>
        </div>
        <p style="margin:14px 0 0"><label style="display:inline;font-weight:400"><input type="checkbox" name="noindex" value="1"<?= $p['noindex'] ? ' checked' : '' ?>> noindex (jangan tampil di Google; juga keluar dari sitemap)</label></p>
      </div>
    </div>
    <div class="sticky">
      <div class="card">
        <h2>Terbitkan</h2>
        <label for="publish_at" style="margin-top:0">Tanggal terbit (WIB) <small>(kosong = sekarang; tanggal masa depan = terjadwal)</small></label>
        <input id="publish_at" type="datetime-local" name="publish_at" value="<?= h($pubLocal) ?>">
        <div class="actions">
          <button class="btn o" type="submit" name="do" value="draft">Simpan draf</button>
          <button class="btn g" type="submit" name="do" value="publish" id="pubbtn"><?= $st === 'published' ? 'Perbarui' : 'Terbitkan' ?></button>
          <?php if (!$new): ?><a class="btn o" href="/admin/?m=preview&id=<?= h($p['id']) ?>" target="_blank" rel="noopener">Pratinjau</a><?php endif; ?>
        </div>
        <?php if (!$new): ?><p class="hint">Pratinjau memakai versi yang terakhir disimpan.</p><?php endif; ?>
      </div>
      <div class="card">
        <label for="category" style="margin-top:0">Kategori</label>
        <select id="category" name="category"><option value="">— Tanpa kategori —</option>
          <?php foreach ($cats as $c): ?><option value="<?= h($c['slug']) ?>"<?= $p['category'] === $c['slug'] ? ' selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select>
        <?php if (!$cats): ?><p class="hint">Belum ada kategori. <a href="/admin/?m=cats">Buat kategori</a>.</p><?php endif; ?>
        <label for="excerpt">Ringkasan <small>(tampil di daftar blog)</small></label><textarea id="excerpt" name="excerpt" rows="3" maxlength="400"><?= h($p['excerpt']) ?></textarea>
        <label for="cover">Gambar sampul</label>
        <input id="cover" type="text" name="cover" value="<?= h($p['cover']) ?>" placeholder="/uploads/… atau https://…">
        <p style="margin:8px 0 0"><button class="btn o s" type="button" id="coverbtn">Unggah gambar</button> <button class="btn o s" type="button" id="coverclr">Hapus</button></p>
        <img id="coverprev" class="cover-prev" alt="" src="<?= h($p['cover']) ?>"<?= $p['cover'] === '' ? ' hidden' : '' ?>>
        <label for="cover_alt">Teks alternatif gambar sampul</label><input id="cover_alt" type="text" name="cover_alt" value="<?= h($p['cover_alt']) ?>" maxlength="200">
        <p class="hint">JPG/PNG/WebP, maks 8 MB. Otomatis diperkecil ke lebar 1600 px.</p>
      </div>
      <div class="card">
        <h2>Checklist SEO <span class="score" id="score" style="float:right">0</span></h2>
        <ul class="chk" id="chk"></ul>
      </div>
    </div>
  </form>
<script>
(function(){
var f=document.getElementById('pf'),ed=document.getElementById('ed'),ct=document.getElementById('content');
function $(i){return document.getElementById(i)}
var suffix=f.dataset.suffix,base=f.dataset.base,saved=null,dirty=false;
function slugify(s){return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,80)}
var slugTouched=<?= $new ? 'false' : 'true' ?>;
$('slug').addEventListener('input',function(){slugTouched=true;upd()});
$('title').addEventListener('input',function(){if(!slugTouched)$('slug').value=slugify($('title').value);upd()});
/* toolbar */
function keep(){var s=getSelection();if(s.rangeCount&&ed.contains(s.anchorNode))saved=s.getRangeAt(0).cloneRange()}
function restore(){ed.focus();if(saved){var s=getSelection();s.removeAllRanges();s.addRange(saved)}}
['mouseup','keyup','blur'].forEach(function(e){ed.addEventListener(e,keep)});
function cmd(c){restore();
 if(c==='h2'||c==='h3'||c==='p')document.execCommand('formatBlock',false,c==='p'?'p':c);
 else if(c==='bold')document.execCommand('bold');else if(c==='italic')document.execCommand('italic');
 else if(c==='ul')document.execCommand('insertUnorderedList');else if(c==='ol')document.execCommand('insertOrderedList');
 else if(c==='quote')document.execCommand('formatBlock',false,'blockquote');
 else if(c==='hr')document.execCommand('insertHorizontalRule');else if(c==='unlink')document.execCommand('unlink');
 else if(c==='clear'){document.execCommand('removeFormat');document.execCommand('formatBlock',false,'p')}
 else if(c==='link'){var u=prompt('Alamat tautan (https://… atau /blog/…)');if(u&&/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(u))document.execCommand('createLink',false,u)}
 else if(c==='img'){keep();$('imgfile').dataset.mode='inline';$('imgfile').click();return}
 keep();upd()}
Array.prototype.forEach.call(document.querySelectorAll('.tb button'),function(b){b.addEventListener('mousedown',function(e){e.preventDefault()});b.addEventListener('click',function(){cmd(b.dataset.c)})});
ed.addEventListener('paste',function(e){e.preventDefault();var t=(e.clipboardData||window.clipboardData).getData('text/plain');document.execCommand('insertText',false,t)});
ed.addEventListener('input',function(){dirty=true;upd()});
/* upload */
function up(file,done){var fd=new FormData();fd.append('file',file);fd.append('csrf',f.dataset.csrf);
 fetch('/admin/?m=upload',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(j.ok)done(j);else alert(j.error||'Upload gagal')}).catch(function(){alert('Upload gagal. Coba lagi.')})}
$('imgfile').addEventListener('change',function(){var fl=this.files[0],mode=this.dataset.mode;this.value='';if(!fl)return;
 up(fl,function(j){if(mode==='cover'){$('cover').value=j.url;cov()}else{var alt=prompt('Teks alternatif gambar (deskripsi singkat, penting untuk SEO):','')||'';restore();document.execCommand('insertHTML',false,'<img src="'+j.url+'" alt="'+alt.replace(/"/g,'&quot;')+'">');keep();dirty=true;upd()}})});
$('coverbtn').addEventListener('click',function(){$('imgfile').dataset.mode='cover';$('imgfile').click()});
$('coverclr').addEventListener('click',function(){$('cover').value='';cov()});
function cov(){var v=$('cover').value.trim(),im=$('coverprev');if(v){im.src=v;im.hidden=false}else{im.hidden=true}upd()}
$('cover').addEventListener('input',cov);
/* SEO */
function txt(){return ed.innerText.replace(/\s+/g,' ').trim()}
function cl(el,n,lo,hi){el.textContent=n+' karakter';el.className='cnt '+(n>=lo&&n<=hi?'good':(n>0?'warn2':''))}
function upd(){
 var title=$('title').value.trim(),mt=$('meta_title').value.trim(),md=$('meta_description').value.trim(),ex=$('excerpt').value.trim(),t=txt(),
  slug=$('slug').value.trim()||slugify(title),kw=$('focus_keyword').value.trim().toLowerCase(),words=t?t.split(' ').length:0;
 var eff=mt||(title+suffix),effd=md||ex||t.slice(0,160);
 $('slugshow').textContent=slug;$('wc').textContent=words+' kata · ±'+Math.max(1,Math.ceil(words/200))+' menit baca';
 cl($('c_mt'),mt.length,30,60);cl($('c_md'),md.length,120,160);
 $('s_u').textContent=base+'/blog/'+slug+'/';$('s_t').textContent=eff.length>60?eff.slice(0,58)+'…':eff;$('s_d').textContent=effd.length>160?effd.slice(0,158)+'…':effd;
 var h2=ed.querySelectorAll('h2').length,imgs=ed.querySelectorAll('img'),noalt=0;Array.prototype.forEach.call(imgs,function(i){if(!i.getAttribute('alt'))noalt++});
 var intl=ed.querySelectorAll('a[href^="/"],a[href*="mediabranding.id"]').length,first=t.split(' ').slice(0,100).join(' ').toLowerCase();
 var hs=Array.prototype.map.call(ed.querySelectorAll('h2,h3'),function(e){return e.textContent.toLowerCase()}).join(' | ');
 var L=[];function a(s,l){L.push([s,l])}
 a(title.length>=20&&title.length<=70?2:(title?1:0),'Judul 20–70 karakter ('+title.length+')');
 a(eff.length>=30&&eff.length<=60?2:(eff.length<=70&&eff.length>0?1:0),'Meta title 30–60 karakter ('+eff.length+')');
 a(effd.length>=120&&effd.length<=160?2:(effd.length>=70&&effd.length<=175?1:0),'Meta description 120–160 karakter ('+effd.length+')');
 a(slug&&slug.length<=60?2:(slug?1:0),'Slug ringkas (≤ 60 karakter)');
 a(words>=800?2:(words>=300?1:0),'Panjang isi: '+words+' kata (target ≥ 800, minimal 300)');
 a(h2>=2?2:(h2===1?1:0),'Sub-judul H2: '+h2+' (target ≥ 2)');
 a(intl>=1?2:0,'Ada tautan internal ke halaman lain di situs');
 a(imgs.length>=1||$('cover').value.trim()?2:0,'Ada gambar sampul atau gambar di isi');
 a($('cover').value.trim()&&$('cover_alt').value.trim()?2:($('cover').value.trim()?1:0),'Gambar sampul punya teks alternatif');
 a(imgs.length===0?2:(noalt===0?2:0),'Semua gambar di isi punya teks alternatif'+(noalt?' ('+noalt+' belum)':''));
 a($('category').value?2:1,'Kategori dipilih');
 if(kw){a(title.toLowerCase().indexOf(kw)>-1?2:0,'Kata kunci ada di judul');a(effd.toLowerCase().indexOf(kw)>-1?2:0,'Kata kunci ada di meta description');
  a(first.indexOf(kw)>-1?2:0,'Kata kunci ada di 100 kata pertama');a(slug.indexOf(slugify(kw))>-1&&slugify(kw)?2:0,'Kata kunci ada di slug');a(hs.indexOf(kw)>-1?2:0,'Kata kunci ada di sub-judul')}
 else a(0,'Isi kata kunci utama untuk cek lebih lengkap');
 var ul=$('chk'),sc=0;ul.innerHTML='';L.forEach(function(x){var li=document.createElement('li');li.className=x[0]===2?'ok2':(x[0]===1?'mid':'no');li.textContent=x[1];ul.appendChild(li);sc+=x[0]});
 $('score').textContent=Math.round(sc/(L.length*2)*100)}
['meta_title','meta_description','excerpt','focus_keyword','cover_alt','category'].forEach(function(i){$(i).addEventListener('input',upd);$(i).addEventListener('change',upd)});
f.addEventListener('submit',function(){ct.value=ed.innerHTML;dirty=false});
window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue=''}});
['title','slug','meta_title','meta_description','excerpt','publish_at'].forEach(function(i){$(i).addEventListener('input',function(){dirty=true})});
cov();upd();
})();
</script>
<?php
}
