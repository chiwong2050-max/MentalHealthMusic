<?php
/* Plugin Name: App reminder (opt-in web push, one a day or one a week). Shared file, 2026-11-12 (t2587, t2635u funfacts.zone). Sender: /root/ops/push/send.py (root cron, hourly). Undo: /root/bk/push-reminders-20261111/UNDO.sh */
if (!defined('ABSPATH')) exit;
define('AWR_V', '1');
function awr_host(){ return preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST))); }
function awr_cfg(){
  static $c=null; if($c!==null) return $c;
  $us=['AL','AK','AZ','AR','CA','CO','CT','DE','DC','FL','GA','HI','ID','IL','IN','IA','KS','KY','LA','ME','MD','MA','MI','MN','MS','MO','MT','NE','NV','NH','NJ','NM','NY','NC','ND','OH','OK','OR','PA','RI','SC','SD','TN','TX','UT','VT','VA','WA','WV','WI','WY'];
  $au=['ACT','NSW','NT','QLD','SA','TAS','VIC','WA'];
  $all=[
    'mentalhealthmusic.app'=>['k'=>'mhm','name'=>'Mental Health Music','h'=>20,'w'=>0,'hours'=>[7,8,9,12,17,18,19,20,21,22],
      'head'=>'A gentle evening check-in','lead'=>'One calm track a day, at the time you pick. A small moment to breathe and check in with yourself.','on'=>'Turn on daily check-in',
      'paths'=>'~^/($|free-1-hour-calm-music/|how-are-you-feeling|moods?/)~','fb'=>['How are you feeling today?','Take three minutes for a calm track.','/']],
    'listenaudio.app'=>['k'=>'la','name'=>'ListenAudio','h'=>8,'w'=>0,'hours'=>[6,7,8,9,12,17,18,19,20,21],
      'head'=>'Daily story pick','lead'=>'One free story or audiobook suggestion a day, at the time you pick.','on'=>'Turn on daily pick',
      'paths'=>'~^/($|narrated-stories/|stories/|audiobooks/|book/|random/)~','fb'=>['Today\'s story pick','A free story is ready for you.','/narrated-stories/']],
    'openchildcare.org'=>['k'=>'occ','name'=>'OpenChildcare','h'=>18,'w'=>0,'hours'=>[17,18,19,20,21],
      'head'=>'Bedtime story reminder','lead'=>'One gentle reminder each evening with a short bedtime story (under 10 minutes) to share with your child.','on'=>'Turn on bedtime reminder',
      'paths'=>'~^/($|free-bedtime-stories/|bedtime|calm-music)~','fb'=>['Bedtime story time','A short, gentle story for tonight.','/free-bedtime-stories/']],
    'educonnect.study'=>['k'=>'ec','name'=>'EduConnect','h'=>8,'w'=>0,'hours'=>[6,7,8,9,12,15,16,17,18,19,20],
      'head'=>'Daily study question','lead'=>'One study question a day with a clear answer, at the time you pick. A small daily habit.','on'=>'Turn on daily question',
      'paths'=>'~^/($|ask/|educonnect-questions/|subjects/|tools/)~','fb'=>['Study question of the day','A new study question is ready.','/']],
    'localusa.app'=>['k'=>'lu','name'=>'LocalUSA','h'=>9,'w'=>1,'tz'=>'America/Chicago','states'=>$us,'hours'=>[7,8,9,10,12,17,18,19],
      'head'=>'This weekend near you','lead'=>'One reminder each Friday with free and local events on this weekend. Pick your state.','on'=>'Turn on weekly reminder',
      'paths'=>'~^/($|whats-on/)~','fb'=>['This weekend near you','See what is on this weekend.','/whats-on/?when=weekend']],
    'localaus.xyz'=>['k'=>'lx','name'=>'LocalAus','h'=>9,'w'=>1,'tz'=>'Australia/Sydney','states'=>$au,'hours'=>[7,8,9,10,12,17,18,19],
      'head'=>'This weekend near you','lead'=>'One reminder each Friday with local events on this weekend. Pick your state.','on'=>'Turn on weekly reminder',
      'paths'=>'~^/($|whats-on/)~','fb'=>['This weekend near you','See what is on this weekend.','/whats-on/?when=weekend']],
    'funfacts.zone'=>['k'=>'ff','name'=>'FunFacts','h'=>9,'w'=>0,'hours'=>[7,8,9,10,12,17,18,19,20,21],
      'head'=>'Daily fun fact','lead'=>'One interesting sourced fact a day, at the time you pick. No account needed.','on'=>'Turn on daily fact',
      'paths'=>'~^/($|fact/|quiz/|country/|animals/|space/|science/|discoveries/|inventions/|geography/|flags/|cities/|nature/|sport/|food/|airports/|rivers/|plants/|bridges/|languages/|birds/|volcanoes/)~',
      'fb'=>['A fun fact for you','Open today\'s sourced fact.','/']],
  ];
  $c=$all[awr_host()]??false; return $c;
}
function awr_t(){ global $wpdb; return $wpdb->prefix.'awr_subs'; }
function awr_install(){ global $wpdb;
  $wpdb->query("CREATE TABLE IF NOT EXISTS ".awr_t()." (id bigint unsigned NOT NULL AUTO_INCREMENT, ep_hash char(64) NOT NULL, endpoint text NOT NULL, lh tinyint unsigned NOT NULL DEFAULT 8, wd tinyint unsigned NOT NULL DEFAULT 255, st varchar(4) NOT NULL DEFAULT '', ld date NULL, mt varchar(120) NULL, mb varchar(250) NULL, mu varchar(255) NULL, mat datetime NULL, created datetime NOT NULL, last_ok datetime NULL, PRIMARY KEY  (id), UNIQUE KEY ep_hash (ep_hash), KEY due (lh,wd)) ".$wpdb->get_charset_collate());
  update_option('awr_db',AWR_V,false); }
