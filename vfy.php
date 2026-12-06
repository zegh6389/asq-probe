<?php
$root=dirname(__DIR__); $env=[];
foreach (@file($root.'/.env') ?: [] as $l) if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/',$l,$m)) $env[$m[1]]=trim($m[2]," \t\n\r\0\x0B\"'");
$pfx=$env['database.default.DBPrefix']??'sg_';
$my=new mysqli($env['database.default.hostname']??'localhost',$env['database.default.username']??'',$env['database.default.password']??'',$env['database.default.database']??'');
$want=['AddAgentSettingsColumns','WidenSecretColumnsForSealing','AddFishCallDiagnostics','AddAgentCallFlowGraph','CreateSignWellContracts','TrackSignWellBilling','TrackSignWellDelivery','ReconcileSignWellDispatch'];
$in="'".implode("','",array_map(fn($x)=>"App\\\\Database\\\\Migrations\\\\".$x,$want))."'";
$r=$my->query("SELECT class FROM {$pfx}migrations WHERE class IN ($in)");
$got=[]; while($row=$r->fetch_row()) $got[]=substr(strrchr($row[0],'\\'),1);
echo "PR67 migrations applied=".count($got)."/8: ".implode(',',$got)."\n";
foreach(['signwell_templates','signwell_documents','voice_fish_call_events'] as $t){ $q=$my->query("SHOW TABLES LIKE '".$pfx.$t."'"); echo "table $pfx$t ".(($q&&$q->num_rows)?'EXISTS':'missing')."\n"; }
$q=$my->query("SELECT COUNT(*) c FROM {$pfx}signwell_templates"); $c=$q->fetch_assoc(); echo "signwell_templates rows=".$c['c']."\n";
@unlink(__FILE__); echo "self_deleted\n";
