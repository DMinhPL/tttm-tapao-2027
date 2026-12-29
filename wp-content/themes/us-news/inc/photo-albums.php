<?php
/**
 * Photo albums (Thư viện › Hình ảnh).
 *
 * Structure: a parent page "Hình ảnh" (template "Photo Albums") lists its
 * child pages; each child page is one album (template "Photo Album") whose
 * photos are picked from the Media Library in the "Ảnh trong album" meta box.
 * Stored in post meta `usnews_photos` as an ordered list of attachment IDs.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_PHOTOS_META      = 'usnews_photos';
const USNEWS_ALBUM_TEMPLATE   = 'template-photo-album.php';
const USNEWS_ALBUMS_TEMPLATE  = 'template-photo-albums.php';
const USNEWS_ALBUMS_PER_PAGE  = 12;

/**
 * Photo attachment IDs of an album, in order, images only.
 *
 * @param int $post_id Page id.
 * @return int[]
 */
function usnews_get_photos( $post_id ) {
	$ids = get_post_meta( $post_id, USNEWS_PHOTOS_META, true );
	if ( ! is_array( $ids ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'intval', $ids ), 'wp_attachment_is_image' ) );
}

/**
 * Sanitize a list/CSV of attachment IDs: unique images, order kept.
 *
 * @param mixed $raw Array or comma separated string.
 * @return int[]
 */
function usnews_sanitize_photo_ids( $raw ) {
	$ids = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
	$ids = array_unique( array_filter( array_map( 'absint', $ids ) ) );
	return array_values( array_filter( $ids, 'wp_attachment_is_image' ) );
}

/**
 * Album cover: featured image, else the first photo.
 *
 * @param int $post_id Album page id.
 * @return int Attachment id or 0.
 */
function usnews_album_cover_id( $post_id ) {
	$thumb = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb ) {
		return $thumb;
	}
	$photos = usnews_get_photos( $post_id );
	return $photos ? $photos[0] : 0;
}

/**
 * Albums (published child pages) of a parent page, newest first.
 *
 * @param int $parent_id Parent page id.
 * @param int $per_page  Albums per page.
 * @param int $paged     Page number.
 * @return WP_Query
 */
function usnews_album_query( $parent_id, $per_page = USNEWS_ALBUMS_PER_PAGE, $paged = 1 ) {
	return new WP_Query(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_parent'    => (int) $parent_id,
			'posts_per_page' => (int) $per_page,
			'paged'          => max( 1, (int) $paged ),
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
		)
	);
}

/**
 * Register meta so it is typed and protected.
 */
