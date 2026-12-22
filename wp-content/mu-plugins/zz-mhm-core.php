<?php
/* Plugin Name: mentalhealthmusic core - songs, quotes, moods, app front end. */
if (!defined('ABSPATH')) exit;
if (!defined('MHM_BRAND')) require_once __DIR__.'/zz-mhm-config.php';

/* ---------- content types ---------- */
add_action('init', function(){
  register_taxonomy('mhm_mood', ['mhm_song','mhm_quote'], ['label'=>'Moods','public'=>false,'show_ui'=>true,'show_admin_column'=>true,'hierarchical'=>true,'rewrite'=>false,'show_in_rest'=>true]);
  register_post_type('mhm_song', ['label'=>'Songs','labels'=>['singular_name'=>'Song','add_new_item'=>'Add song'],'public'=>false,'show_ui'=>true,'menu_icon'=>'dashicons-format-audio','supports'=>['title','editor'],'show_in_rest'=>true,
    'description'=>'Only your own songs. Paste a YouTube link, a lyricsintosong.com/play/... link, or an MP3 link.']);
  register_post_type('mhm_quote', ['label'=>'Quotes','labels'=>['singular_name'=>'Quote','add_new_item'=>'Add quote (text in title, image as featured image)'],'public'=>false,'show_ui'=>true,'menu_icon'=>'dashicons-format-quote','supports'=>['title','thumbnail'],'show_in_rest'=>true]);
  if (get_option('mhm_moods_seeded') !== '1') { foreach (mhm_moods() as $s=>$m) if (!term_exists($s,'mhm_mood')) wp_insert_term($m[0],'mhm_mood',['slug'=>$s]); update_option('mhm_moods_seeded','1'); }
});
add_action('after_setup_theme', function(){ add_theme_support('post-thumbnails'); });
add_action('add_meta_boxes', function(){
  add_meta_box('mhm_song_src','Song link & credit', function($p){ wp_nonce_field('mhm_song','mhm_song_n'); ?>
    <p><label><b>Song link</b> (YouTube, lyricsintosong.com/play/..., or .mp3)<br><input type="url" name="mhm_url" value="<?php echo esc_attr(get_post_meta($p->ID,'_mhm_url',true)); ?>" style="width:100%"></label></p>
    <p><label><b>Credit</b> (artist / channel name shown under the song)<br><input type="text" name="mhm_artist" value="<?php echo esc_attr(get_post_meta($p->ID,'_mhm_artist',true)); ?>" style="width:100%"></label></p>
    <p style="color:#666">Tick its moods in the Moods box. Songs with no mood still show under "All songs".</p><?php }, 'mhm_song', 'normal', 'high');
});
add_action('save_post_mhm_song', function($id){
  if (!isset($_POST['mhm_song_n']) || !wp_verify_nonce($_POST['mhm_song_n'],'mhm_song') || !current_user_can('edit_post',$id)) return;
  update_post_meta($id,'_mhm_url', esc_url_raw(wp_unslash($_POST['mhm_url'] ?? '')));
  update_post_meta($id,'_mhm_artist', sanitize_text_field(wp_unslash($_POST['mhm_artist'] ?? '')));
});

