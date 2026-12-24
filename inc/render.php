<?php
// Tampilan publik: tag SEO, halaman template, blog, sitemap, robots. PHP 7.4+.
if (!defined('MBI_APP')) { http_response_code(404); exit; }
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/store.php';

/* ---------- Util ---------- */
function mbi_date_id($ts) {
    static $bln = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return date('j', $ts) . ' ' . $bln[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}
function mbi_json_ld($data) {
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}
function mbi_clean_arr($a) {
    foreach ($a as $k => $v) {
        if (is_array($v)) { $a[$k] = mbi_clean_arr($v); if ($a[$k] === []) unset($a[$k]); }
        elseif ($v === '' || $v === null) unset($a[$k]);
    }
    return $a;
}

/* ---------- Tag <head> SEO ---------- */
/* $o: title, description, url, image, noindex, og_type, og_title, og_description, schema[], published, modified, section */
function mbi_head_tags($o) {
    $g = mbi_seo_get()['global'];
    $o = array_replace(['title' => '', 'description' => '', 'url' => '', 'image' => '', 'noindex' => 0, 'og_type' => 'website', 'og_title' => '', 'og_description' => '', 'schema' => [], 'published' => '', 'modified' => '', 'section' => ''], $o);
    $ogt = $o['og_title'] !== '' ? $o['og_title'] : $o['title'];
    $ogd = $o['og_description'] !== '' ? $o['og_description'] : $o['description'];
    $img = mbi_abs($o['image'] !== '' ? $o['image'] : $g['default_og_image']);
    $robots = !empty($g['noindex_all']) ? 'noindex,nofollow' : (!empty($o['noindex']) ? 'noindex,follow' : 'index,follow,max-image-preview:large');
    $t = [];
    if ($o['description'] !== '') $t[] = '<meta name="description" content="' . h($o['description']) . '">';
    $t[] = '<meta name="robots" content="' . $robots . '">';
    $t[] = '<link rel="canonical" href="' . h($o['url']) . '">';
    $t[] = '<meta property="og:type" content="' . h($o['og_type']) . '">';
    $t[] = '<meta property="og:site_name" content="' . h($g['site_name']) . '">';
    $t[] = '<meta property="og:locale" content="' . h($g['locale']) . '">';
    $t[] = '<meta property="og:url" content="' . h($o['url']) . '">';
    $t[] = '<meta property="og:title" content="' . h($ogt) . '">';
    if ($ogd !== '') $t[] = '<meta property="og:description" content="' . h($ogd) . '">';
    if ($img !== '') $t[] = '<meta property="og:image" content="' . h($img) . '">';
    $t[] = '<meta name="twitter:card" content="' . ($img !== '' ? 'summary_large_image' : 'summary') . '">';
    $t[] = '<meta name="twitter:title" content="' . h($ogt) . '">';
    if ($ogd !== '') $t[] = '<meta name="twitter:description" content="' . h($ogd) . '">';
    if ($img !== '') $t[] = '<meta name="twitter:image" content="' . h($img) . '">';
    if ($g['twitter_handle'] !== '') $t[] = '<meta name="twitter:site" content="' . h($g['twitter_handle']) . '">';
    if ($o['og_type'] === 'article') {
        if ($o['published'] !== '') $t[] = '<meta property="article:published_time" content="' . h($o['published']) . '">';
        if ($o['modified'] !== '') $t[] = '<meta property="article:modified_time" content="' . h($o['modified']) . '">';
        if ($o['section'] !== '') $t[] = '<meta property="article:section" content="' . h($o['section']) . '">';
    }
    if ($g['gsc_verification'] !== '') $t[] = '<meta name="google-site-verification" content="' . h($g['gsc_verification']) . '">';
    if ($g['bing_verification'] !== '') $t[] = '<meta name="msvalidate.01" content="' . h($g['bing_verification']) . '">';
    foreach ($o['schema'] as $sc) $t[] = mbi_json_ld(mbi_clean_arr($sc));
    if (preg_match('/^G-[A-Z0-9]{4,}$/', $g['ga4_id'])) {
        $id = $g['ga4_id'];
        $t[] = '<script async src="https://www.googletagmanager.com/gtag/js?id=' . h($id) . '"></script>';
        $t[] = '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","' . h($id) . '");</script>';
    }
    return implode("\n", $t);
}
function mbi_org_schema($desc) {
    $g = mbi_seo_get()['global'];
    $same = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$g['org_sameas']))));
    return [
        '@context' => 'https://schema.org', '@type' => 'ProfessionalService',
        'name' => $g['org_name'], 'url' => mbi_base() . '/', 'description' => $desc,
        'logo' => mbi_abs($g['org_logo']),
        'founder' => ['@type' => 'Person', 'name' => $g['org_founder'], 'jobTitle' => $g['org_job']],
        'sameAs' => $same, 'areaServed' => $g['org_area'], 'inLanguage' => 'id',
    ];
}
function mbi_faq_schema($html) {
    $q = [];
    if (preg_match_all('#<details><summary>(.*?)</summary><p>(.*?)</p></details>#s', $html, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) {
            $q[] = ['@type' => 'Question', 'name' => html_entity_decode(strip_tags($x[1]), ENT_QUOTES, 'UTF-8'),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => html_entity_decode(strip_tags($x[2]), ENT_QUOTES, 'UTF-8')]];
        }
    }
    return $q ? ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $q] : null;
}
/* Skema layanan konsultasi: harga dibaca dari template halaman supaya selalu sama dengan yang tampil. */
function mbi_consult_schema($html, $url, $desc) {
    $g = mbi_seo_get()['global'];
    $offers = [];
    if (preg_match_all('#<h3>([^<]+)</h3><span class="price">IDR ([\d\.]+)</span>#', $html, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) {
            $name = html_entity_decode(trim($x[1]), ENT_QUOTES, 'UTF-8');
            $offers[] = ['@type' => 'Offer', 'price' => str_replace('.', '', $x[2]), 'priceCurrency' => 'IDR', 'itemOffered' => ['@type' => 'Service', 'name' => $name]];
        }
    }
    $same = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$g['org_sameas']))));
    return ['@context' => 'https://schema.org', '@type' => 'ProfessionalService', 'name' => 'Konsultasi Digital Branding', 'url' => $url, 'description' => $desc,
        'provider' => ['@type' => 'Person', 'name' => $g['org_founder'], 'alternateName' => 'Alif Al Azhar', 'jobTitle' => $g['org_job'], 'url' => mbi_base() . '/', 'sameAs' => $same],
        'areaServed' => $g['org_area'], 'inLanguage' => 'id',
        'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => 'Paket konsultasi', 'itemListElement' => $offers]];
}
function mbi_breadcrumb_schema($items) { // [[name,url],...]
    $l = []; $i = 1;
    foreach ($items as $it) { $l[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $it[0], 'item' => $it[1]]; }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $l];
}

