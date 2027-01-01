<?php
/** What each kind of content is, and the form staff fill in for it. */
function types() {
	// type => [one, many, public address, has text body]
	return array(
		'community'  => array( 'Community', 'Communities', 'the-people', true ),
		'production' => array( 'Production', 'Productions', 'stories-media', true ),
		'episode'    => array( 'Story or episode', 'Stories & episodes', 'stories', true ),
		'article'    => array( 'Article', 'Articles', 'articles', true ),
		'event'      => array( 'Event', 'Events', 'experiences', true ),
		'edition'    => array( 'Festival edition', 'Festival editions', 'festival', true ),
		'book'       => array( 'Book', 'Books', 'books', true ),
		'product'    => array( 'Product', 'Products', 'shop', true ),
		'person'     => array( 'Person', 'People', 'people', true ),
		'partner'    => array( 'Partner', 'Partners', '', false ),
		'archive'    => array( 'Archive item', 'Archive items', '', true ),
		'page'       => array( 'Page', 'Pages', '', true ),
	);
}
/** A list staff keep in Settings, with anything already in use so that no event or book loses its label. */
function own_list( $name, $type, $key, $first ) {
	$mine = array_values( array_filter( array_map( 'trim', explode( "\n", (string) setting( $name ) ) ) ) );
	if ( ! $mine ) {
		return $first;
	}
	$used = array_filter( array_map( function ( $c ) use ( $key ) { return f( $c, $key ); }, array_map( 'unpack_item', rows( 'SELECT * FROM content WHERE type=?', array( $type ) ) ) ) );
	return array_values( array_unique( array_merge( $mine, $used ) ) );
}
function event_kinds() {
	return own_list( 'event_kinds', 'event', 'kind', array( 'Exhibition', 'Performance', 'Talk', 'Workshop', 'Language session', 'Heritage journey', 'Book launch', 'Festival' ) );
}
function collections() {
	return own_list( 'collections', 'book', 'collection', array( 'History', 'Language and dictionaries', 'Folktales', 'Children’s books', 'Photography', 'New writing' ) );
}

