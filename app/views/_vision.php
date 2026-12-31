<?php /** Vision and mission on one stage. A sun slides between them; without JavaScript both sides are open. */ ?>
<section class="vmx is-vision" id="vision" data-vmx aria-label="<?= we( 'story.vision.v_title' ) ?>">
	<div class="vmx-p vmx-v">
		<svg class="head-bg" viewBox="150 470 330 190" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><?= terrain( 'dark' ) ?></svg>
		<svg class="vmx-sun" data-sun viewBox="-430 -430 860 430" aria-hidden="true"><?= rays() ?><circle r="292"/></svg>
		<h2 class="vmx-tab"><button type="button" aria-expanded="true" aria-controls="vmx-v" data-side="vision"><span><?= we( 'story.vision.v_title' ) ?></span></button></h2>
		<div class="vmx-in" id="vmx-v">
			<p class="vmx-big"><?= we( 'story.vision.v_start' ) ?></p>
			<ul class="vmx-aims"><?php foreach ( w( 'story.vision.v_aims' ) as $x ) : ?><li><b><?= e( $x['strong'] ) ?></b> <?= e( $x['rest'] ) ?></li><?php endforeach; ?></ul>
			<p class="vmx-end"><?= we( 'story.vision.v_end' ) ?></p>
		</div>
	</div>
	<div class="vmx-p vmx-m">
		<svg class="vmx-sun" data-sun viewBox="-430 -430 860 430" aria-hidden="true"><?= rays() ?><circle r="292"/></svg>
		<h2 class="vmx-tab"><button type="button" aria-expanded="true" aria-controls="vmx-m" data-side="mission"><span><?= we( 'story.vision.m_title' ) ?></span></button></h2>
		<div class="vmx-in" id="vmx-m">
			<p class="vmx-verbs"><?= we( 'story.vision.m_to' ) ?> <?= and_list( array_column( w( 'story.vision.m_verbs' ), 'word' ), function ( $x, $after ) { return '<span data-verb>' . e( $x ) . ( ', ' === $after ? ',</span> ' : '</span>' . $after ); } ) ?></p>
			<p class="vmx-end"><?= we( 'story.vision.m_mid' ) ?></p>
			<ul class="vmx-how"><?= and_list( array_column( w( 'story.vision.m_how' ), 'word' ), function ( $x, $after ) { return '<li>' . e( $x ) . '<i>' . ( $after ? $after : '.' ) . '</i></li>'; } ) ?></ul>
		</div>
	</div>
	<div class="vmx-bar" aria-hidden="true"><span class="vmx-knob"><svg viewBox="-450 -450 900 900"><?= rays() ?><circle r="292"/><path d="M-70 -95L-165 0L-70 95M70 -95L165 0L70 95"/></svg></span></div>
</section>
