<?php
// Server-side verification: fetch the live pages from the host itself and
// report the meta tags actually served.
$base  = 'https://www.asksquirrel.tech';
$paths = ['/', '/pricing', '/platform', '/lift', '/ascend', '/apex', '/apex-lifetime', '/opportunity', '/lift-trial', '/prelaunch', '/product', '/login', '/register', '/legal/privacy', '/sitemap.xml', '/robots.txt'];

function grab(string $u): array
{
    $ch = curl_init($u);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_FOLLOWLOCATION => 1,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; asq-audit)',
    ]);
    $body = (string) curl_exec($ch);
    $out  = [curl_getinfo($ch, CURLINFO_HTTP_CODE), curl_getinfo($ch, CURLINFO_EFFECTIVE_URL), $body];
    curl_close($ch);

    return $out;
}

$out = [];
foreach ($paths as $p) {
    [$code, $final, $body] = grab($base . $p);
    $head = preg_match('#<head[^>]*>(.*?)</head>#is', $body, $m) ? $m[1] : '';
    $row  = ['code' => $code, 'bytes' => strlen($body)];
    if ($final !== $base . $p) {
        $row['final'] = $final;
    }
    if ($head !== '') {
        $row['title']     = preg_match('#<title[^>]*>(.*?)</title>#is', $head, $m) ? trim(html_entity_decode($m[1])) : '';
        $row['desc']      = preg_match('#<meta name="description" content="([^"]*)"#i', $head, $m) ? mb_substr($m[1], 0, 60) : '';
        $row['canonical'] = preg_match('#<link rel="canonical" href="([^"]*)"#i', $head, $m) ? $m[1] : '';
        $row['robots']    = preg_match('#<meta name="robots" content="([^"]*)"#i', $head, $m) ? $m[1] : '';
        $row['og']        = preg_match_all('#property="og:#i', $head);
        $row['ld']        = preg_match_all('#application/ld\+json#i', $head);
        $row['h1']        = preg_match_all('#<h1\b#i', $body);
    }
    if (str_ends_with($p, '/sitemap.xml')) {
        $row['locs'] = preg_match_all('#<loc>#', $body);
    }
    if (str_ends_with($p, '/robots.txt')) {
        $row['has_sitemap_line'] = str_contains($body, 'Sitemap:');
        $row['body'] = mb_substr($body, 0, 120);
    }
    $out[$p] = $row;
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
