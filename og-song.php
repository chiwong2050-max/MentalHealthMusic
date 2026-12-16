<?php
/* Share card (share-20261103): /og-song.php?u=<song uuid> or ?h=<1-hour track id> */
$P=dirname(__DIR__).'/private'; require $P.'/ogcard.php';
/* aw-504-20261105: max 2 concurrent renders shared with og-card */
$ogl=null; for($i=0;$i<2;$i++){$fh=fopen(sys_get_temp_dir().'/aw-ogc-'.$i.'.lock','c'); if($fh&&flock($fh,LOCK_EX|LOCK_NB)){$ogl=$fh;break;} if($fh)fclose($fh);}
$serve_busy=function($c){ if(is_file($c)&&filesize($c)>1000){ogc_out($c);exit;} http_response_code(503);header('Retry-After: 600');exit; };
if(isset($_GET['h'])){ $f=preg_replace('/[^a-z0-9_]/','',(string)$_GET['h']); $t=null; foreach(json_decode(@file_get_contents($P.'/hour.json'),true)?:[] as $x) if($x['f']===$f){$t=$x;break;}
  if(!$t){http_response_code(404);exit;} $cache=$P.'/og-cache/h-'.$f.'.png';
  if(is_file($cache)&&filesize($cache)>1000){ogc_out($cache);exit;}
  if(!$ogl)$serve_busy($cache);
  ogc_render($cache,$t['t'],'Free 1-hour calm music · '.$t['d'],'mentalhealthmusic.app',null,[60,70,130]); exit; }
$u=preg_replace('/[^a-f0-9-]/','',(string)($_GET['u']??'')); $s=null;
if(strlen($u)>=30) foreach((json_decode(@file_get_contents($P.'/catalog.json'),true)?:['songs'=>[]])['songs'] as $x) if($x['u']===$u){$s=$x;break;}
if(!$s){http_response_code(404);exit;}
$cache=$P.'/og-cache/'.$u.'.png';
if(is_file($cache)&&filesize($cache)>1000){ogc_out($cache);exit;}
if(!$ogl)$serve_busy($cache);
$cov=@file_get_contents('http://127.0.0.1:8597/'.$u.'/cover.jpeg',false,stream_context_create(['http'=>['timeout'=>5]]));
ogc_render($cache,$s['t'],'Original song · listen free, no account','mentalhealthmusic.app',$cov?:null,[70,60,130]);
