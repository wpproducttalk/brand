<?php
/**
 * Episodes archive, guest/co-host archive heroes, and legacy archive redirects.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True when rendering the unpainted first page of the main Episodes archive (`/episodes/`).
 *
 * @return bool
 */
function cds_is_episodes_lead_view() {
	if ( ! is_post_type_archive( 'podcast' ) ) {
		return false;
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$qpage = isset( $_GET['query-11-page'] ) ? max( 1, absint( $_GET['query-11-page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return 1 === $paged && 1 === $qpage;
}

/**
 * ID of the newest published podcast episode (shown in the Lead Spotlight on page 1 of /episodes/).
 *
 * @return int
 */
function cds_latest_episode_id() {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}
	$ids    = get_posts(
		array(
			'post_type'      => 'podcast',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	$cached = ! empty( $ids[0] ) ? (int) $ids[0] : 0;
	return $cached;
}

/**
 * Redirect legacy `/show/` and `/podcast/` archive URLs to `/episodes/`.
 */
function cds_redirect_legacy_episode_archives() {
	if ( is_admin() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	if ( 'show' === $path || 'podcast' === $path ) {
		wp_safe_redirect( home_url( '/episodes/' ), 301 );
		exit;
	}
	if ( 'articles' === $path ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		$target        = $posts_page_id > 0 ? (string) get_permalink( $posts_page_id ) : home_url( '/blog/' );
		if ( trim( (string) wp_parse_url( $target, PHP_URL_PATH ), '/' ) !== 'articles' ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}
	if ( 'blog' === $path ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		$target        = $posts_page_id > 0 ? (string) get_permalink( $posts_page_id ) : home_url( '/articles/' );
		if ( trim( (string) wp_parse_url( $target, PHP_URL_PATH ), '/' ) !== 'blog' ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}
	if ( 'editorial-policies' === $path && get_page_by_path( 'editorial-policy' ) ) {
		wp_safe_redirect( home_url( '/editorial-policy/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'cds_redirect_legacy_episode_archives', 1 );

/**
 * Format "All Episodes" as the archive title on `/episodes/`.
 *
 * @param string $title Archive title.
 * @return string
 */
function cds_episodes_archive_title( $title ) {
	if ( is_post_type_archive( 'podcast' ) ) {
		return __( 'All Episodes', 'cds' );
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'cds_episodes_archive_title' );

/**
 * The guest or co-host term currently being viewed.
 */
function wppt_guest_term(): ?WP_Term {
	if ( ! is_tax( array( 'guest', 'speaker' ) ) ) {
		return null;
	}
	$term = get_queried_object();
	return $term instanceof WP_Term ? $term : null;
}

/**
 * Plain guest name for alt text and link labels.
 */
function wppt_guest_display_name( WP_Term $term ): string {
	return html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Profile photo for the guest hero. The attachment wins over the stored URL.
 */
function wppt_guest_portrait_html( WP_Term $term ): string {
	$name   = wppt_guest_display_name( $term );
	$img_id = (int) get_term_meta( $term->term_id, 'profile_image', true );
	$image  = '';

	if ( $img_id > 0 ) {
		$alt = trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) );
		if ( '' === $alt ) {
			$alt = $name;
		}
		$image = wp_get_attachment_image(
			$img_id,
			'large',
			false,
			array(
				'class'         => 'wppt-guest-hero__photo',
				'alt'           => $alt,
				'loading'       => 'eager',
				'fetchpriority' => 'high',
			)
		);
	}

	if ( '' === $image ) {
		$url = trim( (string) get_term_meta( $term->term_id, 'profile_image_url', true ) );
		if ( '' === $url && 'speaker' === $term->taxonomy && class_exists( 'WPPT_Meta' ) ) {
			$defaults = WPPT_Meta::cohost_defaults();
			$url      = (string) ( $defaults[ $term->slug ]['photo'] ?? '' );
		}
		if ( '' === $url ) {
			return '';
		}
		$image = sprintf(
			'<img class="wppt-guest-hero__photo" src="%1$s" alt="%2$s" />',
			esc_url( $url ),
			esc_attr( $name )
		);
	}

	return sprintf(
		'<div class="wp-block-group wppt-guest-hero__portrait"><figure class="wp-block-image wppt-guest-hero__frame">%s</figure></div>',
		$image
	);
}

/**
 * Social links stored on the guest term, shown under the bio.
 */
function wppt_guest_social_html( WP_Term $term ): string {
	$name  = wppt_guest_display_name( $term );
	$links = array(
		'site'     => array( 'website', 'https://', 'website' ),
		'x'        => array( 'twitter', 'https://x.com/', 'on X' ),
		'linkedin' => array( 'linkedin', 'https://www.linkedin.com/in/', 'on LinkedIn' ),
		'youtube'  => array( 'youtube', 'https://www.youtube.com/', 'on YouTube' ),
		'mastodon' => array( 'mastodon', 'https://', 'on Mastodon' ),
	);

	$items = '';
	foreach ( $links as $network => $spec ) {
		if ( 'website' === $spec[0] && function_exists( 'wppt_guest_website_href' ) ) {
			$url = wppt_guest_website_href( $term );
		} else {
			$raw = trim( (string) get_term_meta( $term->term_id, $spec[0], true ) );
			$url = wppt_host_social_url( $raw, $spec[1] );
		}
		if ( '' === $url ) {
			continue;
		}
		$class_attr = '';
		if ( 'site' === $network && str_contains( $url, '/go/' ) ) {
			$class_attr = ' class="' . esc_attr(
				wppt_plausible_event_classes(
					'Profile Website Clicked',
					array(
						'guest' => $term->slug,
					)
				)
			) . '"';
		}
		$items .= sprintf(
			'<li><a%1$s data-network="%2$s" href="%3$s" aria-label="%4$s"></a></li>',
			$class_attr,
			esc_attr( $network ),
			esc_url( $url ),
			esc_attr( $name . ' ' . $spec[2] )
		);
	}

	if ( '' === $items ) {
		return '';
	}

	return '<ul class="cds-host__social">' . $items . '</ul>';
}

/**
 * Social links for a co-host archive, under the bio.
 */
function wppt_speaker_archive_social_html( WP_Term $term ): string {
	$hosts = function_exists( 'wppt_hosts' ) ? array_column( wppt_hosts(), null, 'slug' ) : array();
	$host  = $hosts[ $term->slug ] ?? null;
	if ( is_array( $host ) ) {
		return wppt_host_social_list( (string) $host['slug'], (string) $host['login'], $host['links'] );
	}

	$name  = wppt_guest_display_name( $term );
	$links = array(
		'site'     => array( 'website', 'https://', 'website' ),
		'x'        => array( 'twitter', 'https://x.com/', 'on X' ),
		'linkedin' => array( 'linkedin', 'https://www.linkedin.com/in/', 'on LinkedIn' ),
		'wporg'    => array( 'wporg', 'https://profiles.wordpress.org/', 'on WordPress.org' ),
		'youtube'  => array( 'youtube', 'https://www.youtube.com/', 'on YouTube' ),
		'mastodon' => array( 'mastodon', 'https://', 'on Mastodon' ),
	);

	$items = '';
	foreach ( $links as $network => $spec ) {
		if ( 'website' === $spec[0] && function_exists( 'wppt_speaker_website_href' ) ) {
			$url = wppt_speaker_website_href( $term );
		} else {
			$raw = trim( (string) get_term_meta( $term->term_id, $spec[0], true ) );
			$url = wppt_host_social_url( $raw, $spec[1] );
		}
		if ( '' === $url ) {
			continue;
		}
		$class_attr = '';
		if ( 'site' === $network && str_contains( $url, '/go/' ) ) {
			$class_attr = ' class="' . esc_attr(
				wppt_plausible_event_classes(
					'Profile Website Clicked',
					array(
						'speaker' => $term->slug,
					)
				)
			) . '"';
		}
		$items .= sprintf(
			'<li><a%1$s data-network="%2$s" href="%3$s" aria-label="%4$s"></a></li>',
			$class_attr,
			esc_attr( $network ),
			esc_url( $url ),
			esc_attr( $name . ' ' . $spec[2] )
		);
	}

	return '' !== $items ? '<ul class="cds-host__social">' . $items . '</ul>' : '';
}

/**
 * Co-host blurb shown only on the co-host archive hero.
 * Reads `cohost_blurb` from the speaker term first, then the linked WP user profile.
 */
function wppt_cohost_blurb_html( WP_Term $term ): string {
	if ( 'speaker' !== $term->taxonomy ) {
		return '';
	}

	$blurb = trim( (string) get_term_meta( $term->term_id, 'cohost_blurb', true ) );
	if ( '' === $blurb ) {
		$user  = false;
		$hosts = function_exists( 'wppt_hosts' ) ? array_column( wppt_hosts(), null, 'slug' ) : array();
		$login = (string) ( $hosts[ $term->slug ]['login'] ?? '' );
		if ( '' !== $login ) {
			$user = get_user_by( 'login', $login );
		}
		if ( ! $user instanceof WP_User ) {
			$user = get_user_by( 'slug', $term->slug );
		}
		if ( $user instanceof WP_User ) {
			$blurb = trim( (string) get_user_meta( $user->ID, 'cohost_blurb', true ) );
		}
	}

	if ( '' === $blurb ) {
		return '';
	}

	return '<div class="wp-block-group wppt-cohost-hero__blurb">' . wp_kses_post( wpautop( $blurb ) ) . '</div>';
}

/**
 * Compact stat pills in the co-host / guest hero header bar.
 */
function wppt_guest_hero_stats_html( WP_Term $term ): string {
	$count  = (int) $term->count;
	$badges = array();

	if ( 'speaker' === $term->taxonomy ) {
		$badges[] = sprintf(
			'<span class="wppt-guest-hero__stat wppt-guest-hero__stat--accent">%s</span>',
			esc_html( 1 === $count ? '1 Episode Hosted' : $count . ' Episodes Hosted' )
		);
	} else {
		$ep_badge = '';
		if ( 1 === $count ) {
			$ep_ids = get_posts(
				array(
					'post_type'      => 'podcast',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'tax_query'      => array(
						array(
							'taxonomy' => 'guest',
							'terms'    => $term->term_id,
						),
					),
				)
			);
			if ( ! empty( $ep_ids ) ) {
				$ep_num = (int) get_post_meta( (int) $ep_ids[0], 'episode_number', true );
				if ( $ep_num > 0 ) {
					$ep_badge = sprintf( 'Episode %03d', $ep_num );
				}
			}
		}
		$badges[] = sprintf(
			'<span class="wppt-guest-hero__stat wppt-guest-hero__stat--accent">%s</span>',
			esc_html( '' !== $ep_badge ? $ep_badge : ( 1 === $count ? '1 Episode' : $count . ' Episodes' ) )
		);
	}

	$badges[] = '<span class="wppt-guest-hero__stat">WP Product Talk</span>';

	return '<div class="wp-block-group wppt-guest-hero__stats">' . implode( '', $badges ) . '</div>';
}

/**
 * Social links + copy-link share button for co-host and guest archive heroes.
 */
function wppt_guest_hero_actions_html( WP_Term $term ): string {
	$social = 'speaker' === $term->taxonomy
		? wppt_speaker_archive_social_html( $term )
		: wppt_guest_social_html( $term );

	$term_link = get_term_link( $term );
	$share_url = ! is_wp_error( $term_link ) ? (string) $term_link : home_url( '/' );
	$name      = wppt_guest_display_name( $term );
	$prop_key  = 'speaker' === $term->taxonomy ? 'speaker' : 'guest';
	$plausible = wppt_plausible_event_classes(
		'Share Page Clicked',
		array(
			$prop_key => $term->slug,
		)
	);

	$share_icon = '<svg class="wppt-share-btn__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
	$share_btn  = sprintf(
		'<button type="button" class="wppt-share-btn %1$s" data-share-url="%2$s" aria-label="%3$s">%4$s<span class="wppt-share-btn__label">Share page</span></button>',
		esc_attr( $plausible ),
		esc_url( $share_url ),
		esc_attr( sprintf( 'Copy link to %s\'s WP Product Talk page', $name ) ),
		$share_icon
	);

	return '<div class="wp-block-group wppt-guest-hero__social">' . $social . $share_btn . '</div>';
}

/**
 * Episode count without the topic pills. Those pills leave the guest archive.
 */
function wppt_guest_episode_count_html( WP_Term $term ): string {
	$count = (int) $term->count;
	$label = 1 === $count ? '1 episode' : $count . ' episodes';

	return sprintf(
		'<div class="wp-block-group wppt-episodes-toolbar"><p class="wppt-articles-status" role="status" aria-live="polite">%s</p></div>',
		esc_html( $label )
	);
}

/**
 * Render the "Where to Listen & Watch" card, topic filter toolbar, lead episode broadcast stage,
 * and studio episode rows inside the Episodes archive (`templates/archive-podcast.html`).
 *
 * Guest and co-host archives reuse that template shape as a shareable studio profile card:
 * portrait anchored on the left, copy + optional co-host blurb + social & share actions on the right.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         Parsed block array.
 * @param WP_Block $instance      Block instance with context.
 * @return string
 */
function cds_decorate_episodes_archive_blocks( $block_content, $block, $instance ) {
	$name  = (string) ( $block['blockName'] ?? '' );
	$class = (string) ( $block['attrs']['className'] ?? '' );
	$guest = wppt_guest_term();

	if ( $guest instanceof WP_Term && 'core/group' === $name && str_contains( $class, 'wppt-guest-hero__portrait' ) ) {
		return wppt_guest_portrait_html( $guest );
	}

	if ( $guest instanceof WP_Term && 'core/group' === $name && str_contains( $class, 'wppt-guest-hero__stats' ) ) {
		return wppt_guest_hero_stats_html( $guest );
	}

	if ( $guest instanceof WP_Term && 'core/group' === $name && str_contains( $class, 'wppt-cohost-hero__blurb' ) ) {
		return wppt_cohost_blurb_html( $guest );
	}

	if ( $guest instanceof WP_Term && 'core/group' === $name && str_contains( $class, 'wppt-guest-hero__social' ) ) {
		return wppt_guest_hero_actions_html( $guest );
	}

	// 1. Right-hand "Where to Listen & Watch" card in the Episodes & Articles archive heroes.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-episodes-hero__listen' ) ) {
		$platforms = trailingslashit( get_theme_file_uri( 'assets/home/platforms' ) );
		$links     = array(
			array(
				'label' => 'YouTube',
				'href'  => wppt_platform_href( 'youtube' ),
				'icon'  => 'youtube-color.png',
				'w'     => 22,
			),
			array(
				'label' => 'Apple Podcasts',
				'href'  => wppt_platform_href( 'apple' ),
				'icon'  => 'apple-color.png',
				'w'     => 18,
			),
			array(
				'label' => 'Spotify',
				'href'  => wppt_platform_href( 'spotify' ),
				'icon'  => 'spotify-color.png',
				'w'     => 18,
			),
			array(
				'label' => 'Pocket Casts',
				'href'  => wppt_platform_href( 'pocket-casts' ),
				'icon'  => 'pocket-casts-color.svg',
				'w'     => 18,
			),
			array(
				'label' => 'Podchaser',
				'href'  => wppt_platform_href( 'podchaser' ),
				'icon'  => 'podchaser-color.svg',
				'w'     => 18,
			),
			array(
				'label' => 'RSS Feed',
				'href'  => home_url( '/feed/podcast/show/' ),
				'icon'  => 'rss-color.svg',
				'w'     => 18,
			),
		);

		$chips = '';
		foreach ( $links as $item ) {
			$chips .= sprintf(
				'<a class="wppt-episodes-hero__platform" href="%1$s"><span class="wppt-episodes-hero__platform-icon" aria-hidden="true"><img src="%2$s" alt="" width="%3$d" height="18" /></span><span class="wppt-episodes-hero__platform-label">%4$s</span>%5$s</a>',
				esc_url( $item['href'] ),
				esc_url( $platforms . $item['icon'] ),
				(int) $item['w'],
				esc_html( $item['label'] ),
				cds_article_svg_icon( 'arrow-right', 'wppt-episodes-hero__platform-arrow' )
			);
		}

		return sprintf(
			'<div class="wp-block-group wppt-episodes-hero__listen"><div class="wppt-episodes-hero__listen-head"><span class="wppt-articles-hero__subscribe-icon" aria-hidden="true">%1$s</span><div class="wppt-episodes-hero__listen-copy"><p class="wppt-articles-hero__subscribe-kicker">Where to Listen &amp; Watch</p><p class="wppt-articles-hero__subscribe-lede">Follow the show in your favorite podcast app or watch live on YouTube.</p></div></div><div class="wppt-episodes-hero__platforms">%2$s</div><div class="wppt-episodes-hero__listen-foot"><span class="wppt-articles-hero__subscribe-foot">Live Wednesdays at Noon EST</span><span class="wppt-episodes-hero__listeners">8,000+ listeners</span></div></div>',
			cds_article_svg_icon( 'headphones', '' ),
			$chips
		);
	}

	// 2. Topic filter toolbar + episode count.
	// Guest and co-host archives drop the pills. They link to the whole topic, not this person's episodes.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-episodes-toolbar' ) ) {
		if ( $guest instanceof WP_Term ) {
			return wppt_guest_episode_count_html( $guest );
		}

		$counts   = wp_count_posts( 'podcast' );
		$total    = isset( $counts->publish ) ? (int) $counts->publish : 0;
		$all_url  = home_url( '/episodes/' );
		$queried  = get_queried_object();
		$cur_term = ( $queried instanceof WP_Term && is_tax( array( 'topic', 'speaker', 'guest', 'series' ) ) ) ? $queried : null;
		$active   = ( $cur_term instanceof WP_Term && 'topic' === $cur_term->taxonomy ) ? sanitize_title( $cur_term->slug ) : ( null === $cur_term ? 'all' : '' );

		$raw_topics = get_terms(
			array(
				'taxonomy'   => 'topic',
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 5,
			)
		);

		$all_active = 'all' === $active;
		$pills      = sprintf(
			'<a href="%1$s" class="wppt-filter-pill%2$s"%3$s>%4$s<span>All Episodes</span><span class="wppt-filter-pill__count">%5$d</span></a>',
			esc_url( $all_url ),
			$all_active ? ' is-active' : '',
			$all_active ? ' aria-current="page"' : '',
			cds_article_svg_icon( 'layers', 'wppt-filter-pill__icon' ),
			$total
		);

		if ( is_array( $raw_topics ) ) {
			foreach ( $raw_topics as $term ) {
				if ( ! $term instanceof WP_Term ) {
					continue;
				}
				$slug  = sanitize_title( $term->slug );
				$label = trim( html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				if ( 'ecommerce' === strtolower( $label ) ) {
					$label = 'E-Commerce';
				}
				$icon = cds_article_card_icon(
					(object) array(
						'post_name'  => $slug,
						'post_title' => $label,
					),
					'microphone'
				);
				$url    = get_term_link( $term );
				$is_cur = $slug === $active;
				$pills .= sprintf(
					'<a href="%1$s" class="wppt-filter-pill%2$s"%3$s>%4$s<span>%5$s</span><span class="wppt-filter-pill__count">%6$d</span></a>',
					esc_url( ! is_wp_error( $url ) ? (string) $url : home_url( '/topic/' . $slug . '/' ) ),
					$is_cur ? ' is-active' : '',
					$is_cur ? ' aria-current="page"' : '',
					cds_article_svg_icon( $icon, 'wppt-filter-pill__icon' ),
					esc_html( $label ),
					(int) $term->count
				);
			}
		}

		if ( $cur_term instanceof WP_Term ) {
			$c            = (int) $cur_term->count;
			$status_label = sprintf(
				'%d %s in %s',
				$c,
				1 === $c ? 'episode' : 'episodes',
				html_entity_decode( $cur_term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' )
			);
		} else {
			$status_label = 1 === $total ? '1 episode' : $total . ' episodes';
		}

		return sprintf(
			'<div class="wp-block-group wppt-episodes-toolbar"><nav class="wppt-articles-filters" aria-label="%1$s">%2$s</nav><p class="wppt-articles-status" role="status" aria-live="polite">%3$s</p></div>',
			esc_attr__( 'Filter episodes by topic', 'cds' ),
			$pills,
			esc_html( $status_label )
		);
	}

	// 3. Show/hide Lead Episode query and "More episodes" divider on page 2+ or taxonomy views.
	if ( 'core/query' === $name && str_contains( $class, 'wppt-ep-lead-query' ) ) {
		return cds_is_episodes_lead_view() ? $block_content : '';
	}
	if ( 'core/group' === $name && str_contains( $class, 'wppt-episodes-subhead' ) ) {
		if ( ! cds_is_episodes_lead_view() ) {
			return '';
		}
		return '<div class="wp-block-group wppt-episodes-subhead"><p class="wppt-articles-subhead__label">More episodes</p><span class="wppt-articles-subhead__rule" aria-hidden="true"></span></div>';
	}

	// 4. Lead Episode Spotlight and Episode Feed Rows.
	if ( 'core/group' !== $name || ( ! str_contains( $class, 'wppt-ep-lead' ) && ! str_contains( $class, 'wppt-ep-row' ) ) ) {
		return $block_content;
	}

	$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_the_ID();
	if ( $post_id <= 0 || ! function_exists( 'wppt_get_episode_data' ) ) {
		return $block_content;
	}
	$ep = wppt_get_episode_data( $post_id );
	if ( empty( $ep ) ) {
		return $block_content;
	}

	$url          = (string) ( $ep['permalink'] ?? get_permalink( $post_id ) );
	$title        = (string) ( $ep['title'] ?? get_the_title( $post_id ) );
	$excerpt      = (string) ( $ep['excerpt'] ?? '' );
	$ep_badge     = (string) ( $ep['episode_badge'] ?? 'Episode' );
	$format_badge = (string) ( $ep['format_badge'] ?? 'Video & Audio' );
	$aired_date   = (string) ( $ep['aired_date'] ?? '' );
	$duration     = (string) ( $ep['duration'] ?? '' );
	$thumb_url    = (string) ( $ep['thumbnail_url'] ?? '' );
	$thumb_alt    = (string) ( $ep['thumbnail_alt'] ?? $title );
	$youtube_url  = (string) ( $ep['youtube_url'] ?? '' );
	$audio_file   = (string) ( $ep['audio_file'] ?? '' );
	$guests       = is_array( $ep['guests'] ?? null ) ? $ep['guests'] : array();
	$cohosts      = is_array( $ep['cohosts'] ?? null ) ? $ep['cohosts'] : array();
	$topics       = is_array( $ep['topics'] ?? null ) ? $ep['topics'] : array();
	$is_upcoming  = ! empty( $ep['is_upcoming'] ) || 'Upcoming Live' === $format_badge;
	$air_time_lbl = (string) ( $ep['air_time_label'] ?? '12pm ET' );

	// Build guest + co-host avatar chips.
	$people_chips = '';
	foreach ( $guests as $g ) {
		$g_avatar = ! empty( $g['photo'] )
			? sprintf( '<img class="wppt-ep-person__avatar" src="%1$s" alt="" width="24" height="24" />', esc_url( (string) $g['photo'] ) )
			: sprintf( '<span class="wppt-ep-person__initials" aria-hidden="true">%1$s</span>', esc_html( (string) ( $g['initials'] ?? 'G' ) ) );
		$people_chips .= sprintf(
			'<a class="wppt-ep-person wppt-ep-person--guest" href="%1$s">%2$s<span class="wppt-ep-person__name">%3$s</span><span class="wppt-ep-person__role">Guest</span></a>',
			esc_url( (string) $g['url'] ),
			$g_avatar,
			esc_html( (string) $g['name'] )
		);
	}
	foreach ( $cohosts as $c ) {
		$c_avatar = ! empty( $c['photo'] )
			? sprintf( '<img class="wppt-ep-person__avatar" src="%1$s" alt="" width="22" height="22" />', esc_url( (string) $c['photo'] ) )
			: sprintf( '<span class="wppt-ep-person__initials" aria-hidden="true">%1$s</span>', esc_html( (string) ( $c['initials'] ?? 'H' ) ) );
		$people_chips .= sprintf(
			'<a class="wppt-ep-person wppt-ep-person--host" href="%1$s">%2$s<span class="wppt-ep-person__name">%3$s</span></a>',
			esc_url( (string) $c['url'] ),
			$c_avatar,
			esc_html( (string) $c['name'] )
		);
	}

	// Build topic pills.
	$topic_pills = '';
	foreach ( array_slice( $topics, 0, 3 ) as $t ) {
		$t_label = (string) ( $t['name'] ?? '' );
		if ( 'ecommerce' === strtolower( $t_label ) ) {
			$t_label = 'E-Commerce';
		}
		$topic_pills .= sprintf(
			'<a class="wppt-ep-topic-pill" href="%1$s">%2$s</a>',
			esc_url( (string) $t['url'] ),
			esc_html( $t_label )
		);
	}

	$runtime_badge = '' !== $duration
		? sprintf( '<span class="wppt-ep-thumb__duration">%1$s<span>%2$s</span></span>', cds_article_svg_icon( 'clock', 'wppt-meta-icon' ), esc_html( $duration ) )
		: ( $is_upcoming ? '<span class="wppt-ep-thumb__duration wppt-ep-thumb__duration--live">Live Wed · ' . esc_html( $air_time_lbl ) . '</span>' : '' );

	// Render Lead Episode Spotlight (.wppt-ep-lead).
	if ( str_contains( $class, 'wppt-ep-lead' ) ) {
		$cta_label = $is_upcoming ? 'Episode details & live stream' : ( '' !== $youtube_url || '' !== $audio_file ? 'Watch & listen to episode' : 'Go to episode' );
		$date_verb = $is_upcoming ? 'Airing ' : 'Aired ';

		return sprintf(
			'<article class="wp-block-group wppt-ep-lead"><div class="wppt-ep-lead__media"><a class="wppt-ep-thumb wppt-ep-thumb--lead" href="%1$s"><img src="%2$s" alt="%3$s" /><span class="wppt-ep-thumb__play" aria-hidden="true"></span>%4$s</a></div><div class="wppt-ep-lead__body"><div class="wppt-ep-lead__badges"><span class="wppt-latest__ep-pill">%5$s</span><span class="wppt-ep-format-pill%6$s">%7$s</span><span class="wppt-ep-lead__date">%8$s<span>%9$s%10$s</span></span></div><h2 class="wp-block-post-title wppt-ep-lead__title"><a href="%1$s">%11$s</a></h2>%12$s<p class="wppt-ep-lead__excerpt">%13$s</p><div class="wppt-ep-lead__foot"><a class="wppt-card__lead-cta" href="%1$s"><span>%14$s</span>%15$s</a><div class="wppt-ep-topics">%16$s</div></div></div></article>',
			esc_url( $url ),
			esc_url( $thumb_url ),
			esc_attr( $thumb_alt ),
			$runtime_badge,
			esc_html( $ep_badge ),
			$is_upcoming ? ' is-upcoming' : '',
			esc_html( $format_badge ),
			cds_article_svg_icon( 'calendar', 'wppt-meta-icon' ),
			esc_html( $date_verb ),
			esc_html( $aired_date ),
			esc_html( $title ),
			'' !== $people_chips ? '<div class="wppt-ep-people-row">' . $people_chips . '</div>' : '',
			esc_html( $excerpt ),
			esc_html( $cta_label ),
			cds_article_svg_icon( 'arrow-right', 'wppt-btn-icon' ),
			$topic_pills
		);
	}

	// Render Feed Episode Row (.wppt-ep-row).
	$row_cta  = $is_upcoming ? 'View details' : ( '' !== $youtube_url || '' !== $audio_file ? 'Watch & listen' : 'Episode page' );
	$row_verb = $is_upcoming ? 'Airs ' : 'Aired ';

	return sprintf(
		'<article class="wp-block-group wppt-ep-row"><div class="wppt-ep-row__grid"><a class="wppt-ep-thumb wppt-ep-thumb--row" href="%1$s"><img src="%2$s" alt="%3$s" /><span class="wppt-ep-thumb__play" aria-hidden="true"></span>%4$s</a><div class="wppt-ep-row__main"><div class="wppt-ep-row__meta"><span class="wppt-ep-num-badge">%5$s</span><span class="wppt-ep-format-chip%6$s">%7$s</span><span class="wppt-ep-row__date">%8$s<span>%9$s%10$s</span></span>%11$s</div><h2 class="wp-block-post-title wppt-ep-row__title"><a href="%1$s">%12$s</a></h2><p class="wppt-ep-row__excerpt">%13$s</p><div class="wppt-ep-row__foot"><div class="wppt-ep-people-row">%14$s</div><a class="wppt-ep-row__cta" href="%1$s"><span>%15$s</span>%16$s</a></div></div></div></article>',
		esc_url( $url ),
		esc_url( $thumb_url ),
		esc_attr( $thumb_alt ),
		$runtime_badge,
		esc_html( $ep_badge ),
		$is_upcoming ? ' is-upcoming' : '',
		esc_html( $format_badge ),
		cds_article_svg_icon( 'calendar', 'wppt-meta-icon' ),
		esc_html( $row_verb ),
		esc_html( $aired_date ),
		'' !== $topic_pills ? '<div class="wppt-ep-topics">' . $topic_pills . '</div>' : '',
		esc_html( $title ),
		esc_html( $excerpt ),
		$people_chips,
		esc_html( $row_cta ),
		cds_article_svg_icon( 'arrow-right', 'wppt-btn-icon' )
	);
}
add_filter( 'render_block', 'cds_decorate_episodes_archive_blocks', 10, 3 );
