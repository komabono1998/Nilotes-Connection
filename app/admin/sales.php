<?php
if ( 'scan' === $p1 ) {
	need( 'scan' );
	if ( 'check' === $p2 && is_post() ) {
		header( 'Content-Type: application/json' );
		echo json_encode( check_in( post( 'code' ), (int) post( 'event' ) ) );
		exit;
	}
	page( 'scan', array( 'title' => 'Scan tickets' ) );
}

if ( 'bookings' === $p1 ) {
	need( 'bookings' );
	$ev = $p2 ? item( (int) $p2 ) : null;
	if ( ! $p2 ) {
		page( 'bookings', array( 'title' => 'Bookings & guests', 'list' => rows( "SELECT c.id, c.title, c.data, c.type, COUNT(t.id) sold, SUM(t.status='used') arrived, (SELECT COALESCE(SUM(i.price*(i.qty-i.refunded)),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.content_id=c.id AND o.status='paid') income, (SELECT COUNT(*) FROM leads l WHERE l.about=c.id) waiting FROM content c LEFT JOIN tickets t ON t.event_id=c.id AND t.status<>'void' WHERE c.type='event' GROUP BY c.id ORDER BY c.id DESC" ) ) );
	}
	if ( ! $ev || 'event' !== $ev['type'] ) {
		page( 'message', array( 'title' => 'Not found', 'words' => 'Choose an event from Bookings.' ) );
	}
	$guests = rows( 'SELECT t.*, o.email, o.phone, o.optin, o.total, o.method FROM tickets t JOIN orders o ON o.id=t.order_id WHERE t.event_id=? ORDER BY t.id', array( $ev['id'] ) );
	if ( 'csv' === $p3 ) {
		csv( 'guests-' . $ev['slug'], array_merge( array( array( 'Name', 'Email', 'Phone', 'Ticket', 'Code', 'Status', 'Order', 'Booked', 'Arrived', 'Agreed to emails' ) ), array_map( function ( $t ) {
			return array( $t['name'], $t['email'], $t['phone'], $t['type_name'], $t['code'], $t['status'], 'NC' . $t['order_id'], $t['created'], $t['used_at'], $t['optin'] ? 'Yes' : 'No' );
		}, $guests ) ) );
	}
	if ( is_post() ) {
		$t = row( "SELECT t.*, o.total FROM tickets t JOIN orders o ON o.id=t.order_id WHERE t.id=? AND t.event_id=? AND t.status='valid'", array( (int) post( 'ticket' ), $ev['id'] ) );
		if ( $t && ! $t['total'] ) {
			db()->beginTransaction();
			if ( q( "UPDATE tickets SET status='void' WHERE id=? AND status='valid'", array( $t['id'] ) )->rowCount() ) {
				q( 'UPDATE order_items SET refunded=refunded+1 WHERE id=?', array( $t['item_id'] ) );
				q( 'UPDATE offers SET stock=stock+1 WHERE id=(SELECT offer_id FROM order_items WHERE id=?)', array( $t['item_id'] ) );
			}
			db()->commit();
			flash( 'top', 'Ticket cancelled. The place is available again.', true );
		}
		go( 'admin/bookings/' . $ev['id'] );
	}
	page( 'guests', array( 'title' => $ev['title'], 'ev' => $ev, 'guests' => $guests ) );
}

