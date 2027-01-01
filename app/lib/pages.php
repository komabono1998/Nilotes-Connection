<?php
/**
 * Everything on the public pages that staff can change, with the original wording as the default.
 *
 * site_pages() lists each page, its sections, and the fields in each section. A field is
 * array( label, type, original, help ) and is read in the views with w( 'page.section.field' ).
 * Only wording that differs from the original is stored (settings row "site"). An emptied heading or list goes back to the
 * original; an emptied text or button stays empty, which hides it (may_be_empty).
 *   pin   the section stays first and cannot be hidden        keep  it can move but not be hidden
 *   more  other places where its content is managed           see   the section is edited on another page
 */
function site_pages() {
	static $p = null;
	if ( null !== $p ) {
		return $p;
	}
	$head = function ( $t, $l, $more = array() ) {
		return array( 'Page heading', array( 'title' => array( 'Heading', 'line', $t ), 'lead' => array( 'Introduction', 'para', $l ), 'photo' => array( 'Photograph', 'media', '', 'Sits on the right of the heading. Leave empty for the map background.' ) ) + $more, 'pin' => 1 );
	};
	$b     = function ( $w, $to, $k = 'b', $l = 'Button' ) {
		return array( $k => array( $l . ' words', 'line', $w ), $k . '_to' => array( $l . ' opens', 'to', $to ) );
	};
	$intro = function ( $t, $x, $w, $to ) use ( $b ) {
		return array( 'title' => array( 'Heading', 'line', $t ), 'text' => array( 'Introduction', 'para', $x ) ) + $b( $w, $to );
	};
	$icons = array( 'archive' => 'Archive box', 'film' => 'Film', 'learn' => 'Open book', 'globe' => 'Globe', 'stage' => 'Stage', 'craft' => 'Craft', 'compass' => 'Compass', 'growth' => 'Growth' );
	$pil   = array( 'name' => 'Name (two words, or two parts joined by &)', 'why' => array( 'Purpose', 'para' ), 'what' => array( 'What it covers, separated by commas', 'para' ), 'b' => 'Button words', 'to' => array( 'Button opens', 'to' ), 'icon' => array( 'Icon', 'select', $icons ) );
	$rows  = function ( $keys, $list ) {
		return array_map( function ( $r ) use ( $keys ) { return array_combine( $keys, $r ); }, $list );
	};
	$books = 'Histories, language books, folktales, photography and new writing, chosen for readers who want to know more and pass it on.';

	$p = array(
		'home' => array( 'Homepage', '', array(
			'hero'    => array( 'Opening', array(
				'title' => array( 'Headline', 'line', 'We are Nilotes.' ),
				'lead'  => array( 'Line under the headline', 'para', 'Different communities. Shared histories. Endless possibilities.' ),
			) + $b( 'Explore our world', 'the-people/', 'a', 'First button' ) + $b( 'Discover our stories', 'stories-media/', 'b', 'Second button' ) + array(
				'quick'    => array( 'Quick links at the side', 'list', $rows( array( 'label', 'to', 'note' ), array( array( 'Contact us', 'partners/#partner', '' ), array( 'ROOTED 2027', 'festival/', '' ), array( 'Books and library', 'books/', '' ), array( 'Merchandise', 'shop/', '' ), array( 'Become a partner', 'partners/', '' ) ) ), '', 'cols' => array( 'label' => 'Words', 'to' => array( 'Opens', 'to' ), 'note' => 'Line in the preview (leave empty and the site writes it)' ), 'one' => 'link' ),
				'portrait' => array( 'Opening portrait', 'media', '', 'A cut-out photograph (PNG with a clear background) of one person, about 1200 pixels tall. It stands in front of the sun. Use it only with their permission.', 'set' => 'hero_portrait' ),
				'image'    => array( 'Opening photograph', 'media', '', 'Fills the opening instead of the sun. Name the people and community in the caption, with their permission.', 'set' => 'hero_image' ),
				'video'    => array( 'Opening film (link to an MP4)', 'url', '', 'A short, silent, compressed film.', 'set' => 'hero_video' ),
				'caption'  => array( 'Caption and credit', 'line', '', '', 'set' => 'hero_caption' ),
			), 'pin' => 1 ),
			'finder'  => array( 'Find an event bar', array( 'title' => array( 'Heading', 'line', 'Find an event' ) ), 'more' => array( 'event' ), 'note' => 'Appears while there are events coming up.' ),
			'who'     => array( 'Who we are, with figures', array(
				'title' => array( 'Heading', 'line', 'Rooted in culture. Connected to the world.' ),
				'lead'  => array( 'First paragraph, larger', 'para', 'Nilotes Connection began in 2019 as a cultural media and experiential platform. Today we are building something more lasting: a home for Nilotic heritage, where histories are recorded, languages are heard, and a new generation can see itself clearly.' ),
				'text'  => array( 'Second paragraph', 'para', 'We work with communities, elders, artists and researchers. We honour what we share without erasing what makes each community its own.' ),
			) + $b( 'Read our story', 'our-story/' ) + array(
				'photo' => array( 'Photograph in the sun', 'media', '', 'Wide photographs with people near the middle fit best.' ),
				'photo2' => array( 'Second photograph', 'media', '', 'Leave the next three empty and the site picks some from the last edition.' ),
				'photo3' => array( 'Third photograph', 'media', '' ),
				'photo4' => array( 'Fourth photograph', 'media', '' ),
				'year' => array( 'Year founded', 'line', '2019' ),
				'n1'   => array( 'Words under the year', 'line', 'Founded' ),
				'n2'   => array( 'Words under the number of communities', 'line', 'Communities in the directory' ),
				'n3'   => array( 'Words under the number of countries', 'line', 'Countries they call home' ),
				'n4'   => array( 'Words under the number of productions', 'line', 'Original productions' ),
			), 'note' => 'The numbers count themselves from the content on the site.' ),
			'pillars' => array( 'The eight pillars', array(
				'title' => array( 'Heading', 'line', 'One institution. Eight pillars.' ),
				'text'  => array( 'Introduction', 'para', 'Spin the wheel, or choose a pillar, to see what each one does.' ),
				'list'  => array( 'Pillars', 'list', $rows( array( 'name', 'what', 'icon', 'to', 'b', 'why' ), array(
					array( 'Heritage & Research', 'Archives, oral history, languages, research and cultural preservation.', 'archive', 'the-people/', 'Explore the people', 'A reliable, accessible and enduring record of Nilotic history and cultural knowledge.' ),
					array( 'Media & Storytelling', 'Films, documentaries, music, publishing, podcasts and digital content.', 'film', 'stories-media/', 'Watch and listen', 'Nilotic stories made visible, compelling and open to the world.' ),
					array( 'Education & Knowledge', 'Learning, fellowships, scholarships, language and youth programmes.', 'learn', 'books/', 'Browse the library', 'Younger generations who understand, value and take part in their heritage.' ),
					array( 'Community & Diaspora', 'Networks, chapters, cultural exchange and professional connections.', 'globe', 'the-people/', 'Find your community', 'People connected across communities, borders and the diaspora.' ),
					array( 'Festivals & Experiences', 'ROOTED, regional activations, exhibitions and cultural gatherings.', 'stage', 'festival/', 'See the festival', 'An internationally recognised annual celebration of Nilotic culture.' ),
					array( 'Creative Industries', 'Fashion, design, music, artisan development and cultural enterprise.', 'craft', 'shop/', 'Visit the shop', 'Culture as an engine of enterprise, employment and sustainable income.' ),
					array( 'Tourism & Partnerships', 'Heritage destinations, international exchange and institutional partnerships.', 'compass', 'partners/', 'Partner with us', 'Nilotic places and stories opened to visitors, partners and institutions.' ),
					array( 'Enterprise & Sustainability', 'Merchandise, licensing, sponsorships, investments and endowment.', 'growth', 'partners/', 'Support the work', 'An institution that lasts beyond any one sponsor, event or leader.' ),
				) ), '', 'cols' => $pil, 'fixed' => 1, 'one' => 'pillar' ),
			), 'note' => 'Shown on the homepage and on Our Story. The wheel always has eight parts.' ),
			'peoples' => array( 'The peoples and the map', $intro( 'Every community has a story of its own.', 'Meet the peoples of the Nilotic world: where they come from, what they speak, how they celebrate, and who is carrying the story forward today.', 'Explore the people', 'the-people/' ), 'more' => array( 'community' ) ),
			'voices'  => array( 'Our stories', $intro( 'Our stories, in our own voices.', 'Watch, listen and read original work from the Nilotes Connection media house, from music sessions to family histories.', 'Watch and listen', 'stories-media/' ), 'more' => array( 'production' ) ),
			'events'  => array( 'Next events', $intro( 'Come and be part of it.', 'Exhibitions, talks, performances, workshops and book launches. Find an event near you and book your place in minutes.', 'See all events', 'experiences/' ), 'more' => array( 'event' ) ),
			'festival' => array( 'The festival', $b( 'Get tickets', 'festival/#tickets', 'a', 'First button' ) + $b( 'See the programme', 'festival/#programme', 'b', 'Second button' ), 'more' => array( 'edition' ), 'note' => 'The name, dates, place and text come from the festival edition.' ),
			'highlights' => array( 'Highlights of the last edition', array( 'title' => array( 'Heading', 'line', 'What it feels like to be there.' ), 'text' => array( 'Text', 'para', 'Drums, dancing, bold prints and good company. Highlights from the {year} edition.', 'Write {year} where the year should go.' ), 'b' => array( 'Button words', 'line', 'See all the photographs' ) ), 'more' => array( 'edition' ), 'note' => 'Shows the first six photographs of the latest past edition. Choose them under Festival editions.' ),
			'books'   => array( 'Books', $intro( 'Read where we come from.', $books, 'Browse the books', 'books/' ), 'more' => array( 'book' ) ),
			'shop'    => array( 'Merchandise', $intro( 'Wear the story.', 'Merchandise in celebration of culture, heritage and unity.', 'Visit the shop', 'shop/' ) + array( 'photo' => array( 'Photograph behind the merchandise', 'media', '', 'Large and wide, at least 2000 pixels across. Leave empty for plain orange.' ) ), 'more' => array( 'product' ) ),
			'partner' => array( 'Partner with us', $intro( 'Build this legacy with us.', 'We work with brands, cultural institutions, tourism bodies and media that want to support Nilotic heritage with care and ambition.', 'Partner with us', 'partners/' ), 'note' => 'The blocks beside it are the “Ways to work with us” on the Partners page.' ),
		) ),
		'story' => array( 'Our Story', 'our-story/', array(
			'opening' => array( 'Opening', array(
				'title'  => array( 'Headline', 'line', 'A generational institution for Nilotic identity.' ),
				'lead'   => array( 'Introduction', 'para', 'Nilotes Connection exists to preserve, celebrate and advance Nilotic heritage. We began in 2019 with media and live experiences. We are now building a permanent institution that will' ),
				'points' => array( 'It will…', 'list', $rows( array( 'strong', 'rest' ), array( array( 'document', 'the past,' ), array( 'serve', 'the present and' ), array( 'outlast', 'any single event, sponsor or leader.' ) ) ), 'These finish the sentence above.', 'cols' => array( 'strong' => 'Word in bold', 'rest' => 'Rest of the line' ), 'fixed' => 1, 'one' => 'line' ),
			), 'pin' => 1 ),
			'photos'  => array( 'Photographs that trade places', array( 'title' => array( 'Heading', 'line', 'Heritage, lived out loud.' ), 'text' => array( 'Introduction', 'para', 'Moments from our gatherings. Choose a photograph to bring it forward.' ), 'b' => array( 'Button words', 'line', 'See all the photographs' ), 'p1' => array( 'Large photograph', 'media', '', 'Wide photographs fit best.' ), 'p2' => array( 'Second photograph', 'media', '' ), 'p3' => array( 'Third photograph', 'media', '' ), 'p4' => array( 'Fourth photograph, if you like', 'media', '' ), 'p5' => array( 'Fifth photograph, if you like', 'media', '' ) ), 'note' => 'Appears once a photograph is chosen. The button opens the latest past edition.' ),
			'vision'  => array( 'Vision and mission', array(
				'v_title' => array( 'First heading', 'line', 'Our vision' ),
				'v_start' => array( 'Vision, first part', 'para', 'To become the world’s leading Pan-Nilotic cultural institution,' ),
				'v_aims'  => array( 'Vision, three aims', 'list', $rows( array( 'strong', 'rest' ), array( array( 'preserving', 'the heritage,' ), array( 'amplifying', 'the voices and' ), array( 'advancing', 'the creative, intellectual and social contribution' ) ) ), '', 'cols' => array( 'strong' => 'Word in bold', 'rest' => 'Rest of the line' ), 'fixed' => 1, 'one' => 'aim' ),
				'v_end'   => array( 'Vision, last part', 'para', 'of Nilotic peoples across generations and around the world.' ),
				'm_title' => array( 'Second heading', 'line', 'Our mission' ),
				'm_to'    => array( 'Mission, the word before the verbs', 'line', 'To' ),
				'm_verbs' => array( 'Mission, the verbs after “To”', 'list', $rows( array( 'word' ), array( array( 'connect' ), array( 'document' ), array( 'preserve' ), array( 'celebrate' ), array( 'advance' ) ) ), 'Commas and “and” are added for you.', 'cols' => array( 'word' => 'Verb' ), 'min' => 2, 'max' => 6, 'one' => 'verb' ),
				'm_mid'   => array( 'Mission, middle part', 'line', 'Nilotic heritage through' ),
				'm_how'   => array( 'Mission, how', 'list', $rows( array( 'word' ), array( array( 'research' ), array( 'storytelling' ), array( 'education' ), array( 'cultural experiences' ), array( 'creative enterprise' ), array( 'community collaboration' ) ) ), 'Commas and “and” are added for you.', 'cols' => array( 'word' => 'Words' ), 'min' => 2, 'max' => 8, 'one' => 'line' ),
			) ),
			'values'  => array( 'What we stand for', array(
				'title' => array( 'Heading', 'line', 'What we stand for' ),
				'list'  => array( 'Values', 'list', $rows( array( 'name', 'text' ), array(
					array( 'Heritage and identity', 'Heritage is a living inheritance, not a museum piece.' ),
					array( 'Community ownership', 'The people represented have a real say in how their heritage is told.' ),
					array( 'Creativity and innovation', 'Tradition and new expression belong together.' ),
					array( 'Opportunity', 'Culture can open doors to learning, work and enterprise.' ),
					array( 'Unity in diversity', 'No single community, nationality or language defines the whole.' ),
					array( 'Stewardship', 'We decide with future generations in mind.' ),
				) ), '', 'cols' => array( 'name' => 'Value', 'text' => array( 'What it means', 'para' ) ), 'fixed' => 1, 'one' => 'value' ),
			) ),
			'pillars' => array( 'The eight pillars', array(), 'see' => 'home#pillars' ),
			'team'    => array( 'Leadership team and governance', array(
				'title'      => array( 'Team heading', 'line', 'Leadership team' ),
				'g_title'    => array( 'Governance heading', 'line', 'Governance' ),
				'governance' => array( 'Governance statement', 'long', '', '', 'set' => 'governance' ),
			), 'team' => 1, 'note' => 'Appears once you add at least one person, or a governance statement.' ),
		) ),
		'people' => array( 'The People', 'the-people/', array(
			'head'      => $head( 'Many peoples. One living heritage.', 'This is a growing record of Nilotic communities, made with the people it describes. Search by community, language or country, or start with a name you know.' ),
			'directory' => array( 'Map and directory', array( 'none' => array( 'When a search finds nothing', 'para', 'No community here matches that yet. Clear the search, or [write to us](/partners/) to help add one.' ) ), 'keep' => 1, 'more' => array( 'community' ) ),
			'languages' => array( 'Language branches', array(
				'title' => array( 'Heading', 'line', 'About the language branches' ),
				'text'  => array( 'Text', 'long', "Linguists group Nilotic languages as Western, Eastern and Southern. Acholi, Lango, Dinka, Nuer and Dholuo are Western; Bari, Teso-Turkana and Maa are Eastern; Nandi, Pakot and Datoga are Southern. Some communities here, such as the Lugbara and the Madi, speak Central Sudanic languages, from a neighbouring family.\n\nThese labels describe languages. They do not rank people or set limits on identity.\n\nEach point marks one place within a homeland. It is not a boundary." ),
			) ),
			'faces'     => array( 'Featured people and creative directory', array( 'f_title' => array( 'Heading over featured people', 'line', 'People to know' ), 'c_title' => array( 'Heading over the creative directory', 'line', 'Creative directory' ) ), 'more' => array( 'person' ), 'note' => 'Appears once someone is added under People as “Featured person” or “Creative directory”.' ),
		) ),
		'community' => array( 'Community pages', '', array(
			'wait' => array( 'While a profile waits for approval', array(
				'title' => array( 'Heading', 'line', 'This story is for the community to tell.' ),
				'text'  => array( 'Text', 'long', "The history, traditions, food, dress and music of this page will be written with people from the community, and will appear here once they have approved them.\n\nIf you can help tell it, or something above needs correcting, we would like to hear from you." ),
				'b'     => array( 'Button words', 'line', 'Help tell this story' ),
				'each'  => array( 'Words under each empty chapter', 'line', 'Waiting to be told' ),
			) ),
			'names' => array( 'Headings', array(
				'glance'  => array( 'Facts', 'line', 'At a glance' ),
				'people'  => array( 'People', 'line', 'People shaping the community today' ),
				'stories' => array( 'Stories', 'line', 'Films and stories' ),
				'books'   => array( 'Books', 'line', 'Books' ),
				'archive' => array( 'Archive', 'line', 'From the archive' ),
			) ),
		), 'plain' => 1, 'show' => 'community', 'about' => 'Wording shared by every community page. The communities themselves are under Content.' ),
		'media' => array( 'Stories & Media', 'stories-media/', array(
			'head'   => $head( 'The Nilotes Connection media house.', 'Original films, music, conversations and writing about where we come from and where we are going.' ),
			'player' => array( 'Programmes', array(), 'more' => array( 'production' ) ),
			'latest' => array( 'Latest stories', array( 'title' => array( 'Heading', 'line', 'Latest' ) ), 'more' => array( 'episode', 'article' ), 'note' => 'Appears once a story, episode or article is published.' ),
			'books'  => array( 'Books', $intro( 'Read where we come from.', $books, 'Browse the books', 'books/' ), 'more' => array( 'book' ) ),
		) ),
		'production' => array( 'Programme pages', '', array(
			'words' => array( 'Wording', array(
				'more'     => array( 'Heading over the other programmes', 'line', 'More from the media house' ),
				'episodes' => array( 'Heading over the episodes', 'line', 'Episodes' ),
				'none'     => array( 'While there are no episodes', 'para', 'The first episodes are on their way. Leave your email at the foot of this page and we will tell you when they are ready to watch.' ),
			) ),
		), 'plain' => 1, 'show' => 'production', 'about' => 'Wording shared by every programme page.' ),
		'articles' => array( 'Articles', 'articles/', array(
			'head' => $head( 'Articles', 'Writing from Nilotes Connection and the people we work with.' ),
			'list' => array( 'List of articles', array( 'none' => array( 'While there are no articles', 'para', 'The first articles are being written. In the meantime, [meet the media house](/stories-media/).' ) ), 'keep' => 1, 'more' => array( 'article' ) ),
		) ),
		'events' => array( 'Experiences', 'experiences/', array(
			'head' => $head( 'Culture is best met in person.', 'Join us for exhibitions, workshops, talks, language sessions and heritage journeys. Filter by date, place or type, then book online.' ),
			'list' => array( 'Events to come', array( 'none' => array( 'When nothing matches', 'line', 'Nothing matches those choices.' ) ), 'keep' => 1, 'more' => array( 'event' ) ),
			'past' => array( 'Past events', array( 'title' => array( 'Heading', 'line', 'Past events' ) ) ),
		) ),
		'festival' => array( 'Festival', 'festival/', array(
			'head'      => array( 'Opening', $b( 'Get tickets', '#tickets', 'a', 'First button' ) + $b( 'See the programme', '#programme', 'b', 'Second button' ), 'pin' => 1, 'more' => array( 'edition' ), 'note' => 'The name, dates, place and theme come from the festival edition.' ),
			'theme'     => array( 'The theme', array( 'title' => array( 'Heading', 'line', 'The theme' ) ), 'more' => array( 'edition' ) ),
			'programme' => array( 'Programme', array(
				'title' => array( 'Heading', 'line', 'Programme' ),
				'text'  => array( 'Before the programme is confirmed', 'para', 'Music, fashion, food, film and memory share one gathering. The day-by-day programme will be published here once it is confirmed.' ),
				'parts' => array( 'The five parts', 'list', $rows( array( 'word' ), array( array( 'Music' ), array( 'Fashion' ), array( 'Food' ), array( 'Film' ), array( 'Memory' ) ) ), '', 'cols' => array( 'word' => 'Word' ), 'fixed' => 1, 'one' => 'part' ),
			), 'more' => array( 'edition' ) ),
			'lineup'    => array( 'Line-up', array( 'title' => array( 'Heading', 'line', 'Line-up' ) ), 'more' => array( 'edition' ), 'note' => 'Appears once the edition has names in its line-up.' ),
			'tickets'   => array( 'Tickets', array( 'title' => array( 'Heading', 'line', 'Tickets' ), 'none' => array( 'While tickets are not on sale', 'para', 'Tickets for this edition are not on sale. Leave your email at the foot of this page to hear about the next one.' ) ), 'more' => array( 'event' ) ),
			'venue'     => array( 'Venue and travel', array( 'title' => array( 'Heading', 'line', 'Venue and travel' ), 'none' => array( 'Before travel details are added', 'para', 'Directions, transport and places to stay will be added before tickets go on sale.' ) ), 'more' => array( 'edition' ) ),
			'partners'  => array( 'Festival partners', array( 'title' => array( 'Heading', 'line', 'Festival partners' ) ), 'more' => array( 'partner' ) ),
			'pictures'  => array( 'In pictures', array( 'title' => array( 'Heading', 'line', 'In pictures' ) ), 'more' => array( 'edition' ) ),
			'past'      => array( 'The last edition', array(
				'title' => array( 'Heading', 'line', 'The last edition, in pictures' ),
				'b'     => array( 'Button words', 'line', 'See all the photographs' ),
				'all'   => array( 'Heading over the full gallery', 'line', 'In pictures' ),
				'none'  => array( 'While there are no photographs', 'para', 'Photographs from this edition are on their way.' ),
				'next'  => array( 'Button to the coming edition', 'line', 'See the next festival' ),
			), 'more' => array( 'edition' ), 'note' => 'Appears once a past edition has photographs.' ),
			'others'    => array( 'Other editions', array( 'title' => array( 'Heading', 'line', 'Other editions' ) ) ),
		) ),
		'books' => array( 'Books and library', 'books/', array(
			'head'   => $head( 'Books and library', 'Our stories were spoken long before they were printed. This library brings both together: the books written about us, the books written by us, and the voices still waiting to be written down.' ),
			'list'   => array( 'The shelf', array( 'free' => array( 'Heading over the free books', 'line', 'Read and download free' ), 'freenote' => array( 'Words under it', 'para', 'Every one is out of copyright or shared under an open licence.' ), 'rest' => array( 'Heading over the other books', 'line', 'More from the shelf' ), 'none' => array( 'When nothing matches', 'line', 'No books match that.' ) ), 'keep' => 1, 'more' => array( 'book' ) ),
			'labels' => array( 'What each label means', array(
				'title' => array( 'Heading', 'line', 'What each label means' ),
				'list'  => array( 'Labels', 'list', $rows( array( 'name', 'text' ), array( array( 'Buy', 'Print books and e-books, ordered for delivery or download.' ), array( 'Read free', 'Works in the public domain, or shared with the author’s permission.' ), array( 'Reference', 'Titles held elsewhere, theses and rare works. We show the details and where to find a copy.' ) ) ), '', 'cols' => array( 'name' => 'Label', 'text' => array( 'What it means', 'para' ) ), 'fixed' => 1, 'one' => 'label' ),
			) ),
		) ),
		'shop' => array( 'Shop', 'shop/', array(
			'head'  => array( 'Page heading', array( 'title' => array( 'Heading', 'line', 'Celebration of culture, heritage and unity.' ), 'lead' => array( 'Introduction', 'para', '' ), 'photo' => array( 'Photograph', 'media', '', 'Sits on the right of the heading. Leave empty for the map background.' ), 'supports' => array( 'Show “Every purchase supports the work of recording and sharing Nilotic heritage.” Tick only if shop income does fund it.', 'checkbox', '', '', 'set' => 'supports' ) ), 'pin' => 1 ),
			'floor' => array( 'Products', array( 'none' => array( 'While there are no products', 'para', 'The first pieces are being made. Leave your email at the foot of this page to hear when they arrive.' ) ), 'keep' => 1, 'more' => array( 'product' ) ),
			'books' => array( 'Books', $intro( 'Books are here too.', 'Histories, language books, folktales, photography and new writing.', 'Browse the books', 'books/' ), 'more' => array( 'book' ) ),
		) ),
		'basket' => array( 'Basket and checkout', 'basket/', array(
			'basket'   => array( 'Basket', array( 'title' => array( 'Heading', 'line', 'Basket' ), 'empty' => array( 'When it is empty', 'line', 'Your basket is empty.' ) ) + $b( 'See what is on', 'experiences/', 'a', 'First button' ) + $b( 'Visit the shop', 'shop/', 'b', 'Second button' ) + array( 'offer' => array( 'Heading over the suggestions', 'line', 'In the shop' ), 'next' => array( 'Checkout button', 'line', 'Go to checkout' ) ) ),
			'checkout' => array( 'Checkout', array( 'title' => array( 'Heading', 'line', 'Checkout' ), 'closed' => array( 'While there is no way to pay', 'para', 'Online payment is not open yet. Please check back soon.' ), 'optin' => array( 'Words beside the email tick box', 'line', 'Email me photographs, films and new event dates' ), 'b' => array( 'Order button', 'line', 'Place order' ) ) ),
		), 'plain' => 1, 'about' => 'Prices, delivery and payment are under Settings.' ),
		'partners' => array( 'Partners and contact', 'partners/', array(
			'head'    => $head( 'Put your name to something that lasts.', 'Nilotes Connection offers partners a trusted place in the story of Nilotic culture, through a year-round media platform, live events and long-term heritage work.' ),
			'ways'    => array( 'Ways to work with us', array(
				'title' => array( 'Heading', 'line', 'Ways to work with us' ),
				'list'  => array( 'Ways', 'list', $rows( array( 'name' ), array( array( 'Corporate sponsorship' ), array( 'Cultural partnerships' ), array( 'Tourism collaborations' ), array( 'Media partnerships' ), array( 'Institutional collaborations' ), array( 'Brand activations' ) ) ), 'Also the subjects in the enquiry form, and the blocks on the homepage.', 'cols' => array( 'name' => 'Way' ), 'min' => 2, 'max' => 9, 'one' => 'way' ),
				'b'     => array( 'Words in each box', 'line', 'Talk to us' ),
			) ),
			'figures' => array( 'Audience figures', array( 'list' => array( 'Figures', 'list', array(), 'Only verified figures, for example festival attendance or video views.', 'cols' => array( 'value' => 'Figure', 'label' => 'What it counts' ), 'set' => 'figures', 'one' => 'figure' ) ), 'note' => 'Appears once there is at least one figure.' ),
			'logos'   => array( 'Our partners', array( 'title' => array( 'Heading', 'line', 'Our partners' ) ), 'more' => array( 'partner' ), 'note' => 'Appears once a partner is published.' ),
			'talk'    => array( 'Start a conversation', array(
				'title'   => array( 'Heading', 'line', 'Start a conversation' ),
				'text'    => array( 'Introduction', 'para', 'Tell us who you are and what you have in mind.' ),
				'q_name'  => array( 'Question 1, name', 'line', 'What is your name?' ),
				'q_org'   => array( 'Question 2, organisation', 'line', 'Which organisation do you write from?' ),
				'h_org'   => array( 'Hint under question 2', 'para', 'Leave this empty if you write for yourself.' ),
				'q_topic' => array( 'Question 3, subject', 'line', 'What would you like to talk about?' ),
				'help'    => array( 'Extra subject, for community pages', 'line', 'Help tell a community’s story' ),
				'other'   => array( 'Extra subject, anything else', 'line', 'Something else' ),
				'q_msg'   => array( 'Question 4, message', 'line', 'What do you have in mind?' ),
				'q_email' => array( 'Question 5, email', 'line', 'Where should we reply?' ),
				'h_email' => array( 'Hint under question 5', 'para', 'Your email address, such as name@example.com.' ),
				'b'       => array( 'Button', 'line', 'Send message' ),
			), 'keep' => 1, 'leads' => 1 ),
		) ),
		'menu' => array( 'Menus and footer', '', array(
			'main'  => array( 'Main menu', array(
				'list' => array( 'Menu', 'list', $rows( array( 'label', 'to' ), array( array( 'Our Story', 'our-story/' ), array( 'The People', 'the-people/' ), array( 'Stories & Media', 'stories-media/' ), array( 'Experiences', 'experiences/' ), array( 'Festival', 'festival/' ), array( 'Shop', 'shop/' ), array( 'Partners', 'partners/' ) ) ), 'Seven short names fit on a laptop screen.', 'cols' => array( 'label' => 'Words', 'to' => array( 'Opens', 'to' ) ), 'min' => 1, 'max' => 8, 'one' => 'menu item' ),
			) + $b( 'Book tickets', 'experiences/' ) ),
			'sub'   => array( 'Drop-down menus', array(
				'list' => array( 'Drop-down links', 'list', $rows( array( 'under', 'label', 'to', 'note' ), array(
					array( 'our-story/', 'Vision and mission', 'our-story/#vision', 'What we are building, and why' ), array( 'our-story/', 'What we stand for', 'our-story/#values', 'Six values behind every decision' ), array( 'our-story/', 'The eight pillars', 'our-story/#pillars', 'How the institution is organised' ), array( 'our-story/', 'Team and governance', 'our-story/#team', 'Who leads the work' ),
					array( 'the-people/', 'Community directory', 'the-people/', 'Search by name, language or country' ), array( 'the-people/', 'Languages', 'the-people/#languages', 'Western, Eastern and Southern Nilotic' ), array( 'the-people/', 'Help tell a story', 'partners/#partner', 'Contribute to your community’s page' ),
					array( 'stories-media/', 'The media house', 'stories-media/', 'Six original productions' ), array( 'stories-media/', 'Articles', 'articles/', 'Writing and essays' ), array( 'stories-media/', 'Books and library', 'books/', 'Buy, read free or look up' ),
					array( 'shop/', 'Merchandise', 'shop/', 'Wear the story' ), array( 'shop/', 'Books', 'books/?access=buy', 'Books on sale' ), array( 'shop/', 'Your basket', 'basket/', 'Tickets, books and merchandise together' ),
				) ), '', 'cols' => array( 'under' => array( 'Under the menu item that opens', 'to' ), 'label' => 'Words', 'to' => array( 'Opens', 'to' ), 'note' => 'Line about it' ), 'one' => 'link' ),
			) ),
			'news'  => array( 'Newsletter band', array( 'title' => array( 'Heading', 'line', 'Stay connected' ), 'text' => array( 'Text', 'para', 'Get new stories, books and event dates by email.' ), 'label' => array( 'Words over the box', 'line', 'Email address' ), 'b' => array( 'Button', 'line', 'Join us' ) ), 'more' => array(), 'leads' => 1 ),
			'foot'  => array( 'Footer', array(
				'line' => array( 'Footer sentences', 'para', 'Our heritage is our foundation. Our stories are our inheritance. Our future is ours to create.', 'Write three sentences and each one leads a column. With any other number, they sit together beside the logo.' ),
				't1'   => array( 'First column heading', 'line', 'Institution' ),
				'l1'   => array( 'First column', 'list', $rows( array( 'label', 'to' ), array( array( 'Our Story', 'our-story/' ), array( 'The eight pillars', 'our-story/#pillars' ), array( 'Partners', 'partners/' ), array( 'Contact us', 'partners/#partner' ) ) ), '', 'cols' => array( 'label' => 'Words', 'to' => array( 'Opens', 'to' ) ), 'one' => 'link' ),
				't2'   => array( 'Second column heading', 'line', 'Explore' ),
				'l2'   => array( 'Second column', 'list', $rows( array( 'label', 'to' ), array( array( 'The People', 'the-people/' ), array( 'Stories & Media', 'stories-media/' ), array( 'Articles', 'articles/' ), array( 'Books and library', 'books/' ) ) ), '', 'cols' => array( 'label' => 'Words', 'to' => array( 'Opens', 'to' ) ), 'one' => 'link' ),
				't3'   => array( 'Third column heading', 'line', 'Take part' ),
				'l3'   => array( 'Third column', 'list', $rows( array( 'label', 'to' ), array( array( 'Events', 'experiences/' ), array( 'ROOTED festival', 'festival/' ), array( 'Shop', 'shop/' ), array( 'Basket', 'basket/' ) ) ), '', 'cols' => array( 'label' => 'Words', 'to' => array( 'Opens', 'to' ) ), 'one' => 'link' ),
				'legal' => array( 'Name in the copyright line', 'line', 'Nilotes Connection' ),
				'credit' => array( 'Website credit, small words', 'line', 'Designed and maintained by', 'At the bottom right of every page. Empty the name and the phone number to remove the credit.', 'empty' => 1 ),
				'creditname' => array( 'Name in the credit', 'line', 'BONO TECHNOLOGIES', '', 'empty' => 1 ),
				'creditphone' => array( 'Phone number in the credit', 'line', '+256779712990', '', 'empty' => 1 ),
			), 'note' => 'The phone number, address and social links come from Settings.' ),
		), 'plain' => 1, 'about' => 'These appear on every page.' ),
		'look' => array( 'Logo and colours', '', array(
			'logo'   => array( 'Logo', array( 'logo' => array( 'Different logo', 'media', '', 'Leave empty to use the official logo. A replacement sits on white.', 'set' => 'logo' ), 'icon' => array( 'Browser tab icon', 'media', '', 'A square PNG. Leave empty to use the official sign.' ) ) ),
			'colour' => array( 'Colours', array(
				'orange'     => array( 'Orange: buttons and highlights', 'colour', '#FF9528', '', 'on' => 'night' ),
				'terracotta' => array( 'Terracotta: links and accents', 'colour', '#B04E08', '', 'on' => 'white' ),
				'night'      => array( 'Dark brown: header, text and dark sections', 'colour', '#24130C', '', 'on' => 'white' ),
				'wood'       => array( 'Brown: panels in dark sections', 'colour', '#3B1D11', '', 'on' => 'white' ),
				'deep'       => array( 'Deep clay', 'colour', '#8A3B04', '', 'on' => 'white' ),
				'leaf'       => array( 'Leaf green', 'colour', '#9ECE21', '', 'on' => 'night' ),
				'sand'       => array( 'Sand: light panels', 'colour', '#E9D3BC', '', 'on' => 'night' ),
				'ivory'      => array( 'Ivory: page background and light text', 'colour', '#FBF5EC', '', 'on' => 'night' ),
			), 'note' => 'The map pictures and the official logo keep their own colours.' ),
			'share'  => array( 'Search engines and sharing', array(
				'name'  => array( 'The website’s name', 'line', 'Nilotes Connection', 'Shown in the browser tab, in shared links and as the sender of emails.' ),
				'title' => array( 'Homepage title in search results', 'line', 'Nilotes Connection. Rooted in culture, connected to the world.' ),
				'desc'  => array( 'Description in search results', 'para', 'A home for Nilotic heritage: communities, stories, events, books and the ROOTED festival.' ),
				'image' => array( 'Picture when a page is shared', 'media', '', 'About 1200 by 630 pixels. Pages with their own photograph use that instead.' ),
			) ),
		), 'plain' => 1, 'about' => 'Changes here affect every page.' ),
		'words' => array( 'Messages and small pages', 'search/', array(
			'sent'   => array( 'After a form is sent', array(
				'partner'    => array( 'Enquiry', 'line', 'Thank you. Your message has reached the team.' ),
				'newsletter' => array( 'Newsletter', 'line', 'You are on the list. The next letter will come to your inbox.' ),
				'interest'   => array( 'Tell me when booking opens', 'line', 'We will email you when booking opens.' ),
				'waitlist'   => array( 'Waiting list', 'line', 'You are on the waiting list. We will email you if a place opens up.' ),
			) ),
			'mail'   => array( 'Emails to customers', array(
				'booked' => array( 'Ticket email, first line', 'para', 'Your booking is confirmed. Show the QR code for each ticket at the gate, on your phone or printed.' ),
				'order'  => array( 'Order email, first line', 'para', 'Thank you. We have your payment and your order is confirmed.' ),
				'sign'   => array( 'Signed', 'line', 'Nilotes Connection' ),
			) ),
			'search' => array( 'Search page', array( 'title' => array( 'Heading', 'line', 'Search' ), 'label' => array( 'Words over the box', 'line', 'Communities, stories, books, events or merchandise' ) ) ),
			'lost'   => array( 'Page not found', array( 'title' => array( 'Heading', 'line', 'We cannot find that page.' ), 'lead' => array( 'Text', 'para', 'It may have moved, or the address may be incomplete.' ) ) ),
			'soon'   => array( 'No festival announced', array( 'title' => array( 'Heading', 'line', 'The festival' ), 'lead' => array( 'Text', 'para', 'The next edition will be announced here.' ) ) ),
		), 'plain' => 1 ),
	);
	return $p;
}

