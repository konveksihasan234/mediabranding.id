<?php
// Blog publik: daftar, kategori, artikel (lewat rewrite di .htaccess).
define('MBI_APP', 1);
ob_start();
try {
    require __DIR__ . '/inc/render.php';
    $slug = isset($_GET['slug']) ? (string)$_GET['slug'] : '';
    $cat = isset($_GET['cat']) ? (string)$_GET['cat'] : '';
    if ($slug !== '') {
        $p = mbi_post_by_slug($slug);
        if ($p && mbi_post_state($p) === 'published') mbi_render_post($p);
        else mbi_render_404();
    } else {
        mbi_render_blog_index($cat, isset($_GET['page']) ? (int)$_GET['page'] : 1);
    }
    ob_end_flush();
} catch (Throwable $e) {
    ob_end_clean();
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Sedang dirawat</title><p style="font-family:system-ui;padding:40px">Halaman sedang dirawat. Coba lagi sebentar lagi. <a href="/">Ke beranda</a></p>';
}
