<?php
/**
 * Home banner module.
 *
 * Admin page "Home Banner" (wp-admin > Home Banner) lets editors change the
 * full-width header banner at any time: desktop image, optional mobile image,
 * link, alt text, new-tab and show/hide. Stored in the `usnews_home_banner`
 * option. Falls back to the bundled default image when no image is chosen.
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

	foreach ( array( 'desktop_id', 'mobile_id' ) as $key ) {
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
		<p class="description"><?php esc_html_e( 'The full-width image shown at the top of every page, between the top bar and the menu. Changes go live as soon as you save.', 'us-news' ); ?></p>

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
