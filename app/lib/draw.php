<?php
/** Drawn artwork: the river map, title plates for productions, and book covers. */

function xy( $lat, $lng ) {
	return array( round( ( $lng - 20 ) * 20, 1 ), round( ( 33 - $lat ) * 20, 1 ) );
}

/** $o: view, land, countries, only (ids), current (id), label, class */
function map( $o = array() ) {
	$o   = $o + array( 'view' => '130 325 285 450', 'land' => false, 'countries' => false, 'points' => true, 'current' => 0, 'label' => t( 'Map of the Nile and the homelands of the communities on this site' ), 'class' => '', 'fit' => 'xMidYMid meet' );
	$geo = require __DIR__ . '/geo.php';
	if ( empty( $o['bare'] ) ) {
		echo '<svg class="map ' . e( $o['class'] ) . '" viewBox="' . e( $o['view'] ) . '" preserveAspectRatio="' . e( $o['fit'] ) . '" role="group" aria-label="' . e( $o['label'] ) . '">';
	}
	if ( ! empty( $o['terrain'] ) ) {
		echo terrain( $o['terrain'] );
	}
	if ( $o['land'] ) {
		echo '<path class="map-land" d="' . $geo['land'] . '"/>';
	}
	echo '<path class="map-trib" d="' . $geo['trib'] . '"/><path class="map-river" pathLength="1" d="' . $geo['main'] . '"/>';
	// On close-up maps, leave out any label that the edge would cut in half.
	$v    = array_map( 'floatval', explode( ' ', $o['view'] ) );
	$fits = function ( $from, $to, $y ) use ( $v ) {
		return $from > $v[0] && $to < $v[0] + $v[2] && $y > $v[1] + 14 && $y < $v[1] + $v[3] - 14;
	};
	if ( $o['countries'] ) {
		foreach ( array( 'Sudan' => array( 13.2, 30 ), 'South Sudan' => array( 6.6, 28.2 ), 'Ethiopia' => array( 8.6, 38.3 ), 'Uganda' => array( .75, 31.35 ), 'Kenya' => array( .6, 38 ), 'Tanzania' => array( -5.4, 33.6 ), 'DR Congo' => array( 1.3, 28.6 ) ) as $n => $p ) {
			list( $x, $y ) = xy( $p[0], $p[1] );
			if ( $fits( $x - 20, $x + 20, $y ) ) {
				echo '<text class="map-country" x="' . $x . '" y="' . $y . '">' . e( t( $n ) ) . '</text>';
			}
		}
	}
	$pts = array();
	foreach ( $o['points'] ? items( 'community' ) : array() as $c ) {
		if ( is_numeric( f( $c, 'lat' ) ) && is_numeric( f( $c, 'lng' ) ) ) {
			$pts[] = array( $c, xy( (float) f( $c, 'lat' ), (float) f( $c, 'lng' ) ) );
		}
	}
	usort( $pts, function ( $a, $b ) use ( $o ) {
		return ( $b[0]['id'] === $o['current'] ) - ( $a[0]['id'] === $o['current'] );
	} );
	// Each name takes the first free side of its point. Where homelands are close together, a name waits until its point is chosen.
	$bare  = ! empty( $o['bare'] );
	$per   = $bare ? 7 : ( $o['current'] ? 4.7 : 6 );
	$taken = array_map( function ( $p ) {
		return array( $p[1][0] - 3, $p[1][1] - 3, $p[1][0] + 3, $p[1][1] + 3 );
	}, $pts );
	foreach ( $pts as $n => $p ) {
		list( $c, list( $x, $y ) ) = $p;
		$long  = $per * mb_strlen( $c['title'] );
		$left  = 'left' === f( $c, 'label_side' );
		$quiet = true;
		foreach ( array( $left, ! $left ) as $side ) {
			$from = $side ? $x - 6 - $long : $x + 6;
			$box  = array( $from, $y - 5, $from + $long, $y + 5 );
			$hit  = $o['current'] && ! $fits( min( $from, $x - 3 ), max( $from + $long, $x + 3 ), $y );
			foreach ( $taken as $m => $b ) {
				$hit = $hit || ( $m !== $n && $box[0] < $b[2] && $box[2] > $b[0] && $box[1] < $b[3] && $box[3] > $b[1] );
			}
			if ( ! $hit ) {
				$left    = $side;
				$quiet   = false;
				$taken[] = $box;
				break;
			}
		}
		$tw  = round( 4.2 * mb_strlen( $c['title'] ) + 9, 1 );
		$w   = $quiet ? 7 : 14 + 7 * mb_strlen( $c['title'] );
		$cls = ( $o['current'] ? ( $o['current'] === $c['id'] ? ' is-current' : ' is-other' ) : '' ) . ( $quiet && $o['current'] !== $c['id'] ? ' is-quiet' : '' );
		echo '<a class="map-point' . e( $cls ) . '" href="' . e( link_to( $c ) ) . '" data-id="' . (int) $c['id'] . '"><rect x="' . ( $left ? $x - $w : $x - 7 ) . '" y="' . ( $y - ( $quiet ? 5 : 8 ) ) . '" width="' . ( $w + 7 ) . '" height="' . ( $quiet ? 10 : 16 ) . '" fill="transparent"/><rect class="map-tag" rx="3" x="' . ( $left ? $x - 5 - $tw : $x + 5 ) . '" y="' . ( $y - 6.5 ) . '" width="' . $tw . '" height="13"/><circle cx="' . $x . '" cy="' . $y . '" r="2.4"/><text x="' . ( $left ? $x - ( $bare ? 7.5 : 6 ) : $x + ( $bare ? 7.5 : 6 ) ) . '" y="' . ( $y + ( $bare ? 4.4 : ( $o['current'] ? 2.7 : 3.6 ) ) ) . '" text-anchor="' . ( $left ? 'end' : 'start' ) . '">' . e( $c['title'] ) . '</text></a>';
	}
	echo empty( $o['bare'] ) ? '</svg>' : '';
}

