<?php
$type = $p2;
if ( ! isset( types()[ $type ] ) || ! type_access( $type ) ) {
	deny();
}
$name = types()[ $type ];
$all  = 'all' === type_access( $type );

if ( 'list' === $p1 ) {
	$s    = get( 's' );
	$list = array_filter( array_map( 'unpack_item', rows( 'SELECT * FROM content WHERE type=?' . ( $s ? ' AND title LIKE ?' : '' ) . ' ORDER BY ' . ( in_array( $type, array( 'event', 'episode', 'article' ), true ) ? 'id DESC' : 'title' ), $s ? array( $type, '%' . addcslashes( $s, '%_\\' ) . '%' ) : array( $type ) ) ), function ( $c ) use ( $all ) {
		return $all || can_edit( $c ) || (int) $c['author'] === (int) user()['id'];
	} );
	page( 'list', array( 'title' => $name[1], 'type' => $type, 'list' => $list, 's' => $s ) );
}

$new = 'new' === $p3;
$c   = $new ? array( 'id' => 0, 'type' => $type, 'slug' => '', 'title' => '', 'excerpt' => '', 'body' => '', 'image' => 0, 'status' => 'draft', 'position' => 0, 'sample' => 0, 'data' => array(), 'author' => user()['id'] ) : unpack_item( row( 'SELECT * FROM content WHERE id=? AND type=?', array( (int) $p3, $type ) ) );
if ( $new && 'person' === $type && in_array( get( 'group' ), array( 'team', 'board' ), true ) ) {
	$c['data']   = array( 'group' => get( 'group' ) ); // From “Add a person” in the page editor.
	$c['status'] = $all ? 'published' : 'draft';
}
if ( ! $c ) {
	page( 'message', array( 'title' => 'Not found', 'words' => 'It may have been deleted.' ) );
}
if ( $new ? 'review' === type_access( $type ) : ! can_edit( $c ) ) {
	if ( ! $new && (int) $c['author'] === (int) user()['id'] ) {
		page( 'message', array( 'title' => $c['title'], 'words' => 'This has been published, so an editor makes any further changes.' ) );
	}
	deny();
}
$decide = $new ? can( 'consent' ) : can_decide( $c );

function clean_field( $f, $v ) {
	$line = is_array( $v ) ? '' : clean_line( $v );
	switch ( $f[1] ) {
		case 'textarea':
			return is_array( $v ) ? '' : clean_text( $v );
		case 'url':
			return preg_match( '~^https?://[^\s<>"]+$~i', $line ) ? $line : '';
		case 'number':
			return '' === $line ? '' : (string) (int) preg_replace( '/\D/', '', $line );
		case 'date':
			return preg_match( '/^\d{4}-\d\d-\d\d$/', $line ) ? $line : '';
		case 'datetime':
			return preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d/', $line ) ? substr( $line, 0, 16 ) : '';
		case 'select':
			return isset( $f[2][ $line ] ) ? $line : (string) key( $f[2] );
		case 'checkbox':
			return $line ? '1' : '';
		case 'rel1':
		case 'media':
		case 'private':
			return (int) $line ? (int) $line : '';
		case 'rel':
			return array_values( array_filter( array_map( 'intval', (array) $v ) ) );
		case 'gallery':
			return array_values( array_filter( array_map( 'intval', explode( ',', $line ) ) ) );
		case 'tags':
			return array_values( array_unique( array_filter( array_map( 'trim', explode( ',', $line ) ) ) ) );
		case 'rows':
			$out = array();
			foreach ( (array) $v as $r ) {
				$o = array();
				foreach ( $f[2] as $k => $l ) {
					$o[ $k ] = is_string( $r[ $k ] ?? null ) ? clean_line( $r[ $k ] ) : '';
				}
				if ( implode( '', $o ) ) {
					$out[] = $o;
				}
			}
			return $out;
	}
	return $line;
}

