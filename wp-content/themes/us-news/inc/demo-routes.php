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
	return is_singular( usnews_article_post_types() ) || null !== usnews_demo_current_post();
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
	} elseif ( is_singular( usnews_article_post_types() ) ) {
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
			'cat_url'  => $cats ? get_category_link( $cats[0] ) : '',
			'caption'  => wp_get_attachment_caption( get_post_thumbnail_id( $wp_post ) ),
			'media'    => ! usnews_content_has_image( $wp_post->post_content, get_post_thumbnail_id( $wp_post ) ),
			'real'     => true,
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
		if ( USNEWS_INTRO_TYPE === $wp_post->post_type ) {
			// Bài giới thiệu: no category; badge/breadcrumb use its label, linking home.
			$article['cat_name'] = usnews_intro_label( $wp_post->ID );
			$article['cat_url']  = home_url( '/' );
		}
		$article['prev'] = $to_card( $prev_post );
		$article['next'] = $to_card( $next_post );
	} else {
		return null;
	}

	// str_word_count() splits Vietnamese words on accented letters, so count by whitespace.
	$words                   = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $article['body'] ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	$article['reading_time'] = max( 1, (int) ceil( $words / 220 ) );

	if ( ! empty( $article['real'] ) ) {
		// Related: the newest other posts in the same category, else the latest posts.
		$args = array(
			'post_type'      => get_post_type( (int) $article['id'] ),
			'posts_per_page' => 2,
			'post__not_in'   => array( (int) $article['id'] ),
		);
		if ( $cats ) {
			$args['cat'] = $cats[0]->term_id;
		}
		$article['related'] = usnews_query_cards( $args );
		if ( count( $article['related'] ) < 2 ) {
			unset( $args['cat'], $args['post_type'] ); // Fall back to the latest news posts.
			$args['post__not_in'] = array_merge( $args['post__not_in'], array_map( 'intval', wp_list_pluck( $article['related'], 'id' ) ) );
			$args['posts_per_page'] = 2 - count( $article['related'] );
			$article['related'] = array_merge( $article['related'], usnews_query_cards( $args ) );
		}
		return $article;
	}

	// Related ("You might also like", 2 cards) for demo posts: dummy cards.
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

/**
 * Whether post content already shows the given attachment (e.g. imported
 * posts whose body starts with the featured image), so the article header
 * does not print the same picture twice. Matches the file name without its
 * size suffix, so a hotlinked copy of the same upload also counts.
 *
 * @param string $content       Raw post content.
 * @param int    $attachment_id Featured image ID.
 * @return bool
 */
function usnews_content_has_image( $content, $attachment_id ) {
	if ( ! $attachment_id || ! preg_match_all( '/<img[^>]+src=["\']([^"\']+)/i', $content, $m ) ) {
		return false;
	}
	$featured = array_filter(
		array_map(
			'usnews_image_key',
			array( (string) get_attached_file( $attachment_id ), (string) get_post_meta( $attachment_id, '_usnews_live_src', true ) )
		)
	);
	foreach ( $m[1] as $src ) {
		if ( in_array( usnews_image_key( $src ), $featured, true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Comparable key for an image path/URL: file name without size suffix,
 * extension, accents, case or punctuation ("19.-Lời-thứ-ba-723x1024.png"
 * and "19.-Loi-thu-ba.png" give the same key).
 *
 * @param string $src Path or URL.
 * @return string Empty when too short to be meaningful.
 */
function usnews_image_key( $src ) {
	$name = rawurldecode( wp_basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
	$name = preg_replace( '/(-\d+x\d+|-scaled)?\.[a-z0-9]+$/i', '', $name );
	$name = preg_replace( '/[^a-z0-9]/', '', strtolower( remove_accents( $name ) ) );
	return strlen( $name ) > 4 ? $name : '';
}
