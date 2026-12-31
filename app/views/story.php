<?php $title = t( 'Our Story' );
$values  = array_column( w( 'story.values.list' ), 'text', 'name' ); ?>
<?php sec( 'story.opening' ); ?><?php require __DIR__ . '/_opening.php'; ?><?php sec_end(); ?>
<?php sec( 'story.photos' ); require __DIR__ . '/_moments.php'; sec_end(); ?>
<?php sec( 'story.vision' ); ?><?php require __DIR__ . '/_vision.php'; ?><?php sec_end(); ?>
<?php sec( 'story.values' ); ?><?php require __DIR__ . '/_strand.php'; ?><?php sec_end(); ?>
<?php sec( 'story.pillars' ); ?><?php require __DIR__ . '/_wheel.php'; ?><?php sec_end(); ?>
<?php sec( 'story.team' ); ?><?php $team = people_in( 'team' ); $board = people_in( 'board' ); if ( $team || $board || setting( 'governance' ) ) : ?>
<section class="pad" id="team"><div class="wrap"><?php if ( $team ) : ?><h2 class="big"><?= we( 'story.team.title' ) ?></h2><ul class="persons"><?php array_map( 'person_card', $team ); ?></ul><?php endif; if ( $board || setting( 'governance' ) ) : ?><h2 class="big"><?= we( 'story.team.g_title' ) ?></h2><div class="prose"><?= text( setting( 'governance' ) ) ?></div><ul class="persons"><?php array_map( 'person_card', $board ); ?></ul><?php endif; ?></div></section>
<?php elseif ( can( 'pages' ) ) : ?><section class="pad" id="team"><div class="wrap"><p class="staff">Only staff see this. Your leadership team and governance will appear here. <a href="<?= e( url( 'admin/pages/story#team' ) ) ?>">Add them now</a></p></div></section><?php endif; ?><?php sec_end(); ?><?php sections_out( 'story' ); ?>
