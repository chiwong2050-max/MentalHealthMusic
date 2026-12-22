<?php
/* Plugin Name: mentalhealthmusic calm - calm sounds mixer (Web Audio, no audio files) + breathing helper. Delete this file to undo. */
if (!defined('ABSPATH')) exit;

/* Switch, OFF by default. While it is off this file registers nothing at all:
   no hooks, no routes, no menu links, no screens. Turn it on with
   define('MHM_CALM_ON', true) in a site config when you are ready. */
if (!defined('MHM_CALM_ON')) define('MHM_CALM_ON', false);
if (!MHM_CALM_ON) return;

/* Seven calm sounds, each made live in the browser with the Web Audio API.
   No audio files are used, so there is no bandwidth cost and nothing to download. */
function mhm_calm_sounds() {
  return [
    ['gentle-rain',   '🌧️', 'Gentle Rain'],
    ['ocean-waves',   '🌊', 'Ocean Waves'],
    ['soft-wind',     '🍃', 'Soft Wind'],
    ['fireplace',     '🔥', 'Fireplace'],
    ['brown-noise',   '🟤', 'Soft Brown Noise'],
    ['pink-noise',    '🎚️', 'Soft Pink Noise'],
    ['gentle-chimes', '🔔', 'Gentle Chimes'],
  ];
}

/* Pages this module adds, for the site sitemap (used only when the module is on). */
function mhm_calm_sitemap() { return ['/calm-sounds/', '/breathing/']; }

/* Route handler. Runs at priority 4, before the core 404 handler (priority 5). */
add_action('template_redirect', function () {
  if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['awpwa'])) return;
  if (!function_exists('mhm_route') || !function_exists('mhm_shell')) return;
  $r = mhm_route();
  if ($r === 'calm-sounds') {
    $title = 'Calm sounds';
    $desc  = 'Mix gentle rain, ocean waves, soft wind, fireplace and soft noise in your browser. Free, no account. Support, not medical advice.';
    $canon = '/calm-sounds/';
    $body  = mhm_calm_sounds_body();
  } elseif ($r === 'breathing') {
    $title = 'Breathing helper';
    $desc  = 'A simple guided breathing circle: breathe in for 4, hold for 4, breathe out for 6. Free, no account. Support, not medical advice.';
    $canon = '/breathing/';
    $body  = mhm_calm_breathing_body();
  } else {
    return;
  }
  mhm_calm_head($desc, $canon);
  if (function_exists('mhm2_breadcrumb')) mhm2_breadcrumb($title, $canon);
  if (function_exists('mhm2_ld')) mhm_calm_ld($r, $title, $desc, $canon);
  $body = mhm_calm_crumb($title) . $body;
  status_header(200);
  ob_start(); mhm_shell($title, $body, true); $h = ob_get_clean();
  /* Give these pages their own description instead of the site tagline. */
  $tag = '<meta name="description" content="' . esc_attr($desc) . '">';
  $h = preg_replace('~<meta name="description" content="[^"]*">~', str_replace(['\\', '$'], ['\\\\', '\$'], $tag), $h, 1);
  echo $h; exit;
}, 4);

/* Small visible breadcrumb, like the other inner pages (Home > page). */
function mhm_calm_crumb($title) {
  return '<nav class="muted small" aria-label="Breadcrumb" style="margin:8px 16px 0"><a href="/">Home</a> › <span>' . esc_html($title) . '</span></nav>';
}

