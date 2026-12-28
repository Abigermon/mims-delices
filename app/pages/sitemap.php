<?php
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">', "\n";
foreach (PAGES as $page) {
    foreach (LANGUES as $l) {
        echo '<url><loc>', e(lien_absolu($page, $l)), '</loc>';
        foreach (LANGUES as $autre) {
            echo '<xhtml:link rel="alternate" hreflang="', $autre, '" href="', e(lien_absolu($page, $autre)), '"/>';
        }
        echo "</url>\n";
    }
}
echo "</urlset>\n";
