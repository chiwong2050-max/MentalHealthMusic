<?php
/* Plugin Name: mentalhealthmusic v2 - song player from the song library, sleep timer, Help near me, help directory, sitemap. Delete this file to undo. */
if (!defined('ABSPATH')) exit;
/* Crisis lines by country. ONLY numbers checked on the service's own official site (3 Nov 2026). Never add a number without checking its official site. */
function mhm2_lines(){ return [
 'au'=>['Australia','000',[['Lifeline','13 11 14','tel:131114','24/7 crisis support','https://www.lifeline.org.au/'],['Beyond Blue','1300 22 4636','tel:1300224636','24/7 counselling','https://www.beyondblue.org.au/'],['Kids Helpline (5-25)','1800 55 1800','tel:1800551800','24/7 for young people','https://kidshelpline.com.au/']]],
 'us'=>['United States','911',[['988 Suicide & Crisis Lifeline','988','tel:988','Call or text 988, 24/7','https://988lifeline.org/']]],
 'ca'=>['Canada','911',[['9-8-8 Suicide Crisis Helpline','988','tel:988','Call or text 988, 24/7','https://988.ca/']]],
 'gb'=>['United Kingdom','999',[['Samaritans','116 123','tel:116123','Free, 24/7','https://www.samaritans.org/']]],
 'ie'=>['Ireland','112',[['Samaritans Ireland','116 123','tel:116123','Free, 24/7','https://www.samaritans.org/ireland/']]],
 'nz'=>['New Zealand','111',[['1737 Need to talk?','1737','tel:1737','Call or text 1737, 24/7','https://1737.org.nz/']]],
]; }
function mhm2_cc(){ $c=strtolower(preg_replace('/[^A-Za-z]/','',(string)($_SERVER['HTTP_CF_IPCOUNTRY']??''))); if($c==='uk')$c='gb'; return $c; }
function mhm2_lines_html($cc){
  $L=mhm2_lines(); $o='<div class="crisis">';
  if(isset($L[$cc])){ [$name,$em,$lines]=$L[$cc]; $o.='<h2>Crisis support in '.esc_html($name).'</h2><ul class="lines">';
    $o.='<li><div><b>Emergency</b><small>If life is in danger</small></div><a class="call" href="tel:'.esc_attr($em).'">📞 '.esc_html($em).'</a></li>';
    foreach($lines as $h) $o.='<li><div><b>'.esc_html($h[0]).'</b><small>'.esc_html($h[3]).' · <a href="'.esc_url($h[4]).'" target="_blank" rel="noopener">official site</a></small></div><span style="display:flex;flex-direction:column;gap:4px"><a class="call" href="'.esc_attr($h[2]).'">📞 '.esc_html($h[1]).'</a>'.(stripos($h[3],'text')!==false?'<a class="call" style="background:#2563eb" href="sms:'.esc_attr(substr($h[2],4)).'">💬 Text</a>':'').'</span></li>';
    $o.='</ul><p class="muted small">Numbers checked on each service\'s official website, 3 Nov 2026.</p>';
  } else {
    $o.='<h2>Crisis support</h2><div class="gentle"><p><b>If you are in danger right now, call your local emergency number.</b></p><p>Find a free, confidential helpline in your country at <a href="https://findahelpline.com/" target="_blank" rel="noopener">findahelpline.com</a>.</p></div>';
  }
  return $o.'</div>'; }
