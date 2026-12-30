<?php
/** Staff sign-in, roles and permissions. */
function roles() {
	return array( 'admin' => 'Administrator', 'editor' => 'Editor', 'contributor' => 'Contributor', 'reviewer' => 'Community reviewer', 'events' => 'Events manager', 'shop' => 'Shop manager' );
}
function user() {
	static $u = false;
	if ( false === $u ) {
		$u = null;
		if ( isset( $_COOKIE['nilotes'] ) && config() ) {
			start_session();
			if ( ! empty( $_SESSION['user'] ) ) {
				$u = row( 'SELECT * FROM users WHERE id=? AND active=1', array( $_SESSION['user'] ) );
				// Changing a password signs out every other device.
				if ( ! $u || ( $_SESSION['pw'] ?? '' ) !== substr( sha1( $u['password'] ), 0, 12 ) ) {
					$u = null;
				} else {
					$u['communities'] = array_map( 'intval', json_decode( (string) $u['communities'], true ) ?: array() );
				}
			}
		}
	}
	return $u;
}
function sign_in( $u ) {
	start_session();
	session_regenerate_id( true );
	unset( $_SESSION['half'], $_SESSION['csrf'] );
	$_SESSION['user'] = (int) $u['id'];
	$_SESSION['pw']   = substr( sha1( $u['password'] ), 0, 12 );
	update( 'users', array( 'last_login' => now() ), $u['id'] );
}

/** Areas of the staff site: pages, settings, users, orders, bookings, scan, leads, media, consent. */
function can( $what ) {
	$u = user();
	if ( ! $u ) {
		return false;
	}
	$map = array(
		'admin'       => array( 'pages', 'settings', 'users', 'orders', 'bookings', 'scan', 'leads', 'media', 'consent', 'discounts' ),
		'editor'      => array( 'pages', 'leads', 'media', 'consent' ),
		'contributor' => array( 'media' ),
		'reviewer'    => array( 'consent' ),
		'events'      => array( 'bookings', 'scan', 'media', 'discounts' ),
		'shop'        => array( 'orders', 'media', 'discounts' ),
	);
	return in_array( $what, $map[ $u['role'] ] ?? array(), true );
}
/** What this person may do with a type: '' none, 'own' drafts only, 'review' their communities, 'all'. */
function type_access( $type ) {
	$u = user();
	if ( ! $u ) {
		return '';
	}
	switch ( $u['role'] ) {
		case 'admin':
			return 'all';
		case 'editor':
			return 'product' === $type ? '' : 'all';
		case 'contributor':
			return in_array( $type, array( 'product', 'page', 'partner' ), true ) ? '' : 'own';
		case 'reviewer':
			return in_array( $type, array( 'community', 'episode', 'archive' ), true ) ? 'review' : '';
		case 'events':
			return in_array( $type, array( 'event', 'edition' ), true ) ? 'all' : '';
		case 'shop':
			return in_array( $type, array( 'product', 'book' ), true ) ? 'all' : '';
	}
	return '';
}
function can_edit( $c ) {
	$a = type_access( $c['type'] );
	return 'all' === $a
		|| ( 'own' === $a && (int) $c['author'] === (int) user()['id'] && in_array( $c['status'], array( 'draft', 'pending' ), true ) )
		|| ( 'review' === $a && array_intersect( item_communities( $c ), user()['communities'] ) );
}
function can_decide( $c ) {
	return can( 'consent' ) && can_edit( $c );
}

/* Two-step sign-in with any authenticator app */
function totp_at( $secret, $step ) {
	$h = hash_hmac( 'sha1', pack( 'J', $step ), base32( $secret ), true );
	$o = ord( $h[19] ) & 15;
	return str_pad( (string) ( ( unpack( 'N', substr( $h, $o, 4 ) )[1] & 0x7fffffff ) % 1000000 ), 6, '0', STR_PAD_LEFT );
}
function base32( $s ) {
	$bits = '';
	foreach ( str_split( $s ) as $c ) {
		$bits .= str_pad( decbin( strpos( 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $c ) ), 5, '0', STR_PAD_LEFT );
	}
	return implode( '', array_map( function ( $b ) {
		return 8 === strlen( $b ) ? chr( bindec( $b ) ) : '';
	}, str_split( $bits, 8 ) ) );
}
function totp_ok( $secret, $code ) {
	$code = preg_replace( '/\D/', '', $code );
	foreach ( array( 0, -1, 1 ) as $d ) {
		if ( 6 === strlen( $code ) && hash_equals( totp_at( $secret, (int) floor( time() / 30 ) + $d ), $code ) ) {
			return true;
		}
	}
	return false;
}
function totp_secret() {
	$s = '';
	for ( $i = 0; $i < 32; $i++ ) {
		$s .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[ random_int( 0, 31 ) ];
	}
	return $s;
}
