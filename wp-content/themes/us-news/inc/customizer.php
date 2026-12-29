<?php
/**
 * Customizer settings (Appearance > Customize).
 *
 * Footer section: editable copyright line. {year} is replaced with the
 * current year at render time so the line never goes stale.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_COPYRIGHT_MOD = 'usnews_footer_copyright';

/**
 * Default copyright text.
 *
 * @return string
 */
function usnews_copyright_default() {
	return '© {year} Trung Tâm Thánh Mẫu Tàpao. Bảo lưu mọi quyền.';
}

/**
 * Allowed inline HTML in the copyright line.
 *
 * @return array
 */
function usnews_copyright_allowed_html() {
	return array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'strong' => array(),
		'em'     => array(),
		'br'     => array(),
	);
}

/**
 * Sanitize the copyright text: plain text plus a few inline tags.
 *
 * @param string $value Raw input.
 * @return string
 */
function usnews_sanitize_copyright( $value ) {
	return trim( wp_kses( (string) $value, usnews_copyright_allowed_html() ) );
}

/**
 * Register the Footer section and copyright control.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function usnews_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'usnews_footer',
		array(
			'title'    => 'Footer',
			'priority' => 160,
		)
	);

	$wp_customize->add_setting(
		USNEWS_COPYRIGHT_MOD,
		array(
			'type'              => 'theme_mod',
			'default'           => usnews_copyright_default(),
			'sanitize_callback' => 'usnews_sanitize_copyright',
			'transport'         => 'postMessage',
		)
	);

	$wp_customize->add_control(
		USNEWS_COPYRIGHT_MOD,
		array(
			'label'       => 'Dòng copyright',
			'description' => 'Dùng {year} để tự hiển thị năm hiện tại. Cho phép thẻ &lt;a&gt;, &lt;strong&gt;, &lt;em&gt;. Để trống sẽ hiện "© năm + Tên trang web".',
			'section'     => 'usnews_footer',
			'type'        => 'textarea',
		)
	);

	// About column: logo, intro text, contact details.
	$wp_customize->add_setting(
		'usnews_footer_logo',
		array(
			'type'              => 'theme_mod',
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'usnews_footer_logo',
			array(
				'label'       => 'Logo footer',
				'description' => 'Nên dùng ảnh nền trong suốt, màu sáng (footer nền xanh đậm). Để trống sẽ hiện logo chữ theo Tên trang web.',
				'section'     => 'usnews_footer',
				'mime_type'   => 'image',
				'priority'    => 10,
			)
		)
	);

	$fields = array(
		'usnews_footer_about'   => array( 'Đoạn giới thiệu', 'textarea', 'usnews_sanitize_copyright', 'Cho phép thẻ &lt;a&gt;, &lt;strong&gt;, &lt;em&gt;. Để trống sẽ ẩn.' ),
		'usnews_footer_address' => array( 'Địa chỉ', 'text', 'sanitize_text_field', 'Để trống sẽ ẩn.' ),
		'usnews_footer_email'   => array( 'Email', 'email', 'sanitize_email', 'Để trống sẽ ẩn.' ),
		'usnews_footer_phone'   => array( 'Số điện thoại', 'text', 'sanitize_text_field', 'Để trống sẽ ẩn.' ),
	);
	$priority = 20;
	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'type'              => 'theme_mod',
				'default'           => usnews_footer_default( $id ),
				'sanitize_callback' => $field[2],
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $field[0],
				'type'        => $field[1],
				'description' => $field[3],
				'section'     => 'usnews_footer',
				'priority'    => $priority,
			)
		);
		$priority += 10;
	}

	$wp_customize->get_control( USNEWS_COPYRIGHT_MOD )->priority = 100;

	// Live preview without a full page reload.
	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			USNEWS_COPYRIGHT_MOD,
			array(
				'selector'            => '.site-footer__copyright',
				'container_inclusive' => false,
				'render_callback'     => 'usnews_get_footer_copyright',
			)
		);
		$wp_customize->selective_refresh->add_partial(
			'usnews_footer_about',
			array(
				'selector'            => '.footer-col--about',
				'settings'            => array_merge( array( 'usnews_footer_logo' ), array_keys( $fields ) ),
				'container_inclusive' => false,
				'render_callback'     => 'usnews_get_footer_about',
			)
		);
	}
}

/**
 * Defaults for the footer about fields.
 *
 * @param string $id Theme mod id.
 * @return string
 */
function usnews_footer_default( $id ) {
	$defaults = array(
		'usnews_footer_about'   => 'Trung Tâm Thánh Mẫu Tàpao – nơi hành hương kính Đức Mẹ, cầu nguyện và bồi dưỡng đời sống đức tin.',
		'usnews_footer_address' => 'Tánh Linh, Bình Thuận',
		'usnews_footer_email'   => '',
		'usnews_footer_phone'   => '',
	);
	return isset( $defaults[ $id ] ) ? $defaults[ $id ] : '';
}

