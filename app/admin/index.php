<?php
/** The staff area. Every page here checks who is signed in and what they may do. */
header( 'Cache-Control: no-store' );
header( 'X-Robots-Tag: noindex' );
start_session();
require __DIR__ . '/_ui.php';
$p1 = $parts[1] ?? '';
$p2 = $parts[2] ?? '';
$p3 = $parts[3] ?? '';

function page( $name, $vars = array() ) {
	extract( $vars, EXTR_SKIP );
	ob_start();
	require __DIR__ . '/' . $name . '.php';
	$content = ob_get_clean();
	require __DIR__ . '/layout.php';
	exit;
}
function deny() {
	http_response_code( 403 );
	$GLOBALS['no_pin'] = 1;
	page( 'message', array( 'title' => 'Not available to you', 'words' => 'Your role does not include this page. Ask an administrator if you need it.' ) );
}
function need( $what ) {
	if ( ! can( $what ) ) {
		deny();
	}
}
function pill( $state, $label ) {
	return '<span class="pill pill--' . e( $state ) . '">' . e( $label ) . '</span>';
}
function day( $d, $time = true ) {
	return $d ? date( $time ? 'j M Y, g:i a' : 'j M Y', strtotime( $d ) ) : '';
}

/* ---- Signing in ---- */
if ( in_array( $p1, array( 'login', 'code' ), true ) ) {
	if ( user() ) {
		go( 'admin/' );
	}
	if ( 'code' === $p1 && empty( $_SESSION['half'] ) ) {
		go( 'admin/login' );
	}
	if ( is_post() ) {
		if ( ! csrf_ok() ) {
			flash( 'login', 'The page had been open too long. Please try again.' );
		} elseif ( ! throttle( 'login', 10, 15 ) ) {
			flash( 'login', 'Too many attempts. Wait 15 minutes and try again.' );
		} elseif ( 'code' === $p1 ) {
			$u = row( 'SELECT * FROM users WHERE id=? AND active=1', array( $_SESSION['half'] ) );
			if ( $u && totp_ok( $u['totp'], post( 'code' ) ) ) {
				sign_in( $u );
				go( 'admin/' );
			}
			flash( 'login', 'That code is not right. Use the newest one in your app.' );
		} else {
			$u  = row( 'SELECT * FROM users WHERE email=? AND active=1', array( mb_strtolower( post( 'email' ) ) ) );
			$pw = is_string( $_POST['password'] ?? null ) ? $_POST['password'] : '';
			// Check a password either way, so the answer takes the same time for unknown addresses.
			$ok = password_verify( $pw, $u['password'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG' );
			if ( $u && $ok ) {
				if ( $u['totp'] ) {
					session_regenerate_id( true );
					$_SESSION['half'] = (int) $u['id'];
					go( 'admin/code' );
				}
				sign_in( $u );
				go( 'admin/' );
			}
			flash( 'login', 'That email and password do not match.' );
		}
		go( 'admin/' . $p1 );
	}
	page( 'login', array( 'title' => 'Staff sign-in', 'step' => $p1 ) );
}
if ( ! user() ) {
	if ( 'scan' === $p1 && 'check' === $p2 ) {
		http_response_code( 401 );
		exit;
	}
	go( 'admin/login' );
}
if ( is_post() && ! csrf_ok() ) {
	http_response_code( 400 );
	page( 'message', array( 'title' => 'Please try again', 'words' => 'The page had been open too long, so nothing was saved. Go back, copy anything you wrote, reload the page and try again.' ) );
}

switch ( $p1 ) {
	case '':
		page( 'overview', array( 'title' => 'Dashboard' ) );
	case 'area':
		$tree = nav_tree();
		if ( ! isset( $tree[ $p2 ] ) ) {
			deny();
		}
		page( 'area', array( 'title' => $tree[ $p2 ][0], 'area' => $tree[ $p2 ], 'key' => $p2 ) );
	case 'visitors':
		need( 'pages' );
		page( 'visitors', array( 'title' => 'Visitors', 'days' => in_array( (int) get( 'days' ), array( 7, 90 ), true ) ? (int) get( 'days' ) : 30 ) );
	case 'find':
		require __DIR__ . '/find.php';
		exit;
	case 'pins':
		$to = post( 'to' );
		if ( is_post() && preg_match( '~^[a-z][\w\-/]*$~', $to ) && strlen( $to ) < 120 && post( 'label' ) ) {
			$now  = pins();
			$left = array_values( array_filter( $now, function ( $x ) use ( $to ) { return $x[0] !== $to; } ) );
			$on   = count( $left ) === count( $now );
			if ( $on && count( $left ) >= 12 ) {
				http_response_code( 409 );
				exit( 'Twelve quick links is the most. Remove one first.' );
			}
			save_setting( 'pins_' . user()['id'], $on ? array_merge( $left, array( array( $to, mb_substr( post( 'label' ), 0, 60 ) ) ) ) : $left );
			exit( $on ? 'on' : 'off' );
		}
		http_response_code( 400 );
		exit;
	case 'logout':
		if ( is_post() ) {
			$_SESSION = array();
			session_destroy();
		}
		go( 'admin/login' );
	case 'samples':
		need( 'settings' );
		if ( is_post() ) {
			q( "UPDATE offers SET active=0 WHERE content_id IN (SELECT id FROM content WHERE sample=1)" );
			q( "UPDATE content SET status='draft', sample=0, slug=CONCAT(slug,'-old-',id) WHERE sample=1 AND id IN (SELECT content_id FROM order_items)" );
			q( 'DELETE FROM content WHERE sample=1' );
			flash( 'top', 'The samples are gone. Any that you had test bookings for are kept as drafts.', true );
		}
		go( 'admin/' );
	case 'list':
	case 'edit':
		require __DIR__ . '/content.php';
		break;
	case 'pages':
		require __DIR__ . '/pages.php';
		break;
	case 'labels':
		need( 'pages' );
		page( 'labels', array( 'title' => 'Buttons and small words' ) );
	case 'media':
		require __DIR__ . '/media.php';
		break;
	case 'orders':
	case 'bookings':
	case 'scan':
	case 'discounts':
		require __DIR__ . '/sales.php';
		break;
	default:
		require __DIR__ . '/office.php';
}
$GLOBALS['no_pin'] = 1;
page( 'message', array( 'title' => 'Page not found', 'words' => 'Choose a page from the menu.' ) );
