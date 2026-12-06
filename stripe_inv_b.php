<?php
@set_time_limit(150);
function jexit($a){echo json_encode($a,JSON_UNESCAPED_SLASHES);exit;}
try{
 $root='/home/u408967787/domains/asksquirrel.tech/public_html';
 $raw=@file_get_contents($root.'/.env'); if($raw===false) jexit(['error'=>'env_unreadable']);
 $env=[]; foreach(explode("\n",$raw) as $l){$l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue; [$k,$v]=explode('=',$l,2); $env[trim($k)]=trim(trim($v),"'\"");}
 $sk=$env['stripe.secret_live']??''; if($sk==='') jexit(['error'=>'no_key']);
 $get=function($p,$q=[]) use($sk){
   $u='https://api.stripe.com/v1/'.$p.($q?'?'.http_build_query($q):'');
   $ch=curl_init($u);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$sk],CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>8]);
   $b=curl_exec($ch);$c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return ['http'=>$c,'body'=>json_decode((string)$b,true)];
 };
 $out=[];
 $w=$get('webhook_endpoints',['limit'=>20]); $out['webhooks_http']=$w['http']; $out['webhooks']=[];
 if(is_array($w['body'])) foreach(($w['body']['data']??[]) as $x){$out['webhooks'][]=['id'=>$x['id'],'url'=>$x['url'],'status'=>$x['status'],'desc'=>$x['description']??null,'events'=>$x['enabled_events']??[],'api'=>$x['api_version']??null];}
 $cp=$get('coupons',['limit'=>20]); $out['coupons']=[];
 if(is_array($cp['body'])) foreach(($cp['body']['data']??[]) as $x){$out['coupons'][]=['id'=>$x['id'],'name'=>$x['name']??null,'pct'=>$x['percent_off']??null,'amt'=>$x['amount_off']??null,'cur'=>$x['currency']??null,'dur'=>$x['duration'],'months'=>$x['duration_in_months']??null,'valid'=>$x['valid'],'redeemed'=>$x['times_redeemed']??null];}
 $pc=$get('promotion_codes',['limit'=>20]); $out['promo_codes']=[];
 if(is_array($pc['body'])) foreach(($pc['body']['data']??[]) as $x){$out['promo_codes'][]=['code'=>$x['code'],'coupon'=>$x['coupon']['id']??null,'active'=>$x['active']];}
 $pmc=$get('payment_method_configurations',['limit'=>5]); $out['pm_configs']=[];
 if(is_array($pmc['body'])) foreach(($pmc['body']['data']??[]) as $x){$out['pm_configs'][]=['id'=>$x['id'],'name'=>$x['name']??null,'active'=>$x['active']];}
 $b=$get('balance'); if(is_array($b['body'])){$out['balance']=['available'=>array_map(fn($x)=>[$x['currency'],$x['amount']],$b['body']['available']??[]),'pending'=>array_map(fn($x)=>[$x['currency'],$x['amount']],$b['body']['pending']??[])];}
 $ac=$get('accounts',['limit'=>10]); $out['connect']=[];
 if(is_array($ac['body'])) foreach(($ac['body']['data']??[]) as $x){$out['connect'][]=['id'=>$x['id'],'type'=>$x['type']??null,'charges'=>$x['charges_enabled']??null,'payouts'=>$x['payouts_enabled']??null,'country'=>$x['country']??null];}
 $tx=$get('tax/settings'); $out['tax_http']=$tx['http']; if(is_array($tx['body'])) $out['tax']=$tx['body']['status']??$tx['body'];
 $sub=$get('subscriptions',['limit'=>100,'status'=>'all']); $out['subs_http']=$sub['http'];
 if(is_array($sub['body'])){$out['subs_count']=count($sub['body']['data']??[]); $out['subs_has_more']=$sub['body']['has_more']??null;
   $out['subs']=array_map(fn($x)=>['id'=>$x['id'],'status'=>$x['status'],'price'=>($x['items']['data'][0]['price']['id']??null)],array_slice($sub['body']['data']??[],0,10));}
 try{$db=new mysqli($env['database.default.hostname']??'localhost',$env['database.default.username']??'',$env['database.default.password']??'',$env['database.default.database']??'');
  if(!$db->connect_error){$db->set_charset('utf8mb4');
   foreach(['sg_mlm_plans','sg_account_plans'] as $t){$r=$db->query("SELECT * FROM $t"); if($r){$out['db'][$t]=[]; while($row=$r->fetch_assoc())$out['db'][$t][]=$row;}}
  }}catch(\Throwable $e){$out['db_error']=$e->getMessage();}
 jexit($out);
}catch(\Throwable $e){jexit(['fatal'=>$e->getMessage(),'line'=>$e->getLine()]);}
