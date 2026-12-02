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
	wp_enqueue_style( 'cds-platform-cards', $base . 'platform-cards.css', array( 'cds-site-chrome' ), $ver_for( 'assets/css/platform-cards.css' ) );
	wp_enqueue_style( 'wppt-episode-callouts', $base . 'episode-callouts.css', array( 'cds-platform-cards' ), $ver_for( 'assets/css/episode-callouts.css' ) );

	if ( is_singular( 'podcast' ) ) {
		wp_enqueue_style(
			'wppt-transcript-panel',
			$base . 'episode-transcript-panel.css',
			array( 'wppt-episode-callouts' ),
			$ver_for( 'assets/css/episode-transcript-panel.css' )
		);
		$transcript_js = get_theme_file_path( 'assets/js/episode-transcript-panel.js' );
		if ( file_exists( $transcript_js ) ) {
			wp_enqueue_script(
				'wppt-transcript-panel',
				get_theme_file_uri( 'assets/js/episode-transcript-panel.js' ),
				array(),
				(string) filemtime( $transcript_js ),
				true
			);
		}
	}

	if ( is_singular( 'post' ) ) {
		wp_enqueue_style(
			'wppt-article-comments',
			$base . 'article-comments.css',
			array( 'wppt-episode-callouts' ),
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
			true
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
 * Name and email sit above the comment box on single posts.
 *
 * @param array<string, string> $fields Comment form fields.
 * @return array<string, string>
 */
function wppt_comment_field_order( $fields ) {
	if ( ! is_singular( 'post' ) || ! isset( $fields['comment'] ) ) {
		return $fields;
	}

	$comment = $fields['comment'];
	unset( $fields['comment'] );
	$fields['comment'] = $comment;

	return $fields;
}
add_filter( 'comment_form_fields', 'wppt_comment_field_order' );
add_action( 'enqueue_block_assets', 'cds_enqueue_font_pair' );

/**
 * The four co-hosts shown in the home page hero. Links come from the speaker term first; `links` fills only what the term and the `login` user's profile lack.
 *
 * @return array<int, array{id:string,slug:string,login:string,name:string,photo:string,bio:string,side:string,links:array<string,string>}>
 */
function wppt_hosts(): array {
	return array(
		array( 'id' => 'matt', 'slug' => 'matt-cromwell', 'login' => 'mattcromwell', 'name' => 'Matt Cromwell', 'photo' => 'matt-cromwell.png', 'bio' => 'Matt is co-founder of GiveWP and Senior Director of Customer Experience at StellarWP.', 'side' => '', 'links' => array( 'wporg' => 'https://profiles.wordpress.org/webdevmattcrom/' ) ),
		array( 'id' => 'katie', 'slug' => 'katie-keith', 'login' => 'katiekeith', 'name' => 'Katie Keith', 'photo' => 'katie-keith.png', 'bio' => 'Katie is CEO and founder of Barn2 Plugins.', 'side' => '', 'links' => array( 'wporg' => 'https://profiles.wordpress.org/barn2media/' ) ),
		array( 'id' => 'zack', 'slug' => 'zack-katz', 'login' => 'zackkatz', 'name' => 'Zack Katz', 'photo' => 'zack-katz.png', 'bio' => 'Zack is founder of GravityKit.', 'side' => 'end', 'links' => array( 'twitter' => 'https://x.com/zackkatz', 'wporg' => 'https://profiles.wordpress.org/katzwebdesign/' ) ),
		array( 'id' => 'ian', 'slug' => 'ian-misner', 'login' => '', 'name' => 'Ian Misner', 'photo' => 'ian-misner.png', 'bio' => 'Ian is co-founder and GM of Kestrel.', 'side' => 'end', 'links' => array( 'wporg' => 'https://profiles.wordpress.org/ianmisner/' ) ),
	);
}

/**
 * Link to a co-host's episode archive (the speaker term), falling back to /co-host/<slug>/.
 *
 * @param string $slug Speaker term slug.
 */
function wppt_cohost_url( string $slug ): string {
	$link = get_term_link( $slug, 'speaker' );
	return is_wp_error( $link ) ? home_url( '/co-host/' . $slug . '/' ) : $link;
}

/**
 * One co-host card in the hero: photo toggle, bio, social links and episodes link.
 *
 * @param array $host Entry from wppt_hosts().
 */
function wppt_host_slot( array $host ): string {
	$id     = esc_attr( $host['id'] );
	$people = trailingslashit( get_theme_file_uri( 'assets/people' ) );
	$side   = $host['side'] ? ' data-side="' . esc_attr( $host['side'] ) . '"' : '';

	return '<div class="cds-host-slot" data-host="' . $id . '"' . $side . '><div class="cds-host__sheet">'
		. '<article class="cds-host"><button type="button" class="cds-host__toggle" aria-expanded="false" aria-controls="cds-host-swap-' . $id . '">'
		. '<span class="cds-host__name">' . esc_html( $host['name'] ) . '</span>'
		. '<img class="cds-host__photo" src="' . esc_url( $people . $host['photo'] ) . '" alt="" /></button></article>'
		. '<div class="cds-host__swap" id="cds-host-swap-' . $id . '" aria-hidden="true" inert>'
		. '<p class="cds-host__bio">' . esc_html( $host['bio'] ) . '</p>'
		. wppt_host_social_list( $host['slug'], $host['login'], $host['links'] )
		. '<a class="cds-host__cta" href="' . esc_url( wppt_cohost_url( $host['slug'] ) ) . '">See all of ' . esc_html( $host['name'] ) . '&#8217;s episodes</a>'
		. '</div></div></div>';
}

/**
 * Show X, LinkedIn and WordPress.org fields on user profiles, where the co-host links are kept.
 *
 * @param array<string, string> $methods Contact methods.
 */
function wppt_user_contactmethods( $methods ) {
	$methods['twitter']  = $methods['twitter'] ?? __( 'X username or URL', 'cds' );
	$methods['linkedin'] = $methods['linkedin'] ?? __( 'LinkedIn URL', 'cds' );
	$methods['wporg']    = __( 'WordPress.org username', 'cds' );
	return $methods;
}
add_filter( 'user_contactmethods', 'wppt_user_contactmethods' );

/**
 * Turn a stored profile value (full URL, @handle, or bare handle) into a link.
 *
 * @param string $value Stored value.
 * @param string $base  Profile base URL for bare handles.
 */
function wppt_host_social_url( string $value, string $base ): string {
	if ( '' === $value || preg_match( '#^https?://#i', $value ) ) {
		return $value;
	}
	if ( str_contains( $value, '/' ) ) {
		return 'https://' . ltrim( $value, '/' );
	}
	return $base . ltrim( $value, '@' );
}

/**
 * Build Plausible tagged-event CSS classes (matching `plausible-event-name--*` used across the theme).
 *
 * @param string                $event Event name (spaces become `+`).
 * @param array<string, string> $props Optional custom properties (`key => value`).
 */
function wppt_plausible_event_classes( string $event, array $props = array() ): string {
	$encode  = static function ( string $value ): string {
		return str_replace( ' ', '+', trim( $value ) );
	};
	$classes = array( 'plausible-event-name--' . $encode( $event ) );
	foreach ( $props as $key => $value ) {
		$key   = sanitize_key( $key );
		$value = trim( $value );
		if ( '' !== $key && '' !== $value ) {
			$classes[] = 'plausible-event-' . $key . '--' . $encode( $value );
		}
	}
	return implode( ' ', $classes );
}

/**
 * Social links for one co-host: the speaker term's fields, then the user's profile, then the theme's defaults.
 *
 * @param string                $slug     Speaker term slug.
 * @param string                $login    WordPress login of the co-host, if they have an account.
 * @param array<string, string> $defaults Links keyed by twitter, linkedin, wporg, website.
 */
function wppt_host_social_list( string $slug, string $login = '', array $defaults = array() ): string {
	$user = $login ? get_user_by( 'login', $login ) : false;
	$term = null;

	$read = static function ( string $key ) use ( $user, $slug, $defaults, &$term ): string {
		$term ??= get_term_by( 'slug', $slug, 'speaker' );
		$value  = $term instanceof WP_Term ? trim( (string) get_term_meta( $term->term_id, $key, true ) ) : '';
		if ( '' === $value && $user ) {
			$value = trim( (string) get_user_meta( $user->ID, $key, true ) );
		}
		if ( '' === $value && 'website' === $key && $user ) {
			$value = trim( (string) $user->user_url );
		}
		return '' !== $value ? $value : (string) ( $defaults[ $key ] ?? '' );
	};

	$site = $read( 'website' );
	if ( $term instanceof WP_Term && function_exists( 'wppt_speaker_website_href' ) ) {
		$pretty = wppt_speaker_website_href( $term );
		if ( '' !== $pretty ) {
			$site = $pretty;
		}
	}

	$name  = $user ? $user->display_name : ucwords( str_replace( '-', ' ', $slug ) );
	$links = array(
		'x'        => array( wppt_host_social_url( $read( 'twitter' ), 'https://x.com/' ), 'on X' ),
		'linkedin' => array( wppt_host_social_url( $read( 'linkedin' ), 'https://www.linkedin.com/in/' ), 'on LinkedIn' ),
		'wporg'    => array( wppt_host_social_url( $read( 'wporg' ), 'https://profiles.wordpress.org/' ), 'on WordPress.org' ),
		'site'     => array( $site, 'website' ),
	);

	$items = '';
	foreach ( $links as $network => list( $url, $label ) ) {
		if ( '' !== $url ) {
			$class_attr = '';
			if ( 'site' === $network && str_contains( $url, '/go/' ) ) {
				$class_attr = ' class="' . esc_attr(
					wppt_plausible_event_classes(
						'Profile Website Clicked',
						array(
							'speaker' => $slug,
						)
					)
				) . '"';
			}
			$items .= '<li><a' . $class_attr . ' data-network="' . esc_attr( $network ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $name . ' ' . $label ) . '"></a></li>';
		}
	}

	return $items ? '<ul class="cds-host__social">' . $items . '</ul>' : '';
}

/**
 * Shortcode for the saved homepage HTML block: [wppt_host_social slug="matt-cromwell"].
 *
 * @param array<string, string> $atts Shortcode attributes.
 */
function wppt_host_social_shortcode( $atts ): string {
	$atts = shortcode_atts(
		array(
			'slug' => '',
		),
		$atts,
		'wppt_host_social'
	);

	$slug  = sanitize_title( (string) $atts['slug'] );
	$host  = array_column( wppt_hosts(), null, 'slug' )[ $slug ] ?? array( 'login' => '', 'links' => array() );
	return wppt_host_social_list( $slug, $host['login'], $host['links'] );
}
add_shortcode( 'wppt_host_social', 'wppt_host_social_shortcode' );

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

/**
 * A same-origin profile photo stays. A remote avatar (Gravatar) is swapped
 * for the kit mark so the page does not request it.
 *
 * @param string $avatar      HTML img.
 * @param mixed  $id_or_email Unused.
 * @param int    $size        Unused.
 * @param string $default     Unused.
 * @param string $alt         Unused.
 * @param array  $args        Avatar args; url is the resolved src.
 * @return string
 */
function cds_avatar_placeholder_html( $avatar, $id_or_email, $size, $default, $alt, $args ) {
	unset( $size, $default, $alt );
	if ( ! is_string( $avatar ) || ! str_contains( $avatar, '<img' ) ) {
		return $avatar;
	}
	$mark   = get_theme_file_uri( 'assets/mark.svg' );
	$remote = isset( $args['url'] ) ? (string) $args['url'] : '';
	if ( $remote === '' || str_contains( $remote, $mark ) ) {
		return $avatar;
	}
	$home_host   = wp_parse_url( home_url(), PHP_URL_HOST );
	$remote_host = wp_parse_url( $remote, PHP_URL_HOST );
	if ( $home_host && $remote_host && strcasecmp( (string) $home_host, (string) $remote_host ) === 0 ) {
		return $avatar;
	}

	$replacement = $mark;
	$user        = null;
	$is_comment  = $id_or_email instanceof WP_Comment;
	if ( is_numeric( $id_or_email ) ) {
		$user = get_user_by( 'id', (int) $id_or_email );
	} elseif ( $id_or_email instanceof WP_User ) {
		$user = $id_or_email;
	} elseif ( $id_or_email instanceof WP_Post ) {
		$user = get_user_by( 'id', (int) $id_or_email->post_author );
	} elseif ( $is_comment ) {
		if ( ! empty( $id_or_email->user_id ) ) {
			$user = get_user_by( 'id', (int) $id_or_email->user_id );
		} elseif ( is_email( (string) $id_or_email->comment_author_email ) ) {
			$user = get_user_by( 'email', (string) $id_or_email->comment_author_email );
		}
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
	}

	/*
	 * Comment faces use Gravatar. A square portrait stored on the user
	 * (wppt_profile_photo) wins, so hosts are not stuck with a wide cutout.
	 */
	if ( $is_comment ) {
		$portrait = wppt_user_profile_photo_url( $user );
		if ( '' === $portrait ) {
			return $avatar;
		}
		$replacement = $portrait;
	} elseif ( $user instanceof WP_User ) {
		$people_uri = trailingslashit( get_theme_file_uri( 'assets/people' ) );
		$haystack   = strtolower( $user->display_name . ' ' . $user->user_login );
		if ( str_contains( $haystack, 'katie' ) ) {
			$replacement = $people_uri . 'katie-keith.png';
		} elseif ( str_contains( $haystack, 'matt' ) ) {
			$replacement = $people_uri . 'matt-cromwell.png';
		} elseif ( str_contains( $haystack, 'zack' ) ) {
			$replacement = $people_uri . 'zack-katz.png';
		} elseif ( str_contains( $haystack, 'ian' ) ) {
			$replacement = $people_uri . 'ian-misner.png';
		} elseif ( str_contains( $haystack, 'amber' ) ) {
			$replacement = $people_uri . 'amber-hinds.png';
		}
	}

	$avatar = preg_replace( '/\s+srcset=("|\')(.*?)\\1/i', '', $avatar );
	$avatar = preg_replace( '/\s+sizes=("|\')(.*?)\\1/i', '', $avatar );
	$avatar = preg_replace(
		'/src=("|\')(.*?)\\1/i',
		'src=$1' . esc_url( $replacement ) . '$1',
		$avatar,
		1
	);
	return $avatar;
}
add_filter( 'get_avatar', 'cds_avatar_placeholder_html', 10, 6 );

/**
 * Square portrait stored on the user, when one is set.
 *
 * @param WP_User|null $user User, or null.
 * @return string Attachment URL, or an empty string.
 */
function wppt_user_profile_photo_url( $user ) {
	if ( ! $user instanceof WP_User ) {
		return '';
	}
	$photo_id = (int) get_user_meta( $user->ID, 'wppt_profile_photo', true );
	if ( $photo_id < 1 ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $photo_id, 'medium' );
	return is_string( $url ) ? $url : '';
}

/**
 * Whether this comment was written by the post's author.
 *
 * @param WP_Comment $comment Comment.
 * @return bool
 */
function wppt_comment_is_post_author( $comment ) {
	$post = get_post( (int) $comment->comment_post_ID );
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	if ( (int) $comment->user_id > 0 && (int) $comment->user_id === (int) $post->post_author ) {
		return true;
	}
	$email        = strtolower( trim( (string) $comment->comment_author_email ) );
	$author_email = strtolower( trim( (string) get_the_author_meta( 'user_email', (int) $post->post_author ) ) );
	return '' !== $email && $email === $author_email;
}

/**
 * Comment count in the article byline. Hidden when the post has no comments.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function wppt_article_comment_indicator( $post ) {
	$count = (int) get_comments_number( $post );
	if ( $count < 1 ) {
		return '';
	}
	$label = sprintf(
		/* translators: %s: number of comments. */
		_n( '%s comment', '%s comments', $count, 'cds' ),
		number_format_i18n( $count )
	);
	return sprintf(
		'<span class="wppt-article-hero__dot" aria-hidden="true">·</span><a class="wppt-article-hero__comments" href="%1$s">%2$s<span>%3$s</span></a>',
		esc_url( get_permalink( $post ) . '#comments' ),
		cds_article_svg_icon( 'message', 'wppt-meta-icon' ),
		esc_html( $label )
	);
}