/**
 * Footer theme mod with its default.
 *
 * @param string $id Theme mod id.
 * @return string
 */
function usnews_footer_mod( $id ) {
	$value = get_theme_mod( $id, usnews_footer_default( $id ) );
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * Inner HTML of the footer about column (logo, intro, contact list).
 *
 * @return string
 */
function usnews_get_footer_about() {
	$name    = get_bloginfo( 'name' );
	$logo_id = (int) get_theme_mod( 'usnews_footer_logo', 0 );
	$logo    = $logo_id ? wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'site-footer__logo-img', 'alt' => $name ) ) : '';

	if ( ! $logo ) {
		$logo = '<span class="site-logo__mark">TTTM</span><span class="site-logo__text">' . esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $name ) : strtoupper( $name ) ) . '</span>';
	}

	$html = '<a class="site-logo site-logo--light" href="' . esc_url( home_url( '/' ) ) . '">' . $logo . '</a>';

	$about = usnews_footer_mod( 'usnews_footer_about' );
	if ( '' !== $about ) {
		$html .= '<p>' . wp_kses( $about, usnews_copyright_allowed_html() ) . '</p>';
	}

	$items   = array();
	$address = usnews_footer_mod( 'usnews_footer_address' );
	$email   = sanitize_email( usnews_footer_mod( 'usnews_footer_email' ) );
	$phone   = usnews_footer_mod( 'usnews_footer_phone' );
	if ( '' !== $address ) {
		$items[] = usnews_icon( 'pin' ) . esc_html( $address );
	}
	if ( '' !== $email ) {
		$items[] = usnews_icon( 'mail' ) . '<a href="' . esc_url( 'mailto:' . antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>';
	}
	if ( '' !== $phone ) {
		$tel     = preg_replace( '/[^0-9+]/', '', $phone );
		$items[] = usnews_icon( 'phone' ) . ( $tel ? '<a href="' . esc_url( 'tel:' . $tel ) . '">' . esc_html( $phone ) . '</a>' : esc_html( $phone ) );
	}
	if ( $items ) {
		$html .= '<ul class="footer-contact"><li>' . implode( '</li><li>', $items ) . '</li></ul>';
	}

	return $html;
}

/**
 * Print one footer link column.
 *
 * Uses the menu assigned to $location (column title = the menu's name, so it
 * is edited in Appearance > Menus). Without a menu, falls back to links built
 * from real pages/categories; nothing prints when that is empty too.
 *
 * @param string $location       Menu location slug.
 * @param string $fallback_title Column title without a menu.
 * @param array  $fallback_links List of [label, url].
 */
function usnews_footer_column( $location, $fallback_title, $fallback_links ) {
	$locations = get_nav_menu_locations();
	$menu      = ! empty( $locations[ $location ] ) ? wp_get_nav_menu_object( $locations[ $location ] ) : false;

	if ( $menu ) {
		echo '<div class="footer-col"><h3 class="footer-col__title">' . esc_html( $menu->name ) . '</h3>';
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => 'footer-links',
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
		echo '</div>';
		return;
	}

	if ( ! $fallback_links ) {
		return;
	}
	echo '<div class="footer-col"><h3 class="footer-col__title">' . esc_html( $fallback_title ) . '</h3><ul class="footer-links">';
	foreach ( $fallback_links as $link ) {
		echo '<li><a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a></li>';
	}
	echo '</ul></div>';
}

/**
 * Fallback footer columns from real content: [location => [title, links]].
 *
 * @return array
 */
function usnews_footer_fallback_columns() {
	$intro = array();
	foreach ( array( 'gioi-thieu-so-luoc-tttm-tapao', 'video-gioi-thieu-tttm-tapao' ) as $path ) {
		$page = get_page_by_path( $path );
		if ( $page ) {
			$intro[] = array( get_the_title( $page ), get_permalink( $page ) );
		}
	}

	$cat_links = function ( $args ) {
		$terms = get_categories(
			array_merge(
				array(
					'hide_empty' => false,
					'exclude'    => array( (int) get_option( 'default_category' ) ),
				),
				$args
			)
		);
		return array_map(
			function ( $term ) {
				return array( $term->name, get_category_link( $term ) );
			},
			$terms
		);
	};

	$library = get_category_by_slug( 'thu-vien' );
	$lib     = $library ? $cat_links( array( 'parent' => $library->term_id ) ) : array();
	foreach ( array( 'photos', 'videos' ) as $key ) {
		$page = usnews_library_page( $key );
		if ( $page ) {
			$lib[] = array( get_the_title( $page ), get_permalink( $page ) );
		}
	}

	return array(
		'footer-1' => array( 'Giới thiệu', $intro ),
		'footer-2' => array( 'Chuyên mục', $cat_links( array( 'parent' => 0 ) ) ),
		'footer-3' => array( $library ? $library->name : 'Thư viện', $lib ),
	);
}
add_action( 'customize_register', 'usnews_customize_register' );