if ( is_post() && 'delete' === post( 'do' ) ) {
	if ( ! $all || $new ) {
		deny();
	}
	if ( val( 'SELECT id FROM order_items WHERE content_id=?', array( $c['id'] ) ) ) {
		flash( 'top', 'This has bookings or orders, so it cannot be deleted. Change its status to Draft to hide it.' );
		go( "admin/edit/$type/{$c['id']}" );
	}
	q( 'DELETE FROM offers WHERE content_id=?', array( $c['id'] ) );
	q( 'DELETE FROM content WHERE id=?', array( $c['id'] ) );
	flash( 'top', $c['title'] . ' was deleted.', true );
	go( "admin/list/$type" );
}
if ( is_post() ) {
	$in     = is_array( $_POST['f'] ?? null ) ? $_POST['f'] : array();
	$fields = type_fields( $type );
	$data   = $c['data'];
	$was    = f( $c, 'consent', 'not_asked' );
	$said   = array();
	foreach ( $fields as $k => $f ) {
		$locked = ! $decide && isset( $fields['consent'] ) && ( 0 === strpos( $k, 'consent' ) || 'access' === $k );
		if ( 'offers' !== $f[1] && array_key_exists( $k, $in ) && ! $locked ) {
			$data[ $k ] = clean_field( $f, $in[ $k ] );
		}
	}
	$title = mb_substr( post( 'title' ), 0, 250 );
	if ( ! $title ) {
		$title  = 'Untitled';
		$said[] = 'Add a title.';
	}
	if ( isset( $fields['consent'] ) ) {
		if ( 'approved' === ( $data['consent'] ?? '' ) && empty( $data['consent_by'] ) ) {
			$data['consent'] = 'requested';
			$said[]          = 'Approval was not recorded: enter the name of the person who approved it.';
		}
		$data += array( 'consent' => 'not_asked', 'access' => 'public' );
	}
	$status = $c['status'];
	if ( $all ) {
		$status = in_array( post( 'status' ), array( 'draft', 'pending', 'published' ), true ) ? post( 'status' ) : $status;
	} elseif ( 'own' === type_access( $type ) ) {
		$status = 'pending' === post( 'status' ) ? 'pending' : 'draft';
	}
	$next = array( 'type' => $type, 'status' => 'published', 'data' => $data ) + $c;
	if ( isset( $fields['consent'] ) ) {
		$now = $data['consent'];
		if ( 'refused' === $now && 'draft' !== $status ) {
			$status = 'draft';
			$said[] = 'The community has refused, so this is not public.';
		} elseif ( 'review' === type_access( $type ) && 'approved' === $now && 'requested' === $was && 'pending' === $status && is_public( $next ) ) {
			$status = 'published'; // An editor checked it and sent it to the community; their approval publishes it.
			$said[] = 'Approved and published.';
		} elseif ( 'published' === $status && ! is_public( $next ) ) {
			$status = 'pending';
			$said[] = 'Not published yet: this needs the community’s approval and public access first.';
		}
	}
	$slug = $all && post( 'slug' ) ? slugify( post( 'slug' ) ) : ( $c['slug'] ? $c['slug'] : slugify( $title ) );
	for ( $n = 2, $s = $slug; val( 'SELECT id FROM content WHERE type=? AND slug=? AND id<>?', array( $type, $slug, $c['id'] ) ); $n++ ) {
		$slug = $s . '-' . $n;
	}
	if ( 'page' === $type && in_array( $slug, array( 'admin', 'assets', 'uploads', 'app', 'storage', 'basket', 'checkout', 'order', 'ticket', 'search', 'people', 'stories', 'book', 'send', 'our-story', 'partners', 'festival', 'the-people', 'stories-media', 'articles', 'experiences', 'books', 'shop' ), true ) ) {
		$slug .= '-page';
	}
	$body = is_string( $_POST['body'] ?? null ) ? clean_text( $_POST['body'] ) : (string) $c['body'];
	$save = array( 'title' => $title, 'slug' => $slug, 'excerpt' => mb_substr( post( 'excerpt' ), 0, 600 ), 'body' => $body, 'image' => (int) post( 'image' ), 'position' => (int) post( 'position' ), 'status' => $status, 'data' => json_encode( $data, JSON_UNESCAPED_UNICODE ), 'updated' => now() );
	if ( 'published' === $status && empty( $c['published'] ) ) {
		$save['published'] = now();
	}
	db()->beginTransaction();
	if ( $new ) {
		$id = insert( 'content', $save + array( 'type' => $type, 'author' => user()['id'], 'created' => now() ) );
	} else {
		$id = $c['id'];
		update( 'content', $save, $id );
	}
	if ( isset( $fields['offers'] ) && isset( $_POST['offers'] ) ) {
		save_offers( $id, $_POST['offers'], 'event' === $type );
	}
	if ( isset( $fields['consent'] ) && $data['consent'] !== $was ) {
		insert( 'consent_log', array( 'content_id' => $id, 'user' => user()['name'], 'was' => $was, 'became' => $data['consent'], 'named' => $data['consent_by'] ?? '', 'note' => $data['consent_note'] ?? '', 'created' => now() ) );
	}
	db()->commit();
	if ( isset( $fields['consent'] ) && $data['consent'] !== $was && 'requested' === $data['consent'] ) {
		foreach ( rows( "SELECT * FROM users WHERE role='reviewer' AND active=1" ) as $r ) {
			if ( array_intersect( item_communities( array( 'id' => $id ) + $next ), array_map( 'intval', json_decode( (string) $r['communities'], true ) ?: array() ) ) ) {
				send_mail( $r['email'], 'Please review: ' . $title, '<p>Hello ' . e( $r['name'] ) . ',</p><p>Nilotes Connection would like your decision on material about your community. The full text is not shown publicly until you approve it.</p><p><a href="' . e( full_url( "admin/edit/$type/$id" ) ) . '">Read it and decide</a></p>' );
			}
		}
	}
	flash( 'top', $said ? implode( ' ', $said ) : ( 'published' === $status ? ( 'person' === $type && ! is_public( $next ) ? 'Saved, but not shown yet: tick that this person has agreed to appear.' : 'Saved. It is on the website.' ) : ( 'pending' === $status ? 'Saved and waiting for review.' : 'Saved as a draft.' ) ), ! $said || 'Approved and published.' === $said[0] );
	go( "admin/edit/$type/$id" );
}
page( 'edit', array( 'title' => $new ? 'Add ' . strtolower( $name[0] ) : $c['title'], 'c' => $c, 'type' => $type, 'new' => $new, 'all' => $all, 'decide' => $decide ) );
