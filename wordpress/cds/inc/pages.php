<?php
/**
 * Interior page decorator, specimen pages, Gravity Forms fallback, and KSES allowlist.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True when rendering one of the design-system specimen pages used by the kit's automated e2e walk.
 *
 * @param WP_Post|null $post Post object.
 * @return bool
 */
function cds_is_kit_specimen_page( $post ) {
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return false;
	}
	$specimens = array(
		'cds-blank',
		'color',
		'type',
		'layout',
		'pieces',
		'start',
		'kit-parts',
		'cds-layout',
		'cds-catalog',
	);
	return in_array( $post->post_name, $specimens, true );
}

/**
 * Extract all H2 section headings (including FAQ and Conclusion) for a default page's
 * sticky "On this page" Quick Jump rail.
 *
 * @param string $content Raw post content.
 * @param int    $limit   Maximum headings to return.
 * @return array<int, array{id:string,html:string}>
 */
function cds_page_outline_entries( $content, $limit = 8 ) {
	if ( ! preg_match_all( '/<h2\b([^>]*)>(.*?)<\/h2>/is', (string) $content, $h2_matches, PREG_SET_ORDER ) ) {
		return array();
	}

	$entries  = array();
	$used_ids = array();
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
		$entries[]       = array(
			'id'   => $id,
			'html' => esc_html( $text ),
		);
		if ( count( $entries ) >= $limit ) {
			break;
		}
	}

	return $entries;
}

/**
 * Extract an opening lede paragraph for a default page's hero stage.
 * When a page has H2 sections and begins with an introductory paragraph before the first H2,
 * hoist that paragraph into the hero lede and flag it to be removed from the body sheet.
 *
 * @param WP_Post $post Page post object.
 * @return array{lede:string,strip_first_p:bool}
 */
