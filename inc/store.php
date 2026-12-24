<?php
// Penyimpanan: pengaturan SEO, artikel, kategori, sanitizer HTML, upload gambar.
// Kompatibel PHP 7.4+. Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }

function mbi_root() { return dirname(__DIR__); }
function mbi_base() { $e = getenv('MBI_BASE'); return rtrim($e ? $e : 'https://mediabranding.id', '/'); }
function mbi_abs($u) {
    $u = (string)$u;
    if ($u === '') return '';
    if (preg_match('#^https?://#i', $u)) return $u;
    return mbi_base() . '/' . ltrim($u, '/');
}

/* ---------- JSON atomik ---------- */
function mbi_json_read($file, $default) {
    if (!is_file($file)) return $default;
    $d = json_decode((string)@file_get_contents($file), true);
    return is_array($d) ? $d : $default;
}
function mbi_json_write($file, $data) {
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false || @file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    @chmod($tmp, 0600);
    if (!@rename($tmp, $file)) { @unlink($tmp); return false; }
    return true;
}

/* ---------- Pengaturan SEO ---------- */
function mbi_pages_base() {
    return [
        'home'  => ['label' => 'Homepage', 'path' => '/', 'tpl' => 'home.html'],
        'guide' => ['label' => 'Panduan 7 Bab (Free Guide)', 'path' => '/panduan-digital-branding-7bab/', 'tpl' => 'guide.html'],
        'konsultasi' => ['label' => 'Konsultasi Digital Branding', 'path' => '/konsultan-digital-branding-marketing/', 'tpl' => 'consult.html'],
        'blog'  => ['label' => 'Blog (halaman daftar artikel)', 'path' => '/blog/', 'tpl' => null],
        'checkup' => ['label' => 'Business Digital Checkup (privat, tautan langsung)', 'path' => '/checkup-bisnis-digital-9c4f/', 'tpl' => 'checkup.html'],
    ];
}
/* Halaman baru otomatis: setiap folder di root situs yang berisi index.html / index.htm / index.php
   dan belum terdaftar akan muncul di Admin → SEO dan masuk sitemap (kecuali bertanda noindex). */
