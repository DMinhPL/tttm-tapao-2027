<?php
/**
 * Sidebar widgets module (Appearance > Sidebar widget).
 *
 * One admin page manages every block in the sidebar as an ordered list:
 *   - posts:  tabs Mới nhất / Xem nhiều / Video (one block at most)
 *   - images: a list of images with optional links (any number of blocks)
 *   - tags:   Chủ đề nổi bật tag cloud (one block at most)
 * Each block can be reordered, switched off or removed. Stored in the
 * `usnews_sidebar_widgets` option and rendered by usnews_sidebar_render()
 * from sidebar.php.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_SIDEBAR_OPTION     = 'usnews_sidebar_widgets';
const USNEWS_SIDEBAR_MAX_BLOCKS = 12;
const USNEWS_SIDEBAR_MAX_IMAGES = 20;

/**
 * Block types: label, description, single (only one allowed).
 *
 * @return array
 */
function usnews_sidebar_block_types() {
	return array(
		'posts'  => array(
			'label'  => 'Tin bài (Mới nhất / Xem nhiều / Video)',
			'single' => true,
		),
		'images' => array(
			'label'  => 'Danh sách ảnh',
			'single' => false,
		),
		'tags'   => array(
			'label'  => 'Chủ đề nổi bật',
			'single' => true,
		),
	);
}

/**
 * Post tabs available in the posts block.
 *
 * @return array key => label.
 */
function usnews_sidebar_post_tabs() {
	return array(
		'latest'  => 'Mới nhất',
		'popular' => 'Xem nhiều',
		'video'   => 'Video',
	);
}

/**
 * A block with default settings for its type.
 *
 * @param string $type posts | images | tags.
 * @return array
 */
function usnews_sidebar_block_defaults( $type ) {
	$base = array(
		'type'    => $type,
		'enabled' => 1,
		'title'   => '',
	);
	switch ( $type ) {
		case 'posts':
			return $base + array(
				'tabs'  => array_keys( usnews_sidebar_post_tabs() ),
				'count' => 4,
			);
		case 'images':
			return $base + array( 'items' => array() );
		case 'tags':
			$base['title'] = 'Chủ đề nổi bật';
			return $base + array( 'count' => 12 );
	}
	return $base;
}

/**
 * Layout used before anything is saved: the original sidebar, plus any
 * images saved by the short-lived "Ảnh sidebar" page.
 *
 * @return array
 */
function usnews_sidebar_default_blocks() {
	$blocks = array( usnews_sidebar_block_defaults( 'posts' ), usnews_sidebar_block_defaults( 'tags' ) );

	$legacy = get_option( 'usnews_sidebar_images', array() );
	if ( is_array( $legacy ) && ! empty( $legacy['items'] ) ) {
		$images          = usnews_sidebar_block_defaults( 'images' );
		$images['title'] = isset( $legacy['title'] ) ? (string) $legacy['title'] : '';
		$images['items'] = (array) $legacy['items'];
		if ( isset( $legacy['position'] ) && 'bottom' === $legacy['position'] ) {
			$blocks[] = $images;
		} else {
			array_unshift( $blocks, $images );
		}
	}
	return $blocks;
}

/**
 * Saved blocks (sanitized again on read, so stale image IDs drop out).
 *
 * @return array
 */
function usnews_get_sidebar_blocks() {
	$saved = get_option( USNEWS_SIDEBAR_OPTION, null );
	if ( ! is_array( $saved ) || ! isset( $saved['blocks'] ) ) {
		return usnews_sidebar_sanitize_blocks( usnews_sidebar_default_blocks() );
	}
	return usnews_sidebar_sanitize_blocks( (array) $saved['blocks'] );
}

/**
 * Capability required to manage the sidebar (filterable).
 *
 * @return string
 */
function usnews_sidebar_capability() {
	return (string) apply_filters( 'usnews_sidebar_capability', 'edit_theme_options' );
}

/**
 * Sanitize image rows; rows without a valid image are dropped.
 *
 * @param mixed $items Raw rows.
 * @return array
 */