function mhm2_countries_seen(){ return ['au','us','ca','gb','ie','nz']; }
/* Public song data from the same private catalog the player API reads, rendered into the HTML for search engines and no-JS visitors. */
function mhm2_catalog(){
  static $c=null;
  if($c===null){ $f=dirname(ABSPATH).'/private/catalog.json'; $c=is_readable($f)?(json_decode(file_get_contents($f),true)?:['songs'=>[]]):['songs'=>[]]; if(!isset($c['songs'])||!is_array($c['songs'])) $c=['songs'=>[]]; }
  return $c;
}
function mhm2_songs($mood='',$limit=0){
  $o=[];
  foreach(mhm2_catalog()['songs'] as $s){
    if(!is_array($s)||empty($s['u'])||empty($s['t'])) continue;
    if($mood!=='' && (!isset($s['m'])||!is_array($s['m'])||!in_array($mood,$s['m'],true))) continue;
    $o[]=$s; if($limit && count($o)>=$limit) break;
  }
  return $o;
}
function mhm2_song_href($s,$mood=''){
  $u=(string)($s['u']??''); $slug=sanitize_title((string)($s['t']??''));
  if($u && $slug){ $path='/song/'.$slug.'-'.substr($u,0,6).'/';
    if(is_file(trailingslashit(ABSPATH).ltrim($path,'/').'index.html')) return $path;
  }
  return $u?'/mood/'.($mood!==''?$mood:'calm-grateful').'/?song='.rawurlencode($u):'/songs/';
}
function mhm2_song_list($mood='',$limit=0){
  $songs=mhm2_songs($mood,$limit); if(!$songs) return '';
  $o='<ul class="song-links">';
  foreach($songs as $s) $o.='<li><a href="'.esc_url(mhm2_song_href($s,$mood)).'">'.esc_html($s['t']).'</a></li>';
  return $o.'</ul>';
}
function mhm2_player($slug,$all=false,$show_list=true){
  $m=mhm_moods()[$slug];
  $list=$show_list?mhm2_song_list($all?'':$slug,$all?200:0):'';
  return '<section class="hero sm"><div class="big">'.$m[1].'</div><h1>'.esc_html($m[0]).'</h1><p>'.esc_html($m[2]).'</p></section>
<section class="pad"><div id="pl" data-mood="'.esc_attr($slug).'">'.$list.'</div>
<div class="card sleep"><b>🌙 Sleep timer</b><div class="row"><select id="st"><option value="0">Off</option><option value="15">15 min</option><option value="30">30 min</option><option value="60">60 min</option><option value="90">90 min</option><option value="-1">End of this song</option></select><span id="stl" class="muted"></span></div><label class="muted"><input type="checkbox" id="loop"> Keep playing more songs for this mood</label></div>
<p><button class="btn ghost" type="button" id="more">More songs</button></p>'.mhm_placeholder_cards($slug).
(in_array($slug,['sad','lonely','anxious'],true)?'<p class="gentle">Feeling really low? <a href="/help/">Talk to someone now</a> - it is free and confidential.</p>':'').'</section>'.mhm2_player_js(); }
function mhm2_favs(){ $h=mhm2_player('calm-grateful',false,false); $a=strpos($h,'<section class="pad"><div id="pl"'); $b=strpos($h,'<p><button class="btn ghost" type="button" id="more">');
  return '<section class="hero sm"><div class="big">♥</div><h1>Favourites</h1><p>Saved on this device only. No account needed.</p></section>'.str_replace('data-mood="calm-grateful"','data-mood="__fav"',substr($h,$a,$b-$a)).'<button type="button" id="more" hidden></button></section>'.mhm2_player_js(); }
