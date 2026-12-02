<?php
/**
 * Title: Homepage
 * Slug: cds/home
 * Categories: cds
 * Inserter: false
 * Description: WP Product Talk homepage from the website design.
 */
$home       = trailingslashit( get_theme_file_uri( 'assets/home' ) );
$people     = trailingslashit( get_theme_file_uri( 'assets/people' ) );
$platforms  = trailingslashit( get_theme_file_uri( 'assets/home/platforms' ) );
$platform_links = array(
	array(
		'class' => 'wppt-platform--youtube',
		'href'  => 'https://www.youtube.com/@WPProductTalk',
		'label' => 'YouTube',
		'mono'  => 'youtube-white.png',
		'color' => 'youtube-color.png',
	),
	array(
		'class' => '',
		'href'  => 'https://podcasts.apple.com/us/podcast/wp-product-talk/id1716538393',
		'label' => 'Apple Podcasts',
		'mono'  => 'apple-white.png',
		'color' => 'apple-color.png',
	),
	array(
		'class' => '',
		'href'  => 'https://www.podchaser.com/WPProductTalk',
		'label' => 'Podchaser',
		'mono'  => 'podchaser-white.svg',
		'color' => 'podchaser-color.svg',
	),
	array(
		'class' => '',
		'href'  => 'https://open.spotify.com/show/5Z8P6FcCekJFAAHAKEl2i3',
		'label' => 'Spotify',
		'mono'  => 'spotify-white.png',
		'color' => 'spotify-color.png',
	),
	array(
		'class' => '',
		'href'  => 'https://pca.st/ea53v59c',
		'label' => 'Pocket Casts',
		'mono'  => 'pocket-casts-white.png',
		'color' => 'pocket-casts-color.svg',
	),
	array(
		'class' => '',
		'href'  => '/feed/podcast/show/',
		'label' => 'RSS',
		'mono'  => 'rss-white.svg',
		'color' => 'rss-color.svg',
	),
);

$social_x = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.7 10.3 22.4 1h-2.2l-6.7 8.1L8.2 1H1.5l8.1 12.2L1.5 23h2.2l7.1-8.6L15.8 23h6.7z"/></svg>';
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

	<!-- wp:paragraph {"align":"center"} -->
	<p class="has-text-align-center">We go live most Wednesdays at Noon EST.</p>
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

