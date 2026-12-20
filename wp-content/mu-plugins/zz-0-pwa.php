<?php
/* Plugin Name: Installable app (PWA) - manifest, service worker, install prompt. Delete this file to remove. */
if (!defined('ABSPATH')) exit;
define('AWPWA_V', '2');
if (!defined('MHM_BRAND')) require_once __DIR__.'/zz-mhm-config.php';
define('AWPWA_NAME', MHM_BRAND);
define('AWPWA_SHORT', 'MH Music');
define('AWPWA_DESC', 'Songs and gentle words for how you feel');
define('AWPWA_COLOR', MHM_COLOR);
function awpwa_icon($s){ $s=in_array((string)$s,['192','512','180'],true)?(string)$s:'192'; return file_get_contents(__DIR__.'/mhm-assets/icon-'.$s.'.png'); }
/* ---- shared PWA core v2 (catx) : network-first pages, auto-update ---- */
if (!defined('AWPWA_BG')) define('AWPWA_BG', '#ffffff');
function awpwa_ver(){ return AWPWA_V.'.'.filemtime(__FILE__); }
function awpwa_route(){
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return '';
  $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
  if ($p === '/sw.js') return 'sw';
  if ($p === '/manifest.webmanifest') return 'manifest';
  if ($p === '/offline.html') return 'offline';
  return isset($_GET['awpwa']) ? (string)$_GET['awpwa'] : '';
}
$awpwa_w = awpwa_route();
if ($awpwa_w !== '') {
  $w = $awpwa_w; $V = awpwa_ver();
  if (in_array($w, ['manifest','icon','offline','sw'], true)) { status_header(200); header('X-Robots-Tag: noindex', true); header_remove('Set-Cookie'); }
  if ($w === 'manifest') {
    header('Content-Type: application/manifest+json; charset=utf-8'); header('Cache-Control: no-cache, max-age=0');
    $ic = function($s,$p){ return ['src'=>'/?awpwa=icon&s='.$s.'&v='.AWPWA_V,'sizes'=>$s.'x'.$s,'type'=>'image/png','purpose'=>$p]; };
    echo json_encode(['id'=>'/','name'=>AWPWA_NAME,'short_name'=>AWPWA_SHORT,'description'=>AWPWA_DESC,'start_url'=>'/?utm_source=pwa','scope'=>'/','display'=>'standalone','orientation'=>'any','background_color'=>AWPWA_BG,'theme_color'=>AWPWA_COLOR,
      'icons'=>[$ic(192,'any'),$ic(512,'any'),$ic(192,'maskable'),$ic(512,'maskable')]], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); exit;
  }
  if ($w === 'icon') { header('Content-Type: image/png'); header('Cache-Control: public, max-age=604800'); echo awpwa_icon((string)($_GET['s'] ?? '192')); exit; }
  if ($w === 'offline') {
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-cache');
    $n = htmlspecialchars(AWPWA_NAME, ENT_QUOTES); $c = htmlspecialchars(AWPWA_COLOR, ENT_QUOTES);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Offline - '.$n.'</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,sans-serif;background:#f8fafc;color:#334155;text-align:center;padding:1rem}h1{color:'.$c.'}button{background:'.$c.';color:#fff;border:0;border-radius:8px;padding:.7em 1.4em;font-size:1rem}</style></head><body><div><img src="/?awpwa=icon&s=192&v='.AWPWA_V.'" width="96" height="96" alt="'.$n.'" style="border-radius:20px"><h1>You\'re offline</h1><p>'.$n.' needs an internet connection. Check your connection and try again.</p><button onclick="location.reload()">Try again</button></div><script>addEventListener("online",function(){location.reload()})</script></body></html>'; exit;
  }
  if ($w === 'sw') {
    header('Content-Type: application/javascript; charset=utf-8'); header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0'); header('CDN-Cache-Control: no-store'); header('Service-Worker-Allowed: /');
    echo "/* app worker */\nconst VERSION='awpwa-".$V."',CACHE=VERSION,OFF='/offline.html?v=".$V."';
const NEVER=/^\\/(wp-admin|wp-login|wp-json|wp-cron|xmlrpc|admin-ajax|admin-post|checkout|cart|account|my-account|login|logout|register|feed)(\\/|\\.|$|\\?)|admin-ajax\\.php|preview=|rest_route=|wc-ajax=|nonce=/i;
const STATIC=/\\.(css|js|mjs|png|jpe?g|webp|avif|gif|svg|ico|woff2?|ttf|otf)$/i;
self.addEventListener('install',e=>{e.waitUntil(caches.open(CACHE).then(c=>c.addAll([OFF,'/?awpwa=icon&s=192&v=".AWPWA_V."'])).catch(()=>{}).then(()=>self.skipWaiting()));});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(n=>n!==CACHE).map(n=>caches.delete(n)))).then(()=>self.clients.claim()));});
self.addEventListener('message',e=>{if(e.data==='skipWaiting')self.skipWaiting();});
self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET')return;const u=new URL(r.url);if(u.origin!==location.origin)return;
 if(NEVER.test(u.pathname+u.search)||u.pathname==='/sw.js')return;
 if(r.mode==='navigate'||(r.headers.get('accept')||'').includes('text/html')){e.respondWith(fetch(r,{cache:'no-store'}).catch(()=>caches.match(OFF).then(m=>m||new Response('Offline',{status:503,headers:{'Content-Type':'text/plain'}}))));return;}
 if(!STATIC.test(u.pathname))return;
 e.respondWith(caches.open(CACHE).then(c=>c.match(r).then(hit=>{const net=fetch(r).then(res=>{if(res&&res.status===200&&res.type==='basic')c.put(r,res.clone());return res;}).catch(()=>hit);if(hit){e.waitUntil(net.then(()=>{}));return hit;}return net;})));});
