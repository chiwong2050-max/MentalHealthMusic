<?php
/* Shortens over-long <meta name="description"> and sizes images on the generated /song/<slug>/ pages as they are served.
   The song pages are static HTML built outside this repo by the song builder, so this is the one place
   the fix survives a rebuild and applies to every song page that shares the template, not just one.
   Reached only through the mhm-song-desc block in .htaccess; the page URL, canonical and content are untouched.
   Undo: delete this file and that .htaccess block. */
$mhm_sd_p = isset($_GET['p']) && is_string($_GET['p']) ? $_GET['p'] : '';
if (!preg_match('~^[a-z0-9-]{1,120}$~', $mhm_sd_p)) { http_response_code(404); exit; }
$mhm_sd_f = __DIR__ . '/song/' . $mhm_sd_p . '/index.html';
if (!is_readable($mhm_sd_f)) { http_response_code(404); exit; }
$mhm_sd_html = file_get_contents($mhm_sd_f);
if (!is_string($mhm_sd_html) || $mhm_sd_html === '') { http_response_code(404); exit; }

function mhm_sd_len($s) { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }
function mhm_sd_cut($s, $n) { return function_exists('mb_substr') ? mb_substr($s, 0, $n, 'UTF-8') : substr($s, 0, $n); }

/* Keep whole sentences while they fit in 160 characters, add up to 110 minimum, else cut at a word. */
function mhm_sd_short($d) {
  $d = trim(preg_replace('/\s+/u', ' ', (string) $d));
  if (mhm_sd_len($d) <= 160) return $d;
  $best = '';
  if (preg_match_all('/[^.!?]+[.!?]+(?=\s|$)/u', $d, $m)) {
    foreach ($m[0] as $s) {
      $s = trim($s);
      $try = $best === '' ? $s : $best . ' ' . $s;
      if (mhm_sd_len($try) > 160) break;
      $best = $try;
      if (mhm_sd_len($best) >= 110) break;
    }
  }
  if (mhm_sd_len($best) >= 110) return $best;
  $cut = mhm_sd_cut($d, 157);
  $cut = preg_replace('/\s+\S*$/u', '', $cut);
  $cut = rtrim($cut, ' ,;:-');
  if (mhm_sd_len($cut) < 110) $cut = mhm_sd_cut($d, 157);
  return $cut . '…';
}

/* Shorten every meta description tag, whatever the attribute order, and leave the rest of the tag alone. */
$mhm_sd_new = preg_replace_callback(
  '~<meta\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~i',
  function ($m) {
    $tag = $m[0];
    if (!preg_match('~\bname\s*=\s*(["\'])description\1~i', $tag)) return $tag;
    if (!preg_match('~\bcontent\s*=\s*(["\'])(.*?)\1~is', $tag, $c)) return $tag;
    $d = html_entity_decode($c[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $n = mhm_sd_short($d);
    if ($n === $d) return $tag;
    $new = htmlspecialchars($n, ENT_QUOTES, 'UTF-8');
    return preg_replace_callback(
      '~(\bcontent\s*=\s*)(["\'])(.*?)\2~is',
      function ($x) use ($new) { return $x[1] . $x[2] . $new . $x[2]; },
      $tag,
      1
    );
  },
  $mhm_sd_html
);
if (is_string($mhm_sd_new)) $mhm_sd_html = $mhm_sd_new;

/* Give every <img> an explicit width and height so the browser reserves its box (less layout shift).
   Only numbers are added, never a style: the page CSS keeps width:100%/max-width, object-fit and
   height:auto, so the picture stays responsive and cannot distort. */
function mhm_sd_img_size($html, $w, $h) {
  return preg_replace_callback('~<img\b[^>]*>~i', function ($m) use ($w, $h) {
    $tag = $m[0];
    $has_w = (bool) preg_match('~\bwidth\s*=~i', $tag);
    $has_h = (bool) preg_match('~\bheight\s*=~i', $tag);
    if ($has_w && $has_h) return $tag;
    if (!$has_w) $tag = preg_replace('~\s*/?>$~', ' width="' . $w . '"$0', $tag, 1);
    if (!$has_h) $tag = preg_replace('~\s*/?>$~', ' height="' . $h . '"$0', $tag, 1);
    return $tag;
  }, $html);
}
/* The "More songs" thumbnails are shown at 48x48 (.rl img) - this was the 6-image CLS report. */
$mhm_sd_new = preg_replace_callback(
  '~<ul\b[^>]*\bclass\s*=\s*(["\'])[^"\']*\brl\b[^"\']*\1[^>]*>.*?</ul>~is',
  function ($m) { return mhm_sd_img_size($m[0], 48, 48); },
  $mhm_sd_html
);
if (is_string($mhm_sd_new)) $mhm_sd_html = $mhm_sd_new;
/* The main cover is square and shown at most 320x320 (img.cv, aspect-ratio:1; object-fit:cover). */
$mhm_sd_new = preg_replace_callback(
  '~<img\b[^>]*\bclass\s*=\s*(["\'])[^"\']*\bcv\b[^"\']*\1[^>]*>~i',
  function ($m) { return mhm_sd_img_size($m[0], 320, 320); },
  $mhm_sd_html
);
if (is_string($mhm_sd_new)) $mhm_sd_html = $mhm_sd_new;

$mhm_sd_mtime = (int) filemtime($mhm_sd_f);
$mhm_sd_etag = '"' . md5($mhm_sd_html) . '"';
header('Content-Type: text/html; charset=UTF-8');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mhm_sd_mtime) . ' GMT');
header('Cache-Control: public, max-age=86400');
header('ETag: ' . $mhm_sd_etag);
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $mhm_sd_etag) {
  http_response_code(304);
  exit;
}
echo $mhm_sd_html;