function usnews_register_photo_meta() {
	register_post_meta(
		'page',
		USNEWS_PHOTOS_META,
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
add_action( 'init', 'usnews_register_photo_meta' );

/**
 * Meta box on pages.
 */
function usnews_photo_meta_box() {
	add_meta_box(
		'usnews-photos',
		'Ảnh trong album',
		'usnews_photo_meta_box_render',
		'page',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_page', 'usnews_photo_meta_box' );

/**
 * Meta box markup.
 *
 * @param WP_Post $post Page.
 */
function usnews_photo_meta_box_render( $post ) {
	wp_nonce_field( 'usnews_photos_save', 'usnews_photos_nonce' );
	$ids = usnews_get_photos( $post->ID );
	?>
	<div class="usnews-photos-box" data-photos-box>
		<p class="description">Bấm "Thêm ảnh" để chọn hoặc tải ảnh lên (chọn được nhiều ảnh một lúc). Kéo thả để sắp xếp. Ảnh đầu tiên làm ảnh bìa nếu trang không có Featured image.</p>
		<input type="hidden" name="usnews_photos" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" data-photos-input>
		<ul class="usnews-photo-list" data-photos-list>
			<?php foreach ( $ids as $id ) : ?>
				<li class="usnews-photo" data-id="<?php echo (int) $id; ?>">
					<?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?>
					<button type="button" class="usnews-photo__remove" data-photo-remove aria-label="Xóa ảnh">&times;</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p>
			<button type="button" class="button button-primary" data-photos-add>+ Thêm ảnh</button>
			<button type="button" class="button-link button-link-delete" data-photos-clear<?php echo $ids ? '' : ' hidden'; ?>>Xóa tất cả</button>
			<span class="usnews-photos-box__count" data-photos-count><?php echo $ids ? esc_html( count( $ids ) . ' ảnh' ) : ''; ?></span>
		</p>
	</div>
	<?php
}

/**
 * Save the meta box.
 *
 * @param int $post_id Page id.
 */
function usnews_photo_meta_box_save( $post_id ) {
	if ( ! isset( $_POST['usnews_photos_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['usnews_photos_nonce'] ) ), 'usnews_photos_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$ids = usnews_sanitize_photo_ids( isset( $_POST['usnews_photos'] ) ? sanitize_text_field( wp_unslash( $_POST['usnews_photos'] ) ) : '' );
	if ( $ids ) {
		update_post_meta( $post_id, USNEWS_PHOTOS_META, $ids );
	} else {
		delete_post_meta( $post_id, USNEWS_PHOTOS_META );
	}
}
add_action( 'save_post_page', 'usnews_photo_meta_box_save' );

/**
 * Admin assets for the page editor.
 *
 * @param string $hook Admin page hook.
 */
function usnews_photo_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'page' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'usnews-admin-photos', USNEWS_URI . '/assets/css/admin-photos.css', array(), USNEWS_VERSION );
	wp_enqueue_script( 'usnews-admin-photos', USNEWS_URI . '/assets/js/admin-photos.js', array( 'jquery', 'jquery-ui-sortable' ), USNEWS_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'usnews_photo_admin_assets' );

/**
 * "Album" box on the album index page (template Photo Albums, e.g. Hình ảnh):
 * lists its child albums and offers a pre-filled "new album" link.
 */
function usnews_albums_meta_box() {
	add_meta_box( 'usnews-albums', 'Album', 'usnews_albums_meta_box_render', 'page', 'normal', 'high' );
}
add_action( 'add_meta_boxes_page', 'usnews_albums_meta_box' );

/**
 * URL that creates a new album page under $parent_id (parent + template preset).
 *
 * @param int $parent_id Album index page id.
 * @return string
 */
function usnews_new_album_url( $parent_id ) {
	return add_query_arg(
		array(
			'post_type'           => 'page',
			'usnews_album_parent' => (int) $parent_id,
		),
		admin_url( 'post-new.php' )
	);
}

/**
 * Album box markup.
 *
 * @param WP_Post $post Album index page.
 */
function usnews_albums_meta_box_render( $post ) {
	$albums = get_posts(
		array(
			'post_type'      => 'page',
			'post_parent'    => $post->ID,
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => 100,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
		)
	);
	$labels = array(
		'publish' => 'Đã đăng',
		'future'  => 'Hẹn giờ',
		'draft'   => 'Bản nháp',
		'pending' => 'Chờ duyệt',
		'private' => 'Riêng tư',
	);
	?>
	<div class="usnews-albums-box">
		<p class="usnews-albums-box__actions">
			<?php if ( 'auto-draft' !== $post->post_status && current_user_can( 'publish_pages' ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( usnews_new_album_url( $post->ID ) ); ?>">+ Thêm album mới</a>
			<?php endif; ?>
			<?php if ( 'publish' === $post->post_status ) : ?>
				<a class="button" href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener">Xem trang <?php echo esc_html( get_the_title( $post ) ); ?> ↗</a>
			<?php endif; ?>
		</p>
		<p class="description">Mỗi album là một trang con của trang này (Template "Photo Album"). Nút "Thêm album mới" tạo sẵn Parent và Template; bạn chỉ cần đặt tên album và thêm ảnh.</p>

		<?php if ( $albums ) : ?>
			<table class="widefat striped usnews-albums-table">
				<thead>
					<tr>
						<th class="usnews-albums-table__cover"><span class="screen-reader-text">Ảnh bìa</span></th>
						<th>Album</th>
						<th>Số ảnh</th>
						<th>Trạng thái</th>
						<th>Ngày</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $albums as $album ) : ?>
						<?php
						$cover = usnews_album_cover_id( $album->ID );
						$count = count( usnews_get_photos( $album->ID ) );
						$wrong = USNEWS_ALBUM_TEMPLATE !== get_page_template_slug( $album );
						?>
						<tr>
							<td class="usnews-albums-table__cover">
								<?php echo $cover ? wp_get_attachment_image( $cover, 'thumbnail' ) : '<span class="usnews-albums-table__nocover"></span>'; ?>
							</td>
							<td>
								<strong><a href="<?php echo esc_url( get_edit_post_link( $album ) ); ?>"><?php echo esc_html( get_the_title( $album ) ? get_the_title( $album ) : '(chưa đặt tên)' ); ?></a></strong>
								<div class="row-actions visible">
									<a href="<?php echo esc_url( get_edit_post_link( $album ) ); ?>">Sửa / thêm ảnh</a>
									<?php if ( 'publish' === $album->post_status ) : ?>
										| <a href="<?php echo esc_url( get_permalink( $album ) ); ?>" target="_blank" rel="noopener">Xem ↗</a>
									<?php endif; ?>
								</div>
								<?php if ( $wrong ) : ?>
									<p class="usnews-albums-table__warn">Trang này chưa dùng Template "Photo Album" nên ảnh sẽ không hiển thị.</p>
								<?php endif; ?>
							</td>
							<td><?php echo (int) $count; ?></td>
							<td><?php echo esc_html( $labels[ $album->post_status ] ?? $album->post_status ); ?></td>
							<td><?php echo esc_html( get_the_date( 'd/m/Y', $album ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="usnews-albums-box__empty">Chưa có album nào. Trang <?php echo esc_html( get_the_title( $post ) ); ?> đang hiển thị <strong>album mẫu</strong> cho đến khi có album đầu tiên được đăng.</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Pre-fill a new page created from "+ Thêm album mới": parent + template.
 *
 * Runs when post-new.php creates the auto-draft. Only accepts a parent that
 * is a Photo Albums page the user can edit.
 *
 * @param int     $post_id Post id.
 * @param WP_Post $post    Post.
 * @param bool    $update  Whether this is an update.
 */
function usnews_prefill_new_album( $post_id, $post, $update ) {
	if ( $update || 'page' !== $post->post_type || 'auto-draft' !== $post->post_status || empty( $_GET['usnews_album_parent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- read-only preset on a capability-checked screen.
		return;
	}
	$parent = get_post( absint( $_GET['usnews_album_parent'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $parent || 'page' !== $parent->post_type || USNEWS_ALBUMS_TEMPLATE !== get_page_template_slug( $parent ) || ! current_user_can( 'edit_post', $parent->ID ) ) {
		return;
	}
	remove_action( 'wp_insert_post', 'usnews_prefill_new_album', 10 );
	wp_update_post(
		array(
			'ID'          => $post_id,
			'post_parent' => $parent->ID,
		)
	);
	update_post_meta( $post_id, '_wp_page_template', USNEWS_ALBUM_TEMPLATE );
}
add_action( 'wp_insert_post', 'usnews_prefill_new_album', 10, 3 );

/**
 * Meta box id => page template it belongs to. A box is shown only while the
 * page uses that template (Hình ảnh itself, "Photo Albums", gets neither).
 *
 * @return array
 */
function usnews_template_meta_boxes() {
	return array(
		'usnews-videos' => USNEWS_VIDEOS_TEMPLATE,
		'usnews-photos' => USNEWS_ALBUM_TEMPLATE,
		'usnews-albums' => USNEWS_ALBUMS_TEMPLATE,
	);
}

/**
 * Hide a box on load when the saved template does not match (no flash);
 * admin-template-boxes.js then follows live Template changes in the editor.
 */
foreach ( usnews_template_meta_boxes() as $usnews_box_id => $usnews_box_template ) {
	add_filter(
		'postbox_classes_page_' . $usnews_box_id,
		static function ( $classes ) use ( $usnews_box_template ) {
			$post = get_post();
			if ( ! $post || get_page_template_slug( $post ) !== $usnews_box_template ) {
				$classes[] = 'usnews-box-off';
			}
			return $classes;
		}
	);
}

/**
 * Script + style that toggle the template-bound boxes.
 *
 * @param string $hook Admin page hook.
 */
function usnews_template_boxes_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'page' !== $screen->post_type ) {
		return;
	}
	wp_register_style( 'usnews-template-boxes', false, array(), USNEWS_VERSION );
	wp_enqueue_style( 'usnews-template-boxes' );
	wp_add_inline_style( 'usnews-template-boxes', '.postbox.usnews-box-off{display:none!important}' );
	wp_enqueue_script( 'usnews-template-boxes', USNEWS_URI . '/assets/js/admin-template-boxes.js', array(), USNEWS_VERSION, true );
	wp_localize_script( 'usnews-template-boxes', 'usnewsTemplateBoxes', usnews_template_meta_boxes() );
}
add_action( 'admin_enqueue_scripts', 'usnews_template_boxes_assets' );