/* ---------- data helpers ---------- */
function mhm_items($type, $mood=''){
  $a=['post_type'=>$type,'post_status'=>'publish','posts_per_page'=>200,'orderby'=>'date','order'=>'DESC','no_found_rows'=>true];
  if ($mood) $a['tax_query']=[['taxonomy'=>'mhm_mood','field'=>'slug','terms'=>$mood]];
  return get_posts($a);
}
function mhm_yt_id($u){ if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~',$u,$m)) return $m[1]; return ''; }
function mhm_song_card($p){
  $u=(string)get_post_meta($p->ID,'_mhm_url',true); $art=(string)get_post_meta($p->ID,'_mhm_artist',true); $h=parse_url($u,PHP_URL_HOST) ?: '';
  $moods=wp_get_post_terms($p->ID,'mhm_mood',['fields'=>'slugs']); $id='s'.$p->ID;
  $o='<article class="card song" data-fav="'.$id.'" data-moods="'.esc_attr(implode(' ',is_array($moods)?$moods:[])).'"><div class="card-h"><h3>🎵 '.esc_html(get_the_title($p)).'</h3>'.mhm_fav_btn($id).'</div>';
  if ($yt=mhm_yt_id($u)) $o.='<div class="vid"><iframe loading="lazy" src="https://www.youtube-nocookie.com/embed/'.esc_attr($yt).'?rel=0" title="'.esc_attr(get_the_title($p)).'" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
  elseif (preg_match('~\.(mp3|m4a|ogg|wav)(\?|$)~i',$u)) $o.='<audio controls preload="none" src="'.esc_url($u).'"></audio>';
  elseif ($u) $o.='<a class="btn play" href="'.esc_url($u).'" target="_blank" rel="noopener">▶ Play song</a>';
  if (trim($p->post_content)) $o.='<div class="desc">'.wp_kses_post(wpautop($p->post_content)).'</div>';
  $o.='<p class="credit">'.($art?'By '.esc_html($art).' · ':'Original song · ').($u?'<a href="'.esc_url($u).'" target="_blank" rel="noopener">Listen on '.esc_html(preg_replace('/^www\./','',$h)).'</a>':'').'</p></article>';
  return $o;
}
function mhm_quote_card($p){
  $id='q'.$p->ID; $img=get_the_post_thumbnail($p,'large',['loading'=>'lazy','alt'=>esc_attr(get_the_title($p))]);
  return '<article class="card quote" data-fav="'.$id.'">'.($img?'<div class="qimg">'.$img.'</div>':'').'<div class="card-h"><blockquote>'.esc_html(get_the_title($p)).'</blockquote>'.mhm_fav_btn($id).'</div></article>';
}
function mhm_placeholder_cards($mood=''){
  if (!MHM_SHOW_PLACEHOLDER_QUOTES) return ''; $o='';
  foreach (mhm_placeholder_quotes() as $i=>$q){ if ($mood && !in_array($mood,$q[1],true)) continue;
    $o.='<article class="card quote ph" data-fav="p'.$i.'"><span class="tag">Placeholder</span><div class="card-h"><blockquote>'.esc_html($q[0]).'</blockquote>'.mhm_fav_btn('p'.$i).'</div></article>'; }
  return $o;
}
function mhm_fav_btn($id){ return '<button class="fav" type="button" data-id="'.esc_attr($id).'" aria-label="Save to favourites" aria-pressed="false">♡</button>'; }
function mhm_ad($slot){ if (!MHM_ADS_ENABLED || !MHM_ADSENSE_CLIENT) return ''; $s=mhm_ad_slots()[$slot] ?? ''; if (!$s) return '';
  return '<div class="ad"><small>Advertisement</small><ins class="adsbygoogle" style="display:block" data-ad-client="'.esc_attr(MHM_ADSENSE_CLIENT).'" data-ad-slot="'.esc_attr($s).'" data-ad-format="auto" data-full-width-responsive="true"></ins><script>(adsbygoogle=window.adsbygoogle||[]).push({});</script></div>'; }
function mhm_helplines_html(){ $o='<ul class="lines">';
  foreach (mhm_helplines() as $h) $o.='<li><div><b>'.esc_html($h[0]).'</b><small>'.esc_html($h[3]).($h[4]?' · <a href="'.esc_url($h[4]).'" target="_blank" rel="noopener">website</a>':'').'</small></div><a class="call" href="'.esc_attr($h[2]).'">📞 '.esc_html($h[1]).'</a></li>';
  return $o.'</ul><p class="other">Another country? <a href="https://findahelpline.com/" target="_blank" rel="noopener">Find a free helpline near you at findahelpline.com</a>. If you are in danger right now, call your local emergency number.</p>'; }

/* ---------- pages ---------- */
function mhm_route(){ $p=trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH),'/'); return $p; }
add_action('wp_enqueue_scripts', function(){ foreach (['global-styles','wp-block-library','classic-theme-styles','core-block-supports'] as $h){ wp_dequeue_style($h); wp_deregister_style($h);} }, 100);
add_filter('show_admin_bar','__return_false');
add_action('template_redirect', function(){
  if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['awpwa'])) return;
  $r=mhm_route(); $moods=mhm_moods(); $st=200;
  if ($r==='') { $title=MHM_BRAND; $back=false; $GLOBALS['mhm_meta_desc']='Free calm songs by mood, breathing tools and gentle guides for hard days. Mental Health Music is support, not a cure, and not medical advice.'; $body=mhm_home(); }
  elseif (preg_match('~^mood/([a-z-]+)$~',$r,$m) && isset($moods[$m[1]])) { $mm=$moods[$m[1]]; $title=$mm[0]; $back=true; $body=mhm_mood_page($m[1]); }
  elseif ($r==='songs') { $title='All songs'; $back=true; $body=mhm_songs_page(); }
  elseif ($r==='favourites') { $title='Favourites'; $back=true; $body=mhm_favs_page(); }
  elseif ($r==='help') { $title='Need help now?'; $back=true; $body='<section class="pad"><h1>Need help now?</h1><p>If you are struggling or thinking about hurting yourself, please talk to someone right now. These services are free and confidential.</p>'.mhm_helplines_html().'</section>'; }
  elseif ($r==='about') { $title='About'; $back=true; $GLOBALS['mhm_meta_desc']='About Mental Health Music: original songs and simple words sorted by mood. Free, no account - support, not a cure, and not medical advice.'; if(function_exists('mhm2_breadcrumb')) mhm2_breadcrumb('About','/about/'); $body=mhm_about(); }
  elseif ($r==='privacy') { $title='Privacy'; $back=true; $GLOBALS['mhm_meta_desc']='How Mental Health Music handles your data: no account needed, favourites stay on your device, cookieless analytics and your privacy choices.'; if(function_exists('mhm2_breadcrumb')) mhm2_breadcrumb('Privacy','/privacy/'); $body=mhm_privacy(); }
  elseif ($r==='terms') { $title='Terms of use'; $back=true; $GLOBALS['mhm_meta_desc']='Terms of use for Mental Health Music: not a counselling or emergency service, not medical advice, use at your own risk and copyright rules.'; if(function_exists('mhm2_breadcrumb')) mhm2_breadcrumb('Terms of use','/terms/'); $body=mhm_terms(); }
  elseif ($r==='safety') { $title='Safety'; $back=true; if(function_exists('mhm2_breadcrumb')) mhm2_breadcrumb('Safety','/safety/'); $body=mhm_safety(); }
  else { $st=404; $title='Not found'; $back=true; $body='<section class="pad"><h1>Page not found</h1><p><a class="btn" href="/">Go to home</a></p></section>'; }
  status_header($st); nocache_headers(); mhm_shell($title,$body,$back); exit;
}, 5);

