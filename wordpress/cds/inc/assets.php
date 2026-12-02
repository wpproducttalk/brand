<?php
/**
 * Front-end, font-pair, and editor asset enqueues.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current view renders platform cards (platform-cards.css).
 *
 * @return bool
 */
function wppt_page_uses_platform_cards() {
	if ( ! is_singular() ) {
		return false;
	}
	$post = get_post();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	$content = (string) $post->post_content;
	return false !== strpos( $content, 'wppt-platform-card' ) ||
		false !== strpos( $content, 'cds/platform-cards' );
}

/**
 * Whether the current view renders episode callouts or the Growth Sponsor card (episode-callouts.css).
 *
 * @return bool
 */
function wppt_page_uses_episode_callouts() {
	if ( is_page( 'sponsor' ) || has_block( 'wppt/sponsor-board' ) ) {
		return true;
	}
	if ( is_singular() ) {
		$post = get_post();
		if ( $post instanceof WP_Post ) {
			if (
				'podcast' === $post->post_type &&
				function_exists( 'wppt_should_show_growth_sponsor' ) &&
				wppt_should_show_growth_sponsor( $post )
			) {
				return true;
			}
			$content = (string) $post->post_content;
			if (
				false !== strpos( $content, 'wppt-episode-callout' ) ||
				false !== strpos( $content, 'wppt-growth-sponsor' )
			) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Whether the current view renders an Add to Calendar button.
 *
 * @return bool
 */
function wppt_page_uses_atcb() {
	if ( is_admin() ) {
		return true;
	}
	if ( is_singular( 'podcast' ) && function_exists( 'wppt_get_episode_data' ) ) {
		$ep          = wppt_get_episode_data( get_queried_object_id() );
		$is_upcoming = ! empty( $ep['is_upcoming'] ) || 'Upcoming Live' === ( $ep['format_badge'] ?? '' );
		if ( $is_upcoming && ! empty( $ep['air_date_iso'] ) ) {
			return true;
		}
	}
	if ( is_singular() ) {
		$post = get_post();
		if ( $post instanceof WP_Post ) {
			$content = (string) $post->post_content;
			if (
				has_block( 'add-to-calendar/button', $post ) ||
				false !== strpos( $content, 'add-to-calendar-button' )
			) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Front-end kit CSS. Skip base.css — theme.json owns element styles.
 */
function cds_enqueue_styles() {
	$version = wp_get_theme()->get( 'Version' );
	$base    = get_theme_file_uri( 'assets/css/' );
	$ver_for = static function ( $rel ) use ( $version ) {
		$path = get_theme_file_path( $rel );
		return ( file_exists( $path ) && filemtime( $path ) ) ? (string) filemtime( $path ) : $version;
	};

	wp_enqueue_style( 'cds-fonts', $base . 'fonts.css', array(), $ver_for( 'assets/css/fonts.css' ) );
	cds_enqueue_font_pair();
	$token_deps = array( 'cds-fonts' );
	if ( wp_style_is( 'cds-font-pair', 'enqueued' ) ) {
		$token_deps[] = 'cds-font-pair';
	}
	wp_enqueue_style( 'cds-tokens', $base . 'tokens.css', $token_deps, $ver_for( 'assets/css/tokens.css' ) );
	wp_enqueue_style( 'cds-layouts', $base . 'layouts.css', array( 'cds-tokens' ), $ver_for( 'assets/css/layouts.css' ) );
	wp_enqueue_style( 'cds-components', $base . 'components.css', array( 'cds-layouts' ), $ver_for( 'assets/css/components.css' ) );
	wp_enqueue_style( 'cds-block-styles', $base . 'block-styles.css', array( 'cds-components' ), $ver_for( 'assets/css/block-styles.css' ) );
	wp_enqueue_style( 'cds-site-chrome', $base . 'site-chrome.css', array( 'cds-block-styles' ), $ver_for( 'assets/css/site-chrome.css' ) );

	if ( wppt_page_uses_platform_cards() ) {
		wp_enqueue_style( 'cds-platform-cards', $base . 'platform-cards.css', array( 'cds-site-chrome' ), $ver_for( 'assets/css/platform-cards.css' ) );
	}

	if ( wppt_page_uses_episode_callouts() ) {
		wp_enqueue_style( 'wppt-episode-callouts', $base . 'episode-callouts.css', array( 'cds-site-chrome' ), $ver_for( 'assets/css/episode-callouts.css' ) );
	}

	if ( is_singular( 'podcast' ) ) {
		wp_enqueue_style(
			'wppt-transcript-panel',
			$base . 'episode-transcript-panel.css',
			array( 'cds-site-chrome' ),
			$ver_for( 'assets/css/episode-transcript-panel.css' )
		);
		$transcript_js = get_theme_file_path( 'assets/js/episode-transcript-panel.js' );
		if ( file_exists( $transcript_js ) ) {
			wp_enqueue_script(
				'wppt-transcript-panel',
				get_theme_file_uri( 'assets/js/episode-transcript-panel.js' ),
				array(),
				(string) filemtime( $transcript_js ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	if ( is_singular( 'post' ) ) {
		wp_enqueue_style(
			'wppt-article-comments',
			$base . 'article-comments.css',
			array( 'cds-site-chrome' ),
			$ver_for( 'assets/css/article-comments.css' )
		);
	}

	$widgets = get_theme_file_path( 'assets/js/kit-widgets.js' );
	if ( file_exists( $widgets ) ) {
		wp_enqueue_script(
			'cds-kit-widgets',
			get_theme_file_uri( 'assets/js/kit-widgets.js' ),
			array(),
			(string) filemtime( $widgets ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	if (
		( is_home() && ! is_front_page() ) ||
		is_category() ||
		is_post_type_archive( 'podcast' ) ||
		is_tax( array( 'topic', 'speaker', 'guest', 'series' ) )
	) {
		wp_register_script( 'cds-articles-filter', false, array(), $version, true );
		wp_enqueue_script( 'cds-articles-filter' );
		wp_add_inline_script(
			'cds-articles-filter',
			'(function(){function bind(){var stage=document.querySelector(".wppt-articles-stage, .wppt-episodes-stage");if(stage){stage.addEventListener("click",function(e){var link=e.target&&e.target.closest?e.target.closest("a.wppt-filter-pill, .wppt-pagination a"):null;if(!link||!link.href||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;e.preventDefault();navigate(link.href,true);});window.addEventListener("popstate",function(){navigate(window.location.href,false);});}document.addEventListener("click",function(e){var btn=e.target&&e.target.closest?e.target.closest(".wppt-share-btn"):null;if(!btn)return;var url=btn.getAttribute("data-share-url")||window.location.href;var label=btn.querySelector(".wppt-share-btn__label");var orig=label?label.textContent:"Share page";function done(){btn.classList.add("is-copied");if(label)label.textContent="Link copied!";window.setTimeout(function(){btn.classList.remove("is-copied");if(label)label.textContent=orig;},2200);}if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(url).then(done).catch(function(){fallbackCopy(url,done);});}else{fallbackCopy(url,done);}});}function fallbackCopy(text,cb){var ta=document.createElement("textarea");ta.value=text;ta.setAttribute("readonly","");ta.style.position="fixed";ta.style.opacity="0";document.body.appendChild(ta);ta.select();try{document.execCommand("copy");cb();}catch(err){}document.body.removeChild(ta);}function navigate(url,push){var stage=document.querySelector(".wppt-articles-stage, .wppt-episodes-stage");if(!stage){window.location.href=url;return;}var sel=stage.classList.contains("wppt-episodes-stage")?".wppt-episodes-stage":".wppt-articles-stage";stage.classList.add("is-loading");fetch(url,{credentials:"same-origin"}).then(function(r){if(!r.ok)throw new Error(r.status);return r.text();}).then(function(html){var doc=new DOMParser().parseFromString(html,"text/html");var nextStage=doc.querySelector(sel);var nextTitle=doc.querySelector(".wppt-articles-hero__title, .wppt-episodes-hero__title");var curTitle=document.querySelector(".wppt-articles-hero__title, .wppt-episodes-hero__title");if(!nextStage){window.location.href=url;return;}stage.innerHTML=nextStage.innerHTML;if(nextTitle&&curTitle)curTitle.textContent=nextTitle.textContent;if(doc.title)document.title=doc.title;if(push&&window.history&&typeof window.history.pushState==="function")window.history.pushState({},doc.title||"",url);var top=stage.getBoundingClientRect().top+window.scrollY-96;if(window.scrollY>top+40)window.scrollTo({top:Math.max(0,top),behavior:"smooth"});}).catch(function(){window.location.href=url;}).finally(function(){stage.classList.remove("is-loading");});}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",bind);else bind();})();'
		);
	}
}
add_action( 'wp_enqueue_scripts', 'cds_enqueue_styles' );

/**
 * Dequeue the Add to Calendar Button script on front-end views that do not render it.
 */
function wppt_maybe_dequeue_atcb() {
	if ( wppt_page_uses_atcb() ) {
		return;
	}
	wp_dequeue_script( 'add-to-calendar-button' );
}
add_action( 'wp_enqueue_scripts', 'wppt_maybe_dequeue_atcb', 100 );

add_action( 'enqueue_block_assets', 'cds_enqueue_font_pair' );

/**
 * Compare font stacks without quote or whitespace differences.
 *
 * @param string $stack CSS font-family list.
 * @return string
 */
function cds_font_stack_key( $stack ) {
	$stack = strtolower( html_entity_decode( (string) $stack, ENT_QUOTES ) );
	$stack = str_replace( array( '"', "'", '\\' ), '', $stack );
	$stack = preg_replace( '/\s+/', ' ', $stack );
	return trim( $stack );
}

/**
 * Resolved fontFamily for a role slug, preferring the user origin.
 *
 * @param array  $raw  Merged theme.json.
 * @param string $slug display, body, or mono.
 * @return string
 */
function cds_font_family_value( $raw, $slug ) {
	$families = $raw['settings']['typography']['fontFamilies'] ?? array();
	$lists    = array();
	if ( isset( $families['custom'] ) || isset( $families['theme'] ) || isset( $families['default'] ) ) {
		foreach ( array( 'custom', 'theme', 'default' ) as $origin ) {
			if ( ! empty( $families[ $origin ] ) && is_array( $families[ $origin ] ) ) {
				$lists[] = $families[ $origin ];
			}
		}
	} elseif ( is_array( $families ) ) {
		$lists[] = $families;
	}

	foreach ( $lists as $list ) {
		foreach ( $list as $family ) {
			if ( ! is_array( $family ) ) {
				continue;
			}
			if ( ( $family['slug'] ?? '' ) === $slug && ! empty( $family['fontFamily'] ) ) {
				return (string) $family['fontFamily'];
			}
		}
	}
	return '';
}

/**
 * Fontshare pair whose display and body stacks match the merged theme.
 *
 * @return array<string,mixed>|null
 */
function cds_active_font_pair() {
	static $resolved = false;
	static $pair     = null;
	if ( $resolved ) {
		return $pair;
	}
	$resolved = true;

	$path = get_theme_file_path( 'font-pairs.json' );
	if ( ! is_readable( $path ) || ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
		return null;
	}
	$data = json_decode( (string) file_get_contents( $path ), true );
	if ( empty( $data['pairs'] ) || ! is_array( $data['pairs'] ) ) {
		return null;
	}

	$raw     = WP_Theme_JSON_Resolver::get_merged_data()->get_raw_data();
	$display = cds_font_stack_key( cds_font_family_value( $raw, 'display' ) );
	$body    = cds_font_stack_key( cds_font_family_value( $raw, 'body' ) );
	if ( '' === $display || '' === $body ) {
		return null;
	}

	foreach ( $data['pairs'] as $candidate ) {
		if ( empty( $candidate['cssUrl'] ) || empty( $candidate['display'] ) || empty( $candidate['body'] ) ) {
			continue;
		}
		if (
			cds_font_stack_key( $candidate['display'] ) === $display &&
			cds_font_stack_key( $candidate['body'] ) === $body
		) {
			$pair = $candidate;
			return $pair;
		}
	}
	return null;
}

/**
 * Load the active Fontshare pair. No-op for the default brand faces.
 */
function cds_enqueue_font_pair() {
	$pair = cds_active_font_pair();
	if ( ! $pair ) {
		return;
	}
	wp_enqueue_style( 'cds-font-pair', $pair['cssUrl'], array(), null );
}

/**
 * Editor: pick Copy / Switcher / … without using a block style slot.
 */
function cds_enqueue_editor_assets() {
	$path    = get_theme_file_path( 'assets/js/group-layout.js' );
	$version = filemtime( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' );
	wp_enqueue_script(
		'cds-group-layout',
		get_theme_file_uri( 'assets/js/group-layout.js' ),
		array(
			'wp-hooks',
			'wp-element',
			'wp-block-editor',
			'wp-components',
			'wp-i18n',
		),
		$version,
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'cds_enqueue_editor_assets' );