/** A piece of the real terrain (Natural Earth, public domain), in the same coordinates as the map. */
function terrain( $tone ) {
	return '<image href="' . e( asset( 'terrain-' . $tone . '.webp' ) ) . '" x="-120" y="380" width="640" height="420" preserveAspectRatio="none"/>';
}

/** The strip of terrain behind the newsletter, on every page: a small picture of only the part that shows. */
function terrain_band() {
	return '<image href="' . e( asset( 'terrain-band.webp' ) ) . '" x="60" y="500" width="440" height="90" preserveAspectRatio="none"/>';
}

/** Title artwork for a production: real terrain with a simple drawn sign. Never a community's own patterns. */
function plate( $kind, $wide = false ) {
	$views = array( 'sound' => array( 'clay', '282 408 120 90' ), 'spotlight' => array( 'dark', '190 610 120 90' ), 'journey' => array( 'light', '270 560 160 120' ), 'lineage' => array( 'dark', '300 440 120 90' ), 'echo' => array( 'clay', '150 600 140 105' ), 'place' => array( 'dark', '205 590 150 112' ) );
	list( $tone, $box ) = $views[ $kind ] ?? $views['place'];
	$b = explode( ' ', $box );
	$k = $b[2] / 400;
	$a = '';
	if ( 'sound' === $kind ) {
		foreach ( array( 34, 70, 52, 116, 168, 96, 146, 200, 134, 180, 84, 124, 62, 100, 44 ) as $i => $h ) {
			$a .= '<rect rx="3" x="' . ( 78 + $i * 17 ) . '" y="' . ( 150 - $h / 2 ) . '" width="7" height="' . $h . '" fill="#FFF6EA"/>';
		}
	} elseif ( 'spotlight' === $kind ) {
		$a = '<circle cx="200" cy="150" r="82" fill="none" style="stroke:var(--orange)" stroke-width="5"/><circle cx="200" cy="150" r="104" fill="none" stroke="#FFF6EA" stroke-width="1.5" opacity=".6"/><circle cx="200" cy="128" r="25" fill="#FFF6EA"/><path d="M152 204a48 44 0 0 1 96 0z" fill="#FFF6EA"/>';
	} elseif ( 'journey' === $kind ) {
		$a = '<path d="M70 235C120 235 120 150 180 160S250 210 285 130 330 70 345 66" fill="none" stroke="#D9731A" stroke-width="5" stroke-dasharray="2 13" stroke-linecap="round"/><circle cx="70" cy="235" r="9" style="fill:var(--night)"/><path d="M345 74c-17-21-23-30-23-41a23 23 0 0 1 46 0c0 11-6 20-23 41z" fill="#D9731A"/><circle cx="345" cy="33" r="8" fill="#FFF6EA"/>';
	} elseif ( 'lineage' === $kind ) {
		$a = '<g fill="none" style="stroke:var(--orange)" stroke-width="4"><path d="M200 246v-52M200 194c0-34-62-24-62-60M200 194c0-34 62-24 62-60M138 134c0-28-34-24-34-54M138 134c0-28 34-24 34-54M262 134c0-28-34-24-34-54M262 134c0-28 34-24 34-54"/></g><g fill="#FFF6EA"><circle cx="104" cy="74" r="9"/><circle cx="172" cy="74" r="9"/><circle cx="228" cy="74" r="9"/><circle cx="296" cy="74" r="9"/><circle cx="138" cy="134" r="9"/><circle cx="262" cy="134" r="9"/><circle cx="200" cy="194" r="11"/></g>';
	} elseif ( 'echo' === $kind ) {
		foreach ( array( 16, 40, 66, 94, 124, 156 ) as $i => $r ) {
			$a .= '<circle cx="200" cy="150" r="' . $r . '" fill="' . ( $i ? 'none' : '#FFF6EA' ) . '" stroke="#FFF6EA" stroke-width="' . ( 4.5 - $i * .6 ) . '" opacity="' . ( 1 - $i * .15 ) . '"/>';
		}
	} else {
		$a = '<path d="M200 226c-42-54-60-80-60-110a60 60 0 0 1 120 0c0 30-18 56-60 110z" fill="#D9731A" stroke="#FFF6EA" stroke-width="4"/><circle cx="200" cy="116" r="23" fill="#FFF6EA"/>';
	}
	if ( $wide ) {
		$w   = $b[2] * 2.6;
		$h   = $w * 7 / 16;
		$box = max( -120, min( 520 - $w, $b[0] + $b[2] / 2 - $w / 2 ) ) . ' ' . max( 380, min( 800 - $h, $b[1] + $b[3] / 2 - $h / 2 ) ) . ' ' . $w . ' ' . $h;
	}
	echo '<svg class="plate" viewBox="' . $box . '" preserveAspectRatio="xMidYMid slice" aria-hidden="true">' . terrain( $tone ) . '<g transform="translate(' . $b[0] . ' ' . $b[1] . ') scale(' . $k . ')">' . $a . '</g></svg>';
}

