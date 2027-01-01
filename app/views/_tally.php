<?php /** Four figures that open to show what they count. Needs $com, $countries, $prods. */
$names = function ( $list ) { return array_map( function ( $c ) { return array( $c['title'], link_to( $c ) ); }, $list ); };
$tally = array(
	array( w( 'home.who.year' ), w( 'home.who.n1' ), array_map( function ( $y ) { return array( (string) $y, '' ); }, range( max( (int) w( 'home.who.year' ), (int) date( 'Y' ) - 60 ), max( (int) w( 'home.who.year' ), (int) date( 'Y' ) ) ) ) ),
	array( count( $com ), w( 'home.who.n2' ), $names( $com ) ),
	array( count( $countries ), w( 'home.who.n3' ), array_map( function ( $n ) { return array( $n, '' ); }, array_keys( $countries ) ) ),
	array( count( $prods ), w( 'home.who.n4' ), $names( $prods ) ),
); ?>
<ul class="tally" data-tally><?php foreach ( $tally as $i => $t ) : ?><li><button type="button" aria-expanded="true" aria-controls="tally-<?= $i ?>"><b><?= e( $t[0] ) ?></b><span><?= e( $t[1] ) ?></span></button><div class="tally-open<?= count( $t[2] ) > 16 ? ' tally-open--many' : '' ?>" id="tally-<?= $i ?>"><ul><?php foreach ( $t[2] as $n ) : ?><li><?= $n[1] ? '<a href="' . e( $n[1] ) . '">' . e( $n[0] ) . '</a>' : e( $n[0] ) ?></li><?php endforeach; ?></ul></div></li><?php endforeach; ?></ul>
