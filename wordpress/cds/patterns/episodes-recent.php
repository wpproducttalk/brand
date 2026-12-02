<?php
/**
 * Title: Recent episodes grid
 * Slug: cds/episodes-recent
 * Categories: cds
 * Inserter: true
 * Description: Three-column recent episodes grid with section header lockup and dark archive callout bar.
 */
$home    = trailingslashit( get_theme_file_uri( 'assets/home' ) );
$exclude = is_singular( 'podcast' ) ? array( (int) get_the_ID() ) : array();

$recent_query = new WP_Query(
	array(
		'post_type'              => 'podcast',
		'post_status'            => 'publish',
		'posts_per_page'         => 3,
		'post__not_in'           => $exclude,
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => true,
	)
);

$cards = array();
if ( ! empty( $recent_query->posts ) && function_exists( 'wppt_get_episode_data' ) ) {
	foreach ( $recent_query->posts as $post_obj ) {
		if ( $post_obj instanceof WP_Post ) {
			$cards[] = wppt_get_episode_data( (int) $post_obj->ID );
		}
	}
}

$fallback_card = array(
	'permalink'     => '/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/',
	'thumbnail_url' => $home . 'episode.png',
	'thumbnail_alt' => 'Are your customers loyal?',
	'episode_badge' => 'Episode 025',
	'title'         => 'Turning 1st-Time Buyers into Loyal Customers',
	'aired_date'    => 'May 10, 2023',
	'excerpt'       => 'Learn how to effectively onboard new customers and build long-term loyalty. Discover strategies and best practices to turn first-time buyers into repeat customers.',
	'guests'        => array(
		array(
			'name' => 'Mark Zahra',
			'url'  => '/guest/mark-zahra/',
		),
	),
);

while ( count( $cards ) < 3 ) {
	$cards[] = $fallback_card;
}
?>
<!-- wp:group {"align":"full","anchor":"recent","className":"wppt-home-recent","backgroundColor":"primary-soft","style":{"spacing":{"padding":{"top":"var:preset|spacing|space-7","bottom":"var:preset|spacing|space-7","left":"var:preset|spacing|space-5","right":"var:preset|spacing|space-5"}}},"layout":{"type":"constrained","contentSize":"78.75rem"}} -->
<div class="wp-block-group alignfull wppt-home-recent has-primary-soft-background-color has-background" id="recent" style="padding-top:var(--wp--preset--spacing--space-7);padding-right:var(--wp--preset--spacing--space-5);padding-bottom:var(--wp--preset--spacing--space-7);padding-left:var(--wp--preset--spacing--space-5)">
	<!-- wp:group {"className":"cds-section-head wppt-latest__head","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-section-head wppt-latest__head">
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

		<!-- wp:paragraph {"className":"cds-live-pill wppt-latest__cadence wppt-latest__cadence--archive"} -->
		<p class="cds-live-pill wppt-latest__cadence wppt-latest__cadence--archive">Candid product founder conversations</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"cds-episode-grid","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-episode-grid">
		<?php foreach ( $cards as $card ) : ?>
			<?php
			$card_url   = $card['permalink'] ?? $fallback_card['permalink'];
			$card_thumb = $card['thumbnail_url'] ?? $fallback_card['thumbnail_url'];
			$card_alt   = $card['thumbnail_alt'] ?? $fallback_card['thumbnail_alt'];
			$card_badge = $card['episode_badge'] ?? $fallback_card['episode_badge'];
			$card_title = $card['title'] ?? $fallback_card['title'];
			$card_date  = $card['aired_date'] ?? $fallback_card['aired_date'];
			$card_desc  = $card['excerpt'] ?? $fallback_card['excerpt'];
			$card_guest = ! empty( $card['guests'][0]['name'] ) ? $card['guests'][0]['name'] : 'Mark Zahra';
			$card_gurl  = ! empty( $card['guests'][0]['url'] ) ? $card['guests'][0]['url'] : $card_url;
			?>
		<!-- wp:group {"className":"cds-episode-card","layout":{"type":"default"}} -->
		<div class="wp-block-group cds-episode-card">
			<!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"cds-episode-card__media"} -->
			<figure class="wp-block-image size-full cds-episode-card__media"><a href="<?php echo esc_url( (string) $card_url ); ?>"><img src="<?php echo esc_url( (string) $card_thumb ); ?>" alt="<?php echo esc_attr( (string) $card_alt ); ?>"/></a></figure>
			<!-- /wp:image -->

			<!-- wp:paragraph {"className":"cds-episode-card__kicker"} -->
			<p class="cds-episode-card__kicker"><?php echo esc_html( (string) $card_badge ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":3,"className":"cds-episode-card__title"} -->
			<h3 class="wp-block-heading cds-episode-card__title"><a href="<?php echo esc_url( (string) $card_url ); ?>"><?php echo esc_html( (string) $card_title ); ?></a></h3>
			<!-- /wp:heading -->

			<!-- wp:group {"className":"wppt-latest__meta cds-episode-card__meta","layout":{"type":"default"}} -->
			<div class="wp-block-group wppt-latest__meta cds-episode-card__meta">
				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--guest"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--guest"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><span class="wppt-latest__meta-prefix">With</span> <a href="<?php echo esc_url( (string) $card_gurl ); ?>"><?php echo esc_html( (string) $card_guest ); ?></a></span></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--date"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--date"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><?php echo esc_html( (string) $card_date ); ?></span></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph -->
			<p><?php echo esc_html( (string) $card_desc ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:button {"className":"is-style-cds-outline"} -->
			<div class="wp-block-button is-style-cds-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( (string) $card_url ); ?>">Go to episode<span class="screen-reader-text">: <?php echo esc_html( (string) $card_title ); ?></span></a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:group -->
		<?php endforeach; ?>
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"cds-callout-bar wppt-recent__more","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-callout-bar wppt-recent__more">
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
