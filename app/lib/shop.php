<?php
/** One basket for tickets, books and merchandise. An "offer" is anything with a price: a ticket type, a size, an edition of a book. */
function offers( $content_id ) {
	return rows( 'SELECT * FROM offers WHERE content_id=? AND active=1 ORDER BY position, id', array( $content_id ) );
}
/** Can this offer be sold right now? Returns the item it belongs to, or null. */
function sellable( $offer ) {
	$c = $offer && $offer['active'] ? item( $offer['content_id'] ) : null;
	if ( ! $c || ! is_public( $c ) ) {
		return null;
	}
	if ( 'event' === $c['type'] ) {
		return event_open( $c ) ? $c : null;
	}
	return 'product' === $c['type'] || ( 'book' === $c['type'] && 'buy' === f( $c, 'access' ) && ( 'ebook' !== f( $c, 'format' ) || f( $c, 'ebook' ) ) ) ? $c : null;
}
function from_price( $c ) {
	$p = array_column( offers( $c['id'] ), 'price' );
	return $p ? ( min( $p ) === max( $p ) ? money( $p[0] ) : t( 'From %s', money( min( $p ) ) ) ) : '';
}

function basket() {
	if ( ! isset( $_COOKIE['nilotes'] ) ) {
		return array();
	}
	start_session();
	return $_SESSION['basket'] ?? array();
}
function basket_set( $offer_id, $qty ) {
	start_session();
	$_SESSION['basket'][ (int) $offer_id ] = (int) $qty;
	$_SESSION['basket'] = array_filter( $_SESSION['basket'], function ( $n ) {
		return $n > 0;
	} );
}
/** Basket lines that can still be sold; anything else is dropped. */
function basket_lines() {
	$out = array();
	foreach ( basket() as $id => $qty ) {
		$o = row( 'SELECT * FROM offers WHERE id=?', array( $id ) );
		$c = $o ? sellable( $o ) : null;
		if ( ! $c ) {
			basket_set( $id, 0 );
			continue;
		}
		$out[] = array( 'offer' => $o, 'item' => $c, 'qty' => $qty, 'total' => $qty * $o['price'] );
	}
	return $out;
}
function needs_delivery( $lines ) {
	foreach ( $lines as $l ) {
		if ( 'product' === $l['item']['type'] || ( 'book' === $l['item']['type'] && 'ebook' !== f( $l['item'], 'format' ) ) ) {
			return true;
		}
	}
	return false;
}
function delivery_options() {
	return setting( 'delivery_options', array( array( 'id' => 'collect', 'name' => 'Collect in Kampala', 'price' => '0', 'address' => 'no' ) ) );
}
/** What a discount code takes off these lines. Returns [amount, row, error]. */
function discount( $code, $lines ) {
	if ( '' === $code ) {
		return array( 0, null, '' );
	}
	$d = row( 'SELECT * FROM discounts WHERE code=? AND active=1 AND (ends IS NULL OR ends >= CURDATE()) AND (max_uses=0 OR used < max_uses)', array( strtoupper( $code ) ) );
	if ( ! $d ) {
		return array( 0, null, t( 'That discount code is not valid.' ) );
	}
	$base = 0;
	foreach ( $lines as $l ) {
		$base += ! $d['content_id'] || (int) $d['content_id'] === $l['item']['id'] ? $l['total'] : 0;
	}
	if ( ! $base ) {
		return array( 0, null, t( 'That code does not apply to anything in your basket.' ) );
	}
	return array( (int) ( 'percent' === $d['kind'] ? floor( $base * min( 100, $d['amount'] ) / 100 ) : min( $base, $d['amount'] ) ), $d, '' );
}

function payment_methods() {
	$m = array();
	if ( setting( 'momo_mtn' ) ) {
		$m['mtn'] = array( t( 'MTN Mobile Money' ), t( 'We show you where to send the money. Your order is confirmed once we see the payment.' ) );
	}
	if ( setting( 'momo_airtel' ) ) {
		$m['airtel'] = array( t( 'Airtel Money' ), t( 'We show you where to send the money. Your order is confirmed once we see the payment.' ) );
	}
	if ( is_local() ) {
		$m['test'] = array( 'Test payment (this computer only)', 'No money moves. This lets you try the whole journey.' );
	}
	return $m;
}

