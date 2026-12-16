<?php
/* hide-wp-branding stub; undo by deleting this folder */
require dirname( __DIR__ ) . '/wp-load.php';
status_header( 200 );
if ( function_exists( 'nocache_headers' ) ) { nocache_headers(); }
if ( ! headers_sent() ) { header( 'X-Robots-Tag: noindex, follow', true ); }
if ( function_exists( 'hwb_render_fp_standalone' ) ) { hwb_render_fp_standalone(); exit; }
wp_die( esc_html( get_bloginfo( 'name' ) ) );
