<?php
/**
 * Site search tuned for Vietnamese.
 *
 * Core WordPress splits the query into words and matches each one anywhere,
 * and the database collation ignores diacritics. For Vietnamese, where every
 * syllable is a "word", that turns "tín lý" into "tin" AND "ly" and returns
 * most of the site. Here:
 *
 * - The whole query is matched as one phrase (core's `sentence` mode).
 * - A query typed with diacritics matches them exactly (case still ignored):
 *   "tín lý" no longer matches "tin ly". A query typed without diacritics
 *   still matches any accents, so "tin ly" finds "tín lý".
 * - search.php falls back to an all-words search when the phrase finds nothing,
 *   and highlights the query in titles and snippets.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

/** Accent-sensitive, case-insensitive collation (MySQL 8+). */
const USNEWS_SEARCH_COLLATION = 'utf8mb4_0900_as_ci';

/**
 * Precomposed Unicode (NFC) for Vietnamese text.
 *
 * Text pasted from some sources (and much of the content imported from the
 * old site) stores "à" as "a" + combining grave. MySQL collations do not
 * treat that as equal to the precomposed letter users type, so such posts
 * never matched a search.
 *
 * @param string $s Text.
 * @return string
 */
function usnews_nfc( $s ) {
	$s = (string) $s;
	if ( '' === $s || ! preg_match( '/[\x{0300}-\x{036F}]/u', $s ) ) {
		return $s;
	}
	if ( class_exists( 'Normalizer' ) ) {
		$n = Normalizer::normalize( $s, Normalizer::FORM_C );
		return false === $n ? $s : $n;
	}
	static $map = null;
	if ( null === $map ) {
		$map = require __DIR__ . '/vi-nfc-map.php';
	}
	return strtr( $s, $map );
}

/**
 * Store titles, content and excerpts in NFC so they stay searchable.
 *
 * @param array $data Slashed post data.
 * @return array
 */
function usnews_nfc_post_data( $data ) {
	foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $field ) {
		if ( isset( $data[ $field ] ) ) {
			$data[ $field ] = usnews_nfc( $data[ $field ] );
		}
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'usnews_nfc_post_data' );

/**
 * Normalized search string: NFC, quotes removed, spaces collapsed.
 *
 * @param string $s Raw query.
 * @return string
 */
function usnews_search_clean( $s ) {
	$s = str_replace( array( '"', '“', '”' ), ' ', usnews_nfc( $s ) );
	return trim( preg_replace( '/\s+/u', ' ', $s ) );
}

/**
 * Whether the query was typed with Vietnamese diacritics (or đ).
 *
 * @param string $s Query.
 * @return bool
 */
function usnews_search_has_marks( $s ) {
	return remove_accents( $s ) !== $s;
}

/**
 * Whether the database supports the accent-sensitive collation.
 *
 * @return bool
 */