/** Every field by its full key. */
function site_fields() {
	static $all = null;
	if ( null === $all ) {
		$all = array();
		foreach ( site_pages() as $p => $d ) {
			foreach ( $d[2] as $s => $sec ) {
				foreach ( $sec[1] as $k => $f ) {
					$all[ "$p.$s.$k" ] = $f;
				}
			}
		}
	}
	return $all;
}
/** What staff have changed. While they preview, their unsaved draft lies on top. */
function site_saved() {
	$s = (array) setting( 'site', array() );
	return empty( $GLOBALS['draft'] ) ? $s : array_merge( array_filter( $s, function ( $k ) { return 0 !== strpos( $k, $GLOBALS['draft_page'] . '.' ); }, ARRAY_FILTER_USE_KEY ), $GLOBALS['draft'] );
}
/** The words (or list, or picture number) for one field. */
function w( $key ) {
	$f = site_fields()[ $key ];
	if ( isset( $f['set'] ) ) {
		return setting( $f['set'], $f[2] );
	}
	$s = site_saved();
	return array_key_exists( $key, $s ) ? $s[ $key ] : $f[2];
}
/** The same words, safe to print. */
function we( $key ) {
	return e( w( $key ) );
}
/** An address chosen by staff: a page of this site, or a full link. */
function href( $to ) {
	return preg_match( '~^(https?://|mailto:|tel:|#)~i', $to ) ? $to : url( $to );
}
/** May this field be left empty? Texts and buttons may: they then disappear from the page. */
function may_be_empty( $key ) {
	$f = site_fields()[ $key ];
	return ! empty( $f['empty'] ) || in_array( $f[1], array( 'para', 'long' ), true ) || isset( site_fields()[ $key . '_to' ] );
}
/** A button or link whose words and address staff can change. */
function wbtn( $key, $class = 'btn' ) {
	return '' === w( $key ) ? '' : '<a class="' . $class . '" href="' . e( href( w( $key . '_to' ) ) ) . '">' . we( $key ) . '</a>';
}
/** "a, b and c", each word passed through $wrap( word, what follows it ). */
function and_list( $list, $wrap ) {
	$out = '';
	$n   = count( $list );
	foreach ( array_values( $list ) as $i => $x ) {
		$out .= $wrap( $x, $i === $n - 1 ? '' : ( $i === $n - 2 ? ' and ' : ', ' ) );
	}
	return $out;
}

