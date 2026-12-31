<?php
/** The programmes as a player: one at a time, the sun as its progress ring, a timeline to press or drag. A programme's photograph fills the sun; otherwise a simple sign from its "Title artwork". Without JavaScript it is a plain list of blocks. Needs $shows. */
$sign = array(
	'sound'     => 'M32 7a8 8 0 0 1 8 8v15a8 8 0 0 1-16 0V15a8 8 0 0 1 8-8zM14 29a18 18 0 0 0 36 0M32 47v10M22 57h20',
	'spotlight' => 'M32 31a11 11 0 1 0 0-22 11 11 0 0 0 0 22zM11 56c0-13 9-19 21-19s21 6 21 19z',
	'journey'   => 'M32 6a26 26 0 1 0 0 52 26 26 0 0 0 0-52zM43 21l-6 16-16 6 6-16z',
	'lineage'   => 'M32 20a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM13 56a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM32 56a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM51 56a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM32 20v24M13 44V32h38v12',
	'echo'      => 'M8 11h48v33H30L18 55V44H8zM18 23h28M18 32h17',
	'place'     => 'M7 30L32 9l25 21M14 25v30h36V25M26 55V39h12v16',
); ?>
<section class="prog" data-prog aria-label="<?= t( 'Productions' ) ?>"><div class="prog-stage"><ul><?php foreach ( $shows as $i => $c ) : $k = f( $c, 'plate', 'sound' ); ?>
	<li class="prog-one tone-<?= $i % 6 ?>"><div class="prog-text"><h2><a href="<?= e( link_to( $c ) ) ?>"><?= e( $c['title'] ) ?></a></h2><p><?= e( $c['excerpt'] ) ?></p></div>
	<span class="prog-sign" aria-hidden="true"><?php if ( $c['image'] ) { echo img( $c['image'] ); } else { ?><svg viewBox="0 0 64 64"><path pathLength="1" d="<?= $sign[ $k ] ?? $sign['place'] ?>"/></svg><?php } ?></span></li><?php endforeach; ?></ul>
	<svg class="prog-sun" viewBox="-460 -460 920 920" aria-hidden="true"><?= rays() ?><circle r="292"/></svg></div></section>
