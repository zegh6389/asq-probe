<?php
$e=[];foreach(file('/home/u408967787/domains/asksquirrel.tech/.env.persistent',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){$l=trim($l);if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue;[$k,$v]=explode('=',$l,2);$v=trim($v);if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0])$v=substr($v,1,-1);$e[trim($k)]=$v;}
$d=new PDO('mysql:host='.($e['database.default.hostname']??'localhost').';dbname='.($e['database.default.database']??'').';charset=utf8mb4',$e['database.default.username']??'',$e['database.default.password']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$o=[];$o['ledger']=$d->query('SELECT id,userID,credits,log,session_id,seconds,created_at FROM sg_credits_logs ORDER BY id DESC LIMIT 4')->fetchAll(PDO::FETCH_ASSOC);
$o['bal']=$d->query('SELECT userID,email,credit_point FROM sg_users WHERE userID IN (14,17)')->fetchAll(PDO::FETCH_ASSOC);
$o['settle']=$d->query('SELECT * FROM sg_voice_fish_settlements ORDER BY session_id DESC LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($o,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);