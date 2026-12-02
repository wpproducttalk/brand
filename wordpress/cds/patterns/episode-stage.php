<?php
/**
 * Title: Episode header and player stage
 * Slug: cds/episode-stage
 * Categories: cds
 * Inserter: false
 * Description: Dynamic single-episode header lockup and video/audio player card driven by wppt_get_episode_data().
 */
$ep        = function_exists( 'wppt_get_episode_data' ) ? wppt_get_episode_data() : array();
$platforms = trailingslashit( get_theme_file_uri( 'assets/home/platforms' ) );

$ep_badge       = $ep['episode_badge'] ?? 'Episode';
$format_badge   = $ep['format_badge'] ?? 'Video & Audio';
$is_upcoming    = ! empty( $ep['is_upcoming'] ) || 'Upcoming Live' === $format_badge;
$title          = $ep['title'] ?? get_the_title();
$aired_date     = $ep['aired_date'] ?? get_the_date( 'M j, Y' );
$air_date_iso   = $ep['air_date_iso'] ?? '';
$air_start_time = $ep['air_start_time'] ?? '12:00';
$air_end_time   = $ep['air_end_time'] ?? '13:00';
$air_timezone   = $ep['air_timezone'] ?? 'America/New_York';
$air_time_label = $ep['air_time_label'] ?? '12pm ET';
$cal_title      = $ep['calendar_title'] ?? ( 'WP Product Talk: ' . $title );
$cal_desc       = $ep['calendar_description'] ?? '';
$cal_location   = $ep['calendar_location'] ?? '';
$atcb_styles    = function_exists( 'atcb_style_source_url' ) ? (string) atcb_style_source_url() : '';
$duration       = $ep['duration'] ?? '';
$youtube_url    = $ep['youtube_url'] ?? '';
$youtube_emb    = $ep['youtube_embed'] ?? '';
$audio_file     = $ep['audio_file'] ?? '';
$player_url     = $ep['player_url'] ?? $audio_file;
$thumb_url      = $ep['thumbnail_url'] ?? get_theme_file_uri( 'assets/home/episode.png' );
$thumb_alt      = $ep['thumbnail_alt'] ?? $title;
$excerpt        = $ep['excerpt'] ?? get_the_excerpt();
$guests         = $ep['guests'] ?? array();
$cohosts        = $ep['cohosts'] ?? array();
$topics         = $ep['topics'] ?? array();
$has_trans      = ! empty( $ep['transcript_file'] );

