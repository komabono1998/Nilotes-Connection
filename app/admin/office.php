<?php
/** Enquiries, staff, settings, outbox, backup and my account. */
require_once __DIR__ . '/_field.php';
require_once __DIR__ . '/_page.php';
$me = user();

if ( 'leads' === $p1 ) {
	need( 'leads' );
	$kinds = lead_kinds();
	$k     = isset( $kinds[ get( 'kind' ) ] ) ? get( 'kind' ) : '';
	$list  = rows( 'SELECT l.*, c.title FROM leads l LEFT JOIN content c ON c.id=l.about' . ( $k ? ' WHERE l.kind=?' : '' ) . ' ORDER BY (l.kind=\'partner\' AND l.done=0) DESC, l.created DESC, l.id DESC LIMIT 2000', $k ? array( $k ) : array() );
	if ( 'csv' === $p2 ) {
		csv( 'sign-ups', array_merge( array( array( 'Date agreed', 'Kind', 'Name', 'Email', 'Organisation', 'Interest', 'About', 'Message' ) ), array_map( function ( $l ) {
			return array( $l['created'], $l['kind'], $l['name'], $l['email'], $l['org'], $l['interest'], $l['title'], $l['message'] );
		}, $list ) ) );
	}
	if ( is_post() ) {
		$do = post( 'do' );
		'delete' === $do ? q( 'DELETE FROM leads WHERE id=?', array( (int) post( 'id' ) ) ) : q( 'UPDATE leads SET done=1-done WHERE id=?', array( (int) post( 'id' ) ) );
		go( 'admin/leads' . ( $k ? '?kind=' . $k : '' ) );
	}
	page( 'leads', array( 'title' => 'Enquiries & sign-ups', 'list' => $list, 'kinds' => $kinds, 'k' => $k ) );
}

if ( 'me' === $p1 ) {
	if ( is_post() ) {
		$u  = row( 'SELECT * FROM users WHERE id=?', array( $me['id'] ) );
		$pw = is_string( $_POST['now'] ?? null ) ? $_POST['now'] : '';
		if ( ! throttle( 'me', 10 ) || ! password_verify( $pw, $u['password'] ) ) {
			flash( 'top', 'Your current password is not right, so nothing was changed.' );
		} elseif ( 'password' === post( 'do' ) ) {
			$n = is_string( $_POST['new'] ?? null ) ? $_POST['new'] : '';
			if ( strlen( $n ) < 10 ) {
				flash( 'top', 'Choose a password of at least 10 characters.' );
			} else {
				update( 'users', array( 'password' => password_hash( $n, PASSWORD_DEFAULT ) ), $me['id'] );
				sign_in( row( 'SELECT * FROM users WHERE id=?', array( $me['id'] ) ) );
				flash( 'top', 'Password changed. Other devices have been signed out.', true );
			}
		} elseif ( 'on' === post( 'do' ) ) {
			if ( ! empty( $_SESSION['totp'] ) && totp_ok( $_SESSION['totp'], post( 'code' ) ) ) {
				update( 'users', array( 'totp' => $_SESSION['totp'] ), $me['id'] );
				unset( $_SESSION['totp'] );
				flash( 'top', 'Two-step sign-in is on.', true );
			} else {
				flash( 'top', 'That code is not right. Use the newest one in your app.' );
			}
		} elseif ( 'off' === post( 'do' ) ) {
			update( 'users', array( 'totp' => '' ), $me['id'] );
			flash( 'top', 'Two-step sign-in is off.', true );
		}
		go( 'admin/me' );
	}
	if ( ! $me['totp'] && empty( $_SESSION['totp'] ) ) {
		$_SESSION['totp'] = totp_secret();
	}
	page( 'me', array( 'title' => 'My account', 'me' => $me ) );
}

need( 'settings' );
if ( 'settings' === $p1 ) {
	if ( is_post() ) {
		$in = is_array( $_POST['f'] ?? null ) ? $_POST['f'] : array();
		foreach ( settings_groups() as $g ) {
			foreach ( $g as $k => $f ) {
				$v = $in[ $k ] ?? '';
				$v = 'rows' === $f[1] ? array_values( array_filter( array_map( function ( $r ) use ( $f ) {
					$o = array();
					foreach ( $f[2] as $c => $l ) {
						$o[ $c ] = is_string( $r[ $c ] ?? null ) ? clean_line( $r[ $c ] ) : '';
					}
					if ( isset( $o['price'] ) ) {
						$o['price'] = preg_replace( '/\D/', '', $o['price'] );
					}
					return implode( '', $o ) ? $o : null;
				}, (array) $v ) ) ) : ( 'textarea' === $f[1] ? clean_text( is_string( $v ) ? $v : '' ) : clean_line( is_string( $v ) ? $v : '' ) );
				if ( 'url' === $f[1] && $v && ! preg_match( '~^https?://[^\s<>"]+$~i', $v ) ) {
					$v = '';
				}
				if ( 'to' === $f[1] ) {
					$v = clean_to( $v );
				}
				save_setting( $k, $v );
			}
		}
		flash( 'top', 'Settings saved.', true );
		go( 'admin/settings' );
	}
	page( 'settings', array( 'title' => 'Site settings' ) );
}