/* ---------- Halaman template (homepage, panduan) ---------- */
function mbi_page_seo($key) {
    $pages = mbi_pages(); $s = mbi_seo_get(); $pg = $s['pages'][$key];
    $url = $pg['canonical'] !== '' ? $pg['canonical'] : mbi_abs($pages[$key]['path']);
    return ['page' => $pg, 'url' => $url, 'title' => $pg['title'] !== '' ? $pg['title'] : $s['global']['site_name']];
}
/* Menu header: satu sumber untuk semua halaman (beranda, panduan, konsultasi, blog). */
function mbi_menu_items() {
    return [
        'home'       => ['Home', '/'],
        'about'      => ['About', '/blog/digital-branding-bisnis-pengertian-manfaat-dan-cara-kerja/'],
        'konsultasi' => ['Konsultasi', '/konsultan-digital-branding-marketing/'],
        'brand'      => ['Brand Insight', '/blog/kategori/brand-insight/'],
        'blog'       => ['Blog', '/blog/'],
    ];
}
function mbi_header($active = '', $maxw = 1040) {
    $css = 'header.mbh{display:block;padding:0;margin:0;position:sticky;top:0;z-index:60;background:rgba(255,255,255,.96);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);border-bottom:1px solid #E8E8F0;font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;color:#111;line-height:1.4}'
        . 'header.mbh .mbi{max-width:' . (int)$maxw . 'px;margin:0 auto;padding:0 24px;height:68px;display:flex;align-items:center;gap:24px;position:relative}'
        . 'header.mbh .mbl{display:block;flex:none}header.mbh .mbl img{display:block;height:47px;width:auto}'
        . 'header.mbh .mbn{display:flex;gap:28px;margin-left:auto;font-size:14.5px;font-weight:500}'
        . 'header.mbh .mbn a{white-space:nowrap;color:#5c5c6b;text-decoration:none;padding:6px 0;border-bottom:2px solid transparent}'
        . 'header.mbh .mbn a:hover{color:#111}header.mbh .mbn a.on{color:#111;border-bottom-color:#7C3AED}'
        . 'header.mbh .mbc{flex:none;display:inline-block;background:#2F5BFF;color:#fff;text-decoration:none;font-weight:600;font-size:14px;padding:9px 20px;border-radius:99px;border:1.5px solid #2F5BFF;transition:transform .15s}'
        . 'header.mbh .mbc:hover{transform:translateY(-1px)}'
        . 'header.mbh .mbt{display:none;margin-left:auto;background:none;border:0;padding:10px;cursor:pointer;color:#111}'
        . 'header.mbh .mbt span,header.mbh .mbt span:before,header.mbh .mbt span:after{display:block;width:22px;height:2px;background:currentColor;border-radius:2px;content:"";position:relative}'
        . 'header.mbh .mbt span:before{position:absolute;top:-7px}header.mbh .mbt span:after{position:absolute;top:7px}'
        . 'header.mbh a:focus-visible,header.mbh button:focus-visible{outline:3px solid #7C3AED;outline-offset:3px}'
        . '@media(max-width:860px){header.mbh .mbl img{height:36px}header.mbh .mbt{display:block}header.mbh .mbc{display:none}'
        . 'header.mbh .mbn{display:none;position:absolute;left:0;right:0;top:100%;margin:0;flex-direction:column;gap:0;background:#fff;border-bottom:1px solid #E8E8F0;padding:8px 24px 18px;box-shadow:0 14px 30px rgba(20,20,60,.08)}'
        . 'header.mbh.open .mbn{display:flex}header.mbh .mbn a{padding:13px 0;border-bottom:1px solid #F0F0F6;font-size:16px}header.mbh .mbn a.on{border-bottom-color:#7C3AED}'
        . 'header.mbh .mbn .mbm{display:inline-block;margin-top:14px;text-align:center;background:#2F5BFF;color:#fff;border-radius:99px;border:0;padding:12px 20px}}'
        . '@media(min-width:861px){header.mbh .mbn .mbm{display:none}}';
    $o = '<style>' . $css . '</style><header class="mbh"><div class="mbi">'
        . '<a class="mbl" href="/" aria-label="Media Branding ID, ke beranda"><img src="/logo.svg" width="271" height="47" alt="MediaBranding.id - Digital Branding di Era AI"></a>'
        . '<div class="mbn" id="mbn" role="navigation" aria-label="Menu utama">';
    foreach (mbi_menu_items() as $k => $it) {
        $o .= '<a href="' . h($it[1]) . '"' . ($k === $active ? ' class="on" aria-current="page"' : '') . '>' . h($it[0]) . '</a>';
    }
    $o .= '<a class="mbm" href="/panduan-digital-branding-7bab/" data-guide>Free Guide</a></div>'
        . '<a class="mbc" href="/panduan-digital-branding-7bab/" data-guide>Free Guide</a>'
        . '<button class="mbt" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="mbn" onclick="var h=this.closest(\'header\');var o=h.classList.toggle(\'open\');this.setAttribute(\'aria-expanded\',o)"><span></span></button>'
        . '</div></header>';
    return $o;
}
function mbi_replace_header($html, $active, $maxw = 1040) {
    $hdr = mbi_header($active, $maxw);
    return preg_replace_callback('#<!--MBI_HEADER-->.*?<!--/MBI_HEADER-->#s', function () use ($hdr) { return $hdr; }, $html, 1);
}
function mbi_render_page($key) {
    $pages = mbi_pages(); $s = mbi_seo_get(); $g = $s['global'];
    $tpl = (string)file_get_contents(mbi_root() . '/tpl/' . $pages[$key]['tpl']);
    $x = mbi_page_seo($key); $pg = $x['page'];
    $desc = $pg['description'] !== '' ? $pg['description'] : $g['default_description'];
    $schema = [];
    if ($key === 'checkup') {
        header('X-Robots-Tag: noindex, nofollow'); // halaman privat: tanpa skema, tanpa indeks
    } elseif ($key === 'home') {
        $schema[] = mbi_org_schema($desc);
        $faq = mbi_faq_schema($tpl); if ($faq) $schema[] = $faq;
    } else {
        $schema[] = mbi_breadcrumb_schema([['Beranda', mbi_base() . '/'], [$pages[$key]['label'], $x['url']]]);
        if ($key === 'konsultasi') { $cs = mbi_consult_schema($tpl, $x['url'], $desc); if ($cs) $schema[] = $cs; }
    }
    $head = mbi_head_tags(['title' => $x['title'], 'description' => $desc, 'url' => $x['url'], 'image' => $pg['og_image'], 'noindex' => $pg['noindex'],
        'og_title' => $pg['og_title'], 'og_description' => $pg['og_description'], 'schema' => $schema]);
    $tpl = preg_replace_callback('#<!--MBI_SEO-->.*?<!--/MBI_SEO-->#s', function () use ($head) { return $head; }, $tpl, 1);
    $tpl = mbi_replace_header($tpl, $key === 'home' ? 'home' : ($key === 'konsultasi' ? 'konsultasi' : ''), 1040);
    $title = h($x['title']);
    $tpl = preg_replace_callback('#<title>.*?</title>#s', function () use ($title) { return '<title>' . $title . '</title>'; }, $tpl, 1);
    header('Content-Type: text/html; charset=utf-8');
    echo $tpl;
}
/* Cadangan bila pengaturan/PHP bermasalah: tampilkan template apa adanya (SEO bawaan di dalam template). */
function mbi_render_page_fallback($tplFile) {
    $tpl = (string)@file_get_contents($tplFile);
    $tpl = str_replace(['<!--MBI_SEO-->', '<!--/MBI_SEO-->', '<!--MBI_HEADER-->', '<!--/MBI_HEADER-->'], '', $tpl);
    header('Content-Type: text/html; charset=utf-8');
    echo $tpl;
}

