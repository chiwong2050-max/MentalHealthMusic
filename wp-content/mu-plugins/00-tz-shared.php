<?php
/* Plugin Name: TZ shared pieces (tz-shared-20261211) - server-side "other free apps" box (same id as the old script box, so no duplicate), plain footer links (FAQ, Report a problem), and a real /faq/ page with FAQPage schema only where the site has none. Config: tz-shared.json beside this file. Pause: create wp-content/tz-shared.STOP. Undo per site: /root/bk/tz-shared-20261211/<site>/UNDO.sh */
if (!defined('ABSPATH')) exit;
function tzs_cfg() { static $c = null; if ($c === null) { $c = json_decode((string)@file_get_contents(__DIR__ . '/tz-shared.json'), true); if (!is_array($c)) $c = array(); } return $c; }
function tzs_off() { return is_admin() || file_exists(WP_CONTENT_DIR . '/tz-shared.STOP') || (defined('REST_REQUEST') && REST_REQUEST) || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || is_feed() || is_embed() || is_robots(); }
function tzs_host() { return preg_replace('/^www\./', '', strtolower(parse_url(home_url(), PHP_URL_HOST))); }
function tzs_lang() { return strtolower(substr(get_locale(), 0, 2)); }
function tzs_t($k) {
  $T = array(
    'en' => array('apps' => 'More free apps from us', 'note' => 'Our apps now cover Australia, the USA and many other countries.', 'ww' => 'works worldwide', 'faq' => 'FAQ', 'faqh' => 'Frequently asked questions'),
    'zh' => array('apps' => '更多免费应用', 'note' => '我们的应用现已覆盖澳大利亚、美国和许多其他国家。', 'ww' => '全球可用', 'faq' => '常见问题', 'faqh' => '常见问题'),
    'es' => array('apps' => 'Más apps gratis', 'note' => 'Nuestras apps ya cubren Australia, EE. UU. y muchos otros países.', 'ww' => 'en todo el mundo', 'faq' => 'Preguntas frecuentes', 'faqh' => 'Preguntas frecuentes'),
    'fr' => array('apps' => 'Plus d\'applis gratuites', 'note' => 'Nos applis couvrent l\'Australie, les États-Unis et beaucoup d\'autres pays.', 'ww' => 'partout dans le monde', 'faq' => 'FAQ', 'faqh' => 'Questions fréquentes'),
    'de' => array('apps' => 'Weitere kostenlose Apps', 'note' => 'Unsere Apps gibt es für Australien, die USA und viele weitere Länder.', 'ww' => 'weltweit', 'faq' => 'FAQ', 'faqh' => 'Häufige Fragen'),
  );
  $L = isset($T[tzs_lang()]) ? $T[tzs_lang()] : $T['en']; return $L[$k];
}
function tzs_has_faq_page() { $c = tzs_cfg(); return !empty($c['faq']['items']); }
/* 1. other-apps box + footer links (server-side, crawlable), added just before </body> on every front-end HTML page,
   including custom home pages that skip wp_footer. id="cx-foot" stops the old script box from adding a second one. */
