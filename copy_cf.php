<?php
// One-off: the builder requests /cdn/call_flow_editor.{js,css} but the files
// only exist under public/cdn. Copy them so the editor loads. Nothing deleted.
$root = '/home/u408967787/domains/asksquirrel.tech/public_html';
$out = [];
foreach (['call_flow_editor.js', 'call_flow_editor.css'] as $f) {
    $src = "$root/public/cdn/$f";
    $dst = "$root/cdn/$f";
    if (!is_file($src)) { $out[$f] = 'src missing'; continue; }
    if (is_file($dst) && md5_file($src) === md5_file($dst)) { $out[$f] = 'same'; continue; }
    $out[$f] = copy($src, $dst) ? 'copied ' . filesize($dst) : 'copy failed';
}
echo json_encode(['root' => $root, 'res' => $out, 'cdn_dir' => is_dir("$root/cdn"), 'public_cdn' => is_dir("$root/public/cdn")]);
