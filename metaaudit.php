<?php
$root = dirname(__DIR__);
$paths = ['/','/platform','/voice','/chat','/swiftstream','/pricing','/lift','/ascend','/apex','/prelaunch','/coming-soon','/privacy','/terms','/login','/register','/fr','/about','/contact','/robots.txt','/sitemap.xml','/llms.txt'];
function metaTag($name,$s){
  if (preg_match_all('#<meta\b[^>]*>#i',$s,$mm)) {
    foreach($mm[0] as $tag){
      if (preg_match('#(?:name|property)\s*=\s*["\']'.preg_quote($name,'#').'["\']#i',$tag) && preg_match('#content\s*=\s*["\'](.*?)["\']#is',$tag,$c)) return html_entity_decode(trim($c[1]),ENT_QUOTES);
    }
  }
  return null;
}
function relHref($rel,$s){
  if (preg_match_all('#<link\b[^>]*>#i',$s,$mm)) {
    foreach($mm[0] as $tag){
      if (preg_match('#rel\s*=\s*["\'][^"\']*'.preg_quote($rel,'#').'[^"\']*["\']#i',$tag) && preg_match('#href\s*=\s*["\']([^"\']+)#i',$tag,$c)) return $c[1];
    }
  }
  return null;
}
$out=[];
foreach($paths as $p){
  $url='https://www.asksquirrel.tech'.$p;
  $ctx=stream_context_create(['http'=>['timeout'=>20,'ignore_errors'=>true,'follow_location'=>1,'max_redirects'=>5,'header'=>"User-Agent: Mozilla/5.0 (meta-audit)\r\nAccept: text/html,application/xhtml+xml,*/*\r\n"],'ssl'=>['verify_peer'=>false,'verify_peer_name'=>false]]);
  $body=@file_get_contents($url,false,$ctx);
  $hdrs=$http_response_header ?? [];
  $status=0; $loc='';
  foreach($hdrs as $h){ if(preg_match('#^HTTP/\S+\s+(\d{3})#',$h,$m)) $status=(int)$m[1]; if(stripos($h,'location:')===0) $loc=trim(substr($h,9)); }
  $body=(string)$body;
  $head=''; if(preg_match('#<head[^>]*>(.*?)</head>#is',$body,$m)) $head=$m[1];
  $h1=[]; if(preg_match_all('#<h1[^>]*>(.*?)</h1>#is',$body,$m)) foreach(array_slice($m[1],0,3) as $x) $h1[]=trim(html_entity_decode(strip_tags($x))); 
  $out[]=[
    'path'=>$p,'status'=>$status,'bytes'=>strlen($body),'location'=>$loc,
    'title'=>preg_match('#<title[^>]*>(.*?)</title>#is',$head,$m)?html_entity_decode(trim($m[1]),ENT_QUOTES):null,
    'desc'=>metaTag('description',$head),'robots'=>metaTag('robots',$head),
    'canonical'=>relHref('canonical',$head),
    'og_title'=>metaTag('og:title',$head),'og_desc'=>metaTag('og:description',$head),'og_image'=>metaTag('og:image',$head),'og_url'=>metaTag('og:url',$head),'og_type'=>metaTag('og:type',$head),
    'tw_card'=>metaTag('twitter:card',$head),'tw_title'=>metaTag('twitter:title',$head),
    'lang'=>preg_match('#<html[^>]+lang\s*=\s*["\']([^"\']+)#i',$body,$m)?$m[1]:null,
    'h1'=>$h1,'jsonld'=>substr_count(strtolower($body),'application/ld+json'),
    'snippet'=>($head===''?substr($body,0,400):null),
  ];
}
file_put_contents($root.'/_meta_audit.json', json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
file_put_contents($root.'/_meta_audit.done', date('c'));
@unlink(__FILE__);
echo "wrote ".count($out)." pages\n";
