<?php
/** Draw one field of a staff form. */
function field( $k, $f, $v, $locked = false, $offers = array() ) {
	$n    = "f[$k]";
	$id   = 'f-' . $k;
	$type = $f[1];
	$opt  = $f[2] ?? '';
	$help = $f[3] ?? ( is_string( $opt ) && ! in_array( $type, array( 'rel', 'rel1', 'offers' ), true ) ? $opt : '' );
	$dis  = $locked ? ' disabled' : '';
	$h    = $help ? ' aria-describedby="' . $id . '-h"' : '';
	echo '<div class="field field--' . $type . '">';
	if ( 'checkbox' === $type ) {
		echo '<label class="tick"><input type="hidden" name="' . e( $n ) . '" value=""><input type="checkbox" name="' . e( $n ) . '" value="1"' . ( $v ? ' checked' : '' ) . $dis . '> ' . e( $f[0] ) . '</label>';
	} else {
		echo in_array( $type, array( 'rel', 'rows', 'offers' ), true ) ? '<b class="label">' . e( $f[0] ) . '</b>' : '<label for="' . $id . '">' . e( $f[0] ) . '</label>';
		switch ( $type ) {
			case 'textarea':
				echo '<textarea id="' . $id . '" name="' . e( $n ) . '" rows="5"' . $dis . $h . '>' . e( $v ) . '</textarea>';
				break;
			case 'select':
				echo '<select id="' . $id . '" name="' . e( $n ) . '"' . $dis . $h . '>';
				options( $opt, $v );
				echo '</select>';
				break;
			case 'rel1':
				echo '<select id="' . $id . '" name="' . e( $n ) . '"><option value="">None</option>';
				options( array_column( rows( 'SELECT id, title FROM content WHERE type=? ORDER BY title', array( $opt ) ), 'title', 'id' ), $v );
				echo '</select>';
				break;
			case 'rel':
				echo '<input type="hidden" name="' . e( $n ) . '[]" value=""><div class="checks">';
				$all = rows( 'SELECT id, title FROM content WHERE type=? ORDER BY title', array( $opt ) );
				foreach ( $all as $c ) {
					echo '<label class="tick"><input type="checkbox" name="' . e( $n ) . '[]" value="' . (int) $c['id'] . '"' . ( in_array( (int) $c['id'], array_map( 'intval', (array) $v ), true ) ? ' checked' : '' ) . '> ' . e( $c['title'] ) . '</label>';
				}
				echo $all ? '</div>' : 'None added yet.</div>';
				break;
			case 'rows':
			case 'offers':
				$offer = 'offers' === $type;
				$cols  = $offer ? array( 'name' => 'Name', 'price' => 'Price (UGX)', 'stock' => $opt, 'note' => 'Note' ) : $opt;
				$base  = $offer ? 'offers' : $n;
				$list  = $offer ? $offers : (array) ( $v ? $v : array() );
				echo '<input type="hidden" name="' . e( $offer ? 'offers' : $n ) . '" value=""><div class="scroll"><table class="rows" data-name="' . e( $base ) . '"><thead><tr>';
				foreach ( $cols as $l ) {
					echo '<th>' . e( $l ) . '</th>';
				}
				echo '<th></th></tr></thead><tbody>';
				$list[] = null;
				foreach ( array_values( $list ) as $i => $r ) {
					$i = null === $r ? 'NEW' : $i;
					$d = null === $r ? ' disabled' : '';
					echo null === $r ? '<tr class="tpl" hidden>' : '<tr>';
					$hid = '';
					if ( $offer ) {
						$shown = $r ? ( 'event' === ( $GLOBALS['offer_kind'] ?? '' ) ? $r['capacity'] : $r['stock'] ) : 0;
						$hid   = '<input type="hidden" name="offers[' . $i . '][id]" value="' . (int) ( $r['id'] ?? 0 ) . '"' . $d . '><input type="hidden" name="offers[' . $i . '][was]" value="' . (int) $shown . '"' . $d . '>';
						$r     = $r ? array( 'stock' => $shown ) + $r : $r;
					}
					foreach ( $cols as $ck => $l ) {
						echo '<td>' . $hid . '<input type="text" aria-label="' . e( $l ) . '" name="' . e( "{$base}[$i][$ck]" ) . '" value="' . e( $r[ $ck ] ?? '' ) . '"' . $d . '></td>';
						$hid = '';
					}
					echo '<td><button type="button" class="plain" data-del>Remove</button></td></tr>';
				}
				echo '</tbody></table></div><button type="button" class="btn btn--line" data-add>Add a row</button>';
				break;
			case 'media':
			case 'private':
			case 'gallery':
				$ids = array_filter( array_map( 'intval', (array) $v ) );
				echo '<div class="pick" data-kind="' . $type . '"><input type="hidden" id="' . $id . '" name="' . e( $n ) . '" value="' . e( implode( ',', $ids ) ) . '"><span class="pick-list">';
				foreach ( $ids as $m ) {
					$x = media( $m );
					echo $x ? '<span>' . ( 0 === strpos( $x['mime'], 'image/' ) ? img( $m, '', true ) : e( $x['title'] ) ) . '</span>' : '';
				}
				echo '</span><button type="button" class="btn btn--line" data-pick>Choose</button> <button type="button" class="plain" data-clear>Clear</button></div>';
				break;
			default:
				$val = 'tags' === $type ? implode( ', ', (array) $v ) : $v;
				echo '<input ' . ( 'to' === $type ? 'list="addresses" ' : '' ) . 'type="' . ( array( 'datetime' => 'datetime-local', 'tags' => 'text', 'to' => 'text' )[ $type ] ?? $type ) . '" id="' . $id . '" name="' . e( $n ) . '" value="' . e( $val ) . '"' . $dis . $h . '>';
		}
	}
	echo $help && is_string( $help ) ? '<p class="help" id="' . $id . '-h">' . e( $help ) . '</p>' : '';
	echo '</div>';
}
