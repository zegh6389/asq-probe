<?php
function hg($url){
  if (function_exists('curl_init')) {
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>0]);
    $b=curl_exec($ch); $c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
    return [$c,(string)$b];
  }
  $ctx=stream_context_create(['http'=>['timeout'=>25,'ignore_errors'=>true],'ssl'=>['verify_peer'=>false,'verify_peer_name'=>false]]);
  $b=@file_get_contents($url,false,$ctx); $c=0;
  if(isset($http_response_header[0])&&preg_match('~\s(\d{3})\s~',$http_response_header[0],$m))$c=(int)$m[1];
  return [$c,(string)$b];
}
list($c1,$b1)=hg('https://asksquirrel.tech/tools/prospector-token.php');
$j1=json_decode($b1,true);
$out=['token_http'=>$c1,'token_minted'=>is_array($j1)&&!empty($j1['token'])];
if($out['token_minted']){
  list($c2,$b2)=hg('https://asksquirrel.tech/tools/places_proxy.php?action=revgeocode&latlng=28.5383,-81.3792&t='.urlencode($j1['token']));
  $j2=json_decode($b2,true);
  $out['proxy_http']=$c2; $out['google_status']=is_array($j2)?($j2['status']??null):null;
  $comps=[];
  if(isset($j2['results'][0]['address_components'])) foreach($j2['results'][0]['address_components'] as $cmp){$comps[$cmp['types'][0]??'?']=$cmp['long_name'];}
  $out['locality']=$comps['locality']??null;
  $out['admin1']=$comps['administrative_area_level_1']??null;
  $out['country']=$comps['country']??null;
}
echo json_encode($out);
