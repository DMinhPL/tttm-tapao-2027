<?php
/**
 * "Bài giới thiệu": articles that introduce the Centre, kept apart from the
 * news categories, with their own admin menu (like Posts).
 *
 * - Editors add as many entries as they like; each is a full article with
 *   its own page (/gioi-thieu/<slug>/) rendered by single.php.
 * - The homepage block (template-parts/home/intro-block.php) shows at most
 *   USNEWS_INTRO_HOME_COUNT entries: those with an order ("Thứ tự" > 0)
 *   first, ascending, then the newest entries without an order.
 * - An optional "Nhãn" (badge text) per entry, default "Giới thiệu".
 * - A standalone homepage section only: no archive page, not offered in
 *   Appearance > Menus.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_INTRO_TYPE       = 'usnews_intro';
const USNEWS_INTRO_HOME_COUNT = 5;
const USNEWS_INTRO_LABEL      = 'Giới thiệu';

/**
 * Post types rendered as articles by single.php.
 *
 * @return string[]
 */
function usnews_article_post_types() {
	return array( 'post', USNEWS_INTRO_TYPE );
}

/**
 * Register the post type.
 */
function usnews_intro_register() {
	register_post_type(
		USNEWS_INTRO_TYPE,
		array(
			'labels'        => array(
				'name'               => 'Bài giới thiệu',
				'singular_name'      => 'Bài giới thiệu',
				'menu_name'          => 'Bài giới thiệu',
				'all_items'          => 'Tất cả bài giới thiệu',
				'add_new'            => 'Thêm bài mới',
				'add_new_item'       => 'Thêm bài giới thiệu',
				'edit_item'          => 'Sửa bài giới thiệu',
				'new_item'           => 'Bài giới thiệu mới',
				'view_item'          => 'Xem bài',
				'view_items'         => 'Xem các bài giới thiệu',
				'search_items'       => 'Tìm bài giới thiệu',
				'not_found'          => 'Chưa có bài giới thiệu nào.',
				'not_found_in_trash' => 'Không có bài nào trong thùng rác.',
				'archives'           => 'Giới thiệu',
				'attributes'         => 'Thứ tự hiển thị',
			),
			'description'   => 'Các bài viết giới thiệu Trung Tâm Thánh Mẫu Tàpao, hiển thị ở khối Giới thiệu trên trang chủ.',
			'public'            => true,
			'show_in_nav_menus' => false,
			'show_in_rest'  => true,
			'menu_position' => 6,
			'menu_icon'     => 'dashicons-megaphone',
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'author' ),
			'has_archive'   => false,
			'rewrite'       => array( 'slug' => 'gioi-thieu', 'with_front' => false ),
		)
	);

	register_post_meta(
		USNEWS_INTRO_TYPE,
		'usnews_intro_label',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => static fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
		)
	);
}
add_action( 'init', 'usnews_intro_register' );

/**
 * Flush rewrite rules once after the post type is introduced or changed.
 */
function usnews_intro_maybe_flush() {
	$rev = USNEWS_INTRO_TYPE . ':2';
	if ( get_option( 'usnews_intro_rewrite' ) !== $rev ) {
		flush_rewrite_rules( false );
		update_option( 'usnews_intro_rewrite', $rev, true );
	}
}
add_action( 'init', 'usnews_intro_maybe_flush', 20 );

/**
 * Badge text for an entry.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function usnews_intro_label( $post_id ) {
	$label = trim( (string) get_post_meta( $post_id, 'usnews_intro_label', true ) );
	return '' !== $label ? $label : USNEWS_INTRO_LABEL;
}

/**
 * Card array (usnews_post_card shape) for an entry; the badge links to the entry.
 *
 * @param WP_Post|int $post Entry.
 * @return array
 */
function usnews_intro_card( $post ) {
	$post             = get_post( $post );
	$card             = usnews_post_card( $post );
	$card['cat']      = '';
	$card['cat_name'] = usnews_intro_label( $post->ID );
	$card['cat_url']  = $card['url'];
	return $card;
}

/**
 * Entries for the homepage: ordered ones (Thứ tự > 0) ascending, then the
 * newest unordered ones, up to $count.
 *
 * @param int $count Max entries.
 * @return WP_Post[]
 */