function mbi_auto_pages() {
    static $c = null;
    if ($c !== null) return $c;
    $c = [];
    $skip = ['admin', 'api', 'inc', 'tpl', 'tools', 'uploads', 'blog', 'cgi-bin', 'assets', 'css', 'js', 'img', 'images', 'fonts', 'node_modules', 'vendor'];
    $known = [];
    foreach (mbi_pages_base() as $d) $known[] = trim($d['path'], '/');
    foreach ((array)glob(mbi_root() . '/*', GLOB_ONLYDIR) as $dir) {
        $slug = basename($dir);
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) || in_array($slug, $skip, true) || in_array($slug, $known, true)) continue;
        $file = '';
        foreach (['index.html', 'index.htm', 'index.php'] as $n) { if (is_file($dir . '/' . $n)) { $file = $dir . '/' . $n; break; } }
        if ($file === '') continue;
        $label = ucwords(str_replace('-', ' ', $slug)); $desc = ''; $noindex = 0;
        if (substr($file, -4) !== '.php') {
            $html = (string)@file_get_contents($file, false, null, 0, 65536);
            if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) { $t = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8')); if ($t !== '') $label = $t; }
            if (preg_match('#<meta[^>]+name=["\']description["\'][^>]*>#i', $html, $m) && preg_match('#content=["\']([^"\']*)["\']#i', $m[0], $mm)) $desc = trim(html_entity_decode($mm[1], ENT_QUOTES, 'UTF-8'));
            if (preg_match('#<meta[^>]+name=["\']robots["\'][^>]*>#i', $html, $m) && stripos($m[0], 'noindex') !== false) $noindex = 1;
        }
        $c['auto-' . $slug] = ['label' => $label, 'path' => '/' . $slug . '/', 'tpl' => null, 'auto' => true, 'file' => $file, 'detected_description' => $desc, 'detected_noindex' => $noindex];
    }
    return $c;
}
function mbi_pages() { return array_merge(mbi_pages_base(), mbi_auto_pages()); }
function mbi_seo_defaults() {
    $desc = 'Konsultan digital branding untuk owner bisnis: cek, perbaiki, dan jalankan agar bisnis mudah ditemukan di Google, media sosial, dan AI, lalu dipilih pembeli.';
    $img = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEge_aKX-yp3v9yvEpkUwlohn3_2S9bC_psBv_i8L6YU6_Q5EqthIufGgpWsCerRfNMKb0axwUE5B_mKbW65XTImq6DrKAmKZSkL8_JCLEaaFRXanjAIQK3siW8TvAnfcwUiHW4mIjoQyXmW5Oe-9vAvhydomGRZJj3GHsAPbu44PJgZOLbz672mGgSbejcB/w1600/panduang%20branding%20digital%20mediabranding.id.JPG';
    $page = ['title' => '', 'description' => '', 'og_title' => '', 'og_description' => '', 'og_image' => '', 'canonical' => '', 'noindex' => 0, 'in_sitemap' => 1];
    return [
        'global' => [
            'site_name' => 'Media Branding ID',
            'title_suffix' => ' | Media Branding ID',
            'default_description' => $desc,
            'default_og_image' => $img,
            'locale' => 'id_ID',
            'twitter_handle' => '',
            'gsc_verification' => '',
            'bing_verification' => '',
            'ga4_id' => '',
            'noindex_all' => 0,
            'robots_extra' => '',
            'org_name' => 'Media Branding ID',
            'org_logo' => '/icon-512.png',
            'org_founder' => 'Alifannuur Al Azhar',
            'org_job' => 'Konsultan Digital Branding',
            'org_sameas' => 'https://www.instagram.com/mediabranding.id/',
            'org_area' => 'ID',
            'author_name' => 'Alifannuur Al Azhar',
        ],
        'pages' => [
            'home' => array_replace($page, ['title' => 'mediabranding.id: Digital Branding untuk Owner Bisnis', 'description' => $desc]),
            'guide' => array_replace($page, [
                'title' => 'Panduan Digital Branding untuk Owner Bisnis | Media Branding ID',
                'description' => 'Panduan 8 bab (Bab 0 sampai 7) agar bisnis Anda lebih mudah ditemukan, dipahami, dan dipercaya di Google, media sosial, dan AI. Tanpa harus jadi ahli teknis.',
                'og_title' => 'Produk laku, tapi penjualan stagnan? Cek aset digital bisnis Anda',
                'og_description' => 'Panduan praktis 8 bab untuk membangun kehadiran digital yang mudah ditemukan, dipahami, dan dipercaya.',
            ]),
            'konsultasi' => array_replace($page, [
                'title' => 'Konsultan Digital Branding & Marketing | Alif Al Azhar',
                'description' => 'Konsultasi digital branding dan marketing untuk pemilik bisnis bersama Alif Al Azhar: online Rp300.000 atau offline Rp650.000, bayar setelah sesi.',
            ]),
            'checkup' => array_replace($page, [
                'title' => 'Business Digital Checkup | Media Branding ID',
                'description' => 'Checkup 42 poin untuk menilai aset digital bisnis Anda.',
                'noindex' => 1, 'in_sitemap' => 0,
            ]),
            'blog' => array_replace($page, [
                'title' => 'Blog Digital Branding untuk Owner Bisnis | Media Branding ID',
                'description' => 'Artikel praktis seputar digital branding, SEO, dan marketing agar bisnis Anda lebih mudah ditemukan dan dipilih pembeli.',
            ]),
        ],
    ];
}
function mbi_seo_file() { return mbi_dir() . '/seo.json'; }
function mbi_seo_get() {
    static $c = null;
    if ($c !== null) return $c;
    $def = mbi_seo_defaults();
    $s = mbi_json_read(mbi_seo_file(), []);
    $out = ['global' => array_replace($def['global'], isset($s['global']) && is_array($s['global']) ? $s['global'] : []), 'pages' => []];
    foreach ($def['pages'] as $k => $d) {
        $out['pages'][$k] = array_replace($d, isset($s['pages'][$k]) && is_array($s['pages'][$k]) ? $s['pages'][$k] : []);
    }
    foreach (mbi_auto_pages() as $k => $d) { // halaman otomatis: judul dan noindex dibaca dari file halaman
        $keep = isset($s['pages'][$k]['in_sitemap']) ? (int)!empty($s['pages'][$k]['in_sitemap']) : 1;
        $out['pages'][$k] = array_replace($def['pages']['home'], ['title' => $d['label'], 'description' => $d['detected_description'], 'noindex' => $d['detected_noindex'], 'in_sitemap' => $keep]);
    }
    return $c = $out;
}
function mbi_seo_save($s) { return mbi_json_write(mbi_seo_file(), $s); }

