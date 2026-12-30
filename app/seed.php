<?php
/** Starting content from the Nilotes Connection briefs. Runs once, from setup.php. */
function add_item( $type, $title, $excerpt, $data = array(), $extra = array() ) {
	$slug = $extra['slug'] ?? slugify( $title );
	unset( $extra['slug'] );
	return insert( 'content', $extra + array( 'type' => $type, 'slug' => $slug, 'title' => $title, 'excerpt' => $excerpt, 'body' => '', 'status' => 'published', 'data' => json_encode( $data, JSON_UNESCAPED_UNICODE ), 'published' => now(), 'created' => now(), 'updated' => now() ) );
}
function add_offers( $id, $list ) {
	foreach ( $list as $i => $o ) {
		insert( 'offers', array( 'content_id' => $id, 'name' => $o[0], 'price' => $o[1], 'capacity' => $o[2], 'stock' => $o[2], 'note' => $o[3] ?? '', 'position' => $i ) );
	}
}
function seed() {
	// title, self name, language, branch, countries, homelands, lat, lng, label side, greeting, summary
	$communities = array(
		array( 'Acholi', 'Acoli', 'Acholi', 'Western', array( 'Uganda', 'South Sudan' ), 'Northern Uganda and the south of South Sudan', 3.15, 32.6, 'left', 'Itye nining?', 'A Luo-speaking people of northern Uganda and neighbouring South Sudan.' ),
		array( 'Bari', 'Bari', 'Bari', 'Eastern', array( 'South Sudan' ), 'Both banks of the White Nile around Juba', 4.85, 31.6, 'left', '', 'A people of the White Nile, whose home country surrounds the city of Juba.' ),
		array( 'Datoga', 'Datooga', 'Datooga', 'Southern', array( 'Tanzania' ), 'Northern Tanzania, around Lake Eyasi and Mount Hanang', -4.3, 35.2, 'right', '', 'Speakers of the southernmost of the Southern Nilotic languages, in northern Tanzania.' ),
		array( 'Dinka', 'Jiëëŋ', 'Thuɔŋjäŋ', 'Western', array( 'South Sudan' ), 'The Nile basin of South Sudan, from Bahr el Ghazal to Bor', 8.0, 29.7, 'left', '', 'Many related communities across the plains and rivers of South Sudan.' ),
		array( 'Lango', 'Laŋo', 'Leb Laŋo', 'Western', array( 'Uganda' ), 'Northern Uganda, north of Lake Kyoga', 2.2, 32.9, 'left', '', 'A people of northern Uganda, between Lake Kyoga and the Acholi country.' ),
		array( 'Luo', 'Joluo', 'Dholuo', 'Western', array( 'Kenya', 'Tanzania', 'Uganda' ), 'The shores of Lake Victoria', -0.5, 34.4, 'left', 'Misawa', 'A lakeside people of western Kenya and northern Tanzania.' ),
		array( 'Maasai', 'Ilmaasai', 'Maa', 'Eastern', array( 'Kenya', 'Tanzania' ), 'The Rift Valley plains of southern Kenya and northern Tanzania', -2.3, 36.2, 'right', 'Supa', 'Maa-speaking communities of the Rift Valley and its plains.' ),
		array( 'Nandi', 'Nandi', 'Nandi', 'Southern', array( 'Kenya' ), 'The Nandi Hills of western Kenya', 0.15, 35.15, 'right', 'Chamgei', 'A Kalenjin-speaking people of the highlands of western Kenya.' ),
		array( 'Nuer', 'Naath', 'Thok Naath', 'Western', array( 'South Sudan', 'Ethiopia' ), 'The Nile, Sobat and Bahr el Zeraf country, and Gambella', 8.5, 31.9, 'right', 'Malɛ', 'A people of the rivers and grasslands of South Sudan and western Ethiopia.' ),
		array( 'Pökoot', 'Pökoot', 'Pakot', 'Southern', array( 'Kenya', 'Uganda' ), 'West Pokot and Baringo in Kenya, and Amudat in Uganda', 1.55, 35.35, 'right', '', 'A Southern Nilotic people of both hills and plains, on the Kenya and Uganda border.' ),
		array( 'Teso', 'Iteso', 'Ateso', 'Eastern', array( 'Uganda', 'Kenya' ), 'Eastern Uganda and western Kenya', 1.3, 33.75, 'left', 'Yoga', 'A people of eastern Uganda, with communities across the border in Kenya.' ),
		array( 'Turkana', 'Ŋiturkana', 'Ŋaturkana', 'Eastern', array( 'Kenya' ), 'North-western Kenya, west of Lake Turkana', 3.3, 35.45, 'right', 'Ejoka', 'A people of the dry country between Lake Turkana and the Ugandan escarpment.' ),
	);
	$cid = array();
	foreach ( $communities as $c ) {
		$cid[ $c[0] ] = add_item( 'community', $c[0], $c[10], array( 'self_name' => $c[1], 'language' => $c[2], 'branch' => $c[3], 'countries' => $c[4], 'homelands' => $c[5], 'lat' => (string) $c[6], 'lng' => (string) $c[7], 'label_side' => $c[8], 'greeting' => $c[9], 'consent' => 'not_asked', 'access' => 'public' ) );
	}
	foreach ( array(
		array( 'Nilotes Sound Room', 'Live sessions with musicians carrying Nilotic sound forward.', 'sound' ),
		array( 'Nilotes Spotlight', 'Portraits of people making a difference in their field.', 'spotlight' ),
		array( 'Nilotes Tourism', 'Journeys to the landscapes and places that hold our history.', 'journey' ),
		array( 'Bloodlines', 'Families and clans tell the story of their lineage.', 'lineage' ),
		array( 'Ancestral Echoes', 'Elders share memory, wisdom and oral history.', 'echo' ),
		array( 'Where They Are From', 'Well-known faces return to the places that shaped them.', 'place' ),
	) as $i => $p ) {
		add_item( 'production', $p[0], $p[1], array( 'plate' => $p[2] ), array( 'position' => $i ) );
	}
	$ed = add_item( 'edition', 'ROOTED', 'One gathering for music, fashion, food, film and memory. Come as you are. Bring where you are from.', array( 'year' => '2027', 'date_text' => 'September 2027', 'venue' => 'Innovation District, Kampala', 'theme' => 'To be rooted is to know where you stand. This year’s festival brings Nilotic communities, artists and friends together to celebrate what holds us and to imagine what grows from it.' ), array( 'slug' => 'rooted-2027' ) );
	add_item( 'event', 'ROOTED: Nilotes Connection Festival 2027', 'Music, fashion, food, film and memory in one gathering.', array( 'kind' => 'Festival', 'date_text' => 'September 2027', 'venue' => 'Innovation District', 'city' => 'Kampala', 'booking' => 'soon', 'edition' => $ed, 'waitlist' => '1' ), array( 'slug' => 'rooted-2027', 'body' => 'One gathering for music, fashion, food, film and memory. Come as you are. Bring where you are from.' ) );
	foreach ( array(
		array( 'Sample: Sound Room, live in Kampala', 'Performance', 38, '18:30', '21:30', 'An evening of live music with room to sit close and listen.', array( array( 'Early bird', 20000, 30, 'First 30 only' ), array( 'Standard', 35000, 120 ), array( 'Student', 15000, 40, 'Bring your student card' ) ) ),
		array( 'Sample: An evening with new writing', 'Book launch', 52, '17:00', '19:00', 'Readings, conversation and a table of books to take home.', array( array( 'Free place', 0, 40 ) ) ),
		array( 'Sample: Family language morning', 'Language session', 66, '10:00', '12:30', 'Songs, greetings and first words for children and the adults who bring them.', array( array( 'Family of four', 0, 0 ) ) ),
	) as $s ) {
		$day = date( 'Y-m-d', time() + $s[2] * 86400 );
		add_offers( add_item( 'event', $s[0], $s[5], array( 'kind' => $s[1], 'start' => $day . 'T' . $s[3], 'end' => $day . 'T' . $s[4], 'venue' => 'Venue to be confirmed', 'city' => 'Kampala', 'booking' => 'open', 'max_qty' => '6', 'waitlist' => '1', 'refund' => 'Sample rule: full refund up to seven days before the event.', 'access_info' => 'Sample: step-free entrance and seating on request.' ), array( 'sample' => 1, 'body' => $s[5] . "\n\nThis is a sample event so staff can try booking. Remove it before launch." ) ), $s[6] );
	}
	$find = 'Ask a university or national library, or search for the title on WorldCat.';
	$old  = ' Written by a colonial-era official, so read it as an outsider’s record of its time.';
	foreach ( array(
		array( 'Song of Lawino', 'Okot p’Bitek', '1966', 'East African Publishing House', 'English, from the Acholi', 'Acholi', 'New writing', 'A long poem in the voice of an Acholi woman who defends her people’s ways to a husband who has turned from them.' ),
		array( 'The River and the Source', 'Margaret A. Ogola', '1994', 'Focus Publications', 'English', 'Luo', 'New writing', 'A novel that follows generations of women in one Luo family through a century of change in Kenya.' ),
		array( 'History of the Southern Luo, Volume 1', 'Bethwell A. Ogot', '1967', 'East African Publishing House', 'English', 'Luo', 'History', 'A study of Luo migration and settlement by a Kenyan historian who drew on oral traditions.' ),
		array( 'The Nuer', 'E. E. Evans-Pritchard', '1940', 'Clarendon Press', 'English', 'Nuer', 'History', 'An anthropologist’s account of Nuer livelihood and political life, widely read and widely debated.' ),
		array( 'The Lango', 'J. H. Driberg', '1923', 'T. Fisher Unwin', 'English', 'Lango', 'History', 'An early account of Lango history, custom and language.' . $old ),
		array( 'The Nandi: Their Language and Folk-lore', 'A. C. Hollis', '1909', 'Clarendon Press', 'English and Nandi', 'Nandi', 'Language and dictionaries', 'Nandi stories, proverbs and riddles with a grammar.' . $old ),
		array( 'The Masai: Their Language and Folklore', 'A. C. Hollis', '1905', 'Clarendon Press', 'English and Maa', 'Maasai', 'Folktales', 'Maa stories, proverbs, riddles and songs with a grammar.' . $old ),
	) as $i => $b ) {
		add_item( 'book', $b[0], $b[7], array( 'author' => $b[1], 'year' => $b[2], 'publisher' => $b[3], 'language' => $b[4], 'communities' => array( $cid[ $b[5] ] ), 'collection' => $b[6], 'access' => 'reference', 'find_copy' => $find ), array( 'position' => $i ) );
	}
	foreach ( array(
		array( 'Sample: We Are Nilotes T-shirt', 'tee.png', 'Clothing', 'Heavy cotton T-shirt with the words “We are Nilotes” across the chest.', array( array( 'Small', 60000, 10 ), array( 'Medium', 60000, 10 ), array( 'Large', 60000, 10 ), array( 'Extra large', 60000, 10 ) ) ),
		array( 'Sample: Rooted tote bag', 'tote.png', 'Bags', 'A natural canvas bag, big enough for books.', array( array( 'One size', 35000, 20 ) ) ),
		array( 'Sample: Nilotes Connection cap', 'cap.png', 'Clothing', 'A six-panel cap with an adjustable strap.', array( array( 'One size', 45000, 20 ) ) ),
	) as $i => $p ) {
		list( $img ) = save_upload( array( 'tmp_name' => __DIR__ . '/seed/' . $p[1], 'name' => $p[1], 'error' => 0 ), false, substr( $p[0], 8 ) . ', drawn sample' );
		add_offers( add_item( 'product', $p[0], $p[3], array( 'category' => $p[2] ), array( 'sample' => 1, 'image' => $img, 'position' => $i, 'body' => 'This is a sample product with a drawn picture. Replace it with your own photographs, sizes and price.' ) ), $p[4] );
	}
	add_item( 'page', 'Privacy notice', '', array(), array( 'slug' => 'privacy', 'status' => 'draft', 'body' => "**Draft for legal review.** Confirm this wording, the registration with Uganda’s Personal Data Protection Office and the hosting location with a lawyer before bookings open.\n\n## What we collect\n\nWhen you book, we keep your name, email address, phone number and the tickets you chose. When you buy a book or merchandise, we also keep your delivery address. When you join the newsletter or a waiting list, we keep your email address and the date you agreed.\n\n## Why we collect it\n\nTo send your tickets, let you in at the gate, deliver your order and answer you. We email you about new stories and events only if you agreed.\n\n## Your choices\n\nYou can ask to see, correct or delete what we hold about you, or withdraw your agreement, at any time. [Add contact details and how long records are kept.]" ) );
}
