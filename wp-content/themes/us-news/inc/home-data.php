<?php
/**
 * Real-content queries for the homepage, sidebar and ticker.
 *
 * Every function returns cards in the usnews_post_card() shape so the
 * existing card templates render them unchanged.
 *
 * While a category has fewer real posts than a block needs, the gap is filled
 * with clearly-labelled placeholder cards for that category (so the layout is
 * reviewable before content is imported). They disappear on their own as
 * posts are published. Turn them off with:
 *   add_filter( 'usnews_home_placeholders', '__return_false' );
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_VIEWS_META = 'usnews_views';

/**
 * Real post IDs already shown on this homepage render (avoids duplicates
 * between hero and category blocks).
 *
 * @param int[] $add IDs to record.
 * @return int[]
 */
function usnews_home_seen( array $add = array() ) {
	static $seen = array();
	if ( $add ) {
		$seen = array_values( array_unique( array_merge( $seen, array_map( 'intval', $add ) ) ) );
	}
	return $seen;
}

/**
 * Run a post query and return cards.
 *
 * @param array $args  WP_Query args (merged over sane defaults).
 * @param bool  $dedupe Exclude and record homepage-seen IDs.
 * @return array
 */
function usnews_query_cards( array $args, $dedupe = false ) {
	$args = array_merge(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		),
		$args
	);
	if ( $dedupe && usnews_home_seen() ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? $args['post__not_in'] : array(), usnews_home_seen() );
	}

	$posts = get_posts( $args );
	if ( $dedupe ) {
		usnews_home_seen( wp_list_pluck( $posts, 'ID' ) );
	}
	return array_map( 'usnews_post_card', $posts );
}

/**
 * Placeholder cards for a category (or the whole site when $term is null).
 *
 * @param WP_Term|null $term  Category.
 * @param int          $count How many.
 * @param int          $start Index of the first placeholder (for unique seeds).
 * @return array
 */
function usnews_placeholder_cards( $term, $count, $start = 0 ) {
	if ( $count < 1 || ! apply_filters( 'usnews_home_placeholders', true ) ) {
		return array();
	}

	$name  = $term ? $term->name : get_bloginfo( 'name' );
	$slug  = $term ? $term->slug : 'site';
	$url   = $term ? get_category_link( $term ) : home_url( '/' );
	$cards = array();

	for ( $i = $start; $i < $start + $count; $i++ ) {
		$cards[] = array(
			'id'          => 'ph-' . $slug . '-' . $i,
			'title'       => sprintf( '%s – bài viết mẫu %d', $name, $i + 1 ),
			'excerpt'     => 'Nội dung mẫu. Khối này sẽ tự hiển thị bài viết thật khi chuyên mục có bài đăng.',
			'url'         => $url,
			'cat'         => $slug,
			'cat_name'    => $name,
			'cat_url'     => $url,
			'author'      => get_bloginfo( 'name' ),
			'date'        => wp_date( get_option( 'date_format' ) ),
			'comments'    => 0,
			'views'       => 0,
			'image'       => 'usnews-ph-' . $slug . '-' . $i,
			'placeholder' => true,
		);
	}
	return $cards;
}

/**
 * Posts in a category (children included), padded with placeholders.
 *
 * @param string $slug   Category slug.
 * @param int    $count  Number of cards.
 * @param bool   $dedupe Skip posts already shown on the homepage.
 * @return array Empty when the category does not exist.
 */
function usnews_category_cards( $slug, $count, $dedupe = true ) {
	$term = get_category_by_slug( $slug );
	if ( ! $term ) {
		return array();
	}

	$cards = usnews_query_cards(
		array(
			'cat'            => $term->term_id,
			'posts_per_page' => $count,
		),
		$dedupe
	);
	return array_merge( $cards, usnews_placeholder_cards( $term, $count - count( $cards ), count( $cards ) ) );
}

