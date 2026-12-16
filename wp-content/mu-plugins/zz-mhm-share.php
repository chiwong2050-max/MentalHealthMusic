<?php
/* Share buttons + per-song deep links with server-side og tags (share-20261103). Undo: delete this file, /aw-share.js, /mhm-share.js, /og-song.php (see /root/bk/share-20261103/UNDO.txt) */
function mhms_song($u){ $u=preg_replace('/[^a-f0-9-]/','',(string)$u); if(strlen($u)<30) return null; $c=json_decode(@file_get_contents(dirname(ABSPATH).'/private/catalog.json'),true)?:['songs'=>[]]; foreach($c['songs'] as $s) if($s['u']===$u) return $s; return null; }
function mhms_hour($f){ foreach(json_decode(@file_get_contents(dirname(ABSPATH).'/private/hour.json'),true)?:[] as $t) if(($t['f']??'')===(string)$f) return $t; return null; }
function mhms_og($h,$og){ $e=fn($s)=>esc_attr($s);
  $set=function($h,$attr,$k,$v) use($e){ $re='~<meta (property|name)="'.preg_quote($k,'~').'" content="[^"]*"\s*/?>~'; $tag='<meta '.$attr.'="'.$k.'" content="'.$e($v).'">';
    if(preg_match($re,$h)) return preg_replace($re,str_replace(['\\','$'],['\\\\','\$'],$tag),$h,1); return preg_replace('~</head>~',str_replace(['\\','$'],['\\\\','\$'],$tag)."\n</head>",$h,1); };
  foreach([['property','og:title',$og['t']],['property','og:description',$og['d']],['property','og:url',$og['u']],['property','og:image',$og['i']],['name','twitter:title',$og['t']],['name','twitter:description',$og['d']],['name','twitter:image',$og['i']],['name','twitter:card','summary_large_image'],['property','og:image:width','1200'],['property','og:image:height','630'],['property','og:image:type','image/png'],['property','og:image:alt',$og['t']]] as $x) $h=$set($h,$x[0],$x[1],$x[2]); /*MHMCANON*/ $h=preg_replace('~<link rel="canonical" href="[^"]*">~','<link rel="canonical" href="'.esc_url($og['u']).'">',$h,1); $h=str_replace("<meta name='robots' content='noindex, nofollow' />",'',$h);
  return $h; }
add_action('template_redirect',function(){
  if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['awpwa']) || !function_exists('mhm_route')) return;
  if (stripos((string)($_SERVER['HTTP_USER_AGENT']??''),'aw-og-card')!==false) return;
  $r=mhm_route(); $og=null; $ok=false;
  if (preg_match('~^mood/[a-z-]+$~',$r) || $r==='favourites') { $ok=true;
    if (isset($_GET['song']) && ($s=mhms_song($_GET['song']))) $og=['t'=>$s['t'].' - Mental Health Music','d'=>'Listen free: "'.$s['t'].'", an original song on Mental Health Music. No account needed. Not medical advice.','u'=>home_url('/'.$r.'/?song='.$s['u']),'i'=>home_url('/og-song.php?u='.$s['u'])]; }
  elseif ($r==='free-1-hour-calm-music') { $ok=true;
    if (isset($_GET['id']) && ($t=mhms_hour($_GET['id']))) $og=['t'=>$t['t'].' - free 1-hour calm music','d'=>$t['d'].' Free to listen, no account.','u'=>home_url('/free-1-hour-calm-music/?id='.$t['f']),'i'=>home_url('/og-song.php?h='.$t['f'])]; }
  if (!$ok) return;
  ob_start(function($h) use($og){ if(stripos($h,'</body>')===false) return $h; if($og) $h=mhms_og($h,$og);
    return preg_replace('~</body>~i','<script defer src="/aw-share.js?v=1"></script><script defer src="/mhm-share.js?v=2"></script></body>',$h,1); });
},0);
