<?php
/** Who we are, beside a sun that rises with a photograph in it. Its rays count down to the next photograph. */
$ids = array_values( array_filter( array( w( 'home.who.photo' ), w( 'home.who.photo2' ), w( 'home.who.photo3' ), w( 'home.who.photo4' ) ) ) );
if ( count( $ids ) < 2 && past_edition() ) { // Only one chosen: borrow a few wide ones from the last edition.
	$skip = array_merge( $ids, array( setting( 'hero_image', 0 ) ), array_slice( (array) f( past_edition(), 'gallery', array() ), 0, 6 ) );
	foreach ( photos( array_diff( (array) f( past_edition(), 'gallery', array() ), $skip ) ) as $m ) {
		if ( count( $ids ) < 4 && $m['width'] > $m['height'] * 1.4 ) {
			$ids[] = $m['id'];
		}
	}
}
$set   = photos( $ids );
$lines = preg_split( '/(?<=[.!?])\s+/u', trim( w( 'home.who.title' ) ) ); ?>
<div class="who-text<?= $set ? ' has-sun' : '' ?>"><div class="who-words"><h2 class="big" data-lines><?php foreach ( $lines as $l ) : ?><span class="ln"><span><?= e( $l ) ?></span></span> <?php endforeach; ?></h2><p class="lead" data-read="soon"><?= we( 'home.who.lead' ) ?></p><p><?= we( 'home.who.text' ) ?></p><p><?= wbtn( 'home.who.b', 'btn btn--line' ) ?></p></div>
<?php if ( $set ) : ?><div class="dawn" data-dawn><div class="dawn-sky"><div class="dawn-sun"><svg viewBox="-430 -430 860 430" aria-hidden="true"><?= rays() ?></svg><div class="dawn-disc"><?php foreach ( $set as $i => $m ) : ?><div<?= $i ? '' : ' class="is-on"' ?>><?= img( $m['id'] ) ?></div><?php endforeach; ?></div></div></div><?php if ( count( $set ) > 1 ) : ?><button type="button" class="dawn-next" aria-label="<?= t( 'Next photograph' ) ?>" hidden></button><button type="button" class="dawn-stop" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path/></svg></button><?php endif; ?></div><?php endif; ?></div>
