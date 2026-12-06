<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$src  = $root . '/rel67';
if (!is_dir($src)) { echo "NO SRC\n"; exit(1); }
$skipTopDirs = ['.git','.github','rel67','writable','uploads','asqprobe','cgi-bin','.well-known'];
$skipNames = ['.env','.env.persistent','error_log','.ftpquota'];
$copied=0; $skipped=0; $errors=[];
function walk($dir,$rel,&$copied,&$skipped,&$errors,$root,$skipTopDirs,$skipNames){
  foreach (scandir($dir) as $n){
    if ($n==='.'||$n==='..') continue;
    $p="$dir/$n"; $r = $rel===''?$n:"$rel/$n";
    if ($rel==='' && in_array($n,$skipTopDirs,true)){ $skipped++; continue; }
    if (in_array($n,$skipNames,true) || str_starts_with($n,'.env')){ $skipped++; continue; }
    if (is_dir($p)){
       if (!is_dir("$root/$r")) { if(!@mkdir("$root/$r",0755,true)) { $errors[]="mkdir $r"; continue; } }
       walk($p,$r,$copied,$skipped,$errors,$root,$skipTopDirs,$skipNames);
    } else {
       $d="$root/$r";
       if (!is_dir(dirname($d))) @mkdir(dirname($d),0755,true);
       if (@copy($p,$d)) { @chmod($d,0644); $copied++; } else { $errors[]="copy $r"; }
    }
  }
}
walk($src,'',$copied,$skipped,$errors,$root,$skipTopDirs,$skipNames);
$check = ['app/Services/CallFlow/CallFlowCompiler.php','app/Controllers/ContractsController.php','public/cdn/call_flow_editor.js','index.php'];
foreach($check as $c){ printf("%s src=%s dst=%s\n",$c,@filesize("$src/$c"),@filesize("$root/$c")); }
echo "copied=$copied skipped=$skipped errors=".count($errors)."\n";
if($errors) echo implode("\n",array_slice($errors,0,10))."\n";