/* ---------- Kategori ---------- */
function mbi_cats_file() { return mbi_dir() . '/categories.json'; }
function mbi_cats_get() {
    $c = mbi_json_read(mbi_cats_file(), []);
    $out = [];
    foreach ($c as $x) { if (is_array($x) && !empty($x['slug']) && isset($x['name'])) $out[] = ['slug' => $x['slug'], 'name' => $x['name'], 'description' => isset($x['description']) ? $x['description'] : '']; }
    return $out;
}
function mbi_cats_save($c) { return mbi_json_write(mbi_cats_file(), array_values($c)); }
function mbi_cat_find($slug) { foreach (mbi_cats_get() as $c) { if ($c['slug'] === $slug) return $c; } return null; }

/* ---------- Slug ---------- */
function mbi_slugify($s) {
    $s = strtolower(trim((string)$s));
    if (function_exists('iconv')) { $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s); if ($t !== false && $t !== '') $s = strtolower($t); }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim((string)$s, '-');
    return substr($s, 0, 80);
}
function mbi_reserved_slugs() { return ['kategori', 'page', 'feed', 'admin', 'api']; }
function mbi_unique_post_slug($slug, $exceptId = '') {
    $slug = mbi_slugify($slug);
    if ($slug === '') $slug = 'artikel';
    $base = $slug; $i = 2;
    while (in_array($slug, mbi_reserved_slugs(), true) || mbi_slug_taken($slug, $exceptId)) { $slug = $base . '-' . $i; $i++; }
    return $slug;
}
function mbi_slug_taken($slug, $exceptId) {
    foreach (mbi_post_all() as $p) { if ($p['slug'] === $slug && $p['id'] !== $exceptId) return true; }
    return false;
}

