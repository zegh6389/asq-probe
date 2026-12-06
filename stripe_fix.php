<?php
@set_time_limit(150);
function jexit($a){echo json_encode($a,JSON_UNESCAPED_SLASHES);exit;}
try{
 $root='/home/u408967787/domains/asksquirrel.tech/public_html';
 $raw=@file_get_contents($root.'/.env'); if($raw===false) jexit(['error'=>'env_unreadable']);
 $env=[]; foreach(explode("\n",$raw) as $l){$l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue; [$k,$v]=explode('=',$l,2); $env[trim($k)]=trim(trim($v),"'\"");}
 $sk=$env['stripe.secret_live']??''; if($sk==='') jexit(['error'=>'no_key']);
 $call=function($method,$p,$params=[]) use($sk){
   $u='https://api.stripe.com/v1/'.$p; $body=http_build_query($params);
   $ch=curl_init($u);
   $opts=[CURLOPT_RETURNTRANSFER=>1,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$sk],CURLOPT_TIMEOUT=>20,CURLOPT_CONNECTTIMEOUT=>8];
   if($method==='POST'){ $opts[CURLOPT_POST]=1; $opts[CURLOPT_POSTFIELDS]=$body; }
   elseif($method==='DELETE'){ $opts[CURLOPT_CUSTOMREQUEST]='DELETE'; }
   curl_setopt_array($ch,$opts);
   $b=curl_exec($ch); $c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
   return ['http'=>$c,'body'=>json_decode((string)$b,true),'raw'=>(string)$b];
 };
 $out=[];
 // 1) archive stray product + price
 $out['arch_price']=$call('POST','prices/price_1UGwDfEa701YYAN3pTMdKCfe',['active'=>0])['http'];
 $out['arch_prod']=$call('POST','products/prod_VHVEYMmhl37dfH',['active'=>0])['http'];
 // 2) promo code for coupon
 $list=$call('GET','promotion_codes',['limit'=>100]);
 $has=false; if(is_array($list['body'])) foreach(($list['body']['data']??[]) as $x){ if(strtoupper($x['code'])==='FIRST50') $has=true; }
 if(!$has){ $pc=$call('POST','promotion_codes',['coupon'=>'ASQ-FIRST50','code'=>'FIRST50','active'=>'true']); $out['promo_http']=$pc['http']; if(is_array($pc['body'])) $out['promo']=['id'=>$pc['body']['id']??null,'code'=>$pc['body']['code']??null]; else $out['promo_err']=substr($pc['raw'],0,220); }
 else { $out['promo_http']=200; $out['promo']='exists'; }
 // 3) connect webhook endpoint
 $events=['account.updated','capability.updated','account.application.authorized','account.application.deauthorized','transfer.created','transfer.updated','transfer.reversed','payout.created','payout.paid','payout.failed','payout.updated','balance.available'];
 $params=['url'=>'https://www.asksquirrel.tech/stripe/connect-webhook','connect'=>'true','description'=>'AskSquirrel connect (live) 2026-12-06'];
 foreach($events as $i=>$e){ $params['enabled_events['.$i.']']=$e; }
 $nw=$call('POST','webhook_endpoints',$params);
 $out['new_connect_http']=$nw['http'];
 if($nw['http']===200 && is_array($nw['body'])){
   $out['new_connect_id']=$nw['body']['id']??null; $out['new_connect_flag']=$nw['body']['connect']??null;
   $secret=$nw['body']['secret']??'';
   $out['secret_len']=strlen($secret);
   if($secret!==''){
     $apply=function($path,$secret) use($out){
       if(!is_file($path)) return 'missing';
       $orig=file_get_contents($path); if($orig===false) return 'unreadable';
       @copy($path,$path.'.bak-20261206');
       $lines=explode("\n",$orig); $found=false;
       foreach($lines as $i=>$l){ if(preg_match('/^\s*stripe\.connect_webhook_secret_live\s*=/',$l)){ $lines[$i]='stripe.connect_webhook_secret_live = '.$secret; $found=true; } }
       if(!$found) $lines[]='stripe.connect_webhook_secret_live = '.$secret;
       $new=implode("\n",$lines);
       $tmp=$path.'.tmp'; if(file_put_contents($tmp,$new)===false) return 'write_failed';
       @chmod($tmp,0600); if(!@rename($tmp,$path)) return 'rename_failed';
       return 'ok';
     };
     $out['env']=$apply($root.'/.env',$secret);
     $out['env_persist']=$apply(dirname($root).'/.env.persistent',$secret);
     // delete the old misconfigured connect endpoint
     $del=$call('DELETE','webhook_endpoints/we_1UejqWEa701YYAN3ZW2CA8BM');
     $out['old_connect_delete_http']=$del['http'];
   }
 } else { $out['new_connect_err']=substr($nw['raw'],0,300); }
 // 4) can the site accept POST on both hostnames?
 foreach(['https://www.asksquirrel.tech/stripe/webhook','https://asksquirrel.tech/stripe/webhook'] as $u){
   $ch=curl_init($u); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>'{}',CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>0]);
   $b=curl_exec($ch); $c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
   $out['post_test'][$u]=['http'=>$c,'len'=>strlen((string)$b)];
 }
 jexit($out);
}catch(\Throwable $e){jexit(['fatal'=>$e->getMessage(),'line'=>$e->getLine()]);}
