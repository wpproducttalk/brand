<?php
/**
 * Title: Single episode layout
 * Slug: cds/episode-single
 * Categories: cds
 * Inserter: true
 * Description: Single podcast episode header, video/audio player stage, show notes with key takeaways, transcript disclosure, and featured guest/co-host rail.
 */
$home      = trailingslashit( get_theme_file_uri( 'assets/home' ) );
$people    = trailingslashit( get_theme_file_uri( 'assets/people' ) );
$platforms = trailingslashit( get_theme_file_uri( 'assets/home/platforms' ) );
?>
<!-- wp:group {"className":"wppt-episode-header","layout":{"type":"default"}} -->
<div class="wp-block-group wppt-episode-header">
	<!-- wp:group {"className":"wppt-episode-header__top","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-episode-header__top">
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

		<!-- wp:paragraph {"className":"cds-live-pill wppt-episode-header__back"} -->
		<p class="cds-live-pill wppt-episode-header__back"><a href="/episodes/">All Episodes</a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading">Turning 1st-Time Buyers into Loyal Customers</h1>
	<!-- /wp:heading -->

	<!-- wp:group {"className":"wppt-latest__meta","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-latest__meta">
		<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--guest"} -->
		<p class="wppt-latest__meta-item wppt-latest__meta-item--guest"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><span class="wppt-latest__meta-prefix">With</span> <a href="https://wpproducttalk.com/guest/mark-zahra/">Mark Zahra</a>, Katie Keith, and Matt Cromwell</span></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--date"} -->
		<p class="wppt-latest__meta-item wppt-latest__meta-item--date"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text">Aired May 10, 2023</span></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--topics"} -->
		<p class="wppt-latest__meta-item wppt-latest__meta-item--topics"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text">45:26 runtime</span></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"cds-split wppt-episode__player","layout":{"type":"default"}} -->
<div class="wp-block-group cds-split wppt-episode__player">
	<!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"cds-episode-card__media wppt-latest__media wppt-episode__art"} -->
	<figure class="wp-block-image size-full cds-episode-card__media wppt-latest__media wppt-episode__art"><a href="https://www.youtube.com/watch?v=mcYT6nhQAdI"><img src="<?php echo esc_url( $home . 'episode.png' ); ?>" alt="Are your customers loyal? Live on May 10, 2023" /></a></figure>
	<!-- /wp:image -->

	<!-- wp:group {"className":"wppt-episode__summary","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-episode__summary">
		<!-- wp:group {"className":"wppt-episode__topics","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-episode__topics">
			<!-- wp:paragraph {"className":"is-style-cds-pill"} -->
			<p class="is-style-cds-pill"><a href="/category/customer-experience/">Customer Experience</a></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"is-style-cds-pill"} -->
			<p class="is-style-cds-pill"><a href="/category/monetization/">Monetization</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:paragraph {"className":"wppt-latest__excerpt wppt-episode__lede"} -->
		<p class="wppt-latest__excerpt wppt-episode__lede">Learn strategies for customer onboarding and turning first-time buyers into loyal customers. Katie Keith and Matt Cromwell talk with Mark Zahra of WP Mayor about the first minutes after a purchase, setup wizards, email sequences, and why support speed shows up in the refund rate.</p>
		<!-- /wp:paragraph -->

		<!-- wp:buttons {"className":"wppt-episode__actions"} -->
		<div class="wp-block-buttons wppt-episode__actions">
			<!-- wp:button {"className":"is-style-cds-accent wppt-episode__watch"} -->
			<div class="wp-block-button is-style-cds-accent wppt-episode__watch"><a class="wp-block-button__link wp-element-button" href="https://www.youtube.com/watch?v=mcYT6nhQAdI">Watch on YouTube</a></div>
			<!-- /wp:button -->

			<!-- wp:button {"className":"is-style-cds-outline wppt-episode__jump"} -->
			<div class="wp-block-button is-style-cds-outline wppt-episode__jump"><a class="wp-block-button__link wp-element-button" href="#transcript">Read Transcript</a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->

		<!-- wp:paragraph {"fontSize":"body-sm","className":"wppt-episode__consent"} -->
		<p class="wppt-episode__consent has-body-sm-font-size">By clicking to watch the episode, you agree to load content from youtube.com · Duration 45:26</p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"wppt-episode__listen","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-episode__listen">
			<!-- wp:paragraph {"className":"wppt-episode__listen-label"} -->
			<p class="wppt-episode__listen-label">Listen to audio</p>
			<!-- /wp:paragraph -->

			<!-- wp:html -->
			<div class="wppt-episode__platforms">
				<a class="wppt-episode__platform" href="https://podcasts.apple.com/us/podcast/wp-product-talk/id1716538393"><img src="<?php echo esc_url( $platforms . 'apple-color.png' ); ?>" alt="" width="16" height="16" /><span>Apple Podcasts</span></a>
				<a class="wppt-episode__platform" href="https://open.spotify.com/show/5Z8P6FcCekJFAAHAKEl2i3"><img src="<?php echo esc_url( $platforms . 'spotify-color.png' ); ?>" alt="" width="16" height="16" /><span>Spotify</span></a>
				<a class="wppt-episode__platform" href="https://pca.st/ea53v59c"><img src="<?php echo esc_url( $platforms . 'pocket-casts-color.svg' ); ?>" alt="" width="16" height="16" /><span>Pocket Casts</span></a>
				<a class="wppt-episode__platform" href="/feed/podcast/show/"><img src="<?php echo esc_url( $platforms . 'rss-color.svg' ); ?>" alt="" width="16" height="16" /><span>RSS</span></a>
			</div>
			<!-- /wp:html -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"wppt-episode","layout":{"type":"default"}} -->