/**
 * Latest posts site-wide, padded with placeholders.
 *
 * @param int  $count  Number of cards.
 * @param bool $dedupe Skip/record homepage-seen posts.
 * @return array
 */
function usnews_latest_cards( $count, $dedupe = false ) {
	$cards = usnews_query_cards( array( 'posts_per_page' => $count ), $dedupe );
	return array_merge( $cards, usnews_placeholder_cards( null, $count - count( $cards ), count( $cards ) ) );
}

/**
 * Published pinned ("sticky") post IDs, newest first.
 *
 * @param int $limit Max IDs (0 = all).
 * @return int[]
 */
function usnews_pinned_post_ids( $limit = 0 ) {
	$sticky = array_filter( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) );
	if ( ! $sticky ) {
		return array();
	}
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post__in'            => $sticky,
				'posts_per_page'      => $limit ? $limit : count( $sticky ),
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'fields'              => 'ids',
			)
		)
	);
}

/**
 * Homepage hero: pinned posts first (newest pinned first), then the newest
 * posts to fill the remaining slots, then placeholders. Records the shown
 * posts so the blocks below do not repeat them.
 *
 * @param int $count Number of cards.
 * @return array
 */
function usnews_hero_cards( $count ) {
	$pinned = usnews_pinned_post_ids( $count );
	$cards  = array();
	if ( $pinned ) {
		$cards = usnews_query_cards(
			array(
				'post__in'       => $pinned,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $pinned ),
			),
			true
		);
		foreach ( $cards as $i => $card ) {
			$cards[ $i ]['pinned'] = true;
		}
	}
	if ( count( $cards ) < $count ) {
		$cards = array_merge( $cards, usnews_query_cards( array( 'posts_per_page' => $count - count( $cards ) ), true ) );
	}
	return array_merge( $cards, usnews_placeholder_cards( null, $count - count( $cards ), count( $cards ) ) );
}

/**
 * Most-viewed posts (by the usnews_views counter), topped up with the latest
 * posts while few have been viewed, then placeholders.
 *
 * @param int $count Number of cards.
 * @return array
 */
function usnews_popular_cards( $count ) {
	$posts = get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'meta_key'            => USNEWS_VIEWS_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'             => 'meta_value_num',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	$cards = array_map( 'usnews_post_card', $posts );

	if ( count( $cards ) < $count ) {
		$cards = array_merge(
			$cards,
			usnews_query_cards(
				array(
					'posts_per_page' => $count - count( $cards ),
					'post__not_in'   => wp_list_pluck( $posts, 'ID' ),
				)
			)
		);
	}
	return array_merge( $cards, usnews_placeholder_cards( null, $count - count( $cards ), count( $cards ) ) );
}

const USNEWS_VIEWED_COOKIE = 'usnews_viewed';
const USNEWS_VIEWED_MAX     = 200; // Post IDs remembered per browser per day.

/**
 * Whether the request comes from a bot, crawler, link-preview fetcher,
 * monitor or script rather than a person. An empty User-Agent counts as a
 * bot. Filterable via `usnews_is_bot`.
 *
 * @param string|null $ua User-Agent (default: the current request's).
 * @return bool
 */
function usnews_is_bot( $ua = null ) {
	if ( null === $ua ) {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	}
	// In-app browsers (Zalo, Facebook, Telegram, WhatsApp) are real readers, so
	// only their crawlers match: ZaloBot / TelegramBot via "bot", WhatsApp's
	// link-preview fetcher via a leading "WhatsApp/". "Cubot" is a phone brand.
	$pattern = '~(?<!cu)bot\b|bot/|crawl|spider|slurp|mediapartners|facebookexternalhit|facebot|meta-externalagent|^whatsapp/|skypeuripreview|embedly|headless|phantomjs|puppeteer|playwright|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|^curl|wget|python|httpclient|okhttp|go-http|java/|libwww|axios|node-fetch|scrapy|feedfetcher|feedly~i';
	$is_bot  = '' === trim( (string) $ua ) || (bool) preg_match( $pattern, (string) $ua );
	return (bool) apply_filters( 'usnews_is_bot', $is_bot, $ua );
}

