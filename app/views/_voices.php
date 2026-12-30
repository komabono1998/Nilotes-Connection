<?php /** Productions as one line that redraws itself. Each drawing is the "Title artwork" chosen in the staff area; a photograph replaces it. Without JavaScript it is a plain list. */ $shows = array_slice( $prods, 0, 6 ); if ( $shows ) : ?>
<section class="voice" id="stories" data-voice data-tone="0"><div class="wrap">
	<?php intro_of( 'home.voices' ); ?>
	<div class="voice-in">
		<?php require __DIR__ . '/_voicelist.php'; ?>
		<div class="voice-stage" aria-hidden="true"><canvas></canvas><div class="voice-say"><p></p><a class="btn" tabindex="-1" href="#"></a></div></div>
	</div>
</div></section>
<?php endif; ?>
