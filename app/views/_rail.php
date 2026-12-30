<?php /** Merchandise on a shop rail. A picture with a clear background (PNG) hangs as it is; a photograph hangs from a clip. */ $goods = array_slice( items( 'product' ), 0, 3 ); if ( $goods ) : ?>
<?php $ground = w( 'home.shop.photo' ) ? str_replace( ' alt="', ' data-alt="', img( w( 'home.shop.photo' ), 'rail-ground' ) ) : ''; ?><section class="shop-rail<?= $ground ? ' has-ground' : '' ?>" id="merchandise" data-shoprail><?= str_replace( '<img ', '<img alt="" ', $ground ) ?><div class="wrap"><?php intro_of( 'home.shop' ); ?></div>
	<div class="hang-view"><ul><?php foreach ( $goods as $c ) : $m = media( $c['image'] ); ?>
		<li><a class="hang<?= $m && 'image/png' === $m['mime'] ? '' : ' hang--photo' ?>" draggable="false" href="<?= e( link_to( $c ) ) ?>"><svg class="hang-hook" viewBox="0 0 60 84" aria-hidden="true"><path d="M30 84V58C30 50 50 46 50 28A20 20 0 1 0 10 28"/></svg><span class="hang-item"><?= $c['image'] ? img( $c['image'], '', true ) : '<span class="person-blank" aria-hidden="true">N</span>' ?><span class="hang-tag"><strong><?= e( $c['title'] ) ?></strong><span><?= e( from_price( $c ) ) ?></span></span></span></a></li>
	<?php endforeach; ?></ul></div>
</section>
<?php endif; ?>
