<?php
/** Tickets, QR codes and gate check-in. */
function issue_tickets( $order_id ) {
	$o = order( $order_id );
	foreach ( order_items( $order_id ) as $i ) {
		$c = 'event' === $i['type'] ? item( $i['content_id'] ) : null;
		for ( $n = 0; $c && $n < $i['qty']; $n++ ) {
			insert( 'tickets', array( 'code' => code( 20 ), 'order_id' => $order_id, 'item_id' => $i['id'], 'event_id' => $c['id'], 'type_name' => (string) val( 'SELECT name FROM offers WHERE id=?', array( $i['offer_id'] ) ), 'name' => $o['name'], 'created' => now() ) );
		}
	}
}
function check_in( $code, $event_id = 0 ) {
	if ( preg_match( '~/ticket/([A-Za-z0-9]+)~', $code, $m ) ) {
		$code = $m[1];
	}
	$t = row( 'SELECT * FROM tickets WHERE code=?', array( strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $code ) ) ) );
	if ( ! $t ) {
		return array( 'ok' => false, 'title' => 'Not a valid ticket', 'text' => 'This code is not in our records.' );
	}
	$info = $t['name'] . ', ' . $t['type_name'];
	if ( $event_id && (int) $t['event_id'] !== (int) $event_id ) {
		return array( 'ok' => false, 'title' => 'Wrong event', 'text' => $info . '. This ticket is for ' . ( item( $t['event_id'] )['title'] ?? 'another event' ) . '.' );
	}
	if ( 'void' === $t['status'] ) {
		return array( 'ok' => false, 'title' => 'Ticket cancelled', 'text' => $info . '. It was refunded or cancelled.' );
	}
	// If two phones scan the same code at once, only one of them wins.
	if ( ! q( "UPDATE tickets SET status='used', used_at=?, used_by=? WHERE id=? AND status='valid'", array( now(), user()['id'], $t['id'] ) )->rowCount() ) {
		return array( 'ok' => false, 'title' => 'Already used', 'text' => $info . '. Scanned ' . date( 'j M, g:i a', strtotime( (string) val( 'SELECT used_at FROM tickets WHERE id=?', array( $t['id'] ) ) ) ) . '.' );
	}
	return array( 'ok' => true, 'title' => 'Welcome', 'text' => $info );
}

function qr( $text ) {
	require_once __DIR__ . '/qrcode.php';
	$old = error_reporting( 0 );
	$q   = QRCode::getMinimumQRCode( $text, QR_ERROR_CORRECT_LEVEL_M );
	error_reporting( $old );
	return $q;
}
function qr_svg( $text, $label = 'Ticket QR code' ) {
	$q = qr( $text );
	$n = $q->getModuleCount();
	$d = '';
	for ( $r = 0; $r < $n; $r++ ) {
		for ( $c = 0; $c < $n; $c++ ) {
			$d .= $q->isDark( $r, $c ) ? 'M' . ( $c + 4 ) . ' ' . ( $r + 4 ) . 'h1v1h-1z' : '';
		}
	}
	$s = $n + 8;
	return "<svg viewBox=\"0 0 $s $s\" role=\"img\" aria-label=\"" . e( $label ) . "\" shape-rendering=\"crispEdges\"><path fill=\"#fff\" d=\"M0 0h{$s}v{$s}H0z\"/><path fill=\"#000\" d=\"$d\"/></svg>";
}
/** A PNG written by hand, so no image extension is needed. */
function qr_png( $text, $scale = 6 ) {
	$q   = qr( $text );
	$n   = $q->getModuleCount();
	$px  = ( $n + 8 ) * $scale;
	$raw = '';
	for ( $r = -4; $r < $n + 4; $r++ ) {
		$line = '';
		for ( $c = -4; $c < $n + 4; $c++ ) {
			$line .= str_repeat( $r >= 0 && $c >= 0 && $r < $n && $c < $n && $q->isDark( $r, $c ) ? "\x00" : "\xff", $scale );
		}
		$raw .= str_repeat( "\x00" . $line, $scale );
	}
	$chunk = function ( $t, $d ) {
		return pack( 'N', strlen( $d ) ) . $t . $d . pack( 'N', crc32( $t . $d ) );
	};
	return "\x89PNG\r\n\x1a\n" . $chunk( 'IHDR', pack( 'NNCCCCC', $px, $px, 8, 0, 0, 0, 0 ) ) . $chunk( 'IDAT', gzcompress( $raw, 9 ) ) . $chunk( 'IEND', '' );
}