function usnews_sidebar_sanitize_images( $items ) {
	$clean = array();
	foreach ( is_array( $items ) ? $items : array() as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$clean[] = array(
			'id'      => $id,
			'url'     => isset( $item['url'] ) ? esc_url_raw( trim( (string) $item['url'] ) ) : '',
			'new_tab' => empty( $item['new_tab'] ) ? 0 : 1,
			'alt'     => isset( $item['alt'] ) ? sanitize_text_field( (string) $item['alt'] ) : '',
		);
		if ( count( $clean ) >= USNEWS_SIDEBAR_MAX_IMAGES ) {
			break;
		}
	}
	return $clean;
}

/**
 * Sanitize the block list.
 *
 * @param mixed $blocks Raw blocks.
 * @return array
 */
function usnews_sidebar_sanitize_blocks( $blocks ) {
	$types = usnews_sidebar_block_types();
	$seen  = array();
	$clean = array();

	foreach ( is_array( $blocks ) ? $blocks : array() as $raw ) {
		if ( ! is_array( $raw ) || empty( $raw['type'] ) || ! isset( $types[ $raw['type'] ] ) ) {
			continue;
		}
		$type = $raw['type'];
		if ( $types[ $type ]['single'] && isset( $seen[ $type ] ) ) {
			continue;
		}
		$seen[ $type ] = true;

		$block            = usnews_sidebar_block_defaults( $type );
		$block['enabled'] = empty( $raw['enabled'] ) ? 0 : 1;
		$block['title']   = isset( $raw['title'] ) ? sanitize_text_field( (string) $raw['title'] ) : $block['title'];

		if ( 'posts' === $type ) {
			$tabs           = isset( $raw['tabs'] ) && is_array( $raw['tabs'] ) ? $raw['tabs'] : array();
			$block['tabs']  = array_values( array_intersect( array_keys( usnews_sidebar_post_tabs() ), array_map( 'strval', $tabs ) ) );
			$block['count'] = isset( $raw['count'] ) ? min( 10, max( 2, absint( $raw['count'] ) ) ) : 4;
		} elseif ( 'images' === $type ) {
			$block['items'] = usnews_sidebar_sanitize_images( $raw['items'] ?? array() );
		} elseif ( 'tags' === $type ) {
			$block['count'] = isset( $raw['count'] ) ? min( 40, max( 3, absint( $raw['count'] ) ) ) : 12;
		}

		$clean[] = $block;
		if ( count( $clean ) >= USNEWS_SIDEBAR_MAX_BLOCKS ) {
			break;
		}
	}
	return $clean;
}

/**
 * Settings API sanitize callback.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function usnews_sidebar_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	return array( 'blocks' => usnews_sidebar_sanitize_blocks( $input['blocks'] ?? array() ) );
}

/**
 * Register the setting.
 */