/* ---------- Artikel ---------- */
function mbi_posts_dir() { $d = mbi_dir() . '/posts'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
function mbi_post_defaults() {
    return ['id' => '', 'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '', 'cover' => '', 'cover_alt' => '', 'category' => '',
        'status' => 'draft', 'publish_at' => '', 'created_at' => '', 'updated_at' => '',
        'meta_title' => '', 'meta_description' => '', 'focus_keyword' => '', 'canonical' => '', 'og_image' => '', 'noindex' => 0];
}
function mbi_post_ts($p) { $t = !empty($p['publish_at']) ? strtotime($p['publish_at']) : strtotime(isset($p['created_at']) ? $p['created_at'] : 'now'); return $t ? $t : 0; }
function mbi_post_all() {
    static $cache = null; // cache per permintaan; dikosongkan lewat mbi_post_cache_reset()
    if ($cache !== null) return $cache;
    $out = [];
    foreach ((array)glob(mbi_posts_dir() . '/*.json') as $f) {
        $p = json_decode((string)@file_get_contents($f), true);
        if (is_array($p) && !empty($p['id']) && !empty($p['slug'])) $out[] = array_replace(mbi_post_defaults(), $p);
    }
    usort($out, function ($a, $b) { return mbi_post_ts($b) <=> mbi_post_ts($a); });
    return $cache = $out;
}
function mbi_post_get($id) {
    $id = preg_replace('/[^a-f0-9]/', '', (string)$id);
    if ($id === '') return null;
    $f = mbi_posts_dir() . '/' . $id . '.json';
    $p = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
    return is_array($p) ? array_replace(mbi_post_defaults(), $p) : null;
}
function mbi_post_by_slug($slug) { foreach (mbi_post_all() as $p) { if ($p['slug'] === $slug) return $p; } return null; }
function mbi_post_save($p) {
    $p = array_replace(mbi_post_defaults(), $p);
    if (!preg_match('/^[a-f0-9]{12}$/', $p['id'])) return false;
    return mbi_json_write(mbi_posts_dir() . '/' . $p['id'] . '.json', $p);
}
function mbi_post_delete($id) {
    $id = preg_replace('/[^a-f0-9]/', '', (string)$id);
    $f = mbi_posts_dir() . '/' . $id . '.json';
    return $id !== '' && is_file($f) && @unlink($f);
}
/* 'draft' | 'scheduled' | 'published' */
function mbi_post_state($p, $now = null) {
    if ($now === null) $now = time();
    if ($p['status'] !== 'published') return 'draft';
    return mbi_post_ts($p) <= $now ? 'published' : 'scheduled';
}
function mbi_posts_live($catSlug = '') {
    $out = [];
    foreach (mbi_post_all() as $p) {
        if (mbi_post_state($p) !== 'published') continue;
        if ($catSlug !== '' && $p['category'] !== $catSlug) continue;
        $out[] = $p;
    }
    return $out;
}
function mbi_text_of($html) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$html), ENT_QUOTES, 'UTF-8'))); }
function mbi_word_count($html) { $t = mbi_text_of($html); return $t === '' ? 0 : count(preg_split('/\s+/u', $t)); }
function mbi_excerpt_of($p, $len = 160) {
    $e = trim((string)$p['excerpt']);
    if ($e === '') $e = mbi_text_of($p['content']);
    if (function_exists('mb_strlen') && mb_strlen($e, 'UTF-8') > $len) $e = rtrim(mb_substr($e, 0, $len - 1, 'UTF-8')) . '…';
    return $e;
}