/* ---- Sections: a view prints each one between sec() and sec_end(); sections_out() puts them in the chosen order. ---- */
function sec( $key ) {
	$GLOBALS['sec_now'] = $key;
	ob_start();
}
function sec_end() {
	list( $p, $s )               = explode( '.', $GLOBALS['sec_now'] );
	$GLOBALS['sec_all'][ $p ][ $s ] = ob_get_clean();
}
function sections_out( $p ) {
	$have  = $GLOBALS['sec_all'][ $p ] ?? array();
	$staff = can( 'pages' );
	foreach ( section_order( $p ) as $s ) {
		$html = isset( site_pages()[ $p ][2][ $s ] ) ? ( $have[ $s ] ?? '' ) : extra_html( $p, $s );
		if ( section_off( $p, $s ) || '' === trim( $html ) ) {
			continue;
		}
		echo $staff ? preg_replace( '~<(section|header|form|div|nav)\b~', '<$1 data-sec="' . e( ( site_pages()[ $p ][2][ $s ]['see'] ?? '' ) ? str_replace( '#', '.', site_pages()[ $p ][2][ $s ]['see'] ) : "$p.$s" ) . '"', $html, 1 ) : $html;
	}
}
/** The section names of a page in their order: the page's own, and any that staff have added. */
function section_order( $p ) {
	$own   = array_keys( site_pages()[ $p ][2] );
	$extra = array_keys( (array) ( site_saved()[ "$p._extra" ] ?? array() ) );
	$order = array_values( array_intersect( (array) ( site_saved()[ "$p._order" ] ?? array() ), array_merge( $own, $extra ) ) );
	foreach ( $own as $i => $s ) { // Anything the saved order does not know goes after the section it normally follows.
		if ( ! in_array( $s, $order, true ) ) {
			$at = $i ? array_search( $own[ $i - 1 ], $order, true ) : false;
			array_splice( $order, false === $at ? 0 : $at + 1, 0, array( $s ) );
		}
	}
	return array_merge( $order, array_diff( $extra, $order ) );
}
function section_off( $p, $s ) {
	return in_array( $s, (array) ( site_saved()[ "$p._off" ] ?? array() ), true );
}
/** The fields of a section that staff add themselves. */
function extra_fields() {
	return array(
		'title' => array( 'Heading', 'line', '' ),
		'text'  => array( 'Text', 'long', '' ),
		'image' => array( 'Picture', 'media', '' ),
		'side'  => array( 'Picture sits', 'select', 'right', '', 'opt' => array( 'right' => 'On the right', 'left' => 'On the left' ) ),
		'film'  => array( 'Film (YouTube or Vimeo link)', 'url', '' ),
		'b'     => array( 'Button words', 'line', '' ),
		'b_to'  => array( 'Button opens', 'to', '' ),
		'tone'  => array( 'Background', 'select', 'white', '', 'opt' => array( 'white' => 'Light', 'sand' => 'Sand', 'dark' => 'Dark brown', 'orange' => 'Orange' ) ),
	);
}
function extra_html( $p, $s ) {
	$x = ( site_saved()[ "$p._extra" ] ?? array() )[ $s ] ?? array();
	if ( ! array_filter( array( $x['title'] ?? '', $x['text'] ?? '', $x['image'] ?? '', $x['film'] ?? '' ) ) ) {
		return '';
	}
	$pic = ! empty( $x['image'] ) ? img( $x['image'] ) : '';
	ob_start(); ?>
<section class="pad xsec xsec--<?= e( $x['tone'] ?? 'white' ) ?>" id="<?= e( $s ) ?>"><div class="wrap<?= $pic ? ' xsec-two' . ( 'left' === ( $x['side'] ?? '' ) ? ' xsec-left' : '' ) : '' ?>"><div class="xsec-text"><?php if ( ! empty( $x['title'] ) ) : ?><h2 class="big"><?= e( $x['title'] ) ?></h2><?php endif; ?><div class="prose"><?= text( $x['text'] ?? '' ) ?></div><?php if ( ! empty( $x['b'] ) && ! empty( $x['b_to'] ) ) : ?><p><a class="btn" href="<?= e( href( $x['b_to'] ) ) ?>"><?= e( $x['b'] ) ?></a></p><?php endif; ?></div><?php if ( $pic ) : ?><figure class="xsec-pic"><?= $pic ?><?php if ( ! empty( media( $x['image'] )['caption'] ) ) : ?><figcaption><?= e( media( $x['image'] )['caption'] ) ?></figcaption><?php endif; ?></figure><?php endif; ?></div><?php if ( ! empty( $x['film'] ) ) : ?><div class="wrap"><?php video( $x['film'], $x['title'] ?? '' ); ?></div><?php endif; ?></section>
	<?php
	return ob_get_clean();
}

/** The colours staff have changed, as CSS. */
function look_css() {
	$out = '';
	foreach ( site_pages()['look'][2]['colour'][1] as $k => $f ) {
		$v = w( 'look.colour.' . $k );
		if ( $v !== $f[2] && preg_match( '/^#[0-9A-Fa-f]{6}$/', $v ) ) {
			$out .= '--' . $k . ':' . $v . ';' . ( 'night' === $k ? '--charcoal:' . $v . ';' : ( 'orange' === $k ? '--ochre:' . $v . ';' : '' ) );
			$out .= in_array( $k, array( 'night', 'orange', 'wood' ), true ) ? '--' . $k . '-rgb:' . implode( ',', array_map( 'hexdec', str_split( substr( $v, 1 ), 2 ) ) ) . ';' : '';
		}
	}
	return $out ? '<style>:root{' . $out . '}</style>' : '';
}