/** Field definitions: these drive the staff forms. */
function field_groups() {
	$consent = array(
		'title'  => 'Community consent',
		'fields' => array(
			'consent'      => array( 'Consent status', 'select', array( 'not_asked' => 'Not asked yet', 'requested' => 'Sent to community reviewer', 'changes' => 'Changes requested', 'approved' => 'Approved', 'refused' => 'Refused' ) ),
			'consent_by'   => array( 'Approved or refused by', 'text', 'Name and role of the person who speaks for the community. Required before approval is accepted.' ),
			'consent_date' => array( 'Date of decision', 'date' ),
			'consent_note' => array( 'Conditions or changes requested', 'textarea' ),
			'access'       => array( 'Access level', 'select', array( 'public' => 'Public', 'community' => 'Community only (hidden from the public site)', 'private' => 'Private' ) ),
			'tk_label'     => array( 'Traditional Knowledge Label', 'text', 'Only enter a label the community has chosen for itself through Local Contexts.' ),
			'tk_url'       => array( 'Link to the label', 'url' ),
		),
	);
	$sections = array(
		'origins'    => array( 'Origins and history', 'textarea' ),
		'traditions' => array( 'Traditions and ceremony', 'textarea' ),
		'food'       => array( 'Food', 'textarea' ),
		'dress'      => array( 'Dress', 'textarea' ),
		'music'      => array( 'Music', 'textarea' ),
		'sources'    => array( 'Sources', 'textarea', 'One per line.' ),
		'credits'    => array( 'Who contributed to and approved this page', 'textarea', 'One per line.' ),
	);
	return array(
		'community'  => array(
			array( 'title' => 'Directory entry', 'fields' => array(
				'self_name'     => array( 'Name the community uses for itself', 'text' ),
				'other_names'   => array( 'Other names in use', 'text' ),
				'language'      => array( 'Language', 'text' ),
				'branch'        => array( 'Language branch', 'select', array( '' => 'Not confirmed yet', 'Western' => 'Western Nilotic', 'Eastern' => 'Eastern Nilotic', 'Southern' => 'Southern Nilotic', 'Central Sudanic' => 'Central Sudanic' ) ),
				'countries'     => array( 'Countries', 'tags', 'Separate with commas.' ),
				'greeting'      => array( 'Greeting, written', 'text' ),
				'greeting_note' => array( 'What the greeting means', 'text' ),
				'greeting_audio' => array( 'Greeting, recorded', 'media', 'An MP3 recorded with a speaker, with their permission.' ),
				'homelands'     => array( 'Homelands, in words', 'text' ),
				'lat'           => array( 'Map latitude', 'text', 'For example 2.77' ),
				'lng'           => array( 'Map longitude', 'text', 'For example 32.30' ),
				'label_side'    => array( 'Map label side', 'select', array( 'right' => 'Right of the point', 'left' => 'Left of the point' ) ),
			) ),
			array( 'title' => 'Full profile (shown only after the community approves)', 'fields' => $sections ),
			$consent,
		),
		'production' => array(
			array( 'title' => 'Production', 'fields' => array(
				'plate'   => array( 'Title artwork', 'select', array( 'sound' => 'Sound', 'spotlight' => 'Spotlight', 'journey' => 'Journey', 'lineage' => 'Lineage', 'echo' => 'Echo', 'place' => 'Place' ), 'Used until a photograph is added.' ),
				'trailer' => array( 'Trailer (YouTube or Vimeo link)', 'url' ),
			) ),
		),
		'episode'    => array(
			array( 'title' => 'Story or episode', 'fields' => array(
				'format'     => array( 'Format', 'select', array( 'video' => 'Video', 'audio' => 'Audio', 'article' => 'Article' ) ),
				'production' => array( 'Production', 'rel1', 'production' ),
				'media_url'  => array( 'Video or audio link (YouTube, Vimeo, SoundCloud)', 'url' ),
				'duration'   => array( 'Length', 'text', 'For example 24 min' ),
				'people'     => array( 'People featured', 'rel', 'person' ),
				'communities' => array( 'Communities', 'rel', 'community' ),
				'transcript' => array( 'Transcript', 'textarea' ),
				'has_material' => array( 'This contains community material (needs consent before publishing)', 'checkbox' ),
			) ),
			$consent,
		),
		'event'      => array(
			array( 'title' => 'When and where', 'fields' => array(
				'kind'    => array( 'Type of event', 'select', array_combine( event_kinds(), event_kinds() ) ),
				'start'   => array( 'Starts', 'datetime' ),
				'end'     => array( 'Ends', 'datetime' ),
				'date_text' => array( 'Date in words', 'text', 'Only when the exact date is not confirmed, for example “September 2027”.' ),
				'venue'   => array( 'Venue', 'text' ),
				'address' => array( 'Address', 'text' ),
				'city'    => array( 'City', 'text' ),
				'map_url' => array( 'Map link (Google Maps)', 'url' ),
			) ),
			array( 'title' => 'Tickets', 'fields' => array(
				'booking'  => array( 'Booking', 'select', array( 'soon' => 'Not open yet (collects interest)', 'open' => 'Open', 'closed' => 'Closed', 'cancelled' => 'Event cancelled' ) ),
				'offers'   => array( 'Ticket types', 'offers', 'Number available', 'For example early bird, standard, VIP, group, student. Price 0 means free.' ),
				'max_qty'  => array( 'Most tickets per booking', 'number' ),
				'waitlist' => array( 'Open a waiting list when tickets run out', 'checkbox' ),
				'refund'   => array( 'Refund rule', 'textarea' ),
				'access_info' => array( 'Accessibility', 'textarea' ),
			) ),
			array( 'title' => 'Linked to', 'fields' => array(
				'edition' => array( 'Festival edition', 'rel1', 'edition' ),
				'books'   => array( 'Books', 'rel', 'book' ),
				'people'  => array( 'People', 'rel', 'person' ),
				'gallery' => array( 'Photographs from the event', 'gallery' ),
			) ),
		),
		'edition'    => array(
			array( 'title' => 'Edition', 'fields' => array(
				'year'      => array( 'Year', 'number' ),
				'date_text' => array( 'Dates in words', 'text' ),
				'venue'     => array( 'Venue', 'text' ),
				'lat'       => array( 'Venue on the map: latitude', 'text', 'For example 0.31. In Google Maps, press and hold on the venue to see both numbers. Leave both empty to hide the map, unless the venue mentions Kampala.' ),
				'lng'       => array( 'Venue on the map: longitude', 'text', 'For example 32.58' ),
				'map_name'  => array( 'Name beside the pin', 'text', 'Usually the city. Leave empty to use the venue.' ),
				'theme'     => array( 'Theme', 'textarea' ),
				'programme' => array( 'Programme', 'rows', array( 'day' => 'Day', 'time' => 'Time', 'title' => 'Session', 'stage' => 'Stage' ) ),
				'lineup'    => array( 'Line-up', 'rows', array( 'name' => 'Name', 'field' => 'What they do' ) ),
				'travel'    => array( 'Venue and travel', 'textarea' ),
				'partners'  => array( 'Partners', 'rel', 'partner' ),
				'gallery'   => array( 'Photographs', 'gallery' ),
				'film'      => array( 'Highlights film (YouTube or Vimeo link)', 'url' ),
			) ),
		),
		'book'       => array(
			array( 'title' => 'Book', 'fields' => array(
				'author'      => array( 'Author', 'text' ),
				'collection'  => array( 'Collection', 'select', array_combine( collections(), collections() ) ),
				'year'        => array( 'First published', 'text' ),
				'publisher'   => array( 'Publisher', 'text' ),
				'language'    => array( 'Language', 'text' ),
				'english'     => array( 'Title in English', 'text', 'For a book in another language.' ),
				'translator'  => array( 'Translated by', 'text' ),
				'illustrator' => array( 'Illustrated by', 'text' ),
				'communities' => array( 'Communities', 'rel', 'community' ),
				'access'      => array( 'Access', 'select', array( 'reference' => 'Reference: details and where to find it', 'free' => 'Read free', 'buy' => 'Buy' ) ),
				'rights'      => array( 'Proof of rights', 'textarea', 'Staff only. Record the permission or licence before selling or sharing.' ),
			) ),
			array( 'title' => 'Buy', 'fields' => array(
				'format'  => array( 'Format', 'select', array( 'print' => 'Print', 'ebook' => 'E-book' ) ),
				'offers'  => array( 'Price and copies', 'offers', 'Copies in stock', 'One row, for example “Paperback”. For an e-book, enter a large number of copies.' ),
				'ebook'   => array( 'E-book file', 'private', 'PDF or EPUB. Kept off the public site and delivered only to buyers.' ),
			) ),
			array( 'title' => 'Read free or reference', 'fields' => array(
				'pdf'       => array( 'PDF to read and download', 'media', 'Only a book that is out of copyright, or that the author or its licence lets you share.' ),
				'pdf_url'   => array( 'Or a link to a PDF on another website', 'url' ),
				'read_url'  => array( 'Read online link', 'url' ),
				'licence'   => array( 'Licence and credit, shown on the book’s page', 'textarea' ),
				'sample'    => array( 'Sample', 'media', 'PDF' ),
				'find_copy' => array( 'Where to find a copy', 'textarea' ),
			) ),
		),
		'person'     => array(
			array( 'title' => 'Person', 'fields' => array(
				'group'      => array( 'Appears as', 'select', array( 'featured' => 'Featured person', 'team' => 'Leadership team', 'board' => 'Governance', 'creative' => 'Creative directory' ) ),
				'role'       => array( 'Role or field', 'text' ),
				'communities' => array( 'Communities', 'rel', 'community' ),
				'link'       => array( 'Website or social link', 'url' ),
				'permission' => array( 'This person has agreed to appear on the site', 'checkbox', 'The page stays hidden until this is ticked.' ),
			) ),
		),
		'product'    => array(
			array( 'title' => 'Product', 'fields' => array(
				'category' => array( 'Category', 'text', 'For example Clothing or Bags.' ),
				'maker'    => array( 'Made by', 'rel1', 'person' ),
				'gallery'  => array( 'More photographs', 'gallery' ),
				'offers'   => array( 'Sizes, prices and stock', 'offers', 'In stock', 'One row per size. Use “One size” when there is only one.' ),
			) ),
		),
		'article'    => array(),
		'page'       => array(),
		'partner'    => array(
			array( 'title' => 'Partner', 'fields' => array(
				'kind'    => array( 'Type', 'text', 'For example media partner.' ),
				'website' => array( 'Website', 'url' ),
				'from'    => array( 'From', 'date' ),
				'to'      => array( 'Until', 'date' ),
			) ),
		),
		'archive'    => array(
			array( 'title' => 'Archive item', 'fields' => array(
				'communities' => array( 'Communities', 'rel', 'community' ),
				'kind'        => array( 'Kind', 'select', array( 'photo' => 'Photograph', 'audio' => 'Audio', 'video' => 'Video', 'document' => 'Document', 'object' => 'Object' ) ),
				'item_date'   => array( 'Date or period', 'text' ),
				'place'       => array( 'Place', 'text' ),
				'contributor' => array( 'Contributor', 'text' ),
				'storage'     => array( 'Where the original is kept', 'text', 'Originals belong in separate storage, not on this website.' ),
				'media_url'   => array( 'Link to the web copy', 'url', 'Only add a link here for items approved for the public.' ),
			) ),
			$consent,
		),
	);
}

