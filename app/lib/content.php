<?php
/** Reading content. Everything a visitor sees passes through is_public(). */
function unpack_item( $r ) {
	if ( $r ) {
		$r['id']   = (int) $r['id'];
		$r['image'] = (int) $r['image'];
		$r['data'] = $r['data'] ? json_decode( $r['data'], true ) : array();
	}
	return $r;
}
/** One field of an item. */
function f( $item, $key, $default = '' ) {
	$v = $item['data'][ $key ] ?? '';
	return '' === $v || null === $v || array() === $v ? $default : $v;
}
/** Any item, public or not. Staff screens only, or follow with is_public(). */
function item( $id ) {
	static $seen = array();
	$id = (int) $id;
	if ( ! array_key_exists( $id, $seen ) ) {
		$seen[ $id ] = $id ? unpack_item( row( 'SELECT * FROM content WHERE id=?', array( $id ) ) ) : null;
	}
	return $seen[ $id ];
}
function item_by_slug( $type, $slug ) {
	return unpack_item( row( 'SELECT * FROM content WHERE type=? AND slug=?', array( $type, $slug ) ) );
}
/** All public items of a type. */
function items( $type ) {
	static $seen = array();
	if ( ! isset( $seen[ $type ] ) ) {
		$order = array( 'production' => 'position, title', 'person' => 'position, title', 'partner' => 'position, title', 'product' => 'position, title', 'episode' => 'published DESC, id DESC', 'article' => 'published DESC, id DESC' );
		$seen[ $type ] = array_values( array_filter( array_map( 'unpack_item', rows( "SELECT * FROM content WHERE type=? AND status='published' ORDER BY " . ( $order[ $type ] ?? 'title' ), array( $type ) ) ), 'is_public' ) );
	}
	return $seen[ $type ];
}
/** "Western Nilotic", "Central Sudanic", or nothing while a community's branch is not confirmed. */
function branch_name( $b ) {
	return in_array( $b, array( 'Western', 'Eastern', 'Southern' ), true ) ? t( '%s Nilotic', t( $b ) ) : ( $b ? t( $b ) : '' );
}
/** Communities by language branch, in a fixed order. The last group holds those whose branch is not confirmed. */
function by_branch( $list ) {
	$by = array( 'Western' => array(), 'Eastern' => array(), 'Southern' => array(), 'Central Sudanic' => array(), '' => array() );
	foreach ( $list as $c ) {
		$b          = (string) f( $c, 'branch' );
		$by[ isset( $by[ $b ] ) ? $b : '' ][] = $c;
	}
	return array_filter( $by );
}
function related( $type, $key, $id ) {
	return array_values( array_filter( items( $type ), function ( $c ) use ( $key, $id ) {
		return in_array( (int) $id, array_map( 'intval', (array) f( $c, $key, array() ) ), true );
	} ) );
}
/** Public items from a list of ids, in that order. */
function pick( $ids ) {
	return array_values( array_filter( array_map( 'item', (array) $ids ), function ( $c ) {
		return $c && is_public( $c );
	} ) );
}
function link_to( $c ) {
	$base = types()[ $c['type'] ][2];
	return url( ( $base ? $base . '/' : '' ) . $c['slug'] . '/' );
}

/* ---- Consent ---- */
function consented( $c ) {
	return 'approved' === f( $c, 'consent' ) && 'public' === f( $c, 'access', 'public' );
}
/** Items that may not be published at all without the community's approval. */
function needs_consent( $c ) {
	return 'archive' === $c['type'] || ( 'episode' === $c['type'] && f( $c, 'has_material' ) );
}
function is_public( $c ) {
	return $c && 'published' === $c['status']
		&& ! ( needs_consent( $c ) && ! consented( $c ) )
		&& ! ( 'refused' === f( $c, 'consent' ) )
		&& ! ( 'person' === $c['type'] && ! f( $c, 'permission' ) );
}
function item_communities( $c ) {
	return 'community' === $c['type'] ? array( $c['id'] ) : array_map( 'intval', (array) f( $c, 'communities', array() ) );
}
function consent_states() {
	return array( 'not_asked' => 'Not asked yet', 'requested' => 'With the community', 'changes' => 'Changes requested', 'approved' => 'Approved', 'refused' => 'Refused' );
}

