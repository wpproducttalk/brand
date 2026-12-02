<?php
/**
 * Site identity, logo fallback, block styles, theme blocks, design tokens, and nav fallback.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Let CSS size the Site Logo. Core prints width/height attributes (and
 * sometimes an inline width) which would otherwise need !important to beat.
 */
function cds_logo_image_attributes( $attr ) {
	unset( $attr['width'], $attr['height'], $attr['style'] );
	return $attr;
}
add_filter( 'get_custom_logo_image_attributes', 'cds_logo_image_attributes' );

/**
 * Load compiler identity defaults (brand.json → brand-defaults.json).
 *
 * @return array{name:string,tagline:string,mark:string}|null
 */
function cds_brand_defaults() {
	$path = get_theme_file_path( 'brand-defaults.json' );
	if ( ! is_readable( $path ) ) {
		return null;
	}
	$data = json_decode( (string) file_get_contents( $path ), true );
	if ( empty( $data['name'] ) || ! is_string( $data['name'] ) ) {
		return null;
	}
	return array(
		'name'    => $data['name'],
		'tagline' => isset( $data['tagline'] ) ? (string) $data['tagline'] : '',
		'mark'    => isset( $data['mark'] ) ? (string) $data['mark'] : 'assets/mark.svg',
	);
}

/**
 * Seed Site Title and Tagline from the kit defaults.
 *
 * First run (or theme switch): always apply. Later compiles: only if WP still
 * holds the last seeded name, so a hand-edited identity is left alone.
 */
function cds_seed_site_identity() {
	$defaults = cds_brand_defaults();
	if ( ! $defaults ) {
		return;
	}

	$hash     = md5( $defaults['name'] . "\n" . $defaults['tagline'] );
	$stored   = get_option( 'cds_identity_hash' );
	$owned    = get_option( 'cds_identity_seed_name' );
	$blogname = (string) get_option( 'blogname' );

	if ( $stored === $hash ) {
		return;
	}

	$unseeded = ( false === $owned || '' === $owned );
	$still_ours = ( $owned && $blogname === $owned );
	if ( $unseeded || $still_ours ) {
		update_option( 'blogname', $defaults['name'] );
		update_option( 'blogdescription', $defaults['tagline'] );
		update_option( 'cds_identity_seed_name', $defaults['name'] );
	}

	update_option( 'cds_identity_hash', $hash );
}
add_action( 'after_switch_theme', 'cds_seed_site_identity' );
add_action( 'init', 'cds_seed_site_identity', 5 );

/**
 * If Core has no Site Logo, use the kit mark shipped in the theme.
 *
 * @param string $html  Block HTML.
 * @return string
 */
function cds_render_site_logo_fallback( $html, $block = null ) {
	$class          = ( is_array( $block ) && isset( $block['attrs']['className'] ) ) ? (string) $block['attrs']['className'] : '';
	$wordmark_white = str_contains( $class, 'wppt-wordmark-white' );
	$wordmark       = str_contains( $class, 'wppt-wordmark' );

	if ( ! $wordmark && ! $wordmark_white && is_string( $html ) && preg_match( '/<img\s/i', $html ) ) {
		return $html;
	}
	$defaults       = cds_brand_defaults();
	if ( $wordmark_white ) {
		$rel = 'assets/wordmark-white.svg';
	} elseif ( $wordmark ) {
		$rel = 'assets/wordmark.svg';
	} else {
		$rel = ( $defaults && ! empty( $defaults['mark'] ) ) ? $defaults['mark'] : 'assets/mark.svg';
	}
	$path     = get_theme_file_path( $rel );
	if ( ! is_readable( $path ) ) {
		return $html;
	}

	$url  = get_theme_file_uri( $rel );
	$name = get_bloginfo( 'name' );
	$size = $wordmark ? ' width="150" height="40"' : '';
	return sprintf(
		'<div class="wp-block-site-logo%s"><a href="%s" class="custom-logo-link" rel="home"><img src="%s" class="custom-logo" alt="%s"%s /></a></div>',
		$wordmark ? ' wppt-wordmark' : '',
		esc_url( home_url( '/' ) ),
		esc_url( $url ),
		esc_attr( $name ),
		$size
	);
}
add_filter( 'render_block_core/site-logo', 'cds_render_site_logo_fallback', 10, 2 );

/**
 * Recipe category + button / Group styles.
 */
