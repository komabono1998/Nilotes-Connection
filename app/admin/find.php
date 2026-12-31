<?php
/** What "Find anything" searches. ?all=1 gives every screen; ?q= looks through content, orders, guests and enquiries. Only what this person may open. */
header( 'Content-Type: application/json' );
$out = array();
$add = function ( $to, $label, $sub, $icon ) use ( &$out ) { $out[] = array( 'to' => $to, 'label' => $label, 'sub' => $sub, 'icon' => icon( $icon, true ) ); };
if ( get( 'all' ) ) {
	$add( '', 'Dashboard', '', 'home' );
	foreach ( nav_tree() as $k => $a ) {
		$add( 'area/' . $k, $a[0], $a[2], $a[1] );
		foreach ( $a[3] as $l ) {
			$add( $l[0], $l[1], $a[0], $l[2] );
		}
	}
	foreach ( starts() as $x ) {
		$add( $x[0], $x[1], 'Start something new', 'plus' );
	}
	if ( can( 'pages' ) ) {
		foreach ( site_pages() as $k => $d ) {
			if ( ! in_array( $k, array( 'menu', 'look', 'words' ), true ) ) {
				$add( 'pages/' . $k, 'Edit: ' . $d[0], 'Page', 'page' );
			}
			foreach ( $d[2] as $s => $sec ) {
				if ( ! isset( $sec['see'] ) ) {
					$add( 'pages/' . $k . '#' . $s, $sec[0], 'On ' . $d[0], 'page' );
				}
			}
		}
	}
	if ( can( 'pages' ) ) {
		foreach ( label_groups() as $k => $g ) {
			$add( 'labels#' . $k, 'Small words: ' . $g[0], implode( ', ', $g[1] ), 'craft' );
		}
	}
	if ( can( 'settings' ) ) {
		foreach ( settings_groups() as $t => $g ) {
			$add( 'settings#' . slugify( $t ), 'Settings: ' . $t, implode( ', ', array_map( function ( $f ) { return $f[0]; }, $g ) ), 'cog' );
		}
	}
	$add( 'me', 'My account', 'Password and two-step sign-in', 'user' );
} else {
	$q = mb_substr( get( 'q' ), 0, 80 );
	if ( mb_strlen( $q ) > 1 ) {
		$like = '%' . addcslashes( $q, '%_\\' ) . '%';
		foreach ( array_slice( array_filter( array_map( 'unpack_item', rows( 'SELECT * FROM content WHERE title LIKE ? ORDER BY updated DESC LIMIT 40', array( $like ) ) ), 'can_edit' ), 0, 10 ) as $c ) {
			$add( 'edit/' . $c['type'] . '/' . $c['id'], $c['title'], types()[ $c['type'] ][0] . ', ' . lcfirst( status_words()[ $c['status'] ] ), type_signs()[ $c['type'] ] );
		}
		if ( can( 'orders' ) ) {
			foreach ( rows( 'SELECT id, name, total, created FROM orders WHERE name LIKE ? OR email LIKE ? OR id=? ORDER BY id DESC LIMIT 5', array( $like, $like, (int) preg_replace( '/^nc/i', '', $q ) ) ) as $o ) {
				$add( 'orders/' . $o['id'], 'Order NC' . $o['id'], $o['name'] . ', ' . money( $o['total'] ), 'receipt' );
			}
		}
		if ( can( 'bookings' ) ) {
			foreach ( rows( 'SELECT DISTINCT t.name, t.event_id, c.title FROM tickets t JOIN content c ON c.id=t.event_id WHERE t.name LIKE ? OR t.code LIKE ? LIMIT 5', array( $like, $like ) ) as $t ) {
				$add( 'bookings/' . $t['event_id'], $t['name'], 'Guest at ' . $t['title'], 'ticket' );
			}
		}
		if ( can( 'leads' ) ) {
			foreach ( rows( 'SELECT DISTINCT name, email, kind FROM leads WHERE name LIKE ? OR email LIKE ? OR org LIKE ? LIMIT 5', array( $like, $like, $like ) ) as $l ) {
				$add( 'leads?kind=' . $l['kind'], $l['name'] ? $l['name'] : $l['email'], lead_kinds()[ $l['kind'] ][1] ?? '', 'mail' );
			}
		}
	}
}
echo json_encode( $out );
