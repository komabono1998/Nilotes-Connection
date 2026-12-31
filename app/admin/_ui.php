<?php
/** The shape of the admin panel: its areas, quick links, statistics and the pieces every screen shares. */

/** area => [ label, icon, what it is for, links ( address, label, icon, number waiting ) ], only what this person may open. */
function nav_tree() {
	static $tree = null;
	if ( null !== $tree ) {
		return $tree;
	}
	$sign = type_signs();
	$list = function ( $types ) use ( $sign ) {
		$out = array();
		foreach ( $types as $t ) {
			if ( type_access( $t ) ) {
				$out[] = array( 'list/' . $t, 'page' === $t ? 'Your own pages' : ( 'event' === $t ? 'All events' : types()[ $t ][1] ), $sign[ $t ], 'all' === type_access( $t ) ? (int) val( "SELECT COUNT(*) FROM content WHERE type=? AND status='pending'", array( $t ) ) : 0 );
			}
		}
		return $out;
	};
	$if   = function ( $what, $row ) { return can( $what ) ? array( $row + array( 3 => 0 ) ) : array(); };
	$tree = array(
		'website'  => array( 'Website', 'page', 'Words, pictures, menus and colours', array_merge(
			$if( 'pages', array( 'pages', 'Pages', 'page' ) ), $if( 'pages', array( 'pages/menu', 'Menus and footer', 'menu' ) ), $if( 'pages', array( 'pages/look', 'Logo and colours', 'drop' ) ), $if( 'pages', array( 'pages/words', 'Messages', 'words' ) ), $if( 'pages', array( 'labels', 'Buttons and small words', 'craft' ) ), $if( 'pages', array( 'visitors', 'Visitors', 'chart' ) ), $if( 'media', array( 'media', 'Photographs & files', 'photo' ) ), $list( array( 'page' ) ) ) ),
		'content'  => array( 'Content', 'craft', 'Communities, programmes, stories and people', $list( array( 'community', 'production', 'episode', 'article', 'person', 'partner', 'archive' ) ) ),
		'events'   => array( 'Events', 'calendar', 'Events, guests and the festival', array_merge( $list( array( 'event', 'edition' ) ), $if( 'bookings', array( 'bookings', 'Bookings & guests', 'ticket' ) ), $if( 'scan', array( 'scan', 'Scan tickets', 'scan' ) ) ) ),
		'shop'     => array( 'Shop', 'bag', 'Products, books and orders', array_merge( $if( 'orders', array( 'orders', 'Orders', 'receipt', can( 'orders' ) ? (int) val( "SELECT COUNT(*) FROM orders WHERE status='pending' AND method IN ('mtn','airtel')" ) : 0 ) ), $list( array( 'product', 'book' ) ), $if( 'discounts', array( 'discounts', 'Discount codes', 'percent' ) ) ) ),
		'messages' => array( 'Enquiries', 'mail', 'What people have sent you, and emails sent out', array_merge( $if( 'leads', array( 'leads', 'Enquiries & sign‑ups', 'mail', can( 'leads' ) ? (int) val( "SELECT COUNT(*) FROM leads WHERE kind='partner' AND done=0" ) : 0 ) ), $if( 'settings', array( 'outbox', 'Outbox', 'out' ) ) ) ),
		'setup'    => array( 'Settings', 'cog', 'Contact, payments, staff and backups', array_merge( $if( 'settings', array( 'settings', 'Site settings', 'cog' ) ), $if( 'settings', array( 'users', 'Staff', 'people' ) ), $if( 'settings', array( 'backup', 'Backup', 'save' ) ) ) ),
	);
	return $tree = array_filter( $tree, function ( $a ) { return $a[3]; } );
}
function type_signs() {
	return array( 'community' => 'globe', 'production' => 'film', 'episode' => 'stage', 'article' => 'craft', 'person' => 'people', 'archive' => 'archive', 'event' => 'calendar', 'edition' => 'festival', 'book' => 'learn', 'product' => 'bag', 'partner' => 'shield', 'page' => 'page' );
}
/** Where we are: array( area, address of the menu link ). */
function nav_here() {
	$p = preg_replace( '~^admin/?~', '', path() );
	if ( preg_match( '~^area/(\w+)~', $p, $m ) ) {
		return array( $m[1], 'area/' . $m[1] );
	}
	$p    = preg_replace( '~^edit/(\w+)/.*$~', 'list/$1', $p );
	$best = array( '', $p );
	$len  = -1;
	foreach ( nav_tree() as $a => $d ) {
		foreach ( $d[3] as $l ) {
			if ( ( $p === $l[0] || 0 === strpos( $p, $l[0] . '/' ) ) && strlen( $l[0] ) > $len ) {
				$best = array( $a, $l[0] );
				$len  = strlen( $l[0] );
			}
		}
	}
	return $best;
}
/** Things this person can make: address, words, icon. */
function starts() {
	$out = array();
	foreach ( array( 'event' => 'Add an event', 'article' => 'Write an article', 'product' => 'Add a product', 'person' => 'Add a person', 'episode' => 'Add a story or episode', 'book' => 'Add a book', 'community' => 'Add a community', 'production' => 'Add a production', 'partner' => 'Add a partner', 'edition' => 'Add a festival edition', 'archive' => 'Add an archive item', 'page' => 'Add a page' ) as $t => $l ) {
		if ( in_array( type_access( $t ), array( 'all', 'own' ), true ) ) {
			$out[ $t ] = array( 'edit/' . $t . '/new', $l, type_signs()[ $t ] );
		}
	}
	return $out;
}

