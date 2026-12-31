<?php
/** Every email is kept in the Outbox. It is also sent when real sending is switched on in Site settings. */
function send_mail( $to, $subject, $html, $images = array(), $reply = '' ) {
	$body = '<div style="font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#24130C;max-width:560px">' . $html . '<p>' . we( 'words.mail.sign' ) . '</p></div>';
	$keep = $body;
	foreach ( $images as $cid => $png ) {
		$keep = str_replace( 'cid:' . $cid, 'data:image/png;base64,' . base64_encode( $png ), $keep );
	}
	$subject = clean_line( $subject );
	$id      = insert( 'outbox', array( 'recipient' => $to, 'subject' => mb_substr( $subject, 0, 250 ), 'body' => $keep, 'created' => now() ) );
	$from    = setting( 'mail_from' );
	if ( ! setting( 'mail_live' ) || ! filter_var( $from, FILTER_VALIDATE_EMAIL ) || ! filter_var( $to, FILTER_VALIDATE_EMAIL ) ) {
		return false;
	}
	$b   = 'nc' . bin2hex( random_bytes( 12 ) );
	$msg = "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split( base64_encode( $body ) );
	foreach ( $images as $cid => $png ) {
		$msg .= "--$b\r\nContent-Type: image/png; name=\"$cid.png\"\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <$cid>\r\nContent-Disposition: inline; filename=\"$cid.png\"\r\n\r\n" . chunk_split( base64_encode( $png ) );
	}
	$ok = @mail( $to, '=?UTF-8?B?' . base64_encode( $subject ) . '?=', $msg . "--$b--", "From: =?UTF-8?B?" . base64_encode( site_name() ) . "?= <$from>\r\n" . ( filter_var( $reply, FILTER_VALIDATE_EMAIL ) ? "Reply-To: $reply\r\n" : '' ) . "MIME-Version: 1.0\r\nContent-Type: multipart/related; boundary=\"$b\"" );
	if ( $ok ) {
		update( 'outbox', array( 'sent' => 1 ), $id );
	}
	return $ok;
}
function mail_order( $id ) {
	$o       = order( $id );
	$tickets = rows( "SELECT * FROM tickets WHERE order_id=? AND status<>'void'", array( $id ) );
	$html    = '<p>' . t( 'Hello %s,', e( $o['name'] ) ) . '</p><p>' . ( $tickets ? we( 'words.mail.booked' ) : we( 'words.mail.order' ) ) . '</p>';
	$png     = array();
	foreach ( $tickets as $i => $t ) {
		$c                = item( $t['event_id'] );
		$png[ 'qr' . $i ] = qr_png( full_url( 'ticket/' . $t['code'] . '/' ) );
		$html            .= '<div style="border:1px solid #E4D3B8;padding:20px;margin:16px 0"><strong style="font-size:20px">' . e( $c['title'] ) . '</strong><br>' . e( when( $c ) ) . '<br>' . e( f( $c, 'venue' ) ) . '<br>' . e( $t['type_name'] ) . '<br><img src="cid:qr' . $i . '" width="200" height="200" alt="Ticket ' . e( $t['code'] ) . '"><br><small>' . e( $t['code'] ) . '</small></div>';
	}
	$html .= '<ul>';
	foreach ( order_items( $id ) as $i ) {
		$html .= '<li>' . e( $i['qty'] . ' × ' . $i['name'] ) . '</li>';
	}
	$html .= '</ul><p>' . t( 'Total: %s', e( money( $o['total'] ) ) ) . ( $o['delivery'] ? '<br>' . t( 'Delivery: %s', e( $o['delivery'] ) ) : '' ) . '</p><p><a href="' . e( full_url( 'order/' . $o['token'] . '/' ) ) . '" style="color:#B04E08">' . t( 'Open your order online' ) . '</a></p>';
	send_mail( $o['email'], $tickets ? t( 'Your tickets: %s', item( $tickets[0]['event_id'] )['title'] ) : t( 'Your order from %s', site_name() ), $html, $png );
}
