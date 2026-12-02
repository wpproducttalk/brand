<?php
/**
 * Title: Where to listen strip
 * Slug: cds/listen-strip
 * Categories: cds
 * Inserter: true
 * Description: Dark podcast introduction stripe with brand-gradient microphone, listener proof badge, and full-color platform chips.
 */
$home      = trailingslashit( get_theme_file_uri( 'assets/home' ) );
$platforms = trailingslashit( get_theme_file_uri( 'assets/home/platforms' ) );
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
?>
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
