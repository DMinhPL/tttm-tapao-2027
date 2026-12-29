<?php
/**
 * US News theme bootstrap.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

define( 'USNEWS_VERSION', '0.9.24' );
define( 'USNEWS_DIR', get_template_directory() );
define( 'USNEWS_URI', get_template_directory_uri() );

require USNEWS_DIR . '/inc/dummy-data.php';
require USNEWS_DIR . '/inc/template-tags.php';
require USNEWS_DIR . '/inc/home-data.php';
require USNEWS_DIR . '/inc/demo-routes.php';
require USNEWS_DIR . '/inc/banner.php';
require USNEWS_DIR . '/inc/video-gallery.php';
require USNEWS_DIR . '/inc/photo-albums.php';
require USNEWS_DIR . '/inc/library.php';
require USNEWS_DIR . '/inc/menu.php';
require USNEWS_DIR . '/inc/customizer.php';
require USNEWS_DIR . '/inc/sidebar-widgets.php';
require USNEWS_DIR . '/inc/hero-pins.php';
require USNEWS_DIR . '/inc/post-views-admin.php';
require USNEWS_DIR . '/inc/search.php';
require USNEWS_DIR . '/inc/intro-posts.php';
require USNEWS_DIR . '/inc/weather.php';

/**
 * Theme supports and menu locations.
 */
function usnews_setup() {
	load_theme_textdomain( 'us-news', USNEWS_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 60,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Main Menu (header)', 'us-news' ),
			'footer-1' => 'Footer – cột 1',
			'footer-2' => 'Footer – cột 2',
			'footer-3' => 'Footer – cột 3',
			'footer'   => 'Footer – dòng dưới cùng',
		)
	);
}
add_action( 'after_setup_theme', 'usnews_setup' );

// Archive titles without the "Category:" / "Tag:" prefix.
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

/**
 * Front-end assets.
 */
function usnews_enqueue_assets() {
	wp_enqueue_style(
		'usnews-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Sans+3:wght@600;700&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'usnews-main', USNEWS_URI . '/assets/css/main.css', array( 'usnews-fonts' ), USNEWS_VERSION );
	wp_enqueue_script( 'usnews-main', USNEWS_URI . '/assets/js/main.js', array(), USNEWS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'usnews_enqueue_assets' );

/**
 * Preconnect to font hosts.
 *
 * @param array  $urls          URLs to print for resource hints.
 * @param string $relation_type The relation type the URLs are printed for.
 * @return array
 */
function usnews_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'usnews_resource_hints', 10, 2 );