".(function_exists('awr_sw_push')?awr_sw_push():''); exit;
  }
}
add_action('wp_head', function(){
  $c = esc_attr(AWPWA_COLOR);
  echo "\n<link rel=\"manifest\" href=\"/manifest.webmanifest\">\n<meta name=\"theme-color\" content=\"$c\">\n<meta name=\"mobile-web-app-capable\" content=\"yes\">\n<meta name=\"apple-mobile-web-app-capable\" content=\"yes\">\n<meta name=\"apple-mobile-web-app-title\" content=\"".esc_attr(AWPWA_SHORT)."\">\n<meta name=\"apple-mobile-web-app-status-bar-style\" content=\"default\">\n";
  if (!has_site_icon()) echo "<link rel=\"apple-touch-icon\" sizes=\"180x180\" href=\"/?awpwa=icon&amp;s=180&amp;v=".AWPWA_V."\">\n<link rel=\"icon\" type=\"image/png\" sizes=\"192x192\" href=\"/?awpwa=icon&amp;s=192&amp;v=".AWPWA_V."\">\n";
}, 2);
add_action('wp_footer', function(){ ?>
<div id="awpwa-bar" hidden style="position:fixed;left:12px;right:12px;bottom:12px;z-index:99999;background:#fff;color:#1f2937;border-radius:14px;box-shadow:0 6px 24px rgba(0,0,0,.18);padding:10px 12px;display:none;align-items:center;gap:10px;font:14px/1.3 system-ui,sans-serif">
<img src="/?awpwa=icon&amp;s=192&amp;v=<?php echo AWPWA_V; ?>" width="36" height="36" alt="<?php echo esc_attr(AWPWA_NAME); ?>" style="border-radius:9px;flex:none">
<span id="awpwa-msg" style="flex:1">Get the <?php echo esc_html(AWPWA_SHORT); ?> app on your home screen</span>
<button id="awpwa-go" type="button" style="background:<?php echo esc_attr(AWPWA_COLOR); ?>;color:#fff;border:0;border-radius:8px;padding:8px 12px;font-weight:600">Install app</button>
<button id="awpwa-x" type="button" aria-label="Dismiss" style="background:none;border:0;font-size:22px;line-height:1;color:#6b7280;padding:0 4px">&times;</button></div>
<script>(function(){if(!('serviceWorker' in navigator))return;var sw=navigator.serviceWorker,had=!!sw.controller;
sw.register('/sw.js',{scope:'/',updateViaCache:'none'}).then(function(reg){
 function up(){reg.update().catch(function(){});}
 up();document.addEventListener('visibilitychange',function(){if(document.visibilityState==='visible')up();});
 addEventListener('pageshow',function(e){if(e.persisted)up();});
 if(reg.waiting)reg.waiting.postMessage('skipWaiting');
}).catch(function(){});
sw.addEventListener('controllerchange',function(){if(!had){had=true;return;}
 try{var t=+sessionStorage.getItem('pwa-reloaded')||0;if(Date.now()-t<15000)return;sessionStorage.setItem('pwa-reloaded',Date.now());}catch(e){if(window.__pwaR)return;window.__pwaR=1;}
 location.reload();});
})();</script>
<script>(function(){
var K='awpwa-dismissed',b=document.getElementById('awpwa-bar');if(!b)return;
var standalone=matchMedia('(display-mode: standalone)').matches||navigator.standalone;
var mobile=matchMedia('(max-width: 820px)').matches&&('ontouchstart' in window||navigator.maxTouchPoints>0);
try{var d=+localStorage.getItem(K)||0;if(Date.now()-d<30*864e5)return;}catch(e){}
if(standalone||!mobile)return;
function hide(){b.hidden=true;b.style.display='none';try{localStorage.setItem(K,Date.now())}catch(e){}}
function show(){b.hidden=false;b.style.display='flex';}
b.style.display='none';document.getElementById('awpwa-x').onclick=hide;
var ev=null;addEventListener('beforeinstallprompt',function(e){e.preventDefault();ev=e;show();});
document.getElementById('awpwa-go').onclick=function(){if(ev){ev.prompt();ev.userChoice.finally(function(){hide();});ev=null;}else{document.getElementById('awpwa-msg').textContent='Tap the Share button, then "Add to Home Screen".';this.style.display='none';}};
var ios=/iphone|ipad|ipod/i.test(navigator.userAgent)&&!window.MSStream;if(ios)setTimeout(show,2500);
addEventListener('appinstalled',hide);
})();</script>
<?php }, 99);
