<?php
/**
 * Pinned posts in wp-admin (Posts list).
 *
 * The homepage hero shows pinned posts first (core "sticky" posts, the
 * "Ghim lên đầu trang blog" checkbox), then the newest posts; see
 * usnews_hero_cards(). This file makes the pinned state visible and quick to
 * change in Posts > All Posts:
 *   - a "Ghim" column with a one-click pin / unpin toggle
 *   - an "Trên Hero" mark on the posts the hero currently shows
 * and enforces a limit of USNEWS_PIN_LIMIT (4) pinned posts, whatever screen
 * the pin comes from (post editor, Quick / Bulk Edit, the column toggle).
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_HERO_COUNT = 4;
const USNEWS_PIN_LIMIT  = 4;

/**
 * Pinned posts that count toward the limit: existing, not trashed.
 *
 * @param array|null $ids Sticky IDs (default: the saved option).
 * @return int[]
 */
function usnews_pinned_ids_counted( $ids = null ) {
	$ids = null === $ids ? (array) get_option( 'sticky_posts', array() ) : (array) $ids;
	$out = array();
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
		$status = $id ? get_post_status( $id ) : false;
		if ( $status && 'trash' !== $status ) {
			$out[] = $id;
		}
	}
	return $out;
}

/**
 * Whether one more post can be pinned.
 *
 * @return bool
 */
function usnews_pin_has_room() {
	return count( usnews_pinned_ids_counted() ) < USNEWS_PIN_LIMIT;
}

/**
 * Message shown whenever the limit blocks a pin.
 *
 * @return string
 */
function usnews_pin_limit_message() {
	return sprintf( 'Chỉ được ghim tối đa %d bài. Hãy bỏ ghim một bài khác trước (Bài viết > Tất cả bài viết, cột "Ghim").', USNEWS_PIN_LIMIT );
}

/**
 * Hard limit on the sticky_posts option: an update that would add pins
 * beyond the limit keeps the old list (removing pins is always allowed).
 * Covers every path, incl. Quick Edit, Bulk Edit and stick_post().
 *
 * @param mixed $value New value.
 * @param mixed $old   Old value.
 * @return mixed
 */
function usnews_pin_limit_guard( $value, $old ) {
	$new_ids = usnews_pinned_ids_counted( $value );
	$old_ids = usnews_pinned_ids_counted( $old );
	if ( count( $new_ids ) > USNEWS_PIN_LIMIT && count( $new_ids ) > count( $old_ids ) ) {
		usnews_pin_flag_blocked();
		return $old;
	}
	return $value;
}
add_filter( 'pre_update_option_sticky_posts', 'usnews_pin_limit_guard', 10, 2 );

/**
 * Remember that a pin was blocked, to show a notice on the next admin page
 * (Quick / Bulk Edit save via AJAX or redirect, so no direct feedback).
 */
function usnews_pin_flag_blocked() {
	$user = get_current_user_id();
	if ( $user ) {
		set_transient( 'usnews_pin_blocked_' . $user, 1, 5 * MINUTE_IN_SECONDS );
	}
}

/**
 * Block editor / REST: refuse the save with a visible error when the
 * "Ghim lên đầu trang blog" checkbox would exceed the limit.
 *
 * @param stdClass|WP_Error $prepared Prepared post.
 * @param WP_REST_Request   $request  Request.
 * @return stdClass|WP_Error
 */
function usnews_pin_limit_rest( $prepared, $request ) {
	if ( is_wp_error( $prepared ) || ! isset( $request['sticky'] ) || ! rest_sanitize_boolean( $request['sticky'] ) ) {
		return $prepared;
	}
	$id = isset( $request['id'] ) ? (int) $request['id'] : 0;
	if ( $id && is_sticky( $id ) ) {
		return $prepared;
	}
	if ( ! usnews_pin_has_room() ) {
		return new WP_Error( 'usnews_pin_limit', usnews_pin_limit_message(), array( 'status' => 400 ) );
	}
	return $prepared;
}
add_filter( 'rest_pre_insert_post', 'usnews_pin_limit_rest', 10, 2 );

