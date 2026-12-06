<?php
@set_time_limit(150);
function jexit($a){echo json_encode($a,JSON_UNESCAPED_SLASHES);exit;}
try{
 $root='/home/u408967787/domains/asksquirrel.tech/public_html';
 $raw=@file_get_contents($root.'/.env');
 if($raw===false) jexit(['error'=>'env_unreadable']);
 $env=[];
 foreach(explode("\n",$raw) as $l){$l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue; [$k,$v]=explode('=',$l,2); $env[trim($k)]=trim(trim($v),"'\"");}
 $sk=$env['stripe.secret_live']??'';
 if($sk==='') jexit(['error'=>'no_stripe_key','keys'=>count($env)]);
 $out=['env_keys'=>count($env),'sk_prefix'=>substr($sk,0,8)];
 $get=function($p,$q=[]) use($sk){
   $u='https://api.stripe.com/v1/'.$p.($q?'?'.http_build_query($q):'');
   $ch=curl_init($u);
   curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$sk],CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>8]);
   $b=curl_exec($ch);$c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$e=curl_error($ch);curl_close($ch);
   return ['http'=>$c,'body'=>json_decode((string)$b,true),'err'=>$e];
 };
 $a=$get('account'); $out['account_http']=$a['http']; $out['account_err']=$a['err'];
 if(is_array($a['body'])){$x=$a['body'];
  $out['account']=['id'=>$x['id']??null,'country'=>$x['country']??null,'currency'=>$x['default_currency']??null,'email'=>$x['email']??null,
   'bp'=>$x['business_profile']??null,'statement'=>$x['settings']['payments']['statement_descriptor']??null,
   'payouts'=>$x['settings']['payouts']['schedule']??null,'caps'=>$x['capabilities']??null,
   'due'=>$x['requirements']['currently_due']??null,'disabled'=>$x['requirements']['disabled_reason']??null,
   'charges'=>$x['charges_enabled']??null,'payouts_enabled'=>$x['payouts_enabled']??null];
 }
 $p=$get('products',['limit'=>20]);
 $out['products']=[]; if(is_array($p['body'])) foreach(($p['body']['data']??[]) as $x){$out['products'][]=['id'=>$x['id'],'name'=>$x['name'],'active'=>$x['active']];}
 $pr=$get('prices',['limit'=>100]);
 $out['prices']=[]; if(is_array($pr['body'])) foreach(($pr['body']['data']??[]) as $x){
  $out['prices'][]=['id'=>$x['id'],'product'=>$x['product'],'amount'=>$x['unit_amount'],'currency'=>$x['currency'],
   'interval'=>$x['recurring']['interval']??null,'count'=>$x['recurring']['interval_count']??null,'active'=>$x['active'],'nick'=>$x['nickname']??null];}
 jexit($out);
}catch(\Throwable $e){jexit(['fatal'=>$e->getMessage(),'line'=>$e->getLine()]);}
