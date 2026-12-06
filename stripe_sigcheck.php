<?php
@set_time_limit(90);
function jexit($a){echo json_encode($a,JSON_UNESCAPED_SLASHES);exit;}
try{
 $root='/home/u408967787/domains/asksquirrel.tech/public_html';
 $raw=@file_get_contents($root.'/.env'); if($raw===false) jexit(['error'=>'env_unreadable']);
 $env=[]; foreach(explode("\n",$raw) as $l){$l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue; [$k,$v]=explode('=',$l,2); $env[trim($k)]=trim(trim($v),"'\"");}
 $out=[];
 foreach([['platform','stripe.webhook_secret_live','https://www.asksquirrel.tech/stripe/webhook'],
          ['connect','stripe.connect_webhook_secret_live','https://www.asksquirrel.tech/stripe/connect-webhook']] as $t){
   list($name,$key,$url)=$t;
   $secret=$env[$key]??'';
   if($secret===''){ $out[$name]=['error'=>'no_secret']; continue; }
   $payload=json_encode(['id'=>'evt_probe_'.bin2hex(random_bytes(6)),'object'=>'event','api_version'=>'2024-06-20','created'=>time(),'livemode'=>true,'type'=>'probe.signature_check','data'=>['object'=>['id'=>'probe_'.bin2hex(random_bytes(4)),'object'=>'probe']]]);
   $ts=time();
   $sig=hash_hmac('sha256',$ts.'.'.$payload,$secret);
   $ch=curl_init($url);
   curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>$payload,
     CURLOPT_HTTPHEADER=>['Content-Type: application/json','Stripe-Signature: t='.$ts.',v1='.$sig],CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>0]);
   $b=curl_exec($ch); $c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
   $out[$name]=['http'=>$c,'body'=>substr((string)$b,0,200),'secret_len'=>strlen($secret),'secret_prefix'=>substr($secret,0,9)];
 }
 jexit($out);
}catch(\Throwable $e){jexit(['fatal'=>$e->getMessage(),'line'=>$e->getLine()]);}
