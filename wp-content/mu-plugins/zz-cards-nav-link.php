<?php
/* Plugin Name: Cards nav link (mentalhealthmusic.app)
 * cards-links-20261212: adds ONE "Free Cards" link to /cards/ in the site footer link row.
 * Undo: /root/bk/ovh1-cards-links-20261212/UNDO.sh --yes
 */
if (!defined('ABSPATH')) exit;
add_action('template_redirect', function () {
  if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || wp_doing_ajax()) return;
  ob_start(function ($html) {
    if (!is_string($html) || stripos($html, '</footer>') === false) return $html;
    if (preg_match('#href=["\'](?:https?://[^/"\']+)?/cards/?["\']#i', $html)) return $html;
    $a = '<a href="#feedback" role="button" data-fb-open>Feedback</a>';
    $p = strpos($html, $a);
    if ($p === false || strpos($html, $a, $p + 1) !== false) return $html;
    return substr_replace($html, '<a href="#feedback" role="button" data-fb-open>Feedback</a> · <a href="/cards/">Free Cards</a>', $p, strlen($a));
  });
}, 1);
