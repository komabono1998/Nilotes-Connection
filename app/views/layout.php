<?php $full = $title ? $title . ' – ' . site_name() : w( 'look.share.title' ); $desc = $desc ?: w( 'look.share.desc' ); $n = array_sum( basket() );
$first = strtok( path(), '/' ); $first = array( 'stories' => 'stories-media', 'articles' => 'stories-media', 'books' => 'stories-media', 'basket' => 'shop', 'checkout' => 'shop' )[ $first ] ?? $first;
$privacy = item_by_slug( 'page', 'privacy' ); $privacy = $privacy && is_public( $privacy ) ? $privacy : null;
$soc = array_filter( array( 'YouTube' => setting( 'youtube' ), 'Instagram' => setting( 'instagram' ), 'Facebook' => setting( 'facebook' ), 'TikTok' => setting( 'tiktok' ), 'X' => setting( 'x' ) ) ); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e( $full ) ?></title>
<meta name="description" content="<?= e( $desc ) ?>">
<meta name="theme-color" content="<?= we( 'look.colour.night' ) ?>">
<?php if ( $private || is_local() ) : ?><meta name="robots" content="noindex"><meta name="referrer" content="same-origin"><?php endif; ?>
<meta property="og:site_name" content="<?= e( site_name() ) ?>"><meta property="og:title" content="<?= e( $full ) ?>"><meta property="og:description" content="<?= e( $desc ) ?>">
<?php $share = ! empty( $share ) && media_url( $share ) ? $share : w( 'look.share.image' ); if ( ! empty( $share ) && media_url( $share ) ) : ?><meta property="og:image" content="<?= e( full_url( 'uploads/' . media( $share )['file'] ) ) ?>"><?php endif; ?>
<link rel="icon" href="<?= e( media_url( (int) w( 'look.logo.icon' ) ) ?: asset( 'icon.png' ) ) ?>" type="image/png">
<link rel="preload" href="<?= e( url( 'assets/fonts/montserrat.woff2' ) ) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e( asset( 'site.css' ) ) ?>">
<link rel="stylesheet" href="<?= e( asset( 'pages.css' ) ) ?>">
<?= look_css() ?><?php if ( labels() ) : ?><script type="application/json" id="site-words"><?= json_encode( array_map( 'label_clean', labels() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT ) ?></script>
<?php endif; ?><script src="<?= e( asset( 'site.js' ) ) ?>" defer></script>
<script src="<?= e( asset( 'pages.js' ) ) ?>" defer></script>
</head>
<body>
<a class="skip" href="#main"><?= t( 'Skip to the main content' ) ?></a>
<?php if ( setting( 'notice_on' ) && setting( 'notice' ) ) : ?><p class="notice"><?= setting( 'notice_to' ) ? '<a href="' . e( href( setting( 'notice_to' ) ) ) . '">' . e( setting( 'notice' ) ) . '</a>' : e( setting( 'notice' ) ) ?></p><?php endif; ?>
<header class="site-head"><div class="site-head-in">
	<a class="<?= mark_class() ?>" href="<?= e( url() ) ?>"><?= mark() ?></a>
	<button class="menu-btn" aria-expanded="false" aria-controls="site-nav"><?= t( 'Menu' ) ?></button>
	<nav id="site-nav" class="site-nav" aria-label="<?= t( 'Main' ) ?>"><ul class="nav">
		<?php foreach ( nav_items() as $l => $u ) : $on = rtrim( $u, '/' ) === $first; $sub = nav_menu( $u ); ?><li<?= $sub ? ' class="has-sub"' : '' ?>><a href="<?= e( href( $u ) ) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= e( $l ) ?></a><?php if ( $sub ) : ?><button class="sub-btn" aria-expanded="false" aria-label="<?= t( 'More in %s', e( $l ) ) ?>"><?= icon( 'down' ) ?></button><div class="sub"><ul><?php foreach ( $sub as $s ) : ?><li><a href="<?= e( href( $s[1] ) ) ?>"><b><?= e( $s[0] ) ?></b><span><?= e( $s[2] ) ?></span></a></li><?php endforeach; ?></ul></div><?php endif; ?></li><?php endforeach; ?></ul>
		<div class="tools"><a class="tool" href="<?= e( url( 'search/' ) ) ?>"><?= icon( 'search' ) ?><span><?= t( 'Search' ) ?></span></a><a class="tool" href="<?= e( url( 'basket/' ) ) ?>"><?= icon( 'bag' ) ?><span><?= t( 'Basket' ) ?></span><?= $n ? '<b>' . (int) $n . '</b>' : '' ?></a><?= wbtn( 'menu.main.b' ) ?></div>
	</nav>
</div></header>
<main id="main">
<?= $content ?>
</main>
<footer class="foot">
	<section class="news-band"><svg class="head-bg" viewBox="60 500 440 90" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><?= terrain_band() ?></svg><?= sun_bg() ?><div class="wrap"><div><h2><?= we( 'menu.news.title' ) ?></h2><p><?= we( 'menu.news.text' ) ?></p></div><div><?php newsletter(); ?><?php if ( $privacy ) : ?><p class="small"><?= t( 'Read how we use your details in the %s', '<a href="' . e( link_to( $privacy ) ) . '">' . t( 'privacy notice' ) . '</a>' ) ?>.</p><?php endif; ?></div></div></section>
	<?php $says = preg_split( '/(?<=[.!?])\s+/u', trim( w( 'menu.foot.line' ) ), -1, PREG_SPLIT_NO_EMPTY ); $three = 3 === count( $says ); // Three sentences: one leads each column. Any other number stays together beside the logo.
	$signs = array( 'YouTube' => '<rect x="2.500" y="5" width="19" height="14" rx="3.500"/><path d="M10 9l5 3-5 3z" fill="currentColor"/>', 'TikTok' => '<circle cx="8" cy="17" r="3.500"/><path d="M11.500 17V4c.6 2.900 2.600 4.700 6 5"/>', 'Instagram' => '<rect x="3.500" y="3.500" width="17" height="17" rx="4.500"/><circle cx="12" cy="12" r="4"/>', 'Facebook' => '<path d="M4 5h16v11h-8l-4.500 4v-4H4z"/>' ); ?>
	<div class="wrap foot-top"><a class="<?= mark_class() ?>" href="<?= e( url() ) ?>"><?= mark() ?></a><?php if ( ! $three && $says ) : ?><p class="foot-line"><?= we( 'menu.foot.line' ) ?></p><?php endif; ?>
	<?php if ( $soc ) : ?><div class="foot-soc"><p><?= t( 'Follow us' ) ?></p><ul><?php foreach ( $soc as $l => $u ) : ?><li><a href="<?= e( $u ) ?>" rel="noopener"><?php if ( isset( $signs[ $l ] ) ) : ?><svg viewBox="0 0 24 24" aria-hidden="true"><?= $signs[ $l ] ?></svg><?php endif; ?><?= e( $l ) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?></div>
	<div class="wrap foot-main<?= $three ? ' foot-main--says' : '' ?>">
		<?php foreach ( array( 1, 2, 3 ) as $k ) : ?><nav aria-label="<?= we( 'menu.foot.t' . $k ) ?>"><?php if ( $three ) : ?><p class="foot-say"><?= e( $says[ $k - 1 ] ) ?></p><?php endif; ?><h3><?= we( 'menu.foot.t' . $k ) ?></h3><ul><?php foreach ( w( 'menu.foot.l' . $k ) as $l ) : ?><li><a href="<?= e( href( $l['to'] ) ) ?>"><?= e( $l['label'] ) ?></a></li><?php endforeach; ?></ul></nav><?php endforeach; ?>
	</div>
	<?php $contact = array_filter( array( setting( 'phone' ) ? '<a href="tel:' . e( preg_replace( '/[^+\d]/', '', setting( 'phone' ) ) ) . '">' . e( setting( 'phone' ) ) . '</a>' : '', filter_var( setting( 'email' ), FILTER_VALIDATE_EMAIL ) ? '<a href="mailto:' . e( setting( 'email' ) ) . '">' . e( setting( 'email' ) ) . '</a>' : '', e( setting( 'address' ) ) ) ); $by = trim( w( 'menu.foot.credit' ) ); $name = trim( w( 'menu.foot.creditname' ) ); $tel = trim( w( 'menu.foot.creditphone' ) ); ?>
	<div class="wrap foot-end"><div class="foot-own"><p class="foot-copy">© <?= date( 'Y' ) ?> <?= we( 'menu.foot.legal' ) ?></p><?php if ( $contact ) : ?><p><?= implode( ', ', $contact ) ?></p><?php endif; ?><ul><li><?= t( 'Maps and terrain: Natural Earth' ) ?></li><li><a href="<?= e( url( 'admin/' ) ) ?>"><?= user() ? t( 'Staff area' ) : t( 'Staff sign-in' ) ?></a></li></ul></div>
	<?php if ( $name || $tel ) : ?><div class="foot-by"><p><?php if ( $by ) : ?><?= e( $by ) ?> <?php endif; ?><?php if ( $name ) : ?><strong><?= e( $name ) ?></strong><?php endif; ?></p><?php if ( $tel ) : ?><a href="tel:<?= e( preg_replace( '/[^+\d]/', '', $tel ) ) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3.5h4l1.8 4.8-2.4 1.6a12 12 0 0 0 5.7 5.7l1.6-2.4 4.8 1.8v4c0 .9-.7 1.6-1.6 1.5C10.600 20 4 13.400 3.500 5.100 3.400 4.200 4.100 3.500 5 3.500z" fill="none" stroke="currentColor" stroke-width="1.700" stroke-linejoin="round"/></svg><?= e( $tel ) ?></a><?php endif; ?></div><?php endif; ?></div>
</footer>
<?php if ( user() ) { staff_bar( $vars['c'] ?? null ); } ?>
</body>
</html>
