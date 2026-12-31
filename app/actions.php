<?php
/** Forms sent by visitors. Included by index.php. */
$back = trim( preg_replace( '/[^a-z0-9\/\-]/', '', post( 'back' ) ), '/' );
$back = $back ? $back . '/' : '';
$who  = array( 'name' => mb_substr( post( 'name' ), 0, 150 ), 'email' => mb_substr( post( 'email' ), 0, 180 ), 'phone' => mb_substr( post( 'phone' ), 0, 40 ), 'optin' => post( 'optin' ) ? 1 : 0 );
$mail = (bool) filter_var( $who['email'], FILTER_VALIDATE_EMAIL );
$tel  = strlen( preg_replace( '/\D/', '', $who['phone'] ) ) >= 7;
$late = t( 'The page had been open too long. Please try again.' );
$slow = t( 'Too many attempts. Please wait ten minutes and try again.' );

switch ( $a ) {
	case 'send':
		$kind = post( 'kind' );
		if ( ! in_array( $kind, array( 'newsletter', 'partner', 'interest', 'waitlist' ), true ) ) {
			not_found();
		}
		$form = in_array( $kind, array( 'interest', 'waitlist' ), true ) ? 'book' : $kind;
		$to   = $back . '#' . $form;
		$msg  = mb_substr( clean_text( is_string( $_POST['message'] ?? '' ) ? ( $_POST['message'] ?? '' ) : '' ), 0, 5000 );
		$err  = ! csrf_ok() ? $late : ( post( 'website' ) || ! throttle( 'send', 12 ) ? $slow : ( ! $mail ? t( 'Enter a working email address, such as name@example.com.' ) : ( 'partner' === $kind && ( ! $who['name'] || ! $msg ) ? t( 'Tell us your name and what you have in mind.' ) : '' ) ) );
		if ( $err ) {
			flash( $form, $err );
			go( $to );
		}
		$about = (int) post( 'about' );
		if ( 'partner' === $kind || ! val( 'SELECT id FROM leads WHERE kind=? AND email=? AND about=?', array( $kind, $who['email'], $about ) ) ) {
			insert( 'leads', array( 'kind' => $kind, 'name' => $who['name'], 'email' => $who['email'], 'org' => mb_substr( post( 'org' ), 0, 180 ), 'interest' => mb_substr( post( 'interest' ), 0, 110 ), 'message' => $msg, 'about' => $about, 'created' => now() ) );
			if ( 'partner' === $kind && setting( 'notify', setting( 'email' ) ) ) {
				send_mail( setting( 'notify', setting( 'email' ) ), t( 'New enquiry from %s', $who['name'] ), '<p>' . e( $who['name'] . ', ' . post( 'org' ) ) . '<br>' . e( $who['email'] ) . '<br>' . e( post( 'interest' ) ) . '</p><p>' . nl2br( e( $msg ) ) . '</p>', array(), $who['email'] );
			}
		}
		flash( $form, w( 'words.sent.' . $kind ), true );
		go( $to );

	case 'book':
		$o  = row( 'SELECT * FROM offers WHERE id=?', array( (int) post( 'offer' ) ) );
		$ev = item( (int) post( 'event' ) );
		if ( ! $ev || 'event' !== $ev['type'] ) {
			not_found();
		}
		$to  = types()['event'][2] . '/' . $ev['slug'] . '/#book';
		$c   = $o ? sellable( $o ) : null;
		$qty = (int) post( 'qty' );
		$err = ! csrf_ok() ? $late : ( post( 'website' ) || ! throttle( 'book', 20 ) ? $slow : ( ! event_open( $ev ) ? t( 'Booking is not open for this event.' ) : ( ! $c || $c['id'] !== $ev['id'] || $qty < 1 || $qty > max_qty( $ev ) ? t( 'Choose a ticket type and how many you need.' ) : ( ! $who['name'] || ! $mail || ! $tel ? t( 'Enter your name, a working email address and your phone number.' ) : ( $o['stock'] < $qty ? ( $o['stock'] > 0 ? t( 'Only %s left of this ticket type.', $o['stock'] ) : t( 'This ticket type is sold out.' ) ) : '' ) ) ) ) );
		if ( $err ) {
			$_SESSION['old'] = $who;
			flash( 'book', $err );
			go( $to );
		}
		$_SESSION['who'] = $who;
		if ( $o['price'] > 0 ) {
			basket_set( $o['id'], $qty );
			go( 'checkout/' );
		}
		try {
			$order = place_order( array( array( 'offer' => $o, 'item' => $c, 'qty' => $qty, 'total' => 0 ) ), $who );
		} catch ( RuntimeException $x ) {
			if ( $x instanceof PDOException ) {
				throw $x;
			}
			flash( 'book', $x->getMessage() );
			go( $to );
		}
		mark_paid( $order['id'], 'Free' );
		go( 'order/' . $order['token'] . '/' );

	case 'basket':
		if ( ! csrf_ok() ) {
			flash( 'basket', $late );
			go( 'basket/' );
		}
		if ( 'add' === $b ) {
			$o = row( 'SELECT * FROM offers WHERE id=?', array( (int) post( 'offer' ) ) );
			$c = $o ? sellable( $o ) : null;
			if ( ! $c || 'event' === $c['type'] ) {
				flash( 'basket', t( 'That is not on sale at the moment.' ) );
				go( 'basket/' );
			}
			$n = min( max( 1, (int) post( 'qty' ) ) + ( basket()[ $o['id'] ] ?? 0 ), max_qty( $c ), (int) $o['stock'] );
			basket_set( $o['id'], $n );
			flash( 'basket', $n > 0 ? t( '%s is in your basket.', $c['title'] ) : t( 'That has just sold out.' ), $n > 0 );
			go( 'basket/' );
		}
		foreach ( is_array( $_POST['qty'] ?? null ) ? $_POST['qty'] : array() as $id => $n ) {
			$o = isset( basket()[ (int) $id ] ) ? row( 'SELECT * FROM offers WHERE id=?', array( (int) $id ) ) : null;
			$c = $o ? sellable( $o ) : null;
			if ( $c ) {
				basket_set( $id, (string) post( 'remove' ) === (string) $id ? 0 : min( max( 0, (int) $n ), max_qty( $c ), (int) $o['stock'] ) );
			}
		}
		go( post( 'next' ) ? 'checkout/' : 'basket/' );

	case 'checkout':
		$lines = basket_lines();
		if ( ! $lines ) {
			go( 'basket/' );
		}
		$_SESSION['who'] = $who;
		$send  = needs_delivery( $lines );
		$opt   = $send ? ( delivery_options()[ (int) post( 'delivery' ) ] ?? null ) : null;
		$addr  = mb_substr( clean_text( is_string( $_POST['address'] ?? '' ) ? ( $_POST['address'] ?? '' ) : '' ), 0, 390 );
		$code  = post( 'code' );
		$err   = ! csrf_ok() ? $late : ( post( 'website' ) || ! throttle( 'checkout', 20 ) ? $slow : ( ! $who['name'] || ! $mail || ! $tel ? t( 'Enter your name, a working email address and your phone number.' ) : ( $send && ! $opt ? t( 'Choose how you would like to receive your order.' ) : ( $opt && 'yes' === strtolower( $opt['address'] ) && strlen( $addr ) < 5 ? t( 'Enter the delivery address.' ) : '' ) ) ) );
		$sum   = array_sum( array_column( $lines, 'total' ) ) - discount( $code, $lines )[0] + (int) ( $opt['price'] ?? 0 );
		$how   = post( 'method' );
		if ( ! $err && $sum > 0 && ! isset( payment_methods()[ $how ] ) ) {
			$err = t( 'Choose how you will pay.' );
		}
		if ( ! $err ) {
			try {
				$order = place_order( $lines, $who, array( 'code' => $code, 'delivery' => $opt, 'address' => $addr, 'method' => $how ) );
			} catch ( RuntimeException $x ) {
				if ( $x instanceof PDOException ) {
					throw $x;
				}
				$err = $x->getMessage();
			}
		}
		if ( $err ) {
			flash( 'checkout', $err );
			go( 'checkout/' . ( $code ? '?code=' . rawurlencode( $code ) : '' ) );
		}
		unset( $_SESSION['basket'] );
		if ( ! $order['total'] || 'test' === $how ) {
			mark_paid( $order['id'], $order['total'] ? 'TEST' : 'Free' );
		}
		go( 'order/' . $order['token'] . '/' );

	case 'ticket':
		if ( ! can( 'scan' ) || ! csrf_ok() ) {
			not_found();
		}
		$r = check_in( $b );
		flash( 'ticket', $r['title'] . '. ' . $r['text'], $r['ok'] );
		go( 'ticket/' . preg_replace( '/[^A-Za-z0-9]/', '', $b ) . '/' );
}
not_found();