/**
 * Post IDs this browser has already been counted for today, from the
 * cookie "YYYYMMDD:id,id,…" (site timezone). A cookie from an earlier day
 * counts as empty.
 *
 * @return int[]
 */
function usnews_viewed_today() {
	$raw = isset( $_COOKIE[ USNEWS_VIEWED_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ USNEWS_VIEWED_COOKIE ] ) ) : '';
	if ( ! preg_match( '/^(\d{8}):([\d,]*)$/', $raw, $m ) || wp_date( 'Ymd' ) !== $m[1] ) {
		return array();
	}
	return array_values( array_filter( array_map( 'intval', explode( ',', $m[2] ) ) ) );
}

/**
 * Remember a counted post in the cookie until midnight (site timezone).
 *
 * @param int[] $ids Post IDs counted today.
 */
function usnews_remember_viewed( array $ids ) {
	if ( headers_sent() ) {
		return;
	}
	$ids      = array_slice( array_values( array_unique( array_map( 'intval', $ids ) ) ), -USNEWS_VIEWED_MAX );
	$midnight = ( new DateTimeImmutable( 'tomorrow', wp_timezone() ) )->getTimestamp();
	$value    = wp_date( 'Ymd' ) . ':' . implode( ',', $ids );
	setcookie(
		USNEWS_VIEWED_COOKIE,
		$value,
		array(
			'expires'  => $midnight,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
	$_COOKIE[ USNEWS_VIEWED_COOKIE ] = $value;
}

/**
 * Count a view when a single post is opened by a visitor.
 *
 * Not counted: logged-in staff (edit_posts), prefetch requests, HEAD
 * requests, bots / crawlers / link previews (usnews_is_bot()), and repeat
 * views of the same post by the same browser on the same day (cookie). A page
 * cache in front of WordPress will make this undercount; switch to a JS/REST
 * beacon then.
 */
function usnews_count_view() {
	if ( ! is_singular( usnews_article_post_types() ) || current_user_can( 'edit_posts' ) ) {
		return;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( 'GET' !== $method ) {
		return;
	}
	$purpose = isset( $_SERVER['HTTP_SEC_PURPOSE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_PURPOSE'] ) ) : '';
	if ( false !== strpos( $purpose, 'prefetch' ) || usnews_is_bot() ) {
		return;
	}
	$id   = get_queried_object_id();
	$seen = usnews_viewed_today();
	if ( in_array( $id, $seen, true ) ) {
		return;
	}
	update_post_meta( $id, USNEWS_VIEWS_META, (int) get_post_meta( $id, USNEWS_VIEWS_META, true ) + 1 );
	$seen[] = $id;
	usnews_remember_viewed( $seen );
}
add_action( 'template_redirect', 'usnews_count_view' );

/**
 * Homepage block layout: which category feeds which block.
 *
 * Edit this list to reorder blocks or point them at other categories. A slug
 * that does not exist is skipped. "pair" renders two column blocks side by
 * side.
 *
 * @return array
 */
function usnews_home_blocks() {
	return apply_filters(
		'usnews_home_blocks',
		array(
			array( 'cat' => 'tin-tuc-giao-hoi', 'layout' => 'split' ),
			array( 'cat' => 'suy-niem-loi-chua', 'layout' => 'grid' ),
			array(
				'pair' => array(
					array( 'cat' => 'ben-me-tapao', 'layout' => 'tiles' ),
					array( 'cat' => 'tai-lieu-ve-duc-maria', 'layout' => 'thumbs' ),
				),
			),
			array( 'cat' => 'tttm-tapao-su-kien-thong-bao', 'layout' => 'stack' ),
			array( 'video' => true ), // Video Clip page (inc/library.php).
			array( 'pair' => array( 'thanh-ca', 'tu-lieu' ) ),
		)
	);
}
