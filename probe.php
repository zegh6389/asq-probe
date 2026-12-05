<?php
// one-shot cleanup: remove this probe directory
$dir = __DIR__;
function rr($d){
  foreach (scandir($d) as $f) {
    if ($f === '.' || $f === '..') continue;
    $p = $d . '/' . $f;
    if (is_dir($p) && !is_link($p)) { rr($p); @rmdir($p); }
    else @unlink($p);
  }
}
rr($dir);
@rmdir($dir);
echo json_encode(['deleted_dir' => $dir, 'still_exists' => is_dir($dir)]);
