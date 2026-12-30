<?php
/** Reading, saving and drawing the page editor's form. */
function clean_words( $f, $v ) {
	$line = is_string( $v ) ? clean_line( $v ) : '';
	switch ( $f[1] ) {
		case 'para':
		case 'long':
			return mb_substr( is_string( $v ) ? clean_text( $v ) : '', 0, 'long' === $f[1] ? 20000 : 2000 );
		case 'checkbox':
			return $line ? '1' : '';
		case 'media':
			return (int) $line ? (int) $line : '';
		case 'url':
			return preg_match( '~^https?://[^\s<>"]+$~i', $line ) ? $line : '';
		case 'to':
			return clean_to( $line );
		case 'colour':
			return preg_match( '/^#[0-9A-Fa-f]{6}$/', $line ) ? strtoupper( $line ) : '';
		case 'select':
			return isset( $f['opt'][ $line ] ) ? $line : (string) key( $f['opt'] );
		case 'list':
			$out = array();
			foreach ( array_slice( is_array( $v ) ? array_values( $v ) : array(), 0, $f['max'] ?? 40 ) as $r ) {
				$o = array();
				foreach ( $f['cols'] as $c => $x ) {
					$o[ $c ] = clean_words( array( '', is_array( $x ) ? $x[1] : 'line', '', 'opt' => is_array( $x ) ? ( $x[2] ?? array() ) : array() ), is_array( $r ) ? ( $r[ $c ] ?? '' ) : '' );
				}
				if ( '' !== reset( $o ) ) {
					$out[] = $o;
				}
			}
			return $out;
	}
	return mb_substr( $line, 0, 300 );
}
/** A page of this site, or a full web, email or phone link. Anything else is dropped. */
function clean_to( $s ) {
	if ( preg_match( '~^(https?://[^\s<>"]+|mailto:[^\s<>"]+|tel:[+\d\s-]+|#[\w-]+)$~i', $s ) ) {
		return $s;
	}
	if ( preg_match( '~^www\.[^\s<>"]+$~i', $s ) ) {
		return 'https://' . $s;
	}
	$s = ltrim( $s, '/' );
	return preg_match( '~^[\w\-./?=&%#+]*$~', $s ) && false === strpos( $s, '..' ) ? $s : '';
}
/** The posted form as array( wording for the "site" setting, values for settings of their own ). Only differences from the original are kept. */
function read_page_form( $p ) {
	$in  = is_array( $_POST['f'] ?? null ) ? $_POST['f'] : array();
	$map = $set = array();
	foreach ( site_pages()[ $p ][2] as $s => $sec ) {
		foreach ( $sec[1] as $k => $f ) {
			if ( isset( $f['set'] ) ) {
				$set[ '#' . $f['set'] ] = clean_words( $f, $in[ $s ][ $k ] ?? '' );
				continue;
			}
			if ( ! isset( $in[ $s ][ $k ] ) ) {
				continue;
			}
			$v = clean_words( $f, $in[ $s ][ $k ] );
			if ( 'list' === $f[1] && ( ( ! empty( $f['fixed'] ) && count( $v ) !== count( $f[2] ) ) || count( $v ) < ( $f['min'] ?? 1 ) ) ) {
				$v = $f[2]; // The design needs this many, so an incomplete list goes back to the original.
			}
			if ( $v === $f[2] || ( ( '' === $v || array() === $v ) && ! may_be_empty( "$p.$s.$k" ) ) ) {
				continue;
			}
			$map[ "$p.$s.$k" ] = $v;
		}
	}
	if ( ! isset( site_pages()[ $p ]['plain'] ) ) {
		$own   = site_pages()[ $p ][2];
		$extra = array();
		foreach ( is_array( $_POST['x'] ?? null ) ? $_POST['x'] : array() as $id => $x ) {
			if ( preg_match( '/^x[a-z0-9]{4,8}$/', (string) $id ) && is_array( $x ) && count( $extra ) < 20 ) {
				foreach ( extra_fields() as $k => $f ) {
					$extra[ $id ][ $k ] = clean_words( $f, $x[ $k ] ?? '' );
				}
			}
		}
		$order = array_values( array_unique( array_filter( explode( ',', post( 'order' ) ), function ( $s ) use ( $own, $extra ) { return isset( $own[ $s ] ) || isset( $extra[ $s ] ); } ) ) );
		usort( $order, function ( $a, $b ) use ( $own, $order ) { // The opening always comes first.
			return array( empty( $own[ $a ]['pin'] ), array_search( $a, $order, true ) ) <=> array( empty( $own[ $b ]['pin'] ), array_search( $b, $order, true ) );
		} );
		$off = array_values( array_filter( (array) ( $_POST['off'] ?? array() ), function ( $s ) use ( $own, $extra ) { return is_string( $s ) && ( isset( $extra[ $s ] ) || ( isset( $own[ $s ] ) && empty( $own[ $s ]['pin'] ) && empty( $own[ $s ]['keep'] ) ) ); } ) );
		$map += array_filter( array( "$p._extra" => $extra, "$p._order" => $order === array_keys( $own ) ? array() : $order, "$p._off" => $off ) );
	}
	return array( $map, $set );
}
function page_now( $p ) {
	$map = array_filter( (array) setting( 'site', array() ), function ( $k ) use ( $p ) { return 0 === strpos( $k, $p . '.' ); }, ARRAY_FILTER_USE_KEY );
	$set = array();
	foreach ( site_fields() as $k => $f ) {
		if ( 0 === strpos( $k, $p . '.' ) && isset( $f['set'] ) ) {
			$set[ '#' . $f['set'] ] = setting( $f['set'] );
		}
	}
	return array( $map, $set );
}
/** Save a page, keeping what it was so that it can be brought back. */
function save_page( $p, $map, $set ) {
	list( $m0, $s0 ) = page_now( $p );
	if ( $m0 == $map && $s0 == $set ) {
		return;
	}
	db()->beginTransaction();
	$was = array_merge( array( array( 'id' => strtolower( code( 8 ) ), 'p' => $p, 't' => now(), 'u' => user()['name'], 'map' => $m0, 'set' => $s0 ) ), (array) setting( 'site_was', array() ) );
	$n   = array();
	$was = array_values( array_filter( $was, function ( $v ) use ( &$n ) { // The last ten versions of each page.
		$n[ $v['p'] ] = ( $n[ $v['p'] ] ?? 0 ) + 1;
		return $n[ $v['p'] ] <= 10;
	} ) );
	save_setting( 'site_was', $was );
	save_setting( 'site', array_filter( (array) setting( 'site', array() ), function ( $k ) use ( $p ) { return 0 !== strpos( $k, $p . '.' ); }, ARRAY_FILTER_USE_KEY ) + $map );
	foreach ( $set as $k => $v ) {
		save_setting( substr( $k, 1 ), $v );
	}
	db()->commit();
}

