<?php
/**
 * Plugin Name: Rich results + image SEO (shared, 11 Dec 2026)
 * Description: One light output filter, identical on every WordPress site. (1) JSON-LD: removes any star-rating / review / price markup, merges duplicate business blocks, fills gaps on listing pages (address, geo, phone, opening hours, image, description), adds BreadcrumbList / Place (area pages) / FAQPage (only for visible question-and-answer blocks) / Event (ourfaith events) only where the page does not already have them. (2) Images: fills EMPTY alt text from the listing name + category + suburb (never overwrites existing alt; decorative icons stay empty), adds loading=lazy / decoding=async, and width+height where they can be known safely. Skips noindex pages. Fails open (any error = page unchanged). Never touches robots/noindex, AdSense or owner data.
 * Version: 1.0.0
 * STOP switch: touch /home/ausweb/tmp/rich-results.STOP (all sites; open_basedir only allows that folder)  or  wp-content/uploads/rich-results.STOP (one site). Remove the file to resume.
 * Undo: /root/bk/rich-images-20261211/UNDO.sh  (or delete this file)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( defined( 'RR_VER' ) ) { return; }
define( 'RR_VER', '1.0.0' );

function rr_off() { static $o = null; if ( null === $o ) { $o = @file_exists( '/home/ausweb/tmp/rich-results.STOP' ) || @file_exists( WP_CONTENT_DIR . '/uploads/rich-results.STOP' ); } return $o; }

/* Started as early as possible so this filter is the OUTERMOST output buffer: other plugins that add JSON-LD later are then seen (and de-duplicated) too. */
function rr_boot() {
	if ( PHP_SAPI === 'cli' || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || isset( $_GET['awpwa'] ) || rr_off() ) { return; }
	$u = strtok( $_SERVER['REQUEST_URI'] ?? '/', '?' );
	if ( preg_match( '#(^/wp-(admin|json|login|cron|includes|content)|xmlrpc|admin-ajax|\.[a-z0-9]{2,5}$)#i', $u ) ) { return; }
	ob_start( 'rr_filter' );
}
rr_boot();
add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() || is_embed() || is_trackback() || is_404() || rr_off() ) { return; }
	/* remember what kind of page this is NOW: later template code may swap the main query */
	$GLOBALS['rr_page'] = [ 'singular' => is_singular(), 'id' => is_singular() ? (int) get_queried_object_id() : 0, 'front' => is_front_page() || is_home(), 'type' => is_singular() ? (string) get_post_type( get_queried_object_id() ) : '' ];
}, 99999 );

function rr_filter( $b ) {
	try {
		if ( empty( $GLOBALS['rr_page'] ) ) { return $b; }
		if ( ! is_string( $b ) || strlen( $b ) < 600 || strlen( $b ) > 3000000 ) { return $b; }
		if ( stripos( $b, '</head>' ) === false || stripos( $b, '<body' ) === false ) { return $b; }
		if ( rr_off() ) { return $b; }
		foreach ( headers_list() as $h ) { if ( stripos( $h, 'content-type:' ) === 0 && stripos( $h, 'html' ) === false ) { return $b; } if ( stripos( $h, 'x-robots-tag:' ) === 0 && stripos( $h, 'noindex' ) !== false ) { return $b; } }
		if ( function_exists( 'http_response_code' ) && http_response_code() !== 200 ) { return $b; }
		if ( preg_match( '#<meta[^>]+name=["\']robots["\'][^>]*content=["\'][^"\']*noindex#i', $b ) ) { return $b; }
		$o = $b;
		$r = rr_jsonld( $b ); if ( is_string( $r ) && $r !== '' ) { $b = $r; }
		$r = rr_images( $b ); if ( is_string( $r ) && $r !== '' ) { $b = $r; }
		if ( $b !== $o && ! headers_sent() ) { header( 'X-Rich-Results: ' . RR_VER ); }
		return $b;
	} catch ( \Throwable $e ) { error_log( 'rich-results: ' . $e->getMessage() . ' @' . $e->getLine() . ' ' . ( $_SERVER['REQUEST_URI'] ?? '' ) ); return $b; }
}