function cds_page_extract_opening_lede( $post ) {
	$manual = trim( html_entity_decode( wp_strip_all_tags( (string) $post->post_excerpt ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( '' !== $manual ) {
		return array(
			'lede'          => $manual,
			'strip_first_p' => false,
		);
	}

	if ( cds_is_kit_specimen_page( $post ) ) {
		return array(
			'lede'          => '',
			'strip_first_p' => false,
		);
	}

	$raw = (string) $post->post_content;
	if ( ! str_contains( $raw, '<h2' ) ) {
		return array(
			'lede'          => '',
			'strip_first_p' => false,
		);
	}

	$parts     = preg_split( '/<h2\b/i', $raw, 2 );
	$before_h2 = isset( $parts[0] ) ? $parts[0] : '';
	if ( preg_match( '/^\s*(?:<!--\s*wp:paragraph(?:\s+\{.*?\})?\s*-->\s*)?<p\b[^>]*>(.*?)<\/p>/is', $before_h2, $m ) ) {
		$plain = trim( html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' !== $plain ) {
			return array(
				'lede'          => $plain,
				'strip_first_p' => true,
			);
		}
	}

	return array(
		'lede'          => '',
		'strip_first_p' => false,
	);
}

/**
 * Resolve contextual eyebrow badge icon and label for a default page hero.
 *
 * @param WP_Post $post Page post object.
 * @return array{icon:string,label:string}
 */
function cds_page_hero_meta( $post ) {
	$slug = sanitize_title( (string) $post->post_name );
	switch ( $slug ) {
		case 'about':
			return array(
				'icon'  => 'microphone',
				'label' => 'Inside the Show',
			);
		case 'editorial-policy':
		case 'editorial-policies':
			return array(
				'icon'  => 'book-open',
				'label' => 'Editorial Standards',
			);
		case 'be-a-guest':
			return array(
				'icon'  => 'sparkles',
				'label' => 'Join the Show',
			);
		case 'reviews':
			return array(
				'icon'  => 'sparkles',
				'label' => 'Listener Proof',
			);
		case 'contact':
			return array(
				'icon'  => 'newspaper',
				'label' => 'Get in Touch',
			);
		case 'subscribe':
			return array(
				'icon'  => 'headphones',
				'label' => 'Subscribe & Follow',
			);
		case 'privacy':
		case 'terms':
			return array(
				'icon'  => 'book-open',
				'label' => 'Policies & Terms',
			);
		default:
			return array(
				'icon'  => 'microphone',
				'label' => 'WP Product Talk',
			);
	}
}

/**
 * Enhance default page content out of the box:
 * - Removes the hoisted opening paragraph so it is not repeated above the first H2.
 * - Upgrades co-host and emeritus bullet lists into visual person cards with portraits.
 * - Upgrades podcast distribution bullet lists into icon-paired platform cards.
 * - Cleans and formats Yoast FAQ blocks (`.wp-block-yoast-faq-block`) with topic pills.
 *
 * @param string $content Rendered HTML content.
 * @return string
 */
function cds_decorate_page_content( $content ) {
	if ( ! is_page() || is_front_page() || is_page( 'sponsor' ) ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post instanceof WP_Post || cds_is_kit_specimen_page( $post ) ) {
		return $content;
	}

	$lede_info = cds_page_extract_opening_lede( $post );
	if ( ! empty( $lede_info['strip_first_p'] ) ) {
		$content = (string) preg_replace( '/^\s*<p\b[^>]*>.*?<\/p>\s*/is', '', (string) $content, 1 );
	}

	// Remove trailing empty paragraphs (`<p></p>`).
	$content = (string) preg_replace( '/<p>\s*<\/p>\s*$/is', '', $content );

	$people_uri = trailingslashit( get_theme_file_uri( 'assets/people' ) );
	$platforms  = trailingslashit( get_theme_file_uri( 'assets/home/platforms' ) );

	// Upgrade `<ul>` lists that either list co-hosts or list podcast distribution platforms.
	$content = (string) preg_replace_callback(
		'/<ul\b([^>]*)>(.*?)<\/ul>/is',
		static function ( $ul_match ) use ( $people_uri, $platforms ) {
			$ul_attrs = (string) $ul_match[1];
			$ul_inner = (string) $ul_match[2];

			// 1. Co-host / Emeritus list detection.
			if ( preg_match( '/<li\b[^>]*>\s*<strong>(?:Matt Cromwell|Katie Keith|Zack Katz|Ian Misner|Kim Coleman|Amber Hinds)<\/strong>/i', $ul_inner ) ) {
				$new_inner = preg_replace_callback(
					'/<li\b([^>]*)>(.*?)<\/li>/is',
					static function ( $li_match ) use ( $people_uri ) {
						$body = trim( (string) $li_match[2] );
						if ( ! preg_match( '/^<strong>([^<]+)<\/strong>\s*,?\s*(.*)$/is', $body, $pm ) ) {
							return $li_match[0];
						}
						$person_name = trim( $pm[1] );
						$rest        = trim( $pm[2] );
						$lower       = strtolower( $person_name );

						$photo    = '';
						$initials = 'WP';
						$role     = 'Co-Host';
						if ( str_contains( $lower, 'matt' ) ) {
							$photo = $people_uri . 'matt-cromwell.png';
						} elseif ( str_contains( $lower, 'katie' ) ) {
							$photo = $people_uri . 'katie-keith.png';
						} elseif ( str_contains( $lower, 'zack' ) ) {
							$photo = $people_uri . 'zack-katz.png';
						} elseif ( str_contains( $lower, 'ian' ) ) {
							$photo = $people_uri . 'ian-misner.png';
						} elseif ( str_contains( $lower, 'amber' ) ) {
							$photo = $people_uri . 'amber-hinds.png';
							$role  = 'Co-Host Emeritus';
						} elseif ( str_contains( $lower, 'kim' ) ) {
							$initials = 'KC';
							$role     = 'Co-Host Emeritus';
						}

						// Extract trailing "Find all his/her episodes here" link if present.
						$ep_link_html = '';
						if ( preg_match( '/<a\b[^>]*href=(["\'])([^"\']+)\1[^>]*>\s*Find all (?:his|her|their) episodes here\s*<\/a>\s*\.?\s*$/is', $rest, $lm ) ) {
							$rest   = trim( substr( $rest, 0, (int) strpos( $rest, $lm[0] ) ) );
							$ep_url = $lm[2];
							if ( str_contains( $ep_url, 'kim-coleman' ) || str_contains( $ep_url, 'amber-hinds' ) ) {
								$ep_url = home_url( '/episodes/' );
							}
							$first_name   = explode( ' ', $person_name )[0] ?? $person_name;
							$ep_link_html = sprintf(
								'<a class="wppt-page-person__ep-link" href="%1$s"><span>See %2$s&#8217;s episodes</span>%3$s</a>',
								esc_url( $ep_url ),
								esc_html( $first_name ),
								cds_article_svg_icon( 'arrow-right', 'wppt-meta-icon' )
							);
						}

						// Capitalize leading "is " or role phrase cleanly.
						$rest = preg_replace( '/^is\s+/i', '', $rest );
						if ( '' !== $rest ) {
							$rest = strtoupper( substr( $rest, 0, 1 ) ) . substr( $rest, 1 );
						}

						$avatar_html = '' !== $photo
							? sprintf( '<span class="wppt-page-person__avatar"><img src="%1$s" alt="%2$s" width="64" height="64" /></span>', esc_url( $photo ), esc_attr( $person_name ) )
							: sprintf( '<span class="wppt-page-person__avatar wppt-page-person__avatar--initials" aria-hidden="true"><span>%1$s</span></span>', esc_html( $initials ) );

						$role_cls = 'Co-Host Emeritus' === $role ? 'wppt-page-person__role is-emeritus' : 'wppt-page-person__role';

						return sprintf(
							'<li class="wppt-page-person">%1$s<div class="wppt-page-person__body"><div class="wppt-page-person__head"><strong class="wppt-page-person__name">%2$s</strong><span class="%3$s">%4$s</span></div><p class="wppt-page-person__bio">%5$s</p>%6$s</div></li>',
							$avatar_html,
							esc_html( $person_name ),
							esc_attr( $role_cls ),
							esc_html( $role ),
							$rest,
							$ep_link_html
						);
					},
					$ul_inner
				);

				return '<ul class="wp-block-list wppt-page-people-list">' . $new_inner . '</ul>';
			}

			// 2. Podcast distribution platform list detection.
			if (
				str_contains( $ul_inner, 'podcasts.apple.com' ) &&
				str_contains( $ul_inner, 'spotify.com' )
			) {
				$new_inner = preg_replace_callback(
					'/<li\b[^>]*>\s*<a\b[^>]*href=(["\'])([^"\']+)\1[^>]*>(.*?)<\/a>\s*<\/li>/is',
					static function ( $li_match ) use ( $platforms ) {
						$href  = trim( (string) $li_match[2] );
						$label = trim( wp_strip_all_tags( (string) $li_match[3] ) );
						$lower = strtolower( $href . ' ' . $label );

						$icon = 'rss-color.svg';
						$sub  = 'Audio RSS feed';
						if ( str_contains( $lower, 'apple' ) ) {
							$icon = 'apple-color.png';
							$sub  = 'Listen on Apple Podcasts';
						} elseif ( str_contains( $lower, 'spotify' ) ) {
							$icon = 'spotify-color.png';
							$sub  = 'Stream on Spotify';
						} elseif ( str_contains( $lower, 'pca.st' ) || str_contains( $lower, 'pocket' ) ) {
							$icon  = 'pocket-casts-color.svg';
							$label = 'Pocket Casts';
							$sub   = 'Subscribe in Pocket Casts';
						} elseif ( str_contains( $lower, 'podchaser' ) ) {
							$icon = 'podchaser-color.svg';
							$sub  = 'Follow & review on Podchaser';
						} elseif ( str_contains( $lower, 'feed' ) || str_contains( $lower, 'rss' ) ) {
							$icon  = 'rss-color.svg';
							$label = 'Podcast RSS Feed';
							$sub   = 'Direct XML feed for any player';
						}

						return sprintf(
							'<li class="wppt-page-platform-item"><a class="wppt-page-platform-card" href="%1$s"><span class="wppt-episodes-hero__platform-icon" aria-hidden="true"><img src="%2$s" alt="" width="20" height="20" /></span><span class="wppt-page-platform-card__copy"><strong class="wppt-page-platform-card__title">%3$s</strong><span class="wppt-page-platform-card__sub">%4$s</span></span>%5$s</a></li>',
							esc_url( $href ),
							esc_url( $platforms . $icon ),
							esc_html( $label ),
							esc_html( $sub ),
							cds_article_svg_icon( 'arrow-right', 'wppt-episodes-hero__platform-arrow' )
						);
					},
					$ul_inner
				);

				return '<ul class="wp-block-list wppt-page-platforms-list">' . $new_inner . '</ul>';
			}

			return '<ul' . $ul_attrs . '>' . $ul_inner . '</ul>';
		},
		$content
	);

	// 3. Clean up Yoast FAQ block markup (`.wp-block-yoast-faq-block`) if present.
	if ( str_contains( $content, 'wp-block-yoast-faq-block' ) ) {
		// Fix inverted href/label typo on the Accessibility topic link.
		$content = str_replace(
			'<a href="Accessibility">https://wpproducttalk.com/topic/accessibility/</a>',
			'<a href="https://wpproducttalk.com/topic/accessibility/">Accessibility</a>',
			$content
		);

		// Convert <br/>-separated topic links inside FAQ answers into a clean pill row.
		$content = (string) preg_replace_callback(
			'/(<p class="schema-faq-answer">[^<]*?)(?:<br\s*\/?>\s*<a\b[^>]*>.*?<\/a>\s*){3,}(<\/p>)/is',
			static function ( $ans_match ) {
				$full = $ans_match[0];
				if ( ! preg_match_all( '/<a\b[^>]*href=(["\'])([^"\']+)\1[^>]*>(.*?)<\/a>/is', $full, $links, PREG_SET_ORDER ) ) {
					return $full;
				}
				$pills = '';
				foreach ( $links as $lnk ) {
					$pills .= sprintf(
						'<a class="wppt-ep-topic-pill" href="%1$s">%2$s</a>',
						esc_url( $lnk[2] ),
						esc_html( trim( wp_strip_all_tags( $lnk[3] ) ) )
					);
				}
				$intro = preg_replace( '/<br\s*\/?>.*$/is', '', $full );
				$intro = preg_replace( '/^<p class="schema-faq-answer">/i', '', (string) $intro );
				return '<div class="schema-faq-answer"><p>' . trim( (string) $intro ) . '</p><div class="wppt-page-faq__topics">' . $pills . '</div></div>';
			},
			$content
		);
	}

	return $content;
}
add_filter( 'the_content', 'cds_decorate_page_content', 14 );

/**
 * Decorate blocks inside the default page template (`templates/page.html`):
 * - `.wppt-page-hero__top`: Eyebrow pill + section count pill.
 * - `.wppt-page-hero__lede-slot`: Hoisted opening lede paragraph.
 * - `aside.wppt-page-rail`: Sticky "On this page" Quick Jump TOC card + "Hosted by Founders" card.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         Parsed block array.
 * @param WP_Block $instance      Block instance with context.
 * @return string
 */
function cds_decorate_default_page_blocks( $block_content, $block, $instance ) {
	if ( ! is_page() || is_front_page() ) {
		return $block_content;
	}

	$name    = (string) ( $block['blockName'] ?? '' );
	$class   = (string) ( $block['attrs']['className'] ?? '' );
	$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		$post_id = (int) get_queried_object_id();
	}
	$post = $post_id > 0 ? get_post( $post_id ) : null;
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return $block_content;
	}

	// Keep kit specimen pages (`cds-blank`, `layout`, `pieces`, etc.) unpadded for automated probe tests.
	if ( cds_is_kit_specimen_page( $post ) ) {
		if ( 'core/group' === $name && ( str_contains( $class, 'wppt-page-hero__top' ) || str_contains( $class, 'wppt-page-hero__lede-slot' ) || str_contains( $class, 'wppt-episodes-hero__listen' ) || str_contains( $class, 'wppt-page-rail' ) ) ) {
			return '';
		}
		if ( 'core/group' === $name && ( str_contains( $class, 'wppt-page-hero' ) || str_contains( $class, 'wppt-page-stage' ) ) ) {
			return (string) preg_replace(
				'/class="([^"]*)"/',
				'class="$1 is-kit-specimen"',
				$block_content,
				1
			);
		}
		return $block_content;
	}

	$entries = cds_page_outline_entries( $post->post_content, 8 );

	// 1. Top badge bar inside `.wppt-page-hero__top`.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-page-hero__top' ) ) {
		$meta      = cds_page_hero_meta( $post );
		$sec_count = count( $entries );
		$sec_pill  = $sec_count >= 2
			? sprintf(
				'<span class="wppt-cat-pill wppt-article-hero__cat">%1$s<span>%2$d sections</span></span>',
				cds_article_svg_icon( 'layers', 'wppt-meta-icon' ),
				(int) $sec_count
			)
			: '';

		return sprintf(
			'<div class="wp-block-group wppt-page-hero__top"><div class="wppt-article-hero__badges"><span class="wppt-article-hero__eyebrow">%1$s<span>%2$s</span></span>%3$s</div></div>',
			cds_article_svg_icon( $meta['icon'], 'wppt-meta-icon' ),
			esc_html( $meta['label'] ),
			$sec_pill
		);
	}

	// 2. Opening lede slot inside `.wppt-page-hero__lede-slot`.
	if ( 'core/group' === $name && str_contains( $class, 'wppt-page-hero__lede-slot' ) ) {
		$lede_info = cds_page_extract_opening_lede( $post );
		if ( '' === $lede_info['lede'] ) {
			return '';
		}
		return sprintf(
			'<div class="wp-block-group wppt-page-hero__lede-slot wppt-article-hero__lede wppt-page-hero__lede"><p>%1$s</p></div>',
			esc_html( $lede_info['lede'] )
		);
	}

	// 3. Sticky right rail (`aside.wppt-page-rail`).
	if ( 'core/group' === $name && str_contains( $class, 'wppt-page-rail' ) ) {
		$toc_card = '';
		if ( ! empty( $entries ) ) {
			$li_html = '';
			foreach ( $entries as $entry ) {
				$li_html .= sprintf(
					'<li><a class="wppt-article-rail__toc-link" href="#%1$s">%2$s</a></li>',
					esc_attr( $entry['id'] ),
					$entry['html']
				);
			}
			$toc_card = sprintf(
				'<section class="wppt-article-rail__card wppt-article-rail__toc" aria-label="%1$s"><div class="wppt-article-rail__head"><span class="wppt-article-rail__badge" aria-hidden="true">%2$s</span><div class="wppt-article-rail__titles"><p class="wppt-article-rail__kicker">Quick Jump</p><h2 class="wp-block-heading wppt-article-rail__title">%1$s</h2></div></div><ol class="wppt-keytakeaways wppt-article-rail__list">%3$s</ol></section>',
				esc_html__( 'On this page', 'cds' ),
				cds_article_svg_icon( 'sparkles', '' ),
				$li_html
			);
		} else {
			$toc_card = sprintf(
				'<section class="wppt-article-rail__card wppt-article-rail__toc" aria-label="%1$s"><div class="wppt-article-rail__head"><span class="wppt-article-rail__badge" aria-hidden="true">%2$s</span><div class="wppt-article-rail__titles"><p class="wppt-article-rail__kicker">Explore</p><h2 class="wp-block-heading wppt-article-rail__title">%1$s</h2></div></div><ol class="wppt-keytakeaways wppt-article-rail__list"><li><a class="wppt-article-rail__toc-link" href="%3$s">All Podcast Episodes</a></li><li><a class="wppt-article-rail__toc-link" href="%4$s">All Blog Articles</a></li><li><a class="wppt-article-rail__toc-link" href="%5$s">About WP Product Talk</a></li><li><a class="wppt-article-rail__toc-link" href="%6$s">Editorial Principles</a></li></ol></section>',
				esc_html__( 'Inside WP Product Talk', 'cds' ),
				cds_article_svg_icon( 'layers', '' ),
				esc_url( home_url( '/episodes/' ) ),
				esc_url( home_url( '/blog/' ) ),
				esc_url( home_url( '/about/' ) ),
				esc_url( home_url( '/editorial-policy/' ) )
			);
		}

		$people_uri = trailingslashit( get_theme_file_uri( 'assets/people' ) );
		$hosts      = array(
			array(
				'name'  => 'Matt Cromwell',
				'photo' => $people_uri . 'matt-cromwell.png',
				'url'   => home_url( '/co-host/matt-cromwell/' ),
			),
			array(
				'name'  => 'Katie Keith',
				'photo' => $people_uri . 'katie-keith.png',
				'url'   => home_url( '/co-host/katie-keith/' ),
			),
			array(
				'name'  => 'Zack Katz',
				'photo' => $people_uri . 'zack-katz.png',
				'url'   => home_url( '/co-host/zack-katz/' ),
			),
			array(
				'name'  => 'Ian Misner',
				'photo' => $people_uri . 'ian-misner.png',
				'url'   => home_url( '/co-host/ian-misner/' ),
			),
		);

		$avatars_html = '';
		foreach ( $hosts as $h ) {
			$avatars_html .= sprintf(
				'<a class="wppt-page-rail__host-chip" href="%1$s" title="%2$s"><img src="%3$s" alt="%2$s" width="44" height="44" /><span>%2$s</span></a>',
				esc_url( $h['url'] ),
				esc_attr( $h['name'] ),
				esc_url( $h['photo'] )
			);
		}

		$hosts_card = sprintf(
			'<section class="wppt-article-rail__card wppt-page-rail__hosts" aria-label="The Co-Hosts"><div class="wppt-article-rail__head"><span class="wppt-article-rail__badge" aria-hidden="true">%1$s</span><div class="wppt-article-rail__titles"><p class="wppt-article-rail__kicker">Weekly Live Show</p><h2 class="wp-block-heading wppt-article-rail__title">Meet the Co-Hosts</h2></div></div><p class="wppt-article-rail__summary">Every Wednesday, WordPress product founders interview peers on pricing, growth, support, and building sustainable software businesses.</p><div class="wppt-page-rail__host-grid">%2$s</div><div class="wppt-page-rail__actions"><a class="wppt-card__lead-cta wppt-page-rail__cta" href="%3$s"><span>Browse all episodes</span>%4$s</a><a class="wppt-page-rail__sublink" href="%5$s"><span>%6$s</span>%4$s</a></div></section>',
			cds_article_svg_icon( 'microphone', '' ),
			$avatars_html,
			esc_url( home_url( '/episodes/' ) ),
			cds_article_svg_icon( 'arrow-right', 'wppt-btn-icon' ),
			esc_url( 'be-a-guest' === $post->post_name ? home_url( '/about/' ) : home_url( '/be-a-guest/' ) ),
			esc_html( 'be-a-guest' === $post->post_name ? 'Read more about the show' : 'Want to join us? Apply to be a guest' )
		);

		return '<aside class="wp-block-group wppt-page-rail">' . $toc_card . $hosts_card . '</aside>';
	}

	return $block_content;
}
add_filter( 'render_block', 'cds_decorate_default_page_blocks', 11, 3 );