if ( 'users' === $p1 ) {
	if ( ! $p2 ) {
		page( 'users', array( 'title' => 'Staff', 'list' => rows( 'SELECT * FROM users ORDER BY name' ) ) );
	}
	$new = 'new' === $p2;
	$u   = $new ? array( 'id' => 0, 'name' => '', 'email' => '', 'role' => 'contributor', 'communities' => '[]', 'active' => 1, 'totp' => '' ) : row( 'SELECT * FROM users WHERE id=?', array( (int) $p2 ) );
	if ( $u && is_post() ) {
		$pw   = is_string( $_POST['password'] ?? null ) ? $_POST['password'] : '';
		$self = (int) $u['id'] === (int) $me['id'];
		$save = array( 'name' => mb_substr( post( 'name' ), 0, 110 ), 'email' => mb_strtolower( post( 'email' ) ), 'role' => $self || ! isset( roles()[ post( 'role' ) ] ) ? $u['role'] : post( 'role' ), 'active' => $self || post( 'active' ) ? 1 : 0, 'communities' => json_encode( array_values( array_map( 'intval', (array) ( $_POST['communities'] ?? array() ) ) ) ) );
		if ( ! $save['name'] || ! filter_var( $save['email'], FILTER_VALIDATE_EMAIL ) ) {
			flash( 'top', 'Enter a name and a working email address.' );
		} elseif ( val( 'SELECT id FROM users WHERE email=? AND id<>?', array( $save['email'], $u['id'] ) ) ) {
			flash( 'top', 'Someone already signs in with that email.' );
		} elseif ( ( $new || $pw ) && strlen( $pw ) < 10 ) {
			flash( 'top', 'Choose a password of at least 10 characters.' );
		} else {
			$save += $pw ? array( 'password' => password_hash( $pw, PASSWORD_DEFAULT ) ) : array();
			$save += post( 'reset2' ) ? array( 'totp' => '' ) : array();
			$new ? insert( 'users', $save + array( 'created' => now() ) ) : update( 'users', $save, $u['id'] );
			if ( $self && $pw ) {
				sign_in( row( 'SELECT * FROM users WHERE id=?', array( $me['id'] ) ) );
			}
			flash( 'top', 'Saved.', true );
			go( 'admin/users' );
		}
		go( 'admin/users/' . $p2 );
	}
	if ( $u ) {
		page( 'user', array( 'title' => $new ? 'Add staff' : $u['name'], 'u' => $u, 'new' => $new, 'me' => $me ) );
	}
}

if ( 'outbox' === $p1 ) {
	if ( 'view' === $p3 ) {
		$m = row( 'SELECT * FROM outbox WHERE id=?', array( (int) $p2 ) );
		header( "Content-Security-Policy: default-src 'none'; img-src data:; style-src 'unsafe-inline'; frame-ancestors 'self'" );
		exit( '<!doctype html><meta charset="utf-8">' . ( $m['body'] ?? '' ) );
	}
	page( 'outbox', array( 'title' => 'Outbox', 'list' => rows( 'SELECT id, recipient, subject, sent, created FROM outbox ORDER BY id DESC LIMIT 200' ), 'open' => (int) $p2 ) );
}

if ( 'backup' === $p1 ) {
	if ( is_post() ) {
		set_time_limit( 300 );
		header( 'Content-Type: application/sql; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="nilotes-backup-' . date( 'Y-m-d-His' ) . '.sql"' );
		echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n";
		foreach ( array( 'users', 'content', 'media', 'offers', 'orders', 'order_items', 'tickets', 'discounts', 'leads', 'consent_log', 'outbox', 'settings', 'throttle', 'visits' ) as $t ) {
			'visits' === $t && visits_table();
			$make = row( "SHOW CREATE TABLE `$t`" );
			echo "\nDROP TABLE IF EXISTS `$t`;\n" . $make['Create Table'] . ";\n";
			$s = q( "SELECT * FROM `$t`" . ( 'visits' === $t ? " WHERE kind<>'seen'" : '' ) );
			while ( $r = $s->fetch() ) {
				echo "INSERT INTO `$t` VALUES (" . implode( ',', array_map( function ( $v ) {
					return null === $v ? 'NULL' : db()->quote( (string) $v );
				}, $r ) ) . ");\n";
			}
		}
		exit;
	}
	page( 'backup', array( 'title' => 'Backup' ) );
}