function mhm2_player_js(){ return <<<'JS'
<style>.song{display:flex;gap:10px;align-items:center;background:#fff;border-radius:14px;padding:10px;margin-bottom:8px;box-shadow:0 1px 3px rgba(40,20,90,.08)}.song img{width:48px;height:48px;border-radius:10px;object-fit:cover;background:#e9e5f5}.song .tt{flex:1;font-weight:600}.song .tt small{display:block;font-weight:400;color:var(--mut)}.song button[aria-label="Play"]{background:var(--c);color:#fff}.song .hf{background:none;color:#d6336c;font-size:22px;width:36px}.song button{border:0;border-radius:999px;width:42px;height:42px;font-size:18px}.song.on{outline:2px solid var(--c)}.sleep .row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:8px 0}.sleep select{font:inherit;padding:6px;border-radius:8px}.lyr{white-space:pre-wrap;font-size:.92rem;background:#fff;border-radius:12px;padding:10px;margin:-4px 0 10px}.small{font-size:.8rem}.lk{background:none!important;color:var(--c)!important;width:auto!important;font-size:.85rem!important}.song-links{list-style:none;padding:0;margin:0 0 12px;display:flex;flex-wrap:wrap;gap:6px 14px}.song-links a{font-size:.92rem}</style>
<script>(function(){var box=document.getElementById('pl'),mood=box.dataset.mood,A=new Audio(),q=[],i=-1,seen=[],timer=null,endAt=0,fading=false;A.preload='metadata';
function post(e,u){try{fetch('/mhm-api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({e:e,u:u}),keepalive:true})}catch(x){}}
function FV(){try{return JSON.parse(localStorage.getItem('mhm_favs')||'[]')}catch(x){return[]}}function isF(u){return FV().some(function(x){return x.u===u})}
function togF(s){var f=FV(),k=f.findIndex(function(x){return x.u===s.u});if(k>-1){f.splice(k,1);post('unfav',s.u)}else{f.unshift({u:s.u,t:s.t,d:s.d,a:s.a,c:s.c,v:s.v});post('fav',s.u)}try{localStorage.setItem('mhm_favs',JSON.stringify(f.slice(0,300)))}catch(x){}}
if(mood==='__fav'){var mb=document.getElementById('more');if(mb)mb.style.display='none'}
if(mood!=='__fav')try{var h=JSON.parse(localStorage.getItem('mhm_hist')||'[]');h.push({m:mood,t:Date.now()});localStorage.setItem('mhm_hist',JSON.stringify(h.slice(-200)))}catch(x){}
function fmt(d){return d?Math.floor(d/60)+':'+('0'+d%60).slice(-2):''}
function load(add){(mood==='__fav'?(add||!FV().length?Promise.resolve({songs:[]}):fetch('/mhm-api.php?ids='+FV().slice(0,50).map(function(x){return x.u}).join(','),{headers:{'X-MHM':'1'}}).then(function(r){return r.json()})):fetch('/mhm-api.php?mood='+mood+'&n=8&ex='+seen.join(','),{headers:{'X-MHM':'1'}}).then(function(r){return r.json()})).then(function(j){if(!add){q=[];box.innerHTML=''}j.songs.forEach(function(s){seen.push(s.u);q.push(s);var d=document.createElement('div');d.className='song';d.id='s-'+s.u;d.innerHTML='<img loading="lazy" alt="" src="'+s.c+'"><div class="tt"></div><button class="hf" type="button" aria-label="Save to favourites" aria-pressed="false">♡</button><button type="button" aria-label="Play">▶</button>';var hb=d.querySelector('.hf');function hp(){var on=isF(s.u);hb.textContent=on?'♥':'♡';hb.setAttribute('aria-pressed',on)}hp();hb.onclick=function(){togF(s);hp()};d.querySelector('.tt').textContent=s.t;d.querySelector('.tt').insertAdjacentHTML('beforeend','<small>© Mental Health Music · '+fmt(s.d)+(s.v?' · <button class="lk" type="button">Lyrics</button>':'')+'</small>');var n=q.length-1;d.querySelector('button[aria-label="Play"]').onclick=function(){play(n)};var lb=d.querySelector('.lk');if(lb)lb.onclick=function(){var x=document.getElementById('l-'+s.u);if(x){x.remove();return}fetch('/mhm-api.php?lyr='+s.u,{headers:{'X-MHM':'1'}}).then(function(r){return r.json()}).then(function(o){var p=document.createElement('div');p.className='lyr';p.id='l-'+s.u;p.textContent=o.l;d.after(p)})};box.appendChild(d)});if(!q.length)box.innerHTML=mood==='__fav'?'<p class="empty">No favourites yet. Tap ♡ on any song to save it here. Favourites stay on this device.<\/p>':'<p class="empty">No songs loaded for this mood just now. <a href="/songs/">Browse all songs</a> or try <a href="https://radios.place/calm/?utm_source=mentalhealthmusic.app">live radio</a>.<\/p>'})}
function mark(){document.querySelectorAll('.song').forEach(function(e){e.classList.remove('on');var b=e.querySelector('button[aria-label="Play"]');b.textContent='▶'});if(q[i]){var e=document.getElementById('s-'+q[i].u);e.classList.add('on');e.querySelector('button[aria-label="Play"]').textContent=A.paused?'▶':'❚❚'}}
function play(n){if(n===i){A.paused?A.play():A.pause();mark();return}if(i>=0&&q[i]&&A.currentTime>5&&A.currentTime<A.duration-10)post('skip',q[i].u);i=n;A.src=q[i].a;A.volume=1;A.play();post('play',q[i].u);if('mediaSession' in navigator)navigator.mediaSession.metadata=new MediaMetadata({title:q[i].t,artist:'Mental Health Music',artwork:[{src:q[i].c,sizes:'512x512'}]});mark()}
A.onplay=A.onpause=mark;document.getElementById('st')&&document.getElementById('st').addEventListener('change',function(){var m=parseInt(this.value,10)||0;window.AWSleepUntil=m>0?Date.now()+m*60000:0;});A.onended=function(){post('full',q[i].u);if(document.getElementById('st').value==='-1'){stop();return}if(i+1<q.length)play(i+1);else if(document.getElementById('loop').checked){load(true);setTimeout(function(){if(i+1<q.length)play(i+1)},1500)}};
function stop(){A.pause();A.volume=1;fading=false;clearInterval(timer);timer=null;document.getElementById('st').value='0';document.getElementById('stl').textContent='Stopped. Sleep well.';mark()}
document.getElementById('st').onchange=function(){clearInterval(timer);timer=null;var v=+this.value,l=document.getElementById('stl');if(v<=0){l.textContent=v<0?'Stops after this song':'';return}endAt=Date.now()+v*60000;timer=setInterval(function(){var left=endAt-Date.now();l.textContent='Stops in '+Math.ceil(left/60000)+' min';if(left<=30000&&left>0){A.volume=Math.max(0,left/30000)}if(left<=0)stop()},1000)};
document.getElementById('more').onclick=function(){load(true)};load(false)})();</script>
JS; }
function mhm2_near($cc){ return '<section class="pad">'.mhm2_lines_html($cc).'<h2>Mental health services near you</h2><p class="muted">Your location is used only on your phone to search the map. It is not sent to us or saved.</p>
<p><button class="btn" type="button" id="geo">📍 Use my location</button></p><div class="row" style="display:flex;gap:8px;flex-wrap:wrap"><input id="city" placeholder="Or type a town or city" style="flex:1;min-width:180px;padding:10px;border-radius:12px;border:1px solid #d6d1e8;font:inherit"><button class="btn ghost" type="button" id="go">Search</button></div>
<p id="ns" class="muted" aria-live="polite"></p><div id="map" style="height:320px;border-radius:14px;margin:10px 0;display:none"></div><ul id="nl" class="lines"></ul>
<p class="muted small">Services from <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a> (ODbL), searched with Overpass and Nominatim. Listings may be incomplete or out of date - please check with the service before you go. Not an endorsement.</p></section>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>(function(){var ns=document.getElementById("ns"),M=null,lay=null;
function show(lat,lon){ns.textContent="Searching nearby services…";var q="[out:json][timeout:20];(nwr[healthcare~\"psychotherapist|counselling|psychologist|psychiatrist\"](around:15000,"+lat+","+lon+");nwr[\"healthcare:speciality\"~\"psychiatry|psychology\"](around:15000,"+lat+","+lon+");nwr[social_facility~\"outreach|healthcare\"][\"social_facility:for\"~\"mental_health\"](around:15000,"+lat+","+lon+"););out center 60;";
fetch("https://overpass-api.de/api/interpreter",{method:"POST",body:"data="+encodeURIComponent(q)}).then(function(r){return r.json()}).then(function(j){var el=document.getElementById("map");el.style.display="block";if(!M){M=L.map(el);L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:18,attribution:"© OpenStreetMap contributors"}).addTo(M)}M.setView([lat,lon],12);if(lay)lay.remove();lay=L.layerGroup().addTo(M);var ul=document.getElementById("nl");ul.innerHTML="";
var items=j.elements.map(function(e){var t=e.tags||{},la=e.lat||(e.center&&e.center.lat),lo=e.lon||(e.center&&e.center.lon);var d=Math.hypot((la-lat)*111,(lo-lon)*111*Math.cos(lat*Math.PI/180));return{n:t.name||"Mental health service",p:t.phone||t["contact:phone"]||"",w:t.website||t["contact:website"]||"",a:[t["addr:housenumber"],t["addr:street"],t["addr:city"]].filter(Boolean).join(" "),la:la,lo:lo,d:d}}).filter(function(x){return x.la}).sort(function(a,b){return a.d-b.d});
ns.textContent=items.length?items.length+" places found within 15 km.":"No services are mapped near here yet. Please use the crisis lines above or ask your doctor.";
items.forEach(function(x){L.marker([x.la,x.lo]).addTo(lay).bindPopup(x.n.replace(/</g,""));var li=document.createElement("li"),dv=document.createElement("div"),b=document.createElement("b"),s=document.createElement("small");b.textContent=x.n;s.textContent=(x.a?x.a+" · ":"")+x.d.toFixed(1)+" km";dv.append(b,s);if(x.w&&/^https?:/.test(x.w)){var a=document.createElement("a");a.href=x.w;a.target="_blank";a.rel="noopener nofollow";a.textContent=" website";s.append(a)}li.append(dv);if(x.p){var c=document.createElement("a");c.className="call";c.href="tel:"+x.p.replace(/[^+0-9]/g,"");c.textContent="📞 Call";li.append(c)}ul.append(li)})}).catch(function(){ns.textContent="The map search is busy. Please try again in a minute."})}
document.getElementById("geo").onclick=function(){if(!navigator.geolocation){ns.textContent="Location is not available. Type a town instead.";return}ns.textContent="Asking for your location…";navigator.geolocation.getCurrentPosition(function(p){show(p.coords.latitude,p.coords.longitude)},function(){ns.textContent="No problem - type a town or city instead."},{maximumAge:600000,timeout:15000})};
function city(){var v=document.getElementById("city").value.trim();if(!v)return;ns.textContent="Finding "+v+"…";fetch("https://nominatim.openstreetmap.org/search?format=json&limit=1&q="+encodeURIComponent(v)).then(function(r){return r.json()}).then(function(j){if(j[0])show(+j[0].lat,+j[0].lon);else ns.textContent="Town not found. Try adding the country."})}
document.getElementById("go").onclick=city;document.getElementById("city").onkeydown=function(e){if(e.key==="Enter")city()};var pc=new URLSearchParams(location.search).get("q");if(pc){document.getElementById("city").value=pc;city()}})();</script>'; }
function mhm2_ld($data){ add_action('wp_head',function() use($data){ echo '<script type="application/ld+json">'.wp_json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>'."\n"; },6); }
function mhm2_breadcrumb($name,$path){
  mhm2_ld(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
    ['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>home_url('/')],
    ['@type'=>'ListItem','position'=>2,'name'=>$name,'item'=>home_url($path)],
  ]]);
}
function mhm2_itemlist($slug,$title){
  $songs=mhm2_songs($slug); if(!$songs) return; $it=[];
  foreach($songs as $i=>$s) $it[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$s['t'],'url'=>home_url(mhm2_song_href($s,$slug))];
  mhm2_ld(['@context'=>'https://schema.org','@type'=>'ItemList','name'=>'Songs for when you feel '.strtolower($title),'itemListElement'=>$it]);
}
function mhm2_meta($desc,$index,$canon,$alts=false){
  add_action('wp_head',function() use($desc,$index,$canon,$alts){ echo '<meta name="robots" content="'.($index?'index,follow':'noindex,follow').'">'."\n".'<link rel="canonical" href="'.esc_url(home_url($canon)).'">'."\n".'<meta name="x-desc" content="'.esc_attr($desc).'">'."\n";
    if($alts) echo '<link rel="alternate" hreflang="en" href="'.esc_url(home_url($canon)).'"><link rel="alternate" hreflang="x-default" href="'.esc_url(home_url($canon)).'">'."\n"; },1); }
add_action('template_redirect', function(){
  if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['awpwa'])) return;
  $r=mhm_route(); $moods=mhm_moods(); $L=mhm2_lines(); $cc=mhm2_cc(); $back=true; $st=200;
  if ($r==='mhm-sitemap.xml'){ status_header(200); header('Content-Type: application/xml'); echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach(array_merge(['/','/help/','/near/','/help/countries/','/guides/','/about/','/privacy/','/terms/','/safety/','/contact/','/mentalhealthmusic-questions/','/ask-mentalhealthmusic/'],(function(){ $o=[]; foreach(get_posts(['post_type'=>'mhm_qa','post_status'=>'publish','numberposts'=>200]) as $p){ $u=wp_make_link_relative(get_permalink($p)); if($u) $o[]=$u; } return $o; })(),array_map(fn($m)=>"/mood/$m/",array_filter(array_keys($moods),fn($m)=>mhm_mood_count($m)>=5)),array_map(fn($c)=>"/help/$c/",array_keys($L)),function_exists('mhm_dir_sitemap')?mhm_dir_sitemap():[],function_exists('mhm_guides')?array_map(fn($g)=>"/guides/$g/",array_keys(mhm_guides())):[],(defined('MHM_CALM_ON')&&MHM_CALM_ON&&function_exists('mhm_calm_sitemap'))?mhm_calm_sitemap():[]) as $u) echo '<url><loc>'.esc_url(home_url($u)).'</loc></url>'; echo '</urlset>'; exit; }
  if ($r===''){ $title=MHM_BRAND; $back=false; mhm2_meta('Free calm songs by mood, breathing tools and gentle guides for hard days. Mental Health Music is support, not a cure, and not medical advice.',true,'/',true);
    $body='<section class="pad" style="padding-top:14px"><a class="btn wide" href="/near/">📍 Help near me</a><a class="btn wide" style="margin-top:8px" href="/guides/">📘 What to do: guides</a></section>'.mhm_home().'<section class="pad" id="mh"></section><script>try{var h=JSON.parse(localStorage.getItem("mhm_hist")||"[]");if(h.length){var e=document.getElementById("mh"),c={};h.slice(-30).forEach(function(x){c[x.m]=(c[x.m]||0)+1});e.innerHTML="<h2>Your recent check-ins</h2><p class=\"muted\">Kept on this phone only. <button type=\"button\" class=\"btn ghost\" id=\"clr\" style=\"padding:4px 10px;font-size:.85rem\">Clear</button></p>";var p=document.createElement("p");p.textContent=Object.keys(c).map(function(k){return k.replace(/-/g," ")+" × "+c[k]}).join(" · ");e.append(p);document.getElementById("clr").onclick=function(){localStorage.removeItem("mhm_hist");e.innerHTML=""}}}catch(x){}</script>'; }
  elseif (preg_match('~^mood/([a-z-]+)$~',$r,$m) && isset($moods[$m[1]])){ $title=$moods[$m[1]][0]; $mn=mhm_mood_count($m[1]); mhm2_meta('Songs for when you feel '.strtolower($title).', plus gentle words and breathing tools. Free to listen, no account. Not medical advice.',$mn>=5,"/mood/{$m[1]}/",true); mhm2_breadcrumb($title,"/mood/{$m[1]}/"); mhm2_itemlist($m[1],$title); $body=mhm2_player($m[1]);
    if($m[1]==='panicking') $body='<section class="pad"><div class="gentle"><p><b>Having a panic attack?</b> Breathe in slowly for 4, hold for 4, out for 6. Name 5 things you can see. If you feel unsafe, call now:</p></div>'.mhm2_lines_html($cc).'<p><a href="/guides/when-to-call/">When to call a crisis line</a></p></section>'.$body;
    if($mn<5) $body='<section class="pad"><p class="gentle">More songs for this mood are coming soon.</p></section>'.$body; }
  elseif (function_exists('mhm_guides') && preg_match('~^guides(?:/([a-z-]+))?$~',$r,$m) && (empty($m[1])||isset(mhm_guides()[$m[1]]))){ $gs=$m[1]??''; $g=$gs?mhm_guides()[$gs]:['What to do','Step-by-step guides for you, family and friends, and carers.'];
    $gpath='/guides/'.($gs?"$gs/":''); $title=$g[0]; mhm2_meta($g[1].' Based on WHO and national health service guidance. Not medical advice.',true,$gpath,true); mhm2_breadcrumb($title,$gpath);
    if($gs===''){ $parts=[]; foreach(mhm_guides() as $k=>$x) $parts[]=['@type'=>'WebPage','name'=>$x[0],'url'=>home_url('/guides/'.$k.'/')]; mhm2_ld(['@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>$title,'description'=>$g[1],'url'=>home_url($gpath),'inLanguage'=>'en','isPartOf'=>['@type'=>'WebSite','name'=>MHM_BRAND,'url'=>home_url('/')],'hasPart'=>$parts]); }
    else mhm2_ld(['@context'=>'https://schema.org','@type'=>'WebPage','name'=>$title,'description'=>$g[1],'url'=>home_url($gpath),'inLanguage'=>'en','isPartOf'=>['@type'=>'WebSite','name'=>MHM_BRAND,'url'=>home_url('/')]]);
    $body=mhm_guide_html($gs,$cc); }
  elseif ($r==='songs'){ $title='All songs'; mhm2_meta('Free calm songs to listen to. No account, not medical advice.',true,'/songs/'); $body='<section class="pad"><h1>Songs</h1><p class="muted">Press play for calm songs, or <a href="/">pick how you feel</a> for songs that match.</p></section>'.mhm2_player('calm-grateful',true); }
  elseif ($r==='favourites'){ $title='Favourites'; mhm2_meta('Your saved songs, kept on this device.',false,'/favourites/'); $body=mhm2_favs(); }
  elseif ($r==='near'){ $title='Help near me'; mhm2_meta('Find mental health services near you on a map, with crisis lines first. Your location is not saved.',true,'/near/',true); mhm2_breadcrumb('Help near me','/near/'); $body=mhm2_near($cc); }
  elseif ($r==='help'){ $title='Need help now?'; mhm2_meta('Free crisis lines and mental health helplines by country, with local services near you. Find someone to talk to now. You are not alone.',true,'/help/',true); mhm2_breadcrumb('Need help now?','/help/');
    $body='<section class="pad"><h1>Need help now?</h1>'.mhm2_lines_html($cc).'<p><a class="btn wide" href="/near/">📍 Find services near me</a></p><h2>Other countries</h2><p><a href="/help/countries/">See crisis lines by country</a></p></section>'; }
  elseif ($r==='help/countries'){ $title='Crisis lines by country'; mhm2_meta('Official crisis lines by country, checked on each service\'s website.',true,'/help/countries/',true);
    $body='<section class="pad"><h1>Crisis lines by country</h1><ul class="lines">'; foreach($L as $c=>$x) $body.='<li><a href="/help/'.$c.'/">'.esc_html($x[0]).'</a></li>'; $body.='</ul><div class="gentle"><p>Country not listed? Call your local emergency number if you are in danger, or find a helpline at <a href="https://findahelpline.com/" target="_blank" rel="noopener">findahelpline.com</a>.</p></div></section>'; }
  elseif (preg_match('~^help/([a-z]{2})(?:/([a-z0-9-]{2,60}))?$~',$r,$m)){
    $c=$m[1]; $city=isset($m[2])?ucwords(str_replace('-',' ',$m[2])):''; $has=isset($L[$c]); $cn=$has?$L[$c][0]:strtoupper($c);
    $title=$city?"Mental health help in $city":"Mental health help in $cn";
    mhm2_meta($has?"Crisis lines and mental health services in $cn. Free and confidential.":'Mental health help',$has&&!$city,'/help/'.$c.'/'.($city?$m[2].'/':''),true);
    $body='<section class="pad"><h1>'.esc_html($title).'</h1></section>'.str_replace('id="geo"','id="geo"',mhm2_near($c));
    if($city) $body.='<script>document.getElementById("city").value='.wp_json_encode($city.', '.$cn).';document.getElementById("go").click()</script>'; }
  else return;
  status_header($st); ob_start(); mhm_shell($title,$body,$back); $h=ob_get_clean();
  if(preg_match('~<meta name="x-desc" content="([^"]*)">\n?~',$h,$mm)){ $h=str_replace($mm[0],'',$h); $h=preg_replace('~<meta name="description" content="[^"]*">~','<meta name="description" content="'.$mm[1].'">',$h,1); }
  echo $h; exit;
}, 4);
add_filter('robots_txt',function($t){ return $t."\nSitemap: ".home_url('/mhm-sitemap.xml')."\n"; },100);
