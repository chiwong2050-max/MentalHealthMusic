<?php
/* Plugin Name: Redirect /privacy-policy/ to the public /privacy/ policy.
 * These sites already publish a real policy at /privacy/. The default /privacy-policy/ page is still an unpublished starter draft, so that URL 404ed.
 * Undo: delete this file (see /root/bk/privacy-slug-redirect-20261113/UNDO.sh). */
if (!defined('ABSPATH')) exit;
add_action('template_redirect', function () {
	$p = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
	if ($p === 'privacy-policy') {
		wp_safe_redirect(home_url('/privacy/'), 301);
		exit;
	}
}, 0);
