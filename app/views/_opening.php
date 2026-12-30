<?php /** The opening of Our Story. The headline is ordinary text; site.js makes its letters answer the pointer. */ ?>
<header class="gen" data-gen>
	<svg class="head-bg" viewBox="40 440 420 180" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><?= terrain( 'light' ) ?></svg>
	<div class="wrap">
		<h1><?= we( 'story.opening.title' ) ?></h1>
		<p class="gen-lead"><?= we( 'story.opening.lead' ) ?></p>
		<ul class="gen-time"><?php foreach ( w( 'story.opening.points' ) as $x ) : ?><li><b><?= e( $x['strong'] ) ?></b> <?= e( $x['rest'] ) ?></li><?php endforeach; ?></ul>
	</div>
</header>
