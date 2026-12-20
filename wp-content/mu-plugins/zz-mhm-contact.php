<?php
/* Plugin Name: MHM Contact page (needs-attention-20261213). Separate mu-plugin so app deploys of zz-mhm-core.php do not remove it.
   Serves /contact with the app's own router helpers, and adds a Contact link to the footer on every page.
   Auto-yields if a future core release answers /contact itself. Undo: delete this file. */
if (!defined('ABSPATH')) exit;

/* ---------- the /contact page ---------- */
add_action('template_redirect', function(){
  if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['awpwa'])) return;
  if (!function_exists('mhm_route') || !function_exists('mhm_shell')) return;
  if (mhm_route() !== 'contact') return;
  $body = '<section class="pad prose"><h1>Contact</h1>'
   . '<p>The quickest way to reach us is the <strong>Feedback</strong> link in the footer of every page. It works on phones and computers. You can also email us at <a href="mailto:support@mentalhealthmusic.app">support@mentalhealthmusic.app</a>.</p>'
   . '<p>Use either one to ask a question, report a problem, suggest a song, ask us to update or remove something, or send a privacy request. We read messages as soon as we can.</p>'
   . '<p><strong>What to include.</strong> Please say which page or song you mean, what went wrong or what you would like, and the kind of device or browser you are using. That helps us help you faster. Please do not send passwords, card numbers or other sensitive details by email or through the feedback form.</p>'
   . '<p><strong>Not a crisis service.</strong> Mental Health Music is an online collection of original songs and simple words, so there is no phone number and no shop front. We do not give medical advice, and this site is not a medical, counselling or emergency service.</p>'
   . '<p><strong>Need help right now?</strong> If you are in danger or in crisis, please call your local emergency number, or find a free, confidential helpline in your country at <a href="https://findahelpline.com/" target="_blank" rel="noopener">findahelpline.com</a>. You can also see our <a href="/help/">Helplines</a> page or talk to someone you trust.</p>'
   . '<p>You can also read our <a href="/about/">About</a> page, the <a href="/privacy/">Privacy policy</a> and the <a href="/terms/">Terms of use</a>.</p></section>';
  $GLOBALS['mhm_meta_desc']='Contact Mental Health Music: use the footer Feedback link or email support@mentalhealthmusic.app for questions, privacy requests or song ideas.';
  if (function_exists('mhm2_breadcrumb')) mhm2_breadcrumb('Contact','/contact/');
  status_header(200); nocache_headers(); mhm_shell('Contact', $body, true); exit;
}, 4);

/* ---------- Contact link in the footer on every page ---------- */
add_action('template_redirect', function () {
  if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || wp_doing_ajax() || is_feed()) return;
  ob_start(function ($html) {
    if (!is_string($html) || stripos($html, '</footer>') === false) return $html;
    if (preg_match('#href=["\'](?:https?://[^/"\']+)?/contact/?["\']#i', $html)) return $html;
    $a = '<a href="/help/">Helplines</a>';
    if (strpos($html, $a) === false) return $html;
    return str_replace($a, $a . ' · <a href="/contact/">Contact</a>', $html);
  });
}, 1);
