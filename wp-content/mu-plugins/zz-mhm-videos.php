<?php
/**
 * Plugin Name: Mental Health Music Video section
 * /videos/ lists channel videos (youtube-nocookie embeds). New page is noindex until
 * /var/www/sites/mentalhealthmusic.app/private/video-pages-indexable exists (create after 2 Dec 2026; also add /videos/ to the sitemap then).
 * Undo: /root/bk/mhm-video-upload-20261201/UNDO.sh
 */
if (!defined('ABSPATH')) exit;

function mhm_videos_indexable() {
  return is_file('/var/www/sites/mentalhealthmusic.app/private/video-pages-indexable');
}
function mhm_videos_list() {
  $p = '/var/www/sites/mentalhealthmusic.app/private/channel-videos.json';
  $j = is_readable($p) ? json_decode((string) file_get_contents($p), true) : [];
  return (is_array($j) && !empty($j['videos'])) ? $j : ['videos' => [], 'channel_url' => 'https://www.youtube.com/@MentalHealthMusicApp', 'channel' => 'Mental Health Music'];
}
function mhm_videos_id($u) {
  if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|^)([A-Za-z0-9_-]{11})$~', (string) $u, $m)) return $m[1];
  return '';
}

add_action('template_redirect', function () {
  if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['awpwa'])) return;
  if (!function_exists('mhm_route')) return;
  $r = mhm_route();
  $one = '';
  if (preg_match('~^videos/([A-Za-z0-9_-]{11})$~', $r, $m)) { $r = 'videos'; $one = $m[1]; }
  if ($r !== 'videos') return;
  if (!$one && !empty($_GET['v'])) $one = mhm_videos_id($_GET['v']);
  $data = mhm_videos_list();
  $videos = $data['videos'];
  $idx = mhm_videos_indexable();
  if (function_exists('mhm2_meta')) {
    mhm2_meta('Calm song videos from Mental Health Music. Emotional support, not medical advice.', $idx && !$one, $one ? '/videos/'.$one.'/' : '/videos/');
  } else {
    add_action('wp_head', function () use ($idx, $one) {
      echo '<meta name="robots" content="'.($idx && !$one ? 'index,follow' : 'noindex,follow').'">'."\n";
    }, 1);
  }
  $ch = esc_url($data['channel_url'] ?? 'https://www.youtube.com/@MentalHealthMusicApp');
  $body = '<section class="pad"><h1>Videos</h1><p class="muted">Watch songs from our YouTube channel. This is emotional support music, not medical or counselling advice.</p>';
  if ($one) {
    $hit = null;
    foreach ($videos as $v) { if (($v['id'] ?? '') === $one) { $hit = $v; break; } }
    $title = $hit['title'] ?? 'Video';
    $body .= '<div class="card" id="v-'.esc_attr($one).'" style="margin:1rem 0;padding:12px">';
    $body .= '<div class="vid" style="position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden"><iframe loading="lazy" src="https://www.youtube-nocookie.com/embed/'.esc_attr($one).'?rel=0" title="'.esc_attr($title).'" allow="encrypted-media; picture-in-picture" allowfullscreen style="position:absolute;inset:0;width:100%;height:100%;border:0"></iframe></div>';
    $body .= '<h2 style="margin:.7rem 0 .3rem">'.esc_html($title).'</h2>';
    $body .= '<p><button type="button" class="btn aws-sv" data-url="'.esc_url(home_url('/videos/'.$one.'/')).'" data-title="'.esc_attr($title).'">↗ Share this video</button></p></div>';
    $body .= '<p><a href="/videos/">← All videos</a></p>';
  }
  if ($videos) {
    if ($one) $body .= '<h2>More videos</h2>';
    foreach ($videos as $v) {
      $id = $v['id'] ?? ''; if (!$id || $id === $one) continue;
      $title = $v['title'] ?? 'Video';
      $href = home_url('/videos/'.$id.'/');
      $body .= '<div class="card" id="v-'.esc_attr($id).'" style="margin:1rem 0;padding:12px">';
      $body .= '<div class="vid" style="position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden"><iframe loading="lazy" src="https://www.youtube-nocookie.com/embed/'.esc_attr($id).'?rel=0" title="'.esc_attr($title).'" allow="encrypted-media; picture-in-picture" allowfullscreen style="position:absolute;inset:0;width:100%;height:100%;border:0"></iframe></div>';
      $body .= '<h2 style="margin:.7rem 0 .3rem"><a href="'.esc_url($href).'">'.esc_html($title).'</a></h2>';
      $body .= '<p><button type="button" class="btn aws-sv" data-url="'.esc_url($href).'" data-title="'.esc_attr($title).'">↗ Share this video</button></p></div>';
    }
  } else {
    $body .= '<p class="muted">Videos will appear here after they are posted on YouTube and the link is saved on the singing-video upload page.</p>';
  }
  $body .= '<p style="margin-top:1.2rem"><a class="btn" href="'.$ch.'" target="_blank" rel="noopener">▶ Watch on YouTube</a></p></section>';
  $body .= '<script>document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".aws-sv");if(!b)return;var u=b.getAttribute("data-url"),t=b.getAttribute("data-title")||"Video";if(window.AWShare&&AWShare.open){AWShare.open(u,t+" - Mental Health Music")}else if(navigator.share){navigator.share({title:t,url:u}).catch(function(){})}else if(navigator.clipboard){navigator.clipboard.writeText(u).then(function(){b.textContent="Copied link"}).catch(function(){})}});</script>';
  status_header(200);
  nocache_headers();
  if (!$idx) header('X-Robots-Tag: noindex, follow', true);
  if (function_exists('mhm_shell')) { mhm_shell($one ? (($hit['title'] ?? 'Video')) : 'Videos', $body, true); }
  else { echo $body; }
  exit;
}, 1);