/** Small line icons. */
function icon( $name, $path = false ) {
	$p = array(
		'grid' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z', 'archive' => 'M3 4h18v5H3zM5 9v11h14V9M10 13h4', 'film' => 'M3 5h18v14H3zM10 9l5 3-5 3z', 'learn' => 'M12 6C10 4 7 4 3 4v14c4 0 7 0 9 2 2-2 5-2 9-2V4c-4 0-7 0-9 2zM12 6v14',
		'globe' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c3 3 3.5 6 3.5 9S15 18 12 21c-3-3-3.5-6-3.5-9S9 6 12 3z', 'stage' => 'M4 21V9l8-6 8 6v12M9 21v-7h6v7', 'craft' => 'M4 20l4-1L20 7l-3-3L5 16zM14 7l3 3',
		'compass' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM15.5 8.5l-2 5-5 2 2-5z', 'growth' => 'M4 20V10M10 20V4M16 20v-7M22 20H2', 'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5', 'pin' => 'M12 21c-5-6-7-8.500-7-12a7 7 0 0 1 14 0c0 3.500-2 6-7 12zM12 11.500a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z',
		'ticket' => 'M3 7h18v4a1.500 1.500 0 0 0 0 3v4H3v-4a1.500 1.500 0 0 0 0-3zM14 7v11', 'search' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM16 16l5 5', 'bag' => 'M5 8h14l1 13H4zM8.500 8V7a3.500 3.500 0 0 1 7 0v1', 'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-5 4-7 8-7s8 2 8 7', 'down' => 'M6 9l6 6 6-6', 'left' => 'M15 5l-7 7 7 7', 'right' => 'M9 5l7 7-7 7', 'shield' => 'M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM8.500 12l2.500 2.500 4.500-5', 'mail' => 'M3 5h18v14H3zM3 7l9 6 9-6',
		'chart' => 'M4 20h16M7 20v-7M12 20V5M17 20v-10', 'scan' => 'M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M4 12h16', 'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6', 'percent' => 'M5 19L19 5M7.500 10a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5zM16.500 19a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z', 'star' => 'M12 3.500l2.600 5.400 5.900.8-4.300 4.100 1 5.900L12 16.900l-5.200 2.800 1-5.900-4.300-4.100 5.900-.8z', 'festival' => 'M3 18a9 9 0 0 1 18 0zM12 5V2M5 8L3 6M19 8l2-2', 'up' => 'M6 15l6-6 6 6', 'close' => 'M6 6l12 12M18 6L6 18', 'plus' => 'M12 5v14M5 12h14', 'home' => 'M3 11l9-8 9 8M5 9v12h14V9', 'page' => 'M5 3h10l4 4v14H5zM9 12h6M9 16h6', 'menu' => 'M4 7h16M4 12h16M4 17h10', 'drop' => 'M12 3c5 6 7 9 7 12a7 7 0 0 1-14 0c0-3 2-6 7-12z', 'words' => 'M4 5h16v11H11l-4 4v-4H4z', 'photo' => 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 5', 'people' => 'M9 11a3.5 3.5 0 1 0 0-7 3.500 3.500 0 0 0 0 7zM3 20c0-4 3-6 6-6s6 2 6 6M16 4a3.500 3.500 0 0 1 0 7M18 14c2 1 3 3 3 6', 'cog' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 4.500v5M9 14.500v5', 'save' => 'M12 3v12M7 10l5 5 5-5M4 20h16', 'eye' => 'M2 12c3-5 6-7 10-7s7 2 10 7c-3 5-6 7-10 7s-7-2-10-7zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', 'out' => 'M10 4H4v16h6M14 8l4 4-4 4M18 12H9',
	);
	return $path ? ( $p[ $name ] ?? '' ) : '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' . ( $p[ $name ] ?? '' ) . '"/></svg>';
}