/* Page-type JSON-LD for the calm pages. The BreadcrumbList from mhm2_breadcrumb stays as it is. */
function mhm_calm_ld($route, $title, $desc, $canon) {
  $page = [
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => $title,
    'description' => $desc,
    'url' => home_url($canon),
    'inLanguage' => 'en',
    'isPartOf' => ['@type' => 'WebSite', 'name' => MHM_BRAND, 'url' => home_url('/')],
  ];
  if ($route === 'calm-sounds') {
    $items = [];
    foreach (mhm_calm_sounds() as $i => $s) {
      $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $s[2]];
    }
    $page['mainEntity'] = ['@type' => 'ItemList', 'name' => 'Calm sounds', 'numberOfItems' => count($items), 'itemListElement' => $items];
  } else {
    $page['mainEntity'] = [
      '@type' => 'HowTo',
      'name' => 'Guided breathing: breathe in for 4, hold for 4, breathe out for 6',
      'step' => [
        ['@type' => 'HowToStep', 'position' => 1, 'name' => 'Breathe in', 'text' => 'Breathe in gently through your nose for a count of 4.'],
        ['@type' => 'HowToStep', 'position' => 2, 'name' => 'Hold', 'text' => 'Hold your breath softly for a count of 4.'],
        ['@type' => 'HowToStep', 'position' => 3, 'name' => 'Breathe out', 'text' => 'Breathe out slowly through your mouth for a count of 6.'],
      ],
    ];
  }
  mhm2_ld($page);
}

/* Head tags for the two calm pages: robots, canonical and the small page CSS. */
function mhm_calm_head($desc, $canon) {
  add_action('wp_head', function () use ($desc, $canon) {
    echo '<meta name="robots" content="index,follow">' . "\n";
    echo '<link rel="canonical" href="' . esc_url(home_url($canon)) . '">' . "\n";
    echo '<style id="mhm-calm-css">' . mhm_calm_css() . '</style>' . "\n";
  }, 1);
}

/* Site-wide: add two quiet links to the footer menu, in the site's own style.
   Buffers the page so the links land inside the existing footer. */
add_action('template_redirect', function () {
  if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) return;
  ob_start(function ($h) {
    if (stripos($h, '<footer class="nm">') === false) return $h;
    $add = ' · <a href="/calm-sounds/">Calm sounds</a> · <a href="/breathing/">Breathing</a>';
    return str_replace('<a href="/help/">Helplines</a>', '<a href="/help/">Helplines</a>' . $add, $h);
  });
}, 0);

function mhm_calm_css() {
  return '.calm-list{display:grid;grid-template-columns:1fr;gap:10px}'
    . '@media(min-width:520px){.calm-list{grid-template-columns:1fr 1fr}}'
    . '.calm-row{background:#fff;border-radius:16px;padding:12px;box-shadow:0 1px 3px rgba(40,20,90,.08)}'
    . '.calm-toggle.btn{width:100%;display:flex;align-items:center;gap:10px;text-align:left}'
    . '.calm-toggle .ic{font-size:1.3rem}.calm-toggle .nm{flex:1;font-weight:600}.calm-toggle .st{font-size:.8rem;opacity:.75}'
    . '.calm-toggle.btn[aria-pressed="true"]{background:var(--c);color:#fff;border-color:var(--c)}'
    . '.calm-toggle.btn[aria-pressed="true"] .st{opacity:.9}'
    . '.calm-vol{width:100%;margin-top:10px;accent-color:var(--c)}'
    . '.calm-master .row{display:flex;align-items:center;gap:10px;margin-top:12px;flex-wrap:wrap}'
    . '.calm-lbl{font-weight:600}#calm-master{width:100%;margin-top:8px;accent-color:var(--c)}'
    . '#calm-sleep{border:1px solid #d6d1e8;border-radius:10px;padding:9px;font:inherit;background:#fff}'
    . '.br-wrap{display:flex;justify-content:center;margin:26px 0}'
    . '.br-circle{width:200px;height:200px;border-radius:50%;background:rgba(91,75,183,.16);border:2px solid var(--c);display:flex;align-items:center;justify-content:center;transition:transform .6s ease}'
    . '.br-phase{font-size:1.05rem;font-weight:600;margin:0}.br-count{font-size:2rem;font-weight:700;margin:.1em 0 0}';
}