function usnews_intro_home_posts( $count = USNEWS_INTRO_HOME_COUNT ) {
	$base    = array(
		'post_type'           => USNEWS_INTRO_TYPE,
		'post_status'         => 'publish',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'suppress_filters'    => false,
	);
	$ordered = array();
	$filter  = static function ( $where ) {
		global $wpdb;
		return $where . " AND {$wpdb->posts}.menu_order > 0";
	};
	add_filter( 'posts_where', $filter );
	$ordered = get_posts(
		$base + array(
			'posts_per_page' => $count,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
		)
	);
	remove_filter( 'posts_where', $filter );

	$rest = array();
	if ( count( $ordered ) < $count ) {
		$rest = get_posts(
			$base + array(
				'posts_per_page' => $count - count( $ordered ),
				'post__not_in'   => wp_list_pluck( $ordered, 'ID' ),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
	}
	return array_merge( $ordered, $rest );
}

/**
 * ORDER BY for the admin list: entries with an order first.
 *
 * @param string   $orderby ORDER BY clause.
 * @param WP_Query $query   Query.
 * @return string
 */
function usnews_intro_orderby( $orderby, $query ) {
	global $wpdb;
	if ( ! $query->get( 'usnews_intro_order' ) ) {
		return $orderby;
	}
	return "({$wpdb->posts}.menu_order = 0) ASC, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_date DESC";
}
add_filter( 'posts_orderby', 'usnews_intro_orderby', 10, 2 );

/* ---------- Admin ---------- */

/**
 * Meta box: badge text.
 */
function usnews_intro_meta_box() {
	add_meta_box( 'usnews-intro-label', 'Nhãn hiển thị', 'usnews_intro_meta_box_html', USNEWS_INTRO_TYPE, 'side' );
}
add_action( 'add_meta_boxes', 'usnews_intro_meta_box' );

/**
 * Meta box HTML.
 *
 * @param WP_Post $post Entry.
 */
function usnews_intro_meta_box_html( $post ) {
	wp_nonce_field( 'usnews_intro_label', 'usnews_intro_label_nonce' );
	?>
	<p>
		<label class="screen-reader-text" for="usnews-intro-label">Nhãn hiển thị</label>
		<input type="text" id="usnews-intro-label" name="usnews_intro_label" class="widefat" value="<?php echo esc_attr( get_post_meta( $post->ID, 'usnews_intro_label', true ) ); ?>" placeholder="<?php echo esc_attr( USNEWS_INTRO_LABEL ); ?>" maxlength="40">
	</p>
	<p class="description">Chữ trên nhãn của bài ở trang chủ, ví dụ: Lịch sử, Hành hương. Để trống sẽ dùng “<?php echo esc_html( USNEWS_INTRO_LABEL ); ?>”.</p>
	<p class="description"><strong>Thứ tự:</strong> đặt ở mục “Thứ tự hiển thị” (1, 2, 3…). Trang chủ hiện tối đa <?php echo (int) USNEWS_INTRO_HOME_COUNT; ?> bài: bài có thứ tự trước, sau đó đến bài mới nhất chưa đặt thứ tự (0).</p>
	<?php
}

/**
 * Save the badge text (classic form submit; the block editor saves the
 * same field through the meta box form too).
 *
 * @param int $post_id Post ID.
 */
function usnews_intro_save_label( $post_id ) {
	if ( ! isset( $_POST['usnews_intro_label_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['usnews_intro_label_nonce'] ), 'usnews_intro_label' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$label = isset( $_POST['usnews_intro_label'] ) ? sanitize_text_field( wp_unslash( $_POST['usnews_intro_label'] ) ) : '';
	'' === $label ? delete_post_meta( $post_id, 'usnews_intro_label' ) : update_post_meta( $post_id, 'usnews_intro_label', mb_substr( $label, 0, 40 ) );
}
add_action( 'save_post_' . USNEWS_INTRO_TYPE, 'usnews_intro_save_label' );

/**
 * IDs currently shown on the homepage block.
 *
 * @return int[]
 */
function usnews_intro_home_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array_map( 'intval', wp_list_pluck( usnews_intro_home_posts(), 'ID' ) );
	}
	return $ids;
}

/**
 * List table columns: thumbnail, order, badge, "on homepage".
 *
 * @param array $columns Columns.
 * @return array
 */
function usnews_intro_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$out['usnews_thumb'] = '<span class="screen-reader-text">Ảnh</span>';
		}
		if ( 'date' === $key ) {
			$out['usnews_order'] = 'Thứ tự';
			$out['usnews_label'] = 'Nhãn';
			$out['usnews_home']  = 'Trang chủ';
		}
		$out[ $key ] = $label;
	}
	return $out;
}
add_filter( 'manage_' . USNEWS_INTRO_TYPE . '_posts_columns', 'usnews_intro_columns' );