function type_fields( $type ) {
	$out = array();
	foreach ( field_groups()[ $type ] ?? array() as $g ) {
		$out += $g['fields'];
	}
	return $out;
}

function settings_groups() {
	return array(
		'Website'          => array(
			'closed'      => array( 'Close the website to visitors. Staff who are signed in still see it.', 'checkbox' ),
			'closed_text' => array( 'What visitors read while it is closed', 'textarea' ),
			'visits_off'  => array( 'Stop counting visits. The counter uses no cookies and keeps only daily totals.', 'checkbox' ),
			'notice_on'   => array( 'Show an announcement at the top of every page', 'checkbox' ),
			'notice'      => array( 'Announcement', 'text', 'One short sentence.' ),
			'notice_to'   => array( 'The announcement opens', 'to', 'Leave empty for no link.' ),
		),
		'Contact'          => array(
			'email'   => array( 'Public email', 'text' ),
			'phone'   => array( 'Public phone', 'text' ),
			'address' => array( 'Address', 'text' ),
			'notify'  => array( 'Send enquiries to', 'text', 'Leave empty to use the public email.' ),
		),
		'Social links'     => array(
			'youtube' => array( 'YouTube', 'url' ), 'instagram' => array( 'Instagram', 'url' ), 'facebook' => array( 'Facebook', 'url' ), 'tiktok' => array( 'TikTok', 'url' ), 'x' => array( 'X', 'url' ),
		),
		'Shop'             => array(
			'delivery_options' => array( 'Delivery choices', 'rows', array( 'name' => 'Name', 'price' => 'Price (UGX)', 'address' => 'Needs an address? (yes or no)' ) ),
			'delivery' => array( 'Delivery areas and times, in words', 'textarea' ),
			'hold_hours' => array( 'Hours to hold an unpaid mobile money order', 'number', 'Leave empty for 24. After this the order is cancelled and the items go back on sale.' ),
			'momo_mtn' => array( 'MTN Mobile Money: number or merchant code, and the name on it', 'text', 'Lets buyers pay by phone while no payment provider is connected. Staff confirm each payment by hand.' ),
			'momo_airtel' => array( 'Airtel Money: number or merchant code, and the name on it', 'text' ),
		),
		'Email and address' => array(
			'mail_live' => array( 'Send real emails (leave off on your own computer; every email is kept in the Outbox either way)', 'checkbox' ),
			'mail_from' => array( 'Emails come from', 'text', 'For example tickets@yourdomain. It must be an address on the website’s own domain.' ),
			'site_url'  => array( 'Website address', 'url', 'Fill in when the site goes live, for example https://nilotesconnection.org. Used in emails and QR codes.' ),
		),
		'Lists'            => array(
			'event_kinds' => array( 'Types of event', 'textarea', 'One per line. Leave empty for the original list.' ),
			'collections' => array( 'Book collections', 'textarea', 'One per line. Leave empty for the original list.' ),
		),
	);
}
