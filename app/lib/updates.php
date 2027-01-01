<?php
/** Content that arrives with a new version of the code. Each step runs once, adds only what is missing, and never writes over the team's own words. */
function run_updates() {
	$steps = array( 1 => 'add_communities', 2 => 'add_social_links', 3 => 'add_photographs' );
	if ( (int) setting( 'content_version', 0 ) >= count( $steps ) || ! val( 'SELECT GET_LOCK(?, 5)', array( 'nilotes_updates' ) ) ) {
		return;
	}
	try {
		$done = (int) json_decode( (string) val( "SELECT value FROM settings WHERE name='content_version'" ), true );
		foreach ( $steps as $n => $step ) {
			if ( $n > $done ) {
				db()->beginTransaction();
				$step();
				save_setting( 'content_version', $n );
				db()->commit();
			}
		}
	} catch ( Throwable $x ) {
		if ( db()->inTransaction() ) {
			db()->rollBack();
		}
		error_log( 'Content update: ' . $x->getMessage() );
	}
	val( 'SELECT RELEASE_LOCK(?)', array( 'nilotes_updates' ) );
}
/** Thirteen more photographs of the 2026 edition: into the photo library and the gallery, then around the site. A place is filled only if it is empty or still holds the picture that came with the site. */
function add_photographs() {
	$ed = row( "SELECT id, image, data FROM content WHERE type='edition' AND slug='2026'" );
	if ( ! $ed ) {
		return;
	}
	albums_ready();
	$list = array(
		'dancers'  => array( 'dancers-feathers-lights', 'Dance', 2000, 1333, 'Dancers in feathers, beads and pleated skirts step together under strings of lights.' ),
		'whistle'  => array( 'dancer-whistle-beret', 'Dance', 2000, 1333, 'A dancer in a black beret blows a whistle as the line moves past him.' ),
		'stick'    => array( 'dancers-stick-whistle', 'Dance', 2000, 1333, 'A dancer in orange sunglasses and a feathered beret leads with a whistle and a long stick.' ),
		'laughing' => array( 'friends-laughing-wall', 'Friends', 2000, 1333, 'Two friends in white dresses and beaded headbands laugh in front of the Nilotes Connection wall.' ),
		'close'    => array( 'friends-laughing-close', 'Friends', 1400, 2099, 'Two friends in beaded headbands lean together and laugh.' ),
		'leaning'  => array( 'friends-beaded-headbands', 'Friends', 2000, 1334, 'A woman in a beaded headband and red bead collar smiles with an arm around her friend.' ),
		'books'    => array( 'two-guests-books-wall', 'Friends', 2000, 1333, 'A woman in a red bead collar smiles at a friend who is holding books.' ),
		'cowrie'   => array( 'portrait-cowrie-earrings', 'Style', 1400, 2100, 'A guest with cowrie shell earrings and a black and white print robe smiles for the camera.' ),
		'orange'   => array( 'guest-orange-print', 'Style', 1400, 2100, 'A guest in a bright orange print takes a phone call in the sun.' ),
		'prints'   => array( 'two-guests-bold-prints', 'Style', 1400, 1867, 'Two guests arrive, one in a black and white print dress, one in a green and gold layered skirt.' ),
		'bar'      => array( 'at-the-bar', 'Food and drink', 2000, 1333, 'A barman hands drinks to two guests across a red counter.' ),
		'pour'     => array( 'drink-being-poured', 'Food and drink', 1400, 2100, 'A drink is poured into a smoking red cup.' ),
		'cup'      => array( 'smoking-drink', 'Food and drink', 1400, 2100, 'Mist rises from a drink in a red cup.' ),
	);
	$new = array();
	foreach ( $list as $k => $m ) {
		foreach ( array( '', '-800' ) as $size ) {
			$file = "edition-2026-{$m[0]}$size.jpg";
			if ( ! copy( ROOT . '/assets/photos/' . $file, ROOT . '/uploads/' . $file ) ) {
				throw new RuntimeException( 'Could not copy ' . $file );
			}
			@chmod( ROOT . '/uploads/' . $file, 0644 );
		}
		$new[ $k ] = (int) insert( 'media', array( 'file' => "edition-2026-{$m[0]}.jpg", 'title' => 'Edition 2026: ' . rtrim( $m[4], '.' ), 'alt' => $m[4], 'caption' => '', 'mime' => 'image/jpeg', 'width' => $m[2], 'height' => $m[3], 'small' => "edition-2026-{$m[0]}-800.jpg", 'private' => 0, 'author' => 0, 'created' => now(), 'album' => $m[1] ) );
	}
	// The gallery: new ones among the earlier ones, so that every screenful has some.
	$d   = (array) json_decode( (string) $ed['data'], true );
	$old = array_values( array_map( 'intval', (array) ( $d['gallery'] ?? array() ) ) );
	$mix = array( $new['dancers'], $new['laughing'], 0, $new['cowrie'], $new['whistle'], 0, 0, $new['leaning'], 0, 0, $new['orange'], 0, 0, $new['bar'], 0, 0, $new['close'], 0, 0, 0, $new['stick'], 0, 0, 0, $new['prints'], 0, 0, 0, $new['cup'], 0, 0, 0, $new['books'], 0, 0, 0, $new['pour'] );
	$all = array();
	foreach ( $mix as $id ) {
		$id = $id ? $id : array_shift( $old );
		if ( $id ) {
			$all[] = $id;
		}
	}
	$d['gallery'] = array_merge( $all, $old );
	update( 'content', array( 'data' => json_encode( $d, JSON_UNESCAPED_UNICODE ) ), $ed['id'] );
	// Pictures that came with the site, by the end of their file name.
	$ours = function ( $id, $n ) {
		$m = media( $id );
		return ! $id || ( $m && $n && "2026-12-edition-2026-$n.jpg" === $m['file'] );
	};
	foreach ( array( array( '2026', '20', 'whistle' ), array( 'rooted-2027', '05', 'dancers' ) ) as $x ) {
		foreach ( rows( "SELECT id, image FROM content WHERE type IN ('edition','event') AND slug=?", array( $x[0] ) ) as $c ) {
			if ( $ours( (int) $c['image'], $x[1] ) ) {
				update( 'content', array( 'image' => $new[ $x[2] ] ), $c['id'] );
			}
		}
	}
	$site = (array) setting( 'site', array() );
	$was  = $site;
	foreach ( array(
		'events.head.photo'   => array( '04', 'laughing' ),
		'shop.head.photo'     => array( '23', 'cowrie' ),
		'articles.head.photo' => array( '42', 'prints' ),
		'books.head.photo'    => array( '', 'books' ),
		'home.who.photo'      => array( '40', 'whistle' ),
		'home.who.photo2'     => array( '', 'laughing' ),
		'story.photos.p1'     => array( '32', 'dancers' ),
		'story.photos.p4'     => array( '', 'leaning' ),
		'story.photos.p5'     => array( '', 'orange' ),
	) as $k => $x ) {
		if ( $ours( (int) ( $site[ $k ] ?? 0 ), $x[0] ) ) {
			$site[ $k ] = $new[ $x[1] ];
		}
	}
	// The one that gave way in the sun stays in the turn.
	if ( empty( $site['home.who.photo4'] ) && ! empty( $was['home.who.photo'] ) && $was['home.who.photo'] !== $site['home.who.photo'] ) {
		$site['home.who.photo4'] = $was['home.who.photo'];
	}
	save_setting( 'site', $site );
}
/** The organisation's own accounts, for any box under Settings that is still empty. */
function add_social_links() {
	foreach ( array( 'youtube' => 'https://www.youtube.com/@nilotesconnection', 'tiktok' => 'https://www.tiktok.com/@nilotesconnection' ) as $k => $link ) {
		if ( ! setting( $k ) ) {
			save_setting( $k, $link );
		}
	}
}
/** The communities named by Nilotes Connection for the festival, 31 December 2026. Languages checked against published sources; blank where none was found. */
function add_communities() {
	// title, own name, other names, language, branch, countries, homelands, lat, lng, label side, summary
	$list = array(
		array( 'Alur', '', '', 'Alur', 'Western', array( 'Uganda', 'DR Congo' ), 'The West Nile hills of Uganda, and Mahagi in DR Congo', 2.45, 30.95, 'left', 'A Luo-speaking people of the hills north of Lake Albert, on both sides of the Uganda and Congo border.' ),
		array( 'Anywaa', '', 'Anyuak, Anuak', 'Anywaa', 'Western', array( 'Ethiopia', 'South Sudan' ), 'Gambella in Ethiopia, and the Pochalla country of South Sudan', 7.4, 34.1, 'right', 'A Luo-speaking people of the rivers between western Ethiopia and South Sudan.' ),
		array( 'Gimara', '', '', '', '', array( 'Uganda' ), 'Obongi District, in the West Nile region of Uganda', 3.25, 31.55, 'right', 'A people of Obongi in north-western Uganda, named among the country’s communities in its constitution.' ),
		array( 'Japadhola', 'Jopadhola', 'Adhola, Padhola', 'Dhopadhola', 'Western', array( 'Uganda' ), 'Tororo District in eastern Uganda', 0.8, 34.05, 'left', 'A Luo-speaking people of Tororo, in eastern Uganda.' ),
		array( 'Jonam', '', '', 'Jonam', 'Western', array( 'Uganda' ), 'Pakwach District, along the Nile and Lake Albert', 2.4, 31.45, 'right', 'A Luo-speaking people of the river, in Pakwach where the Nile leaves Lake Albert.' ),
		array( 'Kakwa', '', '', 'Kakwa', 'Eastern', array( 'Uganda', 'South Sudan', 'DR Congo' ), 'Koboko in Uganda, Yei in South Sudan, and neighbouring DR Congo', 3.75, 30.85, 'left', 'A people whose home country lies where Uganda, South Sudan and DR Congo meet. Their language is close to Bari.' ),
		array( 'Kalenjin', '', 'Kalengin', 'Kalenjin', 'Southern', array( 'Kenya' ), 'The western highlands and Rift Valley of Kenya', 0.55, 35.7, 'right', 'A family of related peoples in the western highlands of Kenya, the Nandi among them.' ),
		array( 'Karimojong', '', 'Karamojong', 'Ŋakarimojoŋ', 'Eastern', array( 'Uganda' ), 'Karamoja, in north-eastern Uganda', 2.55, 34.45, 'left', 'A cattle-keeping people of the plains of Karamoja, in north-eastern Uganda.' ),
		array( 'Kumam', '', '', 'Kumam', 'Western', array( 'Uganda' ), 'Kaberamaido and the country around Lake Kyoga', 1.78, 33.15, 'left', 'A people of the Lake Kyoga country in Uganda, whose language is close to Lango and Acholi.' ),
		array( 'Labwor', 'Ethur', 'Thur, Jo Abwor', 'Leb Thur', 'Western', array( 'Uganda' ), 'The Labwor Hills of Abim District, in north-eastern Uganda', 2.71, 33.66, 'right', 'A Luo-speaking people of the Labwor Hills, on the western edge of Karamoja.' ),
		array( 'Logo', '', '', 'Logoti', 'Central Sudanic', array( 'DR Congo' ), 'Faradje in Haut-Uele, north-eastern DR Congo', 3.6, 29.8, 'left', 'A people of Faradje, in the far north-east of DR Congo.' ),
		array( 'Lopit', '', '', 'Lopit', 'Eastern', array( 'South Sudan' ), 'The Lopit mountains, near Torit in Eastern Equatoria', 4.6, 32.85, 'right', 'A people of the Lopit mountains in Eastern Equatoria, South Sudan.' ),
		array( 'Lugbara', '', '', 'Lugbarati', 'Central Sudanic', array( 'Uganda', 'DR Congo' ), 'Arua and the high country of West Nile, and neighbouring DR Congo', 3.02, 30.9, 'left', 'A people of the high country around Arua, on both sides of the Uganda and Congo border.' ),
		array( 'Madi', 'Ma’di', '', 'Ma’di', 'Central Sudanic', array( 'Uganda', 'South Sudan' ), 'Adjumani and Moyo in Uganda, and Magwi in South Sudan', 3.45, 31.9, 'right', 'A people of both banks of the Nile where it crosses from Uganda into South Sudan.' ),
		array( 'Metu', '', '', '', 'Central Sudanic', array( 'Uganda' ), 'The Metu hills of Moyo District, in north-western Uganda', 3.68, 31.78, 'right', 'A people of the hills of Moyo, above the Nile in north-western Uganda.' ),
		array( 'Mundari', '', '', 'Mundari', 'Eastern', array( 'South Sudan' ), 'Terekeka, along the White Nile north of Juba', 5.45, 31.75, 'right', 'A cattle-keeping people of the White Nile, north of Juba.' ),
		array( 'Okebu', '', 'Okebi, Kebu, Ke’bu', 'Ndo', 'Central Sudanic', array( 'Uganda', 'DR Congo' ), 'Zombo District in Uganda, and neighbouring DR Congo', 2.68, 30.75, 'left', 'A people of the Uganda and Congo border, long known as smiths and ironworkers.' ),
		array( 'Pari', 'Jo Pari', 'Päri', 'Dhi Pari', 'Western', array( 'South Sudan' ), 'Lafon, in Eastern Equatoria', 5.03, 32.47, 'right', 'A Luo-speaking people of Lafon Hill, in Eastern Equatoria, South Sudan.' ),
		array( 'Samburu', '', '', 'Samburu', 'Eastern', array( 'Kenya' ), 'Samburu County, in north-central Kenya', 1.2, 36.95, 'right', 'A Maa-speaking people of the dry country of northern Kenya.' ),
		array( 'Sebei', 'Sabiny', '', 'Kupsabiny', 'Southern', array( 'Uganda' ), 'The northern slopes of Mount Elgon, around Kapchorwa', 1.4, 34.5, 'left', 'A people of the northern slopes of Mount Elgon, in eastern Uganda.' ),
		array( 'Shilluk', 'Chollo', 'Shiluk', 'Shilluk', 'Western', array( 'South Sudan' ), 'The White Nile around Kodok and Malakal', 9.8, 32.1, 'right', 'A people of the White Nile in the north of South Sudan, with a long line of kings.' ),
		array( 'Toposa', '', 'Taposa, Tabosa', 'Toposa', 'Eastern', array( 'South Sudan' ), 'The country around Kapoeta, in Eastern Equatoria', 4.77, 33.6, 'right', 'A cattle-keeping people of the plains around Kapoeta, in the south-east of South Sudan.' ),
	);
	foreach ( $list as $c ) {
		$slug = slugify( $c[0] );
		if ( val( "SELECT COUNT(*) FROM content WHERE type='community' AND (slug=? OR title=?)", array( $slug, $c[0] ) ) ) {
			continue;
		}
		$d = array( 'self_name' => $c[1], 'other_names' => $c[2], 'language' => $c[3], 'branch' => $c[4], 'countries' => $c[5], 'homelands' => $c[6], 'lat' => (string) $c[7], 'lng' => (string) $c[8], 'label_side' => $c[9], 'greeting' => '', 'consent' => 'not_asked', 'access' => 'public' );
		insert( 'content', array( 'type' => 'community', 'slug' => $slug, 'title' => $c[0], 'excerpt' => $c[10], 'body' => '', 'status' => 'published', 'data' => json_encode( $d, JSON_UNESCAPED_UNICODE ), 'published' => now(), 'created' => now(), 'updated' => now() ) );
	}
	// The names used on the festival list, for communities that were already here. Their addresses stay the same.
	foreach ( array( 'luo' => array( 'Luo', 'Jaluo', 'Luo' ), 'teso' => array( 'Teso', 'Iteso', 'Teso' ), 'maasai' => array( 'Maasai', 'Maasai', 'Masai' ) ) as $slug => $n ) {
		$r = row( "SELECT id, data FROM content WHERE type='community' AND slug=? AND title=?", array( $slug, $n[0] ) );
		$d = $r ? json_decode( (string) $r['data'], true ) : null;
		if ( is_array( $d ) ) {
			$d['other_names'] = ! empty( $d['other_names'] ) ? $d['other_names'] : $n[2];
			update( 'content', array( 'title' => $n[1], 'data' => json_encode( $d, JSON_UNESCAPED_UNICODE ) ), $r['id'] );
		}
	}
}