function mhm_calm_sounds_body() {
  $rows = '';
  foreach (mhm_calm_sounds() as $s) {
    $rows .= '<div class="calm-row"><button class="btn ghost calm-toggle" type="button" data-sound="' . esc_attr($s[0]) . '" aria-pressed="false">'
      . '<span class="ic" aria-hidden="true">' . $s[1] . '</span><span class="nm">' . esc_html($s[2]) . '</span><span class="st">Play</span></button>'
      . '<input class="calm-vol" type="range" min="0" max="100" step="1" value="50" data-sound="' . esc_attr($s[0]) . '" aria-label="' . esc_attr($s[2]) . ' volume"></div>';
  }
  return '<section class="pad"><h1>Calm sounds</h1>'
    . '<p class="muted">Gentle sounds made in your browser. No downloads, no files, nothing to install. Tap a sound to start, mix as many as you like, and slide the volume.</p>'
    . '<div class="card calm-master"><label class="calm-lbl" for="calm-master">Master volume <span id="calm-master-v">80%</span></label>'
    . '<input id="calm-master" type="range" min="0" max="100" step="1" value="80">'
    . '<div class="row"><label class="calm-lbl" for="calm-sleep">🌙 Sleep timer</label>'
    . '<select id="calm-sleep"><option value="0">Off</option><option value="15">15 min</option><option value="30">30 min</option><option value="60">60 min</option><option value="90">90 min</option></select>'
    . '<span id="calm-sleep-l" class="muted"></span></div>'
    . '<p style="margin:12px 0 0"><button class="btn" type="button" id="calm-stop">Stop all sounds</button></p></div>'
    . '<div class="calm-list">' . $rows . '</div>'
    . '<p class="gentle">These sounds are for comfort and calm, and they start only when you tap. They are <b>not medical advice</b> or a treatment, and they are not an emergency service. If you feel unsafe, <a href="/help/">get help now</a>.</p>'
    . '</section>'
    . '<script>' . mhm_calm_sounds_js() . '</script>';
}