function mhm_home(){
  $o='<section class="hero"><h1>How are you feeling?</h1><p>'.esc_html(MHM_TAGLINE).'</p></section><nav class="moods">';
  foreach (mhm_moods() as $s=>$m){ $n=function_exists('mhm_mood_count')?mhm_mood_count($s):99; if($n<1) continue; $o.='<a class="mood" href="/mood/'.$s.'/"><span>'.$m[1].'</span>'.esc_html($m[0]).($n<5?'<small style="display:block;font-size:.7em;opacity:.7">more songs coming soon</small>':'').'</a>'; }
  $o.='</nav><section class="pad checkin"><h2>Or tell us in a few words</h2><p class="muted">Optional. Your words stay on your phone - nothing is sent or saved.</p>
  <form id="ci" autocomplete="off"><textarea id="ci-t" rows="2" maxlength="300" placeholder="e.g. I feel worried and can\'t switch off"></textarea><button class="btn" type="submit">Find songs for me</button></form><p class="muted small" style="margin:6px 0 0">Not medical advice. By using this you agree to the <a href="/terms/">Terms</a>.</p><div id="ci-r" aria-live="polite"></div></section>';
  $o.=mhm_ad('home_below_moods').'<section class="pad"><a class="btn ghost wide" href="/songs/">🎵 Browse all songs</a><a class="btn ghost wide" style="margin-top:8px" href="/free-1-hour-calm-music/">🌙 Free 1-hour calm music</a>'.(is_file(ABSPATH.'new-songs/index.html')?'<a class="btn ghost wide" style="margin-top:8px" href="/new-songs/">🆕 New songs</a>':'').'</section>'
   .'<section class="pad"><div class="card" style="text-align:center"><h2 style="margin-top:0">▶ Also on YouTube</h2><p class="muted" style="margin:.2em 0 .8em">Watch calm songs and videos on our YouTube channel.</p><a class="btn" href="/videos/">▶ Videos</a> <a class="btn ghost" href="https://www.youtube.com/@MentalHealthMusicApp" target="_blank" rel="noopener">Subscribe on YouTube</a></div></section>';
  return $o;
}
function mhm_mood_page($slug){
  $m=mhm_moods()[$slug]; $songs=mhm_items('mhm_song',$slug); $quotes=mhm_items('mhm_quote',$slug);
  $o='<section class="hero sm"><div class="big">'.$m[1].'</div><h1>'.esc_html($m[0]).'</h1><p>'.esc_html($m[2]).'</p></section><section class="pad"><h2>Songs</h2>';
  $o.=$songs? implode('',array_map('mhm_song_card',$songs)) : '<p class="empty">Songs for this mood are coming soon. <a href="/songs/">See all songs</a>.</p>';
  $o.=mhm_ad('mood_below_songs').'<h2>Words for you</h2>'.implode('',array_map('mhm_quote_card',$quotes)).mhm_placeholder_cards($slug);
  if (in_array($slug,['sad','lonely','anxious'],true)) $o.='<p class="gentle">Feeling really low? <a href="/help/">Talk to someone now</a> - it is free and confidential.</p>';
  return $o.'</section>';
}
function mhm_songs_page(){ $songs=mhm_items('mhm_song'); $o='<section class="pad"><h1>All songs</h1>';
  if (!$songs) return $o.'<p class="empty">Songs are being added. Please check back soon.</p></section>';
  foreach ($songs as $i=>$s){ $o.=mhm_song_card($s); if ($i===2) $o.=mhm_ad('songs_list_mid'); } return $o.'</section>'; }
function mhm_favs_page(){
  $o='<section class="pad"><h1>Favourites</h1><p class="muted">Saved on this device only. No account needed.</p><div id="favs">';
  foreach (mhm_items('mhm_song') as $s) $o.=mhm_song_card($s); foreach (mhm_items('mhm_quote') as $q) $o.=mhm_quote_card($q); $o.=mhm_placeholder_cards();
  return $o.'</div><p class="empty" id="favs-empty" hidden>Nothing saved yet. Tap ♡ on a song or quote to keep it here.</p></section>'; }
