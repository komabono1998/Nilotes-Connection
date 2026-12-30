<?php
/**
 * Counts visits without cookies, outside services or stored addresses.
 *
 * One person on one day is one visit. To tell people apart within a day, the site keeps a scrambled mark made with a
 * secret that changes every day. Marks and secret are thrown away on the first visit of the next day; only totals stay.
 *
 * visits: day, kind, name, n. Kinds: visit, view (totals), page, from, device, seen (today's marks).
 */
function visits_table() {
	if ( preg_match( '/CREATE TABLE IF NOT EXISTS visits .*$/m', file_get_contents( ROOT . '/app/schema.sql' ), $m ) ) {
		db()->exec( rtrim( $m[0], "; \r\n" ) );
	}
}
/** Runs the work, making the table first on a site that was set up before the counter existed. */
function with_visits( $do ) {
	try {
		return $do();
	} catch ( PDOException $x ) {
		if ( '42S02' !== $x->getCode() ) {
			throw $x;
		}
		visits_table();
		return $do();
	}
}
function visit_add( $day, $kind, $name = '' ) {
	q( 'INSERT INTO visits (day, kind, name, n) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE n=n+1', array( $day, $kind, mb_substr( $name, 0, 150 ) ) );
}
/** Called once the page has been sent, so nobody waits for it. */
function count_visit() {
	$h     = function ( $k ) { return (string) ( $_SERVER[ $k ] ?? '' ); };
	$agent = $h( 'HTTP_USER_AGENT' );
	$path  = path();
	$first = strtok( $path, '/' );
	if ( 'GET' !== $h( 'REQUEST_METHOD' ) || 200 !== http_response_code() || user() || setting( 'visits_off' )
		|| ! in_array( $h( 'HTTP_SEC_FETCH_DEST' ), array( '', 'document' ), true ) || false !== stripos( $h( 'HTTP_SEC_PURPOSE' ) . $h( 'HTTP_PURPOSE' ), 'prefetch' )
		|| '1' === $h( 'HTTP_DNT' ) || '1' === $h( 'HTTP_SEC_GPC' ) // They have asked not to be counted.
		|| strlen( $agent ) < 20 || preg_match( '~(?<!cu)bot|crawl|spider|slurp|preview|externalhit|whatsapp/|curl|wget|python|https?:|headless|lighthouse|monitor|okhttp|java/|scrapy~i', $agent ) ) {
		return;
	}
	if ( in_array( $first, array( 'order', 'ticket' ), true ) ) {
		if ( substr_count( $path, '/' ) > 1 ) {
			return; // A download.
		}
		$path = $first; // Never keep the private part of these addresses.
	}
	if ( session_status() === PHP_SESSION_ACTIVE ) {
		session_write_close();
	}
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}
	with_visits( function () use ( $h, $agent, $path ) {
		$day  = date( 'Y-m-d' );
		$salt = setting( 'visits_key', array() );
		if ( ( $salt[0] ?? '' ) !== $day ) {
			$salt = array( $day, bin2hex( random_bytes( 16 ) ) );
			save_setting( 'visits_key', $salt );
			q( "DELETE FROM visits WHERE kind='seen'" );
		}
		$new = 1 === q( "INSERT IGNORE INTO visits (day, kind, name, n) VALUES (?, 'seen', ?, 1)", array( $day, substr( hash_hmac( 'sha256', $h( 'REMOTE_ADDR' ) . '|' . $agent, $salt[1] ), 0, 40 ) ) )->rowCount();
		visit_add( $day, 'view' );
		visit_add( $day, 'page', mb_strtolower( $path ) );
		$from = visit_from( $h( 'HTTP_REFERER' ), $h( 'HTTP_HOST' ) );
		if ( $new ) {
			visit_add( $day, 'visit' );
			visit_add( $day, 'device', preg_match( '~ipad|tablet|android(?!.*mobile)~i', $agent ) ? 'Tablet' : ( preg_match( '~mobi|iphone|ipod~i', $agent ) ? 'Phone' : 'Computer' ) );
			$known = (int) val( "SELECT COUNT(*) FROM visits WHERE day=? AND kind='from'", array( $day ) ) < 200;
			visit_add( $day, 'from', $from ? ( $known ? $from : 'Other websites' ) : 'Opened directly' );
		}
	} );
}
/** The name of the website that led here, or nothing. Only the website, never the full address. */
function visit_from( $ref, $host ) {
	$r = strtolower( (string) parse_url( $ref, PHP_URL_HOST ) );
	if ( ! $r || preg_replace( '/:\d+$/', '', strtolower( $host ) ) === $r || ! preg_match( '/^[a-z0-9.\-]+$/', $r ) ) {
		return '';
	}
	foreach ( array( 'Google' => '(^|\.)google\.[a-z.]+$|googlequicksearchbox', 'Facebook' => '(^|\.)(facebook\.com|fb\.me|messenger\.com)$', 'Instagram' => '(^|\.)instagram\.com$', 'WhatsApp' => '(^|\.)(whatsapp\.com|wa\.me)$|com\.whatsapp', 'YouTube' => '(^|\.)(youtube\.com|youtu\.be)$', 'TikTok' => '(^|\.)tiktok\.com$', 'X (Twitter)' => '(^|\.)(twitter\.com|x\.com|t\.co)$', 'LinkedIn' => '(^|\.)(linkedin\.com|lnkd\.in)$', 'Bing' => '(^|\.)bing\.com$', 'DuckDuckGo' => '(^|\.)duckduckgo\.com$', 'Yahoo' => '(^|\.)yahoo\.com$' ) as $name => $is ) {
		if ( preg_match( '~' . $is . '~', $r ) ) {
			return $name;
		}
	}
	return preg_replace( '/^www\./', '', $r );
}
/** Total of one kind over a run of days: the last $from days, up to $to days ago. */
function visits_sum( $kind, $from, $to = 0 ) {
	return with_visits( function () use ( $kind, $from, $to ) {
		return in_days( "SELECT COALESCE(SUM(n),0) FROM visits WHERE kind='" . $kind . "' AND day>=? AND day<?", $from, $to );
	} );
}
/** name => number, largest first. */
function visits_top( $kind, $days, $n = 10 ) {
	return with_visits( function () use ( $kind, $days, $n ) {
		return array_column( rows( 'SELECT name, SUM(n) n FROM visits WHERE kind=? AND day>=? GROUP BY name ORDER BY n DESC, name LIMIT ' . (int) $n, array( $kind, date( 'Y-m-d', strtotime( '-' . ( $days - 1 ) . ' days' ) ) ) ), 'n', 'name' );
	} );
}
/** What a page is called, from its address. */
function visit_page( $path ) {
	$own = array( '' => 'Homepage', 'our-story' => 'Our Story', 'the-people' => 'The People', 'stories-media' => 'Stories & Media', 'articles' => 'Articles', 'experiences' => 'Experiences', 'festival' => 'Festival', 'books' => 'Books and library', 'shop' => 'Shop', 'partners' => 'Partners and contact', 'search' => 'Search', 'basket' => 'Basket', 'checkout' => 'Checkout', 'order' => 'Order confirmation', 'ticket' => 'A ticket' );
	if ( isset( $own[ $path ] ) ) {
		return $own[ $path ];
	}
	$p    = explode( '/', $path );
	$type = array( 'the-people' => 'community', 'stories-media' => 'production', 'articles' => 'article', 'experiences' => 'event', 'books' => 'book', 'shop' => 'product', 'stories' => 'episode', 'people' => 'person', 'festival' => 'edition' )[ $p[0] ] ?? 'page';
	$c    = item_by_slug( $type, $p[1] ?? $p[0] );
	return $c ? $c['title'] : $path;
}
