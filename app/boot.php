<?php
/** Loads settings, the database and every shared function. */
declare( strict_types=0 );
define( 'ROOT', dirname( __DIR__ ) );
define( 'STORE', ROOT . '/storage' );
date_default_timezone_set( 'Africa/Kampala' );
mb_internal_encoding( 'UTF-8' );
error_reporting( E_ALL );
ini_set( 'display_errors', '0' );
ini_set( 'log_errors', '1' );
ini_set( 'error_log', STORE . '/errors.log' );

$base = rtrim( str_replace( '\\', '/', dirname( $_SERVER['SCRIPT_NAME'] ?? '/' ) ), '/' );
define( 'BASE', $base );

require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/labels.php';
require __DIR__ . '/lib/fields.php';
require __DIR__ . '/lib/content.php';
require __DIR__ . '/lib/updates.php';
require __DIR__ . '/lib/pages.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/shop.php';
require __DIR__ . '/lib/tickets.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/visits.php';
require __DIR__ . '/lib/draw.php';
require __DIR__ . '/lib/parts.php';
require __DIR__ . '/lib/photos.php';

function config( $key = null ) {
	static $c = null;
	if ( isset( $GLOBALS['fresh'] ) ) {
		$c = $GLOBALS['fresh']; // Set by setup.php in the moment the settings file is written.
	}
	if ( null === $c ) {
		$c = is_file( STORE . '/config.php' ) ? require STORE . '/config.php' : array();
	}
	return null === $key ? $c : ( $c[ $key ] ?? null );
}
/** True only on the computer the site is developed on. */
function is_local() {
	$host = strtolower( preg_replace( '/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '' ) );
	return 'local' === config( 'mode' ) && in_array( $host, array( 'localhost', '127.0.0.1' ), true ) && in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true );
}
function start_session() {
	if ( PHP_SESSION_ACTIVE === session_status() ) {
		return;
	}
	session_name( 'nilotes' );
	session_set_cookie_params( array( 'path' => BASE . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => ! empty( $_SERVER['HTTPS'] ) ) );
	ini_set( 'session.use_strict_mode', '1' );
	session_start();
}
