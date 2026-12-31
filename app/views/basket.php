<?php
/** The basket: one dark panel with the total, one clear list. pages.js saves changes as they are made and lets a removal be undone; without JavaScript it is an ordinary form. */
$title = t( 'Basket' ); $private = true; $lines = basket_lines(); $sum = array_sum( array_column( $lines, 'total' ) ); $n = array_sum( array_column( $lines, 'qty' ) );
$pic = function ( $c ) { if ( 'book' === $c['type'] ) { cover( $c ); } elseif ( $c['image'] ) { echo img( $c['image'] ); } else { echo '<span class="person-blank">N</span>'; } };
$offer = array(); // An empty basket shows a few things that can go in it.
if ( ! $lines ) {
	foreach ( array_merge( items( 'product' ), items( 'book' ) ) as $c ) {
		$live = array_values( array_filter( offers( $c['id'] ), function ( $o ) { return $o['stock'] > 0 && sellable( $o ); } ) );
		if ( $live && count( $offer ) < 4 ) {
			$offer[] = array( $c, $live );
		}
	}
} ?>
<section class="cart<?= $lines || $offer ? '' : ' cart--bare' ?>" data-cart data-add="<?= e( url( 'basket/add' ) ) ?>">
<?php if ( ! $lines ) : ?>
	<div class="cart-head"><h1 class="big"><?= we( 'basket.basket.title' ) ?></h1><p class="cart-count"><?= we( 'basket.basket.empty' ) ?></p><p class="btns"><?= wbtn( 'basket.basket.a' ) ?> <?= wbtn( 'basket.basket.b', 'btn btn--line' ) ?></p></div>
	<div class="cart-sum"><div class="cart-bag" aria-hidden="true"><?php bag_art( array() ); ?></div></div>
	<?php if ( $offer ) : ?><div class="cart-list"><?php show_flash( 'basket' ); ?><h2><?= we( 'basket.basket.offer' ) ?></h2><ul class="cart-rows"><?php foreach ( $offer as list( $c, $live ) ) : $one = 1 === count( offers( $c['id'] ) ); ?>
		<li><a class="cart-pic" href="<?= e( link_to( $c ) ) ?>" tabindex="-1" aria-hidden="true"><?php $pic( $c ); ?></a><div class="cart-what"><a href="<?= e( link_to( $c ) ) ?>"><?= e( $c['title'] ) ?></a><small><?= e( from_price( $c ) ) ?></small></div>
		<?php if ( $one ) : echo form_open( url( 'basket/add' ), 'cart-put' ); ?><input type="hidden" name="qty" value="1"><input type="hidden" name="offer" value="<?= (int) $live[0]['id'] ?>"><button class="btn btn--line"><?= t( 'Add to basket' ) ?><span class="vh">: <?= e( $c['title'] ) ?></span></button></form><?php else : ?><a class="btn btn--line cart-put" href="<?= e( link_to( $c ) ) ?>"><?= 'product' === $c['type'] ? t( 'Choose a size' ) : t( 'See the editions' ) ?><span class="vh">: <?= e( $c['title'] ) ?></span></a><?php endif; ?></li><?php endforeach; ?></ul></div>
	<?php else : show_flash( 'basket' ); endif; ?>
<?php else : ?>
	<div class="cart-head"><h1 class="big"><?= we( 'basket.basket.title' ) ?></h1><p class="cart-count"><?= t( 1 === (int) $n ? '%s item in your basket' : '%s items in your basket', (int) $n ) ?></p></div>
	<?= form_open( url( 'basket/update' ), 'cart-form' ) ?><div class="cart-list"><?php show_flash( 'basket' ); ?><ul class="basket cart-rows" data-basket><?php foreach ( $lines as $l ) : $c = $l['item']; ?>
		<li data-id="<?= (int) $l['offer']['id'] ?>" data-price="<?= (int) $l['offer']['price'] ?>"><a class="cart-pic" href="<?= e( link_to( $c ) ) ?>" tabindex="-1" aria-hidden="true"><?php $pic( $c ); ?></a><div class="cart-what"><a href="<?= e( link_to( $c ) ) ?>"><?= e( $c['title'] ) ?></a><small><?= e( $l['offer']['name'] ) ?>, <?= e( money( $l['offer']['price'] ) ) ?></small></div><label><span class="vh"><?= t( 'How many: %s', e( $c['title'] ) ) ?></span><input type="number" min="0" max="<?= max( 1, min( max_qty( $c ), (int) $l['offer']['stock'] ) ) ?>" name="qty[<?= (int) $l['offer']['id'] ?>]" value="<?= (int) $l['qty'] ?>"></label><b><?= e( money( $l['total'] ) ) ?></b><button class="plain" name="remove" value="<?= (int) $l['offer']['id'] ?>"><?= t( 'Remove' ) ?><span class="vh">: <?= e( $c['title'] ) ?></span></button></li><?php endforeach; ?></ul>
		<p class="cart-more"><a href="<?= e( href( w( 'basket.basket.b_to' ) ) ) ?>"><?= we( 'basket.basket.b' ) ?></a></p></div>
	<div class="cart-sum"><p class="total" role="status"><?= t( 'Total: %s', e( money( $sum ) ) ) ?></p><p class="btns"><button class="btn" name="next" value="1"><?= we( 'basket.basket.next' ) ?></button> <button class="btn btn--line cart-save"><?= t( 'Update basket' ) ?></button></p><div class="cart-bag" aria-hidden="true"><?php bag_art( $lines ); ?></div></div></form>
<?php endif; ?></section>