function usnews_sidebar_register_setting() {
	register_setting(
		'usnews_sidebar_widgets',
		USNEWS_SIDEBAR_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'usnews_sidebar_sanitize',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'usnews_sidebar_register_setting' );

/**
 * Once the new layout is saved, the old "Ảnh sidebar" option is obsolete.
 */
function usnews_sidebar_drop_legacy() {
	delete_option( 'usnews_sidebar_images' );
}
add_action( 'add_option_' . USNEWS_SIDEBAR_OPTION, 'usnews_sidebar_drop_legacy' );
add_action( 'update_option_' . USNEWS_SIDEBAR_OPTION, 'usnews_sidebar_drop_legacy' );

/**
 * Let users with the sidebar capability save via options.php.
 *
 * @return string
 */
function usnews_sidebar_option_page_capability() {
	return usnews_sidebar_capability();
}
add_filter( 'option_page_capability_usnews_sidebar_widgets', 'usnews_sidebar_option_page_capability' );

/**
 * Admin menu entry under Appearance.
 */
function usnews_sidebar_admin_menu() {
	add_theme_page(
		'Sidebar widget',
		'Sidebar widget',
		usnews_sidebar_capability(),
		'usnews-sidebar-widgets',
		'usnews_sidebar_render_page'
	);
}
add_action( 'admin_menu', 'usnews_sidebar_admin_menu' );

/**
 * Admin assets, only on our page.
 *
 * @param string $hook Current admin page hook.
 */
function usnews_sidebar_admin_assets( $hook ) {
	if ( 'appearance_page_usnews-sidebar-widgets' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'usnews-admin-sidebar', USNEWS_URI . '/assets/css/admin-sidebar-widgets.css', array(), USNEWS_VERSION );
	wp_enqueue_script( 'usnews-admin-sidebar', USNEWS_URI . '/assets/js/admin-sidebar-widgets.js', array( 'jquery', 'jquery-ui-sortable' ), USNEWS_VERSION, true );
	wp_localize_script(
		'usnews-admin-sidebar',
		'usnewsSidebar',
		array(
			'chooseTitle'   => 'Chọn ảnh',
			'chooseButton'  => 'Dùng ảnh này',
			'maxImages'     => USNEWS_SIDEBAR_MAX_IMAGES,
			'maxBlocks'     => USNEWS_SIDEBAR_MAX_BLOCKS,
			'maxImagesText' => sprintf( 'Mỗi khối tối đa %d ảnh.', USNEWS_SIDEBAR_MAX_IMAGES ),
			'maxBlocksText' => sprintf( 'Tối đa %d khối.', USNEWS_SIDEBAR_MAX_BLOCKS ),
			'confirmRemove' => 'Xóa khối này?',
			'confirmLeave'  => 'Bạn có thay đổi chưa lưu.',
		)
	);
}
add_action( 'admin_enqueue_scripts', 'usnews_sidebar_admin_assets' );

/**
 * One editable image row. $b / $i may be JS placeholders (__b__, __i__).
 *
 * @param int|string $b    Block index.
 * @param int|string $i    Row index.
 * @param array|null $item Saved row.
 */
function usnews_sidebar_image_row( $b, $i, $item = null ) {
	$item  = wp_parse_args(
		(array) $item,
		array(
			'id'      => 0,
			'url'     => '',
			'new_tab' => 0,
			'alt'     => '',
		)
	);
	$name  = USNEWS_SIDEBAR_OPTION . '[blocks][' . $b . '][items][' . $i . ']';
	$thumb = $item['id'] ? wp_get_attachment_image_url( (int) $item['id'], 'medium' ) : '';
	?>
	<li class="usnews-sw-img" data-img>
		<span class="usnews-sw-img__handle dashicons dashicons-menu" title="Kéo để sắp xếp" aria-hidden="true"></span>
		<div class="usnews-sw-img__media">
			<button type="button" class="usnews-sw-img__thumb" data-choose aria-label="Chọn ảnh">
				<?php if ( $thumb ) : ?>
					<img src="<?php echo esc_url( $thumb ); ?>" alt="">
				<?php else : ?>
					<span class="usnews-sw-img__empty">Chọn ảnh</span>
				<?php endif; ?>
			</button>
			<input type="hidden" name="<?php echo esc_attr( $name . '[id]' ); ?>" value="<?php echo (int) $item['id']; ?>" data-id>
		</div>
		<div class="usnews-sw-img__fields">
			<label>
				<span>Liên kết (không bắt buộc)</span>
				<input type="url" class="widefat" name="<?php echo esc_attr( $name . '[url]' ); ?>" value="<?php echo esc_attr( $item['url'] ); ?>" placeholder="https://">
			</label>
			<label class="usnews-sw-check">
				<input type="checkbox" name="<?php echo esc_attr( $name . '[new_tab]' ); ?>" value="1" <?php checked( $item['new_tab'], 1 ); ?>>
				Mở trong tab mới
			</label>
			<label>
				<span>Mô tả ảnh (cho người khiếm thị, không bắt buộc)</span>
				<input type="text" class="widefat" name="<?php echo esc_attr( $name . '[alt]' ); ?>" value="<?php echo esc_attr( $item['alt'] ); ?>">
			</label>
		</div>
		<button type="button" class="button-link usnews-sw-remove" data-remove-img>Xóa ảnh</button>
	</li>
	<?php
}

/**
 * One editable block card. $b may be the JS placeholder __b__.
 *
 * @param int|string $b     Block index.
 * @param array      $block Block data.
 */
function usnews_sidebar_block_card( $b, array $block ) {
	$types  = usnews_sidebar_block_types();
	$type   = $block['type'];
	$name   = USNEWS_SIDEBAR_OPTION . '[blocks][' . $b . ']';
	$label  = $types[ $type ]['label'];
	$titled = 'images' === $type && '' !== $block['title'] ? ' – ' . $block['title'] : '';
	?>
	<li class="usnews-sw-block<?php echo $block['enabled'] ? '' : ' is-off'; ?>" data-block data-type="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $name . '[type]' ); ?>" value="<?php echo esc_attr( $type ); ?>">
		<div class="usnews-sw-block__head">
			<span class="usnews-sw-block__handle dashicons dashicons-move" title="Kéo để sắp xếp" aria-hidden="true"></span>
			<button type="button" class="usnews-sw-block__toggle" data-toggle aria-expanded="false">
				<span class="usnews-sw-block__label"><?php echo esc_html( $label ); ?></span><span class="usnews-sw-block__sub" data-sub><?php echo esc_html( $titled ); ?></span>
				<span class="usnews-sw-block__off">Đang ẩn</span>
				<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
			</button>
			<label class="usnews-sw-check usnews-sw-block__enable">
				<input type="checkbox" name="<?php echo esc_attr( $name . '[enabled]' ); ?>" value="1" <?php checked( $block['enabled'], 1 ); ?> data-enable>
				Hiển thị
			</label>
		</div>

		<div class="usnews-sw-block__body" data-body hidden>
			<?php if ( 'posts' === $type ) : ?>
				<fieldset class="usnews-sw-field">
					<legend>Các tab</legend>
					<?php foreach ( usnews_sidebar_post_tabs() as $key => $tab_label ) : ?>
						<label class="usnews-sw-check">
							<input type="checkbox" name="<?php echo esc_attr( $name . '[tabs][]' ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $block['tabs'], true ) ); ?>>
							<?php echo esc_html( $tab_label ); ?>
						</label>
					<?php endforeach; ?>
					<p class="description">Tab Video chỉ hiện khi trang Video Clip có video. Chỉ chọn 1 tab thì khối hiện như danh sách có tiêu đề.</p>
				</fieldset>
				<label class="usnews-sw-field">
					<span>Số bài mỗi tab</span>
					<input type="number" min="2" max="10" class="small-text" name="<?php echo esc_attr( $name . '[count]' ); ?>" value="<?php echo (int) $block['count']; ?>">
				</label>
				<input type="hidden" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="">

			<?php elseif ( 'tags' === $type ) : ?>
				<label class="usnews-sw-field">
					<span>Tiêu đề</span>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( $block['title'] ); ?>">
				</label>
				<label class="usnews-sw-field">
					<span>Số chủ đề tối đa</span>
					<input type="number" min="3" max="40" class="small-text" name="<?php echo esc_attr( $name . '[count]' ); ?>" value="<?php echo (int) $block['count']; ?>">
				</label>
				<p class="description">Lấy các thẻ (tag) được dùng nhiều nhất. Khối tự ẩn khi chưa có thẻ nào.</p>

			<?php else : ?>
				<label class="usnews-sw-field">
					<span>Tiêu đề (không bắt buộc)</span>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( $block['title'] ); ?>" data-title>
				</label>
				<ul class="usnews-sw-imgs" data-imgs>
					<?php foreach ( $block['items'] as $i => $item ) : ?>
						<?php usnews_sidebar_image_row( $b, $i, $item ); ?>
					<?php endforeach; ?>
				</ul>
				<p><button type="button" class="button" data-add-img>+ Thêm ảnh</button></p>
				<p class="description">Kéo ☰ để sắp xếp ảnh. Khối không có ảnh sẽ không hiện ngoài trang.</p>
			<?php endif; ?>

			<p class="usnews-sw-block__actions">
				<button type="button" class="button-link usnews-sw-remove" data-remove-block>Xóa khối</button>
			</p>
		</div>
	</li>
	<?php
}

/**
 * Admin page.
 */
function usnews_sidebar_render_page() {
	if ( ! current_user_can( usnews_sidebar_capability() ) ) {
		return;
	}
	$blocks = usnews_get_sidebar_blocks();
	?>
	<div class="wrap usnews-sw-admin">
		<h1>Sidebar widget</h1>
		<p class="description">Các khối ở cột phải (sidebar) của trang chủ, bài viết, chuyên mục và trang. Kéo <span class="dashicons dashicons-move" aria-hidden="true"></span> để đổi thứ tự, bỏ chọn "Hiển thị" để tạm ẩn, bấm vào tên khối để chỉnh.</p>

		<?php settings_errors(); ?>

		<form method="post" action="options.php" data-sw-form>
			<?php settings_fields( 'usnews_sidebar_widgets' ); ?>
			<input type="hidden" name="<?php echo esc_attr( USNEWS_SIDEBAR_OPTION ); ?>[_present]" value="1">

			<ul class="usnews-sw-blocks" data-blocks>
				<?php foreach ( $blocks as $b => $block ) : ?>
					<?php usnews_sidebar_block_card( $b, $block ); ?>
				<?php endforeach; ?>
			</ul>
			<p class="usnews-sw-none" data-none<?php echo $blocks ? ' hidden' : ''; ?>>Sidebar đang trống.</p>

			<div class="usnews-sw-add">
				<label for="usnews-sw-add-type" class="screen-reader-text">Loại khối</label>
				<select id="usnews-sw-add-type" data-add-type>
					<?php foreach ( usnews_sidebar_block_types() as $type => $info ) : ?>
						<option value="<?php echo esc_attr( $type ); ?>" data-single="<?php echo $info['single'] ? '1' : '0'; ?>"><?php echo esc_html( $info['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="button" data-add-block>+ Thêm khối</button>
			</div>

			<?php foreach ( array_keys( usnews_sidebar_block_types() ) as $type ) : ?>
				<script type="text/html" id="tmpl-usnews-sw-<?php echo esc_attr( $type ); ?>"><?php usnews_sidebar_block_card( '__b__', usnews_sidebar_block_defaults( $type ) ); ?></script>
			<?php endforeach; ?>
			<script type="text/html" id="tmpl-usnews-sw-img"><?php usnews_sidebar_image_row( '__b__', '__i__' ); ?></script>

			<?php submit_button( 'Lưu' ); ?>
		</form>
	</div>
	<?php
}

/* ---------------------------------------------------------------------------
 * Front end
 * ------------------------------------------------------------------------ */

/**
 * Enabled blocks that have something to show, ready to render.
 *
 * @return array
 */
function usnews_sidebar_visible_blocks() {
	$visible = array();
	foreach ( usnews_get_sidebar_blocks() as $block ) {
		if ( ! $block['enabled'] ) {
			continue;
		}
		if ( 'posts' === $block['type'] ) {
			$tabs = array();
			foreach ( $block['tabs'] as $key ) {
				if ( 'latest' === $key ) {
					$cards = usnews_latest_cards( $block['count'] );
				} elseif ( 'popular' === $key ) {
					$cards = usnews_popular_cards( $block['count'] );
				} else {
					$cards = usnews_video_cards( $block['count'] );
				}
				if ( $cards ) {
					$tabs[ $key ] = array( usnews_sidebar_post_tabs()[ $key ], $cards );
				}
			}
			if ( ! $tabs ) {
				continue;
			}
			$block['_tabs'] = $tabs;
		} elseif ( 'images' === $block['type'] && ! $block['items'] ) {
			continue;
		} elseif ( 'tags' === $block['type'] ) {
			$tags = get_tags(
				array(
					'orderby' => 'count',
					'order'   => 'DESC',
					'number'  => $block['count'],
				)
			);
			if ( ! $tags || is_wp_error( $tags ) ) {
				continue;
			}
			$block['_tags'] = $tags;
		}
		$visible[] = $block;
	}
	return $visible;
}

/**
 * Render the posts tabs block.
 *
 * @param array $block Visible posts block.
 */
function usnews_sidebar_render_posts( array $block ) {
	$tabs = $block['_tabs'];
	if ( 1 === count( $tabs ) ) {
		$key = key( $tabs );
		?>
		<section class="widget widget--posts">
			<h2 class="widget__title"><?php echo esc_html( $tabs[ $key ][0] ); ?></h2>
			<ol class="ranked-list">
				<?php foreach ( $tabs[ $key ][1] as $post ) : ?>
					<li><?php usnews_card( $post, 'list', array( 'video' => 'video' === $key, 'lightbox' => 'sidebar-videos' ) ); ?></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
		return;
	}
	$first = true;
	?>
	<section class="widget widget--tabs" data-tabs>
		<div class="tabs__nav" role="tablist" style="grid-template-columns:repeat(<?php echo (int) count( $tabs ); ?>,1fr)">
			<?php foreach ( $tabs as $key => $tab ) : ?>
				<button type="button" role="tab" id="tab-<?php echo esc_attr( $key ); ?>" aria-controls="panel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>"><?php echo esc_html( $tab[0] ); ?></button>
				<?php $first = false; ?>
			<?php endforeach; ?>
		</div>
		<?php $first = true; ?>
		<?php foreach ( $tabs as $key => $tab ) : ?>
			<div class="tabs__panel" role="tabpanel" id="panel-<?php echo esc_attr( $key ); ?>" aria-labelledby="tab-<?php echo esc_attr( $key ); ?>"<?php echo $first ? '' : ' hidden'; ?>>
				<ol class="ranked-list">
					<?php foreach ( $tab[1] as $post ) : ?>
						<li><?php usnews_card( $post, 'list', array( 'video' => 'video' === $key, 'lightbox' => 'sidebar-videos' ) ); ?></li>
					<?php endforeach; ?>
				</ol>
			</div>
			<?php $first = false; ?>
		<?php endforeach; ?>
	</section>
	<?php
}

/**
 * Render an image list block.
 *
 * @param array $block Visible images block.
 */
function usnews_sidebar_render_images( array $block ) {
	?>
	<section class="widget widget--images">
		<?php if ( '' !== $block['title'] ) : ?>
			<h2 class="widget__title"><?php echo esc_html( $block['title'] ); ?></h2>
		<?php endif; ?>
		<ul class="image-list">
			<?php foreach ( $block['items'] as $item ) : ?>
				<?php
				$img = wp_get_attachment_image(
					(int) $item['id'],
					'large',
					false,
					array(
						'alt'      => $item['alt'],
						'sizes'    => '(min-width: 961px) 320px, 100vw',
						'loading'  => 'lazy',
						'decoding' => 'async',
					)
				);
				?>
				<li class="image-list__item">
					<?php if ( '' !== $item['url'] ) : ?>
						<a href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $item['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes. ?></a>
					<?php else : ?>
						<?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes. ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * Render the tags block.
 *
 * @param array $block Visible tags block.
 */
function usnews_sidebar_render_tags( array $block ) {
	?>
	<section class="widget widget--tags">
		<?php if ( '' !== $block['title'] ) : ?>
			<h2 class="widget__title"><?php echo esc_html( $block['title'] ); ?></h2>
		<?php endif; ?>
		<div class="tag-cloud">
			<?php foreach ( $block['_tags'] as $tag ) : ?>
				<a href="<?php echo esc_url( get_tag_link( $tag ) ); ?>">#<?php echo esc_html( $tag->name ); ?></a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * Render one visible block.
 *
 * @param array $block Block.
 */
function usnews_sidebar_render_block( array $block ) {
	$fn = 'usnews_sidebar_render_' . $block['type'];
	if ( function_exists( $fn ) ) {
		$fn( $block );
	}
}

/**
 * Render the whole sidebar. It is always sticky on desktop; main.js adjusts
 * the sticky offset so a sidebar taller than the screen is never cut off.
 */
function usnews_sidebar_render() {
	$blocks = usnews_sidebar_visible_blocks();
	if ( ! $blocks ) {
		return;
	}
	?>
	<aside class="layout-sidebar__aside sidebar" aria-label="Sidebar">
		<?php
		foreach ( $blocks as $block ) {
			usnews_sidebar_render_block( $block );
		}
		?>
	</aside>
	<?php
}
