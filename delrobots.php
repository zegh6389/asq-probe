<?php
// One-off: the docroot keeps a stale static robots.txt (git sync never
// deletes), and .htaccess FilesMatch denies *.txt with 403. Remove it so the
// /robots.txt route in SeoController can serve it from PHP.
$root = '/home/u408967787/domains/asksquirrel.tech/public_html';
$f    = $root . '/robots.txt';
$had  = file_exists($f);
if ($had) {
    @unlink($f);
}
echo json_encode([
    'existed'  => $had,
    'removed'  => $had && !file_exists($f),
    'still'    => file_exists($f),
]);