function tzs_box() {
  $c = tzs_cfg(); if (empty($c['apps'])) return '';
  $h = tzs_host(); $src = rawurlencode($h); $items = '';
  foreach ($c['apps'] as $a) {
    if (empty($a['d']) || $a['d'] === $h || substr($a['d'], -strlen('.' . $h)) === '.' . $h) continue;
    $q = !empty($a['ref']) ? 'ref' : 'utm_source';
    $items .= '<li><a href="https://' . esc_attr($a['d']) . '/?' . $q . '=' . $src . '"><b>' . esc_html($a['n']) . '</b> <small>' . esc_html($a['p']) . ((isset($a['r']) && $a['r'] === 'w') ? ' &#127757;' : '') . '</small></a></li>';
  }
  $links = array();
  if (tzs_has_faq_page() || !empty($c['faq_url'])) $links[] = '<a href="' . esc_url(home_url(!empty($c['faq_url']) ? $c['faq_url'] : '/faq/')) . '">' . esc_html(tzs_t('faq')) . '</a>';
  return "\n" . '<nav id="cx-foot" class="cx-w cx-f tz-apps" aria-label="' . esc_attr(tzs_t('apps')) . '"><h2>' . esc_html(tzs_t('apps')) . '</h2><p class="tz-note">' . esc_html(tzs_t('note')) . ' &#127757; = ' . esc_html(tzs_t('ww')) . '</p><ul class="tz-grid">' . $items . '</ul>' . ($links ? '<p class="tz-links">' . implode(' &middot; ', $links) . '</p>' : '') . '</nav>' . "\n"
   . '<style id="tz-apps-css">.tz-apps{box-sizing:border-box;max-width:1100px;margin:16px auto;padding:12px;font:14px/1.35 system-ui,sans-serif;color:#1f2937}.tz-apps h2{font-size:15px;margin:0 0 4px;font-weight:700}.tz-apps .tz-note{margin:0 0 8px;font-size:12px;color:#6b7280}.tz-grid{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:6px}.tz-grid a{display:block;padding:6px 8px;border:1px solid #e5e7eb;border-radius:10px;background:#f8fafc;text-decoration:none!important;color:inherit!important;min-height:40px}.tz-grid a:hover{background:#eef2ff}.tz-grid small{display:block;color:#6b7280;font-size:12px}.tz-links{margin:8px 0 0;font-size:13px}</style>' . "\n"
   . '<script id="tz-apps-move">(function(){var n=document.getElementById("cx-foot");if(!n)return;var f=[].filter.call(document.querySelectorAll("footer.site-footer,footer.wp-block-template-part,body>footer,#colophon,footer"),function(x){return !x.closest("article,li,.card,.cx-w")})[0];if(f&&f.parentNode&&f.parentNode!==n)f.parentNode.insertBefore(n,f);})();</script>' . "\n";
}
function tzs_front_html_request() {
  if (PHP_SAPI === 'cli' || is_admin() || file_exists(WP_CONTENT_DIR . '/tz-shared.STOP')) return false;
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return false;
  $u = (string)($_SERVER['REQUEST_URI'] ?? '');
  if (preg_match('#^/(wp-json|wp-admin|wp-login|xmlrpc|wp-cron|feed)|admin-ajax|\.(xml|txt|json|js|css|png|jpe?g|gif|webp|svg|ico|pdf|xsl)(\?|$)|/feed/?$|[?&](feed|rest_route|sitemap)=#i', $u)) return false;
  return true;
}
if (tzs_front_html_request()) {
  /* The standard report form (zz-feedback.php) only prints in wp_footer; custom home pages skip wp_footer, so pre-render it here and add it only where it is missing. */
  add_action('shutdown', function () {
    if (!function_exists('fb_visible') || empty($GLOBALS['wp_filter']['wp_footer'])) return;
    foreach ($GLOBALS['wp_filter']['wp_footer']->callbacks as $prio => $cbs) foreach ($cbs as $cb) {
      if (!($cb['function'] instanceof Closure)) continue;
      try { $rf = new ReflectionFunction($cb['function']); } catch (Exception $e) { continue; }
      if (basename((string)$rf->getFileName()) !== 'zz-feedback.php') continue;
      ob_start(); try { call_user_func($cb['function']); } catch (Throwable $e) {} $GLOBALS['tzs_fb_html'] = ob_get_clean(); return;
    }
  }, 0);
  ob_start(function ($buf) {
    if (strlen($buf) < 200 || stripos($buf, '</body>') === false || stripos($buf, '<html') === false) return $buf;
    if (strpos($buf, 'id="cx-foot"') !== false && strpos($buf, 'tz-apps') !== false) return $buf;
    foreach (headers_list() as $hd) { if (stripos($hd, 'content-type:') === 0 && stripos($hd, 'text/html') === false) return $buf; }
    if (function_exists('http_response_code') && http_response_code() >= 300) return $buf;
    $box = tzs_box(); if ($box === '') return $buf;
    if (!empty($GLOBALS['tzs_fb_html']) && strpos($buf, 'id="fb-btn"') === false && strpos($buf, "id='fb-btn'") === false) $box .= $GLOBALS['tzs_fb_html'];
    $p = strripos($buf, '</body>');
    return substr($buf, 0, $p) . $box . substr($buf, $p);
  });
}
/* 2. /faq/ page, only where the site has no FAQ page of its own (WordPress would show a 404). */
add_action('template_redirect', function () {
  if (tzs_off() || !tzs_has_faq_page() || !is_404()) return;
  $p = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
  if ($p !== 'faq') return;
  if (get_page_by_path('faq') || get_page_by_path('faqs')) return;
  $c = tzs_cfg(); $f = $c['faq']; $name = get_bloginfo('name');
  global $wp_query; $wp_query->is_404 = false; $wp_query->is_page = true; status_header(200);
  $title = tzs_t('faqh') . ' – ' . $name;
  add_filter('pre_get_document_title', function () use ($title) { return $title; }, 99);
  add_action('wp_head', function () use ($f) {
    echo '<link rel="canonical" href="' . esc_url(home_url('/faq/')) . '">' . "\n";
    if (!empty($f['description'])) echo '<meta name="description" content="' . esc_attr($f['description']) . '">' . "\n";
    $ld = array('@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array());
    foreach ($f['items'] as $it) $ld['mainEntity'][] = array('@type' => 'Question', 'name' => $it['q'], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $it['a']));
    echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
  }, 1);
  $h1 = tzs_t('faqh');
  ob_start();
  get_header();
  echo '<main id="tz-faq" class="site-main" style="max-width:820px;margin:24px auto;padding:0 16px;font:16px/1.6 system-ui,sans-serif"><h1>' . esc_html($h1) . '</h1>';
  foreach ($f['items'] as $it) echo '<section class="tz-faq-item"><h2 style="font-size:18px;margin:20px 0 6px">' . esc_html($it['q']) . '</h2><p style="margin:0">' . esc_html($it['a']) . '</p></section>';
  echo '</main>';
  get_footer();
  $html = ob_get_clean();
  /* This page uses the theme header, which can print the site name as an H1: keep only the FAQ H1. */
  $html = preg_replace_callback('~<h1(\b[^>]*)>(.*?)</h1>~is', function ($m) use ($h1) {
    return html_entity_decode(trim(strip_tags($m[2])), ENT_QUOTES, 'UTF-8') === $h1 ? $m[0] : '<p' . $m[1] . '>' . $m[2] . '</p>';
  }, $html);
  /* The theme header has no viewport tag on this page: add the same one the app pages use. */
  if (!preg_match('~<meta[^>]+name\s*=\s*["\']viewport["\']~i', $html)) $html = preg_replace('~</head>~i', '<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"></head>', $html, 1);
  echo $html; exit;
}, 0);
