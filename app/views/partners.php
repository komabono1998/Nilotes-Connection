<?php $title = 'Partners'; sec( 'partners.head' ); head_block( w( 'partners.head.title' ), w( 'partners.head.lead' ), array(), '', w( 'partners.head.photo' ) ); sec_end();
$ways = partner_ways(); $about = get( 'about' ); ?>
<?php sec( 'partners.ways' ); ?><?php require __DIR__ . '/_ways.php'; ?><?php sec_end(); ?><?php sec( 'partners.figures' ); ?>
<?php if ( setting( 'figures' ) ) : ?><section class="pad"><div class="wrap"><dl class="figures"><?php foreach ( setting( 'figures' ) as $f ) : ?><div><dt><?= e( $f['label'] ) ?></dt><dd><?= e( $f['value'] ) ?></dd></div><?php endforeach; ?></dl></div></section><?php endif;
sec_end(); sec( 'partners.logos' );
$now = array_filter( items( 'partner' ), function ( $c ) { return ! f( $c, 'to' ) || f( $c, 'to' ) >= date( 'Y-m-d' ); } ); if ( $now ) : ?><section class="pad"><div class="wrap"><h2 class="big"><?= we( 'partners.logos.title' ) ?></h2><?php logos( $now ); ?></div></section><?php endif; ?>
<?php sec_end(); ?><?php sec( 'partners.talk' ); ?><?php require __DIR__ . '/_talk.php'; ?><?php sec_end(); ?><?php sections_out( 'partners' ); ?>
