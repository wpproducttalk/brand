<?php
/**
 * Title: Show co-host hero
 * Slug: cds/show-hero
 * Categories: cds
 * Inserter: true
 * Description: Podcast hero with breathing studio waveform, four-host Flexbox accordion, live status pill, and CTAs.
 */
$home   = trailingslashit( get_theme_file_uri( 'assets/home' ) );
$people = trailingslashit( get_theme_file_uri( 'assets/people' ) );

$social_x  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.7 10.3 22.4 1h-2.2l-6.7 8.1L8.2 1H1.5l8.1 12.2L1.5 23h2.2l7.1-8.6L15.8 23h6.7z"/></svg>';
$social_li = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4.7 3.3a2.2 2.2 0 1 0 .1 4.4 2.2 2.2 0 0 0-.1-4.4ZM3 9h3.4v12H3V9Zm6.2 0h3.3v1.6h.1c.5-.9 1.6-1.8 3.4-1.8 3.6 0 4.3 2.4 4.3 5.5V21h-3.4v-5.2c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7V21H9.2V9Z"/></svg>';
$social_wp = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 1 0 .01 20.01A10 10 0 0 0 12 2Zm-1.2 15.4-1.6-4.6-1.7 4.6H5.8l3.5-8.6h1.6l1.5 4.4 1.4-4.4h1.6l-3.4 8.6h-1.2Z"/></svg>';

$hosts = array(
	array(
		'id'    => 'matt',
		'name'  => 'Matt Cromwell',
		'photo' => 'matt-cromwell.png',
		'bio'   => 'Matt is co-founder of GiveWP and Senior Director of Customer Experience at StellarWP.',
		'side'  => '',
	),
	array(
		'id'    => 'katie',
		'name'  => 'Katie Keith',
		'photo' => 'katie-keith.png',
		'bio'   => 'Katie is CEO and founder of Barn2 Plugins.',
		'side'  => '',
	),
	array(
		'id'    => 'zack',
		'name'  => 'Zack Katz',
		'photo' => 'zack-katz.png',
		'bio'   => 'Zack is founder of GravityKit.',
		'side'  => 'end',
	),
	array(
		'id'    => 'ian',
		'name'  => 'Ian Misner',
		'photo' => 'ian-misner.png',
		'bio'   => 'Ian is co-founder and GM of Kestrel.',
		'side'  => 'end',
	),
);
?>
<!-- wp:group {"align":"full","className":"wppt-home-hero is-style-cds-dark","style":{"spacing":{"padding":{"top":"4.5rem","bottom":"6rem","left":"1.5rem","right":"1.5rem"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull wppt-home-hero is-style-cds-dark" style="padding-top:4.5rem;padding-right:1.5rem;padding-bottom:6rem;padding-left:1.5rem">
	<!-- wp:heading {"style":{"typography":{"textAlign":"center"}},"level":1} -->
	<h1 class="wp-block-heading has-text-align-center">A WordPress podcast for Product Owners, by WordPress Product Owners.</h1>
	<!-- /wp:heading -->

	<!-- wp:group {"className":"wppt-home-hero__shell","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-home-hero__shell">
		<!-- wp:html -->
		<div class="cds-soundwave" aria-hidden="true"></div>
		<div class="cds-host-row" data-host-row>
			<?php foreach ( $hosts as $host ) : ?>
			<div class="cds-host-slot" data-host="<?php echo esc_attr( $host['id'] ); ?>"<?php echo $host['side'] ? ' data-side="' . esc_attr( $host['side'] ) . '"' : ''; ?>>
				<div class="cds-host__sheet">
					<article class="cds-host">
						<button type="button" class="cds-host__toggle" aria-expanded="false" aria-controls="cds-host-swap-<?php echo esc_attr( $host['id'] ); ?>">
							<span class="cds-host__name"><?php echo esc_html( $host['name'] ); ?></span>
							<img class="cds-host__photo" src="<?php echo esc_url( $people . $host['photo'] ); ?>" alt="" />
						</button>
					</article>
					<div class="cds-host__swap" id="cds-host-swap-<?php echo esc_attr( $host['id'] ); ?>" aria-hidden="true" inert>
						<p class="cds-host__bio"><?php echo esc_html( $host['bio'] ); ?></p>
						<ul class="cds-host__social">
							<li><a href="https://wpproducttalk.com/" aria-label="<?php echo esc_attr( $host['name'] . ' on X' ); ?>"><?php echo $social_x; ?></a></li>
							<li><a href="https://wpproducttalk.com/" aria-label="<?php echo esc_attr( $host['name'] . ' on LinkedIn' ); ?>"><?php echo $social_li; ?></a></li>
							<li><a href="https://wpproducttalk.com/" aria-label="<?php echo esc_attr( $host['name'] . ' on WordPress' ); ?>"><?php echo $social_wp; ?></a></li>
						</ul>
						<a class="cds-host__cta" href="/episodes/">See all of <?php echo esc_html( $host['name'] ); ?>'s episodes</a>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->

	<!-- wp:paragraph {"align":"center","className":"is-style-cds-live-pill"} -->
	<p class="has-text-align-center is-style-cds-live-pill">We go live most Wednesdays at Noon EST.</p>
	<!-- /wp:paragraph -->

	<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
	<div class="wp-block-buttons">
		<!-- wp:button {"className":"is-style-cds-accent"} -->
		<div class="wp-block-button is-style-cds-accent"><a class="wp-block-button__link wp-element-button" href="https://www.youtube.com/">Watch on YouTube <img src="<?php echo esc_url( $home . 'play.svg' ); ?>" alt="" width="18" height="18" /></a></div>
		<!-- /wp:button -->

		<!-- wp:button {"className":"is-style-cds-outline"} -->
		<div class="wp-block-button is-style-cds-outline"><a class="wp-block-button__link wp-element-button" href="#recent">See Latest Episodes <img src="<?php echo esc_url( $home . 'arrow.svg' ); ?>" alt="" width="18" height="18" /></a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
