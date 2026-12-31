<?php
/** Every button, label and short message on the website, with staff's own words beside the original. */
$mine = labels();
if ( is_post() ) {
	$in  = is_array( $_POST['l'] ?? null ) ? $_POST['l'] : array();
	$out = array();
	$bad = array();
	foreach ( label_groups() as $g ) {
		foreach ( $g[1] as $s ) {
			$v = label_clean( is_string( $in[ md5( $s ) ] ?? null ) ? mb_substr( $in[ md5( $s ) ], 0, 400 ) : '' );
			if ( '' === $v || $v === $s ) {
				continue;
			}
			if ( substr_count( $v, '%s' ) !== substr_count( $s, '%s' ) ) {
				$bad[] = $s;
				if ( isset( $mine[ $s ] ) ) {
					$out[ $s ] = $mine[ $s ];
				}
				continue;
			}
			$out[ $s ] = $v;
		}
	}
	save_setting( 'labels', $out );
	flash( 'top', $bad ? 'Saved, except ' . implode( ', ', array_map( function ( $s ) { return '“' . $s . '”'; }, $bad ) ) . '. Keep every %s: the website puts a number, name or price there.' : 'Saved. The website shows your words now.', ! $bad );
	go( 'admin/labels' );
}
$n = count( $mine ); ?>
<p class="lead">Buttons, form labels, error messages and other short words that are not part of a page’s own text. Leave a box empty to keep the original. For headings and paragraphs, go to <a href="<?= e( url( 'admin/pages' ) ) ?>">Pages</a>.</p>
<div class="lab-find" data-labels hidden><label for="lab-q">Find a word you saw on the website</label><input id="lab-q" type="search" autocomplete="off"><label class="lab-only"><input type="checkbox"> Only the ones we changed<?= $n ? ' (' . (int) $n . ')' : '' ?></label><p role="status"></p></div>
<?= form_open( url( 'admin/labels' ), 'edit edit--one' ) ?><div class="edit-main"><?php foreach ( label_groups() as $k => $g ) : $c = count( array_intersect_key( $mine, array_flip( $g[1] ) ) ); ?>
<details class="lab" id="<?= e( $k ) ?>"><summary><b><?= e( $g[0] ) ?></b><span><?= count( $g[1] ) ?> <?= $c ? 'words, ' . $c . ' changed' : 'words' ?></span></summary><div><?php foreach ( $g[1] as $s ) : $id = md5( $s ); ?>
<p class="lab-row"><label for="l-<?= $id ?>"><?= e( $s ) ?></label><input id="l-<?= $id ?>" name="l[<?= $id ?>]" maxlength="400" value="<?= e( $mine[ $s ] ?? '' ) ?>" placeholder="<?= e( $s ) ?>"></p><?php endforeach; ?></div></details><?php endforeach; ?>
<p class="lab-tip">Where you see <b>%s</b>, the website puts a number, name or price. Keep it in your version, for example “Read about the %s”.</p>
<p class="stick"><button class="btn">Save words</button></p></div></form>