/* ---- Pictures and files ---- */
function media( $id ) {
	static $seen = array();
	$id = (int) $id;
	if ( ! array_key_exists( $id, $seen ) ) {
		$seen[ $id ] = $id ? row( 'SELECT * FROM media WHERE id=?', array( $id ) ) : null;
	}
	return $seen[ $id ];
}
function media_url( $id ) {
	$m = media( $id );
	return $m && ! $m['private'] ? url( 'uploads/' . $m['file'] ) : '';
}
function img( $id, $class = '', $small = false, $eager = false ) {
	$m = media( $id );
	if ( ! $m || $m['private'] || 0 !== strpos( $m['mime'], 'image/' ) ) {
		return '';
	}
	$src = $small && $m['small'] ? $m['small'] : $m['file'];
	return '<img src="' . e( url( 'uploads/' . $src ) ) . '"' . ( $m['small'] ? ' srcset="' . e( url( 'uploads/' . $m['small'] ) ) . ' 800w, ' . e( url( 'uploads/' . $m['file'] ) ) . ' ' . (int) $m['width'] . 'w" sizes="' . ( $small ? '(max-width: 800px) 50vw, 400px' : '100vw' ) . '"' : '' ) . ' alt="' . e( $m['alt'] ) . '"' . ( $m['width'] ? ' width="' . (int) $m['width'] . '" height="' . (int) $m['height'] . '"' : '' ) . ( $class ? ' class="' . e( $class ) . '"' : '' ) . ( $eager ? '' : ' loading="lazy"' ) . '>';
}
/** Save an uploaded file. Returns [id, error]. */
function save_upload( $f, $private = false, $alt = '', $caption = '' ) {
	if ( empty( $f['tmp_name'] ) || UPLOAD_ERR_OK !== $f['error'] ) {
		return array( 0, in_array( $f['error'] ?? 4, array( 1, 2 ), true ) ? 'That file is larger than this server allows (' . ini_get( 'upload_max_filesize' ) . ').' : 'Choose a file first.' );
	}
	$kinds = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'video/mp4' => 'mp4', 'application/pdf' => 'pdf', 'application/epub+zip' => 'epub' );
	$mime  = ( new finfo( FILEINFO_MIME_TYPE ) )->file( $f['tmp_name'] );
	if ( ! isset( $kinds[ $mime ] ) || ( $private && ! in_array( $kinds[ $mime ], array( 'pdf', 'epub' ), true ) ) ) {
		return array( 0, $private ? 'Use a PDF or EPUB file.' : 'Use a photograph (JPG, PNG, WebP), MP3, MP4 or PDF.' );
	}
	$title = pathinfo( clean_line( $f['name'] ), PATHINFO_FILENAME );
	$name  = date( 'Y-m' ) . '-' . slugify( $title ) . '-' . strtolower( code( 6 ) );
	$dir   = $private ? STORE . '/files' : ROOT . '/uploads';
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir, 0775, true );
	}
	$file = $name . '.' . $kinds[ $mime ];
	if ( ! ( is_uploaded_file( $f['tmp_name'] ) ? move_uploaded_file( $f['tmp_name'], "$dir/$file" ) : copy( $f['tmp_name'], "$dir/$file" ) ) ) {
		return array( 0, 'The file could not be saved. Check that the uploads folder is not read-only.' );
	}
	$w = $h = 0;
	$small = '';
	if ( 0 === strpos( $mime, 'image/' ) ) {
		$size = getimagesize( "$dir/$file" );
		list( $w, $h ) = $size ? $size : array( 0, 0 );
		if ( $w && function_exists( 'imagecreatetruecolor' ) && 'image/gif' !== $mime && $w * $h < 60e6 ) {
			list( $w, $h ) = resize_image( "$dir/$file", "$dir/$file", $mime, 2000 );
			if ( $w > 900 ) {
				$small = $name . '-800.' . $kinds[ $mime ];
				resize_image( "$dir/$file", "$dir/$small", $mime, 800 );
			}
		}
	}
	return array( insert( 'media', array( 'file' => $file, 'title' => mb_substr( $title, 0, 180 ), 'alt' => mb_substr( $alt, 0, 250 ), 'caption' => mb_substr( $caption, 0, 490 ), 'mime' => $mime, 'width' => $w, 'height' => $h, 'small' => $small, 'private' => $private ? 1 : 0, 'author' => user()['id'] ?? 0, 'created' => now() ) ), '' );
}
/** Shrink a picture to $max pixels wide, right way up and without location data. */
function resize_image( $from, $to, $mime, $max ) {
	ini_set( 'memory_limit', '512M' );
	$make = array( 'image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp' );
	$im   = $make[ $mime ]( $from );
	if ( 'image/jpeg' === $mime && function_exists( 'exif_read_data' ) ) {
		$x   = @exif_read_data( $from );
		$deg = array( 3 => 180, 6 => -90, 8 => 90 )[ $x['Orientation'] ?? 1 ] ?? 0;
		$im  = $deg ? imagerotate( $im, $deg, 0 ) : $im;
	}
	$w  = imagesx( $im );
	$h  = imagesy( $im );
	$nw = min( $w, $max );
	$nh = (int) round( $h * $nw / $w );
	$n  = imagecreatetruecolor( $nw, $nh );
	imagealphablending( $n, false );
	imagesavealpha( $n, true );
	imagecopyresampled( $n, $im, 0, 0, 0, 0, $nw, $nh, $w, $h );
	'image/jpeg' === $mime ? imagejpeg( $n, $to, 82 ) : ( 'image/png' === $mime ? imagepng( $n, $to, 8 ) : imagewebp( $n, $to, 82 ) );
	return array( $nw, $nh );
}