add_action('init', function(){ if(awr_cfg() && get_option('awr_db')!==AWR_V) awr_install(); }, 5);
function awr_rl($k,$max){ $h='awr_'.$k.'_'.substr(hash_hmac('sha256',(string)($_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['REMOTE_ADDR']??''),wp_salt()),0,16); $n=(int)get_transient($h); if($n>=$max) return false; set_transient($h,$n+1,HOUR_IN_SECONDS); return true; }
function awr_ep($ep){ $ep=(string)$ep; if(strlen($ep)>800||!preg_match('~^https://[a-z0-9.-]+(:\d+)?/~i',$ep)) return ''; return $ep; }

/* ---------- service worker push handler (added to /sw.js by zz-0-pwa.php) ---------- */
function awr_sw_push(){ $c=awr_cfg(); if(!$c) return '';
  $fb=wp_json_encode(['title'=>$c['fb'][0],'body'=>$c['fb'][1],'url'=>$c['fb'][2]],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
  $ic=defined('AWPWA_V')?'/?awpwa=icon&s=192&v='.AWPWA_V:'/favicon-32x32.png';
  return "\n/* reminder push (no payload; message fetched from the site) */
self.addEventListener('push',e=>{const F=$fb;e.waitUntil(self.registration.pushManager.getSubscription().then(s=>s?fetch('/wp-json/awr/v1/inbox',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'omit',body:JSON.stringify({endpoint:s.endpoint})}).then(r=>r.json()):[]).catch(()=>[]).then(a=>{const m=Array.isArray(a)&&a.length&&a[0].title?a[0]:F;return self.registration.showNotification(m.title,{body:m.body,icon:'$ic',badge:'$ic',tag:'awr-reminder',data:{url:m.url||'/'}})}));});
self.addEventListener('notificationclick',e=>{e.notification.close();const u=new URL((e.notification.data&&e.notification.data.url)||'/',self.location.origin).href;e.waitUntil(clients.matchAll({type:'window',includeUncontrolled:true}).then(w=>{for(const c of w){if(c.url.indexOf(self.location.origin)===0&&'focus' in c){return c.navigate(u).then(x=>(x||c).focus()).catch(()=>clients.openWindow(u))}}return clients.openWindow(u)}));});
"; }

/* LocalUSA also runs SuperPWA, whose worker can own the '/' scope: give it the same push handler. */
add_filter('superpwa_sw_template', function($t){ return (is_string($t)&&strpos($t,'awr-reminder')===false)?$t.awr_sw_push():$t; }, 99);

/* ---------- REST ---------- */
add_action('rest_api_init', function(){ $c=awr_cfg(); if(!$c) return; $ok='__return_true';
  register_rest_route('awr/v1','/fcfg',['methods'=>'GET','permission_callback'=>$ok,'callback'=>function()use($c){
    $r=new WP_REST_Response(['vapid'=>(string)get_option('awr_vapid_pub',''),'weekly'=>(int)$c['w'],'h'=>(int)$c['h']]); $r->header('Cache-Control','public, max-age=300'); return $r; }]);
  register_rest_route('awr/v1','/remind',['methods'=>'POST','permission_callback'=>$ok,'callback'=>function($r)use($c){ global $wpdb; $t=awr_t();
    if(!awr_rl('rem',30)) return new WP_REST_Response(['ok'=>false,'message'=>'Too many requests. Please try again later.'],429);
    $ep=awr_ep($r['endpoint']); if(!$ep) return new WP_REST_Response(['ok'=>false],400); $h=hash('sha256',$ep);
    if(empty($r['on'])){ $wpdb->delete($t,['ep_hash'=>$h]); return ['ok'=>true]; }
    $lh=max(0,min(23,(int)$r['h'])); $wd=$c['w']?max(0,min(6,(int)$r['wd'])):255;
    $st=strtoupper(preg_replace('/[^A-Za-z]/','',(string)$r['st'])); if(empty($c['states'])||!in_array($st,$c['states'],true)) $st='';
    $id=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE ep_hash=%s",$h));
    if($id) $wpdb->update($t,['lh'=>$lh,'wd'=>$wd,'st'=>$st],['id'=>$id]);
    else { if((int)$wpdb->get_var("SELECT COUNT(*) FROM $t")>200000) return ['ok'=>false]; $wpdb->insert($t,['ep_hash'=>$h,'endpoint'=>$ep,'lh'=>$lh,'wd'=>$wd,'st'=>$st,'created'=>current_time('mysql',true)]); }
    return ['ok'=>true]; }]);
  register_rest_route('awr/v1','/inbox',['methods'=>'POST','permission_callback'=>$ok,'callback'=>function($r){ global $wpdb; $t=awr_t();
    $ep=awr_ep($r['endpoint']); if(!$ep) return [];
    $row=$wpdb->get_row($wpdb->prepare("SELECT id,mt,mb,mu FROM $t WHERE ep_hash=%s AND mat IS NOT NULL AND mat > UTC_TIMESTAMP() - INTERVAL 2 DAY",hash('sha256',$ep)),ARRAY_A);
    if(!$row||!$row['mt']) return [];
    $wpdb->update($t,['mat'=>null],['id'=>(int)$row['id']]);
    return [['title'=>$row['mt'],'body'=>(string)$row['mb'],'url'=>(string)$row['mu']]]; }]);
});

/* ---------- message content (existing site content only, no AI) ---------- */
function awr_day(){ return (int)floor(time()/86400); }
function awr_msg($st=''){ $h=awr_host(); $d=awr_day();
  if($h==='mentalhealthmusic.app'){
    $x=@file_get_contents(ABSPATH.'song-sitemap-1.xml'); if(!$x||!preg_match_all('~<loc>https://mentalhealthmusic\.app/song/([a-z0-9-]+)/</loc>~',$x,$m)) return null;
    $s=array_values(array_unique($m[1])); sort($s); $n=count($s);
    for($i=0;$i<8;$i++){ $slug=$s[($d*7+$i)%$n]; $f=ABSPATH.'song/'.$slug.'/index.html'; $html=@file_get_contents($f,false,null,0,60000);
      if($html && preg_match('~<h1[^>]*>([^<]{3,90})</h1>~',$html,$t)) { $title=trim(html_entity_decode($t[1],ENT_QUOTES,'UTF-8'));
        return ['How are you feeling tonight?','Take three minutes for yourself. Tonight\'s calm track: '.$title.'.','/song/'.$slug.'/?utm_source=reminder']; } }
    return null;
  }
  if($h==='listenaudio.app'){
    if(!function_exists('la_idx')) return null; $B=[]; 
    if(function_exists('las_books')) foreach(['short-stories','fairy-tales-myths','humour','adventure'] as $cat) foreach(las_books($cat) as $b) $B[$b[0]]=$b;
    if(!$B) foreach(la_idx()['books'] as $b) $B[$b[0]]=$b;
    if(!$B) return null; ksort($B); $B=array_values($B); $b=$B[($d*37)%count($B)];
    return ['Today\'s story pick',$b[2].' by '.$b[3].(preg_match('/^(\d+):(\d+):\d+$/',(string)$b[5],$dm)?' ('.((int)$dm[1]?(int)$dm[1].' h '.(int)$dm[2].' min':(int)$dm[2].' min').')':'').'. Free to listen.','/book/'.$b[0].'-'.$b[1].'/?utm_source=reminder'];
  }
  if($h==='openchildcare.org'){
    $man=json_decode((string)@file_get_contents(dirname(ABSPATH).'/private/stories.json'),true)?:[];
    $S=array_values(array_filter($man['stories']??[],fn($t)=>(float)($t['duration_sec']??0)<=600 && !empty($t['title']))); if(!$S) return null;
    $t=$S[$d%count($S)];
    return ['Bedtime story time','Tonight: '.$t['title'].(!empty($t['duration_label'])?' ('.$t['duration_label'].')':'').'. A gentle story to share before sleep.','/free-bedtime-stories/?utm_source=reminder'];
  }
  if($h==='educonnect.study'){
    $q=get_posts(['post_type'=>'ec_qa','post_status'=>'publish','numberposts'=>400,'orderby'=>'ID','order'=>'ASC','fields'=>'ids','no_found_rows'=>true]); if(!$q) return null;
    $id=$q[$d%count($q)]; $u=wp_make_link_relative(get_permalink($id));
    return ['Study question of the day',(function($q){ $q=trim($q); $q=mb_strtoupper(mb_substr($q,0,1)).mb_substr($q,1); return preg_match('/[?.!]$/u',$q)?$q:$q.'?'; })(wp_html_excerpt(wp_strip_all_tags(get_the_title($id)),190,'…')).' Tap for the answer.',$u.(strpos($u,'?')===false?'?':'&').'utm_source=reminder'];
  }
  if($h==='localusa.app'||$h==='localaus.xyz'){ global $wpdb; $c=awr_cfg(); $pt=$h==='localusa.app'?'lu_event':'la_event';
    $tz=new DateTimeZone($c['tz']); $now=new DateTime('now',$tz); $t0=(clone $now)->setTime(0,0); $dow=(int)$now->format('N');
    $sat=(clone $t0)->modify($dow>=6?($dow===6?'today':'yesterday'):'next saturday'); $from=max(time(),$sat->getTimestamp()); $to=(clone $sat)->modify('+2 days')->getTimestamp();
    $sql="SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} s ON s.post_id=p.ID AND s.meta_key='_lae_start' JOIN {$wpdb->postmeta} e ON e.post_id=p.ID AND e.meta_key='_lae_end'".($st?" JOIN {$wpdb->postmeta} t ON t.post_id=p.ID AND t.meta_key='_lae_state' AND t.meta_value=%s":"")." WHERE p.post_type=%s AND p.post_status='publish' AND CAST(e.meta_value AS UNSIGNED)>=%d AND CAST(s.meta_value AS UNSIGNED)<%d";
    $n=(int)($st?$wpdb->get_var($wpdb->prepare($sql,$st,$pt,$from,$to)):$wpdb->get_var($wpdb->prepare($sql,$pt,$from,$to)));
    if($n>0) return ['This weekend'.($st?' in '.$st:' near you'),number_format($n).' local event'.($n===1?'':'s').' on this weekend'.($st?' in '.$st:'').'. Tap to see what\'s on.','/whats-on/?when=weekend'.($st?'&state='.rawurlencode($st):'').'&utm_source=reminder'];
    $np=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='at_biz_dir' AND post_status='publish' AND post_date_gmt > UTC_TIMESTAMP() - INTERVAL 7 DAY"));
    if($np>0) return ['New on '.$c['name'].' this week',($st?'No events listed in '.$st.' this weekend yet. ':'').number_format($np).' new place'.($np===1?' was':'s were').' added this week. Tap to explore near you.','/?utm_source=reminder'];
    return null;
  }
  if($h==='funfacts.zone'){
    if(!function_exists('ff_facts')||!function_exists('ff_indexable')||!function_exists('ff_fact_url')) return null;
    $F=[]; foreach(ff_facts() as $f){ if(ff_indexable($f) && !empty($f['t']) && !empty($f['id'])) $F[]=$f; }
    if(!$F) return null; $f=$F[$d%count($F)];
    $body=wp_html_excerpt(wp_strip_all_tags((string)$f['t']),160,'…');
    $u=wp_make_link_relative(ff_fact_url($f));
    return ['A fun fact for you',$body,$u.(strpos($u,'?')===false?'?':'&').'utm_source=reminder'];
  }
  return null;
}

/* ---------- opt-in box (permission asked only after a tap) ---------- */
function awr_box(){ $c=awr_cfg(); if(!$c) return '';
  $col=defined('AWPWA_COLOR')?AWPWA_COLOR:'#2563eb'; $id='awr-'.$c['k'];
  $o=''; foreach($c['hours'] as $h) $o.='<option value="'.$h.'"'.($h===$c['h']?' selected':'').'>'.esc_html(($h%12?:12).':00 '.($h<12?'am':'pm')).'</option>';
  $st=''; if(!empty($c['states'])){ $st='<label style="display:inline-flex;gap:6px;align-items:center">State <select data-rst style="padding:6px;border-radius:8px;border:1px solid #cbd5e1"><option value="">All</option>'; foreach($c['states'] as $s) $st.='<option>'.esc_html($s).'</option>'; $st.='</select></label>'; }
  $j=['k'=>$c['k'],'w'=>(int)$c['w'],'on'=>$c['on'],'lead'=>'No account needed. Turn it off here any time.'];
  return '<section id="awr-box" class="awr-box" data-c="'.esc_attr(wp_json_encode($j)).'" style="box-sizing:border-box;max-width:720px;margin:24px auto;padding:16px 18px;border:1px solid #e2e8f0;border-radius:14px;background:#f8fafc;color:#1f2937;font:15px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif">'
   .'<h2 style="margin:0 0 4px;font-size:1.1rem;color:#0f172a">🔔 '.esc_html($c['head']).'</h2><p style="margin:0 0 10px">'.esc_html($c['lead']).'</p>'
   .'<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center"><label style="display:inline-flex;gap:6px;align-items:center">'.($c['w']?'Fridays at':'Time').' <select data-rhour style="padding:6px;border-radius:8px;border:1px solid #cbd5e1">'.$o.'</select></label>'.$st
   .'<button type="button" data-rbtn style="background:'.esc_attr($col).';color:#fff;border:0;border-radius:9px;padding:9px 14px;font-weight:600;cursor:pointer">'.esc_html($c['on']).'</button></div>'
   .'<p data-rmsg style="margin:8px 0 0;font-size:13px;color:#475569">No account needed. Turn it off here any time.</p></section>'
   .'<script>'.awr_js().'</script>';
}
function awr_js(){ return <<<'JS'
(function(){var B=document.getElementById('awr-box');if(!B||B._awr)return;B._awr=1;if(B.getAttribute('data-mv')){var f=document.querySelector('body > footer, footer.site-footer, #colophon, .site-footer, footer.wp-block-template-part');if(f&&f.parentNode&&!f.contains(B))f.parentNode.insertBefore(B,f)}var C=JSON.parse(B.getAttribute('data-c')),K='awr_'+C.k,btn=B.querySelector('[data-rbtn]'),msg=B.querySelector('[data-rmsg]'),sel=B.querySelector('[data-rhour]'),st=B.querySelector('[data-rst]'),API=C.api||'/wp-json/awr/v1/';
var can='serviceWorker' in navigator&&'PushManager' in window&&'Notification' in window;
function ls(v){try{if(v===undefined)return JSON.parse(localStorage.getItem(K)||'null');if(v===null)localStorage.removeItem(K);else localStorage.setItem(K,JSON.stringify(v))}catch(e){return null}}
function rest(p,b){return fetch(API+p,b?{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify(b)}:{credentials:'same-origin'}).then(function(r){return r.json()})}
function b64(s){s=s.replace(/-/g,'+').replace(/_/g,'/');s+='===='.slice(s.length%4||4);var r=atob(s),o=new Uint8Array(r.length);for(var i=0;i<r.length;i++)o[i]=r.charCodeAt(i);return o}
function when(h){var d=new Date();d.setHours(h,0,0,0);if(C.w)d.setDate(d.getDate()+((5-d.getDay()+7)%7));return{h:d.getUTCHours(),wd:C.w?d.getUTCDay():255}}
function reg(){return navigator.serviceWorker.getRegistration('/').then(function(r){return r||navigator.serviceWorker.register('/sw.js',{scope:'/'})}).then(function(){return navigator.serviceWorker.ready})}
function sub(create){return reg().then(function(r){return r.pushManager.getSubscription().then(function(s){if(s||!create)return s;return rest('fcfg').then(function(c){if(!c.vapid)throw 0;return r.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:b64(c.vapid)})})})})}
function save(s,o){var w=when(o.h);return rest('remind',{endpoint:s.endpoint,on:1,h:w.h,wd:w.wd,st:o.st||''})}
function fmt(h){return(h%12||12)+':00 '+(h<12?'am':'pm')}
function draw(t){var o=ls();btn.textContent=o?'Turn off reminder':C.on;btn.setAttribute('aria-pressed',o?'true':'false');msg.textContent=t||(o?'On: '+(C.w?'Fridays':'once a day')+' at about '+fmt(o.h)+' your time'+(o.st?' ('+o.st+')':'')+'. Tap the button to turn it off.':C.lead)}
if(!can){msg.textContent='Reminders need a browser that supports notifications. On iPhone or iPad, add this app to your Home Screen first, then open it from there.';btn.hidden=true;return}
var o=ls();if(o){sel.value=o.h;if(st)st.value=o.st||'';if(Notification.permission==='granted')sub(false).then(function(s){if(s)save(s,o);else{ls(null);draw()}}).catch(function(){});else if(Notification.permission==='denied')ls(null)}
draw();
function change(){var o=ls();if(!o)return;var n={h:+sel.value,st:st?st.value:''};sub(false).then(function(s){if(!s)throw 0;return save(s,n)}).then(function(r){if(r&&r.ok){ls(n);draw('Saved. '+(C.w?'Fridays':'Daily')+' at about '+fmt(n.h)+' your time.')}}).catch(function(){})}
sel.onchange=change;if(st)st.onchange=change;
btn.onclick=function(){var o=ls();btn.disabled=true;
 if(o){sub(false).then(function(s){return s?rest('remind',{endpoint:s.endpoint,on:0}).then(function(){return s.unsubscribe()}):0}).catch(function(){}).then(function(){ls(null);btn.disabled=false;draw('Reminder off. You will not get any more notifications from this app.')});return}
 var n={h:+sel.value,st:st?st.value:''};
 Notification.requestPermission().then(function(p){if(p!=='granted')throw 'p';return sub(true)}).then(function(s){return save(s,n)}).then(function(r){if(!r||!r.ok)throw 0;ls(n);btn.disabled=false;draw()}).catch(function(e){btn.disabled=false;draw(e==='p'?'Notifications are blocked for this site. You can allow them in your browser settings, then try again.':'Sorry, the reminder could not be turned on. Please try again later.')})};
})();
JS;
}
/* The box is printed in wp_footer (inside any page-cache buffer, so cached copies include it) and moved above the site footer.
   Pages that build their own HTML without wp_footer get it from an outer output buffer instead (inserted before </body>'s footer). */