/* ---------- Blog: layout ---------- */
function mbi_blog_css() {
    return ':root{--ink:#111;--mute:#5c5c6b;--blue:#2F5BFF;--violet:#7C3AED;--yellow:#FFD43B;--line:#E8E8F0;--tint:#F7F7FC}'
    . '*,*::before,*::after{box-sizing:border-box}html{scroll-behavior:smooth}'
    . 'body{margin:0;background:#fff;color:var(--ink);font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;font-size:16.5px;line-height:1.7;-webkit-font-smoothing:antialiased}'
    . 'a{color:inherit}.wrap{max-width:1040px;margin:0 auto;padding:0 24px}.narrow{max-width:760px;margin:0 auto;padding:0 24px}'
    . 'h1,h2,h3{margin:0;letter-spacing:-.025em;line-height:1.2}h1{font-size:clamp(28px,4vw,42px);font-weight:700}h2{font-size:clamp(22px,2.6vw,28px);font-weight:700}h3{font-size:19px;font-weight:700}'
    . 'p{margin:0 0 14px}.mute{color:var(--mute)}.eyebrow{font-size:12.5px;letter-spacing:.14em;text-transform:uppercase;font-weight:700;color:var(--violet);margin-bottom:12px}'
    . '.btn{display:inline-block;padding:14px 28px;border-radius:999px;font-weight:600;font-size:15.5px;border:1.5px solid var(--blue);background:var(--blue);color:#fff;text-decoration:none;transition:transform .15s,box-shadow .15s;cursor:pointer;font-family:inherit}'
    . '.btn:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(47,91,255,.22)}.btn.o{background:#fff;color:var(--ink);border-color:var(--ink)}'
    . 'a:focus-visible,button:focus-visible{outline:3px solid var(--violet);outline-offset:3px}'
    . 'header.top{position:sticky;top:0;background:rgba(255,255,255,.95);backdrop-filter:blur(10px);border-bottom:1px solid var(--line);z-index:50}'
    . '.nav{display:flex;align-items:center;justify-content:space-between;height:68px}.logo{font-weight:700;font-size:20px;letter-spacing:-.03em;text-decoration:none}.logo b{color:var(--violet)}.logo img{display:block;height:47px;width:auto}@media(max-width:480px){.logo img{height:36px}}'
    . 'nav.m{display:flex;gap:30px;font-size:14.5px;font-weight:500;color:var(--mute)}nav.m a{text-decoration:none}nav.m a:hover,nav.m a.on{color:var(--ink)}.nav .btn{padding:9px 20px;font-size:14px}'
    . '@media(max-width:760px){nav.m{display:none}}'
    . '.pagehead{padding:56px 0 24px}.pagehead p{max-width:620px;font-size:18px}'
    . '.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;padding:16px 0 56px}@media(max-width:900px){.grid{grid-template-columns:1fr 1fr}}@media(max-width:600px){.grid{grid-template-columns:1fr}}'
    . '.card{border:1px solid var(--line);border-radius:18px;overflow:hidden;background:#fff;display:flex;flex-direction:column;text-decoration:none;transition:box-shadow .2s,transform .2s}.card:hover{box-shadow:0 14px 36px rgba(60,50,140,.1);transform:translateY(-2px)}'
    . '.card .im{aspect-ratio:16/9;background:var(--tint);overflow:hidden}.card .im img{width:100%;height:100%;object-fit:cover;display:block}.card .bd{padding:20px 22px 24px;display:flex;flex-direction:column;flex:1}'
    . '.card h3{margin:6px 0 8px}.card p{font-size:15px;color:var(--mute);flex:1;margin-bottom:12px}.card small{color:var(--mute);font-size:13px}'
    . '.chip{display:inline-block;font-size:12px;font-weight:700;color:var(--violet);letter-spacing:.06em;text-transform:uppercase}'
    . '.cats{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 0}.cats a{padding:6px 14px;border:1px solid var(--line);border-radius:999px;font-size:14px;text-decoration:none;color:var(--mute)}.cats a.on,.cats a:hover{border-color:var(--violet);color:var(--violet)}'
    . '.pg{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;padding:0 0 64px}.pg a,.pg span{padding:8px 14px;border:1px solid var(--line);border-radius:10px;text-decoration:none}.pg span{background:var(--violet);color:#fff;border-color:var(--violet)}'
    . '.crumbs{font-size:14px;color:var(--mute);padding:28px 0 8px}.crumbs a{text-decoration:none}.crumbs a:hover{color:var(--ink)}'
    . 'article header{padding:8px 0 22px}article h1{margin:6px 0 14px}.meta{color:var(--mute);font-size:14.5px;margin:0}'
    . '.cover{margin:0 0 32px}.cover img{width:100%;height:auto;border-radius:20px;display:block}'
    . '.prose{font-size:18px;line-height:1.8}.prose h2{margin:44px 0 14px}.prose h3{margin:32px 0 10px}.prose h4{margin:24px 0 8px;font-size:17px}'
    . '.prose a{color:var(--blue);text-underline-offset:3px}.prose img{max-width:100%;height:auto;border-radius:14px}.prose ul,.prose ol{padding-left:1.4em;margin:0 0 18px}.prose li{margin-bottom:6px}'
    . '.prose blockquote{margin:24px 0;padding:6px 0 6px 20px;border-left:4px solid var(--violet);color:var(--mute);font-size:19px}'
    . '.prose table{border-collapse:collapse;width:100%;margin:0 0 20px}.prose th,.prose td{border:1px solid var(--line);padding:10px 12px;text-align:left}.prose pre{background:var(--tint);padding:14px;border-radius:12px;overflow:auto}.prose hr{border:0;border-top:1px solid var(--line);margin:32px 0}'
    . '.cta{margin:48px 0 8px;background:var(--tint);border:1px solid var(--line);border-radius:22px;padding:34px 28px;text-align:center}.cta h2{margin-bottom:10px}.cta p{max-width:480px;margin:0 auto 20px;color:var(--mute)}'
    . '.related{padding:40px 0 64px}.related h2{margin-bottom:18px}.related .grid{padding:0}'
    . '.empty{padding:40px 0 80px;color:var(--mute)}.prev{background:#fff3c4;padding:10px 14px;text-align:center;font-size:14px}'
    . 'footer.ft{padding:36px 0 52px;font-size:14.5px;color:var(--mute);border-top:1px solid var(--line)}.fg{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;align-items:center}.fg a{text-decoration:none}.fg a:hover{color:var(--ink)}.ig{display:inline-flex;align-items:center;gap:8px}';
}
/* Membungkus isi $body menjadi halaman HTML lengkap. $head = hasil mbi_head_tags(). */
function mbi_blog_layout($title, $head, $body, $active = 'blog', $banner = '') {
    $g = mbi_seo_get()['global'];
    $popup = (string)@file_get_contents(mbi_root() . '/tpl/popup.html');
    $o = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . h($title) . '</title>' . "\n" . $head . "\n"
        . '<link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="icon" href="/icon-192.png" type="image/png" sizes="192x192"><link rel="apple-touch-icon" href="/apple-touch-icon.png">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">'
        . '<style>' . mbi_blog_css() . '</style></head><body>';
    if ($banner !== '') $o .= '<div class="prev">' . $banner . '</div>';
    $o .= mbi_header($active)
        . $body
        . '<footer class="ft"><div class="wrap fg"><a class="logo" href="/">media<b>branding</b>.id</a><div>© ' . date('Y') . ' ' . h($g['site_name']) . '</div>'
        . '<a class="ig" href="https://www.instagram.com/mediabranding.id/" target="_blank" rel="noopener"><img src="/ig-icon.png" width="20" height="20" alt="" loading="lazy" style="border-radius:5px"><span>Instagram @mediabranding.id</span></a></div></footer>'
        . $popup . '</body></html>';
    return $o;
}
function mbi_card($p) {
    $cat = $p['category'] !== '' ? mbi_cat_find($p['category']) : null;
    $img = $p['cover'] !== '' ? '<div class="im"><img src="' . h($p['cover']) . '" alt="' . h($p['cover_alt'] !== '' ? $p['cover_alt'] : $p['title']) . '" loading="lazy"></div>' : '<div class="im"></div>';
    return '<a class="card" href="/blog/' . h($p['slug']) . '/">' . $img . '<div class="bd">'
        . ($cat ? '<span class="chip">' . h($cat['name']) . '</span>' : '')
        . '<h3>' . h($p['title']) . '</h3><p>' . h(mbi_excerpt_of($p, 140)) . '</p><small>' . h(mbi_date_id(mbi_post_ts($p))) . '</small></div></a>';
}

