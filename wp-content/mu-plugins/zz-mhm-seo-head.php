<?php
/* Plugin Name: MHM SEO head - self-referencing canonical on any public page missing one + WebSite/Organization JSON-LD on the homepage.
   Adds nothing when the page already prints its canonical (zz-mhm-v2.php pages) or a WebSite JSON-LD block.
   Keeps content, titles and OG tags unchanged. No medical claims, no ad code. Undo: delete this file. */
if (!defined('ABSPATH')) exit;

function mhm_seo_head($html) {
  if (!is_string($html) || $html === '' || stripos($html, '</head>') === false) return $html;
  if (function_exists('http_response_code') && (int) http_response_code() !== 200) return $html;
  foreach (headers_list() as $h) {
    if (stripos($h, 'content-type:') === 0 && stripos($h, 'html') === false) return $html;
  }

  $req_path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
  if (preg_match('#^/wp-(?:admin|login|json|cron|includes|content)#i', $req_path)) return $html;
  $path = '/' . ltrim(preg_replace('#/+#', '/', $req_path), '/');
  if ($path !== '/' && substr($path, -1) !== '/' && !preg_match('#\.[a-z0-9]{2,5}$#i', $path)) $path .= '/';

  $head = substr($html, 0, stripos($html, '</head>'));
  $add = '';

  /* 1. Self-referencing canonical, only when the page has none yet (exactly one per page). */
  if (!preg_match('#<link\b[^>]*\brel\s*=\s*("[^"]*\bcanonical\b[^"]*"|\'[^\']*\bcanonical\b[^\']*\'|canonical\b)#i', $head)) {
    $add .= '<link rel="canonical" href="' . esc_url(home_url($path)) . '">' . "\n";
  }

  /* 2. Homepage only: one JSON-LD block with WebSite + Organization (no medical claims). */
  $path0 = trim($path, '/');
  $has_site = false;
  if (preg_match_all('#<script\b[^>]*application/ld\+json[^>]*>(.*?)</script>#is', $html, $mm)) {
    foreach ($mm[1] as $json) { if (strpos($json, '"WebSite"') !== false) { $has_site = true; break; } }
  }
  if ($path0 === '' && !$has_site) {
    $home = home_url('/');
    $name = defined('MHM_BRAND') ? MHM_BRAND : 'Mental Health Music';
    $ld = [
      '@context' => 'https://schema.org',
      '@graph' => [
        [
          '@type' => 'WebSite',
          '@id' => $home . '#website',
          'url' => $home,
          'name' => $name,
          'inLanguage' => 'en',
          'publisher' => ['@id' => $home . '#organization'],
        ],
        [
          '@type' => 'Organization',
          '@id' => $home . '#organization',
          'name' => $name,
          'url' => $home,
          'sameAs' => ['https://www.youtube.com/@MentalHealthMusicApp'],
        ],
      ],
    ];
    $add .= '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
  }

  /* 3. Homepage: alt text for the default share image (og:image / twitter:image). */
  if ($path0 === '') {
    $alt = (defined('MHM_BRAND') ? MHM_BRAND : 'Mental Health Music') . ' - songs and gentle words for how you feel';
    if (!preg_match('#property=["\']og:image:alt["\']#i', $head)) $add .= '<meta property="og:image:alt" content="' . esc_attr($alt) . '">' . "\n";
    if (!preg_match('#name=["\']twitter:image:alt["\']#i', $head)) $add .= '<meta name="twitter:image:alt" content="' . esc_attr($alt) . '">' . "\n";
  }

  if ($add === '') return $html;
  $pos = stripos($html, '</head>');
  return substr($html, 0, $pos) . $add . substr($html, $pos);
}

if (!is_admin() && PHP_SAPI !== 'cli' && !(defined('DOING_AJAX') && DOING_AJAX) && !(defined('REST_REQUEST') && REST_REQUEST)) {
  ob_start('mhm_seo_head');
}
