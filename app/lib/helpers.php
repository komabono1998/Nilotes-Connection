<?php
function e( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}
function url( $path = '' ) {
	return BASE . '/' . ltrim( $path, '/' );
}
function full_url( $path = '' ) {
	$root = setting( 'site_url' );
	if ( ! $root ) {
		$host = preg_replace( '/[^A-Za-z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost' );
		$root = ( empty( $_SERVER['HTTPS'] ) ? 'http://' : 'https://' ) . $host . BASE;
	}
	return rtrim( $root, '/' ) . '/' . ltrim( $path, '/' );
}
function asset( $f ) {
	return url( 'assets/' . $f ) . '?v=' . filemtime( ROOT . '/assets/' . $f );
}
function go( $path ) {
	header( 'Location: ' . ( 0 === strpos( $path, BASE . '/' ) ? $path : url( $path ) ), true, 303 );
	exit;
}
function get( $k, $d = '' ) {
	return isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? trim( $_GET[ $k ] ) : $d;
}
/** One line of text from a form. */
function post( $k, $d = '' ) {
	return isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? clean_line( $_POST[ $k ] ) : $d;
}
function clean_line( $s ) {
	return trim( preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', mb_scrub( (string) $s ) ) );
}
function clean_text( $s ) {
	return trim( preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace( "\r\n", "\n", mb_scrub( (string) $s ) ) ) );
}
function is_post() {
	return 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
}

/* Every form carries a token, so another website cannot submit it for someone. */
function csrf() {
	start_session();
	if ( empty( $_SESSION['csrf'] ) ) {
		$_SESSION['csrf'] = bin2hex( random_bytes( 20 ) );
	}
	return $_SESSION['csrf'];
}
function csrf_ok() {
	start_session();
	return ! empty( $_SESSION['csrf'] ) && hash_equals( $_SESSION['csrf'], (string) ( $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '' ) );
}
function form_open( $action, $class = '', $files = false ) {
	return '<form method="post" action="' . e( $action ) . '" class="' . e( $class ) . '"' . ( $files ? ' enctype="multipart/form-data"' : '' ) . '><input type="hidden" name="csrf" value="' . csrf() . '">';
}
function trap() {
	return '<p class="trap" aria-hidden="true"><label>Leave this empty <input name="website" tabindex="-1" autocomplete="off"></label></p>';
}

/** A message shown once, beside the form it belongs to. */
function flash( $form, $text, $ok = false ) {
	start_session();
	$_SESSION['flash'][ $form ] = array( $text, $ok );
}
function show_flash( $form ) {
	start_session();
	if ( isset( $_SESSION['flash'][ $form ] ) ) {
		list( $text, $ok ) = $_SESSION['flash'][ $form ];
		unset( $_SESSION['flash'][ $form ] );
		echo '<p class="msg msg--' . ( $ok ? 'ok' : 'error' ) . '" role="' . ( $ok ? 'status' : 'alert' ) . '">' . e( $text ) . '</p>';
	}
}

