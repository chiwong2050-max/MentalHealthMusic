<?php
/* Shared music hero box on homepages (music-hero-20261105 + nowpbrand-20261106 + songsbtn-20261106). Undo: /root/bk/songsbtn-20261106/UNDO.sh */
if(!defined('ABSPATH')) exit;
if(!function_exists('mh_cfg')){
function mh_cfg(){ $h=preg_replace('/^www\./','',strtolower(parse_url(home_url(),PHP_URL_HOST)));
 $C=[
 'reiki.cn'=>['🎵 Free Reiki music &amp; session timer','Calm relaxation music for self-practice or client sessions — free, no sign-up.','▶ Play free Reiki music','/reiki-music/','Open practice tools','/practice/','#2b7a66','#e6f4ef','#eef0fb'],
 'therapies.place'=>['🎵 Free calm session music','Relaxing music with a treatment timer for holistic sessions — free, no sign-up.','▶ Play free session music','/session-music/','Find a therapy','/','#5b6bb5','#eef0fb','#f3eefa'],
 'massagetherapy.place'=>['🎵 Free massage music','Calm background music with a session timer for massage — free, no sign-up.','▶ Play free massage music','/session-music/','Find a massage therapist','/','#a0613b','#fbf1e8','#f6eee6'],
 'mentalhealthmusic.app'=>['🎵 Free calm music for everyday wellbeing','Gentle songs and hour-long calm tracks to help you unwind — free, no sign-up.','▶ Play free calm music','/songs/','1-hour calm music','/free-1-hour-calm-music/','#3b7ea1','#e8f3f9','#eef0fb'],
 'pocketfaith.app'=>['🎵 Free worship music','Peaceful worship songs for prayer, reflection and the whole family — free, no sign-up.','▶ Play free worship music','/songs/','Free prayer music','/free-prayer-music/','#7a5a2b','#fbf4e6','#f3eefa'],
 'beautytherapy.app'=>['🎵 Free spa & beauty music','Calm background music for treatments and quiet beauty rituals — free, no sign-up.','▶ Play free spa music','/free-spa-music/','♫ Browse songs','/songs/','#a0613b','#fbf1e8','#f6eee6'],
 'opencare.help'=>['🎵 Free calm music for carers','Gentle tracks for rest breaks and quiet evenings — free, no sign-up.','▶ Play free calm music','/free-calm-music/','♫ Browse songs','/songs/','#3b7ea1','#e8f3f9','#eef0fb'],
 'findacarer.app'=>['🎵 Free calm music for carers','Gentle tracks for rest and quiet moments — free, no sign-up.','▶ Play free calm music','/free-calm-music/','♫ Browse songs','/songs/','#3b7ea1','#e8f3f9','#eef0fb'],
 'ourfaith.app'=>['🎵 Free prayer & worship music','Peaceful instrumental music for prayer and quiet time — free, no sign-up.','▶ Play free prayer music','/free-prayer-music/','♫ Browse songs','/songs/','#7a5a2b','#fbf4e6','#f3eefa'],
 'openchildcare.org'=>['🎵 Free quiet-time music','Gentle wordless tracks for nap time and settling — free, child-safe, no lyrics.','▶ Play free quiet-time music','/free-quiet-time-music/','♫ Lullabies','/songs/','#5b8a6b','#eef6f0','#f3eefa'],
 'listenaudio.app'=>['🎵 Free original music','Relaxing, worship, meditation and kids songs made for ListenAudio — free, no sign-up.','▶ Play original music','/original-music/','Browse all music','/music/','#6b4eff','#eef0ff','#f3eefa'],
 ]; return $C[$h]??null; }
}
if(!function_exists('mh_solid')){
function mh_solid($hex){
  $hex=ltrim((string)$hex,'#');
  if(strlen($hex)===3) $hex=$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
  if(!preg_match('/^[0-9a-fA-F]{6}$/',$hex)) return '#165a4c';
  $r=hexdec(substr($hex,0,2)); $g=hexdec(substr($hex,2,2)); $b=hexdec(substr($hex,4,2));
  $lum=function($r,$g,$b){ $f=function($c){ $c=$c/255.0; return $c<=0.04045?$c/12.92:pow(($c+0.055)/1.055,2.4); }; return 0.2126*$f($r)+0.7152*$f($g)+0.0722*$f($b); };
  for($i=0;$i<24;$i++){ if((1.05)/($lum($r,$g,$b)+0.05)>=4.55) break; $r=max(0,(int)floor($r*0.88)); $g=max(0,(int)floor($g*0.88)); $b=max(0,(int)floor($b*0.88)); }
  return sprintf('#%02x%02x%02x',$r,$g,$b);
}
}
if(!function_exists('mh_box_html')){
function mh_box_html(){ $c=mh_cfg(); if(!$c) return '';
 list($t,$l,$pl,$pu,$sl,$su,$a,$g1,$g2)=$c;
 $solid=function_exists('mh_solid')?mh_solid($a):$a;
 $html='<style id="mh-css">.mh-box{background:linear-gradient(135deg,'.$g1.','.$g2.');border:1px solid rgba(0,0,0,.10);border-radius:18px;padding:22px 20px;margin:18px auto 24px;max-width:960px;text-align:center;box-shadow:0 4px 18px rgba(0,0,0,.06);box-sizing:border-box;color:#14332c!important}.mh-box .mh-t{margin:0 0 6px;font-size:1.45em;line-height:1.3;color:#14332c!important}.mh-box .mh-p{margin:0 0 16px;color:#2a403a!important;opacity:1}.mh-box .mh-b{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin:0}.mh-box .mh-btn{display:inline-block;padding:13px 24px;border-radius:999px;font-weight:600;text-decoration:none!important;font-size:1.05em;line-height:1.2;border:2px solid '.$solid.'}.mh-box .mh-1,.mh-box a.mh-1{background:'.$solid.'!important;color:#fff!important;border-color:'.$solid.'!important}.mh-box .mh-1:hover{filter:brightness(.92)}.mh-box .mh-2,.mh-box a.mh-2{background:transparent!important;color:'.$solid.'!important;border-color:'.$solid.'!important}.mh-box .mh-btn:focus-visible{outline:3px solid #f2b84b;outline-offset:2px}@media(max-width:520px){.mh-box .mh-btn{display:block;width:100%;box-sizing:border-box}}@media(prefers-color-scheme:dark){html:not([data-bx-mode="light"]) .mh-box{background:linear-gradient(135deg,#15302b,#1a2428)!important;color:#e9f3ef!important;border-color:#2c4a44!important;box-shadow:0 4px 18px rgba(0,0,0,.35)}html:not([data-bx-mode="light"]) .mh-box .mh-t{color:#e9f3ef!important}html:not([data-bx-mode="light"]) .mh-box .mh-p{color:#c5ddd6!important;opacity:1}html:not([data-bx-mode="light"]) .mh-box .mh-1,html:not([data-bx-mode="light"]) .mh-box a.mh-1{background:'.$solid.'!important;color:#fff!important;border-color:'.$solid.'!important}html:not([data-bx-mode="light"]) .mh-box .mh-2,html:not([data-bx-mode="light"]) .mh-box a.mh-2{background:transparent!important;color:#d4efe6!important;border-color:#9ad4c4!important}}html[data-bx-mode="dark"] .mh-box{background:linear-gradient(135deg,#15302b,#1a2428)!important;color:#e9f3ef!important;border-color:#2c4a44!important;box-shadow:0 4px 18px rgba(0,0,0,.35)}html[data-bx-mode="dark"] .mh-box .mh-t{color:#e9f3ef!important}html[data-bx-mode="dark"] .mh-box .mh-p{color:#c5ddd6!important;opacity:1}html[data-bx-mode="dark"] .mh-box .mh-1,html[data-bx-mode="dark"] .mh-box a.mh-1{background:'.$solid.'!important;color:#fff!important;border-color:'.$solid.'!important}html[data-bx-mode="dark"] .mh-box .mh-2,html[data-bx-mode="dark"] .mh-box a.mh-2{background:transparent!important;color:#d4efe6!important;border-color:#9ad4c4!important}</style>';
 $html.='<div class="mh-box" id="mh-box"><h2 class="mh-t">'.$t.'</h2><p class="mh-p">'.$l.'</p><p class="mh-b"><a class="mh-btn mh-1" href="'.esc_url($pu).'">'.$pl.'</a><a class="mh-btn mh-2" href="'.esc_url($su).'">'.$sl.'</a></p></div>';
 return $html;
}
}
add_action('wp_footer',function(){ if(!is_front_page()&&!is_home()) return; if(!mh_cfg()||is_paged()) return;
 echo mh_box_html();
 echo '<script>(function(){var b=document.getElementById("mh-box");if(!b)return;var m=document.querySelector("main .entry-content,main .wp-block-post-content,.entry-content,main,#main,#content,.oc,.oc-home,.mt,.bt-home,.fac-home");if(!m)return;var h=m.querySelector("h1");var p=h&&h.nextElementSibling&&h.nextElementSibling.tagName=="P"?h.nextElementSibling:h;if(p&&p.parentNode)p.parentNode.insertBefore(b,p.nextSibling);else m.insertBefore(b,m.firstChild);})();</script>';
}, 20);
/* Inject into custom full-HTML renderers that skip wp_footer (opencare etc.) */
add_action('template_redirect', function(){
  if(is_admin()||wp_doing_ajax()||(defined('REST_REQUEST')&&REST_REQUEST)) return;
  if(!mh_cfg()) return;
  $uri=trim(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH),'/');
  if($uri!=='') return; // homepage only
  ob_start(function($h){
    if($h===null||$h===false) return $h;
    if(strpos($h,'id="mh-box"')!==false) return $h; if(stripos($h,'<body')===false && stripos($h,'<html')===false) return $h; /* qa-fixer-20261211: never touch JSON/XML */
    $box=mh_box_html();
    if(!$box) return $h;
    // Prefer after first </h1>
    if(preg_match('/<\/h1>/i',$h)){
      return preg_replace('/<\/h1>/i','</h1>'.$box, $h, 1);
    }
    if(stripos($h,'</body>')!==false){
      return preg_replace('/<\/body>/i',$box.'</body>',$h,1);
    }
    return $h.$box;
  });
}, 0);

