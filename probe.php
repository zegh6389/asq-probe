<?php
$res=['step'=>'start'];
try{
  $env=[]; $envFile=null;
  foreach(['/home/u408967787/domains/asksquirrel.tech/.env.persistent'] as $c){ if(@is_readable($c)){$envFile=$c;break;} }
  if($envFile) foreach(@file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){
    $l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false) continue;
    list($k,$v)=explode('=',$l,2); $k=trim($k); $v=trim($v);
    if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0]) $v=substr($v,1,-1);
    $env[$k]=$v;
  }
  $pdo=new PDO("mysql:host=".($env['database.default.hostname']??'localhost').";dbname=".($env['database.default.database']??'').";charset=utf8mb4",
    $env['database.default.username']??'', $env['database.default.password']??'', [PDO::ATTR_TIMEOUT=>10,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $out=[];
  $out['now']=$pdo->query("SELECT NOW() n, @@session.time_zone tz")->fetch(PDO::FETCH_ASSOC);
  // distinct recent sessions
  $sql="SELECT reference, MAX(event_time) last_event, COUNT(*) events,
          SUBSTRING_INDEX(GROUP_CONCAT(status ORDER BY event_time DESC),',',1) status,
          SUBSTRING_INDEX(GROUP_CONCAT(ended_reason ORDER BY event_time DESC),',',1) ended_reason,
          SUBSTRING_INDEX(GROUP_CONCAT(duration_seconds ORDER BY event_time DESC),',',1) dur,
          SUBSTRING_INDEX(GROUP_CONCAT(direction ORDER BY event_time DESC),',',1) dir,
          SUBSTRING_INDEX(GROUP_CONCAT(session_type ORDER BY event_time DESC),',',1) stype,
          SUBSTRING_INDEX(GROUP_CONCAT(agent_id ORDER BY event_time DESC),',',1) agent_id,
          SUBSTRING_INDEX(GROUP_CONCAT(caller_number ORDER BY event_time DESC),',',1) caller,
          SUBSTRING_INDEX(GROUP_CONCAT(summary ORDER BY event_time DESC),',',1) summary
        FROM sg_voice_fish_call_events GROUP BY reference ORDER BY last_event DESC LIMIT 12";
  $out['sessions']=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  $out['events_today']=$pdo->query("SELECT COUNT(*) c FROM sg_voice_fish_call_events WHERE event_time >= CURDATE()")->fetch(PDO::FETCH_ASSOC)['c'];
  $out['max_event']=$pdo->query("SELECT MAX(event_time) m FROM sg_voice_fish_call_events")->fetch(PDO::FETCH_ASSOC)['m'];
  $out['agents']=$pdo->query("SELECT agent_id,agent_name,user_id,sub_account_id,status,is_managed FROM sg_agents ORDER BY agent_id")->fetchAll(PDO::FETCH_ASSOC);
}catch(Throwable $e){ $res['error']=get_class($e).': '.$e->getMessage(); }
$res['data']=$out??[];
$txt=json_encode($res, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
@file_put_contents(__DIR__.'/out.txt',$txt);
echo $txt;
