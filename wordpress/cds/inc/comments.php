<?php
/**
 * Avatars, user profile photos, and blog comment helpers.
 *
 * @package cds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