/**
 * Create an order and hold its stock, all or nothing.
 * $lines: [ [offer row, item, qty], … ]. Throws a RuntimeException with a message for the buyer.
 */
function place_order( $lines, $who, $o = array() ) {
	$o += array( 'code' => '', 'delivery' => null, 'address' => '', 'method' => '' );
	release_expired();
	db()->beginTransaction();
	try {
		$sub = 0;
		foreach ( $lines as $l ) {
			if ( $l['qty'] < 1 || $l['qty'] > max_qty( $l['item'] ) ) {
				throw new RuntimeException( t( 'You can buy up to %s at a time of %s.', max_qty( $l['item'] ), $l['item']['title'] ) );
			}
			// One conditional update per line, so two buyers can never take the same last place.
			if ( ! q( 'UPDATE offers SET stock = stock - ? WHERE id=? AND active=1 AND price=? AND stock >= ?', array( $l['qty'], $l['offer']['id'], $l['offer']['price'], $l['qty'] ) )->rowCount() ) {
				$left = (int) val( 'SELECT stock FROM offers WHERE id=?', array( $l['offer']['id'] ) );
				throw new RuntimeException( $left > 0 ? t( 'Only %s left of %s.', $left, $l['item']['title'] . ', ' . $l['offer']['name'] ) : t( '%s is sold out.', $l['item']['title'] . ', ' . $l['offer']['name'] ) );
			}
			$sub += $l['total'];
		}
		list( $off, $d, $err ) = discount( $o['code'], $lines );
		if ( $err ) {
			throw new RuntimeException( $err );
		}
		if ( $d && ! q( 'UPDATE discounts SET used = used + 1 WHERE id=? AND (max_uses=0 OR used < max_uses)', array( $d['id'] ) )->rowCount() ) {
			throw new RuntimeException( t( 'That discount code has just been used up.' ) );
		}
		$fee   = $o['delivery'] ? (int) $o['delivery']['price'] : 0;
		$total = $sub - $off + $fee;
		$hold  = in_array( $o['method'], array( 'mtn', 'airtel' ), true ) ? 3600 * min( 336, max( 1, (int) setting( 'hold_hours', 24 ) ) ) : 1800;
		$id    = insert( 'orders', array( 'token' => code( 32 ), 'name' => $who['name'], 'email' => $who['email'], 'phone' => $who['phone'], 'address' => $o['address'], 'delivery' => $o['delivery']['name'] ?? '', 'delivery_fee' => $fee, 'subtotal' => $sub, 'discount_code' => $d['code'] ?? '', 'discount' => $off, 'total' => $total, 'method' => $total ? $o['method'] : 'free', 'optin' => empty( $who['optin'] ) ? 0 : 1, 'expires' => date( 'Y-m-d H:i:s', time() + $hold ), 'created' => now() ) );
		foreach ( $lines as $l ) {
			insert( 'order_items', array( 'order_id' => $id, 'offer_id' => $l['offer']['id'], 'content_id' => $l['item']['id'], 'type' => $l['item']['type'], 'name' => $l['item']['title'] . ', ' . $l['offer']['name'], 'price' => $l['offer']['price'], 'qty' => $l['qty'] ) );
		}
		db()->commit();
	} catch ( Throwable $x ) {
		db()->rollBack();
		throw $x;
	}
	return order( $id );
}
function order( $id ) {
	return row( 'SELECT * FROM orders WHERE id=?', array( $id ) );
}
function order_items( $id ) {
	return rows( 'SELECT * FROM order_items WHERE order_id=? ORDER BY id', array( $id ) );
}
/** Confirm payment once, however many times it is called. */
function mark_paid( $id, $ref = '' ) {
	db()->beginTransaction();
	try {
		$won = q( "UPDATE orders SET status='paid', paid_at=?, reference=?, expires=NULL WHERE id=? AND status='pending'", array( now(), $ref, $id ) )->rowCount();
		if ( $won ) {
			issue_tickets( $id );
		}
		db()->commit();
	} catch ( Throwable $x ) {
		db()->rollBack();
		throw $x;
	}
	if ( $won ) {
		mail_order( $id );
	}
	return (bool) $won;
}
/** Give the stock back for an unpaid order. */
function cancel_order( $id ) {
	db()->beginTransaction();
	$won = q( "UPDATE orders SET status='cancelled', expires=NULL WHERE id=? AND status='pending'", array( $id ) )->rowCount();
	if ( $won ) {
		foreach ( order_items( $id ) as $i ) {
			q( 'UPDATE offers SET stock = stock + ? WHERE id=?', array( $i['qty'], $i['offer_id'] ) );
		}
		q( 'UPDATE discounts d JOIN orders o ON o.discount_code = d.code SET d.used = d.used - 1 WHERE o.id=? AND d.used > 0', array( $id ) );
	}
	db()->commit();
	return (bool) $won;
}
function release_expired() {
	foreach ( rows( "SELECT id FROM orders WHERE status='pending' AND expires < ? LIMIT 50", array( now() ) ) as $o ) {
		cancel_order( $o['id'] );
	}
}
/** Record a refund: cancels unused tickets and puts the stock back. $qty: [item id => number]. */
function refund_order( $id, $qty ) {
	db()->beginTransaction();
	$n = 0;
	$o = row( "SELECT * FROM orders WHERE id=? AND status='paid' FOR UPDATE", array( $id ) );
	foreach ( $o ? order_items( $id ) : array() as $i ) {
		$k = min( max( 0, (int) ( $qty[ $i['id'] ] ?? 0 ) ), $i['qty'] - $i['refunded'] );
		if ( $k && 'event' === $i['type'] ) {
			$k = q( "UPDATE tickets SET status='void' WHERE item_id=? AND status='valid' ORDER BY id DESC LIMIT " . (int) $k, array( $i['id'] ) )->rowCount();
		}
		if ( $k ) {
			q( 'UPDATE order_items SET refunded = refunded + ? WHERE id=?', array( $k, $i['id'] ) );
			q( 'UPDATE offers SET stock = stock + ? WHERE id=?', array( $k, $i['offer_id'] ) );
			$n += $k;
		}
	}
	if ( $n && ! (int) val( 'SELECT SUM(qty - refunded) FROM order_items WHERE order_id=?', array( $id ) ) ) {
		q( "UPDATE orders SET status='refunded' WHERE id=?", array( $id ) );
	}
	db()->commit();
	return $n;
}
/** Keep a content item's price rows in step with the staff form. */
function save_offers( $content_id, $in, $is_event ) {
	$keep = array();
	$pos  = 0;
	foreach ( (array) $in as $r ) {
		$name = clean_line( $r['name'] ?? '' );
		if ( '' === $name ) {
			continue;
		}
		$num  = (int) preg_replace( '/\D/', '', (string) ( $r['stock'] ?? '0' ) );
		$was  = (int) ( $r['was'] ?? 0 );
		$data = array( 'name' => mb_substr( $name, 0, 120 ), 'note' => mb_substr( clean_line( $r['note'] ?? '' ), 0, 190 ), 'price' => (int) preg_replace( '/\D/', '', (string) ( $r['price'] ?? '0' ) ), 'position' => $pos++, 'active' => 1 );
		$id   = (int) ( $r['id'] ?? 0 );
		if ( $id && val( 'SELECT id FROM offers WHERE id=? AND content_id=?', array( $id, $content_id ) ) ) {
			update( 'offers', $data, $id );
			// Apply only the change the person made, so sales since the form was opened are not lost.
			q( 'UPDATE offers SET stock = GREATEST(0, stock + ?), capacity = GREATEST(0, capacity + ?) WHERE id=?', array( $num - $was, $num - $was, $id ) );
		} else {
			$id = insert( 'offers', $data + array( 'content_id' => $content_id, 'stock' => $num, 'capacity' => $num ) );
		}
		$keep[] = $id;
	}
	foreach ( offers( $content_id ) as $o ) {
		if ( ! in_array( (int) $o['id'], $keep, true ) ) {
			update( 'offers', array( 'active' => 0 ), $o['id'] );
		}
	}
}
