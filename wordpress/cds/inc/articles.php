<?php
/**
 * Blog index, category archives, article helpers, and single-post decorator.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core query-title is empty on the Posts page (`is_home()` is not an archive).
 * Use the Posts page title so the template does not hardcode "Articles".
 *
 * @param string $content Rendered block HTML.
 * @param array  $block   Parsed block.
 * @return string
 */
function cds_query_title_posts_page( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/query-title' ) {
		return $content;
	}
	if ( ! is_home() || is_front_page() ) {
		return $content;
	}
	$page_id = (int) get_option( 'page_for_posts' );
	if ( $page_id < 1 ) {
		return $content;
	}
	$title = get_the_title( $page_id );
	if ( $title === '' ) {
		return $content;
	}
	$level = isset( $block['attrs']['level'] ) ? (int) $block['attrs']['level'] : 1;
	if ( $level < 1 || $level > 6 ) {
		$level = 1;
	}
	$tag     = 'h' . $level;
	$classes = array( 'wp-block-query-title' );
	$extra   = $block['attrs']['className'] ?? '';
	if ( is_string( $extra ) ) {
		foreach ( preg_split( '/\s+/', trim( $extra ) ) as $token ) {
			$clean = sanitize_html_class( $token );
			if ( '' !== $clean ) {
				$classes[] = $clean;
			}
		}
	}
	return sprintf(
		'<%1$s class="%2$s">%3$s</%1$s>',
		$tag,
		esc_attr( implode( ' ', $classes ) ),
		esc_html( $title )
	);
}
add_filter( 'render_block', 'cds_query_title_posts_page', 10, 2 );

/**
 * True when rendering the unpainted first page of the main Articles index (`is_home()`).
 *
 * @return bool
 */
