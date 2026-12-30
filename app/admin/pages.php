<?php
/** The page editor: wording, pictures, order and visibility of every section, with a live preview. */
need( 'pages' );
require_once __DIR__ . '/_page.php';
$pages = site_pages();

if ( ! $p2 ) {
	page( 'pagelist', array( 'title' => 'Pages', 'pages' => $pages ) );
}
if ( ! isset( $pages[ $p2 ] ) ) {
	page( 'message', array( 'title' => 'Page not found', 'words' => 'Choose a page from the menu.' ) );
}
$d = $pages[ $p2 ];

if ( is_post() ) {
	$do = post( 'do' );
	if ( 'draft' === $do ) {
		list( $map, $set ) = read_page_form( $p2 );
		$_SESSION['draft'] = array( 'page' => $p2, 'map' => $map + $set );
		http_response_code( 204 );
		exit;
	}
	if ( 'save' === $do ) {
		list( $map, $set ) = read_page_form( $p2 );
	} elseif ( 'reset' === $do ) {
		$map = $set = array();
		foreach ( site_fields() as $k => $f ) {
			if ( 0 === strpos( $k, $p2 . '.' ) && isset( $f['set'] ) ) {
				$set[ '#' . $f['set'] ] = setting( $f['set'] ); // Pictures, films and figures are kept.
			}
		}
	} elseif ( 'restore' === $do ) {
		$was = array_values( array_filter( (array) setting( 'site_was', array() ), function ( $v ) use ( $p2 ) { return $v['p'] === $p2 && $v['id'] === post( 'version' ); } ) );
		if ( ! $was ) {
			go( 'admin/pages/' . $p2 );
		}
		$map = $was[0]['map'];
		$set = $was[0]['set'];
	} else {
		go( 'admin/pages/' . $p2 );
	}
	save_page( $p2, $map, $set );
	unset( $_SESSION['draft'] );
	flash( 'top', array( 'save' => 'Saved. The website is up to date.', 'reset' => 'This page has its original wording and order again.', 'restore' => 'The earlier version is back on the website.' )[ $do ], true );
	go( 'admin/pages/' . $p2 . ( preg_match( '/^[a-z0-9]+$/', post( 'at' ) ) ? '#' . post( 'at' ) : '' ) );
}
unset( $_SESSION['draft'] );
$show = $d[1];
if ( isset( $d['show'] ) ) {
	$one  = items( $d['show'] );
	$show = $one ? substr( link_to( $one[0] ), strlen( BASE ) + 1 ) : '';
}
page( 'pageedit', array( 'title' => $d[0], 'wide' => true, 'p' => $p2, 'd' => $d, 'show' => $show, 'was' => array_filter( (array) setting( 'site_was', array() ), function ( $v ) use ( $p2 ) { return $v['p'] === $p2; } ) ) );
