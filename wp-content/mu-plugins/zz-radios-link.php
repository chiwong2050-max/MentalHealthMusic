<?php
/* Plugin Name: Radios.place live radio link box. Undo: delete this file (see /root/bk/radios-links-20261108/UNDO.sh) */
if ( ! defined( 'ABSPATH' ) ) exit;
function rpl_box_html() {
	$h = strtolower( preg_replace( '/^www\./', '', $_SERVER['HTTP_HOST'] ?? '' ) );
	$M = array(
		'listenaudio.app'       => array( '#0f766e', 'Love the songs? Hear them nonstop on free radio stations.', array( array( 'techno', 'Techno & Dance' ), array( 'stories', 'Stories' ), array( 'calm', 'Calm' ), array( '', 'All stations' ) ) ),
		'pocketfaith.app'       => array( '#1f2a44', 'Worship songs playing nonstop, free.', array( array( 'worship', 'Worship Radio' ) ) ),
		'ourfaith.app'          => array( '#1e3a5f', 'Worship songs playing nonstop, free.', array( array( 'worship', 'Worship Radio' ) ) ),
		'mentalhealthmusic.app' => array( '#5b4bb7', 'Soothing music playing nonstop, free.', array( array( 'mental-health', 'Mental Health Radio' ), array( 'calm', 'Calm Radio' ) ) ),
		'reiki.cn'              => array( '#3a7882', 'Reiki music playing nonstop for your sessions.', array( array( 'reiki', 'Reiki Radio' ), array( 'meditation', 'Meditation' ) ) ),
		'massagetherapy.place'  => array( '#0f766e', 'Relaxing music for massage, playing nonstop.', array( array( 'calm', 'Calm Radio' ), array( 'meditation', 'Meditation' ) ) ),
		'therapies.place'       => array( '#3f6212', 'Calming music playing nonstop, free.', array( array( 'calm', 'Calm Radio' ), array( 'meditation', 'Meditation' ) ) ),
		'beautytherapy.app'     => array( '#9d174d', 'Relaxing salon and spa music, nonstop.', array( array( 'calm', 'Calm Radio' ), array( 'meditation', 'Meditation' ) ) ),
		'openchildcare.org'     => array( '#0e7490', 'Kid-safe songs and lullabies playing nonstop.', array( array( 'children', 'Children Radio' ), array( 'lullaby', 'Lullaby Radio' ) ) ),
		'opencare.help'         => array( '#0f766e', 'Calming music playing nonstop, free.', array( array( 'calm', 'Calm Radio' ), array( 'mental-health', 'Mental Health' ) ) ),
		'findacarer.app'        => array( '#2563eb', 'Calming music playing nonstop, free.', array( array( 'calm', 'Calm Radio' ), array( 'sleep', 'Sleep' ) ) ),
	);
	if ( empty( $M[ $h ] ) ) return '';
	list( $c, $txt, $links ) = $M[ $h ];
	$a = '';
	foreach ( $links as $l ) {
		$a .= '<a href="https://radios.place/' . ( $l[0] ? $l[0] . '/' : '' ) . '?utm_source=' . rawurlencode( $h ) . '" rel="noopener">' . esc_html( $l[1] ) . ' ▶</a>';
	}
	return '<style>.rpl-box{max-width:960px;margin:18px auto;padding:14px 16px;border-radius:14px;background:' . $c . ';color:#fff;display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;font:15px/1.4 system-ui,-apple-system,sans-serif;box-sizing:border-box}.rpl-box b{font-size:1.05em}.rpl-box span{flex:1 1 200px;opacity:.92}.rpl-box a{display:inline-block;background:#fff;color:' . $c . ' !important;text-decoration:none !important;padding:8px 12px;border-radius:999px;font-weight:700;white-space:nowrap}@media(max-width:600px){.rpl-box{margin:14px 10px}}</style>'
	. '<div class="rpl-box" id="rpl-box" role="complementary" aria-label="Live radio"><b>📻 Live radio</b><span>' . esc_html( $txt ) . '</span>' . $a . '</div>'
	. '<script>(function(){var b=document.getElementById("rpl-box"),f=document.querySelector("footer.site-footer,footer#colophon,footer.wp-block-template-part,body>footer,.site-footer,footer");if(b&&f&&f.parentNode&&!f.contains(b))f.parentNode.insertBefore(b,f);})();</script>';
}
add_action( 'wp_footer', function () {
	if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return;
	echo rpl_box_html();
}, 20 );
/* custom pages that print their own footer and exit: add box before </body> */
add_action( 'init', function () {
	$u = $_SERVER['REQUEST_URI'] ?? '/';
	if ( is_admin() || wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) !== 'GET' || preg_match( '#^/(wp-admin|wp-json|wp-login|xmlrpc|feed)|/feed/?$|\.(xml|json|txt|php)(\?|$)#', $u ) ) return;
	ob_start( function ( $o ) {
		if ( strpos( $o, 'rpl-box' ) !== false || stripos( $o, '</body>' ) === false ) return $o;
		foreach ( headers_list() as $hd ) { if ( stripos( $hd, 'content-type:' ) === 0 && stripos( $hd, 'text/html' ) === false ) return $o; }
		$b = rpl_box_html(); if ( $b === '' ) return $o;
		$i = strripos( $o, '</body>' );
		return substr( $o, 0, $i ) . $b . substr( $o, $i );
	} );
}, 0 );
