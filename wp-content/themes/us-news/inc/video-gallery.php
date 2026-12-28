<?php
/**
 * Video gallery for pages using the "Video Gallery" template.
 *
 * Editors manage the list in the "Videos" meta box on the page edit screen:
 * one row per video (title + YouTube link), add / remove / reorder.
 * Stored in post meta `usnews_videos` as [ [ 'title' => ..., 'id' => YouTube ID ], ... ].
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_VIDEOS_META     = 'usnews_videos';
const USNEWS_VIDEOS_TEMPLATE = 'template-video-gallery.php';

/**
 * Extract an 11-char YouTube ID from a URL or a bare ID.
 *
 * Accepts youtube.com/watch?v=, youtu.be/, /embed/, /shorts/, /live/ and bare IDs.
 *
 * @param string $value URL or ID.
 * @return string ID or ''.
 */
function usnews_youtube_id( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $value ) ) {
		return $value;
	}
	if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $value, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Videos saved on a page.
 *
 * @param int $post_id Page id.
 * @return array[] Each: title, id.
 */
function usnews_get_videos( $post_id ) {
	$videos = get_post_meta( $post_id, USNEWS_VIDEOS_META, true );
	if ( ! is_array( $videos ) ) {
		return array();
	}
	return array_values(
		array_filter(
			$videos,
			static function ( $v ) {
				return is_array( $v ) && ! empty( $v['id'] ) && preg_match( '/^[A-Za-z0-9_-]{11}$/', $v['id'] );
			}
		)
	);
}

/**
 * Register meta so it is typed and protected.
 */
function usnews_register_video_meta() {
	register_post_meta(
		'page',
		USNEWS_VIDEOS_META,
		array(
			'type'          => 'array',
			'single'        => true,
			'show_in_rest'  => false,
			'auth_callback' => static function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		)
	);
}
add_action( 'init', 'usnews_register_video_meta' );

/**
 * Meta box on pages.
 */
function usnews_video_meta_box() {
	add_meta_box(
		'usnews-videos',
		__( 'Videos (Video Gallery template)', 'us-news' ),
		'usnews_video_meta_box_render',
		'page',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_page', 'usnews_video_meta_box' );

/**
 * One editable row.
 *
 * @param string     $index Row index or "__i__" for the JS template.
 * @param array|null $video title, id.
 */
function usnews_video_row( $index, $video = null ) {
	$title = $video['title'] ?? '';
	$id    = $video['id'] ?? '';
	$url   = $id ? 'https://www.youtube.com/watch?v=' . $id : '';
	$name  = 'usnews_videos[' . $index . ']';
	?>
	<li class="usnews-video-row" data-row>
		<span class="usnews-video-row__thumb">
			<?php if ( $id ) : ?>
				<img src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $id . '/mqdefault.jpg' ); ?>" alt="">
			<?php endif; ?>
		</span>
		<span class="usnews-video-row__fields">
			<input type="text" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php esc_attr_e( 'Video title', 'us-news' ); ?>" class="widefat">
			<input type="url" name="<?php echo esc_attr( $name . '[url]' ); ?>" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.youtube.com/watch?v=…" class="widefat" data-url>
		</span>
		<span class="usnews-video-row__actions">
			<button type="button" class="button-link" data-up aria-label="<?php esc_attr_e( 'Move up', 'us-news' ); ?>">&uarr;</button>
			<button type="button" class="button-link" data-down aria-label="<?php esc_attr_e( 'Move down', 'us-news' ); ?>">&darr;</button>
			<button type="button" class="button-link button-link-delete" data-remove><?php esc_html_e( 'Remove', 'us-news' ); ?></button>
		</span>
	</li>
	<?php
}

/**
 * Meta box markup.
 *
 * @param WP_Post $post Page.
 */
function usnews_video_meta_box_render( $post ) {
	wp_nonce_field( 'usnews_videos_save', 'usnews_videos_nonce' );
	$videos   = usnews_get_videos( $post->ID );
	$template = get_page_template_slug( $post );
	?>
	<div class="usnews-videos-box">
		<?php if ( USNEWS_VIDEOS_TEMPLATE !== $template ) : ?>
			<p class="usnews-videos-box__notice">
				<?php esc_html_e( 'These videos are shown only when this page uses the "Video Gallery" template (Page settings → Template).', 'us-news' ); ?>
			</p>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'Paste a YouTube link for each video. The first video is shown in the large player. Use the arrows to change the order.', 'us-news' ); ?></p>
		<ol class="usnews-video-list" data-list>
			<?php
			foreach ( $videos as $i => $video ) {
				usnews_video_row( (string) $i, $video );
			}
			?>
		</ol>
		<p><button type="button" class="button" data-add><?php esc_html_e( '+ Add video', 'us-news' ); ?></button></p>
		<script type="text/html" id="tmpl-usnews-video-row"><?php usnews_video_row( '__i__' ); ?></script>
	</div>
	<?php
}

/**
 * Save the meta box.
 *
 * @param int $post_id Page id.
 */
function usnews_video_meta_box_save( $post_id ) {
	if ( ! isset( $_POST['usnews_videos_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['usnews_videos_nonce'] ) ), 'usnews_videos_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$raw    = isset( $_POST['usnews_videos'] ) && is_array( $_POST['usnews_videos'] ) ? wp_unslash( $_POST['usnews_videos'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
	$videos = usnews_sanitize_videos( $raw );

	if ( $videos ) {
		update_post_meta( $post_id, USNEWS_VIDEOS_META, $videos );
	} else {
		delete_post_meta( $post_id, USNEWS_VIDEOS_META );
	}
}
add_action( 'save_post_page', 'usnews_video_meta_box_save' );

/**
 * Sanitize submitted rows: keep rows with a valid YouTube link, in order.
 *
 * @param array $raw Rows with title + url.
 * @return array[]
 */
function usnews_sanitize_videos( $raw ) {
	$videos = array();
	foreach ( (array) $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = usnews_youtube_id( $row['url'] ?? ( $row['id'] ?? '' ) );
		if ( ! $id ) {
			continue;
		}
		$videos[] = array(
			'title' => sanitize_text_field( (string) ( $row['title'] ?? '' ) ),
			'id'    => $id,
		);
	}
	return $videos;
}

/**
 * Admin assets for the page editor.
 *
 * @param string $hook Admin page hook.
 */
function usnews_video_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'page' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_style( 'usnews-admin-videos', USNEWS_URI . '/assets/css/admin-videos.css', array(), USNEWS_VERSION );
	wp_enqueue_script( 'usnews-admin-videos', USNEWS_URI . '/assets/js/admin-videos.js', array(), USNEWS_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'usnews_video_admin_assets' );