<div class="wp-block-group wppt-episode">
	<!-- wp:group {"className":"cds-stack wppt-episode__main","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-stack wppt-episode__main">
		<!-- wp:group {"className":"wppt-episode__notes","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-episode__notes">
			<!-- wp:paragraph {"className":"wppt-latest__eyebrow wppt-episode__eyebrow"} -->
			<p class="wppt-latest__eyebrow wppt-episode__eyebrow">Episode breakdown</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2} -->
			<h2 class="wp-block-heading">In this episode</h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph -->
			<p>The first hours after a sale are when a customer is easiest to lose. They often try several plugins at once. If the product does not show its value immediately, they leave. Mark, Katie, and Matt walk through where onboarding actually happens: the setup wizard, the settings screen, the receipt email, and the note that arrives a few days later if the license still has not been activated.</p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph -->
			<p>Katie describes Barn2&#8217;s sequence. A receipt with the download, license, and invoice. A product email with the first steps. A check-in about three days later, with a setup video. Then a slower cadence for about two years, with tips on features people miss. Mark&#8217;s point is the business one. A small gain in free-to-paid conversion or in renewals compounds. When Barn2&#8217;s support slowed early one year, the refund rate moved with it.</p>
			<!-- /wp:paragraph -->

			<!-- wp:group {"className":"cds-takeaways","layout":{"type":"default"}} -->
			<div class="wp-block-group cds-takeaways">
				<!-- wp:heading {"level":3,"className":"cds-takeaways__title"} -->
				<h3 class="wp-block-heading cds-takeaways__title">Key takeaways</h3>
				<!-- /wp:heading -->

				<!-- wp:list {"ordered":true} -->
				<ol class="wp-block-list">
					<!-- wp:list-item -->
					<li>Deliver a quick win in the first minutes of activation by using a focused setup wizard instead of dropping new users onto a dense settings screen.</li>
					<!-- /wp:list-item -->

					<!-- wp:list-item -->
					<li>Pair the purchase receipt with a product-specific onboarding sequence: immediate first steps, a Day 3 video check-in, and unactivated-license nudges.</li>
					<!-- /wp:list-item -->

					<!-- wp:list-item -->
					<li>Treat fast support response time as a retention lever; even small gains in early activation and renewal rates compound across the product lifecycle.</li>
					<!-- /wp:list-item -->
				</ol>
				<!-- /wp:list -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->

		<!-- wp:details {"anchor":"transcript","className":"wppt-episode__transcript"} -->
		<details class="wp-block-details wppt-episode__transcript" id="transcript"><summary>Show transcript</summary><!-- wp:paragraph -->
		<p><strong>Matt Cromwell:</strong> Welcome to another week of WP Product Talk. Every week we talk about best practices, missteps, and what we have learned running WordPress products. Today the subject is customer onboarding. How to turn first-time buyers into loyal customers. Our guest is Mark Zahra.</p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph -->
		<p><strong>Mark Zahra:</strong> Our company is Rebel Code. We run WP Mayor, Spotlight Instagram feeds, and WP RSS Aggregator. Onboarding has been on my mind for months. With Spotlight, and again with the rebuild of our aggregator, the first seconds of using the product are the whole game. No confusing settings. A quick win. Make them want to stay.</p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph -->
		<p><strong>Katie Keith:</strong> The first few hours and days after a sale are when you are most likely to lose someone. They need help without being bombarded. At Barn2 we added setup wizards that run on first activation, and a product-specific email that goes out with the receipt.</p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"wppt-episode__transcript-download"} -->
		<p class="wppt-episode__transcript-download"><a href="https://wpproducttalk.com/wp-content/uploads/2023/05/ep25-wppt-transcript.html">Download the full transcript</a></p>
		<!-- /wp:paragraph --></details>
		<!-- /wp:details -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"wppt-episode__people","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-episode__people">
		<!-- wp:paragraph {"className":"wppt-latest__eyebrow wppt-episode__people-head"} -->
		<p class="wppt-latest__eyebrow wppt-episode__people-head">Featured on this episode</p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"cds-host-bio cds-host-bio--guest","layout":{"type":"default"}} -->
		<div class="wp-block-group cds-host-bio cds-host-bio--guest">
			<!-- wp:html -->
			<div class="cds-host-bio__avatar cds-host-bio__avatar--guest" aria-hidden="true"><span>MZ</span></div>
			<!-- /wp:html -->
			<!-- wp:group {"className":"cds-host-bio__body","layout":{"type":"default"}} -->
			<div class="wp-block-group cds-host-bio__body">
				<!-- wp:paragraph {"className":"cds-meta cds-host-bio__role cds-host-bio__role--guest"} -->
				<p class="cds-meta cds-host-bio__role cds-host-bio__role--guest">Featured Guest</p>
				<!-- /wp:paragraph -->
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">Mark Zahra</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>Runs WP Mayor at Rebel Code. He curates the site, works with partners, and has spent the last few years rebuilding onboarding for Spotlight and WP RSS Aggregator.</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"cds-host-bio__link"} -->
				<p class="cds-host-bio__link"><a href="https://wpproducttalk.com/guest/mark-zahra/">More about Mark</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"cds-host-bio","layout":{"type":"default"}} -->
		<div class="wp-block-group cds-host-bio">
			<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
			<figure class="wp-block-image size-full"><img src="<?php echo esc_url( $people . 'matt-cromwell.png' ); ?>" alt="" /></figure>
			<!-- /wp:image -->
			<!-- wp:group {"className":"cds-host-bio__body","layout":{"type":"default"}} -->
			<div class="wp-block-group cds-host-bio__body">
				<!-- wp:paragraph {"className":"cds-meta cds-host-bio__role"} -->
				<p class="cds-meta cds-host-bio__role">Co-Host</p>
				<!-- /wp:paragraph -->
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">Matt Cromwell</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>Co-founder of GiveWP and Senior Director of Customer Experience at StellarWP.</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"cds-host-bio__link"} -->
				<p class="cds-host-bio__link"><a href="/show/">See all of Matt&#8217;s episodes</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"cds-host-bio","layout":{"type":"default"}} -->
		<div class="wp-block-group cds-host-bio">
			<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
			<figure class="wp-block-image size-full"><img src="<?php echo esc_url( $people . 'katie-keith.png' ); ?>" alt="" /></figure>
			<!-- /wp:image -->
			<!-- wp:group {"className":"cds-host-bio__body","layout":{"type":"default"}} -->
			<div class="wp-block-group cds-host-bio__body">
				<!-- wp:paragraph {"className":"cds-meta cds-host-bio__role"} -->
				<p class="cds-meta cds-host-bio__role">Co-Host</p>
				<!-- /wp:paragraph -->
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">Katie Keith</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>CEO and founder of Barn2 Plugins.</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"cds-host-bio__link"} -->
				<p class="cds-host-bio__link"><a href="/show/">See all of Katie&#8217;s episodes</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
