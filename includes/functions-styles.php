<?php
/*
	tab output on settings page
*/

/**
 * Declare the Namespace.
 *
 * @since 1.0.0
 */
namespace azurecurve\BBCode;

/**
 * Prevent direct access.
 */
if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Register admin styles.
 *
 * @since 2.0.0
 */
function register_admin_styles() {
	wp_register_style( PLUGIN_HYPHEN . '-admin-styles', esc_url_raw( plugins_url( '../assets/css/admin.css', __FILE__ ) ), array(), '1.0.0' );
	wp_register_style( 'azrcrv-admin-standard-styles', esc_url_raw( plugins_url( '../assets/css/admin-standard.css', __FILE__ ) ), array(), '22.3.2' );
	wp_register_style( 'azrcrv-pluginmenu-admin-styles', esc_url_raw( plugins_url( '../assets/css/admin-pluginmenu.css', __FILE__ ) ), array(), '22.3.2' );
}

/**
 * Enqueue admin styles.
 *
 * @since 2.0.0
 */
function enqueue_admin_styles() {
	global $pagenow;

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['page'] ) && ( $_GET['page'] == PLUGIN_HYPHEN || $_GET['page'] == 'azrcrv-plugin-menu' ) ) {
		wp_enqueue_style( PLUGIN_HYPHEN . '-admin-styles' );
		wp_enqueue_style( 'azrcrv-admin-standard-styles' );
		wp_enqueue_style( 'azrcrv-pluginmenu-admin-styles' );
	}
}

/**
 * Register front end styles.
 *
 * @since 2.0.0
 */
function register_frontend_styles() {
	wp_register_style( PLUGIN_HYPHEN . '-styles', esc_url_raw( plugins_url( '../assets/css/styles.css', __FILE__ ) ), array(), '2.0.0' );
}

/**
 * Enqueue front end styles.
 *
 * @since 2.0.0
 */
function enqueue_frontend_styles() {
	wp_enqueue_style( PLUGIN_HYPHEN . '-styles' );
}

/**
 * List of bbcode shortcode tags handled by this plugin.
 *
 * Extracted to its own function so the list has a single source of truth
 * and can be reused by both the post-content check and the comment-content
 * check(s).
 *
 * @since 2.1.0
 *
 * @return array Array of shortcode tags (without brackets).
 */
function get_bbcode_shortcode_tags() {
	return array(
		'b',
		'B',
		'i',
		'I',
		'u',
		'U',
		'ol',
		'OL',
		'ul',
		'UL',
		'li',
		'LI',
		'table',
		'TABLE',
		'tr',
		'TR',
		'th',
		'TH',
		'td',
		'TD',
		'strike',
		'STRIKE',
		's',
		'S',
		'url',
		'URL',
		'link',
		'LINK',
		'color',
		'COLOR',
		'colour',
		'COLOUR',
		'q',
		'Q',
		'quote',
		'QUOTE',
		'blockquote',
		'BLOCKQUOTE',
		'code',
		'CODE',
		'img',
		'IMG',
		'centre',
		'CENTRE',
		'center',
		'CENTER',
	);
}

/**
 * Check a block of content (post content, comment content, etc.) for the
 * presence of any bbcode shortcode tag.
 *
 * @since 2.1.0
 *
 * @param string $content Content to search.
 * @return bool True if a bbcode shortcode tag is present in the content.
 */
function content_has_bbcode_shortcode( $content ) {
	if ( empty( $content ) ) {
		return false;
	}

	foreach ( get_bbcode_shortcode_tags() as $shortcode ) {
		if ( has_shortcode( $content, $shortcode ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Check if shortcode on current page and then load css and jqeury.
 *
 * Checks both the post content of each queried post AND the approved
 * comments left on each of those posts, since bbcode used only within a
 * comment (and not the post content itself) would previously not trigger
 * loading of the stylesheet, leaving the bbcode rendered but unstyled.
 *
 * @since 1.0.0
 */
function check_for_shortcode( $posts ) {
	if ( empty( $posts ) ) {
		return $posts;
	}

	// loop through posts.
	$found = false;
	foreach ( $posts as $post ) {
		// check the post content for a bbcode shortcode.
		if ( content_has_bbcode_shortcode( $post->post_content ) ) {
			$found = true;
			// break loop as shortcode found in page content.
			break;
		}

		// also check comments left on this post; skip the extra query when
		// there are no comments at all.
		if ( ! empty( $post->comment_count ) ) {
			$comments = get_comments(
				array(
					'post_id' => $post->ID,
					'status'  => 'approve',
					// no 'number' set intentionally, so ALL comments are
					// checked, including those on later pages of
					// paginated/threaded comment lists.
				)
			);

			foreach ( $comments as $comment ) {
				if ( content_has_bbcode_shortcode( $comment->comment_content ) ) {
					$found = true;
					// break both loops as shortcode found in a comment.
					break 2;
				}
			}
		}
	}

	if ( $found ) {
		// as shortcode found call functions to load css and jquery.
		enqueue_frontend_styles();
	}
	return $posts;
}

/**
 * Fallback safeguard for comments: some themes/plugins render comments
 * outside of the standard `the_posts` query flow (e.g. AJAX-loaded comment
 * threads, custom comment templates that bypass the main query object).
 * This filter re-checks each individual comment as it is actually rendered
 * and enqueues the stylesheet if it was missed by check_for_shortcode().
 *
 * Hooked at priority 5, i.e. before WordPress core's own `do_shortcode`
 * callback on `comment_text` (priority 11), so that the shortcode tags are
 * still present in $comment_text when has_shortcode() looks for them.
 *
 * @since 2.1.0
 *
 * @param string $comment_text Comment text prior to do_shortcode being applied.
 * @return string Unmodified comment text (this filter never alters content).
 */
function enqueue_styles_if_comment_has_shortcode( $comment_text ) {
	if ( content_has_bbcode_shortcode( $comment_text ) ) {
		enqueue_frontend_styles();

		// if wp_head has already fired, the enqueue above is too late for
		// the style tag to be printed in <head>; flag it so it can be
		// printed as a fallback in wp_footer instead.
		if ( did_action( 'wp_head' ) ) {
			$GLOBALS['azrcrv_bbcode_footer_style_needed'] = true;
		}
	}

	return $comment_text;
}

/**
 * Fallback output of the frontend stylesheet in the footer, for the rare
 * case where bbcode was only detected in a comment after wp_head had
 * already printed the page's enqueued styles.
 *
 * @since 2.1.0
 */
function maybe_print_footer_styles() {
	if ( empty( $GLOBALS['azrcrv_bbcode_footer_style_needed'] ) ) {
		return;
	}

	// don't print twice if it somehow already made it out.
	if ( wp_style_is( PLUGIN_HYPHEN . '-styles', 'done' ) ) {
		return;
	}

	wp_print_styles( array( PLUGIN_HYPHEN . '-styles' ) );
}