/* ---------------------------------------------------------------- helpers */
function rr_isbiz( $n ) {
	foreach ( rr_types( $n ) as $t ) { if ( preg_match( '/(^LocalBusiness$|Business$|Salon$|Spa$|Restaurant|Establishment|Store$|Shop$|^Church$|PlaceOfWorship|Synagogue|Mosque|Temple|Hotel|Hostel|Motel|Resort|Lodging|Clinic|Dentist|Physician|Hospital|Pharmacy|Gym|Library|School|Preschool|Daycare|ChildCare|Cafe|Bar|Pub|Bakery|TouristAttraction|Museum|Park$|Playground|CivicStructure)/', $t ) ) { return true; } }
	return false;
}
function rr_types( $n ) { $t = is_array( $n ) ? ( $n['@type'] ?? [] ) : []; return is_array( $t ) ? array_map( 'strval', $t ) : [ (string) $t ]; }
function rr_has( $nodes, $re ) { foreach ( $nodes as $n ) { foreach ( rr_types( $n ) as $t ) { if ( preg_match( $re, $t ) ) { return true; } } } return false; }
function rr_empty( $v ) { return null === $v || '' === $v || ( is_array( $v ) && ! $v ) || ( is_string( $v ) && '' === trim( $v ) ); }
function rr_merge( $a, $b ) { foreach ( $b as $k => $v ) { if ( '@type' === $k ) { continue; } if ( ! array_key_exists( $k, $a ) || rr_empty( $a[ $k ] ) ) { if ( ! rr_empty( $v ) ) { $a[ $k ] = $v; } } elseif ( is_array( $a[ $k ] ) && is_array( $v ) && array_keys( $a[ $k ] ) !== range( 0, count( $a[ $k ] ) - 1 ) && array_keys( $v ) !== range( 0, count( $v ) - 1 ) ) { $a[ $k ] = rr_merge( $a[ $k ], $v ); } } return $a; }
function rr_clean( $v ) { if ( ! is_array( $v ) ) { return $v; } foreach ( $v as $k => $x ) { if ( is_array( $x ) ) { $x = rr_clean( $x ); } if ( '' === $x || null === $x || ( is_array( $x ) && ! $x && '@graph' !== $k ) ) { unset( $v[ $k ] ); } else { $v[ $k ] = $x; } } return $v; }
function rr_strip( &$v ) { /* no star ratings, reviews or prices - ever */
	$ch = false; if ( ! is_array( $v ) ) { return false; }
	foreach ( [ 'aggregateRating', 'review', 'reviews', 'reviewRating', 'ratingValue', 'ratingCount', 'reviewCount', 'bestRating', 'worstRating', 'priceRange', 'offers', 'price', 'priceCurrency', 'lowPrice', 'highPrice', 'priceSpecification', 'makesOffer' ] as $k ) { if ( array_key_exists( $k, $v ) ) { unset( $v[ $k ] ); $ch = true; } }
	foreach ( $v as $k => &$x ) { if ( is_array( $x ) ) { if ( isset( $x['@type'] ) && is_string( $x['@type'] ) && preg_match( '/^(Offer|AggregateOffer|Review|AggregateRating|Rating|UserReview)$/', $x['@type'] ) ) { unset( $v[ $k ] ); $ch = true; continue; } if ( rr_strip( $x ) ) { $ch = true; } } }
	return $ch;
}
function rr_enc( $d ) { return wp_json_encode( $d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); }
function rr_text( $h ) { return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) ) ); }
function rr_abs( $u ) { $u = trim( html_entity_decode( (string) $u ) ); if ( '' === $u || 0 === strpos( $u, 'data:' ) ) { return ''; } if ( 0 === strpos( $u, '//' ) ) { return 'https:' . $u; } if ( '/' === $u[0] ) { return home_url( $u ); } return preg_match( '#^https?://#i', $u ) ? $u : ''; }
function rr_canon( $html ) { if ( preg_match( '#<link[^>]+rel=["\']canonical["\'][^>]*href=["\']([^"\']+)#i', $html, $m ) ) { return html_entity_decode( $m[1] ); } $p = strtok( $_SERVER['REQUEST_URI'] ?? '/', '?' ); return home_url( $p ); }
function rr_segments( $html, $keep_noscript = false ) { $tags = $keep_noscript ? 'script|style|template|textarea|header|footer|nav' : 'script|style|noscript|template|textarea|header|footer|nav'; $p = preg_split( '#(<(' . $tags . ')\b.*?</\2>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE ); return is_array( $p ) ? $p : null; }
function rr_meta_all( $id ) { static $c = []; if ( ! isset( $c[ $id ] ) ) { $m = get_post_meta( $id ); $c[ $id ] = is_array( $m ) ? $m : []; } return $c[ $id ]; }
function rr_pick( $id, $re ) { $out = []; foreach ( rr_meta_all( $id ) as $k => $v ) { if ( preg_match( $re, $k ) && isset( $v[0] ) && is_scalar( $v[0] ) && '' !== trim( (string) $v[0] ) ) { $out[ $k ] = trim( (string) $v[0] ); } } uksort( $out, function ( $a, $b ) { return ( strpos( $a, 'cxe' ) !== false ) <=> ( strpos( $b, 'cxe' ) !== false ); } ); return $out; }

/* opening hours: strict OSM-style only (Mo-Fr 09:00-17:00; Sa 09:00-12:00 / 24/7). Free text is ignored, never guessed. */
function rr_hours( $s ) {
	$s = trim( (string) $s ); if ( '' === $s || strlen( $s ) > 300 ) { return null; }
	$D = [ 'Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday' ]; $K = array_keys( $D );
	if ( '24/7' === $s ) { return [ [ '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_values( $D ), 'opens' => '00:00', 'closes' => '23:59' ] ]; }
	$g = []; $dtok = '(?:Mo|Tu|We|Th|Fr|Sa|Su)';
	foreach ( preg_split( '/\s*;\s*/', $s ) as $rule ) {
		if ( '' === $rule ) { continue; }
		if ( ! preg_match( '/^(' . $dtok . '(?:\s*-\s*' . $dtok . ')?(?:\s*,\s*' . $dtok . '(?:\s*-\s*' . $dtok . ')?)*)\s+(.+)$/', $rule, $m ) ) { return null; }
		$days = [];
		foreach ( preg_split( '/\s*,\s*/', $m[1] ) as $part ) { $e = preg_split( '/\s*-\s*/', $part ); $i = array_search( $e[0], $K, true ); $j = isset( $e[1] ) ? array_search( $e[1], $K, true ) : $i; for ( $n = 0; $n < 7; $n++ ) { $days[] = $K[ $i ]; if ( $i === $j ) { break; } $i = ( $i + 1 ) % 7; } }
		if ( preg_match( '/^(off|closed)$/i', trim( $m[2] ) ) ) { continue; }
		foreach ( preg_split( '/\s*,\s*/', trim( $m[2] ) ) as $t ) {
			if ( ! preg_match( '/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', $t, $x ) ) { return null; }
			if ( $x[1] > 24 || $x[3] > 24 || $x[2] > 59 || $x[4] > 59 ) { return null; }
			$o = sprintf( '%02d:%s', $x[1], $x[2] ); $c = sprintf( '%02d:%s', $x[3], $x[4] ); if ( '24:00' === $c || '00:00' === $c ) { $c = '23:59'; } if ( '24:00' === $o ) { return null; }
			foreach ( $days as $d ) { $g[ $o . '|' . $c ][ $d ] = true; }
		}
	}
	if ( ! $g ) { return null; }
	$out = []; foreach ( $g as $k => $dset ) { list( $o, $c ) = explode( '|', $k ); $dl = []; foreach ( $K as $kk ) { if ( isset( $dset[ $kk ] ) ) { $dl[] = $D[ $kk ]; } } $out[] = [ '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $dl, 'opens' => $o, 'closes' => $c ]; }
	return $out;
}

/* ---------------------------------------------------------------- JSON-LD */
function rr_jsonld( $html ) {
	$repaired = false;
	/* some older snippets print <\/script> (invalid: the block never closes and swallows the page). Close it properly. */
	if ( false !== strpos( $html, '<\/script>' ) ) { $fx = preg_replace( '#(<script\b[^>]*application/ld\+json[^>]*>(?:(?!<\/script>).)*?)<\\/script>#s', '$1<\/script>', $html ); if ( is_string( $fx ) && $fx !== $html ) { $html = $fx; $repaired = true; } }
	if ( ! preg_match_all( '#<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) { $mm = []; }
	$blocks = []; $nodes_flat = [];
	foreach ( $mm as $m ) {
		$d = json_decode( html_entity_decode( trim( $m[1][0] ), ENT_QUOTES ), true ); if ( ! is_array( $d ) ) { continue; }
		if ( isset( $d['@graph'] ) && is_array( $d['@graph'] ) ) { $kind = 'graph'; $ctx = $d['@context'] ?? 'https://schema.org'; $nodes = array_values( $d['@graph'] ); }
		elseif ( array_keys( $d ) === range( 0, count( $d ) - 1 ) ) { $kind = 'list'; $ctx = null; $nodes = $d; }
		else { $kind = 'single'; $ctx = $d['@context'] ?? 'https://schema.org'; $nodes = [ $d ]; }
		$blocks[] = [ 'full' => $m[0][0], 'kind' => $kind, 'ctx' => $ctx, 'nodes' => $nodes, 'dirty' => false ];
	}
	$dirty = false;
	foreach ( $blocks as $bi => &$bl ) { foreach ( $bl['nodes'] as $ni => &$n ) { if ( is_array( $n ) && rr_strip( $n ) ) { $bl['dirty'] = true; } } unset( $n ); } unset( $bl );
	/* a BreadcrumbList with fewer than 2 items is invalid for Google: drop it (a proper one is added below when the page is not the home page) */
	foreach ( $blocks as $bi => $bl ) { foreach ( $bl['nodes'] as $ni => $n ) { if ( is_array( $n ) && in_array( 'BreadcrumbList', rr_types( $n ), true ) && count( (array) ( $n['itemListElement'] ?? [] ) ) < 2 ) { unset( $blocks[ $bi ]['nodes'][ $ni ] ); $blocks[ $bi ]['dirty'] = true; } } }
	/* merge duplicate business blocks (same page described twice) */
	$groups = [];
	foreach ( $blocks as $bi => $bl ) { foreach ( $bl['nodes'] as $ni => $n ) { if ( is_array( $n ) && rr_isbiz( $n ) ) { $key = ! empty( $n['url'] ) ? strtolower( rtrim( preg_replace( '/[?#].*$/', '', (string) $n['url'] ), '/' ) ) : strtolower( (string) ( $n['name'] ?? '' ) ); if ( '' !== $key ) { $groups[ $key ][] = [ $bi, $ni ]; } } } }
	foreach ( $groups as $g ) {
		if ( count( $g ) < 2 ) { continue; }
		usort( $g, function ( $a, $b ) use ( $blocks ) { $na = $blocks[ $a[0] ]['nodes'][ $a[1] ]; $nb = $blocks[ $b[0] ]['nodes'][ $b[1] ]; $sa = ( in_array( 'LocalBusiness', rr_types( $na ), true ) ? 0 : 100 ) + count( $na ); $sb = ( in_array( 'LocalBusiness', rr_types( $nb ), true ) ? 0 : 100 ) + count( $nb ); return $sb <=> $sa; } );
		$p = array_shift( $g ); $prim = $blocks[ $p[0] ]['nodes'][ $p[1] ];
		foreach ( $g as $o ) { $prim = rr_merge( $prim, $blocks[ $o[0] ]['nodes'][ $o[1] ] ); unset( $blocks[ $o[0] ]['nodes'][ $o[1] ] ); $blocks[ $o[0] ]['dirty'] = true; }
		$blocks[ $p[0] ]['nodes'][ $p[1] ] = $prim; $blocks[ $p[0] ]['dirty'] = true;
	}
	$flat = []; foreach ( $blocks as $bl ) { foreach ( $bl['nodes'] as $n ) { if ( is_array( $n ) ) { $flat[] = $n; } } }
	$add = [];
	$hasBiz = rr_has( $flat, '/Business|Salon|Restaurant|Establishment|^Church$|Hotel|Lodging|Clinic|TouristAttraction|^Organization$/' ) && rr_has( $flat, '/^(LocalBusiness)$|Business$|Salon|Restaurant|Establishment|^Church$|Hotel|Lodging|Clinic|TouristAttraction|PlaceOfWorship/' );
	$P = $GLOBALS['rr_page'] ?? [ 'singular' => false, 'id' => 0, 'front' => false, 'type' => '' ]; $id = $P['singular'] ? $P['id'] : 0; $front = $P['front'];
	$canon = rr_canon( $html );
	$h1 = ''; if ( preg_match( '#<h1\b[^>]*>(.*?)</h1>#is', $html, $x ) ) { $h1 = rr_text( $x[1] ); }
	$GLOBALS['rr_ctx'] = [ 'name' => '', 'cat' => '', 'loc' => '', 'h1' => $h1 ];

	/* listing pages: fill gaps in the business block */
	if ( $id && ! $front ) {
		foreach ( $blocks as $bi => &$bl ) { foreach ( $bl['nodes'] as $ni => &$n ) {
			if ( ! is_array( $n ) || ! rr_isbiz( $n ) ) { continue; }
			$before = $n;
			if ( rr_empty( $n['name'] ?? '' ) ) { $n['name'] = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ); }
			if ( rr_empty( $n['url'] ?? '' ) ) { $n['url'] = get_permalink( $id ); }
			$ad0 = $n['address'] ?? null; $hasAd = is_array( $ad0 ) ? ( ! rr_empty( $ad0['streetAddress'] ?? '' ) || ! rr_empty( $ad0['addressLocality'] ?? '' ) ) : ! rr_empty( $ad0 );
			if ( ! $hasAd ) { $f1 = function ( $re ) use ( $id ) { $v = rr_pick( $id, $re ); return $v ? mb_substr( reset( $v ), 0, 160 ) : ''; }; $st = $f1( '/^_?(?:[a-z]{2,4}_)?(?:address|addr|street)$/' ); $ci = $f1( '/^_?(?:[a-z]{2,4}_)?(?:city|suburb|town|locality)$/' ); if ( '' !== $st || '' !== $ci ) { $a = [ '@type' => 'PostalAddress', 'streetAddress' => $st, 'addressLocality' => $ci, 'addressRegion' => $f1( '/^_?(?:[a-z]{2,4}_)?(?:state|region)$/' ), 'postalCode' => $f1( '/^_?(?:[a-z]{2,4}_)?(?:zip|postcode|postal_code)$/' ) ]; $h = wp_parse_url( home_url(), PHP_URL_HOST ); $cc = [ 'localaus.xyz' => 'AU', 'localusa.app' => 'US', 'aussiefinder.app' => 'AU' ]; if ( isset( $cc[ $h ] ) ) { $a['addressCountry'] = $cc[ $h ]; } $n['address'] = $a; } }
			if ( ! empty( $n['description'] ) && is_string( $n['description'] ) && false !== strpos( $n['description'], '<' ) ) { $n['description'] = mb_substr( preg_replace( '/\s*(\.\.\.|\x{2026})?\s*Read more\s*$/u', '', rr_text( $n['description'] ) ), 0, 300 ); }
			if ( rr_empty( $n['telephone'] ?? '' ) ) { foreach ( rr_pick( $id, '/^_?(?:[a-z]{2,4}_)?phone$/' ) as $v ) { if ( preg_match_all( '/\d/', $v ) >= 7 && strlen( $v ) <= 30 ) { $n['telephone'] = $v; break; } } }
			if ( empty( $n['geo'] ) || rr_empty( $n['geo']['latitude'] ?? '' ) ) { $la = rr_pick( $id, '/^_?(?:[a-z]{2,4}_|manual_)?lat$/' ); $lo = rr_pick( $id, '/^_?(?:[a-z]{2,4}_|manual_)?(?:lng|lon)$/' ); if ( $la && $lo ) { $la = (float) reset( $la ); $lo = (float) reset( $lo ); if ( abs( $la ) <= 90 && abs( $lo ) <= 180 && ( $la || $lo ) ) { $n['geo'] = [ '@type' => 'GeoCoordinates', 'latitude' => $la, 'longitude' => $lo ]; } } }
			if ( rr_empty( $n['openingHoursSpecification'] ?? '' ) && rr_empty( $n['openingHours'] ?? '' ) ) { foreach ( rr_pick( $id, '/^_?(?:[a-z]{2,4}_)?(?:opening_)?hours$/' ) as $v ) { $h = rr_hours( $v ); if ( $h ) { $n['openingHoursSpecification'] = $h; break; } } }
			if ( rr_empty( $n['image'] ?? '' ) ) { $im = rr_page_image( $html ); if ( $im ) { $n['image'] = $im; } }
			if ( rr_empty( $n['description'] ?? '' ) && preg_match( '#<meta[^>]+name=["\']description["\'][^>]*content=["\']([^"\']+)#i', $html, $x ) ) { $dd = rr_text( $x[1] ); if ( strlen( $dd ) >= 30 ) { $n['description'] = mb_substr( $dd, 0, 300 ); } }
			if ( ! isset( $n['@context'] ) && 'single' === $bl['kind'] ) { $n['@context'] = 'https://schema.org'; }
			$n = rr_clean( $n );
			if ( $n !== $before ) { $bl['dirty'] = true; }
			if ( empty( $GLOBALS['rr_ctx']['name'] ) ) { $GLOBALS['rr_ctx'] = [ 'name' => (string) ( $n['name'] ?? '' ), 'cat' => rr_cat( $n, $id ), 'loc' => (string) ( $n['address']['addressLocality'] ?? '' ), 'h1' => $h1 ]; }
		} unset( $n ); } unset( $bl );
	}
	$flat = []; foreach ( $blocks as $bl ) { foreach ( $bl['nodes'] as $n ) { if ( is_array( $n ) ) { $flat[] = $n; } } }

	/* BreadcrumbList: only if the page has none */
	if ( ! rr_has( $flat, '/^BreadcrumbList$/' ) && ! $front && '' !== $h1 ) {
		$bc = rr_breadcrumb( $canon, $h1, $id ); if ( $bc ) { $add[] = $bc; $flat[] = $bc; }
	}
	/* Place for area pages (list/collection pages without a business, event or place already) */
	if ( ( ! $id || 'page' === $P['type'] ) && ! $front && rr_has( $flat, '/^(ItemList|CollectionPage)$/' ) && ! rr_has( $flat, '/^(Place|Event|LocalBusiness|City|AdministrativeArea|Country|State)$|Business$/' ) && '' !== $h1 ) {
		$nm = $h1; $src = $h1; foreach ( $flat as $f ) { if ( 'ItemList' === ( $f['@type'] ?? '' ) && ! empty( $f['name'] ) && preg_match( '/\b(?:in|near|around|across)\s+/iu', (string) $f['name'] ) ) { $src = (string) $f['name']; break; } } if ( preg_match( '/\b(?:in|near|around|across)\s+(.{2,80})$/iu', $src, $x ) ) { $nm = trim( $x[1], " .\t" ); }
		$pl = [ '@context' => 'https://schema.org', '@type' => 'Place', 'name' => $nm, 'url' => $canon ];
		foreach ( $flat as $f ) { if ( 'BreadcrumbList' === ( $f['@type'] ?? '' ) && ! empty( $f['itemListElement'] ) && count( $f['itemListElement'] ) >= 3 ) { $par = $f['itemListElement'][ count( $f['itemListElement'] ) - 2 ]; if ( ! empty( $par['name'] ) && 'Home' !== $par['name'] ) { $pl['containedInPlace'] = [ '@type' => 'Place', 'name' => (string) $par['name'] ]; } } }
		if ( ! empty( $GLOBALS['rr_geo'] ) ) { $pl['geo'] = $GLOBALS['rr_geo']; }
		$add[] = $pl; $flat[] = $pl;
	}
	/* FAQPage: only from visible <details><summary>Question?</summary>Answer</details> blocks */
	if ( ! rr_has( $flat, '/^FAQPage$/' ) ) { $fq = rr_faq( $html ); if ( $fq ) { $add[] = $fq; } }
	/* Event (ourfaith events had none) */
	if ( $id && ! rr_has( $flat, '/Event$/' ) && 'of_event' === $P['type'] ) { $ev = rr_event_of( $id, $canon, $html ); if ( $ev ) { $add[] = $ev; } }

	/* write back */
	$out = $html; $changed = $repaired;
	foreach ( $blocks as $bl ) {
		if ( ! $bl['dirty'] ) { continue; }
		$ns = array_values( $bl['nodes'] );
		if ( ! $ns ) { $rep = ''; }
		else {
			if ( 'graph' === $bl['kind'] ) { $d = [ '@context' => $bl['ctx'], '@graph' => $ns ]; } elseif ( 'list' === $bl['kind'] ) { $d = $ns; } else { $d = $ns[0]; }
			$rep = '<script type="application/ld+json">' . rr_enc( $d ) . '</script>';
		}
		$pos = strpos( $out, $bl['full'] ); if ( false === $pos ) { continue; }
		$out = substr_replace( $out, $rep, $pos, strlen( $bl['full'] ) ); $changed = true;
	}
	if ( $add ) { $s = ''; foreach ( $add as $a ) { $s .= '<script type="application/ld+json">' . rr_enc( $a ) . '</script>' . "\n"; } $pos = stripos( $out, '</head>' ); if ( false !== $pos ) { $out = substr_replace( $out, $s, $pos, 0 ); $changed = true; } }
	return $changed ? $out : $html;
}

function rr_cat( $n, $id ) {
	$gen = '/^(LocalBusiness|Organization|Place|Thing|HealthAndBeautyBusiness|ProfessionalService|Store)$/';
	foreach ( rr_types( $n ) as $t ) { if ( ! preg_match( $gen, $t ) ) { return strtolower( trim( preg_replace( '/(?<!^)([A-Z])/', ' $1', $t ) ) ); } }
	if ( $id ) { foreach ( get_object_taxonomies( get_post_type( $id ), 'objects' ) as $tx ) { if ( ! $tx->public || in_array( $tx->name, [ 'post_format', 'language', 'post_translations', 'term_language' ], true ) ) { continue; } $t = wp_get_post_terms( $id, $tx->name, [ 'number' => 1, 'fields' => 'names' ] ); if ( $t && ! is_wp_error( $t ) && 'Uncategorized' !== $t[0] ) { return strtolower( html_entity_decode( $t[0], ENT_QUOTES, 'UTF-8' ) ); } } }
	return '';
}
function rr_page_image( $html ) {
	$a = stripos( $html, '</header>' ); $z = stripos( $html, '<footer' ); $seg = substr( $html, false === $a ? 0 : $a, false === $z || $z < $a ? 400000 : $z - $a );
	if ( ! preg_match_all( '#<img\b[^>]*>#i', $seg, $m ) ) { return ''; }
	foreach ( $m[0] as $tag ) {
		if ( ! preg_match( '#\bsrc=["\']([^"\']+)#i', $tag, $s ) ) { continue; } $u = rr_abs( $s[1] ); if ( '' === $u ) { continue; }
		if ( preg_match( '#(awpwa=|icon|logo|avatar|emoji|favicon|og-card|pwa|placeholder|spinner|pixel|gravatar|sprite|\.svg(\?|$))#i', $u ) ) { continue; }
		if ( preg_match( '#\bwidth=["\']?(\d+)#i', $tag, $w ) && (int) $w[1] < 200 ) { continue; }
		return $u;
	}
	return '';
}
function rr_breadcrumb( $canon, $h1, $id ) {
	$items = [ [ 'Home', home_url( '/' ) ] ];
	$path = trim( (string) parse_url( $canon, PHP_URL_PATH ), '/' ); $segs = $path === '' ? [] : explode( '/', $path );
	$seen = [];
	for ( $i = 1; $i < count( $segs ); $i++ ) { $pre = implode( '/', array_slice( $segs, 0, $i ) ); $pg = get_page_by_path( $pre ); if ( $pg && 'publish' === $pg->post_status ) { $items[] = [ html_entity_decode( get_the_title( $pg ), ENT_QUOTES, 'UTF-8' ), home_url( '/' . $pre . '/' ) ]; } }
	$items[] = [ $h1, $canon ];
	if ( count( $items ) < 2 ) { return null; }
	$l = []; foreach ( $items as $i => $it ) { $l[] = [ '@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0], 'item' => $it[1] ]; }
	return [ '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $l ];
}
function rr_faq( $html ) {
	$seg = rr_segments( $html ); if ( ! $seg ) { return null; }
	$qa = [];
	for ( $i = 0; $i < count( $seg ); $i += 3 ) {
		if ( preg_match_all( '#<details\b[^>]*>\s*<summary\b[^>]*>(.*?)</summary>(.*?)</details>#is', $seg[ $i ], $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $x ) { $q = rr_text( $x[1] ); $a = rr_text( $x[2] ); if ( strlen( $q ) >= 12 && strlen( $q ) <= 250 && preg_match( '/\?\s*$/u', $q ) && strlen( $a ) >= 20 && ! preg_match( '/^(report|claim|menu|more|filter)/i', $q ) ) { $qa[ $q ] = mb_substr( $a, 0, 1500 ); } }
		}
	}
	if ( count( $qa ) < 2 ) { return null; }
	$me = []; foreach ( $qa as $q => $a ) { $me[] = [ '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => [ '@type' => 'Answer', 'text' => $a ] ]; }
	return [ '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_slice( $me, 0, 30 ) ];
}
function rr_event_of( $id, $canon, $html ) {
	$g = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };
	$tzs = $g( 'of_tz' ); try { $tz = new DateTimeZone( $tzs ?: 'UTC' ); } catch ( \Throwable $e ) { $tz = new DateTimeZone( 'UTC' ); }
	$st = $g( 'of_start' ); if ( '' === $st || ! preg_match( '/^\d{4}-\d{2}-\d{2}/', $st ) ) { return null; }
	try { $s = new DateTime( $st, $tz ); } catch ( \Throwable $e ) { return null; }
	$ev = [ '@context' => 'https://schema.org', '@type' => 'Event', 'name' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'startDate' => $s->format( 'c' ), 'eventStatus' => 'https://schema.org/EventScheduled', 'url' => $canon ];
	$en = $g( 'of_end' ); if ( $en && preg_match( '/^\d{4}-\d{2}-\d{2}/', $en ) ) { try { $e = new DateTime( $en, $tz ); if ( $e > $s ) { $ev['endDate'] = $e->format( 'c' ); } } catch ( \Throwable $x ) {} }
	$ven = $g( 'of_venue' ); $adr = $g( 'of_addr' ); $web = $g( 'of_web' );
	if ( 0 === strcasecmp( $ven, 'Online' ) || 0 === strcasecmp( $adr, 'Online' ) ) { $ev['eventAttendanceMode'] = 'https://schema.org/OnlineEventAttendanceMode'; $ev['location'] = [ '@type' => 'VirtualLocation', 'url' => preg_match( '#^https?://#i', $web ) ? $web : $canon ]; }
	else { if ( '' === $ven && '' === $adr ) { return null; } $ev['eventAttendanceMode'] = 'https://schema.org/OfflineEventAttendanceMode'; $pl = [ '@type' => 'Place', 'name' => $ven ?: $adr ]; $ad = [ '@type' => 'PostalAddress' ]; if ( $adr ) { $ad['streetAddress'] = $adr; } if ( $g( 'of_country' ) ) { $ad['addressCountry'] = $g( 'of_country' ); } $pl['address'] = count( $ad ) > 1 ? $ad : ( $ven ?: $adr ); $ev['location'] = $pl; }
	if ( preg_match( '#<meta[^>]+name=["\']description["\'][^>]*content=["\']([^"\']+)#i', $html, $x ) ) { $ev['description'] = mb_substr( rr_text( $x[1] ), 0, 300 ); }
	$im = rr_page_image( $html ); if ( $im ) { $ev['image'] = $im; }
	return $ev;
}

/* ---------------------------------------------------------------- images */
function rr_dims( $src ) {
	static $n = 0; $h = wp_parse_url( $src, PHP_URL_HOST ); $sh = wp_parse_url( home_url(), PHP_URL_HOST ); if ( $h !== $sh ) { return null; }
	$path = wp_parse_url( $src, PHP_URL_PATH ); if ( ! $path || false === strpos( $path, '/wp-content/uploads/' ) ) { return null; }
	$k = 'rr_d_' . md5( $path ); $c = get_transient( $k ); if ( is_array( $c ) ) { return $c; }
	if ( $n >= 8 ) { return null; } $n++; $f = ABSPATH . ltrim( $path, '/' ); if ( ! is_file( $f ) ) { return null; }
	$s = @getimagesize( $f ); if ( ! $s || $s[0] < 1 || $s[1] < 1 ) { return null; } $d = [ $s[0], $s[1] ]; set_transient( $k, $d, 30 * DAY_IN_SECONDS ); return $d;
}
function rr_images( $html ) {
	if ( stripos( $html, '<img' ) === false ) { return $html; }
	$seg = rr_segments( $html, true ); if ( ! $seg ) { return $html; }
	$ctx = $GLOBALS['rr_ctx'] ?? [ 'name' => '', 'cat' => '', 'loc' => '', 'h1' => '' ];
	if ( '' === $ctx['name'] ) { $ctx['name'] = $ctx['h1'] ?: ''; if ( '' === $ctx['name'] && preg_match( '#<title[^>]*>(.*?)</title>#is', $html, $x ) ) { $ctx['name'] = trim( preg_split( '/\s[\|\x{2013}\x{2014}-]\s/u', rr_text( $x[1] ) )[0] ); } }
	$first = true; $count = 0; $changed = false;
	for ( $i = 0; $i < count( $seg ); $i += 3 ) {
		$seg[ $i ] = preg_replace_callback( '#<img\b[^>]*>#i', function ( $m ) use ( &$first, &$count, &$changed, $ctx, $seg, $i ) {
			$tag = $m[0]; $new = $tag;
			$hasAlt = (bool) preg_match( '#\salt\s*=\s*("([^"]*)"|\'([^\']*)\')#i', $tag, $a ); $altv = $hasAlt ? trim( $a[2] !== '' ? $a[2] : ( $a[3] ?? '' ) ) : '';
			$src = preg_match( '#\ssrc\s*=\s*["\']([^"\']+)#i', $tag, $s ) ? html_entity_decode( $s[1] ) : ''; if ( ( '' === $src || 0 === strpos( $src, 'data:' ) ) && preg_match( '#\s(?:data-src|data-lazy-src)\s*=\s*["\']([^"\']+)#i', $tag, $s ) && 0 !== strpos( $s[1], 'data:' ) ) { $src = html_entity_decode( $s[1] ); }
			if ( '' === $src || 0 === strpos( $src, 'data:' ) ) { return $tag; }
			$w = preg_match( '#\swidth\s*=\s*["\']?(\d+)#i', $tag, $x ) ? (int) $x[1] : 0; $h = preg_match( '#\sheight\s*=\s*["\']?(\d+)#i', $tag, $y ) ? (int) $y[1] : 0;
			$deco = preg_match( '#(awpwa=|favicon|emoji|spinner|pixel|1x1|gravatar|/icon|icon-|-icon|sprite|blank\.gif|logo|brand|badge|avatar)#i', $src ) || preg_match( '#(role=["\']presentation|aria-hidden=["\']true)#i', $tag ) || ( $w && $w <= 64 ) || ( $h && $h <= 64 ) || preg_match( '#class=["\'][^"\']*(emoji|icon)#i', $tag );
			/* alt text: only fill EMPTY alt on real content images */
			if ( '' === $altv && ! $deco ) {
				$nm = $ctx['name'];
				$after = substr( $seg[ $i ], strpos( $seg[ $i ], $tag ) + strlen( $tag ), 900 ); $stop = stripos( $after, '</a>' ); if ( false !== $stop ) { $after = substr( $after, 0, $stop ); }
				if ( preg_match( '#<(strong|h2|h3|h4|b)\b[^>]*>(.*?)</\1>#is', $after, $c ) && '' !== rr_text( $c[2] ) ) { $nm = rr_text( $c[2] ); $card = true; }
				if ( '' !== $nm ) {
					$alt = $nm; if ( empty( $card ) ) { if ( $ctx['cat'] && false === stripos( $nm, $ctx['cat'] ) ) { $alt .= ' – ' . $ctx['cat']; } if ( $ctx['loc'] && false === stripos( $nm, $ctx['loc'] ) ) { $alt .= ' in ' . $ctx['loc']; }  }
					$alt = mb_substr( $alt, 0, 125 );
					if ( $hasAlt ) { $new = preg_replace( '#\salt\s*=\s*("[^"]*"|\'[^\']*\')#i', ' alt="' . esc_attr( $alt ) . '"', $new, 1 ); } else { $new = preg_replace( '#\s*/?>$#', ' alt="' . esc_attr( $alt ) . '"$0', $new, 1 ); }
				}
			} elseif ( ! $hasAlt && $deco ) { $new = preg_replace( '#\s*/?>$#', ' alt=""$0', $new, 1 ); }
			/* lazy loading: everything except the first content image (likely the main picture) */
			if ( ! $deco ) {
				if ( $first ) { $first = false; }
				elseif ( ! preg_match( '#\sloading\s*=#i', $new ) && ! preg_match( '#fetchpriority\s*=\s*["\']high#i', $new ) ) { $new = preg_replace( '#\s*/?>$#', ' loading="lazy"$0', $new, 1 ); }
				if ( ! preg_match( '#\sdecoding\s*=#i', $new ) ) { $new = preg_replace( '#\s*/?>$#', ' decoding="async"$0', $new, 1 ); }
				/* width/height only where it cannot distort the layout: WordPress upload images or inline height:auto */
				if ( ( ! $w || ! $h ) && ( preg_match( '#wp-image-\d+#', $new ) || preg_match( '#height\s*:\s*auto#i', $new ) ) ) { $d = rr_dims( $src ); if ( $d && ! $w && ! $h ) { $new = preg_replace( '#\s*/?>$#', ' width="' . $d[0] . '" height="' . $d[1] . '"$0', $new, 1 ); } }
			}
			if ( $new !== $tag ) { $changed = true; }
			return $new;
		}, $seg[ $i ] );
		if ( null === $seg[ $i ] ) { return $html; }
	}
	return $changed ? implode( '', $seg ) : $html;
}

/* image sitemap line in the generated robots.txt (only when the file exists for this site). Undo: delete this plugin. */
add_filter( 'robots_txt', function ( $out, $public ) {
	if ( ! $public || rr_off() ) { return $out; }
	$f = rtrim( ABSPATH, '/' ) . '/sitemap-images.xml';
	if ( ! is_file( $f ) ) { return $out; }
	$line = 'Sitemap: ' . home_url( '/sitemap-images.xml' );
	if ( false !== strpos( $out, $line ) ) { return $out; }
	return rtrim( $out ) . "\n" . $line . "\n";
}, 9999, 2 );
