<?php
/* mentalhealthmusic.app light API (no WordPress load). Songs per mood + play stats. Audio itself is served by Cloudflare cache from /a/. */
header('Content-Type: application/json'); header('X-Robots-Tag: noindex');
$P='/var/www/sites/mentalhealthmusic.app/private';
function cat(){ global $P; static $c; if(!$c) $c=json_decode(@file_get_contents($P.'/catalog.json'),true)?:['songs'=>[]]; return $c; }
function byid($u){ foreach(cat()['songs'] as $s) if($s['u']===$u) return $s; return null; }
if($_SERVER['REQUEST_METHOD']==='GET' && ($_SERVER['HTTP_X_MHM']??'')!=='1'){http_response_code(403);exit('{}');}
$moods=['anxious','panicking','sad','grieving','stressed','angry','burnt-out','cant-sleep','lonely','low-self-worth','nervous','cant-focus','need-motivation','need-a-lift','hopeful','calm-grateful'];
if(isset($_GET['mood'])){
  $m=(string)$_GET['mood']; if(!in_array($m,$moods,true)){http_response_code(400);exit('{"err":"mood"}');}
  $n=max(1,min(12,(int)($_GET['n']??8))); $ex=array_flip(array_slice(explode(',',(string)($_GET['ex']??'')),0,200));
  $pool=array_values(array_filter(cat()['songs'],fn($s)=>in_array($m,$s['m'],true)&&!isset($ex[$s['u']])));
  shuffle($pool); $o=[];
  foreach(array_slice($pool,0,$n) as $s) $o[]=['u'=>$s['u'],'t'=>$s['t'],'d'=>$s['d'],'a'=>$s['a'],'c'=>$s['c'],'v'=>$s['v']];
  header('Cache-Control: private, max-age=60'); echo json_encode(['songs'=>$o]); exit;
}
if(isset($_GET['ids'])){ /* favourites: fresh audio paths for saved songs (max 50) */
  $want=array_flip(array_slice(array_filter(explode(',',preg_replace('/[^a-f0-9,-]/','',(string)$_GET['ids']))),0,50)); $o=[];
  foreach(cat()['songs'] as $s) if(isset($want[$s['u']])) $o[$s['u']]=['u'=>$s['u'],'t'=>$s['t'],'d'=>$s['d'],'a'=>$s['a'],'c'=>$s['c'],'v'=>$s['v']];
  header('Cache-Control: private, max-age=60'); echo json_encode(['songs'=>array_values(array_filter(array_map(fn($u)=>$o[$u]??null,array_keys($want))))]); exit;
}
if(isset($_GET['lyr'])){
  $u=preg_replace('/[^a-f0-9-]/','',(string)$_GET['lyr']); if(!byid($u)){http_response_code(404);exit('{}');}
  $d=new PDO('sqlite:'.$P.'/lyrics.sqlite'); $st=$d->prepare('select l from ly where u=?'); $st->execute([$u]);
  header('Cache-Control: public, max-age=86400'); echo json_encode(['l'=>(string)$st->fetchColumn()]); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
  $in=json_decode(file_get_contents('php://input'),true)?:[]; $k=['play'=>'plays','full'=>'full_listens','skip'=>'skips','fav'=>'favs','unfav'=>'favs'][$in['e']??'']??null; $dlt=($in['e']??'')==='unfav'?-1:1;
  $raw=(string)($in['u']??''); $u=preg_replace('/[^a-f0-9-]/','',$raw);
  $hour=''; if(preg_match('/^hour:([a-z0-9_]+)$/',$raw,$m)){ $hour=$m[1]; $u='hour:'.$hour; }
  elseif(!$k||!byid($u)){http_response_code(400);exit('{}');}
  if($hour && !$k){http_response_code(400);exit('{}');}

function play_salt(){ global $P; $f=$P.'/.play_salt'; if(!is_file($f)){@file_put_contents($f,bin2hex(random_bytes(16))); @chmod($f,0600);} return trim(@file_get_contents($f)?:''); }
function play_rec($u,$k,$dlt){
  global $P;
  try{
    if(!is_dir($P)) @mkdir($P,0750,true);
    $db=$P.'/stats.sqlite';
    $e=new PDO('sqlite:'.$db); $e->setAttribute(PDO::ATTR_TIMEOUT,3); $e->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $e->exec('PRAGMA journal_mode=WAL');
    $e->exec('create table if not exists stats(uuid text primary key,plays int default 0,full_listens int default 0,skips int default 0,last text,favs int default 0)');
    try{$e->exec('alter table stats add column favs int default 0');}catch(Throwable $t){}
    $e->exec('create table if not exists daily(day text,uuid text,plays int default 0,full_listens int default 0,skips int default 0,favs int default 0,primary key(day,uuid))');
    $e->exec('create table if not exists listeners(day text,vh text,uuid text,primary key(day,vh,uuid))');
    $e->prepare("insert into stats(uuid,$k,last) values(?,$dlt,datetime('now')) on conflict(uuid) do update set $k=max(0,$k+($dlt)),last=datetime('now')")->execute([$u]);
    if($dlt>0){ $e->prepare("insert into daily(day,uuid,$k) values(date('now'),?,1) on conflict(day,uuid) do update set $k=$k+1")->execute([$u]);
      $ip=(string)($_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['HTTP_X_FORWARDED_FOR']??$_SERVER['REMOTE_ADDR']??'');
      $ip=trim(explode(',',$ip)[0]); $ua=substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,180);
      $vh=substr(hash('sha256',play_salt().'|'.$ip.'|'.$ua),0,16);
      if($vh) $e->prepare("insert or ignore into listeners(day,vh,uuid) values(date('now'),?,?)")->execute([$vh,$u]);
    }
    @chmod($db,0664);
  }catch(Throwable $t){}
}

  play_rec($u,$k,$dlt);
  exit('{"ok":1}');
}
http_response_code(400); echo '{}';
