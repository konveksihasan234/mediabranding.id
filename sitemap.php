<?php
define('MBI_APP', 1);
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=300');
try {
    require __DIR__ . '/inc/render.php';
    echo mbi_sitemap_xml();
} catch (Throwable $e) {
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://mediabranding.id/</loc></url></urlset>' . "\n";
}