/* ---------- Blog: daftar & kategori ---------- */
function mbi_render_blog_index($catSlug, $page) {
    $s = mbi_seo_get(); $g = $s['global']; $pg = $s['pages']['blog'];
    $cat = $catSlug !== '' ? mbi_cat_find($catSlug) : null;
    if ($catSlug !== '' && !$cat) return mbi_render_404();
    $all = mbi_posts_live($catSlug);
    $per = 9; $pages = max(1, (int)ceil(count($all) / $per)); $page = max(1, min($pages, (int)$page));
    $slice = array_slice($all, ($page - 1) * $per, $per);
    $path = $cat ? '/blog/kategori/' . $cat['slug'] . '/' : '/blog/';
    $url = ($cat ? mbi_base() . $path : ($pg['canonical'] !== '' ? $pg['canonical'] : mbi_base() . $path)) . ($page > 1 ? '?page=' . $page : '');
    $title = $cat ? 'Kategori ' . $cat['name'] . $g['title_suffix'] : ($pg['title'] !== '' ? $pg['title'] : 'Blog' . $g['title_suffix']);
    $desc = $cat ? ($cat['description'] !== '' ? $cat['description'] : 'Artikel kategori ' . $cat['name'] . ' dari ' . $g['site_name'] . '.') : ($pg['description'] !== '' ? $pg['description'] : $g['default_description']);
    if ($page > 1) $title .= ' (Halaman ' . $page . ')';
    $crumb = [['Beranda', mbi_base() . '/'], ['Blog', mbi_base() . '/blog/']];
    if ($cat) $crumb[] = [$cat['name'], mbi_base() . $path];
    $head = mbi_head_tags(['title' => $title, 'description' => $desc, 'url' => $url, 'image' => $pg['og_image'], 'noindex' => $pg['noindex'],
        'og_title' => (!$cat ? $pg['og_title'] : ''), 'og_description' => (!$cat ? $pg['og_description'] : ''), 'schema' => [mbi_breadcrumb_schema($crumb)]]);
    $b = '<main><div class="wrap"><div class="pagehead"><div class="eyebrow">Blog</div><h1>' . h($cat ? $cat['name'] : 'Digital Branding untuk Owner Bisnis') . '</h1>'
        . '<p class="mute">' . h($cat && $cat['description'] !== '' ? $cat['description'] : ($cat ? '' : 'Panduan praktis agar bisnis Anda lebih mudah ditemukan, dipercaya, dan dipilih pembeli.')) . '</p>';
    $cats = mbi_cats_get();
    if ($cats) {
        $b .= '<div class="cats"><a href="/blog/"' . (!$cat ? ' class="on"' : '') . '>Semua</a>';
        foreach ($cats as $c) { if (count(mbi_posts_live($c['slug'])) > 0) $b .= '<a href="/blog/kategori/' . h($c['slug']) . '/"' . ($cat && $cat['slug'] === $c['slug'] ? ' class="on"' : '') . '>' . h($c['name']) . '</a>'; }
        $b .= '</div>';
    }
    $b .= '</div>';
    if (!$slice) { $b .= '<p class="empty">Belum ada artikel. Segera hadir.</p>'; }
    else {
        $b .= '<div class="grid">';
        foreach ($slice as $p) $b .= mbi_card($p);
        $b .= '</div>';
        if ($pages > 1) {
            $b .= '<nav class="pg" aria-label="Halaman">';
            for ($i = 1; $i <= $pages; $i++) $b .= $i === $page ? '<span>' . $i . '</span>' : '<a href="' . h($path . ($i > 1 ? '?page=' . $i : '')) . '">' . $i . '</a>';
            $b .= '</nav>';
        }
    }
    $b .= '</div></main>';
    header('Content-Type: text/html; charset=utf-8');
    echo mbi_blog_layout($title, $head, $b, ($cat && $cat['slug'] === 'brand-insight') ? 'brand' : 'blog');
}