/* ---- Quick links that each person pins ---- */
function pins() {
	$mine = setting( 'pins_' . user()['id'], null );
	if ( null !== $mine ) {
		return (array) $mine;
	}
	$out = array();
	if ( can( 'pages' ) ) {
		$out[] = array( 'pages/home', 'Edit the homepage' );
	}
	foreach ( array( 'event', 'article', 'product' ) as $t ) {
		if ( isset( starts()[ $t ] ) ) {
			$out[] = array( starts()[ $t ][0], starts()[ $t ][1] );
		}
	}
	foreach ( array( 'bookings' => 'Bookings & guests', 'orders' => 'Orders', 'scan' => 'Scan tickets', 'leads' => 'Enquiries & sign-ups', 'media' => 'Photographs & files' ) as $c => $l ) {
		if ( can( $c ) ) {
			$out[] = array( $c, $l );
		}
	}
	foreach ( nav_tree() as $a ) { // A reviewer, for example, has only a few lists.
		foreach ( $a[3] as $l ) {
			if ( count( $out ) < 3 && ! in_array( $l[0], array_column( $out, 0 ), true ) ) {
				$out[] = array( $l[0], $l[1] );
			}
		}
	}
	return array_slice( $out, 0, 6 );
}
function pin_icon( $to ) {
	if ( preg_match( '~^edit/(\w+)~', $to, $m ) || preg_match( '~^list/(\w+)~', $to, $m ) ) {
		return type_signs()[ $m[1] ] ?? 'page';
	}
	foreach ( nav_tree() as $k => $a ) {
		if ( 'area/' . $k === $to ) {
			return $a[1];
		}
		foreach ( $a[3] as $l ) {
			if ( $l[0] === $to ) {
				return $l[2];
			}
		}
	}
	return 0 === strpos( $to, 'pages/home' ) ? 'home' : ( 0 === strpos( $to, 'orders' ) ? 'receipt' : ( 'me' === $to ? 'user' : 'page' ) );
}

