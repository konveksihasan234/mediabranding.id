<?php
// Homepage: template + tag SEO dari pengaturan admin. Bila ada masalah, tampilkan template apa adanya.
define('MBI_APP', 1);
ob_start();
try {
    foreach (['lib', 'store', 'render'] as $mbiF) { if (!is_file(__DIR__ . '/inc/' . $mbiF . '.php')) throw new Exception('inc hilang'); }
    require __DIR__ . '/inc/render.php';
    mbi_render_page('home');
    ob_end_flush();
} catch (Throwable $e) {
    ob_end_clean();
    $f = __DIR__ . '/tpl/home.html';
    header('Content-Type: text/html; charset=utf-8');
    echo str_replace(['<!--MBI_SEO-->', '<!--/MBI_SEO-->'], '', (string)@file_get_contents($f));
}