/**
 * Whether the current user may pin / unpin this post (same rule as core:
 * stickiness needs edit_others_posts).
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function usnews_can_pin( $post_id ) {
	return current_user_can( 'edit_others_posts' ) && current_user_can( 'edit_post', $post_id );
}

/**
 * IDs of the posts the hero currently shows (pinned first, then newest).
 *
 * @return int[]
 */
function usnews_hero_post_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = usnews_pinned_post_ids( USNEWS_HERO_COUNT );
		if ( count( $ids ) < USNEWS_HERO_COUNT ) {
			$ids = array_merge(
				$ids,
				array_map(
					'intval',
					get_posts(
						array(
							'post_type'           => 'post',
							'post_status'         => 'publish',
							'posts_per_page'      => USNEWS_HERO_COUNT - count( $ids ),
							'post__not_in'        => $ids,
							'ignore_sticky_posts' => true,
							'no_found_rows'       => true,
							'fields'              => 'ids',
						)
					)
				)
			);
		}
	}
	return $ids;
}

/**
 * Add the column after the title.
 *
 * @param array $columns Columns.
 * @return array
 */
function usnews_pin_column( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['usnews_pin'] = '<span class="dashicons dashicons-sticky" aria-hidden="true"></span><span class="usnews-pin-col-label">Ghim</span>';
		}
	}
	return $out;
}
add_filter( 'manage_post_posts_columns', 'usnews_pin_column' );

/**
 * Column content: toggle button + "Trên Hero" mark.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function usnews_pin_column_content( $column, $post_id ) {
	if ( 'usnews_pin' !== $column ) {
		return;
	}
	$pinned  = is_sticky( $post_id );
	$in_hero = 'publish' === get_post_status( $post_id ) && in_array( (int) $post_id, usnews_hero_post_ids(), true );
	$label   = $pinned ? 'Bỏ ghim' : 'Ghim lên Hero';
	$title   = get_the_title( $post_id );

	if ( ! $pinned && usnews_can_pin( $post_id ) && ! usnews_pin_has_room() ) {
		printf(
			'<span class="usnews-pin is-disabled" title="%1$s"><span class="dashicons dashicons-sticky" aria-hidden="true"></span><span class="usnews-pin__text">Ghim</span><span class="screen-reader-text">%1$s</span></span>',
			esc_attr( sprintf( 'Đã đủ %d bài ghim. Bỏ ghim một bài khác để ghim bài này.', USNEWS_PIN_LIMIT ) )
		);
	} elseif ( usnews_can_pin( $post_id ) ) {
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'usnews_toggle_pin',
					'post'   => (int) $post_id,
				),
				admin_url( 'admin-post.php' )
			),
			'usnews_toggle_pin_' . $post_id
		);
		printf(
			'<a class="usnews-pin%1$s" href="%2$s" aria-label="%3$s" title="%4$s"><span class="dashicons dashicons-sticky" aria-hidden="true"></span><span class="usnews-pin__text">%5$s</span></a>',
			$pinned ? ' is-pinned' : '',
			esc_url( $url ),
			esc_attr( $label . ': ' . $title ),
			esc_attr( $label ),
			$pinned ? 'Đã ghim' : 'Ghim'
		);
	} elseif ( $pinned ) {
		echo '<span class="usnews-pin is-pinned"><span class="dashicons dashicons-sticky" aria-hidden="true"></span><span class="usnews-pin__text">Đã ghim</span></span>';
	} else {
		echo '<span class="screen-reader-text">Chưa ghim</span>';
	}

	if ( $in_hero ) {
		echo '<span class="usnews-pin-hero" title="Bài này đang hiện ở khối nổi bật đầu trang chủ">Trên Hero</span>';
	}
}
add_action( 'manage_post_posts_custom_column', 'usnews_pin_column_content', 10, 2 );

/**
 * Toggle handler (admin-post.php?action=usnews_toggle_pin).
 */
