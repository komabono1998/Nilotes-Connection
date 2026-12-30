<?php /** The values as six beads on one strand. Without JavaScript, or on a phone, it is a plain upright strand. */ ?>
<section class="strand" id="values" data-strand>
	<div class="wrap"><h2 class="big"><?= we( 'story.values.title' ) ?></h2></div>
	<div class="strand-stage">
		<svg class="strand-line" aria-hidden="true"><path/><g></g></svg>
		<ul><?php $i = 0; foreach ( $values as $k => $v ) : $i++; ?>
			<li class="bead-<?= $i ?>"><h3><button type="button" aria-expanded="true" aria-controls="value-<?= $i ?>"><span><?= e( $k ) ?></span></button></h3><p id="value-<?= $i ?>"><?= e( $v ) ?></p></li><?php endforeach; ?>
		</ul>
	</div>
</section>
