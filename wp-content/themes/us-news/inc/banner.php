<?php
/**
 * Home banner module.
 *
 * Admin page "Home Banner" (wp-admin > Home Banner) lets editors change the
 * header banners at any time: the full-width homepage banner (desktop image,
 * optional mobile image), the small 728x90 banner shown beside the logo on
 * inner pages, link, alt text, new-tab and show/hide. Stored in the
 * `usnews_home_banner` option. Falls back to bundled default images.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_BANNER_OPTION = 'usnews_home_banner';

/**
 * Default settings.
 *
 * @return array
 */
function usnews_banner_defaults() {
	return array(
		'enabled'    => 1,
		'desktop_id' => 0,
		'mobile_id'  => 0,
		'small_id'   => 0,
		'link'       => '',
		'alt'        => '',
		'new_tab'    => 0,
	);
}

/**
 * Saved settings merged with defaults.
 *
 * @return array
 */
function usnews_get_banner() {
	$saved = get_option( USNEWS_BANNER_OPTION, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), usnews_banner_defaults() );
}

/**
 * Capability required to manage the banner (filterable, e.g. to 'edit_others_posts' for editors).
 *
 * @return string
 */
function usnews_banner_capability() {
	return (string) apply_filters( 'usnews_banner_capability', 'edit_theme_options' );
}

/**
 * Sanitize settings on save.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function usnews_banner_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$clean = usnews_banner_defaults();

	$clean['enabled'] = empty( $input['enabled'] ) ? 0 : 1;
	$clean['new_tab'] = empty( $input['new_tab'] ) ? 0 : 1;
	$clean['link']    = isset( $input['link'] ) ? esc_url_raw( trim( (string) $input['link'] ) ) : '';
	$clean['alt']     = isset( $input['alt'] ) ? sanitize_text_field( (string) $input['alt'] ) : '';

	foreach ( array( 'desktop_id', 'mobile_id', 'small_id' ) as $key ) {
		$id            = isset( $input[ $key ] ) ? absint( $input[ $key ] ) : 0;
		$clean[ $key ] = ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
	}

	return $clean;
}

/**
 * Register the setting.
 */