/* ---- Events ---- */
function event_time( $c, $which = 'start' ) {
	return f( $c, $which ) ? (int) strtotime( f( $c, $which ) ) : 0;
}
function event_over( $c ) {
	$t = event_time( $c, 'end' );
	$t = $t ? $t : ( event_time( $c ) ? event_time( $c ) + 21600 : 0 );
	return $t && $t < time();
}
function event_open( $c ) {
	return is_public( $c ) && 'open' === f( $c, 'booking', 'soon' ) && ! event_over( $c );
}
function when( $c ) {
	return event_time( $c ) ? date( 'l j F Y, g:i a', event_time( $c ) ) : f( $c, 'date_text', t( 'Date to be confirmed' ) );
}
function max_qty( $c ) {
	return 'event' === $c['type'] ? max( 1, (int) f( $c, 'max_qty', 10 ) ) : 20;
}
/** Upcoming events soonest first with unconfirmed dates last, or past events. */
function events( $past = false ) {
	$out = array_filter( items( 'event' ), function ( $c ) use ( $past ) {
		return event_over( $c ) === $past || ( ! $past && ! event_over( $c ) );
	} );
	usort( $out, function ( $a, $b ) use ( $past ) {
		$x = event_time( $a ) ? event_time( $a ) : PHP_INT_MAX;
		$y = event_time( $b ) ? event_time( $b ) : PHP_INT_MAX;
		return $past ? $y <=> $x : $x <=> $y;
	} );
	return $out;
}
function current_edition() {
	$all = items( 'edition' );
	usort( $all, function ( $a, $b ) {
		return (int) f( $b, 'year' ) <=> (int) f( $a, 'year' );
	} );
	return $all[0] ?? null;
}