function usnews_search_collation_ok() {
	global $wpdb;
	static $ok = null;
	if ( null === $ok ) {
		$ok = 'utf8mb4' === $wpdb->charset
			&& (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW COLLATION WHERE Collation = %s', USNEWS_SEARCH_COLLATION ) );
	}
	return $ok;
}

/**
 * Main search query: phrase match. Secondary queries opt in with 'usnews_search'.
 *
 * @param WP_Query $query Query.
 */
function usnews_search_pre_get_posts( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	$query->set( 's', usnews_search_clean( $query->get( 's' ) ) );
	$query->set( 'sentence', true );
	$query->set( 'usnews_search', true );
}
add_action( 'pre_get_posts', 'usnews_search_pre_get_posts' );

/**
 * Adjust core's search SQL (MySQL 8+ only):
 * - post_content is matched with HTML tags stripped, so a query does not hit
 *   image file names or links (e.g. "tapao" in every ducmetapao.net URL);
 * - LIKE comparisons become accent-sensitive when the query has diacritics.
 *
 * @param string   $sql   WHERE or ORDER BY fragment built by core.
 * @param WP_Query $query Query.
 * @return string
 */
function usnews_search_sql( $sql, $query ) {
	global $wpdb;
	if ( ! $sql || ! $query->get( 'usnews_search' ) || ! usnews_search_collation_ok() ) {
		return $sql;
	}
	$sql = str_replace( "{$wpdb->posts}.post_content LIKE", "REGEXP_REPLACE({$wpdb->posts}.post_content, '<[^>]*>', ' ') LIKE", $sql );
	if ( usnews_search_has_marks( (string) $query->get( 's' ) ) ) {
		$sql = preg_replace( "/LIKE ('(?:[^'\\\\]|\\\\.)*')/", 'LIKE $1 COLLATE ' . USNEWS_SEARCH_COLLATION, $sql );
	}
	return $sql;
}
add_filter( 'posts_search', 'usnews_search_sql', 10, 2 );
add_filter( 'posts_search_orderby', 'usnews_search_sql', 10, 2 );

/**
 * Regex (with /iu) matching any of the terms. Terms typed without diacritics
 * match accented letters too, mirroring the SQL behaviour.
 *
 * @param string[] $terms Terms.
 * @return string Empty when there is nothing to match.
 */
function usnews_search_regex( array $terms ) {
	static $map = array(
		'a' => 'aàáảãạăằắẳẵặâầấẩẫậ',
		'd' => 'dđ',
		'e' => 'eèéẻẽẹêềếểễệ',
		'i' => 'iìíỉĩị',
		'o' => 'oòóỏõọôồốổỗộơờớởỡợ',
		'u' => 'uùúủũụưừứửữự',
		'y' => 'yỳýỷỹỵ',
	);
	$parts = array();
	foreach ( $terms as $term ) {
		$term = trim( $term );
		if ( '' === $term ) {
			continue;
		}
		if ( usnews_search_has_marks( $term ) ) {
			$parts[] = preg_quote( $term, '~' );
			continue;
		}
		$re = '';
		foreach ( preg_split( '//u', $term, -1, PREG_SPLIT_NO_EMPTY ) as $ch ) {
			$low = strtolower( $ch );
			$re .= isset( $map[ $low ] ) ? '[' . $map[ $low ] . ']' : preg_quote( $ch, '~' );
		}
		$parts[] = $re;
	}
	usort( $parts, static fn( $a, $b ) => strlen( $b ) - strlen( $a ) );
	return $parts ? '~(' . implode( '|', $parts ) . ')~iu' : '';
}

/**
 * Escape text and wrap matches in <mark>.
 *
 * @param string $text  Plain text.
 * @param string $regex From usnews_search_regex().
 * @return string HTML.
 */
function usnews_search_highlight( $text, $regex ) {
	if ( ! $regex ) {
		return esc_html( $text );
	}
	$out = '';
	foreach ( preg_split( $regex, $text, -1, PREG_SPLIT_DELIM_CAPTURE ) as $i => $part ) {
		$out .= $i % 2 ? '<mark>' . esc_html( $part ) . '</mark>' : esc_html( $part );
	}
	return $out;
}

/**
 * Plain-text snippet around the first match in the post body (else the excerpt).
 *
 * @param WP_Post $post  Post.
 * @param string  $regex From usnews_search_regex().
 * @return string Plain text.
 */
function usnews_search_snippet( $post, $regex ) {
	$text = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
	if ( $regex && preg_match( $regex, $text, $m, PREG_OFFSET_CAPTURE ) ) {
		$pos    = mb_strlen( substr( $text, 0, $m[0][1] ) );
		$start  = max( 0, $pos - 80 );
		$len    = 240;
		$chunk  = mb_substr( $text, $start, $len );
		$prefix = $start > 0 ? '… ' : '';
		$suffix = $start + $len < mb_strlen( $text ) ? ' …' : '';
		if ( $prefix ) {
			$chunk = preg_replace( '/^\S*\s/u', '', $chunk ); // Start at a word.
		}
		if ( $suffix ) {
			$chunk = preg_replace( '/\s\S*$/u', '', $chunk ); // End at a word.
		}
		return $prefix . $chunk . $suffix;
	}
	return wp_trim_words( get_the_excerpt( $post ), 40 );
}