function awr_match(){ $c=awr_cfg(); if(!$c||is_admin()||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||wp_doing_ajax()||is_feed()) return false;
  return (bool)preg_match($c['paths'],(string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)); }
add_action('wp_footer', function(){ if(!awr_match()||!empty($GLOBALS['awr_out'])) return; $GLOBALS['awr_out']=1; echo str_replace('<section id="awr-box" ','<section id="awr-box" data-mv="1" ',awr_box()); }, 5);
add_action('template_redirect', function(){ if(!awr_match()) return;
  ob_start(function($html){ static $done=false; if($done||!is_string($html)||$html==='') return $html;
    if(!empty($GLOBALS['awr_out'])||strpos($html,'id="awr-box"')!==false){ $done=true; return $html; }
    foreach(headers_list() as $hd) if(stripos($hd,'content-type:')===0&&stripos($hd,'text/html')===false) return $html;
    $j=strripos($html,'</body>'); if($j===false) return $html;
    $i=strripos(substr($html,0,$j),'<footer'); if($i===false) $i=$j; $done=true;
    return substr($html,0,$i).awr_box().substr($html,$i); });
}, 0);
add_shortcode('aw_reminder', function(){ return awr_box(); });

/* ---------- WP-CLI used by the root sender (keys stay root-only; this only picks who is due and what to say) ---------- */
if (defined('WP_CLI') && WP_CLI) {
  WP_CLI::add_command('awr', new class {
    /** Print JSON list of due subscriptions and store their message. [--dry-run] [--id=<id>] */
    public function due($a,$f){ global $wpdb; $c=awr_cfg(); if(!$c){ echo "[]"; return; } $t=awr_t();
      $dry=!empty($f['dry-run']); $d=gmdate('Y-m-d'); $now=current_time('mysql',true);
      if(!empty($f['id'])) $rows=$wpdb->get_results($wpdb->prepare("SELECT id,endpoint,st FROM $t WHERE id=%d",(int)$f['id']),ARRAY_A);
      else $rows=$wpdb->get_results($wpdb->prepare("SELECT id,endpoint,st FROM $t WHERE lh=%d AND (wd=255 OR wd=%d) AND (ld IS NULL OR ld ".($c['w']?"< %s - INTERVAL 5 DAY":"<> %s").") LIMIT 20000",(int)gmdate('G'),(int)gmdate('w'),$d),ARRAY_A);
      $msgs=[]; $out=[];
      foreach($rows as $r){ $k=$r['st']; if(!array_key_exists($k,$msgs)) $msgs[$k]=awr_msg($k); $m=$msgs[$k];
        if(!$dry){ $wpdb->update($t,$m?['ld'=>$d,'mt'=>$m[0],'mb'=>$m[1],'mu'=>$m[2],'mat'=>$now]:['ld'=>$d],['id'=>(int)$r['id']]); }
        if($m) $out[]=['id'=>(int)$r['id'],'ep'=>$dry?'(hidden)':$r['endpoint']]; }
      if($dry){ $all=(int)$wpdb->get_var("SELECT COUNT(*) FROM $t"); WP_CLI::line(wp_json_encode(['site'=>awr_host(),'subs'=>$all,'due_now'=>count($out),'sample'=>awr_msg(''),'sample_state'=>!empty($c['states'])?awr_msg($c['states'][array_rand($c['states'])]):null],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)); return; }
      echo wp_json_encode($out,JSON_UNESCAPED_SLASHES); }
    /** Read {"id":http_code} JSON on stdin: drop expired (404/410), mark delivered. */
    public function done($a,$f){ global $wpdb; $t=awr_t(); $j=json_decode((string)stream_get_contents(STDIN),true); if(!is_array($j)) $j=[]; $del=0; $ok=0; $now=current_time('mysql',true);
      foreach($j as $id=>$code){ $id=(int)$id; $code=(int)$code;
        if($code===404||$code===410){ $wpdb->delete($t,['id'=>$id]); $del++; }
        elseif($code>=200&&$code<300){ $wpdb->update($t,['last_ok'=>$now],['id'=>$id]); $ok++; } }
      $wpdb->query("UPDATE $t SET mt=NULL,mb=NULL,mu=NULL,mat=NULL WHERE mat IS NOT NULL AND mat < UTC_TIMESTAMP() - INTERVAL 3 DAY");
      WP_CLI::line("ok=$ok removed=$del"); }
    /** Number of subscriptions */
    public function stats(){ global $wpdb; $t=awr_t(); WP_CLI::line((string)(int)$wpdb->get_var("SELECT COUNT(*) FROM $t")); }
  });
}
