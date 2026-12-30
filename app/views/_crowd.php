<?php /** The five parts of the festival as one crowd seen from above. pages.js moves the people; without it this is a heading, five words and the notice. */ ?>
<section class="crowd" id="programme" data-crowd><div class="wrap crowd-top"><h2 class="big"><?= we( 'festival.programme.title' ) ?></h2><p><?= we( 'festival.programme.text' ) ?></p></div>
	<div class="crowd-ground"><canvas aria-hidden="true"></canvas></div>
	<div class="wrap crowd-foot"><ul><?php foreach ( array( 'music', 'fashion', 'food', 'film', 'memory' ) as $i => $w ) : ?><li><span data-part="<?= $w ?>"><?= e( w( 'festival.programme.parts' )[ $i ]['word'] ) ?></span></li><?php endforeach; ?></ul></div>
</section>
