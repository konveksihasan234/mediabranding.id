<?php
define('MBI_APP', 1);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=300');
try {
    require __DIR__ . '/inc/render.php';
    echo mbi_robots_txt();
} catch (Throwable $e) {
    echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /api/\n\nSitemap: https://mediabranding.id/sitemap.xml\n";
}
