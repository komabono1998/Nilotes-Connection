<?php
/** Photographs: albums, the wall that opens full screen, and the highlights strip. Movement is in pages.js. */

/** Adds the album column on a site set up before albums existed. */
function albums_ready() {
	if ( ! row( "SHOW COLUMNS FROM media LIKE 'album'" ) ) {
		db()->exec( "ALTER TABLE media ADD album VARCHAR(60) NOT NULL DEFAULT ''" );
	}
}
/** The public photographs among these numbers, in order. */
function photos( $ids, $max = 0 ) {
	$out = array();
	foreach ( (array) $ids as $i ) {
		$m = media( $i );
		if ( $m && ! $m['private'] && 0 === strpos( $m['mime'], 'image/' ) ) {
			$out[] = $m;
		}
	}
	return $max ? array_slice( $out, 0, $max ) : $out;
}
function photo_words( $m ) {
	return $m['caption'] ? $m['caption'] : $m['alt'];
}
/** Rows of photographs in their own shapes. With $pick, buttons show one album at a time. $page: where the full set is. */
function photo_wall( $ids, $pick = false, $max = 0, $page = '' ) {
	$list = photos( $ids, $max );
	if ( ! $list ) {
		return;
	}
	$albums = array_count_values( array_filter( array_map( function ( $m ) { return $m['album'] ?? ''; }, $list ) ) );
	echo '<div class="pwall" data-wall>';
	if ( $pick && count( $albums ) > 1 ) {
		echo '<div class="pwall-pick" role="group" aria-label="' . t( 'Show' ) . '" hidden><button type="button" data-album="" aria-pressed="true">' . t( 'All' ) . ' <small>' . count( $list ) . '</small></button>';
		foreach ( $albums as $a => $n ) {
			echo '<button type="button" data-album="' . e( $a ) . '" aria-pressed="false">' . e( $a ) . ' <small>' . (int) $n . '</small></button>';
		}
		echo '</div>';
	}
	echo '<ul>';
	foreach ( $list as $m ) {
		$r = $m['width'] && $m['height'] ? round( $m['width'] / $m['height'], 3 ) : 1.5;
		echo '<li style="--r:' . $r . '" data-album="' . e( $m['album'] ?? '' ) . '"><a id="photo-' . (int) $m['id'] . '" href="' . e( $page ? $page . '#photo-' . $m['id'] : url( 'uploads/' . $m['file'] ) ) . '" data-full="' . e( url( 'uploads/' . $m['file'] ) ) . '" data-words="' . e( photo_words( $m ) ) . '">' . img( $m['id'], '', true ) . '</a></li>';
	}
	echo '</ul></div>';
}
/** Tall slices side by side; the one you point at or reach with Tab opens. */
function photo_strip( $ids, $page, $max = 6 ) {
	echo '<ul class="pstrip" data-pstrip>';
	foreach ( photos( $ids, $max ) as $i => $m ) {
		echo '<li' . ( $i ? '' : ' class="is-open"' ) . '><a href="' . e( $page . '#photo-' . $m['id'] ) . '">' . img( $m['id'] ) . '<span>' . e( photo_words( $m ) ) . '</span></a></li>';
	}
	echo '</ul>';
}
/** The newest edition before the current one that has photographs. */
function past_edition() {
	$now  = current_edition();
	$list = array_filter( items( 'edition' ), function ( $c ) use ( $now ) { return $c['id'] !== $now['id'] && photos( f( $c, 'gallery', array() ) ); } );
	usort( $list, function ( $a, $b ) { return (int) f( $b, 'year' ) <=> (int) f( $a, 'year' ); } );
	return $list[0] ?? null;
}
