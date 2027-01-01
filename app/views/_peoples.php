<?php /** The people on a map that travels. Needs $by: communities grouped by language branch. Without JavaScript it is a plain list. */
$geo = require dirname( __DIR__ ) . '/lib/geo.php'; $all = array_merge( ...array_values( $by ) ); ?>
<section class="trek" id="peoples" data-trek aria-label="<?= t( 'The peoples of the Nilotic world' ) ?>">
	<div class="trek-map" aria-hidden="true"><img src="<?= e( asset( 'terrain-light.webp' ) ) ?>" alt="" loading="lazy"><svg><g><path class="trek-land" d="<?= $geo['land'] ?>"/><path class="trek-trib" d="<?= $geo['trib'] ?>"/><path class="trek-river" d="<?= $geo['main'] ?>"/></g></svg><div class="trek-pins"><?php foreach ( array( 'South Sudan' => array( 6.9, 28.6 ), 'Ethiopia' => array( 7.4, 38.4 ), 'Uganda' => array( .95, 31.3 ), 'Kenya' => array( .3, 38.2 ), 'Tanzania' => array( -5.2, 32.8 ), 'DR Congo' => array( 1.6, 28.6 ) ) as $n => $p ) : list( $x, $y ) = xy( $p[0], $p[1] ); ?><span class="trek-land-name" data-x="<?= $x ?>" data-y="<?= $y ?>"><?= e( t( $n ) ) ?></span><?php endforeach; ?><?php foreach ( $all as $c ) : if ( is_numeric( f( $c, 'lat' ) ) && is_numeric( f( $c, 'lng' ) ) ) : list( $x, $y ) = xy( (float) f( $c, 'lat' ), (float) f( $c, 'lng' ) ); ?>
		<span class="trek-pin<?= 'left' === f( $c, 'label_side' ) ? ' is-left' : '' ?>" data-pin="<?= (int) $c['id'] ?>" data-x="<?= $x ?>" data-y="<?= $y ?>"><i></i><b><?= e( $c['title'] ) ?></b></span><?php endif; endforeach; ?></div><svg class="trek-sun" viewBox="-450 -450 900 900"><?= rays() ?></svg></div>
	<div class="trek-text">
		<h2 class="big"><?= we( 'home.peoples.title' ) ?></h2>
		<div class="trek-panels" aria-live="polite">
			<div class="trek-intro"><p><?= we( 'home.peoples.text' ) ?></p><p><?= wbtn( 'home.peoples.b' ) ?></p></div>
			<?php foreach ( $all as $c ) : ?><article data-story="<?= (int) $c['id'] ?>"><h3><?= e( $c['title'] ) ?></h3><p><?= e( $c['excerpt'] ) ?></p><dl><?php foreach ( array( t( 'They call themselves' ) => f( $c, 'self_name' ) !== $c['title'] ? f( $c, 'self_name' ) : '', t( 'Language' ) => f( $c, 'language' ), t( 'A greeting' ) => f( $c, 'greeting' ), t( 'Home' ) => f( $c, 'homelands' ) ) as $k => $v ) : if ( $v ) : ?><div><dt><?= e( $k ) ?></dt><dd><?= e( $v ) ?></dd></div><?php endif; endforeach; ?></dl><p><a class="btn" href="<?= e( link_to( $c ) ) ?>"><?= t( 'Read about the %s', e( $c['title'] ) ) ?></a></p></article>
			<?php endforeach; ?>
		</div>
		<button type="button" class="trek-all" hidden><?= t( 'See the whole map' ) ?></button>
	</div>
	<div class="trek-index"><?php foreach ( $by as $k => $list ) : if ( $list ) : ?><div style="--n:<?= count( $list ) ?>"><h3><?= '' === $k ? t( 'Language to be confirmed' ) : ( 'Central Sudanic' === $k ? t( 'Central Sudanic languages' ) : t( '%s Nilotic languages', t( $k ) ) ) ?></h3><ul><?php foreach ( $list as $c ) : ?><li><button type="button" aria-pressed="false" data-go="<?= (int) $c['id'] ?>"><?= e( $c['title'] ) ?></button></li><?php endforeach; ?></ul></div><?php endif; endforeach; ?></div>
</section>
