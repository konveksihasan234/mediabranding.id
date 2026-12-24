<?php
// Halaman Business Digital Checkup (privat): template + tag SEO dari pengaturan admin, dengan cadangan statis.
define('MBI_APP', 1);
$root = dirname(__DIR__);
ob_start();
try {
    foreach (['lib', 'store', 'render'] as $mbiF) { if (!is_file($root . '/inc/' . $mbiF . '.php')) throw new Exception('inc hilang'); }
    require $root . '/inc/render.php';
    mbi_render_page('checkup');
    ob_end_flush();
} catch (Throwable $e) {
    ob_end_clean();
    header('Content-Type: text/html; charset=utf-8');
    echo str_replace(['<!--MBI_SEO-->', '<!--/MBI_SEO-->'], '', (string)@file_get_contents($root . '/tpl/checkup.html'));
}
