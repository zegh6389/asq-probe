<?php
// Sync relseo (fresh clone of the fix branch) into the live docroot.
// Skips git metadata, env files, runtime dirs and other deploy sandboxes.
$root = '/home/u408967787/domains/asksquirrel.tech/public_html';
$src  = $root . '/relseo';
$skip = ['.git', 'writable', 'uploads', 'asqprobe', 'relseo', 'rel67', 'node_modules'];

if (! is_dir($src)) {
    echo json_encode(['error' => 'src missing', 'src' => $src]);
    exit;
}

$n = 0;
$errs = [];
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($src) + 1);
    $top = explode('/', $rel)[0];
    if (in_array($top, $skip, true)) {
        continue;
    }
    if (preg_match('#(^|/)\.env#', $rel)) {
        continue;
    }
    $dst = $root . '/' . $rel;
    if ($f->isDir()) {
        if (! is_dir($dst)) {
            mkdir($dst, 0755, true);
        }
        continue;
    }
    if (! is_dir(dirname($dst))) {
        mkdir(dirname($dst), 0755, true);
    }
    if (copy($f->getPathname(), $dst)) {
        $n++;
    } else {
        $errs[] = $rel;
    }
}

echo json_encode([
    'copied' => $n,
    'errors' => count($errs),
    'first_errors' => array_slice($errs, 0, 5),
    'robots' => is_file($root . '/robots.txt') ? filesize($root . '/robots.txt') : 0,
]);