/**
 * Column content.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function usnews_intro_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'usnews_thumb':
			$thumb = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
			echo $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" width="60" height="45" class="usnews-intro-thumb">' : '<span class="usnews-intro-thumb usnews-intro-thumb--none" aria-hidden="true"></span>';
			break;
		case 'usnews_order':
			$order = (int) get_post_field( 'menu_order', $post_id );
			echo $order > 0 ? '<strong>' . (int) $order . '</strong>' : '<span class="usnews-muted" title="Chưa đặt thứ tự: xếp theo ngày mới nhất">—</span>';
			break;
		case 'usnews_label':
			echo esc_html( usnews_intro_label( $post_id ) );
			break;
		case 'usnews_home':
			if ( in_array( (int) $post_id, usnews_intro_home_ids(), true ) ) {
				$pos = array_search( (int) $post_id, usnews_intro_home_ids(), true ) + 1;
				echo '<span class="usnews-intro-home">Đang hiện · vị trí ' . (int) $pos . '</span>';
			} else {
				echo '<span class="usnews-muted">—</span>';
			}
			break;
	}
}
add_action( 'manage_' . USNEWS_INTRO_TYPE . '_posts_custom_column', 'usnews_intro_column_content', 10, 2 );

/**
 * Order column is sortable.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function usnews_intro_sortable( $columns ) {
	$columns['usnews_order'] = array( 'menu_order', false );
	return $columns;
}
add_filter( 'manage_edit-' . USNEWS_INTRO_TYPE . '_sortable_columns', 'usnews_intro_sortable' );

/**
 * Admin list default order matches the homepage (ordered first, then newest).
 *
 * @param WP_Query $query Query.
 */
function usnews_intro_admin_order( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || USNEWS_INTRO_TYPE !== $query->get( 'post_type' ) || $query->get( 'orderby' ) ) {
		return;
	}
	$query->set( 'usnews_intro_order', true );
}
add_action( 'pre_get_posts', 'usnews_intro_admin_order' );

/**
 * Notice on the list screen explaining the homepage rule.
 */
function usnews_intro_admin_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-' . USNEWS_INTRO_TYPE !== $screen->id ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>Khối <strong>Giới thiệu</strong> trên trang chủ hiện tối đa %d bài: các bài có <strong>Thứ tự</strong> (1, 2, 3…) được xếp trước; nếu chưa đặt thứ tự, dùng các bài mới nhất. Bài ở vị trí 1 hiển thị lớn ở giữa.</p></div>',
		(int) USNEWS_INTRO_HOME_COUNT
	);
}
add_action( 'admin_notices', 'usnews_intro_admin_notice' );

/**
 * List table styles.
 */
function usnews_intro_admin_styles() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-' . USNEWS_INTRO_TYPE !== $screen->id ) {
		return;
	}
	echo '<style>
		.column-usnews_thumb{width:72px}
		.usnews-intro-thumb{display:block;width:60px;height:45px;object-fit:cover;border-radius:3px;background:#f0f0f1}
		.column-usnews_order{width:70px;text-align:center}
		.column-usnews_label{width:120px}
		.column-usnews_home{width:140px}
		.usnews-intro-home{display:inline-block;padding:2px 8px;border-radius:999px;background:#e7ecf8;color:#354b9c;font-weight:600;font-size:12px}
		.usnews-muted{color:#a7aaad}
	</style>';
}
add_action( 'admin_head', 'usnews_intro_admin_styles' );