if ( 'orders' === $p1 ) {
	need( 'orders' );
	release_expired();
	if ( 'csv' === $p2 ) {
		csv( 'orders', array_merge( array( array( 'Order', 'Date', 'Status', 'Name', 'Email', 'Phone', 'Items', 'Delivery', 'Address', 'Total (UGX)', 'Method', 'Reference' ) ), array_map( function ( $o ) {
			return array( 'NC' . $o['id'], $o['created'], $o['status'], $o['name'], $o['email'], $o['phone'], $o['items'], $o['delivery'], $o['address'], $o['total'], $o['method'], $o['reference'] );
		}, rows( "SELECT o.*, GROUP_CONCAT(CONCAT(i.qty,' × ',i.name) SEPARATOR '; ') items FROM orders o JOIN order_items i ON i.order_id=o.id GROUP BY o.id ORDER BY o.id DESC" ) ) ) );
	}
	$o = $p2 ? order( (int) $p2 ) : null;
	if ( $o ) {
		if ( is_post() ) {
			$do = post( 'do' );
			if ( 'paid' === $do ) {
				$ref = mb_substr( post( 'reference' ), 0, 110 );
				if ( ! $ref ) {
					flash( 'top', 'Enter the transaction number from the payment message.' );
				} elseif ( val( 'SELECT id FROM orders WHERE reference=? AND id<>?', array( $ref, $o['id'] ) ) ) {
					flash( 'top', 'That transaction number is already on another order.' );
				} else {
					$ok = mark_paid( $o['id'], $ref );
					flash( 'top', $ok ? 'Payment confirmed. Tickets and confirmation are ready.' : 'This order is no longer waiting for payment.', $ok );
				}
			} elseif ( 'cancel' === $do ) {
				$ok = cancel_order( $o['id'] );
				flash( 'top', $ok ? 'Order cancelled. The items are back on sale.' : 'Only an unpaid order can be cancelled.', $ok );
			} elseif ( 'sent' === $do ) {
				update( 'orders', array( 'sent' => $o['sent'] ? 0 : 1 ), $o['id'] );
			} elseif ( 'refund' === $do ) {
				$n = refund_order( $o['id'], is_array( $_POST['refund'] ?? null ) ? $_POST['refund'] : array() );
				flash( 'top', $n ? $n . ' refunded. Tickets are cancelled and stock is back on sale.' : 'Nothing was refunded. Used tickets cannot be refunded.', (bool) $n );
			}
			go( 'admin/orders/' . $o['id'] );
		}
		page( 'order', array( 'title' => 'Order NC' . $o['id'], 'o' => $o, 'items' => order_items( $o['id'] ) ) );
	}
	page( 'orders', array( 'title' => 'Orders', 'list' => rows( 'SELECT o.*, (SELECT SUM(qty) FROM order_items i WHERE i.order_id=o.id) n FROM orders o ORDER BY o.id DESC LIMIT 400' ) ) );
}

need( 'discounts' );
if ( is_post() ) {
	if ( post( 'off' ) ) {
		q( 'UPDATE discounts SET active = 1 - active WHERE id=?', array( (int) post( 'off' ) ) );
	} else {
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', post( 'code' ) ) );
		$amt  = (int) preg_replace( '/\D/', '', post( 'amount' ) );
		$kind = 'fixed' === post( 'kind' ) ? 'fixed' : 'percent';
		if ( strlen( $code ) < 3 || $amt < 1 || ( 'percent' === $kind && $amt > 100 ) ) {
			flash( 'top', 'Enter a code of at least three letters and a sensible amount.' );
		} elseif ( val( 'SELECT id FROM discounts WHERE code=?', array( $code ) ) ) {
			flash( 'top', 'That code already exists.' );
		} else {
			insert( 'discounts', array( 'code' => $code, 'kind' => $kind, 'amount' => $amt, 'content_id' => (int) post( 'content' ), 'max_uses' => (int) post( 'max' ), 'ends' => preg_match( '/^\d{4}-\d\d-\d\d$/', post( 'ends' ) ) ? post( 'ends' ) : null ) );
			flash( 'top', $code . ' is ready to use.', true );
		}
	}
	go( 'admin/discounts' );
}
page( 'discounts', array( 'title' => 'Discount codes', 'list' => rows( 'SELECT d.*, c.title FROM discounts d LEFT JOIN content c ON c.id=d.content_id ORDER BY d.id DESC' ) ) );