/**
 * Fallback renderer on local environments without Gravity Forms installed so the
 * Guest Submission (`formId="3"`) and General Contact (`formId="5"`) forms can be
 * previewed and layout-checked locally.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Parsed block array.
 * @return string
 */
function cds_render_gravityforms_local_fallback( $block_content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'gravityforms/form' ) {
		return $block_content;
	}
	if ( '' !== trim( (string) $block_content ) || class_exists( 'GFForms' ) ) {
		return $block_content;
	}
	$form_id = (string) ( $block['attrs']['formId'] ?? '3' );
	if ( '5' === $form_id ) {
		return '<div class="gf_browser_unknown gform_wrapper gform-theme gform-theme--foundation gform-theme--framework gform-theme--orbital" data-form-theme="orbital" id="gform_wrapper_5"><form id="gform_5" class="wppt-gf-local-preview" action="#h-send-a-message" method="post" novalidate><div class="gform-body gform_body"><div id="gform_fields_5" class="gform_fields top_label form_sublabel_above description_above validation_below"><div id="field_5_1" class="gfield gfield--type-text gfield--width-half gfield_contains_required"><label class="gfield_label gform-field-label" for="input_5_1"><span class="gform-field-label__text">Your Name</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_text"><input id="input_5_1" name="input_1" type="text" class="large" placeholder="Jane Doe" autocomplete="name" required /></div></div><div id="field_5_2" class="gfield gfield--type-email gfield--width-half gfield_contains_required"><label class="gfield_label gform-field-label" for="input_5_2"><span class="gform-field-label__text">Email Address</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_email"><input id="input_5_2" name="input_2" type="email" class="large" placeholder="you@company.com" autocomplete="email" required /></div></div><div id="field_5_3" class="gfield gfield--type-select gfield--width-full gfield_contains_required"><label class="gfield_label gform-field-label" for="input_5_3"><span class="gform-field-label__text">What are you writing in about?</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_select"><select id="input_5_3" name="input_3" class="large gfield_select" required><option value="topic">I have a topic suggestion</option><option value="feedback">I have some general feedback</option><option value="correction">I spotted a correction or broken link</option><option value="hat">I want a WPPT Hat!</option><option value="other">Something else</option></select></div></div><div id="field_5_4" class="gfield gfield--type-textarea gfield--width-full gfield_contains_required"><label class="gfield_label gform-field-label" for="input_5_4"><span class="gform-field-label__text">Your Message</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_textarea"><textarea id="input_5_4" name="input_4" rows="6" class="textarea large" placeholder="Tell us what is on your mind..." required></textarea></div></div></div></div><div class="gform-footer gform_footer top_label"><button type="submit" id="gform_submit_button_5" class="gform_button button">Send Message</button></div></form></div>';
	}
	if ( '3' !== $form_id ) {
		return $block_content;
	}
	return '<div class="gf_browser_unknown gform_wrapper gform-theme gform-theme--foundation gform-theme--framework gform-theme--orbital" data-form-theme="orbital" id="gform_wrapper_3"><form id="gform_3" class="wppt-gf-local-preview" action="#h-apply-to-be-a-guest" method="post" novalidate><div class="gform-body gform_body"><div id="gform_fields_3" class="gform_fields top_label form_sublabel_above description_above validation_below"><div id="field_3_9" class="gfield gfield--type-html gfield--width-third gfield_html"><div id="imgview" style="background:url(\'https://wpproducttalk.com/wp-content/uploads/2025/12/default-avatar.png\') center/contain no-repeat;height:140px;width:140px;border-radius:50%;border:2px solid #38307f;"><img src="" alt="" style="border-radius:50%;max-width:140px;" class="guest-profile-image" /></div></div><fieldset id="field_3_1" class="gfield gfield--type-name gfield--width-two-thirds gfield_contains_required"><legend class="gfield_label gform-field-label"><span class="gform-field-label__text">Name</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></legend><div class="ginput_complex ginput_container ginput_container--name gform-grid-row"><span class="name_first gform-grid-col"><input type="text" placeholder="Jane" /><label class="gform-field-label gform-field-label--type-sub">First</label></span><span class="name_last gform-grid-col"><input type="text" placeholder="Doe" /><label class="gform-field-label gform-field-label--type-sub">Last</label></span></div></fieldset><div id="field_3_8" class="gfield gfield--type-fileupload gfield--width-full gfield_contains_required"><label class="gfield_label gform-field-label"><span class="gform-field-label__text">Profile Image</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_fileupload"><input type="file" class="large" /></div><div class="gfield_description">Head and full shoulders visible, facing the camera on a clean background (JPG or PNG, max 5MB).</div></div><fieldset id="field_3_2" class="gfield gfield--type-email gfield--width-full gfield_contains_required"><legend class="gfield_label gform-field-label"><span class="gform-field-label__text">Email</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></legend><div class="ginput_complex ginput_container ginput_container_email gform-grid-row"><span class="ginput_left gform-grid-col"><input type="email" placeholder="you@company.com" /><label class="gform-field-label gform-field-label--type-sub">Enter Email</label></span><span class="ginput_right gform-grid-col"><input type="email" placeholder="you@company.com" /><label class="gform-field-label gform-field-label--type-sub">Confirm Email</label></span></div></fieldset><div id="field_3_12" class="gfield gfield--type-text gfield--width-half gfield_contains_required"><label class="gfield_label gform-field-label"><span class="gform-field-label__text">Your Company Name</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_text"><input type="text" class="large" placeholder="Acme Plugins" /></div></div><div id="field_3_6" class="gfield gfield--type-website gfield--width-half gfield_contains_required"><label class="gfield_label gform-field-label"><span class="gform-field-label__text">Website</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_website"><input type="url" class="large" placeholder="https://" /></div><div class="gfield_description">Provide the website where you do business.</div></div><div id="field_3_14" class="gfield gfield--type-list gfield--width-full"><label class="gfield_label gform-field-label"><span class="gform-field-label__text">Your Socials</span></label><div class="ginput_container ginput_container_list"><input type="text" class="large" placeholder="https://x.com/yourhandle or https://linkedin.com/in/yourname" /></div><div class="gfield_description">Add any social URLs you&#8217;d prefer to be listed on your guest profile.</div></div><div id="field_3_4" class="gfield gfield--type-text gfield--width-full gfield_contains_required"><label class="gfield_label gform-field-label"><span class="gform-field-label__text">Your Topic Title</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_text"><input type="text" class="large" placeholder="e.g., How we cut churn in half by rebuilding our onboarding wizard" /></div><div class="gfield_description">Describe the experience or &ldquo;win&rdquo; you&#8217;ve had in your product journey that you want to highlight for our audience.</div></div><div id="field_3_3" class="gfield gfield--type-textarea gfield--width-half gfield_contains_required"><label class="gfield_label gform-field-label"><span class="gform-field-label__text">Topic Description</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_textarea"><textarea rows="6" class="textarea large"></textarea></div><div class="gfield_description">Tell us why you&#8217;re passionate about this topic, what examples you want to highlight, and what questions you&#8217;d love us to ask you.</div></div><div id="field_3_11" class="gfield gfield--type-textarea gfield--width-half gfield_contains_required"><label class="gfield_label gform-field-label"><span class="gform-field-label__text">Audience fit</span><span class="gfield_required"><span class="gfield_required_text">(Required)</span></span></label><div class="ginput_container ginput_container_textarea"><textarea rows="6" class="textarea large"></textarea></div><div class="gfield_description">Describe why this topic is ideal for the WP Product Talk audience.</div></div></div></div><div class="gform-footer gform_footer top_label"><button type="submit" id="gform_submit_button_3" class="gform_button button">Submit Guest Pitch</button></div></form></div>';
}
add_filter( 'render_block', 'cds_render_gravityforms_local_fallback', 10, 2 );

