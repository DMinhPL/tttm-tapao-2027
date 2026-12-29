<?php
/**
 * Thư viện: the "Hình ảnh" (photo albums) and "Video Clip" pages.
 *
 * Both used to be post categories; they are now Pages (user decision
 * 2026-12-29) so they render as galleries with a popup viewer instead of
 * post lists. This file finds those pages, feeds the homepage/sidebar from
 * them and 301-redirects the old category URLs.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

/**
 * Library page by key.
 *
 * @param string $key photos | videos.
 * @return WP_Post|null
 */
function usnews_library_page( $key ) {
	$paths = apply_filters(
		'usnews_library_paths',
		array(
			'photos' => 'hinh-anh',
			'videos' => 'video-clip',
		)
	);
	if ( empty( $paths[ $key ] ) ) {
		return null;
	}
	$page = get_page_by_path( $paths[ $key ] );
	return $page && 'publish' === $page->post_status ? $page : null;
}

/**
 * Video cards (usnews_card shape) from the Video Clip page, in editor order.
 *
 * Cards open the video in the popup player (see usnews_card 'lightbox').
 *
 * @param int $count Max videos.
 * @return array
 */
function usnews_video_cards( $count ) {
	$page = usnews_library_page( 'videos' );
	if ( ! $page ) {
		return array();
	}
	$cards = array();
	foreach ( array_slice( usnews_page_videos( $page->ID ), 0, $count ) as $video ) {
		$cards[] = array(
			'id'       => 'yt-' . $video['id'],
			'title'    => '' !== $video['title'] ? $video['title'] : get_the_title( $page ),
			'excerpt'  => '',
			'url'      => 'https://www.youtube.com/watch?v=' . $video['id'],
			'cat'      => 'video-clip',
			'cat_name' => get_the_title( $page ),
			'cat_url'  => get_permalink( $page ),
			'author'   => '',
			'date'     => '',
			'comments' => 0,
			'views'    => 0,
			'image'    => 'yt-' . $video['id'],
			'thumb'    => 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg',
			'youtube'  => $video['id'],
		);
	}
	return $cards;
}

/**
 * Sample videos are shown on the Video Clip page while it has none saved
 * (static preview until the data model is decided).
 *
 * @param int $post_id Page id.
 * @return bool
 */
function usnews_videos_use_demo( $post_id ) {
	$page = usnews_library_page( 'videos' );
	$demo = $page && (int) $page->ID === (int) $post_id && ! usnews_get_videos( $post_id );
	return (bool) apply_filters( 'usnews_videos_use_demo', $demo, $post_id );
}

/**
 * Videos to display for a page: saved videos, or the samples (Video Clip page).
 *
 * @param int $post_id Page id.
 * @return array[] Each: title, id.
 */
function usnews_page_videos( $post_id ) {
	return usnews_videos_use_demo( $post_id ) ? usnews_dummy_videos() : usnews_get_videos( $post_id );
}

/**
 * Latest album cards from the Hình ảnh page.
 *
 * @param int $count Max albums.
 * @return array Each: title, url, thumb, count.
 */
function usnews_album_cards( $count ) {
	$page = usnews_library_page( 'photos' );
	if ( ! $page ) {
		return array();
	}
	$cards = array();
	$real  = usnews_album_query( $page->ID, $count )->posts;
	if ( ! $real ) {
		return usnews_demo_album_cards( $count );
	}
	foreach ( $real as $album ) {
		$cover   = usnews_album_cover_id( $album->ID );
		$cards[] = array(
			'title' => get_the_title( $album ),
			'url'   => get_permalink( $album ),
			'thumb' => $cover ? wp_get_attachment_image_url( $cover, 'large' ) : USNEWS_URI . '/assets/images/placeholder.svg',
			'count' => count( usnews_get_photos( $album->ID ) ),
		);
	}
	return $cards;
}

/**
 * Sample albums are shown while the Hình ảnh page has no real album
 * (static preview until the data model is decided).
 *
 * @return bool
 */
function usnews_albums_use_demo() {
	static $demo = null;
	if ( null === $demo ) {
		$page = usnews_library_page( 'photos' );
		$demo = $page && ! usnews_album_query( $page->ID, 1 )->have_posts();
	}
	return apply_filters( 'usnews_albums_use_demo', $demo );
}

/**
 * URL of a sample album: /hinh-anh/?album={slug}.
 *
 * @param string $slug Sample album slug.
 * @return string
 */
function usnews_demo_album_url( $slug ) {
	$page = usnews_library_page( 'photos' );
	return $page ? add_query_arg( 'album', $slug, get_permalink( $page ) ) : '';
}

/**
 * Sample album cards (same shape as usnews_album_cards()).
 *
 * @param int $count Max albums; 0 = all.
 * @return array
 */
function usnews_demo_album_cards( $count = 0 ) {
	$cards = array();
	foreach ( array_keys( usnews_dummy_albums() ) as $slug ) {
		$album   = usnews_dummy_album( $slug );
		$cards[] = array(
			'title' => $album['title'],
			'url'   => usnews_demo_album_url( $slug ),
			'thumb' => $album['thumb'],
			'count' => $album['count'],
			'date'  => $album['date'],
		);
	}
	return $count ? array_slice( $cards, 0, $count ) : $cards;
}

/**
 * Sample album requested on the Hình ảnh page (?album=slug), if any.
 *
 * @return array|null
 */
function usnews_demo_current_album() {
	$page = usnews_library_page( 'photos' );
	if ( ! $page || ! is_page( $page->ID ) || ! usnews_albums_use_demo() ) {
		return null;
	}
	$slug = sanitize_title( (string) get_query_var( 'album' ) );
	return $slug ? usnews_dummy_album( $slug ) : null;
}

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'album';
		return $vars;
	}
);

// Sample album: its own <title>, and keep sample pages out of search engines.
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		$album = usnews_demo_current_album();
		if ( $album ) {
			$parts['title'] = $album['title'] . ' – Hình ảnh';
		}
		return $parts;
	}
);
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( usnews_demo_current_album() || ( is_page() && usnews_videos_use_demo( get_queried_object_id() ) ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
);

/**
 * 301 the old category URLs (live site) to the new pages.
 */
function usnews_library_redirects() {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
	$map  = array(
		'category/thu-vien/hinh-anh'   => 'photos',
		'category/hinh-anh'            => 'photos',
		'category/thu-vien/video-clip' => 'videos',
		'category/video-clip'          => 'videos',
	);
	foreach ( $map as $old => $key ) {
		if ( $path === $old || 0 === strpos( $path, $old . '/' ) ) {
			$page = usnews_library_page( $key );
			if ( $page ) {
				wp_safe_redirect( get_permalink( $page ), 301 );
				exit;
			}
		}
	}
}
add_action( 'template_redirect', 'usnews_library_redirects' );
