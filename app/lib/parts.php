<?php
/** Pieces shared by the public pages. */
function nav_items() {
	return array_column( w( 'menu.main.list' ), 'to', 'label' );
}
/** What opens under each menu heading: [label, address, one line about it]. */
function nav_menu( $section ) {
	$out = array();
	foreach ( w( 'menu.sub.list' ) as $l ) {
		if ( $section === $l['under'] ) {
			$out[] = array( $l['label'], $l['to'], $l['note'] );
		}
	}
	return $out;
}
/** The logo at the top of every page. Staff can replace it in Site settings; a replacement sits on white. */
function mark() {
	$own = media_url( (int) setting( 'logo', 0 ) );
	return $own ? '<img src="' . e( $own ) . '" alt="' . e( site_name() ) . '">' : logo();
}
function mark_class() {
	return 'mark' . ( media_url( (int) setting( 'logo', 0 ) ) ? ' mark--own' : '' );
}
function path() {
	$p = rawurldecode( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ) );
	return trim( substr( $p, strlen( BASE ) ), '/' );
}
/** The banner at the top of every inner page. $trail: [label => address]. */
function head_block( $title, $lead = '', $trail = array(), $extra = '', $photo = 0 ) {
	$pic = $photo ? img( $photo, 'head-photo', false, true ) : '';
	$n = crc32( $title ) % 4;
	echo $pic ? '<header class="head head--photo">' . $pic . '<div class="wrap">' : '<header class="head" data-lamp><svg class="head-bg" viewBox="' . array( '40 440 420 130', '10 560 420 130', '120 400 380 120', '60 620 400 130' )[ $n ] . '" preserveAspectRatio="xMidYMid slice" aria-hidden="true">' . terrain( 'dark' ) . '</svg><svg class="head-bg head-lit" viewBox="' . array( '40 440 420 130', '10 560 420 130', '120 400 380 120', '60 620 400 130' )[ $n ] . '" preserveAspectRatio="xMidYMid slice" aria-hidden="true">' . terrain( 'clay' ) . '</svg>' . sun_bg() . '<div class="wrap">';
	if ( $trail ) {
		echo '<nav class="crumb" aria-label="' . t( 'You are here' ) . '"><a href="' . e( url() ) . '">' . t( 'Home' ) . '</a>';
		foreach ( $trail as $l => $u ) {
			echo '<a href="' . e( url( $u ) ) . '">' . e( $l ) . '</a>';
		}
		echo '</nav>';
	}
	echo '<h1>' . e( $title ) . '</h1>' . ( $lead ? '<p class="lead">' . nl2br( e( $lead ) ) . '</p>' : '' ) . $extra . '</div></header>';
}
/** A section heading with its text and one link. */
function intro( $h, $p, $link = '', $label = '', $btn = false ) {
	echo '<div class="intro"><div><h2>' . e( $h ) . '</h2>' . ( $p ? '<p>' . e( $p ) . '</p>' : '' ) . '</div>' . ( $link && $label ? '<a class="' . ( $btn ? 'btn' : 'btn btn--line' ) . '" href="' . e( href( $link ) ) . '">' . e( $label ) . '</a>' : '' ) . '</div>';
}
/** The same heading for a section whose words staff can change. */
function intro_of( $key ) {
	intro( w( $key . '.title' ), w( $key . '.text' ), w( $key . '.b_to' ), w( $key . '.b' ) );
}
function event_price( $c ) {
	$b = f( $c, 'booking', 'soon' );
	return event_over( $c ) ? t( 'Past event' ) : ( 'cancelled' === $b ? t( 'Cancelled' ) : ( 'closed' === $b ? t( 'Booking closed' ) : ( 'soon' === $b || ! offers( $c['id'] ) ? t( 'Booking opens soon' ) : from_price( $c ) ) ) );
}
function event_row( $c ) {
	$t = event_time( $c );
	echo '<li class="event"><a href="' . e( link_to( $c ) ) . '"><span class="event-art">';
	if ( $c['image'] ) {
		echo img( $c['image'], '', true );
	} else {
		$v = array( array( 'clay', '300 420 130 80' ), array( 'dark', '180 600 130 80' ), array( 'light', '280 640 130 80' ), array( 'dark', '290 470 130 80' ) )[ $c['id'] % 4 ];
		echo '<svg viewBox="' . $v[1] . '" preserveAspectRatio="xMidYMid slice" aria-hidden="true">' . terrain( $v[0] ) . '</svg>';
	}
	echo '<span class="event-date">' . ( $t ? '<b>' . date( 'j', $t ) . '</b>' . date( 'M Y', $t ) : e( f( $c, 'date_text', t( 'Date to follow' ) ) ) ) . '</span></span><span class="event-main"><span class="tag">' . e( f( $c, 'kind', t( 'Event' ) ) ) . '</span><strong>' . e( $c['title'] ) . '</strong><span class="event-text">' . e( $c['excerpt'] ) . '</span><span class="event-side"><span>' . icon( 'pin' ) . e( f( $c, 'city', f( $c, 'venue' ) ) ) . '</span><span>' . icon( 'ticket' ) . e( event_price( $c ) ) . '</span></span></span></a></li>';
}
/** One event as a printed ticket. The stub is a link to the booking form; site.js lets it be torn off. */
function pass_card( $c ) {
	$t = event_time( $c ); $live = event_open( $c ) && array_filter( offers( $c['id'] ), function ( $o ) { return $o['stock'] > 0; } );
		$list = ! $live && event_open( $c ) && offers( $c['id'] ) && f( $c, 'waitlist' );
		$do = $live ? t( 'Tear off to book' ) : ( 'cancelled' === f( $c, 'booking' ) ? t( 'Cancelled' ) : ( event_open( $c ) && offers( $c['id'] ) ? ( $list ? t( 'Fully booked: join the waiting list' ) : t( 'Fully booked' ) ) : t( 'See details' ) ) ); ?>
		<li class="pass"<?= $t ? ' data-day="' . date( 'Y-m-d', $t ) . '"' : '' ?>><div class="pass-main<?= $c['image'] ? ' has-photo' : '' ?>"><?php if ( $c['image'] ) : ?><span class="pass-photo"><?= img( $c['image'], '', true ) ?></span><?php endif; ?>
			<div class="pass-text"><p class="pass-kind"><?= e( f( $c, 'kind', t( 'Event' ) ) ) ?></p><h3><a href="<?= e( link_to( $c ) ) ?>"><?= e( $c['title'] ) ?></a></h3><p><?= e( $c['excerpt'] ) ?></p></div>
			<dl><?php foreach ( array( t( 'Where' ) => f( $c, 'city', f( $c, 'venue' ) ), t( 'Starts' ) => $t ? date( 'l, g:i a', $t ) : '', t( 'Price' ) => event_price( $c ) ) as $k => $v ) : if ( $v ) : ?><div><dt><?= $k ?></dt><dd><?= e( $v ) ?></dd></div><?php endif; endforeach; ?></dl></div>
			<a class="pass-stub" draggable="false" href="<?= e( link_to( $c ) . ( $live || $list ? '#book' : '' ) ) ?>"<?= $live ? ' data-tear' : '' ?>><?php if ( $t ) : ?><span class="pass-day"><?= date( 'j', $t ) ?></span><span class="pass-month"><?= date( 'F Y', $t ) ?></span><?php else : ?><span class="pass-month"><?= e( f( $c, 'date_text', t( 'Date to follow' ) ) ) ?></span><?php endif; ?><span class="pass-do"><?= $do ?><span class="sr">: <?= e( $c['title'] ) ?></span></span></a></li>
<?php
}
function book_card( $c ) {
	$a = f( $c, 'access', 'reference' );
	echo '<li class="book"><a href="' . e( link_to( $c ) ) . '">';
	cover( $c );
	echo '<strong>' . e( $c['title'] ) . '</strong><span>' . e( f( $c, 'author' ) ) . '</span><span class="book-access">' . e( 'buy' === $a ? from_price( $c ) : ( 'free' === $a ? t( 'Read free' ) : t( 'Reference' ) ) ) . '</span></a></li>';
}
/** A shelf of books. site.js turns them spine-out, so that one can be pulled from the row; without it they are plain covers. */
function shelf( $list ) {
	echo '<div class="shelf" data-shelf><ul class="books">';
	foreach ( $list as $c ) {
		$a    = f( $c, 'access', 'reference' );
		$tone = $c['image'] ? 'photo' : array( 'clay', 'dark', 'light', 'dark' )[ $c['id'] % 4 ];
		echo '<li class="book vol vol--' . $tone . ( 'photo' === $tone ? ' vol--' . array( 'clay', 'dark', 'light', 'dark' )[ $c['id'] % 4 ] : '' ) . '" style="--h:' . ( 84 + ( $c['id'] * 37 ) % 17 ) . '%;--w:' . min( 76, 48 + ( mb_strlen( $c['title'] ) * 7 ) % 28 ) . 'px"><a href="' . e( link_to( $c ) ) . '"><span class="vol-box"><span class="vol-spine" aria-hidden="true"><b>' . e( $c['title'] ) . '</b></span><span class="vol-face">';
		cover( $c );
		echo '</span></span><span class="vol-info"><strong>' . e( $c['title'] ) . '</strong><span>' . e( f( $c, 'author' ) ) . '</span><span class="vol-more">' . e( $c['excerpt'] ) . '</span><span class="book-access">' . e( 'buy' === $a ? from_price( $c ) : ( 'free' === $a ? t( 'Read free' ) : t( 'Reference' ) ) ) . '</span></span></a>' . ( book_buttons( $c ) ? '<div class="vol-do" hidden>' . book_buttons( $c ) . '</div>' : '' ) . '</li>';
	}
	echo '</ul><div class="shelf-say" aria-live="polite" hidden></div></div>';
}
/** Where a free book can be read and downloaded: read, pdf, here (is the PDF on this site?), size. */
function book_links( $c ) {
	if ( 'free' !== f( $c, 'access', 'reference' ) ) {
		return array( 'read' => '', 'pdf' => '', 'here' => false, 'size' => '' );
	}
	$m    = media( f( $c, 'pdf', 0 ) );
	$here = $m && ! $m['private'] && 'application/pdf' === $m['mime'] ? url( 'uploads/' . $m['file'] ) : '';
	$b    = $here ? (int) @filesize( ROOT . '/uploads/' . $m['file'] ) : 0;
	return array( 'read' => $here ? $here : f( $c, 'read_url' ), 'pdf' => $here ? $here : f( $c, 'pdf_url' ), 'here' => (bool) $here, 'size' => $b ? ( $b > 1e6 ? round( $b / 1048576, 1 ) . ' MB' : max( 1, round( $b / 1024 ) ) . ' KB' ) : '' );
}
/** Read and Download buttons. The reader opens over the page; without JavaScript, or on a phone, the PDF opens by itself. */
function book_buttons( $c, $size = false ) {
	$l = book_links( $c );
	$t = e( $c['title'] );
	return ( $l['read'] ? '<a class="btn"' . ( $l['here'] ? ' data-pdf="' . $t . '"' : ' rel="noopener"' ) . ' href="' . e( $l['read'] ) . '" aria-label="' . t( 'Read %s', $t ) . '">' . t( 'Read' ) . '</a> ' : '' )
		. ( $l['pdf'] ? '<a class="btn btn--line"' . ( $l['here'] ? ' download="' . e( $c['slug'] ) . '.pdf"' : ' rel="noopener"' ) . ' href="' . e( $l['pdf'] ) . '" aria-label="' . t( 'Download %s as a PDF', $t ) . '">' . t( 'Download' ) . ( $size && $l['size'] ? ' <small>' . e( $l['size'] ) . '</small>' : '' ) . '</a>' : '' );
}
function free_books() {
	return array_values( array_filter( books_in_order(), function ( $c ) { $l = book_links( $c ); return $l['read'] || $l['pdf']; } ) );
}
/** Free books as covers, with buttons to read or download each one. */
function free_shelf( $list ) {
	echo '<ul class="lib" data-lib>';
	foreach ( $list as $c ) {
		echo '<li><a class="lib-cover" href="' . e( link_to( $c ) ) . '" tabindex="-1" aria-hidden="true">';
		cover( $c );
		echo '</a><h3><a href="' . e( link_to( $c ) ) . '">' . e( $c['title'] ) . '</a></h3>' . ( f( $c, 'english' ) ? '<p class="lib-en">' . e( f( $c, 'english' ) ) . '</p>' : '' ) . '<p class="lib-lang">' . e( f( $c, 'language' ) ) . '</p><p class="lib-do">' . book_buttons( $c ) . '</p></li>';
	}
	echo '</ul>';
}
/** A few covers spread like a hand of cards. Choosing one brings its title and buttons up beneath the hand. */
function fan( $list ) {
	$free = free_books();
	$list = array_slice( $free ? $free : $list, 0, 5 );
	echo '<div class="fan-box" data-fan><ul class="fan">';
	foreach ( $list as $i => $c ) {
		echo '<li style="--i:' . ( $i - ( count( $list ) - 1 ) / 2 ) . '"><a href="' . e( link_to( $c ) ) . '" aria-label="' . e( $c['title'] ) . '">';
		cover( $c );
		echo '</a><div class="fan-info"><p><b>' . e( $c['title'] ) . '</b><span>' . e( implode( ', ', array_filter( array( f( $c, 'english' ), f( $c, 'language' ) ) ) ) ) . '</span></p><p class="btns">' . book_buttons( $c ) . '</p></div></li>';
	}
	echo '</ul><div class="fan-say" aria-live="polite" hidden></div></div>';
}
/** "67 books to read or download free", as a link. */
function free_line() {
	$n = count( free_books() );
	return $n ? '<p class="free-line"><a href="' . e( url( 'books/?access=free' ) ) . '">' . t( 1 === $n ? '%s book to read or download free' : '%s books to read or download free', $n ) . '</a></p>' : '';
}
function books_in_order() {
	$b = items( 'book' );
	usort( $b, function ( $x, $y ) { return $x['position'] <=> $y['position']; } );
	return $b;
}
function partner_ways() {
	return array_column( w( 'partners.ways.list' ), 'name' );
}
function product_card( $c ) {
	echo '<li><a href="' . e( link_to( $c ) ) . '">' . ( $c['image'] ? img( $c['image'], '', true ) : '<span class="person-blank" aria-hidden="true">N</span>' ) . '<strong>' . e( $c['title'] ) . '</strong><span class="sizes">' . e( implode( ', ', array_column( offers( $c['id'] ), 'name' ) ) ) . '</span><span>' . e( from_price( $c ) ) . '</span></a></li>';
}
/** One product on the shop floor: a colour block with its sizes and its own add button. An ordinary form without JavaScript. */
function stall( $c, $i, $away = false ) {
	$list = offers( $c['id'] );
	$live = array_filter( $list, function ( $o ) { return $o['stock'] > 0 && sellable( $o ); } );
	$m    = $c['image'] ? media( $c['image'] ) : null;
	$one  = 1 === count( $list );
	?>
	<li class="stall stall--<?= $i % 4 + 1 ?><?= $m && 'image/png' !== $m['mime'] ? ' stall--photo' : '' ?>" data-cat="<?= e( f( $c, 'category' ) ) ?>"<?= $away ? ' hidden' : '' ?>>
		<a class="stall-pic" draggable="false" href="<?= e( link_to( $c ) ) ?>" tabindex="-1" aria-hidden="true"><?= $c['image'] ? img( $c['image'], '', $i > 2 ) : '<span class="person-blank">N</span>' ?></a>
		<div class="stall-text"><h2><a href="<?= e( link_to( $c ) ) ?>"><?= e( $c['title'] ) ?></a></h2>
		<?php if ( ! $live ) : ?><p class="stall-price"><?= e( from_price( $c ) ) ?></p><p class="stall-none"><?= $list ? t( 'Out of stock at the moment.' ) : t( 'Not on sale yet.' ) ?></p><?php else : $first = reset( $live ); echo form_open( url( 'basket/add' ), 'stall-form' ); ?><input type="hidden" name="qty" value="1">
			<?php if ( $one ) : ?><input type="hidden" name="offer" value="<?= (int) $first['id'] ?>"><p class="stall-one"><?= e( $first['name'] ) ?></p><?php else : ?><fieldset><legend class="vh"><?= t( 'Size' ) ?></legend><?php foreach ( $list as $o ) : ?><label><input type="radio" name="offer" value="<?= (int) $o['id'] ?>" data-price="<?= e( money( $o['price'] ) ) ?>"<?= $o['id'] === $first['id'] ? ' checked' : '' ?><?= $o['stock'] > 0 ? '' : ' disabled' ?>><span><?= e( $o['name'] ) ?><?= $o['stock'] > 0 ? '' : '<span class="vh">' . t( ', sold out' ) . '</span>' ?></span></label><?php endforeach; ?></fieldset><?php endif; ?>
			<div class="stall-buy"><b class="stall-price"><?= e( $one || count( array_unique( array_column( $list, 'price' ) ) ) < 2 ? money( $first['price'] ) : from_price( $c ) ) ?></b><button class="btn"><?= t( 'Add to basket' ) ?><span class="vh">: <?= e( $c['title'] ) ?></span></button></div></form><?php endif; ?></div></li>
	<?php
}
/** The carrier bag with the last few things from the basket showing. */
function bag_art( $lines ) {
	?>
	<div class="bag-art" aria-hidden="true"><svg viewBox="0 0 200 190"><path class="bag-loop" d="M66 62V34a34 30 0 0 1 68 0v28"/><path class="bag-back" d="M20 60H180L186 190H14Z"/></svg><div class="bag-things"><?php foreach ( array_slice( $lines, -4 ) as $l ) : ?><span><?= img( $l['item']['image'] ) ?></span><?php endforeach; ?></div><svg class="bag-front" viewBox="0 0 200 190"><path d="M14 78H186L190 190H10Z"/><g transform="translate(100 172) scale(.155)"><?= rays() ?><circle r="292"/></g></svg></div>
	<?php
}
function person_card( $c ) {
	echo '<li class="person"><a href="' . e( link_to( $c ) ) . '">' . ( $c['image'] ? img( $c['image'], '', true ) : '<span class="person-blank" aria-hidden="true">' . e( mb_substr( $c['title'], 0, 1 ) ) . '</span>' ) . '<strong>' . e( $c['title'] ) . '</strong><span>' . e( f( $c, 'role' ) ) . '</span></a></li>';
}
function story_card( $c ) {
	$kind = 'article' === $c['type'] ? t( 'Article, %s', date( 'j F Y', strtotime( $c['published'] ?: $c['created'] ) ) ) : implode( ', ', array_filter( array( array( 'video' => t( 'Film' ), 'audio' => t( 'Audio' ), 'article' => t( 'Article' ) )[ f( $c, 'format', 'video' ) ], f( $c, 'duration' ) ) ) );
	echo '<li class="story"><a href="' . e( link_to( $c ) ) . '">' . img( $c['image'], '', true ) . '<strong>' . e( $c['title'] ) . '</strong><span>' . e( $kind ) . '</span></a></li>';
}
function people_in( $group ) {
	return array_filter( items( 'person' ), function ( $c ) use ( $group ) {
		return $group === f( $c, 'group', 'featured' );
	} );
}
/** Film that only loads from YouTube or Vimeo once someone presses play. */
function video( $link, $title ) {
	$src = '';
	if ( preg_match( '~(?:youtu\.be/|v=|embed/|shorts/|live/)([\w-]{11})~', $link, $m ) ) {
		$src = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&cc_load_policy=1';
	} elseif ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $link, $m ) ) {
		$src = 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1';
	}
	if ( $src ) {
		echo '<div class="video"><a href="' . e( $link ) . '" data-embed="' . e( $src ) . '" data-title="' . e( $title ) . '"><span class="video-play">' . t( 'Play film' ) . '</span></a></div>';
	} elseif ( $link ) {
		echo '<p><a class="btn" href="' . e( $link ) . '">' . t( 'Open the recording' ) . '</a></p>';
	}
}
function gallery( $ids ) {
	photo_wall( $ids );
}
/** Is this partnership running today? */
function partner_now( $c ) {
	$t = date( 'Y-m-d' );
	return ( ! f( $c, 'from' ) || f( $c, 'from' ) <= $t ) && ( ! f( $c, 'to' ) || f( $c, 'to' ) >= $t );
}
/** The conditions a community has chosen for its material. */
function tk_line( $c ) {
	if ( ! f( $c, 'tk_label' ) ) {
		return '';
	}
	return ' ' . t( 'Conditions of use: %s.', f( $c, 'tk_url' ) ? '<a href="' . e( f( $c, 'tk_url' ) ) . '">' . e( f( $c, 'tk_label' ) ) . '</a>' : e( f( $c, 'tk_label' ) ) );
}
function logos( $list ) {
	echo '<ul class="logos">';
	foreach ( $list as $c ) {
		$in = $c['image'] ? preg_replace( '/ alt="[^"]*"/', ' alt="' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), e( $c['title'] ) ) . '"', img( $c['image'], '', true ), 1 ) : e( $c['title'] );
		$in .= f( $c, 'kind' ) ? '<small>' . e( f( $c, 'kind' ) ) . '</small>' : '';
		echo '<li>' . ( f( $c, 'website' ) ? '<a href="' . e( f( $c, 'website' ) ) . '" rel="noopener">' . $in . '</a>' : $in ) . '</li>';
	}
	echo '</ul>';
}
function newsletter() {
	echo '<div id="newsletter">';
	show_flash( 'newsletter' );
	echo form_open( url( 'send' ), 'news' ) . trap() . '<input type="hidden" name="kind" value="newsletter"><input type="hidden" name="back" value="' . e( path() ) . '"><label for="news-email">' . we( 'menu.news.label' ) . '</label><div class="news-row"><input id="news-email" type="email" name="email" required autocomplete="email"><button class="btn">' . we( 'menu.news.b' ) . '</button></div></form></div>';
}
function facts( $list ) {
	echo '<dl class="facts">';
	foreach ( $list as $k => $v ) {
		echo $v ? '<div><dt>' . e( $k ) . '</dt><dd>' . nl2br( e( $v ) ) . '</dd></div>' : '';
	}
	echo '</dl>';
}
function options( $list, $now ) {
	foreach ( $list as $k => $l ) {
		echo '<option value="' . e( $k ) . '"' . ( (string) $k === (string) $now ? ' selected' : '' ) . '>' . e( $l ) . '</option>';
	}
}

