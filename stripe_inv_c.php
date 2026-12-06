<?php
@set_time_limit(120);
function jexit($a){echo json_encode($a,JSON_UNESCAPED_SLASHES);exit;}
try{
 $root='/home/u408967787/domains/asksquirrel.tech/public_html';
 $raw=@file_get_contents($root.'/.env'); if($raw===false) jexit(['error'=>'env_unreadable']);
 $env=[]; foreach(explode("\n",$raw) as $l){$l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue; [$k,$v]=explode('=',$l,2); $env[trim($k)]=trim(trim($v),"'\"");}
 $sk=$env['stripe.secret_live']??''; if($sk==='') jexit(['error'=>'no_key']);
 $get=function($p,$q=[]) use($sk){$u='https://api.stripe.com/v1/'.$p.($q?'?'.http_build_query($q):'');
  $ch=curl_init($u);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$sk],CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>8]);
  $b=curl_exec($ch);$c=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return ['http'=>$c,'body'=>json_decode((string)$b,true)];};
 $out=[];
 foreach(['we_1UgFnYEa701YYAN3GWIm4juK','we_1UejqWEa701YYAN3ZW2CA8BM'] as $id){
  $w=$get('webhook_endpoints/'.$id);
  if(is_array($w['body'])){$x=$w['body'];$out['wh'][$id]=['url'=>$x['url'],'status'=>$x['status'],'connect'=>$x['connect']??null,'livemode'=>$x['livemode']??null,'events'=>$x['enabled_events']??[],'api'=>$x['api_version']??null,'desc'=>$x['description']??null];}
  else $out['wh'][$id]=['http'=>$w['http']];
 }
 $pmd=$get('payment_method_domains',['limit'=>10]); $out['pm_domains_http']=$pmd['http'];
 if(is_array($pmd['body'])){$out['pm_domains']=array_map(fn($x)=>['domain'=>$x['domain_name'],'apple'=>$x['apple_pay']['status']??null,'google'=>$x['google_pay']['status']??null,'enabled'=>$x['enabled']],$pmd['body']['data']??[]);}
 $bp=$get('billing_portal/configurations',['limit'=>5]); $out['portal_http']=$bp['http'];
 if(is_array($bp['body'])){$out['portal']=array_map(fn($x)=>['id'=>$x['id'],'active'=>$x['active'],'default'=>$x['is_default'],'features'=>$x['features']??null],$bp['body']['data']??[]);}
 $tr=$get('tax/registrations',['limit'=>10]); $out['tax_reg_http']=$tr['http'];
 if(is_array($tr['body'])){$out['tax_regs']=array_map(fn($x)=>['country'=>$x['country'],'state'=>$x['country_options'][$x['country']]['state']??null,'status'=>$x['status'],'active_from'=>$x['active_from']??null],$tr['body']['data']??[]);}
 $a=$get('account'); if(is_array($a['body'])){$s=$a['body']['settings']??[];$out['settings']=['branding'=>$s['branding']??null,'invoices'=>$s['invoices']??null,'card_payments'=>$s['card_payments']??null];$out['biz_type']=$a['body']['business_type']??null;$out['company']=$a['body']['company']??null;$out['individual']=isset($a['body']['individual'])?'present':null;$out['tos']=$a['body']['tos_acceptance']['date']??null;}
 jexit($out);
}catch(\Throwable $e){jexit(['fatal'=>$e->getMessage(),'line'=>$e->getLine()]);}