function mhm_calm_sounds_js() { return <<<'JS'
(function(){
  var rows=[].slice.call(document.querySelectorAll('.calm-toggle'));
  if(!rows.length)return;
  var AC=window.AudioContext||window.webkitAudioContext;
  var ctx=null,master=null,voices={};
  function masterVal(){var el=document.getElementById('calm-master');return el?+el.value/100:0.8;}
  function ensure(){ if(!AC)return null; if(!ctx){ctx=new AC();master=ctx.createGain();master.gain.value=masterVal();master.connect(ctx.destination);} if(ctx.state==='suspended')ctx.resume(); return ctx; }
  function noise(brown){ var len=ctx.sampleRate*4,b=ctx.createBuffer(1,len,ctx.sampleRate),d=b.getChannelData(0),last=0,i,w; for(i=0;i<len;i++){w=Math.random()*2-1; if(brown){last=(last+0.02*w)/1.02;d[i]=last*3.5;}else d[i]=w;} return b; }
  function voice(id,gain){
    var nodes=[],timers=[],stopped=false,t=function(n){nodes.push(n);return n;};
    function noiseSrc(brown,type,freq,q){ var s=t(ctx.createBufferSource()); s.buffer=noise(brown); s.loop=true; var f=t(ctx.createBiquadFilter()); f.type=type; f.frequency.value=freq; f.Q.value=(q||0.7); s.connect(f); f.connect(gain); s.start(); return f; }
    if(id==='gentle-rain'){ var f=noiseSrc(false,'bandpass',1400,0.4); var l=t(ctx.createOscillator()),g=t(ctx.createGain()); l.frequency.value=0.2; g.gain.value=250; l.connect(g); g.connect(f.frequency); l.start(); }
    else if(id==='ocean-waves'){ var f2=noiseSrc(false,'lowpass',600,0.5); var l2=t(ctx.createOscillator()),g2=t(ctx.createGain()); l2.frequency.value=0.09; g2.gain.value=400; l2.connect(g2); g2.connect(f2.frequency); l2.start(); var sw=t(ctx.createOscillator()),sg=t(ctx.createGain()); sw.frequency.value=0.09; sg.gain.value=0.35; sw.connect(sg); sg.connect(gain.gain); sw.start(); }
    else if(id==='soft-wind'){ var f3=noiseSrc(false,'bandpass',500,0.3); var l3=t(ctx.createOscillator()),g3=t(ctx.createGain()); l3.frequency.value=0.13; g3.gain.value=300; l3.connect(g3); g3.connect(f3.frequency); l3.start(); }
    else if(id==='fireplace'){ noiseSrc(false,'lowpass',400,0.6); (function crackle(){ if(stopped)return; var c=ctx.createOscillator(),cg=ctx.createGain(); c.type='triangle'; c.frequency.value=90+Math.random()*500; cg.gain.value=0; c.connect(cg); cg.connect(gain); var tt=ctx.currentTime; cg.gain.setValueAtTime(0.12*Math.random(),tt); cg.gain.exponentialRampToValueAtTime(0.0001,tt+0.06); c.start(tt); c.stop(tt+0.08); timers.push(window.setTimeout(crackle,120+Math.random()*900)); })(); }
    else if(id==='brown-noise'){ noiseSrc(true,'lowpass',900,0.5); }
    else if(id==='pink-noise'){ noiseSrc(false,'lowpass',1200,0.4); }
    else if(id==='gentle-chimes'){ var notes=[523.25,587.33,659.25,783.99,880]; (function strike(){ if(stopped)return; var oo=ctx.createOscillator(),og=ctx.createGain(); oo.type='sine'; oo.frequency.value=notes[Math.floor(Math.random()*notes.length)]; og.gain.value=0; oo.connect(og); og.connect(gain); var tt=ctx.currentTime; og.gain.setValueAtTime(0.0001,tt); og.gain.exponentialRampToValueAtTime(0.18,tt+0.02); og.gain.exponentialRampToValueAtTime(0.0001,tt+3.5); oo.start(tt); oo.stop(tt+3.6); timers.push(window.setTimeout(strike,1500+Math.random()*3500)); })(); }
    return { gain:gain, stop:function(){ stopped=true; timers.forEach(function(x){window.clearTimeout(x)}); nodes.forEach(function(n){ try{ if(n.stop)n.stop(); n.disconnect(); }catch(e){} }); try{gain.disconnect()}catch(e){} } };
  }
  function play(id,v){ if(!ensure())return; if(voices[id]){ setv(id,v); return; } var g=ctx.createGain(); g.gain.value=0; g.connect(master); voices[id]=voice(id,g); g.gain.setTargetAtTime(v,ctx.currentTime,0.4); }
  function setv(id,v){ var vo=voices[id]; if(vo)vo.gain.gain.setTargetAtTime(v,ctx.currentTime,0.1); }
  function stop(id){ var vo=voices[id]; if(!vo)return; try{vo.gain.gain.setTargetAtTime(0,ctx.currentTime,0.2)}catch(e){} window.setTimeout(function(){vo.stop()},400); delete voices[id]; }
  function stopAll(){ Object.keys(voices).forEach(stop); }
  function resetBtns(){ rows.forEach(function(b){ b.setAttribute('aria-pressed','false'); var x=b.querySelector('.st'); if(x)x.textContent='Play'; }); }
  var mv=document.getElementById('calm-master'), mvl=document.getElementById('calm-master-v');
  if(mv){ mv.addEventListener('input',function(){ if(master)master.gain.value=+mv.value/100; if(mvl)mvl.textContent=mv.value+'%'; }); }
  rows.forEach(function(b){
    var id=b.dataset.sound, vol=b.parentNode.querySelector('.calm-vol'), st=b.querySelector('.st');
    b.addEventListener('click',function(){
      if(voices[id]){ stop(id); b.setAttribute('aria-pressed','false'); if(st)st.textContent='Play'; return; }
      play(id, vol?+vol.value/100:0.5); b.setAttribute('aria-pressed','true'); if(st)st.textContent='Playing';
    });
    if(vol)vol.addEventListener('input',function(){ if(voices[id])setv(id,+vol.value/100); });
  });
  var sb=document.getElementById('calm-stop');
  if(sb)sb.addEventListener('click',function(){ stopAll(); stopSleep(true); resetBtns(); });
  var sel=document.getElementById('calm-sleep'), lab=document.getElementById('calm-sleep-l'), sleepT=null,endAt=0;
  function stopSleep(clearLabel){ if(sleepT){clearInterval(sleepT);sleepT=null;} if(sel)sel.value='0'; if(clearLabel&&lab)lab.textContent=''; }
  if(sel)sel.addEventListener('change',function(){
    if(sleepT){clearInterval(sleepT);sleepT=null;}
    var v=parseInt(sel.value,10)||0;
    if(v<=0){ if(lab)lab.textContent=''; return; }
    endAt=Date.now()+v*60000; if(lab)lab.textContent='Stops in '+v+' min';
    sleepT=setInterval(function(){
      var left=endAt-Date.now();
      if(left<=0){ if(lab)lab.textContent='Stopped. Sleep well.'; stopAll(); resetBtns(); if(sleepT){clearInterval(sleepT);sleepT=null;} if(sel)sel.value='0'; return; }
      if(master&&left<=30000)master.gain.value=Math.max(0,left/30000)*masterVal();
      if(lab)lab.textContent='Stops in '+Math.ceil(left/60000)+' min';
    },1000);
  });
})();
JS;
}

