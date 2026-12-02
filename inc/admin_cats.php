<?php
// Modul admin: Kategori. Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }

function mbi_adm_cats_post() {
    $a = isset($_POST['action']) ? (string)$_POST['action'] : '';
    $cats = mbi_cats_get();
    if ($a === 'add' || $a === 'update') {
        $name = trim((string)(isset($_POST['name']) ? $_POST['name'] : ''));
        $desc = trim((string)(isset($_POST['description']) ? $_POST['description'] : ''));
        $name = mb_substr($name, 0, 60, 'UTF-8'); $desc = mb_substr($desc, 0, 300, 'UTF-8');
        if ($name === '') { mbi_flash('Nama kategori wajib diisi.', 'bad'); mbi_go('/admin/?m=cats'); }
        if ($a === 'add') {
            $slug = mbi_slugify(isset($_POST['slug']) && trim($_POST['slug']) !== '' ? $_POST['slug'] : $name);
            if ($slug === '' || in_array($slug, mbi_reserved_slugs(), true)) { mbi_flash('Slug tidak valid.', 'bad'); mbi_go('/admin/?m=cats'); }
            foreach ($cats as $c) if ($c['slug'] === $slug) { mbi_flash('Slug sudah dipakai kategori lain.', 'bad'); mbi_go('/admin/?m=cats'); }
            $cats[] = ['slug' => $slug, 'name' => $name, 'description' => $desc];
            $ok = mbi_cats_save($cats);
            mbi_flash($ok ? 'Kategori ditambahkan.' : 'Gagal menyimpan.', $ok ? 'ok' : 'bad');
        } else {
            $slug = (string)(isset($_POST['slug']) ? $_POST['slug'] : '');
            $hit = false;
            foreach ($cats as $i => $c) if ($c['slug'] === $slug) { $cats[$i]['name'] = $name; $cats[$i]['description'] = $desc; $hit = true; }
            if (!$hit) { mbi_flash('Kategori tidak ditemukan.', 'bad'); mbi_go('/admin/?m=cats'); }
            $ok = mbi_cats_save($cats);
            mbi_flash($ok ? 'Kategori diperbarui.' : 'Gagal menyimpan.', $ok ? 'ok' : 'bad');
        }
    } elseif ($a === 'delete') {
        $slug = (string)(isset($_POST['slug']) ? $_POST['slug'] : '');
        $new = array_values(array_filter($cats, function ($c) use ($slug) { return $c['slug'] !== $slug; }));
        if (count($new) === count($cats)) { mbi_flash('Kategori tidak ditemukan.', 'bad'); mbi_go('/admin/?m=cats'); }
        foreach (mbi_post_all() as $p) { if ($p['category'] === $slug) { $p['category'] = ''; mbi_post_save($p); } }
        $ok = mbi_cats_save($new);
        mbi_flash($ok ? 'Kategori dihapus. Artikel di dalamnya menjadi tanpa kategori.' : 'Gagal menyimpan.', $ok ? 'ok' : 'bad');
    }
    mbi_go('/admin/?m=cats');
}
function mbi_adm_cats_view() {
    $cats = mbi_cats_get();
    $count = [];
    foreach (mbi_post_all() as $p) { $count[$p['category']] = (isset($count[$p['category']]) ? $count[$p['category']] : 0) + 1; }
    ?>
  <div class="card">
    <h2>Tambah kategori blog</h2>
    <form method="post" class="grid2">
      <?= mbi_csrf_field() ?><input type="hidden" name="action" value="add">
      <div><label for="cn">Nama</label><input id="cn" type="text" name="name" maxlength="60" required></div>
      <div><label for="cs">Slug <small>(opsional, otomatis dari nama)</small></label><input id="cs" type="text" name="slug" maxlength="80" placeholder="digital-branding"></div>
      <div style="grid-column:1/-1"><label for="cd">Deskripsi <small>(untuk meta description halaman kategori)</small></label><textarea id="cd" name="description" maxlength="300" rows="2"></textarea></div>
      <div style="grid-column:1/-1"><button class="btn" type="submit">Tambah</button></div>
    </form>
  </div>
  <div class="card">
    <h2>Daftar kategori blog</h2>
    <?php if (!$cats): ?><p class="mute">Belum ada kategori.</p><?php else: ?>
    <?php foreach ($cats as $c): ?>
      <form method="post" class="grid2" style="border-top:1px solid var(--line);padding-bottom:14px">
        <?= mbi_csrf_field() ?><input type="hidden" name="slug" value="<?= h($c['slug']) ?>">
        <div><label>Nama</label><input type="text" name="name" value="<?= h($c['name']) ?>" maxlength="60" required></div>
        <div><label>Slug</label><input type="text" value="<?= h($c['slug']) ?>" disabled><p class="hint">/blog/kategori/<?= h($c['slug']) ?>/ · <?= (int)(isset($count[$c['slug']]) ? $count[$c['slug']] : 0) ?> artikel</p></div>
        <div style="grid-column:1/-1"><label>Deskripsi</label><textarea name="description" rows="2" maxlength="300"><?= h($c['description']) ?></textarea></div>
        <div style="grid-column:1/-1" class="actions">
          <button class="btn s" type="submit" name="action" value="update">Simpan</button>
          <button class="btn d" type="submit" name="action" value="delete" onclick="return confirm('Hapus kategori ini? Artikel di dalamnya menjadi tanpa kategori.')">Hapus</button>
        </div>
      </form>
    <?php endforeach; endif; ?>
  </div>
<?php
}