/* ---- Pieces ---- */
function ugx( $n ) {
	return 'UGX ' . number_format( (int) $n );
}
function many( $n, $one, $more = '' ) {
	return number_format( (int) $n ) . ' ' . ( 1 === (int) $n ? $one : ( $more ? $more : $one . 's' ) );
}
function ago( $d ) {
	$s = time() - strtotime( $d );
	if ( $s < 90 ) {
		return 'Just now';
	}
	if ( $s < 3600 ) {
		return many( round( $s / 60 ), 'minute' ) . ' ago';
	}
	if ( date( 'Y-m-d' ) === date( 'Y-m-d', strtotime( $d ) ) ) {
		return many( max( 1, floor( $s / 3600 ) ), 'hour' ) . ' ago';
	}
	return date( 'Y-m-d', strtotime( '-1 day' ) ) === date( 'Y-m-d', strtotime( $d ) ) ? 'Yesterday, ' . date( 'g:i a', strtotime( $d ) ) : day( $d, false );
}
/** The number tiles: array( number, what it is, a line under it, address, alert? ). */
function stats( $list ) {
	echo '<ul class="stats">';
	foreach ( array_filter( $list ) as $s ) {
		$in = '<b>' . e( $s[0] ) . '</b><span>' . e( $s[1] ) . '</span>' . ( ! empty( $s[2] ) ? '<small>' . e( $s[2] ) . '</small>' : '' );
		echo '<li' . ( ! empty( $s[4] ) ? ' class="is-hot"' : '' ) . '>' . ( ! empty( $s[3] ) ? '<a href="' . e( url( 'admin/' . $s[3] ) ) . '">' . $in . '</a>' : '<div>' . $in . '</div>' ) . '</li>';
	}
	echo '</ul>';
}
/** Buttons that start something: array( address, words, icon ). */
function doings( $list ) {
	echo '<ul class="doings">';
	foreach ( $list as $x ) {
		echo '<li><a href="' . e( url( 'admin/' . $x[0] ) ) . '">' . icon( $x[2] ) . '<span>' . e( $x[1] ) . '</span></a></li>';
	}
	echo '</ul>';
}
/** Search box and filter buttons over a list. admin.js filters the rows, which carry data-is="…" and data-find="…". */
function sieve( $chips, $what, $now = '' ) {
	echo '<div class="sieve" data-sieve><label class="sieve-find"><span class="vh">Search ' . e( $what ) . '</span>' . icon( 'search' ) . '<input type="search" placeholder="Search ' . e( $what ) . '"></label>';
	if ( count( $chips ) > 1 ) {
		echo '<div class="chips" role="group" aria-label="Show">';
		foreach ( $chips as $k => $c ) {
			echo '<button type="button" data-chip="' . e( $k ) . '" aria-pressed="' . ( (string) $k === (string) $now ? 'true' : 'false' ) . '">' . e( $c[0] ) . ' <b>' . (int) $c[1] . '</b></button>';
		}
		echo '</div>';
	}
	echo '</div>';
}
function none( $words, $to = '', $label = '' ) {
	echo '<div class="none">' . icon( 'archive' ) . '<p>' . e( $words ) . '</p>' . ( $to ? '<a class="btn" href="' . e( url( 'admin/' . $to ) ) . '">' . e( $label ) . '</a>' : '' ) . '</div>';
}
function head_act( $html ) {
	$GLOBALS['head_act'] = ( $GLOBALS['head_act'] ?? '' ) . $html;
}
function head_btn( $to, $label, $line = false ) {
	head_act( '<a class="btn' . ( $line ? ' btn--line' : '' ) . '" href="' . e( url( 'admin/' . $to ) ) . '">' . e( $label ) . '</a>' );
}
/** A small picture for a row, or the first letter. */
function thumb( $c ) {
	return ! empty( $c['image'] ) && media( $c['image'] ) ? img( $c['image'], '', true ) : '<i class="thumb">' . icon( type_signs()[ $c['type'] ] ?? 'page' ) . '</i>';
}
function status_words() {
	return array( 'draft' => 'Draft', 'pending' => 'Waiting for review', 'published' => 'On the website' );
}
/** Coming events with how full they are. */
function next_events( $n ) {
	$out = array();
	foreach ( array_slice( events(), 0, $n ) as $c ) {
		$sold = (int) val( "SELECT COUNT(*) FROM tickets WHERE event_id=? AND status<>'void'", array( $c['id'] ) );
		$o     = offers( $c['id'] );
		$out[] = array( $c, $sold, $o ? $sold + (int) array_sum( array_column( $o, 'stock' ) ) : 0 );
	}
	return $out;
}
function event_rows( $list ) {
	echo '<ul class="evs">';
	foreach ( $list as list( $c, $sold, $all ) ) {
		$t = event_time( $c );
		echo '<li><a href="' . e( url( 'admin/' . ( can( 'bookings' ) ? 'bookings/' : 'edit/event/' ) . $c['id'] ) ) . '"><span class="evs-day">' . ( $t ? '<b>' . date( 'j', $t ) . '</b>' . date( 'M', $t ) : '<b>?</b>Date' ) . '</span><span class="evs-what"><b>' . e( $c['title'] ) . '</b><small>' . e( f( $c, 'city', 'Place to be confirmed' ) ) . ( $all ? ', ' . e( number_format( $sold ) . ' of ' . many( $all, 'place' ) . ' booked' ) : ', booking not open' ) . '</small>' . ( $all ? '<span class="fill"><i style="width:' . round( $sold / $all * 100, 1 ) . '%"></i></span>' : '' ) . '</span></a></li>';
	}
	echo '</ul>';
}
/** What has happened lately, from everything this person may see: time, words, detail, address, icon. */
function latest( $n, $only = '' ) {
	$out = array();
	$in  = function ( $a ) use ( $only ) { return ! $only || $a === $only; };
	foreach ( rows( 'SELECT * FROM content ORDER BY updated DESC LIMIT 60' ) as $r ) {
		$area = in_array( $r['type'], array( 'event', 'edition' ), true ) ? 'events' : ( in_array( $r['type'], array( 'product', 'book' ), true ) ? 'shop' : ( 'page' === $r['type'] ? 'website' : 'content' ) );
		$born = strtotime( $r['updated'] ) - strtotime( $r['created'] ) < 60;
		if ( $in( $area ) && ! ( $born && ( $r['sample'] || ! $r['author'] ) ) ) { // Leave out the content that came with the site.
			$c = unpack_item( $r );
			if ( can_edit( $c ) ) {
				$out[] = array( $r['updated'], $r['title'], types()[ $r['type'] ][0] . ', ' . lcfirst( status_words()[ $r['status'] ] ), 'edit/' . $r['type'] . '/' . $r['id'], type_signs()[ $r['type'] ] );
			}
		}
	}
	if ( can( 'pages' ) && $in( 'website' ) ) {
		foreach ( (array) setting( 'site_was', array() ) as $v ) {
			$out[] = array( $v['t'], site_pages()[ $v['p'] ][0] ?? $v['p'], 'Page changed by ' . $v['u'], 'pages/' . $v['p'], 'page' );
		}
	}
	if ( can( 'orders' ) && $in( 'shop' ) ) {
		foreach ( rows( 'SELECT id, name, total, status, created FROM orders WHERE total>0 ORDER BY created DESC LIMIT 12' ) as $o ) {
			$out[] = array( $o['created'], 'Order NC' . $o['id'], $o['name'] . ', ' . money( $o['total'] ), 'orders/' . $o['id'], 'receipt' );
		}
	}
	if ( can( 'bookings' ) && $in( 'events' ) ) {
		foreach ( rows( "SELECT MAX(t.created) created, COUNT(*) n, MIN(t.name) name, t.event_id, c.title FROM tickets t JOIN content c ON c.id=t.event_id GROUP BY t.order_id, t.event_id, c.title ORDER BY created DESC LIMIT 12" ) as $t ) {
			$out[] = array( $t['created'], $t['name'] . ' booked ' . many( $t['n'], 'place' ), $t['title'], 'bookings/' . $t['event_id'], 'ticket' );
		}
	}
	if ( can( 'leads' ) && $in( 'messages' ) ) {
		foreach ( rows( 'SELECT * FROM leads ORDER BY created DESC LIMIT 12' ) as $l ) {
			$out[] = array( $l['created'], $l['name'] ? $l['name'] : $l['email'], lead_kinds()[ $l['kind'] ][1] ?? $l['kind'], 'leads?kind=' . $l['kind'], 'mail' );
		}
	}
	usort( $out, function ( $a, $b ) { return strcmp( $b[0], $a[0] ); } );
	return array_slice( $out, 0, $n );
}
function latest_rows( $list ) {
	echo '<ul class="feed">';
	foreach ( $list as $x ) {
		echo '<li><a href="' . e( url( 'admin/' . $x[3] ) ) . '">' . icon( $x[4] ) . '<span><b>' . e( $x[1] ) . '</b><small>' . e( $x[2] ) . '</small></span><time datetime="' . e( str_replace( ' ', 'T', $x[0] ) ) . '">' . e( ago( $x[0] ) ) . '</time></a></li>';
	}
	echo '</ul>';
}
/** kind => many, one */
function lead_kinds() {
	return array( 'partner' => array( 'Enquiries', 'Enquiry' ), 'newsletter' => array( 'Newsletter', 'Newsletter sign-up' ), 'interest' => array( 'Tell me when booking opens', 'Wants to know when booking opens' ), 'waitlist' => array( 'Waiting lists', 'On a waiting list' ) );
}
/** How a number compares with the time before. */
function versus( $now, $was, $as = null, $days = 30 ) {
	$as = $as ? $as : 'number_format';
	return $now == $was ? ( $now ? "Same as the $days days before" : "None in the $days days before either" ) : ( $now > $was ? 'Up from ' : 'Down from ' ) . $as( $was );
}
function in_days( $sql, $from, $to = 0 ) { // $sql has two ? for the start and end of the period.
	$day = function ( $back ) { return date( 'Y-m-d 00:00:00', mktime( 12, 0, 0, (int) date( 'n' ), (int) date( 'j' ) - $back ) ); };
	return (int) val( $sql, array( $day( $from - 1 ), $day( $to - 1 ) ) ); // Today counts as the last day.
}
/** The chart: one measure at a time over the last 90 days. */
function trend( $only = array(), $span = 0 ) { // $span fixes the number of days; otherwise the reader chooses.
	$all = array(
		'visits'  => array( 'pages', 'Visits', '', "SELECT day d, n FROM visits WHERE kind='visit' AND day>=?" ),
		'views'   => array( 'pages', 'Pages opened', '', "SELECT day d, n FROM visits WHERE kind='view' AND day>=?" ),
		'sales'   => array( 'orders', 'Sales', 'UGX', "SELECT DATE(paid_at) d, SUM(total) n FROM orders WHERE status='paid' AND paid_at>=? GROUP BY DATE(paid_at)" ),
		'orders'  => array( 'orders', 'Orders', '', "SELECT DATE(paid_at) d, COUNT(*) n FROM orders WHERE status='paid' AND total>0 AND paid_at>=? GROUP BY DATE(paid_at)" ),
		'tickets' => array( 'bookings', 'Tickets booked', '', "SELECT DATE(created) d, COUNT(*) n FROM tickets WHERE status<>'void' AND created>=? GROUP BY DATE(created)" ),
		'signups' => array( 'leads', 'Sign-ups and enquiries', '', 'SELECT DATE(created) d, COUNT(*) n FROM leads WHERE created>=? GROUP BY DATE(created)' ),
	);
	$data = array();
	foreach ( $all as $k => $m ) {
		if ( ! can( $m[0] ) || ( $only ? ! in_array( $k, $only, true ) : 'views' === $k ) ) {
			continue;
		}
		$got = array_column( with_visits( function () use ( $m ) { return rows( $m[3], array( date( 'Y-m-d', strtotime( '-89 days' ) ) ) ); } ), 'n', 'd' );
		$row = array();
		for ( $i = 89; $i >= 0; $i-- ) {
			$row[] = (int) ( $got[ date( 'Y-m-d', strtotime( "-$i days" ) ) ] ?? 0 );
		}
		$data[] = array( 'name' => $m[1], 'unit' => $m[2], 'days' => $row );
	}
	if ( $data ) {
		echo '<section class="card trend" data-trend="' . e( json_encode( array( 'end' => date( 'Y-m-d' ), 'span' => $span, 'sets' => $data ) ) ) . '"><h2>' . e( $data[0]['name'] ) . '</h2><noscript><p>Switch on JavaScript to see the chart.</p></noscript></section>';
	}
}
/** What still has to be done before the site opens: done?, words, address. */
function launch_list() {
	return array(
		array( setting( 'hero_video' ) || setting( 'hero_image' ) || setting( 'hero_portrait' ), 'Opening film, photograph or portrait', 'pages/home#hero' ),
		array( (bool) setting( 'email' ), 'Public contact details', 'settings#contact' ),
		array( (bool) people_in( 'team' ), 'Leadership team: names, roles, photographs', 'pages/story#team' ),
		array( (bool) array_filter( items( 'community' ), 'consented' ), 'First community profile approved by its community', 'list/community' ),
		array( setting( 'momo_mtn' ) || setting( 'momo_airtel' ), 'A way to take payment', 'settings#shop' ),
		array( (bool) setting( 'mail_live' ), 'Real emails switched on (on the live server)', 'settings#email-and-address' ),
		array( ! val( 'SELECT COUNT(*) FROM content WHERE sample=1' ), 'Sample events and products removed', 'area/setup#samples' ),
		array( (bool) val( "SELECT id FROM content WHERE type='page' AND slug='privacy' AND status='published'" ), 'Privacy notice checked by a lawyer and published', 'list/page' ),
		array( ! val( "SELECT id FROM users WHERE role='admin' AND active=1 AND totp=''" ), 'Two-step sign-in for every administrator', 'me' ),
	);
}
function launch_card( $open = true ) {
	$list = launch_list();
	$done = count( array_filter( array_column( $list, 0 ) ) );
	$all  = count( $list );
	if ( $done === $all ) {
		return;
	}
	echo '<section class="card launch"><h2>Before the site opens</h2><p class="launch-sum"><b>' . $done . ' of ' . $all . '</b> done</p><div class="gauge" role="img" aria-label="' . $done . ' of ' . $all . ' done"><i style="width:' . round( $done / $all * 100 ) . '%"></i></div><ul class="todo">';
	foreach ( $list as $l ) {
		if ( $open || ! $l[0] ) {
			echo '<li class="' . ( $l[0] ? 'is-done' : '' ) . '">' . ( $l[0] ? '<span>' . e( $l[1] ) . '</span>' : '<a href="' . e( url( 'admin/' . $l[2] ) ) . '">' . e( $l[1] ) . '</a>' ) . '</li>';
		}
	}
	echo '</ul></section>';
}
/** Things waiting for this person: address, number, words, icon. */
function waiting() {
	$out = array();
	if ( can( 'orders' ) ) {
		$n = (int) val( "SELECT COUNT(*) FROM orders WHERE status='pending' AND method IN ('mtn','airtel')" );
		$n && $out[] = array( 'orders?show=pending', $n, 1 === $n ? 'payment to confirm' : 'payments to confirm', 'receipt' );
		$n = (int) val( "SELECT COUNT(*) FROM orders WHERE status='paid' AND delivery<>'' AND sent=0" );
		$n && $out[] = array( 'orders?show=prepare', $n, 1 === $n ? 'order to prepare' : 'orders to prepare', 'bag' );
	}
	if ( can( 'leads' ) ) {
		$n = (int) val( "SELECT COUNT(*) FROM leads WHERE kind='partner' AND done=0" );
		$n && $out[] = array( 'leads?kind=partner', $n, 1 === $n ? 'enquiry to answer' : 'enquiries to answer', 'mail' );
	}
	foreach ( types() as $t => $d ) {
		if ( 'all' === type_access( $t ) ) {
			$n = (int) val( "SELECT COUNT(*) FROM content WHERE type=? AND status='pending'", array( $t ) );
			$n && $out[] = array( 'list/' . $t . '?show=pending', $n, mb_strtolower( $d[ 1 === $n ? 0 : 1 ] ) . ' to review', type_signs()[ $t ] );
		} elseif ( 'review' === type_access( $t ) ) {
			$n = count( array_filter( array_map( 'unpack_item', rows( "SELECT * FROM content WHERE type=? AND data LIKE '%\"consent\":\"requested\"%'", array( $t ) ) ), 'can_edit' ) );
			$n && $out[] = array( 'list/' . $t, $n, mb_strtolower( $d[ 1 === $n ? 0 : 1 ] ) . ' for your decision', type_signs()[ $t ] );
		}
	}
	foreach ( type_access( 'product' ) ? low_stock() : array() as $o ) {
		if ( ! $o['stock'] ) {
			$out[] = array( 'edit/' . $o['type'] . '/' . $o['content_id'], 0, 'left: ' . $o['title'] . ' (' . $o['name'] . ')', 'bag' );
		}
	}
	return $out;
}
function low_stock() {
	return rows( "SELECT o.name, o.stock, o.content_id, c.title, c.type FROM offers o JOIN content c ON c.id=o.content_id WHERE o.active=1 AND o.stock<=5 AND c.status='published' AND c.type IN ('product','book') ORDER BY o.stock, c.title LIMIT 12" );
}