function mhm_calm_breathing_body() {
  return '<section class="pad" style="text-align:center"><h1>Breathing helper</h1>'
    . '<p class="muted">A simple rhythm: breathe in for 4, hold for 4, breathe out for 6. Follow the circle.</p>'
    . '<label class="muted" style="display:inline-flex;align-items:center;gap:8px;margin-top:4px"><input type="checkbox" id="br-rm"> Reduce motion</label>'
    . '<div class="br-wrap"><div class="br-circle" id="br-c"><div><p class="br-phase" id="br-p">Ready?</p><p class="br-count" id="br-n"></p></div></div></div>'
    . '<p><button class="btn" type="button" id="br-go">Start breathing</button></p>'
    . '<div class="prose" style="text-align:left;margin-top:6px"><h2>How it works</h2><ol>'
    . '<li>Breathe in gently through your nose for a count of 4.</li>'
    . '<li>Hold your breath softly for a count of 4.</li>'
    . '<li>Breathe out slowly through your mouth for a count of 6.</li>'
    . '<li>Repeat for a few minutes, for as long as it feels helpful.</li></ol></div>'
    . '<p class="gentle" style="text-align:left">This is a simple calm exercise, <b>not medical advice</b>. If you feel dizzy or unwell, stop and breathe normally. In crisis, <a href="/help/">get help now</a>.</p>'
    . '</section>'
    . '<script>' . mhm_calm_breathing_js() . '</script>';
}

function mhm_calm_breathing_js() { return <<<'JS'
(function(){
  var PH=[['Breathe in',4],['Hold',4],['Breathe out',6]];
  var c=document.getElementById('br-c'),p=document.getElementById('br-p'),n=document.getElementById('br-n'),go=document.getElementById('br-go'),rm=document.getElementById('br-rm');
  if(!c||!go)return;
  var idx=0,left=0,t=null,running=false;
  function phase(){return PH[idx];}
  function scaleFor(name){return name==='Breathe out'?1:1.3;}
  function paint(){ var ph=phase(); if(p)p.textContent=ph[0]; if(n)n.textContent=left; c.style.transitionDuration=ph[1]+'s'; c.style.transform=(running&&!(rm&&rm.checked))?'scale('+scaleFor(ph[0])+')':'scale(1)'; }
  function tick(){ if(left>1){left--;paint();}else{ idx=(idx+1)%PH.length; left=PH[idx][1]; paint(); } }
  function start(){ running=true; idx=0; left=PH[0][1]; go.textContent='Stop'; go.classList.add('ghost'); paint(); if(t)clearInterval(t); t=setInterval(tick,1000); }
  function stop(){ running=false; if(t){clearInterval(t);t=null;} go.textContent='Start breathing'; go.classList.remove('ghost'); c.style.transitionDuration='0.6s'; c.style.transform='scale(1)'; if(p)p.textContent='Ready?'; if(n)n.textContent=''; }
  go.addEventListener('click',function(){ running?stop():start(); });
  if(rm)rm.addEventListener('change',function(){ if(!running)return; var ph=phase(); c.style.transitionDuration=ph[1]+'s'; c.style.transform=rm.checked?'scale(1)':'scale('+scaleFor(ph[0])+')'; });
})();
JS;
}