function cds_is_articles_lead_view() {
	if ( ! is_home() || is_front_page() ) {
		return false;
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$qpage = isset( $_GET['query-2-page'] ) ? max( 1, absint( $_GET['query-2-page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return 1 === $paged && 1 === $qpage;
}

/**
 * ID of the newest published blog post (shown in the Lead Spotlight on page 1 of /articles/).
 *
 * @return int
 */
function cds_latest_blog_post_id() {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}
	$ids    = get_posts(
		array(
			'post_type'      => 'post',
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
 * Paginate the Articles index, Category archives, and Podcast archives, excluding the lead item
 * from the main feed query on `/articles/` and `/episodes/`.
 *
 * @param WP_Query $query Query instance.
 */
function cds_articles_index_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( ( $query->is_home() && ! $query->is_front_page() ) || $query->is_category() ) {
		$query->set( 'posts_per_page', 9 );
		if ( $query->is_home() && ! $query->is_front_page() ) {
			$lead_id = cds_latest_blog_post_id();
			if ( $lead_id > 0 ) {
				$query->set( 'post__not_in', array( $lead_id ) );
			}
		}
		return;
	}
	if ( $query->is_post_type_archive( 'podcast' ) || $query->is_tax( array( 'topic', 'speaker', 'guest', 'series' ) ) ) {
		$query->set( 'post_type', 'podcast' );
		$query->set( 'posts_per_page', 8 );
		if ( $query->is_post_type_archive( 'podcast' ) ) {
			$lead_id = cds_latest_episode_id();
			if ( $lead_id > 0 ) {
				$query->set( 'post__not_in', array( $lead_id ) );
			}
		}
	}
}
add_action( 'pre_get_posts', 'cds_articles_index_query' );

/**
 * Outline icons from Supericons (Lucide set) for the Articles archive.
 *
 * @param string $name  Icon key.
 * @param string $class Optional SVG class attribute.
 * @return string
 */
function cds_article_svg_icon( $name, $class = '' ) {
	$cls = '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '';
	switch ( $name ) {
		case 'sparkles':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"/><path d="M20 2v4"/><path d="M22 4h-4"/><circle cx="4" cy="20" r="2"/></svg>';
		case 'clock':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0"/><path d="M12 7v5l3 3"/></svg>';
		case 'calendar':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>';
		case 'layers':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"/><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"/></svg>';
		case 'chart':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>';
		case 'scale':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/></svg>';
		case 'newspaper':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 18h-5"/><path d="M18 14h-8"/><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0v-9a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="10" y="6" rx="1"/></svg>';
		case 'bot':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>';
		case 'video':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/></svg>';
		case 'blocks':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 22V7a1 1 0 0 0-1-1H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5a1 1 0 0 0-1-1H2"/><rect x="14" y="2" width="8" height="8" rx="1"/></svg>';
		case 'microphone':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg>';
		case 'headphones':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>';
		case 'chevron-right':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>';
		case 'arrow-left':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>';
		case 'book-open':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/></svg>';
		case 'message':
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>';
		case 'arrow-right':
		default:
			return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
	}
}

/**
 * Resolve category metadata, icon, tile tone, and pill class for a blog post.
 *
 * @param int $post_id Post ID.
 * @return array{slug:string,label:string,icon:string,tone:string,pill:string,order:int}
 */
function cds_article_topic_meta( $post_id ) {
	$terms = get_the_category( $post_id );
	$slug  = 'news';
	$label = 'News and Updates';

	if ( is_array( $terms ) && ! empty( $terms[0] ) && $terms[0] instanceof WP_Term ) {
		$raw_slug  = sanitize_title( $terms[0]->slug );
		$raw_label = trim( html_entity_decode( $terms[0]->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' !== $raw_slug && 'uncategorized' !== $raw_slug && '' !== $raw_label ) {
			$slug  = $raw_slug;
			$label = $raw_label;
		}
	}

	if ( 'insights' === $slug ) {
		return array(
			'slug'  => $slug,
			'label' => $label,
			'icon'  => 'chart',
			'tone'  => 'insights',
			'pill'  => 'wppt-cat-pill--insights',
			'order' => 10,
		);
	}
	if ( 'yay-or-nay' === $slug ) {
		return array(
			'slug'  => $slug,
			'label' => $label,
			'icon'  => 'scale',
			'tone'  => 'debate',
			'pill'  => 'wppt-cat-pill--debate',
			'order' => 20,
		);
	}

	return array(
		'slug'  => $slug,
		'label' => $label,
		'icon'  => 'newspaper',
		'tone'  => 'news',
		'pill'  => 'wppt-cat-pill--news',
		'order' => 30,
	);
}

/**
 * Subject-specific icon for an individual article card, falling back to its category icon.
 *
 * @param WP_Post $post       Post object.
 * @param string  $topic_icon Default category icon key.
 * @return string
 */
function cds_article_card_icon( $post, $topic_icon ) {
	$haystack = strtolower( $post->post_name . ' ' . $post->post_title );
	if ( str_contains( $haystack, 'yay-or-nay' ) ) {
		return 'scale';
	}
	if ( str_contains( $haystack, 'sales' ) || str_contains( $haystack, 'survey' ) || str_contains( $haystack, 'data' ) || str_contains( $haystack, 'lifetime-license' ) ) {
		return 'chart';
	}
	if ( str_contains( $haystack, 'ai' ) || str_contains( $haystack, 'chatbot' ) ) {
		return 'bot';
	}
	if ( str_contains( $haystack, 'youtube' ) || str_contains( $haystack, 'video' ) || str_contains( $haystack, 'streamed' ) ) {
		return 'video';
	}
	if ( str_contains( $haystack, 'shopify' ) || str_contains( $haystack, 'woocommerce' ) || str_contains( $haystack, 'channel' ) ) {
		return 'blocks';
	}
	if ( str_contains( $haystack, 'podcast' ) || str_contains( $haystack, 'season' ) ) {
		return 'microphone';
	}
	return $topic_icon;
}

/**
 * Resolve author display name, circular co-host portrait URL, bio, role, and episode archive link.
 *
 * @param WP_Post $post Post object.
 * @return array{name:string,first_name:string,photo:string,role:string,bio:string,episodes_url:string}
 */
function cds_article_author_info( $post ) {
	$name         = trim( (string) get_the_author_meta( 'display_name', (int) $post->post_author ) );
	$login        = strtolower( trim( (string) get_the_author_meta( 'user_login', (int) $post->post_author ) ) );
	$people_uri   = trailingslashit( get_theme_file_uri( 'assets/people' ) );
	$photo        = get_theme_file_uri( 'assets/mark.svg' );
	$role         = 'Guest';
	$bio          = 'Guest contributor on WP Product Talk, sharing candid strategies, experiments, and lessons from WordPress product work.';
	$episodes_url = home_url( '/episodes/' );

	$haystack = strtolower( $name . ' ' . $login );
	if ( str_contains( $haystack, 'katie' ) ) {
		$name         = 'Katie Keith';
		$photo        = $people_uri . 'katie-keith.png';
		$role         = 'Co-Host';
		$bio          = 'CEO and founder of Barn2 Plugins, building WordPress, WooCommerce, and Shopify products since 2016.';
		$episodes_url = home_url( '/co-host/katie-keith/' );
	} elseif ( str_contains( $haystack, 'matt' ) || '' === $name || 'admin' === strtolower( $name ) ) {
		$name         = 'Matt Cromwell';
		$photo        = $people_uri . 'matt-cromwell.png';
		$role         = 'Founder';
		$bio          = 'Co-founder of GiveWP and Senior Director of Customer Experience at StellarWP.';
		$episodes_url = home_url( '/co-host/matt-cromwell/' );
	} elseif ( str_contains( $haystack, 'zack' ) ) {
		$name         = 'Zack Katz';
		$photo        = $people_uri . 'zack-katz.png';
		$role         = 'Co-Host';
		$bio          = 'Founder of GravityKit and long-time WordPress plugin builder.';
		$episodes_url = home_url( '/co-host/zack-katz/' );
	} elseif ( str_contains( $haystack, 'ian' ) ) {
		$name         = 'Ian Misner';
		$photo        = $people_uri . 'ian-misner.png';
		$role         = 'Co-Host';
		$bio          = 'Co-founder and General Manager of Kestrel, building WooCommerce extensions.';
		$episodes_url = home_url( '/co-host/ian-misner/' );
	} elseif ( str_contains( $haystack, 'amber' ) ) {
		$name         = 'Amber Hinds';
		$photo        = $people_uri . 'amber-hinds.png';
		$role         = 'Guest';
		$bio          = 'CEO of Equalize Digital and creator of Accessibility Checker for WordPress.';
		$episodes_url = home_url( '/episodes/' );
	}

	$parts      = preg_split( '/\s+/', $name );
	$first_name = is_array( $parts ) && ! empty( $parts[0] ) ? $parts[0] : $name;

	return array(
		'name'         => $name,
		'first_name'   => $first_name,
		'photo'        => $photo,
		'role'         => $role,
		'bio'          => $bio,
		'episodes_url' => $episodes_url,
	);
}

/**
 * Estimated reading time in minutes at ~220 words per minute.
 *
 * @param string $content Raw post content.
 * @return int
 */
function cds_article_reading_minutes( $content ) {
	$plain = trim( wp_strip_all_tags( preg_replace( '/<!--.*?-->/s', ' ', (string) $content ) ) );
	if ( '' === $plain ) {
		return 1;
	}
	$words = preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY );
	$count = is_array( $words ) ? count( $words ) : 0;
	return max( 1, (int) ceil( $count / 220 ) );
}

/**
 * Extract structured section highlights or key takeaways from post_content, with optional anchor IDs.
 *
 * @param string $content Raw post content.
 * @param int    $limit   Maximum items to return.
 * @return array<int, array{id:string,html:string}>
 */
function cds_article_outline_entries( $content, $limit = 6 ) {
	if ( preg_match( '/<ol\b[^>]*\bcds-takeaways\b[^>]*>(.*?)<\/ol>/is', (string) $content, $list_match ) ) {
		if ( preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $list_match[1], $item_matches ) ) {
			$allowed = array(
				'strong' => array(),
				'em'     => array(),
				'code'   => array(),
			);
			$entries = array();
			foreach ( $item_matches[1] as $raw_item ) {
				$clean = trim( wp_kses( $raw_item, $allowed ) );
				if ( '' !== $clean ) {
					$entries[] = array(
						'id'   => '',
						'html' => $clean,
					);
				}
				if ( count( $entries ) >= $limit ) {
					break;
				}
			}
			if ( ! empty( $entries ) ) {
				return $entries;
			}
		}
	}

	if ( ! preg_match_all( '/<h2\b([^>]*)>(.*?)<\/h2>/is', (string) $content, $h2_matches, PREG_SET_ORDER ) ) {
		return array();
	}

	$raw_headings = array();
	$used_ids     = array();
	foreach ( $h2_matches as $match ) {
		$attrs = (string) $match[1];
		$inner = (string) $match[2];
		$text  = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' === $text ) {
			continue;
		}
		$id = '';
		if ( preg_match( '/\bid=(["\'])([^"\']+)\1/i', $attrs, $id_match ) ) {
			$id = sanitize_title( $id_match[2] );
		}
		if ( '' === $id ) {
			$base = 'h-' . sanitize_title( $text );
			$id   = $base;
			$idx  = 2;
			while ( isset( $used_ids[ $id ] ) ) {
				$id = $base . '-' . $idx;
				++$idx;
			}
		}
		$used_ids[ $id ] = true;

		if ( preg_match( '/^(conclusion|where this leaves us|final thought|a final thought|let.s make|want to be part)/i', $text ) ) {
			continue;
		}
		$raw_headings[] = array(
			'id'   => $id,
			'text' => $text,
		);
	}

	if ( empty( $raw_headings ) ) {
		return array();
	}

	$numbered = array_values(
		array_filter(
			$raw_headings,
			static function ( $item ) {
				return (bool) preg_match( '/^(?:reason\s+\d+|question\s+\d+|\d+\.)/i', $item['text'] );
			}
		)
	);
	$selected = count( $numbered ) >= 3 ? $numbered : $raw_headings;
	$selected = array_slice( $selected, 0, $limit );

	$entries = array();
	foreach ( $selected as $item ) {
		$clean = preg_replace( '/^\d+\.\s*/', '', $item['text'] );
		if ( preg_match( '/^((?:Reason|Question|Step)\s+\d+:)\s*(.+)$/i', (string) $clean, $m ) ) {
			$html = '<strong>' . esc_html( $m[1] ) . '</strong> ' . esc_html( $m[2] );
		} else {
			$html = esc_html( (string) $clean );
		}
		$entries[] = array(
			'id'   => $item['id'],
			'html' => $html,
		);
	}

	return $entries;
}

/**
 * Extract structured section highlights or key takeaways from post_content.
 *
 * @param string $content Raw post content.
 * @param int    $limit   Maximum items to return.
 * @return string[] Sanitized HTML list-item bodies.
 */
function cds_article_outline_items( $content, $limit = 5 ) {
	$entries = cds_article_outline_entries( $content, $limit );
	$items   = array();
	foreach ( $entries as $entry ) {
		$items[] = $entry['html'];
	}
	return $items;
}

/**
 * Ensure H2 headings inside single blog posts carry deterministic anchor IDs so the sticky
 * "In this article" rail links jump smoothly to each section.
 *
 * @param string $content Rendered post content.
 * @return string
 */
function cds_ensure_article_heading_ids( $content ) {
	if ( ! is_singular( array( 'post', 'page' ) ) || ! str_contains( (string) $content, '<h2' ) ) {
		return $content;
	}
	$used_ids = array();
	return (string) preg_replace_callback(
		'/<h2\b([^>]*)>(.*?)<\/h2>/is',
		static function ( $match ) use ( &$used_ids ) {
			$attrs = (string) $match[1];
			$inner = (string) $match[2];
			if ( preg_match( '/\bid=(["\'])([^"\']+)\1/i', $attrs, $id_match ) ) {
				$used_ids[ sanitize_title( $id_match[2] ) ] = true;
				return $match[0];
			}
			$text = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' === $text ) {
				return $match[0];
			}
			$base = 'h-' . sanitize_title( $text );
			$id   = $base;
			$idx  = 2;
			while ( isset( $used_ids[ $id ] ) ) {
				$id = $base . '-' . $idx;
				++$idx;
			}
			$used_ids[ $id ] = true;
			return '<h2 id="' . esc_attr( $id ) . '"' . $attrs . '>' . $inner . '</h2>';
		},
		(string) $content
	);
}
add_filter( 'the_content', 'cds_ensure_article_heading_ids', 12 );

/**
 * Clean one-paragraph excerpt for an article card.
 *
 * @param WP_Post $post Post object.
 * @return string
 */
function cds_article_clean_excerpt( $post, $fallback_words = 30 ) {
	$excerpt = trim( html_entity_decode( wp_strip_all_tags( (string) $post->post_excerpt ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( '' !== $excerpt ) {
		return $excerpt;
	}
	$text = trim( html_entity_decode( wp_strip_all_tags( (string) $post->post_content ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	return wp_trim_words( $text, max( 1, (int) $fallback_words ), '…' );
}

/**
 * Render the category filter bar + status count inside the `.wppt-articles-toolbar` core/group block.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Parsed block array.
 * @return string
 */
function cds_render_articles_toolbar_block( $block_content, $block ) {
	$class = (string) ( $block['attrs']['className'] ?? '' );
	if ( str_contains( $class, 'cds-brand-stripe' ) && ! str_contains( (string) $block_content, 'aria-hidden=' ) ) {
		return (string) preg_replace( '/^<div\b/', '<div aria-hidden="true"', (string) $block_content, 1 );
	}
	if ( ! str_contains( $class, 'wppt-articles-toolbar' ) ) {
		return $block_content;
	}

	$counts   = wp_count_posts( 'post' );
	$total    = isset( $counts->publish ) ? (int) $counts->publish : 0;
	$page_id  = (int) get_option( 'page_for_posts' );
	$all_url  = $page_id > 0 ? (string) get_permalink( $page_id ) : home_url( '/articles/' );
	$active   = is_category() ? sanitize_title( (string) get_queried_object()->slug ) : 'all';
	$cur_term = is_category() && get_queried_object() instanceof WP_Term ? get_queried_object() : null;

	$raw_terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
		)
	);
	$topics    = array();
	if ( is_array( $raw_terms ) ) {
		foreach ( $raw_terms as $term ) {
			if ( ! $term instanceof WP_Term || 'uncategorized' === $term->slug ) {
				continue;
			}
			$slug  = sanitize_title( $term->slug );
			$label = trim( html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$icon  = 'newspaper';
			$order = 30;
			if ( 'insights' === $slug ) {
				$icon  = 'chart';
				$order = 10;
			} elseif ( 'yay-or-nay' === $slug ) {
				$icon  = 'scale';
				$order = 20;
			}
			$url             = get_term_link( $term );
			$topics[ $slug ] = array(
				'slug'  => $slug,
				'label' => $label,
				'icon'  => $icon,
				'order' => $order,
				'count' => (int) $term->count,
				'url'   => ! is_wp_error( $url ) ? (string) $url : home_url( '/category/' . $slug . '/' ),
			);
		}
	}

	uasort(
		$topics,
		static function ( $a, $b ) {
			if ( $a['order'] !== $b['order'] ) {
				return $a['order'] <=> $b['order'];
			}
			return strcmp( $a['label'], $b['label'] );
		}
	);

	$all_active = 'all' === $active;
	$pills      = sprintf(
		'<a href="%1$s" class="wppt-filter-pill%2$s"%3$s>%4$s<span>All</span><span class="wppt-filter-pill__count">%5$d</span></a>',
		esc_url( $all_url ),
		$all_active ? ' is-active' : '',
		$all_active ? ' aria-current="page"' : '',
		cds_article_svg_icon( 'layers', 'wppt-filter-pill__icon' ),
		$total
	);

	foreach ( $topics as $topic ) {
		$is_cur = $topic['slug'] === $active;
		$pills .= sprintf(
			'<a href="%1$s" class="wppt-filter-pill%2$s"%3$s>%4$s<span>%5$s</span><span class="wppt-filter-pill__count">%6$d</span></a>',
			esc_url( $topic['url'] ),
			$is_cur ? ' is-active' : '',
			$is_cur ? ' aria-current="page"' : '',
			cds_article_svg_icon( $topic['icon'], 'wppt-filter-pill__icon' ),
			esc_html( $topic['label'] ),
			(int) $topic['count']
		);
	}

	if ( $cur_term instanceof WP_Term ) {
		$c            = (int) $cur_term->count;
		$status_label = sprintf(
			'%d %s in %s',
			$c,
			1 === $c ? 'article' : 'articles',
			html_entity_decode( $cur_term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' )
		);
	} else {
		$status_label = 1 === $total ? '1 article' : $total . ' articles';
	}

	return sprintf(
		'<div class="wp-block-group wppt-articles-toolbar"><nav class="wppt-articles-filters" aria-label="%1$s">%2$s</nav><p class="wppt-articles-status" role="status" aria-live="polite">%3$s</p></div>',
		esc_attr__( 'Filter articles by category', 'cds' ),
		$pills,
		esc_html( $status_label )
	);
}
add_filter( 'render_block_core/group', 'cds_render_articles_toolbar_block', 10, 2 );

/**
 * Decorate core/query, core/group, core/post-terms, core/post-date, core/post-excerpt,
 * and core/read-more blocks inside the Articles archive.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         Parsed block array.
 * @param WP_Block $instance      Block instance with context.
 * @return string
 */
function cds_decorate_articles_core_blocks( $block_content, $block, $instance ) {
	$name  = (string) ( $block['blockName'] ?? '' );
	$class = (string) ( $block['attrs']['className'] ?? '' );

	// Hide the Lead Spotlight query and "More articles" divider on page 2+ or category archives.
	if ( 'core/query' === $name && str_contains( $class, 'wppt-lead-query' ) ) {
		return cds_is_articles_lead_view() ? $block_content : '';
	}
	if ( 'core/group' === $name && str_contains( $class, 'wppt-articles-subhead' ) ) {
		if ( ! cds_is_articles_lead_view() ) {
			return '';
		}
		return '<div class="wp-block-group wppt-articles-subhead"><p class="wppt-articles-subhead__label">More articles</p><span class="wppt-articles-subhead__rule" aria-hidden="true"></span></div>';
	}

	$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return $block_content;
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
		return $block_content;
	}

	// Category badge in lead card or essay card.
	if ( 'core/post-terms' === $name && ( $block['attrs']['term'] ?? '' ) === 'category' ) {
		if ( str_contains( $class, 'wppt-card__lead-topic' ) ) {
			$topic = cds_article_topic_meta( $post_id );
			return sprintf(
				'<span class="wppt-card__lead-topic">%1$s<span>%2$s</span></span>',
				cds_article_svg_icon( $topic['icon'], 'wppt-meta-icon' ),
				esc_html( $topic['label'] )
			);
		}
		if ( str_contains( $class, 'wppt-cat-pill' ) ) {
			$topic      = cds_article_topic_meta( $post_id );
			$pill_class = trim( 'wppt-cat-pill ' . $topic['pill'] );
			return sprintf(
				'<span class="%1$s">%2$s</span>',
				esc_attr( $pill_class ),
				esc_html( $topic['label'] )
			);
		}
	}

	// Append reading time beside core/post-date inside lead or essay cards.
	if ( 'core/post-date' === $name && ( is_home() || is_category() ) ) {
		$minutes = cds_article_reading_minutes( $post->post_content );
		return $block_content . sprintf(
			'<span class="wppt-card__dot" aria-hidden="true">·</span><span class="wppt-card__readtime">%1$s<span>%2$d min read</span></span>',
			cds_article_svg_icon( 'clock', 'wppt-meta-icon' ),
			(int) $minutes
		);
	}

	// Clean core/post-excerpt inside lead or essay cards, and append the collapsible key sections preview.
	if ( 'core/post-excerpt' === $name && ( str_contains( $class, 'wppt-card__lead-excerpt' ) || str_contains( $class, 'wppt-card__essay-excerpt' ) ) ) {
		$excerpt = cds_article_clean_excerpt( $post );
		if ( str_contains( $class, 'wppt-card__lead-excerpt' ) ) {
			return '<div class="wp-block-post-excerpt wppt-card__lead-excerpt"><p class="wp-block-post-excerpt__excerpt">' . esc_html( $excerpt ) . '</p></div>';
		}

		$takeaways = cds_article_outline_items( $post->post_content, 4 );
		$peek_html = '';
		if ( ! empty( $takeaways ) ) {
			$peek_li = '';
			foreach ( $takeaways as $point ) {
				$peek_li .= '<li>' . $point . '</li>';
			}
			$peek_count = count( $takeaways );
			$peek_label = sprintf(
				/* translators: %d: number of article sections */
				_n( 'Preview %d key section', 'Preview %d key sections', $peek_count, 'cds' ),
				$peek_count
			);
			$peek_html = sprintf(
				'<details class="wppt-card__peek"><summary class="wppt-card__peek-summary"><span class="wppt-card__peek-label">%1$s</span></summary><div class="wppt-card__peek-panel"><ol class="wppt-keytakeaways">%2$s</ol></div></details>',
				esc_html( $peek_label ),
				$peek_li
			);
		}

		return '<div class="wp-block-post-excerpt wppt-card__essay-excerpt"><p class="wp-block-post-excerpt__excerpt">' . esc_html( $excerpt ) . '</p></div>' . $peek_html;
	}

	// Decorate core/read-more buttons in lead and essay cards.
	if ( 'core/read-more' === $name ) {
		$url   = get_permalink( $post );
		$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( str_contains( $class, 'wppt-card__lead-cta' ) ) {
			return sprintf(
				'<a class="wp-block-read-more wppt-card__lead-cta" href="%1$s"><span>Read the article</span>%2$s</a>',
				esc_url( $url ),
				cds_article_svg_icon( 'arrow-right', 'wppt-btn-icon' )
			);
		}
		if ( str_contains( $class, 'wppt-card__essay-go' ) ) {
			return sprintf(
				'<a class="wp-block-read-more wppt-card__essay-go" href="%1$s" aria-label="%2$s">%3$s</a>',
				esc_url( $url ),
				esc_attr( 'Read ' . $title ),
				cds_article_svg_icon( 'arrow-right', 'wppt-card__go-icon' )
			);
		}
	}

	// Inject the "In this article" aside into the Lead Spotlight card.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-card--lead' ) ) {
		$takeaways = cds_article_outline_items( $post->post_content, 5 );
		if ( empty( $takeaways ) ) {
			return $block_content;
		}
		$li_markup = '';
		foreach ( $takeaways as $point ) {
			$li_markup .= '<li>' . $point . '</li>';
		}
		$aside = sprintf(
			'<aside class="wppt-card__lead-aside" aria-label="%1$s"><p class="wppt-card__lead-kicker">%2$s<span>%1$s</span></p><ol class="wppt-keytakeaways">%3$s</ol></aside>',
			esc_html__( 'In this article', 'cds' ),
			cds_article_svg_icon( 'sparkles', 'wppt-meta-icon' ),
			$li_markup
		);
		$block_content = preg_replace(
			'/class="([^"]*wppt-card--lead[^"]*)"/',
			'class="$1 has-takeaways"',
			$block_content,
			1
		);
		return (string) preg_replace( '/<\/article>\s*$/', $aside . '</article>', $block_content, 1 );
	}

	// Prepend the category/subject icon tile inside `.wppt-card__essay-row`.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-card__essay-row' ) ) {
		$topic     = cds_article_topic_meta( $post_id );
		$card_icon = cds_article_card_icon( $post, $topic['icon'] );
		$tile      = sprintf(
			'<span class="wppt-card__topic-tile wppt-card__topic-tile--%1$s" aria-hidden="true">%2$s</span>',
			esc_attr( $topic['tone'] ),
			cds_article_svg_icon( $card_icon, 'wppt-card__topic-svg' )
		);
		return (string) preg_replace(
			'/(<div[^>]*class="[^"]*wppt-card__essay-row[^"]*"[^>]*>)/',
			'$1' . $tile,
			$block_content,
			1
		);
	}

	return $block_content;
}
add_filter( 'render_block', 'cds_decorate_articles_core_blocks', 10, 3 );

/**
 * @param int $post_id Post ID.
 * @return bool
 */
function cds_post_uses_featured_hero( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id < 1 ) {
		return false;
	}
	if ( ! get_post_thumbnail_id( $post_id ) ) {
		return false;
	}
	return (bool) get_post_meta( $post_id, 'cds_hero_featured', true );
}

/**
 * Sidebar checkbox under Featured image: use that photo as the hero wash.
 */
function cds_hero_featured_meta_box() {
	add_meta_box(
		'cds-hero-featured',
		'Hero background',
		'cds_hero_featured_meta_box_html',
		'post',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'cds_hero_featured_meta_box' );

/**
 * @param WP_Post $post Post.
 */
function cds_hero_featured_meta_box_html( $post ) {
	wp_nonce_field( 'cds_hero_featured', 'cds_hero_featured_nonce' );
	$on = (bool) get_post_meta( $post->ID, 'cds_hero_featured', true );
	echo '<p>';
	echo '<label><input type="checkbox" name="cds_hero_featured" value="1"' . checked( $on, true, false ) . '> Use the featured image as the hero background</label>';
	echo '</p>';
	echo '<p class="description">Off is a paper wash. On needs a featured image.</p>';
}

/**
 * @param int $post_id Post ID.
 */
function cds_hero_featured_save( $post_id ) {
	if ( ! isset( $_POST['cds_hero_featured_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cds_hero_featured_nonce'] ) ), 'cds_hero_featured' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$on = ! empty( $_POST['cds_hero_featured'] );
	update_post_meta( $post_id, 'cds_hero_featured', $on );
}
add_action( 'save_post_post', 'cds_hero_featured_save' );

/**
 * When the setting is on, paint the featured image on the article hero.
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Parsed block.
 * @return string
 */
function cds_article_hero_featured_background( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/group' ) {
		return $content;
	}
	$class = $block['attrs']['className'] ?? '';
	if ( ! str_contains( $class, 'cds-article-hero' ) ) {
		return $content;
	}
	if ( ! is_singular( 'post' ) ) {
		return $content;
	}
	$post_id = get_the_ID();
	if ( ! cds_post_uses_featured_hero( $post_id ) ) {
		return $content;
	}
	$url = get_the_post_thumbnail_url( $post_id, 'full' );
	if ( ! $url ) {
		return $content;
	}
	$content = preg_replace(
		'/class="([^"]*cds-article-hero[^"]*)"/',
		'class="$1 has-cds-featured-hero"',
		$content,
		1
	);
	$var = '--cds-hero-image:url(' . esc_url( $url ) . ')';
	if ( preg_match( '/<div[^>]*cds-article-hero[^>]*style="/', $content ) ) {
		$content = preg_replace(
			'/(<div[^>]*cds-article-hero[^>]*style=")/',
			'$1' . $var . ';',
			$content,
			1
		);
	}
	return $content;
}
add_filter( 'render_block', 'cds_article_hero_featured_background', 10, 2 );

/**
 * Decorate single blog post blocks (`templates/single.html` & `parts/sidebar-post.html`) with
 * WP Product Talk article personality: top category + back-link bar, reading-time byline,
 * offset gold-framed cover graphic, dynamic sticky "In this article" + Written-by rail,
 * article footer prev/next switcher, and "More from the blog" 3-up grid.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         Parsed block array.
 * @param WP_Block $instance      Block instance with context.
 * @return string
 */
function cds_decorate_single_article_blocks( $block_content, $block, $instance ) {
	if ( ! is_singular( 'post' ) ) {
		return $block_content;
	}

	$name    = (string) ( $block['blockName'] ?? '' );
	$class   = (string) ( $block['attrs']['className'] ?? '' );
	$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		$post_id = (int) get_queried_object_id();
	}
	$post = $post_id > 0 ? get_post( $post_id ) : null;
	if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
		return $block_content;
	}

	$page_id = (int) get_option( 'page_for_posts' );
	$all_url = $page_id > 0 ? (string) get_permalink( $page_id ) : home_url( '/articles/' );

	// 1. Top nav row above H1 inside `.wppt-article-hero__copy` (`core/post-terms`): All Articles back link + Category pill.
	if ( 'core/post-terms' === $name && ( $block['attrs']['term'] ?? '' ) === 'category' && '' === $class ) {
		$topic    = cds_article_topic_meta( $post_id );
		$terms    = get_the_category( $post_id );
		$cat_url  = ( is_array( $terms ) && ! empty( $terms[0] ) && $terms[0] instanceof WP_Term && ! is_wp_error( get_term_link( $terms[0] ) ) )
			? (string) get_term_link( $terms[0] )
			: home_url( '/category/' . $topic['slug'] . '/' );
		$pill_cls = trim( 'wppt-cat-pill wppt-article-hero__cat ' . $topic['pill'] );

		return sprintf(
			'<div class="taxonomy-category wp-block-post-terms wppt-article-hero__top"><p class="wppt-article-hero__back"><a href="%1$s">%2$s<span>All Articles</span></a></p><span class="wppt-article-hero__sep" aria-hidden="true"></span><a class="%3$s" href="%4$s">%5$s<span>%6$s</span></a></div>',
			esc_url( $all_url ),
			cds_article_svg_icon( 'arrow-left', 'wppt-meta-icon' ),
			esc_attr( $pill_cls ),
			esc_url( $cat_url ),
			cds_article_svg_icon( $topic['icon'], 'wppt-meta-icon' ),
			esc_html( $topic['label'] )
		);
	}

	// 2. Append reading time + calendar icon to `core/post-date` inside `.cds-byline`.
	if ( 'core/post-date' === $name && '' === $class ) {
		$minutes = cds_article_reading_minutes( $post->post_content );
		$date    = get_the_date( 'M j, Y', $post );
		return sprintf(
			'<span class="wppt-article-hero__dot" aria-hidden="true">·</span><div class="wp-block-post-date wppt-article-hero__date">%1$s<time datetime="%2$s">%3$s</time></div><span class="wppt-article-hero__dot" aria-hidden="true">·</span><span class="wppt-article-hero__readtime">%4$s<span>%5$d min read</span></span>',
			cds_article_svg_icon( 'calendar', 'wppt-meta-icon' ),
			esc_attr( (string) get_the_date( 'c', $post ) ),
			esc_html( (string) $date ),
			cds_article_svg_icon( 'clock', 'wppt-meta-icon' ),
			(int) $minutes
		) . wppt_article_comment_indicator( $post );
	}

	// 3. Clean `core/post-excerpt` inside the hero so posts without a manual excerpt get a crisp summary.
	if ( 'core/post-excerpt' === $name && str_contains( $class, 'cds-lede' ) ) {
		$excerpt = cds_article_clean_excerpt( $post );
		if ( '' === $excerpt ) {
			return '';
		}
		return '<div class="wp-block-post-excerpt cds-lede wppt-article-hero__lede"><p class="wp-block-post-excerpt__excerpt">' . esc_html( $excerpt ) . '</p></div>';
	}

	// 4. Right-hand featured artwork frame inside `.wppt-article-hero__media`.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-article-hero__media' ) ) {
		$thumb_id  = (int) get_post_thumbnail_id( $post_id );
		// Prefer the master file. `large` (1024w) softens 2× OG masters.
		$thumb_src = $thumb_id > 0 ? wp_get_attachment_image_src( $thumb_id, 'full' ) : false;
		$thumb_url = is_array( $thumb_src ) && ! empty( $thumb_src[0] ) ? (string) $thumb_src[0] : '';
		if ( '' === $thumb_url ) {
			return '';
		}
		$thumb_alt = $thumb_id > 0 ? trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ) : '';
		if ( '' === $thumb_alt ) {
			$thumb_alt = html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		$dim_attrs = '';
		if ( ! empty( $thumb_src[1] ) && ! empty( $thumb_src[2] ) ) {
			$dim_attrs = sprintf( ' width="%d" height="%d"', (int) $thumb_src[1], (int) $thumb_src[2] );
		}
		return sprintf(
			'<div class="wp-block-group wppt-article-hero__media"><figure class="wppt-article-hero__art"><img src="%1$s" alt="%2$s"%3$s loading="eager" fetchpriority="high" /></figure></div>',
			esc_url( $thumb_url ),
			esc_attr( $thumb_alt ),
			$dim_attrs
		);
	}

	// 5. Add `.has-media` modifier on `.wppt-article-hero__shell` when the post has a featured image.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-article-hero__shell' ) ) {
		if ( has_post_thumbnail( $post_id ) ) {
			$block_content = preg_replace(
				'/class="([^"]*wppt-article-hero__shell[^"]*)"/',
				'class="$1 has-media"',
				$block_content,
				1
			);
		}
		return (string) $block_content;
	}

	// 6. Sticky complementary rail (`parts/sidebar-post.html` -> `.wppt-article-rail`).
	if ( 'core/group' === $name && str_contains( $class, 'wppt-article-rail' ) ) {
		$entries = cds_article_outline_entries( $post->post_content, 6 );
		$author  = cds_article_author_info( $post );
		$topic   = cds_article_topic_meta( $post_id );

		$outline_card = '';
		if ( ! empty( $entries ) ) {
			$li_html = '';
			foreach ( $entries as $entry ) {
				if ( '' !== $entry['id'] ) {
					$li_html .= sprintf(
						'<li><a class="wppt-article-rail__toc-link" href="#%1$s">%2$s</a></li>',
						esc_attr( $entry['id'] ),
						$entry['html']
					);
				} else {
					$li_html .= '<li><span>' . $entry['html'] . '</span></li>';
				}
			}
			$outline_card = sprintf(
				'<section class="wppt-article-rail__card wppt-article-rail__toc" aria-label="%1$s"><div class="wppt-article-rail__head"><span class="wppt-article-rail__badge" aria-hidden="true">%2$s</span><div class="wppt-article-rail__titles"><p class="wppt-article-rail__kicker">Quick Jump</p><h2 class="wp-block-heading wppt-article-rail__title">%1$s</h2></div></div><ol class="wppt-keytakeaways wppt-article-rail__list">%3$s</ol></section>',
				esc_html__( 'In this article', 'cds' ),
				cds_article_svg_icon( 'sparkles', '' ),
				$li_html
			);
		} else {
			$excerpt      = cds_article_clean_excerpt( $post );
			$outline_card = sprintf(
				'<section class="wppt-article-rail__card wppt-article-rail__toc" aria-label="%1$s"><div class="wppt-article-rail__head"><span class="wppt-article-rail__badge" aria-hidden="true">%2$s</span><div class="wppt-article-rail__titles"><p class="wppt-article-rail__kicker">%3$s</p><h2 class="wp-block-heading wppt-article-rail__title">%1$s</h2></div></div><p class="wppt-article-rail__summary">%4$s</p></section>',
				esc_html__( 'Key takeaway', 'cds' ),
				cds_article_svg_icon( $topic['icon'], '' ),
				esc_html( $topic['label'] ),
				esc_html( $excerpt )
			);
		}

		$author_card = sprintf(
			'<section class="wp-block-group cds-host-bio cds-host-bio--guest wppt-article-rail__author" aria-label="%1$s"><figure class="wp-block-image size-full wppt-article-rail__avatar"><img src="%2$s" alt="%3$s" width="76" height="76" /></figure><div class="wp-block-group cds-host-bio__body"><p class="cds-meta cds-host-bio__role cds-host-bio__role--guest">%4$s</p><h3 class="wp-block-heading">%3$s</h3><p>%5$s</p><p class="cds-host-bio__link"><a href="%6$s">See %7$s&#8217;s episodes</a></p></div></section>',
			esc_attr( 'About ' . $author['name'] ),
			esc_url( $author['photo'] ),
			esc_html( $author['name'] ),
			esc_html( $author['role'] ),
			esc_html( $author['bio'] ),
			esc_url( $author['episodes_url'] ),
			esc_html( $author['first_name'] )
		);

		return '<div class="wp-block-group is-style-cds-panel wppt-article-rail">' . $outline_card . $author_card . '</div>';
	}

	// 7. Article footer prev/next navigation card inside `.wppt-article__foot`.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-article__foot' ) ) {
		$prev_post = get_previous_post();
		$next_post = get_next_post();

		$nav_cards = '';
		if ( $prev_post instanceof WP_Post ) {
			$prev_topic = cds_article_topic_meta( (int) $prev_post->ID );
			$nav_cards .= sprintf(
				'<a class="wppt-article-nav__card wppt-article-nav__card--prev" href="%1$s"><span class="wppt-article-nav__dir">%2$s<span>Previous article</span></span><span class="wppt-article-nav__title">%3$s</span><span class="wppt-article-nav__cat">%4$s</span></a>',
				esc_url( (string) get_permalink( $prev_post ) ),
				cds_article_svg_icon( 'arrow-left', 'wppt-meta-icon' ),
				esc_html( html_entity_decode( get_the_title( $prev_post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ),
				esc_html( $prev_topic['label'] )
			);
		}
		if ( $next_post instanceof WP_Post ) {
			$next_topic = cds_article_topic_meta( (int) $next_post->ID );
			$nav_cards .= sprintf(
				'<a class="wppt-article-nav__card wppt-article-nav__card--next" href="%1$s"><span class="wppt-article-nav__dir"><span>Next article</span>%2$s</span><span class="wppt-article-nav__title">%3$s</span><span class="wppt-article-nav__cat">%4$s</span></a>',
				esc_url( (string) get_permalink( $next_post ) ),
				cds_article_svg_icon( 'arrow-right', 'wppt-meta-icon' ),
				esc_html( html_entity_decode( get_the_title( $next_post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ),
				esc_html( $next_topic['label'] )
			);
		}

		if ( '' === $nav_cards ) {
			return '';
		}

		return '<nav class="wp-block-group wppt-article__foot wppt-article-nav" aria-label="Article navigation">' . $nav_cards . '</nav>';
	}

	// 8. "More from the blog" 3-up related articles section inside `.wppt-article-more`.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-article-more' ) ) {
		$more_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'post__not_in'   => array( $post_id ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		if ( empty( $more_posts ) ) {
			return '';
		}

		$cards_html = '';
		foreach ( $more_posts as $rel_post ) {
			if ( ! $rel_post instanceof WP_Post ) {
				continue;
			}
			$rel_id      = (int) $rel_post->ID;
			$rel_url     = (string) get_permalink( $rel_post );
			$rel_title   = html_entity_decode( get_the_title( $rel_post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$rel_topic   = cds_article_topic_meta( $rel_id );
			$rel_icon    = cds_article_card_icon( $rel_post, $rel_topic['icon'] );
			$rel_author  = cds_article_author_info( $rel_post );
			$rel_date    = get_the_date( 'M j, Y', $rel_post );
			$rel_mins    = cds_article_reading_minutes( $rel_post->post_content );
			$rel_excerpt = cds_article_clean_excerpt( $rel_post, 22 );

			$cards_html .= sprintf(
				'<article class="wppt-article-more__card"><div class="wppt-article-more__head"><span class="wppt-card__topic-tile wppt-card__topic-tile--%1$s" aria-hidden="true">%2$s</span><h3 class="wppt-article-more__card-title"><a href="%3$s">%4$s</a></h3></div><div class="wppt-article-more__meta"><img class="wppt-card__author-avatar" src="%5$s" alt="" width="22" height="22" /><span class="wppt-article-more__author">%6$s</span><span aria-hidden="true">·</span><span>%7$s</span><span aria-hidden="true">·</span><span>%8$d min read</span></div><p class="wppt-article-more__excerpt">%9$s</p><a class="wppt-article-more__cta" href="%3$s"><span>Read article</span>%10$s</a></article>',
				esc_attr( $rel_topic['tone'] ),
				cds_article_svg_icon( $rel_icon, 'wppt-card__topic-svg' ),
				esc_url( $rel_url ),
				esc_html( $rel_title ),
				esc_url( $rel_author['photo'] ),
				esc_html( $rel_author['name'] ),
				esc_html( (string) $rel_date ),
				(int) $rel_mins,
				esc_html( $rel_excerpt ),
				cds_article_svg_icon( 'arrow-right', 'wppt-btn-icon' )
			);
		}

		return sprintf(
			'<div class="wp-block-group alignfull wppt-article-more has-primary-soft-background-color has-background" style="padding-top:var(--wp--preset--spacing--space-7);padding-right:var(--wp--preset--spacing--space-5);padding-bottom:var(--wp--preset--spacing--space-7);padding-left:var(--wp--preset--spacing--space-5)"><div class="wppt-article-more__inner"><div class="cds-section-head wppt-latest__head"><div class="wppt-latest__heading-group"><p class="wppt-latest__eyebrow wppt-articles-hero__eyebrow">Keep reading</p><h2 class="wp-block-heading">More from the Blog</h2></div></div><div class="wppt-article-more__grid">%1$s</div><div class="cds-callout-bar wppt-recent__more"><div class="wppt-recent__more-copy"><p class="wppt-recent__more-title">Want all the breakdowns?</p><p class="wppt-recent__more-sub">Browse all original survey reports, product teardown essays, and Yay or Nay debates.</p></div><div class="wp-block-buttons"><div class="wp-block-button is-style-cds-accent"><a class="wp-block-button__link wp-element-button" href="%2$s">Explore all articles</a></div></div></div></div></div>',
			$cards_html,
			esc_url( $all_url )
		);
	}

	return $block_content;
}
add_filter( 'render_block', 'cds_decorate_single_article_blocks', 11, 3 );