/**
 * Rendered copyright line (safe HTML, without the wrapping <p>).
 *
 * @return string
 */
function usnews_get_footer_copyright() {
	$text = get_theme_mod( USNEWS_COPYRIGHT_MOD, usnews_copyright_default() );
	$text = is_string( $text ) ? trim( $text ) : '';

	if ( '' === $text ) {
		$text = '© {year} ' . esc_html( get_bloginfo( 'name' ) ) . '.';
	}

	$text = str_replace( '{year}', wp_date( 'Y' ), $text );

	return wp_kses( $text, usnews_copyright_allowed_html() );
}

/**
 * Header text next to the logo on inner pages (Customize > Site Identity).
 *
 * @return array mod => array( label, default ).
 */
function usnews_header_text_fields() {
	return array(
		'usnews_header_line1' => array( 'Header – dòng nhỏ (trang con)', 'Giáo phận Phan Thiết' ),
		'usnews_header_line2' => array( 'Header – dòng lớn (trang con)', 'Trung Tâm Thánh Mẫu Tàpao' ),
	);
}

/**
 * Register the header text fields in the core Site Identity section, next to
 * the core Logo control used by the compact header.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function usnews_customize_register_header( $wp_customize ) {
	foreach ( usnews_header_text_fields() as $mod => $field ) {
		$wp_customize->add_setting(
			$mod,
			array(
				'type'              => 'theme_mod',
				'default'           => $field[1],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$mod,
			array(
				'label'       => $field[0],
				'description' => 'usnews_header_line1' === $mod ? 'Hiện cạnh logo ở đầu các trang con (bài viết, chuyên mục, trang). Trang chủ dùng banner lớn. Logo: dùng mục Logo ở trên, nếu trống sẽ lấy logo footer.' : '',
				'section'     => 'title_tagline',
				'type'        => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'usnews_customize_register_header' );

/**
 * Saved header text line.
 *
 * @param string $mod usnews_header_line1 | usnews_header_line2.
 * @return string
 */
function usnews_get_header_text( $mod ) {
	$fields = usnews_header_text_fields();
	return isset( $fields[ $mod ] ) ? trim( (string) get_theme_mod( $mod, $fields[ $mod ][1] ) ) : '';
}

/**
 * Social profiles shown as icons in the topbar and footer.
 * key => [ label, icon text, default URL, URL must contain ].
 *
 * @return array
 */
function usnews_social_fields() {
	return array(
		'facebook' => array( 'Facebook', 'f', 'https://www.facebook.com/trungtamthanhmautapao.org', 'facebook.com' ),
		'youtube'  => array( 'YouTube', '▶', 'https://www.youtube.com/channel/UCQhxtDDHenxxGq34DyaQ-iA', 'youtube.com' ),
	);
}

/**
 * Configured profiles with a URL (empty ones are left out).
 *
 * @return array key => [ label, icon text, URL ].
 */
function usnews_social_profiles() {
	$out = array();
	foreach ( usnews_social_fields() as $key => $f ) {
		$url = trim( (string) get_theme_mod( 'usnews_social_' . $key, $f[2] ) );
		if ( '' !== $url ) {
			$out[ $key ] = array( $f[0], $f[1], $url );
		}
	}
	return $out;
}

/**
 * Customize > Mạng xã hội.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function usnews_customize_register_social( $wp_customize ) {
	$wp_customize->add_section(
		'usnews_social',
		array(
			'title'       => 'Mạng xã hội',
			'description' => 'Liên kết của các biểu tượng mạng xã hội ở thanh trên cùng và chân trang. Để trống để ẩn biểu tượng đó.',
			'priority'    => 36,
		)
	);
	foreach ( usnews_social_fields() as $key => $f ) {
		$wp_customize->add_setting(
			'usnews_social_' . $key,
			array(
				'default'           => $f[2],
				'sanitize_callback' => static function ( $value, $setting ) use ( $f ) {
					$value = esc_url_raw( trim( (string) $value ), array( 'https', 'http' ) );
					if ( '' === $value ) {
						return '';
					}
					$host = (string) wp_parse_url( $value, PHP_URL_HOST );
					return false !== stripos( $host, $f[3] ) ? $value : new WP_Error( 'invalid', sprintf( 'Liên kết %s phải là địa chỉ %s.', $f[0], $f[3] ) );
				},
			)
		);
		$wp_customize->add_control(
			'usnews_social_' . $key,
			array(
				'section'     => 'usnews_social',
				'type'        => 'url',
				'label'       => $f[0],
				'description' => 'Ví dụ: ' . $f[2],
				'input_attrs' => array( 'placeholder' => 'https://' ),
			)
		);
	}
}
add_action( 'customize_register', 'usnews_customize_register_social' );
