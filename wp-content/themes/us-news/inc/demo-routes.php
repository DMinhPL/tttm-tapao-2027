<?php
/**
 * Demo single-post route (phase 1).
 *
 * Dummy cards link to /?usnews_post={cat}-{n}. This file renders those with
 * single.php so the article layout can be reviewed before real posts exist.
 * Real WordPress posts use single.php directly via the normal hierarchy.
 *
 * Remove this file (and its require) once all content is real.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the query var.
 *
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function usnews_demo_query_vars( $vars ) {
	$vars[] = 'usnews_post';
	return $vars;
}
add_filter( 'query_vars', 'usnews_demo_query_vars' );

/**
 * The dummy post requested on this page load, if any.
 *
 * @return array|null
 */
function usnews_demo_current_post() {
	static $post = false;
	if ( false === $post ) {
		$id   = get_query_var( 'usnews_post' );
		$post = $id ? usnews_get_post( sanitize_key( $id ) ) : null;
	}
	return $post;
}

/**
 * True on any article view (real single post or demo article).
 *
 * @return bool
 */
function usnews_is_article_view() {
	return is_singular( 'post' ) || null !== usnews_demo_current_post();
}

/**
 * Use single.php for demo posts.
 *
 * @param string $template Template path.
 * @return string
 */
function usnews_demo_template( $template ) {
	if ( usnews_demo_current_post() ) {
		$single = locate_template( 'single.php' );
		if ( $single ) {
			return $single;
		}
	}
	return $template;
}
add_filter( 'template_include', 'usnews_demo_template' );

/**
 * Document title for demo posts.
 *
 * @param array $parts Title parts.
 * @return array
 */
function usnews_demo_title( $parts ) {
	$post = usnews_demo_current_post();
	if ( $post ) {
		$parts['title'] = $post['title'];
		unset( $parts['tagline'] );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'usnews_demo_title' );

/**
 * Body classes for demo posts.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function usnews_demo_body_class( $classes ) {
	if ( usnews_demo_current_post() ) {
		$classes   = array_diff( $classes, array( 'home', 'blog' ) );
		$classes[] = 'single';
		$classes[] = 'single-post';
		$classes[] = 'usnews-demo-post';
	}
	return $classes;
}
add_filter( 'body_class', 'usnews_demo_body_class' );

/**
 * Article data for single.php, same shape as dummy posts plus:
 * body (HTML), tags, reading_time, prev, next, related, caption.
 *
 * @return array|null
 */
function usnews_get_article() {
	$demo = usnews_demo_current_post();

	if ( $demo ) {
		$article         = $demo;
		$article['body'] = usnews_dummy_article_body( $demo );
		$article['tags'] = usnews_dummy_tags( $demo );
		$n               = (int) substr( strrchr( $demo['id'], '-' ), 1 );
		$prev            = $n > 0 ? usnews_get_posts( $demo['cat'], 1, $n - 1 ) : array();
		$next            = usnews_get_posts( $demo['cat'], 1, $n + 1 );
		$article['prev'] = $prev ? $prev[0] : null;
		$article['next'] = $next ? $next[0] : null;
	} elseif ( is_singular( 'post' ) ) {
		$wp_post    = get_queried_object();
		$cats       = get_the_category( $wp_post->ID );
		$cat_slug   = $cats ? $cats[0]->slug : 'world';
		$known_cats = usnews_dummy_categories();
		$article    = array(
			'id'       => (string) $wp_post->ID,
			'title'    => get_the_title( $wp_post ),
			'excerpt'  => get_the_excerpt( $wp_post ),
			'url'      => get_permalink( $wp_post ),
			'cat'      => isset( $known_cats[ $cat_slug ] ) ? $cat_slug : 'world',
			'cat_name' => $cats ? $cats[0]->name : __( 'News', 'us-news' ),
			'author'   => get_the_author_meta( 'display_name', $wp_post->post_author ),
			'date'     => get_the_date( '', $wp_post ),
			'comments' => (int) get_comments_number( $wp_post ),
			'views'    => (int) get_post_meta( $wp_post->ID, 'usnews_views', true ),
			'image'    => 'usnews-wp-' . $wp_post->ID,
			'thumb'    => get_the_post_thumbnail_url( $wp_post, 'full' ),
			'body'     => apply_filters( 'the_content', $wp_post->post_content ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core hook.
			'tags'     => wp_list_pluck( get_the_tags( $wp_post->ID ) ? get_the_tags( $wp_post->ID ) : array(), 'name' ),
		);
		$prev_post  = get_previous_post();
		$next_post  = get_next_post();
		$to_card    = static function ( $p ) {
			return $p ? array(
				'title' => get_the_title( $p ),
				'url'   => get_permalink( $p ),
				'date'  => get_the_date( '', $p ),
				'image' => 'usnews-wp-' . $p->ID,
				'thumb' => get_the_post_thumbnail_url( $p, 'medium' ),
			) : null;
		};
		$article['prev'] = $to_card( $prev_post );
		$article['next'] = $to_card( $next_post );
	} else {
		return null;
	}

	$words                   = str_word_count( wp_strip_all_tags( $article['body'] ) );
	$article['reading_time'] = max( 1, (int) ceil( $words / 220 ) );

	// Related ("You might also like", 2 cards): still dummy until categories have real posts.
	$article['related'] = usnews_get_posts( $article['cat'], 3, 2 );
	$article['related'] = array_values(
		array_filter(
			$article['related'],
			static function ( $p ) use ( $article ) {
				return $p['title'] !== $article['title'];
			}
		)
	);
	if ( count( $article['related'] ) < 2 ) {
		$article['related'] = array_merge( $article['related'], usnews_get_mixed_posts( array( 'lifestyle', 'travel' ), 3 ) );
	}
	$article['related'] = array_slice( $article['related'], 0, 2 );

	return $article;
}