/* ---------- Blog: artikel ---------- */
function mbi_post_seo($p) {
    $g = mbi_seo_get()['global'];
    $title = $p['meta_title'] !== '' ? $p['meta_title'] : $p['title'] . $g['title_suffix'];
    $desc = $p['meta_description'] !== '' ? $p['meta_description'] : mbi_excerpt_of($p, 160);
    $url = $p['canonical'] !== '' ? $p['canonical'] : mbi_base() . '/blog/' . $p['slug'] . '/';
    $img = $p['og_image'] !== '' ? $p['og_image'] : ($p['cover'] !== '' ? $p['cover'] : '');
    return ['title' => $title, 'description' => $desc, 'url' => $url, 'image' => $img];
}
function mbi_render_post($p, $preview = false) {
    $g = mbi_seo_get()['global'];
    $x = mbi_post_seo($p);
    $cat = $p['category'] !== '' ? mbi_cat_find($p['category']) : null;
    $ts = mbi_post_ts($p); $mod = strtotime($p['updated_at'] !== '' ? $p['updated_at'] : date('c', $ts));
    $words = mbi_word_count($p['content']); $mins = max(1, (int)ceil($words / 200));
    $crumb = [['Beranda', mbi_base() . '/'], ['Blog', mbi_base() . '/blog/']];
    if ($cat) $crumb[] = [$cat['name'], mbi_base() . '/blog/kategori/' . $cat['slug'] . '/'];
    $crumb[] = [$p['title'], mbi_base() . '/blog/' . $p['slug'] . '/'];
    $imgAbs = mbi_abs($x['image'] !== '' ? $x['image'] : $g['default_og_image']);
    $article = ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => mb_substr($p['title'], 0, 110, 'UTF-8'), 'description' => $x['description'],
        'image' => $imgAbs ? [$imgAbs] : [], 'datePublished' => date('c', $ts), 'dateModified' => date('c', $mod),
        'author' => ['@type' => 'Person', 'name' => $g['author_name']],
        'publisher' => ['@type' => 'Organization', 'name' => $g['org_name'], 'logo' => ['@type' => 'ImageObject', 'url' => mbi_abs($g['org_logo'])]],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $x['url']], 'inLanguage' => 'id', 'wordCount' => $words];
    $noindex = $preview ? 1 : $p['noindex'];
    $head = mbi_head_tags(['title' => $x['title'], 'description' => $x['description'], 'url' => $x['url'], 'image' => $x['image'], 'noindex' => $noindex, 'og_type' => 'article',
        'published' => date('c', $ts), 'modified' => date('c', $mod), 'section' => $cat ? $cat['name'] : '', 'schema' => [$article, mbi_breadcrumb_schema($crumb)]]);
    $b = '<main class="narrow"><nav class="crumbs" aria-label="Breadcrumb"><a href="/">Beranda</a> › <a href="/blog/">Blog</a>'
        . ($cat ? ' › <a href="/blog/kategori/' . h($cat['slug']) . '/">' . h($cat['name']) . '</a>' : '') . '</nav>'
        . '<article><header>' . ($cat ? '<div class="eyebrow">' . h($cat['name']) . '</div>' : '') . '<h1>' . h($p['title']) . '</h1>'
        . '<p class="meta">' . h(mbi_date_id($ts)) . ' · ' . $mins . ' menit baca · oleh ' . h($g['author_name']) . '</p></header>';
    if ($p['cover'] !== '') $b .= '<figure class="cover"><img src="' . h($p['cover']) . '" alt="' . h($p['cover_alt'] !== '' ? $p['cover_alt'] : $p['title']) . '"></figure>';
    $b .= '<div class="prose">' . $p['content'] . '</div></article>'
        . '<aside class="cta"><h2>Cek kekuatan digital bisnis Anda</h2><p>Unduh panduan 8 bab (Bab 0 sampai 7) agar bisnis Anda lebih mudah ditemukan, dipahami, dan dipercaya.</p><a class="btn" href="/panduan-digital-branding-7bab/" data-guide>Download Free Guide</a></aside></main>';
    $rel = [];
    foreach (mbi_posts_live($p['category']) as $r) { if ($r['id'] !== $p['id'] && count($rel) < 3) $rel[] = $r; }
    if (count($rel) < 3) { foreach (mbi_posts_live() as $r) { if ($r['id'] !== $p['id'] && count($rel) < 3) { $dup = false; foreach ($rel as $q) if ($q['id'] === $r['id']) $dup = true; if (!$dup) $rel[] = $r; } } }
    if ($rel) { $b .= '<section class="related"><div class="wrap"><h2>Artikel lainnya</h2><div class="grid">'; foreach ($rel as $r) $b .= mbi_card($r); $b .= '</div></div></section>'; }
    header('Content-Type: text/html; charset=utf-8');
    if ($preview) header('X-Robots-Tag: noindex, nofollow');
    echo mbi_blog_layout($x['title'], $head, $b, ($p['slug'] === 'digital-branding-bisnis-pengertian-manfaat-dan-cara-kerja') ? 'about' : 'blog', $preview ? 'Pratinjau (hanya terlihat oleh admin). Status: ' . h(mbi_post_state($p)) . '.' : '');
}
function mbi_render_404() {
    http_response_code(404);
    $head = '<meta name="robots" content="noindex,follow">';
    $b = '<main class="narrow"><div class="pagehead"><div class="eyebrow">404</div><h1>Halaman tidak ditemukan</h1><p class="mute">Artikel yang Anda cari tidak ada atau sudah dipindahkan.</p><p><a class="btn" href="/blog/">Lihat semua artikel</a></p></div></main>';
    header('Content-Type: text/html; charset=utf-8');
    echo mbi_blog_layout('Halaman tidak ditemukan', $head, $b);
}

