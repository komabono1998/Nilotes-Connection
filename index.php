<?php
/** Every public address starts here. */
require __DIR__ . '/app/boot.php';

if ( ! config() ) {
	header( 'Location: ' . BASE . '/setup.php' );
	exit;
}
header( 'X-Content-Type-Options: nosniff' );
header( 'X-Frame-Options: SAMEORIGIN' );
header( 'Referrer-Policy: strict-origin-when-cross-origin' );
header( "Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; media-src 'self' https:; frame-src 'self' https://www.youtube-nocookie.com https://player.vimeo.com; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'" );
set_exception_handler( function ( $x ) {
	error_log( (string) $x );
	http_response_code( 503 );
	$db = $x instanceof PDOException && ( false !== strpos( $x->getMessage(), '[2002]' ) || false !== strpos( $x->getMessage(), '[1049]' ) );
	exit( '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Nilotes Connection</title><body style="font:18px/1.6 sans-serif;max-width:32em;margin:12vh auto;padding:0 24px;background:#fff;color:#24130C"><h1>The website is resting</h1><p>' . ( $db && is_local() ? 'The database is not answering. Start MySQL in the XAMPP Control Panel, then reload this page.' : 'Something went wrong on our side. Please try again in a few minutes.' ) . '</p>' );
} );

run_updates();
start_session();
$parts = explode( '/', path() );
$a     = $parts[0];
$b     = $parts[1] ?? '';

if ( 'admin' === $a ) {
	require ROOT . '/app/admin/index.php';
	exit;
}
// A member of staff looking at wording they have not saved yet.
if ( get( 'preview' ) && can( 'pages' ) && ! empty( $_SESSION['draft'] ) ) {
	$GLOBALS['draft']      = $_SESSION['draft']['map'];
	$GLOBALS['draft_page'] = $_SESSION['draft']['page'];
	header( 'Cache-Control: no-store' );
}
if ( setting( 'closed' ) && ! user() && ! in_array( $a, array( 'order', 'ticket' ), true ) ) {
	http_response_code( 503 );
	header( 'Retry-After: 86400' );
	header( 'Cache-Control: no-store' );
	require ROOT . '/app/views/closed.php';
	exit;
}
if ( is_post() ) {
	require ROOT . '/app/actions.php';
	exit;
}

// The visitor counter works after the page is sent, and can never break a page.
register_shutdown_function( function () {
	try {
		count_visit();
	} catch ( Throwable $x ) {
		error_log( 'Visitor counter: ' . $x->getMessage() );
	}
} );

/** Show one item if the public, or this member of staff, may see it. */
$show = function ( $type, $view ) use ( &$b ) {
	$c = item_by_slug( $type, $b );
	if ( ! $c || ( ! is_public( $c ) && ! can_edit( $c ) ) ) {
		not_found();
	}
	view( $view, array( 'c' => $c, 'private' => ! is_public( $c ) ) );
};
if ( count( $parts ) > 2 && 'order' !== $a ) {
	not_found();
}
$lists = array( 'the-people' => array( 'people', 'community', 'community' ), 'stories-media' => array( 'media', 'production', 'production' ), 'articles' => array( 'articles', 'article', 'reading' ), 'experiences' => array( 'events', 'event', 'event' ), 'books' => array( 'books', 'book', 'book' ), 'shop' => array( 'shop', 'product', 'product' ) );
if ( isset( $lists[ $a ] ) ) {
	$b ? $show( $lists[ $a ][1], $lists[ $a ][2] ) : view( $lists[ $a ][0] );
	exit;
}
switch ( $a ) {
	case '':
		view( 'home' );
		break;
	case 'our-story':
		view( 'story' );
		break;
	case 'partners':
		view( 'partners' );
		break;
	case 'stories':
		$show( 'episode', 'reading' );
		break;
	case 'people':
		$show( 'person', 'person' );
		break;
	case 'festival':
		$b ? $show( 'edition', 'festival' ) : view( 'festival', array( 'c' => current_edition() ) );
		break;
	case 'search':
		$found = array();
		$words = array_slice( array_filter( explode( ' ', get( 'q' ) ) ), 0, 6 );
		if ( $words ) {
			$sql  = "SELECT * FROM content WHERE status='published' AND type NOT IN ('partner','archive')";
			$args = array();
			foreach ( $words as $w ) {
				// Profile text that is still waiting for approval is not searched, so it cannot leak.
				$sql .= " AND (title LIKE ? OR excerpt LIKE ? OR (type <> 'community' AND body LIKE ?) OR JSON_UNQUOTE(JSON_EXTRACT(data,'$.language')) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(data,'$.self_name')) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(data,'$.author')) LIKE ?)";
				$args = array_merge( $args, array_fill( 0, 6, '%' . addcslashes( $w, '%_\\' ) . '%' ) );
			}
			$found = array_filter( array_map( 'unpack_item', rows( $sql . ' ORDER BY title LIMIT 60', $args ) ), 'is_public' );
		}
		view( 'search', array( 'found' => $found ) );
		break;
	case 'basket':
		view( 'basket' );
		break;
	case 'checkout':
		$lines = basket_lines();
		if ( ! $lines ) {
			go( 'basket/' );
		}
		view( 'checkout', array( 'lines' => $lines, 'code' => get( 'code' ), 'who' => $_SESSION['who'] ?? array() ) );
		break;
	case 'order':
		release_expired();
		$o = $b ? row( 'SELECT * FROM orders WHERE token=?', array( $b ) ) : null;
		if ( ! $o ) {
			not_found();
		}
		if ( 'download' === ( $parts[2] ?? '' ) ) {
			$i = row( "SELECT * FROM order_items WHERE id=? AND order_id=? AND type='book' AND refunded < qty", array( (int) ( $parts[3] ?? 0 ), $o['id'] ) );
			$m = $i && 'paid' === $o['status'] ? media( f( item( $i['content_id'] ), 'ebook', 0 ) ) : null;
			if ( ! $m || ! is_file( STORE . '/files/' . $m['file'] ) ) {
				not_found();
			}
			header( 'Content-Type: ' . $m['mime'] );
			header( 'Content-Disposition: attachment; filename="' . slugify( $m['title'] ) . '.' . pathinfo( $m['file'], PATHINFO_EXTENSION ) . '"' );
			header( 'Content-Length: ' . filesize( STORE . '/files/' . $m['file'] ) );
			readfile( STORE . '/files/' . $m['file'] );
			exit;
		}
		header( 'Cache-Control: no-store' );
		view( 'order', array( 'o' => $o ) );
		break;
	case 'ticket':
		$t = $b ? row( 'SELECT * FROM tickets WHERE code=?', array( strtoupper( $b ) ) ) : null;
		if ( ! $t ) {
			not_found();
		}
		header( 'Cache-Control: no-store' );
		view( 'ticket', array( 't' => $t ) );
		break;
	default:
		$b = $a;
		$show( 'page', 'reading' );
}
