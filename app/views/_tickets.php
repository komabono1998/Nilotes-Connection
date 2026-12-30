<?php /** The next three events as printed tickets. The stub is an ordinary link to the booking form; site.js lets it be torn off. */ ?>
<section class="admit" id="events" data-admit><div class="wrap">
	<?php intro_of( 'home.events' ); ?>
	<ul class="admit-list"><?php array_map( 'pass_card', array_slice( $on, 0, 3 ) ); ?></ul>
</div></section>