function cds_register_block_styles() {
	$defaults = cds_brand_defaults();
	$label    = ( $defaults && '' !== $defaults['name'] )
		? sprintf(
			/* translators: %s: brand name from brand-defaults.json. */
			__( '%s sections', 'cds' ),
			$defaults['name']
		)
		: __( 'CDS sections', 'cds' );

	register_block_pattern_category(
		'cds',
		array( 'label' => $label )
	);

	// Paint styles (surface, tint, panel, dark, and the button variants) live in
	// styles/block/*.json. Do not register those slugs here. WordPress would add
	// a second class (is-style-…--2) and the paint would miss.

	register_block_style(
		'core/paragraph',
		array(
			'name'  => 'cds-pill',
			'label' => __( 'Pill', 'cds' ),
		)
	);

	register_block_style(
		'core/paragraph',
		array(
			'name'  => 'cds-live-pill',
			'label' => __( 'Live status pill', 'cds' ),
		)
	);

	register_block_style(
		'core/image',
		array(
			'name'  => 'cds-frame',
			'label' => __( 'Frame', 'cds' ),
		)
	);

	register_block_style(
		'core/image',
		array(
			'name'  => 'cds-original',
			'label' => __( 'Original', 'cds' ),
		)
	);
}
add_action( 'init', 'cds_register_block_styles', 5 );

/**
 * Register theme-owned dynamic blocks from blocks/<slug>/block.json.
 */
function wppt_register_theme_blocks(): void {
	$blocks_dir = get_theme_file_path( 'blocks' );
	if ( ! is_dir( $blocks_dir ) ) {
		return;
	}
	$manifests = glob( $blocks_dir . '/*/block.json' );
	if ( ! is_array( $manifests ) ) {
		return;
	}
	foreach ( $manifests as $manifest ) {
		register_block_type( dirname( $manifest ) );
	}
}
add_action( 'init', 'wppt_register_theme_blocks', 6 );

/**
 * Feed design-tokens.json to the unpublished / MU-plugin registry.
 */
function cds_register_design_tokens() {
	if ( ! function_exists( 'register_design_token' ) ) {
		return;
	}

	$path = get_theme_file_path( 'design-tokens.json' );
	if ( ! is_readable( $path ) ) {
		return;
	}

	$data = json_decode( (string) file_get_contents( $path ), true );
	if ( empty( $data['tokens'] ) || ! is_array( $data['tokens'] ) ) {
		return;
	}

	foreach ( $data['tokens'] as $token ) {
		if ( empty( $token['id'] ) || empty( $token['label'] ) || empty( $token['type'] ) ) {
			continue;
		}

		register_design_token(
			$token['id'],
			array(
				'label'   => $token['label'],
				'type'    => $token['type'],
				'default' => isset( $token['default'] ) ? $token['default'] : '',
				'scope'   => isset( $token['scope'] ) ? $token['scope'] : 'global',
			)
		);
	}
}
add_action( 'init', 'cds_register_design_tokens', 20 );

/**
 * One showcase nav node as a Core navigation-link or navigation-submenu.
 *
 * @param array $item { id, label, children?: array }.
 * @return string Block markup, or empty if the target is missing.
 */
function cds_navigation_item_markup( $item ) {
	if ( empty( $item['id'] ) || empty( $item['label'] ) ) {
		return '';
	}
	$id   = (int) $item['id'];
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return '';
	}
	$type = get_post_type( $id );
	if ( ! in_array( $type, array( 'page', 'post' ), true ) ) {
		return '';
	}

	$attrs = wp_json_encode(
		array(
			'label' => $item['label'],
			'type'  => $type,
			'id'    => $id,
			'url'   => get_permalink( $id ),
			'kind'  => 'post-type',
		)
	);

	$inner = '';
	if ( ! empty( $item['children'] ) && is_array( $item['children'] ) ) {
		foreach ( $item['children'] as $child ) {
			$inner .= cds_navigation_item_markup( $child );
		}
	}

	if ( '' !== $inner ) {
		return sprintf(
			"<!-- wp:navigation-submenu %s -->\n%s<!-- /wp:navigation-submenu -->\n",
			$attrs,
			$inner
		);
	}

	return sprintf( "<!-- wp:navigation-link %s /-->\n", $attrs );
}

/**
 * Header Navigation is empty in the template so this fallback can own the walk.
 * Probe seed writes cds_showcase_nav (nested). Until then, Core's page-list fallback stays.
 *
 * @param array|null $fallback Parsed fallback blocks.
 * @return array|null
 */
function cds_navigation_showcase_fallback( $fallback ) {
	$pages = get_option( 'cds_showcase_nav' );
	if ( ! is_array( $pages ) || empty( $pages ) ) {
		return $fallback;
	}

	$markup = '';
	foreach ( $pages as $item ) {
		$markup .= cds_navigation_item_markup( $item );
	}

	if ( '' === $markup ) {
		return $fallback;
	}

	$parsed = parse_blocks( $markup );
	$parsed = array_values(
		array_filter(
			$parsed,
			static function ( $block ) {
				return ! empty( $block['blockName'] );
			}
		)
	);

	return $parsed;
}
add_filter( 'block_core_navigation_render_fallback', 'cds_navigation_showcase_fallback' );
