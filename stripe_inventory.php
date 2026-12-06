<?php
$root='/home/u408967787/domains/asksquirrel.tech/public_html';
$env=[];
foreach(@file($root.'/.env') ?: [] as $l){$l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue; [$k,$v]=explode('=',$l,2); $env[trim($k)]=trim(trim($v),"'\"");}
$sk=$env['stripe.secret_live']??'';
if($sk===''){echo json_encode(['error'=>'no_key']);exit;}
function sget($p,$sk,$q=[]){$u='https://api.stripe.com/v1/'.$p.($q?'?'.http_build_query($q):'');
 $ch=curl_init($u);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$sk],CURLOPT_TIMEOUT=>25]);
 $b=curl_exec($ch);$c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return [$c,json_decode($b,true)];}
$out=[];
list($c,$a)=sget('account',$sk);
$out['account_http']=$c;
if(is_array($a)){
 $out['account']=['id'=>$a['id']??null,'country'=>$a['country']??null,'currency'=>$a['default_currency']??null,'email'=>$a['email']??null,
  'name'=>$a['business_profile']['name']??null,'url'=>$a['business_profile']['url']??null,
  'support_email'=>$a['business_profile']['support_email']??null,'support_phone'=>$a['business_profile']['support_phone']??null,
  'statement'=>$a['settings']['payments']['statement_descriptor']??null,
  'payout_schedule'=>$a['settings']['payouts']['schedule']??null,
  'capabilities'=>$a['capabilities']??null,'charges_enabled'=>$a['charges_enabled']??null,'payouts_enabled'=>$a['payouts_enabled']??null,
  'requirements_due'=>$a['requirements']['currently_due']??null,'disabled_reason'=>$a['requirements']['disabled_reason']??null];
}
list($c,$p)=sget('products',$sk,['limit'=>20]);
$out['products']=[]; if(is_array($p)) foreach(($p['data']??[]) as $x){$out['products'][]=['id'=>$x['id'],'name'=>$x['name'],'active'=>$x['active']];}
list($c,$pr)=sget('prices',$sk,['limit'=>100,'expand'=>['data.product']]);
$out['prices']=[]; if(is_array($pr)) foreach(($pr['data']??[]) as $x){
 $out['prices'][]=['id'=>$x['id'],'product'=>is_array($x['product']??null)?($x['product']['name']??$x['product']['id']):($x['product']??null),
  'amount'=>$x['unit_amount'],'currency'=>$x['currency'],'interval'=>$x['recurring']['interval']??null,'count'=>$x['recurring']['interval_count']??null,'active'=>$x['active'],'nick'=>$x['nickname']??null];}
list($c,$cp)=sget('coupons',$sk,['limit'=>10]);
$out['coupons']=[]; if(is_array($cp)) foreach(($cp['data']??[]) as $x){$out['coupons'][]=['id'=>$x['id'],'pct'=>$x['percent_off']??null,'amt'=>$x['amount_off']??null,'dur'=>$x['duration'],'months'=>$x['duration_in_months']??null];}
list($c,$w)=sget('webhook_endpoints',$sk,['limit'=>20]);
$out['webhooks']=[]; if(is_array($w)) foreach(($w['data']??[]) as $x){$out['webhooks'][]=['id'=>$x['id'],'url'=>$x['url'],'status'=>$x['status'],'events'=>count($x['enabled_events']??[]),'desc'=>$x['description']??null];}
list($c,$pm)=sget('payment_method_configurations',$sk,['limit'=>10]);
$out['pm_configs']=[]; if(is_array($pm)) foreach(($pm['data']??[]) as $x){$out['pm_configs'][]=['id'=>$x['id'],'name'=>$x['name']??null,'active'=>$x['active']??null,'card'=>$x['card']['display_brand']??null];}
list($c,$b)=sget('balance',$sk);
if(is_array($b)){$out['balance']=['available'=>array_map(fn($x)=>[$x['currency'],$x['amount']],$b['available']??[]),'pending'=>array_map(fn($x)=>[$x['currency'],$x['amount']],$b['pending']??[])];}
list($c,$ac)=sget('accounts',$sk,['limit'=>10]);
$out['connect']=[]; if(is_array($ac)) foreach(($ac['data']??[]) as $x){$out['connect'][]=['id'=>$x['id'],'type'=>$x['type']??null,'charges'=>$x['charges_enabled']??null,'payouts'=>$x['payouts_enabled']??null];}
list($c,$tx)=sget('tax/settings',$sk);
$out['tax_http']=$c; if(is_array($tx)){$out['tax']=['status'=>$tx['status']??null,'default'=>$tx['defaults']['tax_code']??null];}
// plan catalog from DB
try{$db=new mysqli($env['database.default.hostname']??'localhost',$env['database.default.username']??'',$env['database.default.password']??'',$env['database.default.database']??'');
 if(!$db->connect_error){$db->set_charset('utf8mb4');
  $r=$db->query("SELECT * FROM sg_mlm_plans ORDER BY plan_id");
  if($r){$out['db_plans']=[]; while($row=$r->fetch_assoc()){$out['db_plans'][]=$row;}}
  $r2=$db->query("SELECT * FROM sg_account_plans ORDER BY id");
  if($r2){$out['account_plans']=[]; while($row=$r2->fetch_assoc()){$out['account_plans'][]=$row;}}
 }}
echo json_encode($out, JSON_UNESCAPED_SLASHES);