/* ---------- Sitemap & robots ---------- */
function mbi_sitemap_xml() {
    $s = mbi_seo_get(); $g = $s['global']; $pages = mbi_pages();
    $urls = [];
    if (empty($g['noindex_all'])) {
        $seoMtime = is_file(mbi_seo_file()) ? filemtime(mbi_seo_file()) : 0;
        $live = mbi_posts_live();
        foreach ($pages as $k => $def) {
            $pg = $s['pages'][$k];
            if (empty($pg['in_sitemap']) || !empty($pg['noindex'])) continue;
            if ($k === 'blog' && !$live) continue;
            $m = $seoMtime;
            if ($def['tpl']) { $f = mbi_root() . '/tpl/' . $def['tpl']; if (is_file($f)) $m = max($m, filemtime($f)); }
            if (!empty($def['auto']) && is_file($def['file'])) $m = filemtime($def['file']);
            if ($k === 'blog' && $live) $m = max($m, mbi_post_ts($live[0]));
            $loc = $pg['canonical'] !== '' ? $pg['canonical'] : mbi_base() . $def['path'];
            $urls[] = ['loc' => $loc, 'lastmod' => $m ? date('Y-m-d', $m) : '', 'image' => $pg['og_image']];
        }
        foreach (mbi_cats_get() as $c) {
            $cp = mbi_posts_live($c['slug']);
            if ($cp) $urls[] = ['loc' => mbi_base() . '/blog/kategori/' . $c['slug'] . '/', 'lastmod' => date('Y-m-d', mbi_post_ts($cp[0])), 'image' => ''];
        }
        foreach ($live as $p) {
            if (!empty($p['noindex'])) continue;
            $x = mbi_post_seo($p);
            $m = strtotime($p['updated_at'] !== '' ? $p['updated_at'] : date('c', mbi_post_ts($p)));
            $urls[] = ['loc' => $x['url'], 'lastmod' => date('Y-m-d', max($m, mbi_post_ts($p))), 'image' => $x['image']];
        }
    }
    $o = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach ($urls as $u) {
        $o .= "  <url>\n    <loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
        if ($u['lastmod'] !== '') $o .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
        if ($u['image'] !== '') $o .= '    <image:image><image:loc>' . htmlspecialchars(mbi_abs($u['image']), ENT_XML1) . "</image:loc></image:image>\n";
        $o .= "  </url>\n";
    }
    return $o . '</urlset>' . "\n";
}
function mbi_robots_txt() {
    $g = mbi_seo_get()['global'];
    // robots.txt selalu ramah SEO. Pemblokiran total (noindex_all) hanya lewat meta noindex,
    // supaya Google tetap bisa merayapi dan membaca sitemap/halaman saat opsi dimatikan.
    $o = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /api/\n";
    $extra = trim((string)$g['robots_extra']);
    if ($extra !== '') $o .= $extra . "\n";
    return $o . "\nSitemap: " . mbi_base() . "/sitemap.xml\n";
}
