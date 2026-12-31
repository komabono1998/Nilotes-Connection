<?php
/** The eight pillars as a wheel that can be spun, clicked, or driven from the keyboard. Without JavaScript it is a plain list. */
$pil = pillars();
$pt  = function ( $r, $deg ) {
	return round( $r * cos( deg2rad( $deg ) ), 1 ) . ' ' . round( $r * sin( deg2rad( $deg ) ), 1 );
}; ?>
<section class="pad dark wheel-sec" id="pillars"><div class="wrap">
	<div class="wheel-in" data-wheel>
		<div class="wheel-head"><h2 class="big"><?= we( 'home.pillars.title' ) ?></h2><p><?= we( 'home.pillars.text' ) ?></p></div>
		<div class="wheel-box"><svg class="wheel" viewBox="-500 -500 1000 1000" role="tablist" aria-label="<?= t( 'The eight pillars' ) ?>">
			<circle r="486" class="wheel-rim"/>
			<g data-spin><?php foreach ( $pil as $i => $p ) : ?><path class="seg" data-i="<?= $i ?>" transform="rotate(<?= $i * 45 ?>)" d="M<?= $pt( 236, -20.6 ) ?>L<?= $pt( 466, -21.6 ) ?>A466 466 0 0 1 <?= $pt( 466, 21.6 ) ?>L<?= $pt( 236, 20.6 ) ?>A236 236 0 0 0 <?= $pt( 236, -20.6 ) ?>Z"/><?php endforeach; ?></g>
			<?php foreach ( $pil as $i => $p ) : $w = explode( ' & ', $p[0] ); $w = 2 === count( $w ) ? array( $w[0] . ' &', $w[1] ) : explode( ' ', $p[0], 2 ); $w += array( 1 => '' ); ?>
			<g class="seg-tab" role="tab" id="tab-<?= $i ?>" aria-controls="pil-<?= $i ?>" aria-selected="<?= $i ? 'false' : 'true' ?>" aria-label="<?= e( $p[0] ) ?>" tabindex="<?= $i ? -1 : 0 ?>" data-i="<?= $i ?>" transform="translate(<?= $pt( 352, $i * 45 ) ?>)"><circle r="88" class="seg-focus"/><path class="seg-icon" transform="translate(-30 -66) scale(2.5)" d="<?= icon( $p[2], true ) ?>"/><text class="seg-name" text-anchor="middle"><tspan x="0" y="28"><?= e( $w[0] ) ?></tspan><tspan x="0" y="54"><?= e( $w[1] ) ?></tspan></text></g><?php endforeach; ?>
			<g data-rays><g transform="scale(.5)"><?= rays() ?></g></g>
			<circle r="136" class="wheel-core"/><path class="wheel-big" data-big transform="translate(-60 -60) scale(5)" d="<?= icon( $pil[0][2], true ) ?>"/>
			<path class="wheel-mark" data-mark d="M500 -20L474 0L500 20Z"/>
		</svg></div>
		<div class="wheel-side"><?php foreach ( $pil as $i => $p ) : $has = preg_split( '/, | and /', rtrim( $p[1], '.' ) ); ?>
			<div class="pil<?= $i ? '' : ' is-on' ?>" id="pil-<?= $i ?>" role="tabpanel" aria-labelledby="tab-<?= $i ?>"><p class="pil-n"><?= t( '%s of %s', '<b>' . ( $i + 1 ) . '</b>', count( $pil ) ) ?></p><h3><?= e( $p[0] ) ?></h3><p class="pil-why"><?= e( $p[5] ) ?></p><ul><?php foreach ( $has as $h ) : ?><li><?= e( mb_strtoupper( mb_substr( $h, 0, 1 ) ) . mb_substr( $h, 1 ) ) ?></li><?php endforeach; ?></ul><p><a class="btn" href="<?= e( href( $p[3] ) ) ?>"><?= e( $p[4] ) ?></a></p></div><?php endforeach; ?>
			<div class="wheel-btns"><button type="button" data-go="-1" aria-label="<?= t( 'Previous pillar' ) ?>"><?= icon( 'left' ) ?></button><button type="button" data-go="1" aria-label="<?= t( 'Next pillar' ) ?>"><?= icon( 'right' ) ?></button><button type="button" class="wheel-auto" data-auto-spin><?= t( 'Pause' ) ?></button></div>
		</div>
	</div>
</div></section>