function usnews_toggle_pin() {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- verified below.
	check_admin_referer( 'usnews_toggle_pin_' . $post_id );

	if ( ! $post_id || 'post' !== get_post_type( $post_id ) || ! usnews_can_pin( $post_id ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to edit this post.' ), 403 );
	}

	if ( is_sticky( $post_id ) ) {
		unstick_post( $post_id );
		$done = 'unpinned';
	} elseif ( ! usnews_pin_has_room() ) {
		$done = 'limit';
	} else {
		stick_post( $post_id );
		$done = 'pinned';
	}

	$back = wp_get_referer();
	if ( ! $back ) {
		$back = admin_url( 'edit.php' );
	}
	wp_safe_redirect( add_query_arg( 'usnews_pin', $done, remove_query_arg( 'usnews_pin', $back ) ) );
	exit;
}
add_action( 'admin_post_usnews_toggle_pin', 'usnews_toggle_pin' );

/**
 * Notice after a toggle, plus a short hint on how the hero picks posts.
 */
function usnews_pin_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-post' !== $screen->id ) {
		return;
	}
	$done = isset( $_GET['usnews_pin'] ) ? sanitize_key( $_GET['usnews_pin'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- display only.
	$user = get_current_user_id();
	if ( 'limit' === $done || ( $user && get_transient( 'usnews_pin_blocked_' . $user ) ) ) {
		delete_transient( 'usnews_pin_blocked_' . $user );
		printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( usnews_pin_limit_message() ) );
	}
	if ( 'pinned' === $done || 'unpinned' === $done ) {
		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			'pinned' === $done ? 'Đã ghim bài viết. Bài được ghim hiện ở khối nổi bật đầu trang chủ.' : 'Đã bỏ ghim bài viết.'
		);
	}
	$pinned = count( usnews_pinned_ids_counted() );
	if ( $pinned > USNEWS_PIN_LIMIT ) {
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html( sprintf( 'Đang có %1$d bài được ghim (giới hạn là %2$d), từ trước khi có giới hạn. Trang chủ chỉ hiện %2$d bài ghim mới nhất; hãy bỏ ghim các bài cũ.', $pinned, USNEWS_PIN_LIMIT ) )
		);
	}
}
add_action( 'admin_notices', 'usnews_pin_notice' );

/**
 * Column styles on the Posts list only.
 */
function usnews_pin_column_styles() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-post' !== $screen->id ) {
		return;
	}
	?>
	<style>
		.fixed .column-usnews_pin { width: 112px; }
		.column-usnews_pin .usnews-pin-col-label { margin-left: 2px; }
		.usnews-pin { display: inline-flex; align-items: center; gap: 2px; padding: 2px 8px 2px 4px; border: 1px solid #c3c4c7; border-radius: 12px; color: #50575e; text-decoration: none; font-size: 12px; line-height: 18px; }
		.usnews-pin .dashicons { width: 18px; height: 18px; font-size: 16px; line-height: 18px; color: #8c8f94; }
		a.usnews-pin:hover, a.usnews-pin:focus { border-color: #354b9c; color: #354b9c; }
		a.usnews-pin:hover .dashicons { color: #354b9c; }
		.usnews-pin.is-pinned { background: #354b9c; border-color: #354b9c; color: #fff; }
		.usnews-pin.is-pinned .dashicons { color: #fff; }
		a.usnews-pin.is-pinned:hover, a.usnews-pin.is-pinned:focus { background: #283a7a; color: #fff; }
		a.usnews-pin.is-pinned:hover .dashicons { color: #fff; }
		.usnews-pin.is-disabled { opacity: .5; cursor: not-allowed; }
		.usnews-pin-hero { display: inline-block; margin-top: 4px; padding: 0 6px; background: #fcf0d4; border-radius: 3px; color: #7a5300; font-size: 11px; line-height: 18px; }
		@media screen and (max-width: 782px) { .column-usnews_pin .usnews-pin-col-label { display: none; } }
	</style>
	<?php
}
add_action( 'admin_head', 'usnews_pin_column_styles' );

/**
 * Drop ?usnews_pin=… from the address bar after the notice is shown.
 *
 * @param string[] $args Removable query args.
 * @return string[]
 */
function usnews_pin_removable_args( $args ) {
	$args[] = 'usnews_pin';
	return $args;
}
add_filter( 'removable_query_args', 'usnews_pin_removable_args' );
