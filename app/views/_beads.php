<?php
/** Quick links as beads on a cord that hangs from the logo. Pointing at a bead shows what is behind it. */
$peek = function ( $q ) { // A picture and one true line about the page behind the link.
	$to = trim( explode( '#', $q['to'] )[0], '/' );
	$at = strpos( $q['to'], '#' );
	switch ( $to ) {
		case 'festival':
			$c = current_edition();
			return array( $c['image'], implode( ', ', array_filter( array( f( $c, 'date_text' ), f( $c, 'venue' ) ) ) ) );
		case 'books':
			$b = free_books();
			return array( $b ? $b[0]['image'] : w( 'books.head.photo' ), $b ? t( 1 === count( $b ) ? '%s book to read or download free' : '%s books to read or download free', count( $b ) ) : w( 'books.head.lead' ), $b ? 'thing' : '' );
		case 'shop':
			$p = array_values( array_filter( items( 'product' ), function ( $c ) { return $c['image']; } ) );
			return array( $p ? $p[0]['image'] : w( 'shop.head.photo' ), w( 'home.shop.text' ), $p ? 'thing' : '' );
		case 'partners':
			return false !== $at ? array( 0, setting( 'phone' ) ? t( 'Send us a message or call %s', setting( 'phone' ) ) : t( 'Send us a message' ) ) : array( w( 'partners.head.photo' ), w( 'partners.head.title' ) );
		case 'our-story':
			return array( w( 'story.photos.p1' ), '' );
	}
	$k = array( 'the-people' => 'people', 'stories-media' => 'media', 'experiences' => 'events', 'articles' => 'articles' )[ $to ] ?? '';
	return $k ? array( w( $k . '.head.photo' ), w( $k . '.head.title' ) ) : array( 0, '' );
}; ?>
<nav class="rail-nav" aria-label="<?= t( 'Quick links' ) ?>" data-beads><ul><?php foreach ( w( 'home.hero.quick' ) as $q ) : $x = $peek( $q ); $line = ! empty( $q['note'] ) ? $q['note'] : $x[1]; $pic = $x[0] ? img( $x[0], '', true ) : ''; ?><li><a href="<?= e( href( $q['to'] ) ) ?>"><i class="bead"><?= icon( 'right' ) ?></i><span><?= e( $q['label'] ) ?></span></a><?php if ( $pic || $line ) : ?><div class="bead-peek<?= 'thing' === ( $x[2] ?? '' ) ? ' is-thing' : '' ?>" aria-hidden="true"><?= $pic ?><?= $line ? '<p>' . e( mb_strimwidth( $line, 0, 96, '…' ) ) . '</p>' : '' ?></div><?php endif; ?></li><?php endforeach; ?></ul></nav>
