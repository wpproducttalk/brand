<?php
/**
 * Title: Featured episode spotlight
 * Slug: cds/episode-featured
 * Categories: cds
 * Inserter: true
 * Description: Featured podcast episode spotlight with brand stripe, offset artwork frame, and Gestalt proximity copy.
 */
$home = trailingslashit( get_theme_file_uri( 'assets/home' ) );

$featured_query = new WP_Query(
	array(
		'post_type'              => 'podcast',
		'post_status'            => 'publish',
		'posts_per_page'         => 1,
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => true,
	)
);

$ep = array();
if ( ! empty( $featured_query->posts[0] ) && $featured_query->posts[0] instanceof WP_Post && function_exists( 'wppt_get_episode_data' ) ) {
	$ep = wppt_get_episode_data( (int) $featured_query->posts[0]->ID );
}

$permalink    = $ep['permalink'] ?? '/podcast/customer-onboarding-how-to-turn-first-time-buyers-into-loyal-customers/';
$thumb_url    = $ep['thumbnail_url'] ?? ( $home . 'episode.png' );
$thumb_alt    = $ep['thumbnail_alt'] ?? 'Are your customers loyal? Live on May 10, 2023';
$ep_badge     = $ep['episode_badge'] ?? 'Episode 025';
$format_badge = $ep['format_badge'] ?? 'Video & Audio';
$is_upcoming  = ! empty( $ep['is_upcoming'] ) || 'Upcoming Live' === $format_badge;
$title        = $ep['title'] ?? 'Turning 1st-Time Buyers into Loyal Customers';
$aired_date   = $ep['aired_date'] ?? 'May 10, 2023';
$air_time_lbl = $ep['air_time_label'] ?? '12pm ET';
$excerpt      = $ep['excerpt'] ?? 'Learn how to effectively onboard new customers and build long-term loyalty. Discover strategies and best practices to turn first-time buyers into repeat customers.';
$guest_name   = ! empty( $ep['guests'][0]['name'] ) ? $ep['guests'][0]['name'] : 'Mark Zahra';
$guest_url    = ! empty( $ep['guests'][0]['url'] ) ? $ep['guests'][0]['url'] : $permalink;
?>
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
		<figure class="wp-block-image size-full cds-episode-card__media wppt-latest__media"><a href="<?php echo esc_url( (string) $permalink ); ?>"><img src="<?php echo esc_url( (string) $thumb_url ); ?>" alt="<?php echo esc_attr( (string) $thumb_alt ); ?>"/></a></figure>
		<!-- /wp:image -->

		<!-- wp:group {"className":"wppt-latest__body","layout":{"type":"default"}} -->
		<div class="wp-block-group wppt-latest__body">
			<!-- wp:group {"className":"wppt-latest__badges","layout":{"type":"default"}} -->
			<div class="wp-block-group wppt-latest__badges">
				<!-- wp:paragraph {"className":"wppt-latest__ep-pill"} -->
				<p class="wppt-latest__ep-pill"><?php echo esc_html( (string) $ep_badge ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"className":"wppt-latest__format-pill<?php echo $is_upcoming ? ' is-upcoming' : ''; ?>"} -->
				<p class="wppt-latest__format-pill<?php echo $is_upcoming ? ' is-upcoming' : ''; ?>"><?php echo esc_html( (string) $format_badge ); ?></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:heading {"level":3,"className":"cds-episode-card__title wppt-latest__title"} -->
			<h3 class="wp-block-heading cds-episode-card__title wppt-latest__title"><a href="<?php echo esc_url( (string) $permalink ); ?>"><?php echo esc_html( (string) $title ); ?></a></h3>
			<!-- /wp:heading -->

			<!-- wp:group {"className":"wppt-latest__meta","layout":{"type":"default"}} -->
			<div class="wp-block-group wppt-latest__meta">
				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--guest"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--guest"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><span class="wppt-latest__meta-prefix">With</span> <a href="<?php echo esc_url( (string) $guest_url ); ?>"><?php echo esc_html( (string) $guest_name ); ?></a></span></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--date"} -->
				<p class="wppt-latest__meta-item wppt-latest__meta-item--date"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><?php echo esc_html( $is_upcoming ? 'Airing ' . $aired_date . ' · ' . $air_time_lbl : 'Aired ' . $aired_date ); ?></span></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"className":"wppt-latest__excerpt"} -->
			<p class="wppt-latest__excerpt"><?php echo esc_html( (string) $excerpt ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons {"className":"wppt-latest__actions"} -->
			<div class="wp-block-buttons wppt-latest__actions">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( (string) $permalink ); ?>">Go to episode<span class="screen-reader-text">: <?php echo esc_html( (string) $title ); ?></span></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
