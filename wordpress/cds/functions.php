<?php
/**
 * CDS block theme.
 *
 * Enqueues the kit CSS (tokens + layout + components, not base.css).
 * Registers Layer B tokens when register_design_token() exists.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editor styles so the canvas tracks the same kit files as the front.
 */
function cds_setup() {
	add_theme_support( 'post-thumbnails' );
	add_editor_style(
		array(
			'assets/css/fonts.css',
			'assets/css/tokens.css',
			'assets/css/layouts.css',
			'assets/css/components.css',
			'assets/css/block-styles.css',
			'assets/css/site-chrome.css',
			'assets/css/platform-cards.css',
			'assets/css/episode-callouts.css',
			'assets/css/article-comments.css',
			'assets/css/sponsor.css',
		)
	);
}
add_action( 'after_setup_theme', 'cds_setup' );

/**
 * Opt-in: use the featured image as the article hero wash.
 * Default is paper-deep, no photo.
 */
function cds_register_hero_featured_meta() {
	register_post_meta(
		'post',
		'cds_hero_featured',
		array(
			'type'              => 'boolean',
			'single'            => true,
			'default'           => false,
			'show_in_rest'      => true,
			'auth_callback'     => static function () {
				return current_user_can( 'edit_posts' );
			},
			'sanitize_callback' => 'rest_sanitize_boolean',
		)
	);
}
add_action( 'init', 'cds_register_hero_featured_meta' );

/**
 * Episodes fallback when the wppt-podcast plugin is inactive.
 */
function wppt_register_podcast() {
	if ( post_type_exists( 'podcast' ) ) {
		return;
	}
	register_post_type(
		'podcast',
		array(
			'labels'       => array(
				'name'          => 'Episodes',
				'singular_name' => 'Episode',
			),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-microphone',
			'has_archive'  => 'episodes',
			'rewrite'      => array( 'slug' => 'podcast' ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
		)
	);
}
add_action( 'init', 'wppt_register_podcast', 20 );

/**
 * New pages start with the page hero. Existing pages are unchanged.
 *
 * @param string  $content Default post content.
 * @param WP_Post $post    Post being created.
 */
function cds_default_page_content( $content, $post ) {
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return $content;
	}
	if ( '' !== trim( (string) $content ) ) {
		return $content;
	}
	$path = get_theme_file_path( 'patterns/page-hero.php' );
	if ( ! is_readable( $path ) ) {
		return $content;
	}
	$markup = strstr( (string) file_get_contents( $path ), '<!--' );
	return is_string( $markup ) ? trim( $markup ) : $content;
}
add_filter( 'default_content', 'cds_default_page_content', 10, 2 );

require_once get_theme_file_path( 'inc/assets.php' );
require_once get_theme_file_path( 'inc/cohosts.php' );
require_once get_theme_file_path( 'inc/brand-identity.php' );
require_once get_theme_file_path( 'inc/comments.php' );
require_once get_theme_file_path( 'inc/articles.php' );
require_once get_theme_file_path( 'inc/episodes.php' );
require_once get_theme_file_path( 'inc/pages.php' );

$wppt_sponsor_inc = get_theme_file_path( 'inc/sponsor.php' );
if ( file_exists( $wppt_sponsor_inc ) ) {
	require_once $wppt_sponsor_inc;
}