/* player-preload-20261107: readable long-track homepage buttons */
add_action('wp_head',function(){if(!is_front_page()&&!is_home())return;echo '<!--noptimize--><style id="aw-longtrack-buttons">a[href="/free-prayer-music/"]:not(.mh-btn),a[href="/free-1-hour-calm-music/"]:not(.mh-btn),a[href="/reiki-music/"]:not(.mh-btn){display:inline-block!important;background:#fff5de!important;color:#24323a!important;border:2px solid #b8944d!important;border-radius:999px!important;padding:12px 22px!important;font-weight:700!important;text-decoration:none!important;box-sizing:border-box}a[href="/free-prayer-music/"]:not(.mh-btn):focus-visible,a[href="/free-1-hour-calm-music/"]:not(.mh-btn):focus-visible,a[href="/reiki-music/"]:not(.mh-btn):focus-visible{outline:3px solid #50b9ff;outline-offset:3px}@media(max-width:520px){a[href="/free-prayer-music/"]:not(.mh-btn),a[href="/free-1-hour-calm-music/"]:not(.mh-btn),a[href="/reiki-music/"]:not(.mh-btn){width:100%!important;text-align:center}}@media(prefers-color-scheme:dark){html:not([data-bx-mode="light"]) a[href="/free-prayer-music/"]:not(.mh-btn),html:not([data-bx-mode="light"]) a[href="/free-1-hour-calm-music/"]:not(.mh-btn),html:not([data-bx-mode="light"]) a[href="/reiki-music/"]:not(.mh-btn){background:#165a4c!important;color:#fff!important;border-color:#165a4c!important}}html[data-bx-mode="dark"] a[href="/free-prayer-music/"]:not(.mh-btn),html[data-bx-mode="dark"] a[href="/free-1-hour-calm-music/"]:not(.mh-btn),html[data-bx-mode="dark"] a[href="/reiki-music/"]:not(.mh-btn){background:#165a4c!important;color:#fff!important;border-color:#165a4c!important}</style><!--/noptimize-->';},99);
