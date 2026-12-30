<?php
need( 'media' );
$json = 'json' === get( 'as' );
albums_ready();
if ( is_post() ) {
	if ( 'delete' === post( 'do' ) ) {
		$m = media( (int) post( 'id' ) );
		if ( $m && ( 'contributor' !== user()['role'] || (int) $m['author'] === (int) user()['id'] ) ) {
			foreach ( array_filter( array( $m['file'], $m['small'] ) ) as $f ) {
				@unlink( ( $m['private'] ? STORE . '/files/' : ROOT . '/uploads/' ) . basename( $f ) );
			}
			q( 'DELETE FROM media WHERE id=?', array( $m['id'] ) );
			flash( 'top', 'Deleted.', true );
		}
		go( 'admin/media' );
	}
	if ( 'save' === post( 'do' ) ) {
		update( 'media', array( 'alt' => mb_substr( post( 'alt' ), 0, 250 ), 'caption' => mb_substr( post( 'caption' ), 0, 490 ), 'album' => mb_substr( post( 'album' ), 0, 60 ) ), (int) post( 'id' ) );
		flash( 'top', 'Saved.', true );
		go( 'admin/media' );
	}
	list( $id, $err ) = save_upload( $_FILES['file'] ?? array( 'error' => 4 ), (bool) post( 'private' ), post( 'alt' ), post( 'caption' ) );
	if ( $json ) {
		header( 'Content-Type: application/json' );
		echo json_encode( $id ? media_row( media( $id ) ) : array( 'error' => $err ) );
		exit;
	}
	flash( 'top', $err ? $err : 'Uploaded.', ! $err );
	go( 'admin/media' );
}
function media_row( $m ) {
	return array( 'id' => (int) $m['id'], 'title' => $m['title'], 'image' => ! $m['private'] && 0 === strpos( $m['mime'], 'image/' ) ? url( 'uploads/' . ( $m['small'] ? $m['small'] : $m['file'] ) ) : '' );
}
if ( $json ) {
	header( 'Content-Type: application/json' );
	echo json_encode( array_map( 'media_row', rows( 'SELECT * FROM media WHERE private=? ORDER BY id DESC LIMIT 300', array( get( 'private' ) ? 1 : 0 ) ) ) );
	exit;
}
page( 'medialist', array( 'title' => 'Photographs & files', 'list' => rows( 'SELECT * FROM media ORDER BY id DESC LIMIT 300' ) ) );
