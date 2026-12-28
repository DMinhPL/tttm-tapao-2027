<?php
/**
 * Main menu module.
 *
 * The header menu is a native WordPress menu assigned to the
 * "Main Menu (header)" location, managed in Appearance > Menus.
 * Editors add categories, pages or custom links and drag items under a
 * parent to create a dropdown (one level deep).
 *
 * This file adapts WordPress menu markup to the theme's styles:
 * - items with children get `has-dropdown` + a chevron,
 * - the current item / its ancestors get `is-current`,
 * - a top-level link to the homepage is shown as a house icon.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether these nav menu args are the header (primary) menu.
 *
 * @param stdClass|array $args wp_nav_menu() args.
 * @return bool
 */
function usnews_is_primary_menu( $args ) {
	$args = (object) $args;
	return isset( $args->theme_location ) && 'primary' === $args->theme_location;
}

/**
 * Theme classes for menu items.
 *
 * @param string[] $classes Item classes.
 * @param WP_Post  $item    Menu item.
 * @param stdClass $args    wp_nav_menu() args.
 * @param int      $depth   Depth.
 * @return string[]
 */
function usnews_menu_item_classes( $classes, $item, $args, $depth = 0 ) {
	if ( ! usnews_is_primary_menu( $args ) ) {
		return $classes;
	}
	if ( 0 === $depth ) {
		$classes[] = 'main-menu__item';
	}
	if ( in_array( 'menu-item-has-children', $classes, true ) ) {
		$classes[] = 'has-dropdown';
	}
	$current = array( 'current-menu-item', 'current-menu-ancestor', 'current-menu-parent', 'current-category-ancestor', 'current-page-ancestor' );
	if ( array_intersect( $current, $classes ) ) {
		$classes[] = 'is-current';
	}
	if ( 0 === $depth && usnews_is_home_link( $item ) ) {
		$classes[] = 'main-menu__item--home';
	}
	return array_unique( $classes );
}
add_filter( 'nav_menu_css_class', 'usnews_menu_item_classes', 10, 4 );

/**
 * Whether a menu item points to the homepage.
 *
 * @param WP_Post $item Menu item.
 * @return bool
 */
function usnews_is_home_link( $item ) {
	return untrailingslashit( (string) $item->url ) === untrailingslashit( home_url( '/' ) );
}

/**
 * Chevron after dropdown parents; house icon for the top-level home link.
 *
 * @param string   $title Item title (already escaped by core).
 * @param WP_Post  $item  Menu item.
 * @param stdClass $args  wp_nav_menu() args.
 * @param int      $depth Depth.
 * @return string
 */
function usnews_menu_item_title( $title, $item, $args, $depth ) {
	if ( ! usnews_is_primary_menu( $args ) || 0 !== $depth ) {
		return $title;
	}
	if ( usnews_is_home_link( $item ) ) {
		return usnews_icon( 'home' ) . '<span class="screen-reader-text">' . $title . '</span>';
	}
	if ( in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		$title .= usnews_icon( 'chevron' );
	}
	return $title;
}
add_filter( 'nav_menu_item_title', 'usnews_menu_item_title', 10, 4 );

/**
 * Help text on the menu editor screen.
 */
function usnews_menu_admin_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'nav-menus' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info"><p>';
	echo wp_kses(
		__( '<strong>Main Menu (header):</strong> add Categories, Pages or Custom Links from the left, then drag an item slightly to the right under another item to put it in that item\'s dropdown. Only one dropdown level is shown. A link to the homepage at the top level is displayed as a house icon.', 'us-news' ),
		array( 'strong' => array() )
	);
	echo '</p></div>';
}
add_action( 'admin_notices', 'usnews_menu_admin_notice' );
