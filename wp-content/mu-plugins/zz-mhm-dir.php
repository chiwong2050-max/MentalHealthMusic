<?php
/* Plugin Name: mentalhealthmusic help directory (t1780) - own DB near search, /help/<cc>/<city>/ pages. Delete this file to undo (site falls back to v2 live map). */
if (!defined('ABSPATH')) exit;
function mhm_dir_db(){ static $d=null; if($d===null){ try{ $d=new PDO('sqlite:'.dirname(ABSPATH).'/private/services.sqlite',null,null,[PDO::ATTR_TIMEOUT=>2]); $d->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);}catch(Exception $e){$d=false;} } return $d; }
function mhm_dir_min(){ return 5; }
function mhm_dir_cities($cc,$min=1,$lim=500){ $d=mhm_dir_db(); if(!$d) return []; $s=$d->prepare('select city,city_slug,count(*) n from services where cc=? and city_slug<>"" and hidden=0 group by city_slug having n>=? order by n desc limit '.(int)$lim); $s->execute([strtoupper($cc),$min]); return $s->fetchAll(PDO::FETCH_ASSOC); }
function mhm_dir_sitemap(){ $d=mhm_dir_db(); if(!$d) return []; $L=mhm2_lines(); $o=[]; foreach($d->query('select lower(cc) c,city_slug s,count(*) n from services where city_slug<>"" and hidden=0 group by cc,city_slug having n>='.mhm_dir_min()) as $r) if(isset($L[$r['c']])) $o[]='/help/'.$r['c'].'/'.$r['s'].'/'; return $o; }
function mhm_dir_li($x,$km=null){ $h='<li><div><b>'.esc_html($x['name']).'</b><small>'.esc_html(ucfirst($x['kind'])).($x['addr']?' · '.esc_html($x['addr']):'').($km!==null?' · '.number_format($km,1).' km':'').'</small>';
  if($x['website']) $h.=' <a href="'.esc_url($x['website']).'" target="_blank" rel="noopener nofollow">website</a>';
  $h.='</div>'; if($x['phone']) $h.='<a class="call" href="tel:'.esc_attr(preg_replace('/[^+0-9]/','',$x['phone'])).'">📞 Call</a>'; return $h.'</li>'; }