/* ---------- Sanitizer HTML (daftar putih) ---------- */
function mbi_url_ok($u, $allowRel = true) {
    $u = trim((string)$u);
    if ($u === '') return false;
    if (preg_match('#^(https?://|mailto:|tel:)#i', $u)) return true;
    return $allowRel && (strpos($u, '/') === 0 || strpos($u, '#') === 0) && strpos($u, '//') !== 0;
}
function mbi_sanitize_html($html) {
    $html = (string)$html;
    if (trim($html) === '') return '';
    if (!class_exists('DOMDocument')) return mbi_sanitize_fallback($html);
    $allowed = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'blockquote', 'a', 'img', 'figure', 'figcaption', 'hr', 'code', 'pre', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
    $drop = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'noscript', 'head', 'title', 'template', 'audio', 'video', 'canvas'];
    $inline = ['a', 'strong', 'b', 'em', 'i', 'u', 'code', 'br', 'img'];
    $host = parse_url(mbi_base(), PHP_URL_HOST);
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="mbi-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('mbi-root');
    if (!$root) return '';
    $clean = null;
    $clean = function (DOMNode $node) use (&$clean, $allowed, $drop, $host, $doc) {
        $kids = [];
        foreach ($node->childNodes as $c) $kids[] = $c;
        foreach ($kids as $c) {
            if ($c->nodeType === XML_COMMENT_NODE || $c->nodeType === XML_PI_NODE) { $node->removeChild($c); continue; }
            if ($c->nodeType !== XML_ELEMENT_NODE) continue;
            $tag = strtolower($c->nodeName);
            if (in_array($tag, $drop, true)) { $node->removeChild($c); continue; }
            if ($tag === 'div') { // div -> p
                $p = $doc->createElement('p');
                while ($c->firstChild) $p->appendChild($c->firstChild);
                $node->replaceChild($p, $c); $c = $p; $tag = 'p';
            }
            if (!in_array($tag, $allowed, true)) { // buka bungkus, simpan isi
                while ($c->firstChild) $node->insertBefore($c->firstChild, $c);
                $node->removeChild($c);
                continue;
            }
            $clean($c);
            // atribut
            $keep = [];
            if ($tag === 'a') {
                $href = $c->getAttribute('href');
                if (!mbi_url_ok($href)) { while ($c->firstChild) $node->insertBefore($c->firstChild, $c); $node->removeChild($c); continue; }
                $keep['href'] = $href;
                if ($c->getAttribute('title') !== '') $keep['title'] = $c->getAttribute('title');
                $h = parse_url($href, PHP_URL_HOST);
                if ($h && strcasecmp($h, (string)$host) !== 0) { $keep['target'] = '_blank'; $keep['rel'] = 'noopener'; }
            } elseif ($tag === 'img') {
                $src = trim($c->getAttribute('src'));
                if (!(strpos($src, '/uploads/') === 0 || preg_match('#^https://#i', $src))) { $node->removeChild($c); continue; }
                $keep['src'] = $src; $keep['alt'] = $c->getAttribute('alt'); $keep['loading'] = 'lazy';
                foreach (['width', 'height'] as $a) { $v = $c->getAttribute($a); if (ctype_digit($v) && (int)$v > 0 && (int)$v < 5000) $keep[$a] = $v; }
            } elseif (($tag === 'td' || $tag === 'th')) {
                foreach (['colspan', 'rowspan'] as $a) { $v = $c->getAttribute($a); if (ctype_digit($v) && (int)$v > 0 && (int)$v < 20) $keep[$a] = $v; }
            }
            while ($c->attributes->length) $c->removeAttributeNode($c->attributes->item(0));
            foreach ($keep as $k => $v) $c->setAttribute($k, $v);
        }
    };
    $clean($root);
    // bungkus teks / elemen inline di tingkat atas dengan <p>
    $kids = [];
    foreach ($root->childNodes as $c) $kids[] = $c;
    $run = null;
    foreach ($kids as $c) {
        $isInline = ($c->nodeType === XML_TEXT_NODE && trim($c->nodeValue) !== '') || ($c->nodeType === XML_ELEMENT_NODE && in_array(strtolower($c->nodeName), $inline, true));
        if ($isInline) {
            if (!$run) { $run = $doc->createElement('p'); $root->insertBefore($run, $c); }
            $run->appendChild($c);
        } else { $run = null; if ($c->nodeType === XML_TEXT_NODE) $root->removeChild($c); }
    }
    // buang paragraf kosong
    foreach (iterator_to_array($root->getElementsByTagName('p')) as $p) {
        if (trim($p->textContent) === '' && $p->getElementsByTagName('img')->length === 0) $p->parentNode->removeChild($p);
    }
    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return trim($out);
}
function mbi_sanitize_fallback($html) {
    $html = strip_tags($html, '<p><br><h2><h3><h4><strong><b><em><i><u><ul><ol><li><blockquote><a><img><hr><code><pre>');
    $html = preg_replace_callback('#<(\w+)([^>]*)>#', function ($m) {
        $tag = strtolower($m[1]); $keep = '';
        foreach (['href', 'src', 'alt', 'title'] as $a) {
            if (preg_match('#\b' . $a . '\s*=\s*"([^"]*)"#i', $m[2], $mm)) {
                $v = $mm[1];
                if (($a === 'href' && !mbi_url_ok(html_entity_decode($v))) || ($a === 'src' && !(strpos($v, '/uploads/') === 0 || stripos($v, 'https://') === 0))) continue;
                $keep .= ' ' . $a . '="' . htmlspecialchars(html_entity_decode($v), ENT_QUOTES, 'UTF-8') . '"';
            }
        }
        return '<' . $tag . $keep . '>';
    }, $html);
    return trim((string)$html);
}