/** Every address on the site, to choose from. */
function address_list() {
	$out = array();
	foreach ( site_pages() as $k => $d ) {
		if ( ! isset( $d['plain'] ) ) {
			$out[ $d[1] ? $d[1] : '/' ] = $d[0];
		}
	}
	$out += array( 'our-story/#vision' => 'Vision and mission', 'our-story/#values' => 'What we stand for', 'our-story/#pillars' => 'The eight pillars', 'our-story/#team' => 'Team and governance', 'the-people/#languages' => 'Language branches', 'festival/#programme' => 'Festival programme', 'festival/#tickets' => 'Festival tickets', 'partners/#partner' => 'Contact form', 'basket/' => 'Basket', 'search/' => 'Search' );
	foreach ( array( 'page', 'production', 'event', 'community', 'article', 'episode', 'product', 'book' ) as $t ) {
		foreach ( items( $t ) as $c ) {
			$out[ substr( link_to( $c ), strlen( BASE ) + 1 ) ] = $c['title'];
		}
	}
	return $out;
}

/** One field of the page editor. $name is its form name; $orig its original value. */
function pfield( $name, $id, $f, $v, $empty = false ) {
	$type = $f[1];
	$help = $f[3] ?? '';
	$h    = $help ? ' aria-describedby="' . $id . '-h"' : '';
	$orig = in_array( $type, array( 'line', 'para', 'long', 'to', 'colour' ), true ) && '' !== $f[2] ? ' data-orig="' . e( $f[2] ) . '"' : '';
	echo '<div class="pf pf--' . $type . '"' . $orig . '>';
	if ( 'checkbox' === $type ) {
		echo '<label class="tick"><input type="hidden" name="' . e( $name ) . '" value=""><input type="checkbox" id="' . $id . '" name="' . e( $name ) . '" value="1"' . ( $v ? ' checked' : '' ) . '> ' . e( $f[0] ) . '</label>';
	} else {
		echo 'list' === $type ? '<b class="label">' . e( $f[0] ) . '</b>' : '<label for="' . $id . '">' . e( $f[0] ) . '</label>';
	}
	switch ( $type ) {
		case 'checkbox':
			break;
		case 'para':
		case 'long':
			echo '<textarea id="' . $id . '" name="' . e( $name ) . '" rows="' . ( 'long' === $type ? 7 : 2 ) . '"' . $h . '>' . e( $v ) . '</textarea>';
			break;
		case 'select':
			echo '<select id="' . $id . '" name="' . e( $name ) . '">';
			options( $f['opt'], $v );
			echo '</select>';
			break;
		case 'colour':
			echo '<span class="hue" data-on="' . e( $f['on'] ) . '"><input type="color" id="' . $id . '" value="' . e( $v ) . '"><input type="text" name="' . e( $name ) . '" value="' . e( $v ) . '" maxlength="7" aria-label="' . e( $f[0] ) . ', colour code"></span><p class="hue-say" role="status" hidden></p>';
			break;
		case 'media':
			$m = $v ? media( $v ) : null;
			echo '<div class="pick" data-kind="media"><input type="hidden" id="' . $id . '" name="' . e( $name ) . '" value="' . ( $m ? (int) $v : '' ) . '"><span class="pick-list">' . ( $m ? '<span>' . ( 0 === strpos( $m['mime'], 'image/' ) ? img( $v, '', true ) : e( $m['title'] ) ) . '</span>' : '' ) . '</span><button type="button" class="btn btn--line" data-pick>Choose</button> <button type="button" class="plain" data-clear>Remove</button></div>';
			break;
		case 'list':
			$fixed = ! empty( $f['fixed'] );
			$big   = count( $f['cols'] ) > 2;
			$one   = $f['one'] ?? 'row';
			echo '<div class="plist' . ( $big ? ' plist--big' : '' ) . '" data-name="' . e( $name ) . '" data-min="' . ( $f['min'] ?? 1 ) . '" data-max="' . ( $f['max'] ?? 40 ) . '" data-one="' . e( $one ) . '"' . ( $fixed ? ' data-fixed' : '' ) . '><div class="pitems">';
			foreach ( array_values( (array) $v ) as $i => $r ) {
				pitem( $name . "[$i]", $f, $r, $fixed, $one );
			}
			echo '</div>';
			if ( ! $fixed ) {
				echo '<template>';
				pitem( $name . '[NEW]', $f, array(), false, $one );
				echo '</template><button type="button" class="btn btn--line btn--small" data-more>Add a ' . e( $one ) . '</button>';
			}
			echo '</div>';
			break;
		default:
			echo '<input type="' . ( 'url' === $type ? 'url' : 'text' ) . '" id="' . $id . '" name="' . e( $name ) . '" value="' . e( 'to' === $type && '' === $v && ! $empty ? '/' : $v ) . '"' . ( 'to' === $type ? ' list="addresses" autocomplete="off" spellcheck="false"' : '' ) . $h . '>';
	}
	echo $help ? '<p class="help" id="' . $id . '-h">' . e( $help ) . '</p>' : '';
	echo $orig ? '<button type="button" class="plain back" data-back hidden>Put back the original</button>' : '';
	echo '</div>';
}
function pitem( $name, $f, $r, $fixed, $one ) {
	$big   = count( $f['cols'] ) > 2;
	$tools = '<span class="ptools"><button type="button" data-up aria-label="Move this ' . e( $one ) . ' up">' . icon( 'up' ) . '</button><button type="button" data-down aria-label="Move this ' . e( $one ) . ' down">' . icon( 'down' ) . '</button>' . ( $fixed ? '' : '<button type="button" data-gone aria-label="Remove this ' . e( $one ) . '">' . icon( 'close' ) . '</button>' ) . '</span>';
	$first = array_key_first( $f['cols'] );
	$label = isset( $f['cols']['label'] ) ? 'label' : $first;
	echo $big ? '<details class="pitem"' . ( $r ? '' : ' open' ) . ' data-label="' . $label . '"><summary><b>' . e( $r[ $label ] ?? 'New ' . $one ) . '</b>' . $tools . '</summary><div class="pcols">' : '<div class="pitem"><div class="pcols">';
	foreach ( $f['cols'] as $k => $x ) {
		$x = is_array( $x ) ? $x : array( $x, 'line' );
		$n = e( $name . "[$k]" );
		$v = $r[ $k ] ?? '';
		echo '<label class="pcol pcol--' . $x[1] . '"><span>' . e( $x[0] ) . '</span>';
		if ( 'para' === $x[1] ) {
			echo '<textarea name="' . $n . '" rows="2">' . e( $v ) . '</textarea>';
		} elseif ( 'select' === $x[1] ) {
			echo '<select name="' . $n . '">';
			options( $x[2], $v );
			echo '</select>';
		} else {
			echo '<input type="text" name="' . $n . '" value="' . e( 'to' === $x[1] && '' === $v && $r ? '/' : $v ) . '" data-col="' . $k . '"' . ( 'to' === $x[1] ? ' list="addresses" autocomplete="off" spellcheck="false"' : '' ) . '>';
		}
		echo '</label>';
	}
	echo '</div>' . ( $big ? '</details>' : $tools . '</div>' );
}