/** The eight pillars: name, what it covers, icon, address, link words, purpose. */
function pillars() {
	return array_map( function ( $p ) {
		return array( $p['name'], $p['what'], $p['icon'], $p['to'], $p['b'], $p['why'] );
	}, w( 'home.pillars.list' ) );
}
/** For signed-in staff: a small bar on the public pages that opens the right editor. */
function staff_bar( $c ) {
	$links = array();
	if ( $c && can_edit( $c ) ) {
		$links[ 'Edit ' . $c['title'] ] = 'admin/edit/' . $c['type'] . '/' . $c['id'];
	}
	if ( can( 'pages' ) ) {
		$here = path();
		foreach ( site_pages() as $k => $p ) {
			if ( empty( $p[3] ) && ! isset( $p['plain'] ) && rtrim( $p[1], '/' ) === $here || ( 'basket' === $k && in_array( $here, array( 'basket', 'checkout' ), true ) ) ) {
				$links['Edit this page'] = 'admin/pages/' . $k;
			}
			if ( $c && isset( $p['show'] ) && $p['show'] === $c['type'] ) {
				$links['Edit shared wording'] = 'admin/pages/' . $k;
			}
		}
	}
	echo '<div class="staffbar" data-staff data-base="' . e( url( 'admin/pages/' ) ) . '"><link rel="stylesheet" href="' . e( asset( 'staff.css' ) ) . '">';
	foreach ( $links as $l => $u ) {
		echo '<a href="' . e( url( $u ) ) . '">' . e( $l ) . '</a>';
	}
	echo '<a href="' . e( url( 'admin/' ) ) . '">Admin panel</a></div><script src="' . e( asset( 'staff.js' ) ) . '" defer></script>';
}
