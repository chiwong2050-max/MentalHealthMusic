<?php
/* Plugin Name: MHM Contact page (needs-attention-20261213). Separate mu-plugin so app deploys of zz-mhm-core.php do not remove it.
   Serves /contact using the app's own router helpers. Auto-yields if a future core release answers /contact itself. Undo: delete this file. */
if (!defined('ABSPATH')) exit;
add_action('template_redirect', function(){
  if (is_admin() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['awpwa'])) return;
  if (!function_exists('mhm_route') || !function_exists('mhm_shell')) return;
  if (mhm_route() !== 'contact') return;
  $body = '<section class="pad"><h1>Contact</h1>'
   . '<p>The main way to reach us is the <strong>Feedback</strong> link in the footer of every page. It works on phones and computers. Use it to ask a question, report a problem, suggest a song, or ask us to update or remove something.</p>'
   . '<p>You can also email support [at] mentalhealthmusic.app. Please do not send passwords, card numbers or other sensitive details by email or through the form.</p>'
   . '<p>We read messages as soon as we can. Mental Health Music is an online collection of original songs and simple words, so there is no phone number or shop front.</p>'
   . '<p><strong>Need help right now?</strong> This site is not a medical or emergency service. If you are in danger or in crisis, please see our <a href="/help/">Helplines</a> page, call your local emergency number (000 in Australia), or talk to someone you trust.</p>'
   . '<p>You can also read our <a href="/about/">About</a> page, the <a href="/privacy/">Privacy policy</a> and the <a href="/terms/">Terms of use</a>.</p></section>';
  status_header(200); nocache_headers(); mhm_shell('Contact', $body, true); exit;
}, 4);
