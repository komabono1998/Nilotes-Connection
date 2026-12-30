<?php
/** Ways to work with us: a ruled grid with one tile that glides to the chosen way. Every cell is a link to the letter below, so it works without JavaScript. Needs $ways. */
$signs = array(
	'M8 22h48v32H8zM24 22v-8h16v8M8 36h48M32 32v8',                                              // a briefcase
	'M10 18c0-10 44-10 44 0s-44 10-44 0zM10 18l8 34c4 6 24 6 28 0l8-34M16 25l9 30M32 26v31M48 25l-9 30', // a drum
	'M32 56C20 42 14 34 14 25a18 18 0 0 1 36 0c0 9-6 17-18 31zM32 32a7 7 0 1 0 0-14 7 7 0 0 0 0 14z',   // a place
	'M7 13h50v34H7zM22 56h20M27 22l13 8-13 8z',                                                   // a screen
	'M8 24L32 9l24 15zM14 31v18M26 31v18M38 31v18M50 31v18M8 55h48',                              // a public building
	'M8 26v14h10l28 13V13L18 26zM18 40l5 15h7l-4-12M53 26v14',                                    // a loudhailer
); ?>
<section class="wayf" data-wayf><div class="wrap"><h2 class="big"><?= we( 'partners.ways.title' ) ?></h2>
<ul><?php foreach ( $ways as $i => $w ) : ?><li><a data-way="<?= e( $w ) ?>" href="<?= e( url( 'partners/?interest=' . rawurlencode( $w ) . '#partner' ) ) ?>"><svg class="wayf-sign" viewBox="0 0 64 64" aria-hidden="true"><path pathLength="1" d="<?= $signs[ $i % count( $signs ) ] ?>"/></svg><strong><?= e( $w ) ?></strong><span class="wayf-go"><?= we( 'partners.ways.b' ) ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg></span></a></li><?php endforeach; ?></ul></div></section>
