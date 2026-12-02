<?php
/**
 * Title: Episode guest and co-host rail
 * Slug: cds/episode-people
 * Categories: cds
 * Inserter: false
 * Description: Dynamic right sidebar rail rendering Featured Guest and Co-Host cards from guest and speaker taxonomies.
 */
$ep      = function_exists( 'wppt_get_episode_data' ) ? wppt_get_episode_data() : array();
$guests  = $ep['guests'] ?? array();
$cohosts = $ep['cohosts'] ?? array();
?>
<!-- wp:group {"className":"wppt-episode__people","layout":{"type":"default"}} -->
<div class="wp-block-group wppt-episode__people">
	<!-- wp:paragraph {"className":"wppt-latest__eyebrow wppt-episode__people-head"} -->
	<p class="wppt-latest__eyebrow wppt-episode__people-head">Featured on this episode</p>
	<!-- /wp:paragraph -->

	<?php foreach ( $guests as $guest ) : ?>
	<!-- wp:group {"className":"cds-host-bio cds-host-bio--guest","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-host-bio cds-host-bio--guest">
		<?php if ( ! empty( $guest['photo'] ) ) : ?>
		<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
		<figure class="wp-block-image size-full"><img src="<?php echo esc_url( (string) $guest['photo'] ); ?>" alt="" /></figure>
		<!-- /wp:image -->
		<?php else : ?>
		<!-- wp:html -->
		<div class="cds-host-bio__avatar cds-host-bio__avatar--guest" aria-hidden="true"><span><?php echo esc_html( (string) $guest['initials'] ); ?></span></div>
		<!-- /wp:html -->
		<?php endif; ?>

		<!-- wp:group {"className":"cds-host-bio__body","layout":{"type":"default"}} -->
		<div class="wp-block-group cds-host-bio__body">
			<!-- wp:paragraph {"className":"cds-meta cds-host-bio__role cds-host-bio__role--guest"} -->
			<p class="cds-meta cds-host-bio__role cds-host-bio__role--guest">Featured Guest</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php echo esc_html( (string) $guest['name'] ); ?></h3>
			<!-- /wp:heading -->

			<?php if ( ! empty( $guest['bio'] ) ) : ?>
			<!-- wp:paragraph -->
			<p><?php echo esc_html( (string) $guest['bio'] ); ?></p>
			<!-- /wp:paragraph -->
			<?php endif; ?>

			<!-- wp:paragraph {"className":"cds-host-bio__link"} -->
			<p class="cds-host-bio__link"><a href="<?php echo esc_url( (string) $guest['url'] ); ?>">More about <?php echo esc_html( (string) $guest['first_name'] ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
	<?php endforeach; ?>

	<?php foreach ( $cohosts as $cohost ) : ?>
	<!-- wp:group {"className":"cds-host-bio","layout":{"type":"default"}} -->
	<div class="wp-block-group cds-host-bio">
		<?php if ( ! empty( $cohost['photo'] ) ) : ?>
		<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
		<figure class="wp-block-image size-full"><img src="<?php echo esc_url( (string) $cohost['photo'] ); ?>" alt="" /></figure>
		<!-- /wp:image -->
		<?php else : ?>
		<!-- wp:html -->
		<div class="cds-host-bio__avatar" aria-hidden="true"><span><?php echo esc_html( (string) $cohost['initials'] ); ?></span></div>
		<!-- /wp:html -->
		<?php endif; ?>

		<!-- wp:group {"className":"cds-host-bio__body","layout":{"type":"default"}} -->
		<div class="wp-block-group cds-host-bio__body">
			<!-- wp:paragraph {"className":"cds-meta cds-host-bio__role"} -->
			<p class="cds-meta cds-host-bio__role">Co-Host</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php echo esc_html( (string) $cohost['name'] ); ?></h3>
			<!-- /wp:heading -->

			<?php if ( ! empty( $cohost['bio'] ) ) : ?>
			<!-- wp:paragraph -->
			<p><?php echo esc_html( (string) $cohost['bio'] ); ?></p>
			<!-- /wp:paragraph -->
			<?php endif; ?>

			<!-- wp:paragraph {"className":"cds-host-bio__link"} -->
			<p class="cds-host-bio__link"><a href="<?php echo esc_url( (string) $cohost['url'] ); ?>">See all of <?php echo esc_html( (string) $cohost['first_name'] ); ?>&#8217;s episodes</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
	<?php endforeach; ?>
</div>
<!-- /wp:group -->
