<?php
$e=[];foreach(file('/home/u408967787/domains/asksquirrel.tech/.env.persistent',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){$l=trim($l);if($l===''||$l[0]==='#'||strpos($l,'=')===false)continue;[$k,$v]=explode('=',$l,2);$v=trim($v);if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0])$v=substr($v,1,-1);$e[trim($k)]=$v;}
$d=new PDO('mysql:host='.($e['database.default.hostname']??'localhost').';dbname='.($e['database.default.database']??'').';charset=utf8mb4',$e['database.default.username']??'',$e['database.default.password']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$o=[];$o['cols']=array_map(fn($c)=>$c['Field'],$d->query('SHOW COLUMNS FROM sg_voice_fish_call_events')->fetchAll(PDO::FETCH_ASSOC));
$o['rows']=$d->query('SELECT * FROM sg_voice_fish_call_events ORDER BY event_time DESC LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
$o['cnt']=$d->query('SELECT COUNT(*) c FROM sg_voice_fish_call_events')->fetch(PDO::FETCH_ASSOC)['c'];
$o['max']=$d->query('SELECT MAX(event_time) m FROM sg_voice_fish_call_events')->fetch(PDO::FETCH_ASSOC)['m'];
echo json_encode($o,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);