<?php $ed = current_edition(); $film = setting( 'hero_video' ); $image = (int) setting( 'hero_image', 0 ); $desc = w( 'home.hero.lead' ); $com = items( 'community' ); $prods = items( 'production' ); $on = events();
$countries = array(); $by = array( 'Western' => array(), 'Eastern' => array(), 'Southern' => array() ); foreach ( $com as $c ) { $countries += array_flip( (array) f( $c, 'countries', array() ) ); $by[ f( $c, 'branch', 'Western' ) ][] = $c; }
$cities = $kinds = array(); foreach ( $on as $c ) { if ( f( $c, 'city' ) ) { $cities[ f( $c, 'city' ) ] = f( $c, 'city' ); } $kinds[ f( $c, 'kind', t( 'Event' ) ) ] = f( $c, 'kind', t( 'Event' ) ); } ?>
<?php $por = (int) setting( 'hero_portrait', 0 ); $soc = array_filter( array( 'YouTube' => setting( 'youtube' ), 'Instagram' => setting( 'instagram' ), 'Facebook' => setting( 'facebook' ), 'TikTok' => setting( 'tiktok' ), 'X' => setting( 'x' ) ) ); $next = $on[0] ?? null; ?>
<?php sec( 'home.hero' ); ?><section class="hero<?= $film || $image ? ' hero--film' : '' ?>">
	<?php if ( $film ) : ?><video class="hero-media" autoplay muted loop playsinline preload="metadata" poster="<?= e( media_url( $image ) ) ?>"><source src="<?= e( $film ) ?>" type="video/mp4"></video><button class="hero-pause" type="button"><?= t( 'Pause film' ) ?></button>
	<?php elseif ( $image ) : echo img( $image, 'hero-media', false, true ); endif; ?>
	<div class="hero-text"><h1><?= we( 'home.hero.title' ) ?></h1><p><?= we( 'home.hero.lead' ) ?></p><p class="btns"><?= wbtn( 'home.hero.a' ) ?> <?= wbtn( 'home.hero.b', 'btn btn--glass' ) ?></p></div>
	<?php if ( ! $film && ! $image ) : ?><div class="hero-art<?= media_url( $por ) ? ' has-portrait' : '' ?>"><?php if ( media_url( $por ) ) { echo '<svg class="sun" data-sun viewBox="-430 -430 860 430" aria-hidden="true">' . rays() . '<circle r="292" class="sun-disc"/></svg>' . img( $por, 'portrait', false, true ); } else { sun_map(); } ?></div><?php endif; ?>
	<?php require __DIR__ . '/_beads.php'; ?>
	<div class="hero-foot"><?php if ( $next ) : ?><a href="<?= e( link_to( $next ) ) ?>"><?= icon( 'calendar' ) ?><span><?= e( event_time( $next ) ? date( 'j F', event_time( $next ) ) : f( $next, 'date_text' ) ) ?>: <?= e( $next['title'] ) ?></span></a><?php endif; foreach ( $soc as $l => $u ) : ?><a href="<?= e( $u ) ?>" rel="noopener"><?= e( $l ) ?></a><?php endforeach; ?></div>
	<?php if ( ( $film || $image || $por ) && setting( 'hero_caption' ) ) : ?><p class="hero-cap"><?= e( setting( 'hero_caption' ) ) ?></p><?php endif; ?>
</section>
<?php sec_end(); ?><?php sec( 'home.finder' ); ?><?php if ( $on ) : ?><form class="finder" action="<?= e( url( 'experiences/' ) ) ?>" method="get"><div class="wrap"><h2><?= we( 'home.finder.title' ) ?></h2><p><label class="vh" for="q-t"><?= t( 'What' ) ?></label><select id="q-t" name="type"><option value=""><?= t( 'Any type' ) ?></option><?php options( $kinds, '' ); ?></select></p><p><label class="vh" for="q-c"><?= t( 'Where' ) ?></label><select id="q-c" name="city"><option value=""><?= t( 'Any city' ) ?></option><?php options( $cities, '' ); ?></select></p><button class="btn btn--dark"><?= icon( 'search' ) . t( 'Show events' ) ?></button></div></form><?php endif; ?>
<?php sec_end(); ?><?php sec( 'home.who' ); ?>
<section class="who"><div class="wrap"><?php require __DIR__ . '/_dawn.php'; ?>
<?php require __DIR__ . '/_tally.php'; ?></div></section>

<?php sec_end(); ?><?php sec( 'home.pillars' ); ?><?php require __DIR__ . '/_wheel.php'; ?>

<?php sec_end(); ?><?php sec( 'home.peoples' ); ?><?php require __DIR__ . '/_peoples.php'; ?>

<?php sec_end(); ?><?php sec( 'home.voices' ); ?><?php require __DIR__ . '/_voices.php'; ?>

<?php sec_end(); ?><?php sec( 'home.events' ); ?><?php require __DIR__ . '/_tickets.php'; ?>

<?php sec_end(); ?><?php sec( 'home.festival' ); ?><?php if ( $ed ) : ?><section class="rooted" data-roots><svg class="head-bg" viewBox="60 410 440 200" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><?= terrain( 'clay' ) ?></svg><?= sun_bg() ?><div class="wrap"><h2 class="rooted-word"><?= e( mb_strtoupper( $ed['title'] ) ) ?>.</h2><div class="rooted-in"><p class="rooted-when"><?= t( 'Nilotes Connection Festival, %s edition.', e( f( $ed, 'year' ) ) ) ?> <?= e( f( $ed, 'date_text' ) ) ?>, <?= e( f( $ed, 'venue' ) ) ?>.</p><div><p><?= e( $ed['excerpt'] ) ?></p><p class="btns"><?= wbtn( 'home.festival.a', 'btn btn--light' ) ?> <?= wbtn( 'home.festival.b', 'btn btn--glass' ) ?></p></div></div></div></section><?php endif; ?>

<?php sec_end(); ?><?php sec( 'home.highlights' ); $was = past_edition(); if ( $was ) : ?><section class="pad dark moments"><div class="wrap"><div class="intro"><div><h2><?= we( 'home.highlights.title' ) ?></h2><p><?= e( str_replace( '{year}', f( $was, 'year' ), w( 'home.highlights.text' ) ) ) ?></p></div><?php if ( w( 'home.highlights.b' ) ) : ?><a class="btn" href="<?= e( link_to( $was ) ) ?>"><?= we( 'home.highlights.b' ) ?></a><?php endif; ?></div></div><?php photo_strip( f( $was, 'gallery', array() ), link_to( $was ) ); ?></section><?php endif; ?>

<?php sec_end(); ?><?php sec( 'home.books' ); ?><section class="pad"><div class="wrap"><?php $b = items( 'book' ); usort( $b, function ( $x, $y ) { return $x['position'] <=> $y['position']; } ); intro_of( 'home.books' ); ?><?php shelf( array_slice( $b, 0, 7 ) ); ?></div></section>

<?php sec_end(); ?><?php sec( 'home.shop' ); ?><?php require __DIR__ . '/_rail.php'; ?>

<?php sec_end(); ?><?php sec( 'home.partner' ); ?><?php require __DIR__ . '/_build.php'; ?><?php sec_end(); ?><?php sections_out( 'home' ); ?>