/**
 * Forms, dialogs, and icon spans in saved patterns.
 * Admins have unfiltered HTML. This is for every other editor.
 *
 * @param array<string, array<string, bool>> $tags    Allowed tags.
 * @param string                              $context Kses context.
 * @return array<string, array<string, bool>>
 */
function cds_kses_kit_html( $tags, $context ) {
	if ( 'post' !== $context ) {
		return $tags;
	}
	$tags['form']     = array(
		'class'  => true,
		'action' => true,
		'method' => true,
	);
	$tags['label']    = array(
		'class' => true,
		'for'   => true,
	);
	$tags['input']    = array(
		'class'        => true,
		'id'           => true,
		'type'         => true,
		'name'         => true,
		'placeholder'  => true,
		'required'     => true,
		'value'        => true,
		'autocomplete' => true,
	);
	$tags['textarea'] = array(
		'class'       => true,
		'id'          => true,
		'name'        => true,
		'placeholder' => true,
		'rows'        => true,
	);
	$tags['button']   = array(
		'class' => true,
		'type'  => true,
	);
	$tags['dialog']   = array(
		'class'           => true,
		'id'              => true,
		'aria-labelledby' => true,
	);
	if ( isset( $tags['a'] ) ) {
		$tags['a']['data-cds-dialog-open'] = true;
		$tags['a']['aria-label']           = true;
	}
	if ( isset( $tags['span'] ) ) {
		$tags['span']['aria-hidden'] = true;
	}
	$tags['add-to-calendar-button'] = array(
		'name'              => true,
		'startdate'         => true,
		'starttime'         => true,
		'endtime'           => true,
		'timezone'          => true,
		'description'       => true,
		'location'          => true,
		'options'           => true,
		'buttonslist'       => true,
		'buttonstyle'       => true,
		'lightmode'         => true,
		'hidebranding'      => true,
		'pastdatehandling'  => true,
		'size'              => true,
		'style-source'      => true,
		'class'             => true,
	);
	return $tags;
}
add_filter( 'wp_kses_allowed_html', 'cds_kses_kit_html', 10, 2 );
