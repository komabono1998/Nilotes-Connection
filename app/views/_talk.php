<?php /** The partner enquiry: one plain form beside a sun that lights up as it is filled in. pages.js turns the list of subjects into buttons and checks each answer; without JavaScript it is an ordinary form. Needs $ways and $about. */
$pre = $about ? t( 'About the %s page', $about ) . ( get( 'part' ) ? ', ' . get( 'part' ) : '' ) . ': ' : ''; ?>
<section class="talk" id="partner" data-talk>
	<div class="talk-side"><h2 class="big"><?= we( 'partners.talk.title' ) ?></h2><p><?= we( 'partners.talk.text' ) ?></p>
		<svg class="talk-sun" viewBox="-460 -460 920 460" aria-hidden="true"><?= rays() ?><circle r="292"/><text y="-88"></text></svg></div>
	<div class="talk-main"><?php show_flash( 'partner' ); echo form_open( url( 'send' ), 'form talk-form' ) . trap(); ?><input type="hidden" name="kind" value="partner"><input type="hidden" name="back" value="partners">
		<div class="ask" data-ask="name"><label for="p-name"><?= we( 'partners.talk.q_name' ) ?></label><input id="p-name" name="name" required maxlength="150" autocomplete="name"></div>
		<div class="ask" data-ask="org"><label for="p-org"><?= we( 'partners.talk.q_org' ) ?></label><input id="p-org" name="org" maxlength="170" autocomplete="organization" aria-describedby="p-org-n"><small id="p-org-n"><?= we( 'partners.talk.h_org' ) ?></small></div>
		<div class="ask" data-ask="interest"<?= $about || in_array( get( 'interest' ), $ways, true ) ? ' data-known' : '' ?>><label for="p-int"><?= we( 'partners.talk.q_topic' ) ?></label><select id="p-int" name="interest"><?php foreach ( array_merge( $ways, array( w( 'partners.talk.help' ), w( 'partners.talk.other' ) ) ) as $w ) : ?><option<?= $w === get( 'interest' ) || ( $about && $w === w( 'partners.talk.help' ) ) ? ' selected' : '' ?>><?= e( $w ) ?></option><?php endforeach; ?></select></div>
		<div class="ask" data-ask="message"><label for="p-msg"><?= we( 'partners.talk.q_msg' ) ?></label><textarea id="p-msg" name="message" rows="3" maxlength="5000" required><?= e( $pre ) ?></textarea></div>
		<div class="ask" data-ask="email"><label for="p-email"><?= we( 'partners.talk.q_email' ) ?></label><input id="p-email" name="email" type="email" required autocomplete="email" aria-describedby="p-email-n"><small id="p-email-n"><?= we( 'partners.talk.h_email' ) ?></small></div>
		<div class="talk-send"><button class="btn" data-send><?= we( 'partners.talk.b' ) ?></button></div>
	</form></div>
</section>