function cover( $b ) {
	if ( $b['image'] ) {
		echo '<div class="cover cover--photo">' . img( $b['image'], '', true ) . '</div>';
		return;
	}
	$t = array( array( 'clay', '150 420 80 120' ), array( 'dark', '300 420 80 120' ), array( 'light', '320 430 80 120' ), array( 'dark', '230 590 80 120' ) )[ $b['id'] % 4 ];
	echo '<div class="cover cover--' . $t[0] . '" aria-hidden="true"><svg viewBox="' . $t[1] . '" preserveAspectRatio="xMidYMid slice">' . terrain( $t[0] ) . '</svg><span class="cover-title">' . e( $b['title'] ) . '</span><span class="cover-author">' . e( f( $b, 'author' ) ) . '</span></div>';
}

/** The sun from the Nilotes Connection logo: two traced rays, repeated every 40 degrees. Centre is 0,0; the disc is 292 across the radius. */
function rays( $class = 'rays' ) {
	$a = 'M201.8 -369.6c-4.7 0.9 -16.2 4.7 -22.7 7.7 -6.8 3.1 -11.5 5.3 -13.3 6.4 -0.7 0.4 -2.9 1.6 -4.8 2.6 -11.2 5.8 -31 19.4 -39.5 27 -0.8 0.7 -2.4 2.1 -3.5 3 -7.6 6.3 -17.1 16.9 -19.3 21.4 -2.1 4.4 0.4 9 7.9 14.3 2 1.4 9.6 4.8 15.4 6.8 5 1.8 8.6 -0.5 18 -11.5 2.5 -2.9 13 -13.6 21.2 -21.6 15.1 -14.7 22.5 -15.4 23.7 -2.4 0.3 3.6 0.1 18.2 -0.3 21 -0.2 1.2 -0.4 3.5 -0.5 4.9 -0.1 1.5 -0.3 3.8 -0.5 5.1 -0.2 1.3 -0.4 3.6 -0.5 5 -0.1 1.4 -0.3 3.7 -0.5 5.1 -0.5 3.5 -0.6 14.5 -0.1 16.2 0.6 2.2 1.7 3.6 4.2 5.4 0.7 0.5 3.1 2.2 5.3 3.8 24.8 17.6 28.5 17.5 32.1 -0 1.8 -8.8 2.8 -16.7 3 -22.9 0.1 -3.9 0.2 -5.7 0.5 -7.6 0.6 -3.7 0.6 -15.1 0 -18.8 -0.2 -1.6 -0.4 -3.9 -0.5 -6.6 -0.1 -2.2 -0.3 -5.2 -0.5 -6.5 -0.2 -1.3 -0.4 -3.4 -0.5 -4.5 -1 -11.8 -5.6 -32.3 -9.3 -41.7 -4 -10.2 -7.4 -12.8 -14.9 -11.4z';
	$b = 'M258.5 -323.2c-3.6 0.7 -5.6 6.1 -7.6 20.7 -0.2 1.4 -0.7 4.4 -1 6.5 -0.4 2.1 -0.8 5.1 -1 6.5 -0.5 3.5 -4.2 25.7 -5 30 -0.4 1.9 -0.9 4.6 -1.1 6 -0.6 3.5 -4.1 21.1 -4.9 24.5 -6 25.4 -5.8 29.5 0.9 30.7 2.3 0.4 12.8 0.3 16.1 -0.2 4.2 -0.6 46.9 -0.7 50.9 -0 2.3 0.4 3.3 0.4 10.7 0.5 7.1 0.1 8.5 0.2 10.4 0.5 1.7 0.3 3.5 0.4 7.9 0.5 4.5 0.1 6.1 0.2 8.2 0.5 3.1 0.5 22.2 0.6 24.2 0.1 4.4 -1 5 -3.9 2.6 -11.4 -4.4 -13.6 -17.8 -30.7 -25.7 -32.9 -4.8 -1.3 -22.6 1.2 -46.2 6.5 -2 0.4 -4.7 1.1 -6 1.3 -1.3 0.3 -3.6 0.8 -5 1.2 -14.9 3.7 -16 -0.3 -7.5 -26.5 1 -3.1 2.1 -6.7 2.5 -8 0.4 -1.3 1.1 -3.6 1.5 -5 4.3 -13.8 6 -22.8 4.7 -26.6 -1.2 -3.7 -7.2 -11.2 -12.7 -15.8 -1.3 -1.1 -3.2 -2.7 -4.2 -3.6 -4.9 -4.2 -10.1 -6.8 -12.9 -6.2z';
	$o = '<g class="' . e( $class ) . '">';
	for ( $i = 0; $i < 9; $i++ ) {
		// data-a is where each ray points, in degrees clockwise from the right, so the page can find the ones near the pointer.
		$o .= '<g transform="rotate(' . ( $i * 40 ) . ')"><path class="ray ray-a" data-a="' . ( ( 300 + $i * 40 ) % 360 ) . '" d="' . $a . '"/><path class="ray ray-b" data-a="' . ( ( 320 + $i * 40 ) % 360 ) . '" d="' . $b . '"/></g>';
	}
	return $o . '</g>';
}
/** The official logo for dark backgrounds: the emblem is cut from the artwork and its rays are live shapes. */
function logo( $label = true ) {
	static $n = 0;
	$n++;
	return '<svg class="logo" data-sun viewBox="-440 -566 880 660"' . ( $label ? ' role="img" aria-label="' . e( site_name() ) . '"' : ' aria-hidden="true"' ) . '><clipPath id="logo' . $n . '"><rect x="-500" y="-600" width="1000" height="632"/></clipPath><g clip-path="url(#logo' . $n . ')">' . rays() . '</g><image href="' . e( asset( 'emblem.webp' ) ) . '" x="-305" y="-564" width="615" height="660"/></svg>';
}
/** Half a sun rising, as a background shape. */
function sun_bg() {
	return '<svg class="sun-bg" viewBox="-430 -430 860 430" aria-hidden="true">' . rays() . '<circle r="292"/></svg>';
}
/** The rising sun on the homepage, with the Nile and its peoples inside it. */
function sun_map() {
	echo '<svg class="sun" data-sun viewBox="-430 -430 860 430" role="group" aria-label="The Nile and the homelands of the communities on this site, inside a rising sun">' . rays() . '<defs><clipPath id="disc"><circle r="292"/></clipPath></defs><circle r="292" class="sun-disc"/><g clip-path="url(#disc)"><g transform="scale(.885) translate(-205 -800)"><rect x="-200" y="440" width="860" height="380" fill="#150A05"/>';
	map( array( 'bare' => true, 'terrain' => 'dark' ) );
	echo '</g></g></svg>';
}