function usnews_banner_register_setting() {
	register_setting(
		'usnews_banner',
		USNEWS_BANNER_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'usnews_banner_sanitize',
			'default'           => usnews_banner_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'usnews_banner_register_setting' );

/**
 * Let users with the banner capability save this option via options.php.
 *
 * @return string
 */
function usnews_banner_option_page_capability() {
	return usnews_banner_capability();
}
add_filter( 'option_page_capability_usnews_banner', 'usnews_banner_option_page_capability' );

/**
 * Admin menu entry.
 */
function usnews_banner_admin_menu() {
	add_menu_page(
		__( 'Home Banner', 'us-news' ),
		__( 'Home Banner', 'us-news' ),
		usnews_banner_capability(),
		'usnews-home-banner',
		'usnews_banner_render_page',
		'dashicons-format-image',
		59
	);
}
add_action( 'admin_menu', 'usnews_banner_admin_menu' );

/**
 * Admin assets (media modal + page script/style), only on our page.
 *
 * @param string $hook Current admin page hook.
 */
function usnews_banner_admin_assets( $hook ) {
	if ( 'toplevel_page_usnews-home-banner' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'usnews-admin-banner', USNEWS_URI . '/assets/css/admin-banner.css', array(), USNEWS_VERSION );
	wp_enqueue_script( 'usnews-admin-banner', USNEWS_URI . '/assets/js/admin-banner.js', array( 'jquery' ), USNEWS_VERSION, true );
	wp_localize_script(
		'usnews-admin-banner',
		'usnewsBanner',
		array(
			'chooseTitle'  => __( 'Choose banner image', 'us-news' ),
			'chooseButton' => __( 'Use this image', 'us-news' ),
			'defaultLabel' => __( 'Default image', 'us-news' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'usnews_banner_admin_assets' );

/**
 * URL of the bundled default banner.
 *
 * @param int $width 1200 or 2400.
 * @return string
 */
function usnews_banner_default_url( $width = 2400 ) {
	return USNEWS_URI . '/assets/images/header-banner-' . ( 1200 === $width ? 1200 : 2400 ) . '.jpg';
}

/**
 * URL of the bundled default small banner (inner pages).
 *
 * @param int $width 728 or 1456 (2x).
 * @return string
 */
function usnews_banner_small_default_url( $width = 728 ) {
	return USNEWS_URI . '/assets/images/header-banner-small-' . ( 1456 === $width ? 1456 : 728 ) . '.jpg';
}

/**
 * One image picker field.
 *
 * @param string $key         desktop_id | mobile_id.
 * @param int    $id          Attachment id.
 * @param string $placeholder URL shown when empty (desktop default) or ''.
 * @param string $empty_label Text shown when empty and no placeholder.
 */
function usnews_banner_image_field( $key, $id, $placeholder, $empty_label ) {
	$url = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
	?>
	<div class="usnews-banner-picker" data-picker>
		<div class="usnews-banner-picker__preview" data-preview data-placeholder="<?php echo esc_attr( $placeholder ); ?>">
			<?php if ( $url || $placeholder ) : ?>
				<img src="<?php echo esc_url( $url ? $url : $placeholder ); ?>" alt="">
			<?php endif; ?>
			<span class="usnews-banner-picker__empty"<?php echo ( $url || $placeholder ) ? ' hidden' : ''; ?>><?php echo esc_html( $empty_label ); ?></span>
			<?php if ( ! $url && $placeholder ) : ?>
				<span class="usnews-banner-picker__badge" data-default-badge><?php esc_html_e( 'Default image', 'us-news' ); ?></span>
			<?php endif; ?>
		</div>
		<input type="hidden" name="<?php echo esc_attr( USNEWS_BANNER_OPTION . '[' . $key . ']' ); ?>" value="<?php echo (int) $id; ?>" data-input>
		<p>
			<button type="button" class="button button-primary" data-choose><?php esc_html_e( 'Choose image', 'us-news' ); ?></button>
			<button type="button" class="button" data-remove<?php echo $id ? '' : ' hidden'; ?>>
				<?php echo $placeholder ? esc_html__( 'Reset to default', 'us-news' ) : esc_html__( 'Remove', 'us-news' ); ?>
			</button>
		</p>
	</div>
	<?php
}

/**
 * Admin page.
 */
function usnews_banner_render_page() {
	if ( ! current_user_can( usnews_banner_capability() ) ) {
		return;
	}
	$b    = usnews_get_banner();
	$name = USNEWS_BANNER_OPTION;
	?>
	<div class="wrap usnews-banner-admin">
		<h1><?php esc_html_e( 'Home Banner', 'us-news' ); ?></h1>
		<p class="description">Banner lớn hiện ở đầu trang chủ. Các trang con (bài viết, chuyên mục, trang) dùng header gọn: logo bên trái và banner nhỏ bên phải. Thay đổi có hiệu lực ngay khi lưu.</p>

		<?php settings_errors(); ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'usnews_banner' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Show banner', 'us-news' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $b['enabled'], 1 ); ?>>
							<?php esc_html_e( 'Display the banner on the site', 'us-news' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Desktop image', 'us-news' ); ?></th>
					<td>
						<?php usnews_banner_image_field( 'desktop_id', (int) $b['desktop_id'], usnews_banner_default_url( 1200 ), '' ); ?>
						<p class="description"><?php esc_html_e( 'Recommended: 2400 × 685 px (about 3.5 : 1), JPG. Keep logos and text in the upper-left or center; very wide screens may trim a little from the bottom.', 'us-news' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Mobile image (optional)', 'us-news' ); ?></th>
					<td>
						<?php usnews_banner_image_field( 'mobile_id', (int) $b['mobile_id'], '', __( 'No mobile image — the desktop image is used on phones.', 'us-news' ) ); ?>
						<p class="description"><?php esc_html_e( 'Shown on screens up to 680 px wide. Recommended: 1200 × 600 px (2 : 1) with a larger logo.', 'us-news' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">Banner nhỏ (trang con)</th>
					<td>
						<?php usnews_banner_image_field( 'small_id', (int) $b['small_id'], usnews_banner_small_default_url( 728 ), '' ); ?>
						<p class="description">Hiện bên phải logo ở đầu bài viết, chuyên mục và trang. Kích thước đề nghị: 1456 × 180 px (tỉ lệ 728 × 90), JPG. Ẩn trên điện thoại.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="usnews-banner-link"><?php esc_html_e( 'Link', 'us-news' ); ?></label></th>
					<td>
						<input type="url" id="usnews-banner-link" class="regular-text" name="<?php echo esc_attr( $name ); ?>[link]" value="<?php echo esc_attr( $b['link'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Where the banner goes when clicked. Leave empty to link to the homepage.', 'us-news' ); ?></p>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[new_tab]" value="1" <?php checked( $b['new_tab'], 1 ); ?>>
							<?php esc_html_e( 'Open link in a new tab', 'us-news' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="usnews-banner-alt"><?php esc_html_e( 'Alternative text', 'us-news' ); ?></label></th>
					<td>
						<input type="text" id="usnews-banner-alt" class="regular-text" name="<?php echo esc_attr( $name ); ?>[alt]" value="<?php echo esc_attr( $b['alt'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Describes the banner for screen readers and search engines. Leave empty to use the site title.', 'us-news' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save banner', 'us-news' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * "Edit banner" shortcut in the front-end admin bar.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function usnews_banner_admin_bar( $bar ) {
	if ( is_admin() || ! current_user_can( usnews_banner_capability() ) ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'usnews-home-banner',
			'title' => __( 'Edit Banner', 'us-news' ),
			'href'  => admin_url( 'admin.php?page=usnews-home-banner' ),
		)
	);
}
add_action( 'admin_bar_menu', 'usnews_banner_admin_bar', 80 );

/**
 * Front-end output (called from header.php).
 */
function usnews_header_banner() {
	$b   = usnews_get_banner();
	$tag = is_front_page() && ! usnews_is_article_view() ? 'h1' : 'p';

	// The site name stays in the document for screen readers and SEO.
	printf( '<%1$s class="screen-reader-text">%2$s</%1$s>', $tag, esc_html( get_bloginfo( 'name' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- $tag is whitelisted.

	if ( ! $b['enabled'] ) {
		return;
	}

	$alt  = '' !== $b['alt'] ? $b['alt'] : get_bloginfo( 'name' );
	$link = '' !== $b['link'] ? $b['link'] : home_url( '/' );
	$atts = $b['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : ( '' === $b['link'] ? ' rel="home"' : '' );
	?>
	<a class="site-banner" href="<?php echo esc_url( $link ); ?>"<?php echo $atts; // phpcs:ignore WordPress.Security.EscapeOutput -- static strings. ?>>
		<picture>
			<?php if ( $b['mobile_id'] && wp_get_attachment_image_url( $b['mobile_id'], 'full' ) ) : ?>
				<source media="(max-width: 680px)" srcset="<?php echo esc_attr( wp_get_attachment_image_srcset( $b['mobile_id'], 'full' ) ? wp_get_attachment_image_srcset( $b['mobile_id'], 'full' ) : wp_get_attachment_image_url( $b['mobile_id'], 'full' ) ); ?>" sizes="100vw">
			<?php endif; ?>

			<?php if ( $b['desktop_id'] && wp_get_attachment_image_url( $b['desktop_id'], 'full' ) ) : ?>
				<?php
				echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes.
					$b['desktop_id'],
					'full',
					false,
					array(
						'alt'           => $alt,
						'sizes'         => '100vw',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					)
				);
				?>
			<?php else : ?>
				<img
					src="<?php echo esc_url( usnews_banner_default_url( 2400 ) ); ?>"
					srcset="<?php echo esc_attr( usnews_banner_default_url( 1200 ) . ' 1200w, ' . usnews_banner_default_url( 2400 ) . ' 2400w' ); ?>"
					sizes="100vw"
					width="2400"
					height="685"
					alt="<?php echo esc_attr( $alt ); ?>"
					fetchpriority="high"
					decoding="async"
				>
			<?php endif; ?>
		</picture>
	</a>
	<?php
}

/**
 * Whether the current view uses the full-width banner (homepage only).
 *
 * @return bool
 */
function usnews_header_is_full() {
	return (bool) apply_filters( 'usnews_header_is_full', is_front_page() && ! usnews_is_article_view() );
}

/**
 * Logo image for the compact header: core Site Identity logo, else the
 * Customizer footer logo. Empty string when neither is set.
 *
 * @return string <img> HTML.
 */
function usnews_header_logo_img() {
	$id = (int) get_theme_mod( 'custom_logo', 0 );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		$id = (int) get_theme_mod( 'usnews_footer_logo', 0 );
	}
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return '';
	}
	return wp_get_attachment_image(
		$id,
		'thumbnail',
		false,
		array(
			'class'   => 'header-brand__logo',
			'alt'     => '',
			'loading' => 'eager',
			'sizes'   => '72px',
		)
	);
}

/**
 * Compact header for inner pages: logo + site text on the left, small
 * banner on the right (like a 728x90 leaderboard slot).
 */
function usnews_header_compact() {
	$b     = usnews_get_banner();
	$line1 = usnews_get_header_text( 'usnews_header_line1' );
	$line2 = usnews_get_header_text( 'usnews_header_line2' );
	if ( '' === $line2 ) {
		$line2 = get_bloginfo( 'name' );
	}
	?>
	<div class="container header-compact">
		<a class="header-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php echo usnews_header_logo_img(); // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes. ?>
			<span class="header-brand__text">
				<?php if ( '' !== $line1 ) : ?>
					<span class="header-brand__line1"><?php echo esc_html( $line1 ); ?></span>
				<?php endif; ?>
				<span class="header-brand__line2"><?php echo esc_html( $line2 ); ?></span>
			</span>
		</a>

		<?php if ( $b['enabled'] ) : ?>
			<?php
			$alt  = '' !== $b['alt'] ? $b['alt'] : get_bloginfo( 'name' );
			$link = '' !== $b['link'] ? $b['link'] : home_url( '/' );
			$atts = $b['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
			$url  = $b['small_id'] ? wp_get_attachment_image_url( $b['small_id'], 'full' ) : '';
			?>
			<a class="header-compact__banner" href="<?php echo esc_url( $link ); ?>"<?php echo $atts; // phpcs:ignore WordPress.Security.EscapeOutput -- static strings. ?> tabindex="-1">
				<?php if ( $url ) : ?>
					<?php
					echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput -- core escapes.
						$b['small_id'],
						'full',
						false,
						array(
							'alt'      => $alt,
							'sizes'    => '728px',
							'decoding' => 'async',
						)
					);
					?>
				<?php else : ?>
					<img
						src="<?php echo esc_url( usnews_banner_small_default_url( 728 ) ); ?>"
						srcset="<?php echo esc_attr( usnews_banner_small_default_url( 728 ) . ' 728w, ' . usnews_banner_small_default_url( 1456 ) . ' 1456w' ); ?>"
						sizes="728px"
						width="728"
						height="90"
						alt="<?php echo esc_attr( $alt ); ?>"
						decoding="async"
					>
				<?php endif; ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