/**
 * Mark comments written by the post author.
 *
 * @param string[]   $classes    Comment classes.
 * @param string[]   $css_class  Unused.
 * @param string     $comment_id Unused.
 * @param WP_Comment $comment    Comment.
 * @param int|WP_Post $post      Unused.
 * @return string[]
 */
function wppt_comment_author_class( $classes, $css_class, $comment_id, $comment, $post ) {
	unset( $css_class, $comment_id, $post );
	if ( $comment instanceof WP_Comment && wppt_comment_is_post_author( $comment ) ) {
		$classes[] = 'wppt-is-post-author';
	}
	return $classes;
}
add_filter( 'comment_class', 'wppt_comment_author_class', 10, 5 );

/**
 * "Author" badge beside the commenter's name when they wrote the post.
 *
 * @param string   $content  Rendered block HTML.
 * @param array    $block    Parsed block.
 * @param WP_Block $instance Block instance.
 * @return string
 */
function wppt_comment_author_badge( $content, $block, $instance ) {
	if ( 'core/comment-author-name' !== ( $block['blockName'] ?? '' ) || ! $instance instanceof WP_Block ) {
		return $content;
	}
	$comment_id = (int) ( $instance->context['commentId'] ?? 0 );
	$comment    = $comment_id > 0 ? get_comment( $comment_id ) : null;
	if ( ! $comment instanceof WP_Comment || ! wppt_comment_is_post_author( $comment ) ) {
		return $content;
	}
	$badge = '<span class="wppt-comment__author-badge">' . esc_html__( 'Author', 'cds' ) . '</span>';
	$next  = preg_replace( '/<\/(div|p|h[1-6])>\s*$/', $badge . '</$1>', $content, 1 );
	return is_string( $next ) ? $next : $content;
}
add_filter( 'render_block', 'wppt_comment_author_badge', 10, 3 );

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

require_once get_theme_file_path( 'inc/sponsor.php' );