$people_parts = array();
foreach ( $guests as $guest ) {
	$people_parts[] = '<a href="' . esc_url( (string) $guest['url'] ) . '">' . esc_html( (string) $guest['name'] ) . '</a>';
}
foreach ( $cohosts as $cohost ) {
	$people_parts[] = esc_html( (string) $cohost['name'] );
}
$with_html = '';
if ( count( $people_parts ) === 1 ) {
	$with_html = $people_parts[0];
} elseif ( count( $people_parts ) === 2 ) {
	$with_html = $people_parts[0] . ' and ' . $people_parts[1];
} elseif ( count( $people_parts ) > 2 ) {
	$last      = array_pop( $people_parts );
	$with_html = implode( ', ', $people_parts ) . ', and ' . $last;
}
?>
<!-- wp:group {"className":"wppt-episode-header","layout":{"type":"default"}} -->
<div class="wp-block-group wppt-episode-header">
	<!-- wp:group {"className":"wppt-episode-header__top","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-episode-header__top">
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

		<!-- wp:paragraph {"className":"cds-live-pill wppt-episode-header__back"} -->
		<p class="cds-live-pill wppt-episode-header__back"><a href="/episodes/">All Episodes</a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:post-title {"level":1} /-->

	<!-- wp:group {"className":"wppt-latest__meta","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-latest__meta">
		<?php if ( '' !== $with_html ) : ?>
		<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--guest"} -->
		<p class="wppt-latest__meta-item wppt-latest__meta-item--guest"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><span class="wppt-latest__meta-prefix">With</span> <?php echo wp_kses_post( $with_html ); ?></span></p>
		<!-- /wp:paragraph -->
		<?php endif; ?>

		<?php if ( '' !== $aired_date ) : ?>
		<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--date"} -->
		<p class="wppt-latest__meta-item wppt-latest__meta-item--date"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><?php echo esc_html( $is_upcoming ? 'Airing ' . $aired_date . ' · ' . $air_time_label : 'Aired ' . $aired_date ); ?></span></p>
		<!-- /wp:paragraph -->
		<?php endif; ?>

		<?php if ( '' !== $duration ) : ?>
		<!-- wp:paragraph {"className":"wppt-latest__meta-item wppt-latest__meta-item--topics"} -->
		<p class="wppt-latest__meta-item wppt-latest__meta-item--topics"><span class="wppt-latest__meta-icon" aria-hidden="true"></span><span class="wppt-latest__meta-text"><?php echo esc_html( (string) $duration ); ?> runtime</span></p>
		<!-- /wp:paragraph -->
		<?php endif; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"cds-split wppt-episode__player","layout":{"type":"default"}} -->
<div class="wp-block-group cds-split wppt-episode__player">
	<!-- wp:group {"className":"wppt-episode__media-col","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-episode__media-col">
		<!-- wp:html -->
		<figure class="wp-block-image size-full cds-episode-card__media wppt-latest__media wppt-episode__art">
			<?php if ( '' !== $youtube_url ) : ?>
			<a href="<?php echo esc_url( (string) $youtube_url ); ?>"<?php echo '' !== $youtube_emb ? ' data-wppt-youtube="' . esc_url( (string) $youtube_emb ) . '"' : ''; ?> aria-label="<?php echo esc_attr( 'Play video: ' . $title ); ?>">
				<img src="<?php echo esc_url( (string) $thumb_url ); ?>" alt="<?php echo esc_attr( (string) $thumb_alt ); ?>" />
			</a>
			<?php else : ?>
			<img src="<?php echo esc_url( (string) $thumb_url ); ?>" alt="<?php echo esc_attr( (string) $thumb_alt ); ?>" />
			<?php endif; ?>
		</figure>
		<!-- /wp:html -->

		<?php if ( '' !== $youtube_url ) : ?>
		<!-- wp:paragraph {"fontSize":"body-sm","className":"wppt-episode__consent"} -->
		<p class="wppt-episode__consent has-body-sm-font-size">Click the cover to play video in-page (loads from youtube.com)</p>
		<!-- /wp:paragraph -->
		<?php endif; ?>
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"wppt-episode__summary","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-episode__summary">
		<?php if ( ! empty( $topics ) ) : ?>
		<!-- wp:html -->
		<p class="wppt-episode__kicker">
			<span class="wppt-episode__kicker-label">Topics</span>
			<?php foreach ( $topics as $idx => $topic ) : ?>
				<?php if ( $idx > 0 ) : ?>
				<span class="wppt-episode__kicker-sep" aria-hidden="true">·</span>
				<?php endif; ?>
				<a class="wppt-episode__kicker-link" href="<?php echo esc_url( (string) $topic['url'] ); ?>"><?php echo esc_html( (string) $topic['name'] ); ?></a>
			<?php endforeach; ?>
		</p>
		<!-- /wp:html -->
		<?php endif; ?>

		<?php if ( '' !== $excerpt ) : ?>
		<!-- wp:paragraph {"className":"wppt-latest__excerpt wppt-episode__lede"} -->
		<p class="wppt-latest__excerpt wppt-episode__lede"><?php echo esc_html( (string) $excerpt ); ?></p>
		<!-- /wp:paragraph -->
		<?php endif; ?>

		<!-- wp:html -->
		<div class="wppt-episode__cta-row">
			<?php if ( $is_upcoming && '' !== $air_date_iso ) : ?>
			<div class="wppt-episode__calendar">
				<span class="wppt-episode__calendar-label">Add to Calendar</span>
				<add-to-calendar-button
					name="<?php echo esc_attr( (string) $cal_title ); ?>"
					startDate="<?php echo esc_attr( (string) $air_date_iso ); ?>"
					startTime="<?php echo esc_attr( (string) $air_start_time ); ?>"
					endTime="<?php echo esc_attr( (string) $air_end_time ); ?>"
					timeZone="<?php echo esc_attr( (string) $air_timezone ); ?>"
					description="<?php echo esc_attr( (string) $cal_desc ); ?>"
					location="<?php echo esc_attr( (string) $cal_location ); ?>"
					options="'Apple','Google','iCal'"
					buttonsList="true"
					buttonStyle="round"
					lightMode="light"
					hideBranding="true"
					pastDateHandling="hide"
					size="2"
					<?php echo '' !== $atcb_styles ? 'style-source="' . esc_url( $atcb_styles ) . '"' : ''; ?>
					class="wp-block-add-to-calendar-button plausible-event-name--Add+to+Calendar+Clicked"
				></add-to-calendar-button>
			</div>
			<?php endif; ?>

			<?php if ( '' !== $youtube_url ) : ?>
			<div class="wp-block-button is-style-cds-accent wppt-episode__watch">
				<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( (string) $youtube_url ); ?>"><?php echo esc_html( $is_upcoming ? 'Watch Live on YouTube' : 'Watch on YouTube' ); ?></a>
			</div>
			<?php endif; ?>

			<?php if ( $has_trans ) : ?>
			<button type="button" class="wppt-episode__jump-link" data-wppt-transcript-open>Read full transcript</button>
			<?php endif; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"wppt-episode__audio-col wppt-episode__audio-dock","layout":{"type":"default"}} -->
	<div class="wp-block-group wppt-episode__audio-col wppt-episode__audio-dock">
		<!-- wp:html -->
		<div class="wppt-episode__audio-bar">
			<div class="wppt-episode__audio-track">
				<?php if ( $is_upcoming && '' === $audio_file ) : ?>
				<span class="wppt-episode__listen-label wppt-episode__listen-label--upcoming">Live Broadcast <em>· <?php echo esc_html( $aired_date . ' at ' . $air_time_label ); ?></em></span>
				<span class="wppt-episode__upcoming-note">Audio &amp; full transcript publish right after the live stream</span>
				<?php else : ?>
				<span class="wppt-episode__listen-label">Listen to audio<?php echo '' !== $duration ? ' <em>· ' . esc_html( (string) $duration ) . '</em>' : ''; ?></span>
				<?php if ( '' !== $audio_file ) : ?>
				<audio class="wppt-episode__audio" controls preload="none" src="<?php echo esc_url( (string) $player_url ); ?>"></audio>
				<?php endif; ?>
				<?php endif; ?>
			</div>
			<div class="wppt-episode__platforms">
				<a class="wppt-episode__platform" href="https://podcasts.apple.com/us/podcast/wp-product-talk/id1716538393"><img src="<?php echo esc_url( $platforms . 'apple-color.png' ); ?>" alt="" width="16" height="16" /><span>Apple Podcasts</span></a>
				<a class="wppt-episode__platform" href="https://open.spotify.com/show/5Z8P6FcCekJFAAHAKEl2i3"><img src="<?php echo esc_url( $platforms . 'spotify-color.png' ); ?>" alt="" width="16" height="16" /><span>Spotify</span></a>
				<a class="wppt-episode__platform" href="https://pca.st/ea53v59c"><img src="<?php echo esc_url( $platforms . 'pocket-casts-color.svg' ); ?>" alt="" width="16" height="16" /><span>Pocket Casts</span></a>
				<a class="wppt-episode__platform" href="/feed/podcast/show/"><img src="<?php echo esc_url( $platforms . 'rss-color.svg' ); ?>" alt="" width="16" height="16" /><span>RSS</span></a>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
