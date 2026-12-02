<?php
/**
 * Co-host roster, hero slots, social profiles, and Plausible event helpers.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