function mhm_about(){ return '<section class="pad prose"><h1>About '.esc_html(MHM_BRAND).'</h1>
<p>'.esc_html(MHM_BRAND).' is a small collection of original songs and simple words, sorted by how you might be feeling. Pick a mood, listen, and save the ones that help.</p>
<p><b>It is support, not treatment.</b> This app is not a doctor, counsellor or therapy service, and it does not diagnose, treat or cure anything. Music can be a comfort, but it is not a replacement for professional help.</p>
<p>If you are struggling, please talk to a GP, a mental health professional or someone you trust. If you are in crisis, <a href="/help/">call a helpline now</a>.</p>
<p>All songs here are the creator\'s own original works, credited and linked to where they were first published.</p></section>'; }
function mhm_terms(){ return '<section class="pad prose"><h1>Terms of use and disclaimer</h1>
<p class="muted small">Last updated 3 November 2026. By using this app you agree to these terms.</p>
<h2>Not a counselling or emergency service</h2><p>'.esc_html(MHM_BRAND).' shares music and simple words for comfort only. It is not a doctor, counsellor, therapy, crisis or emergency service. It does not diagnose, treat or cure any condition, and nobody watches or replies to what you do here.</p>
<p><b>If you are in danger or might hurt yourself, call your local emergency number now</b> (000 in Australia, 112 in Europe, 911 in the US and Canada) or a <a href="/help/">crisis line</a>.</p>
<h2>Not medical advice</h2><p>Nothing in this app, including songs, words, mood suggestions, guides and the help directory, is medical, psychological or professional advice. Always talk to a doctor or qualified professional about your health.</p>
<h2>Use at your own risk</h2><p>You use this app at your own risk. To the extent allowed by law, we are not responsible or liable for any decision you make or action you take, or do not take, because of anything in this app, or for any loss or harm that results. Help directory details come from public sources and can change, so please check with the service directly.</p>
<h2>Who it is for</h2><p>This app is made for adults. If you are under 18, please use it together with a parent, carer or another trusted adult, and talk to them if you are not okay.</p>
<h2>Songs are for comfort only</h2><p>The songs are original works shared to help you relax and feel less alone. They are not a treatment.</p>
<h2>Copyright and no AI training</h2><p>© Mental Health Music. All rights reserved. Songs, lyrics, images and text may not be downloaded, copied, scraped, re-published or used to train or test any AI or machine-learning system without written permission.</p>
<h2>Changes</h2><p>We may update these terms. The date at the top shows the latest version. See also our <a href="/safety/">Safety</a> and <a href="/privacy/">Privacy</a> pages.</p></section>'; }
function mhm_safety(){ $cc=function_exists('mhm2_cc')?mhm2_cc():'';
 return '<section class="pad prose"><h1>Your safety</h1><p><b>You matter.</b> If you are thinking about suicide or hurting yourself, or you are in danger, please talk to someone right now.</p></section><section class="pad">'.(function_exists('mhm2_lines_html')?mhm2_lines_html($cc):mhm_helplines_html()).'<p><a class="btn wide" href="/near/">📍 Find help near me</a></p></section>
<section class="pad prose"><h2>What this app is, and is not</h2><ul><li>It is a free music app for comfort. It is <b>not</b> a counselling, crisis or emergency service, and nobody reads what you type.</li><li>Mood suggestions are simple word matching on your phone, not an assessment.</li><li>If certain words are typed, the app shows crisis lines straight away. You can close that and keep listening.</li><li>Under 18? Please use the app with a trusted adult. Young people in Australia can call Kids Helpline on 1800 55 1800.</li><li>Seeing a doctor or mental health professional is the best next step if you are often feeling low, anxious or unsafe.</li></ul>
<h2>Worried about someone else?</h2><p>Read <a href="/guides/">What to do: guides</a> for family, friends and carers. If they are in immediate danger, call your local emergency number.</p>
<p>See also: <a href="/terms/">Terms of use</a> · <a href="/privacy/">Privacy</a></p></section>'; }
function mhm_privacy(){ return '<section class="pad prose"><h1>Privacy</h1>
<p><b>No account, no sign-up.</b> You can use everything without giving us any personal details.</p>
<p><b>Check-in box:</b> what you type is matched to a mood inside your own browser. It is never sent to us or anyone else, and it is not stored.</p>
<p><b>Favourites</b> are saved in your browser\'s local storage on this device only. Clearing your browser data removes them.</p>
<p><b>Visitor statistics:</b> we use Umami, a privacy-friendly, cookieless analytics tool, to count page visits. It does not use cookies or track you across sites.</p>
<p><b>Embedded songs</b> from YouTube (privacy-enhanced mode) or other music sites are loaded from those sites when you play them, and their own privacy policies apply.</p>
<p><b>Cookies:</b> we do not set our own tracking or advertising cookies. Umami counts visits without cookies, and play counts are anonymous song totals with no personal details. Cookies that Google and other advertising partners may set are explained in the "Advertising and cookies" section below.</p>
<p>Questions? <a href="#feedback" role="button" data-fb-open>Send us feedback</a> (also in the footer of every page).</p><!-- privacy-ext-20261110 --><h2>About this site</h2><p>Mental Health Music (mentalhealthmusic.app) is a free music app with songs and gentle words for how you feel. It is support, not a cure, and not a counselling or emergency service. This page explains, in plain language, what information the site handles and the choices you have. We handle personal information in line with the Australian Privacy Principles.</p><h2>Children and families</h2><p>Mental Health Music aims to be family-friendly and suitable for a general audience. It is not directed at children under 13, and we do not knowingly collect personal information from children under 13. If you are a parent or guardian and think a child has given us personal information, please contact us and we will delete it.</p><h2>How long we keep information</h2><p>We keep personal information only for as long as we need it to run the site, answer your request or meet legal obligations, and then we delete or de-identify it. Standard server logs are kept for a short time for security and troubleshooting.</p><h2>Security and where data is stored</h2><p>Pages are delivered over encrypted HTTPS connections, and access to our systems is limited. No website can be completely secure, so please do not send sensitive details such as passwords, card numbers or health information through the site. Our server is in Australia. Cloudflare, which protects the site and helps it load quickly, may process technical data such as IP addresses in other countries.</p><h2>Your rights and complaints</h2><p>You can ask to see, correct or delete personal information we hold about you. We aim to respond within 30 days and may need to confirm who you are first. If you are not happy with our answer, you can contact the Office of the Australian Information Commissioner at <a href="https://www.oaic.gov.au/">oaic.gov.au</a>.</p><h2>Contact us</h2><p>For any privacy question or request, use the Send us feedback link on this page or in the footer of every page, email <a href="mailto:support@mentalhealthmusic.app">support@mentalhealthmusic.app</a>, or use our <a href="/contact/">Contact page</a>.</p><h2>Changes to this policy</h2><p>We may update this policy from time to time. The latest version is always on this page.</p><h2>Advertising and cookies</h2><!-- privacy-adsense-20261216 --><p>This site shows advertising served by Google AdSense. It may also show clearly-labelled affiliate links (for example, Amazon links marked with a note that we may earn a commission, or links marked "sponsored"); if you buy through one, we may earn a small commission at no extra cost to you.</p><p>Third-party vendors, including Google, use cookies and similar technologies to serve and measure ads. Google\'s use of advertising cookies enables it and its partners to serve ads to you based on your visits to this site and/or other sites on the Internet.</p><p>You can turn off personalised advertising by visiting <a href="https://adssettings.google.com">Google Ads Settings</a> (adssettings.google.com). You can also opt out of some third-party vendors\' use of cookies for personalised advertising at <a href="https://www.aboutads.info/choices/">www.aboutads.info/choices/</a> or <a href="https://optout.networkadvertising.org">optout.networkadvertising.org</a>. Read more about <a href="https://policies.google.com/technologies/partner-sites">how Google uses information from sites or apps that use our services</a>. These controls do not necessarily stop all ads or all cookies.</p><p>You can also block or delete cookies in your browser settings. Doing so may make some features, such as saved items, work less well.</p><h3>Cookies and similar technologies</h3><ul><li><b>Saved settings and favourites</b> are kept in your browser\'s local storage on this device. They stay until you clear your browser data.</li><li><b>Analytics:</b> we use Umami, a privacy-friendly, cookieless analytics tool, to count page visits. It does not use cookies or track you across sites.</li><li><b>Google and other advertising partners</b> may set cookies, including for personalised ads and ad measurement, when ads are shown.</li></ul><h3>Visitors in the EEA, UK and Switzerland</h3><p>Where the law requires it, cookies and personalised advertising are only used after you give consent. You can change or withdraw your consent at any time.</p><p><b>Contact:</b> questions about advertising or cookies? Email <a href="mailto:support@mentalhealthmusic.app">support@mentalhealthmusic.app</a> or use our <a href="/contact/">Contact page</a>.</p><p class="muted small">Last updated 16 December 2026.</p></section>'; }

function mhm_shell($title,$body,$back){
  $c=esc_attr(MHM_COLOR); $cfg=['moods'=>array_map(function($m){return [$m[0],$m[3]];},mhm_moods()),'crisis'=>mhm_crisis_words()];
  ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?php echo esc_html($title===MHM_BRAND?MHM_BRAND.' - songs for how you feel':$title.' - '.MHM_BRAND); ?></title>
<meta name="description" content="<?php echo esc_attr($GLOBALS['mhm_meta_desc'] ?? MHM_TAGLINE); ?>">
<?php wp_head(); ?>
<style>
:root{--c:<?php echo $c; ?>;--bg:#f6f4fb;--ink:#1f1b33;--mut:#6b6880}
*{box-sizing:border-box}body{margin:0;font:16px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--ink);padding:60px 0 calc(70px + env(safe-area-inset-bottom))}
.skip-link{position:absolute;left:-9999px;top:0;z-index:200;background:#fff;color:var(--c);padding:10px 14px;border-radius:0 0 12px 0;font-weight:700}.skip-link:focus{left:0}
a{color:var(--c)}header.top{position:fixed;top:0;left:0;right:0;height:56px;background:var(--c);color:#fff;display:flex;align-items:center;gap:8px;padding:0 10px;z-index:50}
header.top .t{flex:1;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}header.top a,header.top button{color:#fff;text-decoration:none}
.backb{background:rgba(255,255,255,.15);border:0;border-radius:10px;padding:7px 11px;font-size:15px}.helpb{background:#fde68a;color:#3b2a00!important;border-radius:999px;padding:7px 11px;font-weight:700;font-size:13px;white-space:nowrap}
#fb-btn{display:none!important}nav.bar{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid #e4e0f0;display:flex;padding-bottom:env(safe-area-inset-bottom);z-index:50}
nav.bar a{flex:1;text-align:center;font-size:11px;color:var(--mut);text-decoration:none;padding:7px 0 8px}nav.bar a span{display:block;font-size:21px}nav.bar a.on{color:var(--c);font-weight:700}
main{max-width:640px;margin:0 auto}.pad{padding:8px 16px}.hero{padding:22px 16px 6px;text-align:center}.hero h1{margin:.2em 0;font-size:1.7rem}.hero p{color:var(--mut);margin:.3em 0}.hero .big{font-size:3rem}
.moods{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:12px 16px}.mood{background:#fff;border-radius:16px;padding:14px 10px;text-align:center;text-decoration:none;color:var(--ink);font-weight:600;box-shadow:0 1px 3px rgba(40,20,90,.08)}
.mood span{display:block;font-size:2rem}.mood:last-child{grid-column:1/-1}
.card{background:#fff;border-radius:16px;padding:14px;margin:0 0 12px;box-shadow:0 1px 3px rgba(40,20,90,.08);position:relative}.card-h{display:flex;gap:8px;align-items:flex-start}.card-h h3,.card-h blockquote{flex:1;margin:0 0 8px;font-size:1.05rem}
blockquote{font-size:1.15rem!important;font-style:italic}.fav{background:none;border:0;font-size:24px;color:#c0397a;line-height:1;cursor:pointer}.fav[aria-pressed=true]{color:#c0397a}
.vid{position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden}.vid iframe{position:absolute;inset:0;width:100%;height:100%;border:0}audio{width:100%}
.credit{font-size:.82rem;color:var(--mut);margin:.5em 0 0}.qimg img{width:100%;height:auto;border-radius:12px;margin-bottom:8px}.tag{font-size:.7rem;background:#eee;color:#555;border-radius:6px;padding:2px 6px;display:inline-block;margin-bottom:6px}
.btn{display:inline-block;background:var(--c);color:#fff;border:0;border-radius:12px;padding:11px 16px;font-size:1rem;font-weight:600;text-decoration:none;cursor:pointer}.btn.ghost{background:#fff;color:var(--c);border:2px solid var(--c)}.wide{display:block;text-align:center}
textarea{width:100%;border:1px solid #d6d1e8;border-radius:12px;padding:10px;font:inherit;margin-bottom:8px}.muted,.empty{color:var(--mut)}h2{font-size:1.15rem;margin:18px 0 10px}
.lines{list-style:none;padding:0;margin:0}.lines li{background:#fff;border-radius:14px;padding:12px;margin-bottom:8px;display:flex;gap:10px;align-items:center;justify-content:space-between}.lines small{display:block;color:var(--mut)}
.call{background:#16a34a;color:#fff!important;text-decoration:none;border-radius:10px;padding:9px 11px;font-weight:700;white-space:nowrap}.gentle{background:#fff7e0;border-radius:12px;padding:10px 12px}
.nma{margin:8px 16px 0;background:#eef2ff;border-radius:10px;padding:7px 10px;font-size:.8rem;color:#3730a3;text-align:center}.nma a{color:#3730a3}.small{font-size:.8rem}#hp .stay{display:block;text-align:center;margin-top:10px}#hp .emg{font-size:.9rem}footer.nm{max-width:640px;margin:20px auto 0;padding:12px 16px 20px;font-size:.8rem;color:var(--mut);text-align:center}footer.nm a{color:var(--mut)}
#hp{position:fixed;inset:0;background:rgba(20,10,40,.55);z-index:100;display:none;align-items:flex-end;justify-content:center}#hp.on{display:flex}#hp .in{background:var(--bg);width:100%;max-width:640px;max-height:88vh;overflow:auto;border-radius:20px 20px 0 0;padding:16px}
#hp h2{margin-top:0}.x{float:right;background:none;border:0;font-size:28px;line-height:1}.ci-res{background:#fff;border-radius:14px;padding:12px;margin-top:8px}.ad{margin:12px 0;text-align:center}.prose p{margin:.7em 0}
</style></head><body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="top"><?php if ($back): ?><button class="backb" type="button" onclick="if(history.length>1&&document.referrer.indexOf(location.host)>-1){history.back()}else{location.href='/'}">‹ Back</button><?php else: ?><span class="backb" aria-hidden="true">🎵</span><?php endif; ?>
<span class="t"><?php echo esc_html($title); ?></span><a class="helpb" href="/help/" data-help>Need help now?</a></header>
<main id="main" tabindex="-1"><p class="nma">ⓘ <b>Not medical advice</b> or an emergency service. In danger? <a href="/help/" data-help>Get help now</a>. <a href="/safety/">Safety</a></p><?php echo $body; ?></main>
<footer class="nm"><p><small>© Mental Health Music. All rights reserved. Songs may not be downloaded, copied or used for AI training.</small></p><p><b>Not medical advice.</b> This app shares music and words for support only. It is not a doctor or counselling service. In an emergency call 000 (Australia) or your local emergency number.</p><p><a href="/about/">About</a> · <a href="/privacy/">Privacy</a> · <a href="/terms/">Terms</a> · <a href="/safety/">Safety</a> · <a href="/help/">Helplines</a> · <a href="#feedback" role="button" data-fb-open>Feedback</a></p><p><a href="https://www.youtube.com/@MentalHealthMusicApp" target="_blank" rel="noopener">▶ Watch on YouTube</a></p></footer>
<?php $r=mhm_route(); $tab=function($p,$i,$l) use($r){ $on=($p==='/'?$r==='':strpos('/'.$r.'/',$p)===0); return '<a href="'.$p.'"'.($on?' class="on"':'').'><span>'.$i.'</span>'.$l.'</a>'; }; ?>
<nav class="bar"><?php echo $tab('/','🏠','Home').$tab('/songs/','🎵','Songs').$tab('/favourites/','♡','Favourites').$tab('/help/','📞','Help').$tab('/about/','ℹ️','About'); ?></nav>
<div id="hp" role="dialog" aria-modal="true" aria-labelledby="hp-h"><div class="in"><button class="x" type="button" aria-label="Close">×</button><h2 id="hp-h">💜 You matter. Talk to someone now</h2><p>It sounds like things are really hard right now. You don't have to go through this alone. These services are free, confidential and there to help.</p><?php echo function_exists('mhm2_lines_html')?mhm2_lines_html(function_exists('mhm2_cc')?mhm2_cc():''):mhm_helplines_html(); ?><p class="emg muted">In immediate danger? Call your local emergency number: <a href="tel:000">000</a> Australia · <a href="tel:112">112</a> Europe and many countries · <a href="tel:911">911</a> US and Canada.</p><a class="btn wide" href="/near/">📍 Find help near me</a><a class="btn ghost stay" href="/mood/cant-sleep/" data-close>I'm safe for now. Close and play calming songs</a></div></div>
<script>(function(){var C=<?php echo wp_json_encode($cfg); ?>;
var hp=document.getElementById('hp');function showHelp(){hp.classList.add('on');}hp.querySelector('.x').onclick=function(){hp.classList.remove('on')};document.addEventListener('keydown',function(e){if(e.key==='Escape')hp.classList.remove('on')});hp.onclick=function(e){if(e.target===hp)hp.classList.remove('on')};
var K='mhm_favs';function get(){try{return JSON.parse(localStorage.getItem(K)||'[]')}catch(e){return[]}}function set(a){try{localStorage.setItem(K,JSON.stringify(a))}catch(e){}}
function paint(){var f=get();document.querySelectorAll('.fav').forEach(function(b){var on=f.indexOf(b.dataset.id)>-1;b.textContent=on?'♥':'♡';b.setAttribute('aria-pressed',on)});
 var box=document.getElementById('favs');if(box){var n=0;box.querySelectorAll('[data-fav]').forEach(function(c){var on=f.indexOf(c.dataset.fav)>-1;c.hidden=!on;if(on)n++});document.getElementById('favs-empty').hidden=n>0;}}
document.addEventListener('click',function(e){var b=e.target.closest('.fav');if(!b)return;var f=get(),i=f.indexOf(b.dataset.id);if(i>-1)f.splice(i,1);else f.push(b.dataset.id);set(f);paint();});paint();
function mhmNorm(t){return ' '+String(t).toLowerCase().replace(/[’'`]/g,'').replace(/[^a-z0-9]+/g,' ').replace(/([a-z])\1{2,}/g,'$1$1').trim()+' ';}
function mhmLev(a,b){if(Math.abs(a.length-b.length)>2)return 9;var p=[],i,j;for(j=0;j<=b.length;j++)p[j]=j;for(i=1;i<=a.length;i++){var c=[i];for(j=1;j<=b.length;j++)c[j]=Math.min(p[j]+1,c[j-1]+1,p[j-1]+(a[i-1]===b[j-1]?0:1));p=c;}return p[b.length];}
var MHM_X={
 'anxious':['anxios','anxius','anxiety','nervy','worrying','stressing out','cant stop thinking','what if','dread','paranoid','scary','terrified','on edge','overthink','sick with worry'],
 'panicking':['panik','cant breath','hyperventilating','chest tight','spiralling','spiraling','freak out','freaked','going crazy','heart pounding'],
 'sad':['sad af','so sad','depresed','depression','miserable','feel like crap','feel like shit','feel shit','feel bad','feeling bad','rubbish','gutted','upset','tears','teary','broken','empty','numb','not ok','not okay','bad day','shit day','crap day','awful','terrible','horrible','down bad','low key sad'],
 'grieving':['broke up','break up','breakup','dumped','divorce','ex','miss you','miss my','miss her','miss him','miss them','lost my','passed','rip','death','dead','pet died','widow'],
 'stressed':['stresed','stressful','too much','overwhelm','overwhelming','swamped','snowed under','cant cope','cant handle','cant deal','cant','bills','money','broke','rent','exams','uni','school','boss','job','kids','family','drowning'],
 'angry':['pissed off','pissed','pist','fuming','livid','hate this','hate everyone','hate them','sick of','over it','screw this','screw you','wtf','ffs','argh','ugh','rage','raging','cranky','grumpy','irritating','annoying','frustrating','frustated','fustrated','shitty','bullshit','unfair'],
 'burnt-out':['done','im done','so done','tired','so tired','tired af','knackered','exausted','exhuasted','fatigue','no energy','cant anymore','spent','fried','wrecked','zombie','sick of everything'],
 'cant-sleep':['no sleep','not sleeping','cant sleep','cannot sleep','couldnt sleep','up all night','insomnia','insomina','wide awake','still awake','sleepless','nightmare','nightmares','bed','2am','4am','midnight'],
 'lonely':['lonley','lonly','on my own','by myself','no one cares','nobody cares','no mates','miss people','single','left alone','unloved','unwanted','invisible','forgotten'],
 'low-self-worth':['im ugly','im stupid','stupid','dumb','loser','pathetic','im nothing','not worth','hate my body','fat','worthles','embarrassed','ashamed','shame','guilty','guilt','my fault','cant do anything right'],
 'nervous':['nervus','anxious about','scared about','tomorrow','job interview','exam tomorrow','first date','audition','game day','match','competition','stage fright'],
 'cant-focus':['cant concentrate','cant think','foggy','zoned out','all over the place','distracted af','procrastinate','homework','assignment','scrolling'],
 'need-motivation':['no motivation','unmotivated','lazy af','cant be bothered','cbf','dont want to do anything','no point trying','need a push','get up','get out of bed','gym','workout','study motivation'],
 'need-a-lift':['meh','blah','bleh','boring','bored af','whatever','nothing','idk','dunno','so so','not great','could be better','hopeless','feel nothing','eh','lost'],
 'hopeful':['better','improving','getting there','one day at a time','day by day','trying','proud','progress','therapy','sober','clean','recover'],
 'calm-grateful':['good','great','awesome','amazing','chill','chilled','relaxed','peace','grateful','gratitude','thanks','love','loved','blessed','content','happy','joy','excited','pumped','stoked','all good']
};
var MHM_SWEAR=['fuck','fck','fuk','fuc','fking','fucking','fuckin','fucked','shit','sht','shite','crap','crappy','damn','dammit','bloody','bugger','bastard','bitch','arse','ass','hell','frick','freaking','effing','fml','wtf','ffs','omfg','sod'];
var MHM_RISK=['kys','kms','unalive','end it','ending it','end me','end my life','kill me','kill myself','killing myself','want to die','wanna die','wish i was dead','wish i were dead','better off dead','dont want to live','dont want to be alive','dont want to be here','not want to be here','no reason to live','no point living','no point in living','take my life','suicide','suicidal','sucide','suicde','self harm','selfharm','hurt myself','harm myself','cut myself','cutting','overdose','od','hang myself','jump off','not worth living','give up on life'];
function mhmMatch(raw,C){var t=mhmNorm(raw),toks=t.trim().split(' '),risk=MHM_RISK.concat((C.crisis||[]).map(function(w){return mhmNorm(w).trim()}));
 function has(k){k=mhmNorm(k).trim();if(!k)return 0;if(t.indexOf(' '+k+' ')>-1)return 1;if(k.indexOf(' ')<0&&k.length>=5){for(var i=0;i<toks.length;i++){var d=mhmLev(toks[i],k);if(toks[i].length>=4&&(d<=1||(k.length>=8&&d<=2)))return 0.8;}}return 0;}
 for(var i=0;i<risk.length;i++)if(has(risk[i]))return {crisis:true,moods:[]};
 if(/(^| )(die|dead|death)( |$)/.test(t)&&/(i|me|myself|wanna|want)/.test(t)&&!/(died|passed|lost|miss)/.test(t)){}
 var sc={};Object.keys(C.moods).forEach(function(s){var ks=(C.moods[s][1]||[]).concat(MHM_X[s]||[]);ks.forEach(function(k){var h=has(k);if(h)sc[s]=(sc[s]||0)+h*(k.indexOf(' ')>-1?1.5:1)})});
 var sw=0;MHM_SWEAR.forEach(function(k){if(t.indexOf(' '+k+' ')>-1||t.indexOf(' '+k)>-1)sw=1});
 if(sw){if(C.moods.angry)sc.angry=(sc.angry||0)+1.2;if(C.moods.stressed)sc.stressed=(sc.stressed||0)+1;if(C.moods.sad)sc.sad=(sc.sad||0)+0.9;}
 if(/ not (ok|okay|good|great|fine|happy) /.test(t)||/ (feel|feeling) (bad|off) /.test(t)){delete sc['calm-grateful'];sc.sad=(sc.sad||0)+1;}
 var best=Object.keys(sc).sort(function(a,b){return sc[b]-sc[a]}).slice(0,3),fb=false;
 if(!best.length){fb=true;best=['sad','angry'].filter(function(s){return C.moods[s]});}
 return {crisis:false,moods:best,fallback:fb};}
var form=document.getElementById('ci');if(form)form.onsubmit=function(e){e.preventDefault();var out=document.getElementById('ci-r');var r=mhmMatch(document.getElementById('ci-t').value||'',C);
 if(r.crisis){out.innerHTML='<div class="ci-res"><b>You matter.</b> Please talk to someone now. <a class="btn" href="/help/">Crisis lines</a> <a class="btn ghost" style="margin-top:6px" href="/mood/cant-sleep/">Play calming songs</a></div>';showHelp();return;}
 var b=r.moods.map(function(s){return '<a class="btn" style="margin:4px 4px 0 0" href="/mood/'+s+'/">'+C.moods[s][0]+'</a>'}).join('');
 out.innerHTML='<div class="ci-res">'+(r.fallback?'Thanks for telling us. These might help:':'It sounds like you might be feeling:')+'<br>'+b+'<br><a href="/songs/">or browse all songs</a></div>';};
})();</script>
<?php wp_footer(); ?></body></html><?php
}
