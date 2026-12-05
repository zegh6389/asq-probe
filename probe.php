<?php
// read-only diagnostics v2: recent call logs
$env = [];
$cands = ['/home/u408967787/domains/asksquirrel.tech/.env.persistent','/home/u408967787/domains/asksquirrel.tech/public_html/.env',__DIR__.'/../.env'];
$envFile = null;
foreach ($cands as $c) { if (@is_readable($c)) { $envFile = $c; break; } }
if ($envFile) foreach (@file($envFile, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line) {
  $line = trim($line); if ($line==='' || $line[0]==='#' || strpos($line,'=')===false) continue;
  list($k,$v)=explode('=',$line,2); $k=trim($k); $v=trim($v);
  if (strlen($v)>1 && ($v[0]==='"'||$v[0]==="'") && substr($v,-1)===$v[0]) $v=substr($v,1,-1);
  $env[$k]=$v;
}
$host=$env['database.default.hostname']??'localhost'; $user=$env['database.default.username']??'';
$pass=$env['database.default.password']??''; $db=$env['database.default.database']??'';
$out=['ts'=>gmdate('c'),'db'=>$db];
try { $pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[PDO::ATTR_TIMEOUT=>10,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); }
catch (Throwable $e) { echo json_encode(['error'=>'connect: '.$e->getMessage()]); exit; }

function rows($pdo,$sql,$max=40){
  $r=[];
  foreach($pdo->query($sql,PDO::FETCH_ASSOC) as $row){
    $c=[];
    foreach($row as $k=>$v){ if(is_string($v)&&strlen($v)>400) $v=substr($v,0,400).'...['.strlen($v).'b]'; $c[$k]=$v; }
    $r[]=$c; if(count($r)>=$max) break;
  }
  return $r;
}

$out['tables_message_like']=[];
foreach($pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM) as $t){
  if(preg_match('/(message|chat|lead|contact|customer)/i',$t[0])) $out['tables_message_like'][]=$t[0];
}

$out['fish_activity_recent']=rows($pdo,"SELECT * FROM sg_voice_fish_activity ORDER BY occurred_at DESC LIMIT 25");
$out['fish_call_events_recent']=rows($pdo,"SELECT * FROM sg_voice_fish_call_events ORDER BY event_time DESC LIMIT 40");
$out['agent_call_logs_recent']=rows($pdo,"SELECT logID,agentID,userID,platform,endedReason,consume,response,transcript,insTime,FROM_UNIXTIME(CAST(insTime AS UNSIGNED)) AS ins_dt FROM sg_agent_call_logs ORDER BY CAST(insTime AS UNSIGNED) DESC LIMIT 25");
$out['vapi_logs_recent']=rows($pdo,"SELECT id,userID,agent_name,call_id,platform,created_at,duration_ms,ended_reason,call_status,summary,LEFT(transcript,800) AS transcript_head,recording_url FROM sg_vapi_logs ORDER BY id DESC LIMIT 10");
$out['voice_conversations_recent']=rows($pdo,"SELECT conversation_id,user_id,agent_id,channel,status,last_message_at,message_count,session_started_at,external_session_id,metadata,LEFT(last_message_preview,500) AS preview FROM sg_conversations WHERE channel='voice' ORDER BY last_message_at DESC LIMIT 15");
$out['conversations_recent_all']=rows($pdo,"SELECT conversation_id,user_id,agent_id,channel,status,last_message_at,message_count,external_session_id FROM sg_conversations ORDER BY last_message_at DESC LIMIT 15");
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