<!-- wp:group {"align":"full","className":"wppt-home-about","backgroundColor":"ink","style":{"spacing":{"padding":{"top":"var:preset|spacing|space-7","bottom":"var:preset|spacing|space-7","left":"var:preset|spacing|space-5","right":"var:preset|spacing|space-5"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull wppt-home-about has-ink-background-color has-background" style="padding-top:var(--wp--preset--spacing--space-7);padding-right:var(--wp--preset--spacing--space-5);padding-bottom:var(--wp--preset--spacing--space-7);padding-left:var(--wp--preset--spacing--space-5)">
	<!-- wp:group {"className":"cds-listen","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-listen">
		<!-- wp:html -->
		<div class="wppt-about__mic-wrap" aria-hidden="true">
			<img class="wppt-about__mic" src="<?php echo esc_url( $home . 'mic.svg' ); ?>" alt="" width="256" height="441" />
		</div>
		<!-- /wp:html -->

		<!-- wp:group {"className":"wppt-about__body","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-about__body">
			<!-- wp:paragraph {"className":"wppt-about__eyebrow"} -->
			<p class="wppt-about__eyebrow">Weekly Founder Conversations</p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"wppt-about__lede"} -->
			<p class="wppt-about__lede">This is <strong>WP Product Talk,</strong> the place where every week, we interview an experienced WP product owner on strategies, tips, experiences, failures, and successes of running successful and thriving WordPress product businesses.</p>
			<!-- /wp:paragraph -->

			<!-- wp:group {"className":"wppt-about__listen-bar","layout":{"type":"default"}} -->
			<div class="wp-block-group wppt-about__listen-bar">
				<!-- wp:paragraph {"className":"wppt-about__cta"} -->
				<p class="wppt-about__cta">Join our more than <strong>8,000+ listeners</strong> on your favorite platform</p>
				<!-- /wp:paragraph -->

				<!-- wp:html -->
				<div class="wppt-platforms">
					<?php foreach ( $platform_links as $platform ) : ?>
					<?php $pw = 'wppt-platform--youtube' === $platform['class'] ? 29 : 20; ?>
					<a class="wppt-platform<?php echo $platform['class'] ? ' ' . esc_attr( $platform['class'] ) : ''; ?>" href="<?php echo esc_url( $platform['href'] ); ?>">
						<span class="wppt-platform__icon" aria-hidden="true">
							<img class="wppt-platform__mono" src="<?php echo esc_url( $platforms . $platform['mono'] ); ?>" alt="" width="<?php echo (int) $pw; ?>" height="20" />
							<img class="wppt-platform__color" src="<?php echo esc_url( $platforms . $platform['color'] ); ?>" alt="" width="<?php echo (int) $pw; ?>" height="20" />
						</span>
						<span class="wppt-platform__label"><?php echo esc_html( $platform['label'] ); ?></span>
					</a>
					<?php endforeach; ?>
				</div>
				<!-- /wp:html -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"wppt-home-latest","backgroundColor":"paper","style":{"spacing":{"padding":{"top":"var:preset|spacing|space-7","bottom":"var:preset|spacing|space-7","left":"var:preset|spacing|space-5","right":"var:preset|spacing|space-5"}}},"layout":{"type":"constrained","contentSize":"78.75rem"}} -->
<div class="wp-block-group alignfull wppt-home-latest has-paper-background-color has-background" style="padding-top:var(--wp--preset--spacing--space-7);padding-right:var(--wp--preset--spacing--space-5);padding-bottom:var(--wp--preset--spacing--space-7);padding-left:var(--wp--preset--spacing--space-5)">
	<!-- wp:group {"className":"wppt-latest__head","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-latest__head">
		<!-- wp:group {"className":"wppt-latest__heading-group","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-latest__heading-group">
			<!-- wp:paragraph {"className":"wppt-latest__eyebrow"} -->
			<p class="wppt-latest__eyebrow">Fresh off the mic</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2} -->
			<h2 class="wp-block-heading">Latest Episode</h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:group -->

		<!-- wp:paragraph {"className":"wppt-latest__cadence"} -->
		<p class="wppt-latest__cadence">Live Wednesdays at Noon EST</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"cds-episode-featured wppt-latest__card","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-episode-featured wppt-latest__card">
		<!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"cds-episode-card__media wppt-latest__media"} -->
		<figure class="wp-block-image size-full cds-episode-card__media wppt-latest__media"><a href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/"><img src="<?php echo esc_url( $home . 'episode.png' ); ?>" alt="Are your customers loyal? Live on May 10, 2023"/></a></figure>
		<!-- /wp:image -->

		<!-- wp:group {"className":"wppt-latest__body","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-latest__body">
			<!-- wp:group {"className":"wppt-latest__badges","layout":{"type":"default"}} -->
			<div class="wp-block-group wppt-latest__badges">
				<!-- wp:paragraph {"className":"wppt-latest__ep-pill"} -->
				<p class="wppt-latest__ep-pill">Episode 025</p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"className":"wppt-latest__format-pill"} -->
				<p class="wppt-latest__format-pill">Video &amp; Audio</p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:heading {"level":3,"className":"cds-episode-card__title wppt-latest__title"} -->
			<h3 class="wp-block-heading cds-episode-card__title wppt-latest__title"><a href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/">Turning 1st-Time Buyers into Loyal Customers</a></h3>
			<!-- /wp:heading -->

			<!-- wp:group {"className":"wppt-latest__meta","layout":{"type":"default"}} -->
			<div class="wp-block-group wppt-latest__meta">
				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--guest"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--guest"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><span class="wppt-latest__meta-prefix">With</span> <a href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/">Mark Zahra</a></span></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--date"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--date"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text">Aired May 10, 2023</span></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"className":"wppt-latest__excerpt"} -->
			<p class="wppt-latest__excerpt">Learn how to effectively onboard new customers and build long-term loyalty. Discover strategies and best practices to turn first-time buyers into repeat customers.</p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons {"className":"wppt-latest__actions"} -->
			<div class="wp-block-buttons wppt-latest__actions">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/">Go to episode<span class="screen-reader-text">: Turning 1st-Time Buyers into Loyal Customers</span></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","anchor":"recent","className":"wppt-home-recent","backgroundColor":"primary-soft","style":{"spacing":{"padding":{"top":"var:preset|spacing|space-7","bottom":"var:preset|spacing|space-7","left":"var:preset|spacing|space-5","right":"var:preset|spacing|space-5"}}},"layout":{"type":"constrained","contentSize":"78.75rem"}} -->
<div class="wp-block-group alignfull wppt-home-recent has-primary-soft-background-color has-background" id="recent" style="padding-top:var(--wp--preset--spacing--space-7);padding-right:var(--wp--preset--spacing--space-5);padding-bottom:var(--wp--preset--spacing--space-7);padding-left:var(--wp--preset--spacing--space-5)">
	<!-- wp:group {"className":"wppt-latest__head","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-latest__head">
		<!-- wp:group {"className":"wppt-latest__heading-group","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-latest__heading-group">
			<!-- wp:paragraph {"className":"wppt-latest__eyebrow wppt-latest__eyebrow--archive"} -->
			<p class="wppt-latest__eyebrow wppt-latest__eyebrow--archive">From the archive</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2} -->
			<h2 class="wp-block-heading">Recent Episodes</h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:group -->

		<!-- wp:paragraph {"className":"wppt-latest__cadence wppt-latest__cadence--archive"} -->
		<p class="wppt-latest__cadence wppt-latest__cadence--archive">Candid product founder conversations</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"cds-episode-grid","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-episode-grid">
		<?php for ( $i = 0; $i < 3; $i++ ) : ?>
		<!-- wp:group {"className":"cds-episode-card","layout":{"type":"default"}} -->
		<div class="wp-block-group cds-episode-card">
			<!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"cds-episode-card__media"} -->
			<figure class="wp-block-image size-full cds-episode-card__media"><a href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/"><img src="<?php echo esc_url( $home . 'episode.png' ); ?>" alt="Are your customers loyal?"/></a></figure>
			<!-- /wp:image -->

			<!-- wp:paragraph {"className":"cds-episode-card__kicker"} -->
			<p class="cds-episode-card__kicker">Episode 025</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":3,"className":"cds-episode-card__title"} -->
			<h3 class="wp-block-heading cds-episode-card__title"><a href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/">Turning 1st-Time Buyers into Loyal Customers</a></h3>
			<!-- /wp:heading -->

			<!-- wp:group {"className":"wppt-latest__meta cds-episode-card__meta","layout":{"type":"default"}} -->
			<div class="wp-block-group wppt-latest__meta cds-episode-card__meta">
				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--guest"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--guest"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><span class="wppt-latest__meta-prefix">With</span> <a href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/">Mark Zahra</a></span></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--date"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--date"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text">May 10, 2023</span></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph -->
			<p>Learn how to effectively onboard new customers and build long-term loyalty. Discover strategies and best practices to turn first-time buyers into repeat customers.</p>
			<!-- /wp:paragraph -->

			<!-- wp:button {"className":"is-style-cds-outline"} -->
			<div class="wp-block-button is-style-cds-outline"><a class="wp-block-button__link wp-element-button" href="/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/">Go to episode<span class="screen-reader-text">: Turning 1st-Time Buyers into Loyal Customers</span></a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:group -->
		<?php endfor; ?>
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"wppt-recent__more","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-recent__more">
		<!-- wp:group {"className":"wppt-recent__more-copy","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-recent__more-copy">
			<!-- wp:heading {"level":3,"className":"wppt-recent__more-title"} -->
			<h3 class="wp-block-heading wppt-recent__more-title">Looking for more?</h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"className":"wppt-recent__more-sub"} -->
			<p class="wppt-recent__more-sub">Explore the full archive of episodes, guest interviews, and product breakdowns.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons">
			<!-- wp:button {"className":"is-style-cds-accent"} -->
			<div class="wp-block-button is-style-cds-accent"><a class="wp-block-button__link wp-element-button" href="/episodes/">See all episodes</a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
