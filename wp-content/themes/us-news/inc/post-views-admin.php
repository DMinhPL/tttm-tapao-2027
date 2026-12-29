<?php
/**
 * "Lượt xem" column in Posts > All Posts.
 *
 * Shows the view counter kept by usnews_count_view() (meta USNEWS_VIEWS_META)
 * and lets the list be sorted by it. Posts that were never viewed count as 0
 * and stay in the list when sorting.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the column before the date column.
 *
 * @param array $columns Columns.
 * @return array
 */
function usnews_views_column( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		if ( 'date' === $key ) {
			$out['usnews_views'] = '<span class="dashicons dashicons-visibility" aria-hidden="true"></span><span class="usnews-views-col-label">Lượt xem</span>';
		}
		$out[ $key ] = $label;
	}
	if ( ! isset( $out['usnews_views'] ) ) {
		$out['usnews_views'] = 'Lượt xem';
	}
	return $out;
}
add_filter( 'manage_post_posts_columns', 'usnews_views_column' );

/**
 * Column content.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function usnews_views_column_content( $column, $post_id ) {
	if ( 'usnews_views' !== $column ) {
		return;
	}
	$views = (int) get_post_meta( $post_id, USNEWS_VIEWS_META, true );
	printf(
		'<span class="usnews-views%1$s">%2$s</span>',
		$views ? '' : ' is-zero',
		esc_html( number_format_i18n( $views ) )
	);
}
add_action( 'manage_post_posts_custom_column', 'usnews_views_column_content', 10, 2 );

/**
 * Make the column sortable (first click: most viewed first).
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function usnews_views_sortable( $columns ) {
	$columns['usnews_views'] = array( 'usnews_views', true );
	return $columns;
}
add_filter( 'manage_edit-post_sortable_columns', 'usnews_views_sortable' );

/**
 * Sort by views. A dedicated LEFT JOIN on the views meta (missing = 0) keeps
 * never-viewed posts in the list and sorts them correctly; a meta_query with
 * EXISTS OR NOT EXISTS would order those posts by unrelated meta values.
 *
 * @param array    $clauses SQL clauses.
 * @param WP_Query $query   Query.
 * @return array
 */
function usnews_views_orderby_clauses( $clauses, $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'usnews_views' !== $query->get( 'orderby' ) ) {
		return $clauses;
	}
	global $wpdb;
	$order              = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
	$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS usnews_v ON ( usnews_v.post_id = {$wpdb->posts}.ID AND usnews_v.meta_key = %s )", USNEWS_VIEWS_META );
	$clauses['orderby'] = "COALESCE( CAST( usnews_v.meta_value AS UNSIGNED ), 0 ) {$order}, {$wpdb->posts}.post_date DESC";
	return $clauses;
}
add_filter( 'posts_clauses', 'usnews_views_orderby_clauses', 10, 2 );

/**
 * Column styles on the Posts list only.
 */
function usnews_views_column_styles() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-post' !== $screen->id ) {
		return;
	}
	?>
	<style>
		.fixed .column-usnews_views { width: 96px; text-align: right; }
		.column-usnews_views .dashicons { font-size: 16px; width: 16px; height: 16px; vertical-align: text-bottom; margin-right: 2px; }
		.usnews-views { font-variant-numeric: tabular-nums; font-weight: 600; }
		.usnews-views.is-zero { color: #8c8f94; font-weight: 400; }
		@media screen and (max-width: 782px) { .column-usnews_views .usnews-views-col-label { display: none; } }
	</style>
	<?php
}
add_action( 'admin_head', 'usnews_views_column_styles' );