/* ---------- Upload gambar ---------- */
function mbi_upload_root() { $e = getenv('MBI_UPLOAD_DIR'); return rtrim($e ? $e : $_SERVER['DOCUMENT_ROOT'] . '/uploads', '/'); }
function mbi_handle_upload($f) {
    if (!is_array($f) || !isset($f['error'])) return ['ok' => false, 'error' => 'Tidak ada file.'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return ['ok' => false, 'error' => 'File terlalu besar (batas server ' . ini_get('upload_max_filesize') . ').'];
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return ['ok' => false, 'error' => 'Upload gagal. Coba lagi.'];
    if ($f['size'] > 8 * 1024 * 1024) return ['ok' => false, 'error' => 'Maksimal 8 MB per gambar.'];
    $info = @getimagesize($f['tmp_name']);
    if (!$info) return ['ok' => false, 'error' => 'File bukan gambar yang valid.'];
    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (defined('IMAGETYPE_WEBP')) $map[IMAGETYPE_WEBP] = 'webp';
    if (!isset($map[$info[2]])) return ['ok' => false, 'error' => 'Format harus JPG, PNG, atau WebP.'];
    $ext = $map[$info[2]];
    $dir = mbi_upload_root() . '/' . date('Y') . '/' . date('m');
    $guard = mbi_upload_root() . '/.htaccess';
    if (!is_file($guard)) { @mkdir(mbi_upload_root(), 0755, true); @file_put_contents($guard, "<FilesMatch \"\\.(php|phtml|phar|php[0-9])$\">\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n</FilesMatch>\nOptions -Indexes\n"); }
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return ['ok' => false, 'error' => 'Folder upload tidak bisa dibuat.'];
    $base = mbi_slugify(pathinfo(isset($f['name']) ? $f['name'] : 'gambar', PATHINFO_FILENAME));
    $base = substr($base !== '' ? $base : 'gambar', 0, 40);
    $name = $base . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    $w = $info[0]; $h = $info[1];
    $done = false;
    $canGd = function_exists('imagecreatefromstring') && ($ext !== 'webp' || function_exists('imagewebp'));
    if ($canGd) {
        $img = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if ($img) {
            if ($ext === 'jpg' && function_exists('exif_read_data')) {
                $ex = @exif_read_data($f['tmp_name']);
                $o = is_array($ex) && isset($ex['Orientation']) ? (int)$ex['Orientation'] : 1;
                $rot = [3 => 180, 6 => -90, 8 => 90];
                if (isset($rot[$o])) { $r = imagerotate($img, $rot[$o], 0); if ($r) { $img = $r; } }
            }
            $w = imagesx($img); $h = imagesy($img);
            if ($w > 1600) {
                $nh = (int)round($h * 1600 / $w);
                $n = imagecreatetruecolor(1600, $nh);
                if ($ext !== 'jpg') { imagealphablending($n, false); imagesavealpha($n, true); }
                imagecopyresampled($n, $img, 0, 0, 0, 0, 1600, $nh, $w, $h);
                $img = $n; $w = 1600; $h = $nh;
            }
            if ($ext === 'png') { imagealphablending($img, false); imagesavealpha($img, true); $done = @imagepng($img, $dest, 7); }
            elseif ($ext === 'webp') { $done = @imagewebp($img, $dest, 85); }
            else { $done = @imagejpeg($img, $dest, 85); }
        }
    }
    if (!$done && !@move_uploaded_file($f['tmp_name'], $dest)) return ['ok' => false, 'error' => 'File tidak bisa disimpan.'];
    @chmod($dest, 0644);
    return ['ok' => true, 'url' => '/uploads/' . date('Y') . '/' . date('m') . '/' . $name, 'w' => $w, 'h' => $h];
}
