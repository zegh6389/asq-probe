<?php
$e=[];foreach(file('/home/u408967787/domains/asksquirrel.tech/.env.persistent',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){$l=trim($l);if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue;[$k,$v]=explode('=',$l,2);$v=trim($v);if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0])$v=substr($v,1,-1);$e[trim($k)]=$v;}
$d=new PDO('mysql:host='.($e['database.default.hostname']??'localhost').';dbname='.($e['database.default.database']??'').';charset=utf8mb4',$e['database.default.username']??'',$e['database.default.password']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$o=[];
$o['convs']=$d->query('SELECT id,sub_account_id,channel,external_session_id,last_message_at,created_at FROM sg_conversations ORDER BY last_message_at DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
$o['msgs']=$d->query('SELECT conversation_id,role,LEFT(content,120) c,created_at FROM sg_messages ORDER BY id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC);
$o['act']=$d->query('SELECT * FROM sg_voice_fish_activity ORDER BY occurred_at DESC LIMIT 4')->fetchAll(PDO::FETCH_ASSOC);
$o['settle']=$d->query('SELECT * FROM sg_voice_fish_settlements ORDER BY created_at DESC LIMIT 4')->fetchAll(PDO::FETCH_ASSOC);
$o['sess_today']=$d->query("SELECT COUNT(*) c FROM sg_voice_fish_activity WHERE occurred_at>='2026-12-05'")->fetch(PDO::FETCH_ASSOC)['c'];
echo json_encode($o,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);