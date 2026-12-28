<?php
/**
 * Category block used across the homepage.
 *
 * Args:
 * - cat    (string) Category slug.
 * - layout (string) split | grid | column | stack.
 *     split:  lead card left, 4 list cards right.
 *     grid:   3 grid cards in a row.
 *     column: lead card on top, 3 text items (for use inside .columns-2).
 *     stack:  wide lead card, 4 list cards in 2 columns below.
 * - title  (string) Optional heading override.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_args   = wp_parse_args(
	$args ?? array(),
	array(
		'cat'    => 'world',
		'layout' => 'split',
		'title'  => '',
	)
);
$usnews_cats   = usnews_dummy_categories();
$usnews_cat    = $usnews_args['cat'];
$usnews_layout = $usnews_args['layout'];

if ( ! isset( $usnews_cats[ $usnews_cat ] ) ) {
	return;
}

$usnews_title = $usnews_args['title'] ? $usnews_args['title'] : $usnews_cats[ $usnews_cat ][0];
$usnews_count = array(
	'split'  => 5,
	'grid'   => 3,
	'column' => 4,
	'stack'  => 5,
);
$usnews_posts = usnews_get_posts( $usnews_cat, $usnews_count[ $usnews_layout ] ?? 5 );
?>
<section class="news-block news-block--<?php echo esc_attr( $usnews_layout ); ?>" style="--cat:<?php echo esc_attr( usnews_cat_color( $usnews_cat ) ); ?>">
	<?php usnews_section_title( $usnews_title, $usnews_cat ); ?>

	<?php if ( 'grid' === $usnews_layout ) : ?>
		<div class="news-block__grid">
			<?php foreach ( $usnews_posts as $usnews_post ) : ?>
				<?php usnews_card( $usnews_post, 'grid', array( 'size' => array( 600, 400 ) ) ); ?>
			<?php endforeach; ?>
		</div>

	<?php else : ?>
		<?php $usnews_lead = array_shift( $usnews_posts ); ?>
		<div class="news-block__body">
			<div class="news-block__lead">
				<?php
				usnews_card(
					$usnews_lead,
					'stack' === $usnews_layout ? 'overlay' : 'lead',
					array(
						'size'    => 'stack' === $usnews_layout ? array( 1200, 600 ) : array( 800, 500 ),
						'meta'    => array( 'author', 'date', 'views' ),
						'excerpt' => 'column' !== $usnews_layout,
					)
				);
				?>
			</div>
			<div class="news-block__list">
				<?php foreach ( $usnews_posts as $usnews_post ) : ?>
					<?php usnews_card( $usnews_post, 'column' === $usnews_layout ? 'text' : 'list' ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</section>