function mhm_dir_credit(){ return '<p class="muted small">Listings from <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap contributors</a> (ODbL) and, in Australia, the <a href="https://www.acnc.gov.au/" target="_blank" rel="noopener">ACNC Charity Register</a> (CC BY 3.0 AU). Updated weekly. Listings may be incomplete or out of date - please check with the service before you go. Not an endorsement. <a href="https://www.openstreetmap.org/fixthemap" target="_blank" rel="noopener">Add a missing service</a>.</p>'; }
function mhm_dir_near($cc,$pre='',$h1=false){ $pre=esc_attr($pre);
 return '<section class="pad">'.($h1?'<h1>Help near me</h1>':'').mhm2_lines_html($cc).'<h2>Mental health services near you</h2><p class="muted">Your exact location stays on your phone. We only use a rounded area (about 1 km) to find services, and we do not save it.</p>
<p><button class="btn" type="button" id="geo">📍 Use my location</button></p><div class="row" style="display:flex;gap:8px;flex-wrap:wrap"><input id="city" value="'.$pre.'" placeholder="Or type a town or city" style="flex:1;min-width:180px;padding:10px;border-radius:12px;border:1px solid #d6d1e8;font:inherit"><button class="btn ghost" type="button" id="go">Search</button></div>
<p id="ns" class="muted" aria-live="polite"></p><ul id="nl" class="lines"></ul>'.mhm_dir_credit().'</section>
<script>(function(){var ns=document.getElementById("ns"),ul=document.getElementById("nl");
var FB="We could not load services right now. If you need help, please call one of the crisis lines above. In danger? Call your local emergency number.";
function get(u){var c=window.AbortController?new AbortController():null,t=setTimeout(function(){if(c)c.abort()},3000);return fetch(u,c?{signal:c.signal}:{}).then(function(r){clearTimeout(t);if(!r.ok)throw 0;return r.json()}).catch(function(e){clearTimeout(t);throw e})}
function draw(j){ul.innerHTML="";if(j.place)ns.textContent="";var it=j.items||[];ns.textContent=it.length?it.length+" services found"+(j.place?" near "+j.place:"")+", nearest first.":"No services are listed near here yet. Please use the crisis lines above or ask your doctor.";
it.forEach(function(x){var li=document.createElement("li"),dv=document.createElement("div"),b=document.createElement("b"),s=document.createElement("small");b.textContent=x.n;s.textContent=[x.k,x.a,x.d!=null?x.d.toFixed(1)+" km":""].filter(Boolean).join(" · ");dv.append(b,s);if(x.w&&/^https?:/.test(x.w)){var a=document.createElement("a");a.href=x.w;a.target="_blank";a.rel="noopener nofollow";a.textContent=" website";s.append(a)}var m=document.createElement("a");m.href="https://www.openstreetmap.org/?mlat="+x.la+"&mlon="+x.lo+"#map=17/"+x.la+"/"+x.lo;m.target="_blank";m.rel="noopener";m.textContent=" map";s.append(m);li.append(dv);if(x.p){var c=document.createElement("a");c.className="call";c.href="tel:"+x.p.replace(/[^+0-9]/g,"");c.textContent="📞 Call";li.append(c)}ul.append(li)})}
function run(u){ns.textContent="Searching nearby services…";ul.innerHTML="";get(u).then(draw).catch(function(){ns.textContent=FB})}
document.getElementById("geo").onclick=function(){if(!navigator.geolocation){ns.textContent="Location is not available. Type a town instead.";return}ns.textContent="Asking for your location…";var done=0,t=setTimeout(function(){if(!done){done=1;ns.textContent="Location is taking too long. Type a town or city instead."}},8000);navigator.geolocation.getCurrentPosition(function(p){if(done)return;done=1;clearTimeout(t);run("/mhm-near.php?lat="+p.coords.latitude.toFixed(2)+"&lon="+p.coords.longitude.toFixed(2))},function(){if(done)return;done=1;clearTimeout(t);ns.textContent="No problem - type a town or city instead."},{maximumAge:600000,timeout:7000})};
function city(){var v=document.getElementById("city").value.trim();if(v)run("/mhm-near.php?q="+encodeURIComponent(v)+"&cc='.esc_js($cc).'")}
document.getElementById("go").onclick=city;document.getElementById("city").onkeydown=function(e){if(e.key==="Enter")city()};var pc=new URLSearchParams(location.search).get("q");if(pc){document.getElementById("city").value=pc;city()}})();</script>'; }
add_action('template_redirect', function(){
  if (is_admin() || is_feed() || isset($_GET['awpwa']) || !function_exists('mhm2_lines')) return;
  $r=mhm_route(); $L=mhm2_lines(); $cc=mhm2_cc(); $d=mhm_dir_db();
  if ($r==='near'){ $title='Help near me'; mhm2_meta('Find mental health services near you, with crisis lines first. Your location is not saved.',true,'/near/',true); if(function_exists('mhm2_breadcrumb')) mhm2_breadcrumb('Help near me','/near/'); $body=mhm_dir_near($cc,'',true); }
  elseif (preg_match('~^help/([a-z]{2})/([a-z0-9-]{2,60})$~',$r,$m) && $d){
    $c=$m[1]; $s=$d->prepare('select * from services where cc=? and city_slug=? and hidden=0 order by name limit 300'); $s->execute([strtoupper($c),$m[2]]); $rows=$s->fetchAll(PDO::FETCH_ASSOC);
    $has=isset($L[$c]); $cn=$has?$L[$c][0]:strtoupper($c); $city=$rows?$rows[0]['city']:ucwords(str_replace('-',' ',$m[2]));
    $n=count($rows); $title="Mental health help in $city";
    mhm2_meta("$n mental health services in $city, $cn, plus free crisis lines. Psychologists, counselling, psychiatry and support services.",$has&&$n>=mhm_dir_min(),"/help/$c/{$m[2]}/",true);
    $body='<section class="pad"><h1>'.esc_html($title).'</h1><p class="muted">'.($n?"$n services listed in and around ".esc_html($city).'.':'No services are listed here yet.').' <a href="/help/'.$c.'/">'.esc_html($cn).'</a></p></section>'.mhm_dir_near($c,'').'<section class="pad"><h2>Services in '.esc_html($city).'</h2><ul class="lines">'.implode('',array_map('mhm_dir_li',$rows)).'</ul></section>';
    if($n) add_action('wp_head',function() use($rows,$city){ $it=[]; foreach(array_slice($rows,0,30) as $i=>$x) $it[]=['@type'=>'ListItem','position'=>$i+1,'item'=>array_filter(['@type'=>'MedicalBusiness','name'=>$x['name'],'telephone'=>$x['phone'],'url'=>$x['website'],'geo'=>['@type'=>'GeoCoordinates','latitude'=>$x['lat'],'longitude'=>$x['lon']]])]; echo '<script type="application/ld+json">'.wp_json_encode(['@context'=>'https://schema.org','@type'=>'ItemList','name'=>"Mental health services in $city",'itemListElement'=>$it]).'</script>'; },2);
  }
  elseif (preg_match('~^help/([a-z]{2})$~',$r,$m) && $m[1]!=='countries'){
    $c=$m[1]; $has=isset($L[$c]); $cn=$has?$L[$c][0]:strtoupper($c); $title="Mental health help in $cn";
    mhm2_meta("Crisis lines and mental health services in $cn. Free and confidential.",$has,"/help/$c/",true);
    $ci=mhm_dir_cities($c,1,200); $body='<section class="pad"><h1>'.esc_html($title).'</h1></section>'.mhm_dir_near($c);
    if($ci){ $body.='<section class="pad"><h2>Services by city</h2><ul class="lines">'; foreach($ci as $x) $body.='<li><a href="/help/'.$c.'/'.esc_attr($x['city_slug']).'/">'.esc_html($x['city']).'</a> <small>'.(int)$x['n'].'</small></li>'; $body.='</ul></section>'; }
  }
  else return;
  status_header(200); ob_start(); mhm_shell($title,$body,true); $h=ob_get_clean();
  if(preg_match('~<meta name="x-desc" content="([^"]*)">\n?~',$h,$mm)){ $h=str_replace($mm[0],'',$h); $h=preg_replace('~<meta name="description" content="[^"]*">~','<meta name="description" content="'.$mm[1].'">',$h,1); }
  echo $h; exit;
}, 3);