/** Allow $max tries in $minutes from one address. */
function throttle( $what, $max, $minutes = 10 ) {
	$name = sha1( $what . '|' . ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	q( 'DELETE FROM throttle WHERE created < ?', array( date( 'Y-m-d H:i:s', time() - 3600 ) ) );
	if ( (int) val( 'SELECT COUNT(*) FROM throttle WHERE name=? AND created > ?', array( $name, date( 'Y-m-d H:i:s', time() - $minutes * 60 ) ) ) >= $max ) {
		return false;
	}
	insert( 'throttle', array( 'name' => $name, 'created' => now() ) );
	return true;
}

function setting( $k, $d = '' ) {
	static $all = null;
	if ( null === $all || null === $k ) {
		$all = array();
		foreach ( rows( 'SELECT * FROM settings' ) as $r ) {
			$all[ $r['name'] ] = json_decode( $r['value'], true );
		}
	}
	if ( isset( $GLOBALS['draft'][ '#' . $k ] ) ) {
		return '' === $GLOBALS['draft'][ '#' . $k ] || array() === $GLOBALS['draft'][ '#' . $k ] ? $d : $GLOBALS['draft'][ '#' . $k ];
	}
	return null !== $k && isset( $all[ $k ] ) && '' !== $all[ $k ] && array() !== $all[ $k ] ? $all[ $k ] : $d;
}
function save_setting( $k, $v ) {
	q( 'REPLACE INTO settings (name, value) VALUES (?, ?)', array( $k, json_encode( $v, JSON_UNESCAPED_UNICODE ) ) );
	setting( null );
}

function money( $n ) {
	return (int) $n > 0 ? t( 'UGX %s', number_format( (int) $n ) ) : t( 'Free' );
}
function code( $len ) {
	$abc = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
	$c   = '';
	while ( strlen( $c ) < $len ) {
		$c .= $abc[ random_int( 0, 30 ) ];
	}
	return $c;
}
function slugify( $s ) {
	$s = strtr( mb_strtolower( $s ), array( 'ŋ' => 'ng', 'ɔ' => 'o', 'ɛ' => 'e', 'ö' => 'o', 'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ü' => 'u', 'é' => 'e', 'è' => 'e', '’' => '', "'" => '' ) );
	$s = trim( preg_replace( '/[^a-z0-9]+/', '-', $s ), '-' );
	return $s ? substr( $s, 0, 120 ) : 'item-' . strtolower( code( 5 ) );
}

/** **bold** and [words](link) in one line of staff text. */
function inline( $t ) {
	$t = preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', e( $t ) );
	return preg_replace_callback( '~\[([^\]]+)\]\((https?://[^\s)]+|mailto:[^\s)]+|/[^\s)]*)\)~', function ( $m ) {
		return '<a href="' . ( '/' === $m[2][0] ? url( $m[2] ) : $m[2] ) . '">' . $m[1] . '</a>';
	}, $t );
}
/** Staff text to safe HTML: blank line = paragraph, ## heading, - list, **bold**, [words](link). */
function text( $s ) {
	$out    = '';
	$inline = 'inline';
	foreach ( preg_split( '/\n\s*\n/', trim( (string) $s ) ) as $b ) {
		$b = trim( $b );
		if ( '' === $b ) {
			continue;
		}
		if ( 0 === strpos( $b, '## ' ) ) {
			$out .= '<h2>' . $inline( substr( $b, 3 ) ) . '</h2>';
		} elseif ( preg_match( '/^- /', $b ) ) {
			$out .= '<ul>';
			foreach ( explode( "\n", $b ) as $l ) {
				$out .= '<li>' . $inline( ltrim( $l, '- ' ) ) . '</li>';
			}
			$out .= '</ul>';
		} else {
			$out .= '<p>' . nl2br( $inline( $b ) ) . '</p>';
		}
	}
	return $out;
}

function view( $name, $vars = array(), $status = 200 ) {
	http_response_code( $status );
	extract( $vars, EXTR_SKIP );
	ob_start();
	require ROOT . '/app/views/' . $name . '.php';
	$content = ob_get_clean();
	$title   = $title ?? '';
	$desc    = $desc ?? '';
	$private = $private ?? false;
	require ROOT . '/app/views/layout.php';
}
function not_found() {
	view( '404', array(), 404 );
	exit;
}
function csv( $name, $list ) {
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . slugify( $name ) . '.csv"' );
	$o = fopen( 'php://output', 'w' );
	fwrite( $o, "\xEF\xBB\xBF" );
	foreach ( $list as $r ) {
		// Text that a spreadsheet would run as a formula is made harmless.
		fputcsv( $o, array_map( function ( $v ) {
			return preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : $v;
		}, $r ), ',', '"', '\\' );
	}
	exit;
}
