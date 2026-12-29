<?php
/**
 * Category block used across the homepage.
 *
 * Args:
 * - cat    (string) Real category slug (children included). Skipped if missing.
 * - layout (string) split | grid | column | stack | tiles | thumbs.
 *     split:  lead card left, 4 list cards right.
 *     grid:   3 grid cards in a row.
 *     column: lead card on top, 3 text items (for use inside .columns-2).
 *     stack:  wide lead card, 4 list cards in 2 columns below.
 *     tiles:  overlay lead card, then a 2x2 grid of small cards (image on
 *             top, date + title below)
 *             (for use inside .columns-2).
 *     thumbs: overlay lead card, then 4 thumbnail + title rows
 *             (for use inside .columns-2).
 * - title  (string) Optional heading override.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_args   = wp_parse_args(
	$args ?? array(),
	array(
		'cat'    => '',
		'layout' => 'split',
		'title'  => '',
	)
);
$usnews_cat    = $usnews_args['cat'];
$usnews_layout = $usnews_args['layout'];
$usnews_term   = $usnews_cat ? get_category_by_slug( $usnews_cat ) : false;

if ( ! $usnews_term ) {
	return;
}

$usnews_title = $usnews_args['title'] ? $usnews_args['title'] : $usnews_term->name;
$usnews_count = array(
	'split'  => 5,
	'grid'   => 3,
	'column' => 4,
	'stack'  => 5,
	'tiles'  => 5,
	'thumbs' => 5,
);
$usnews_posts = usnews_category_cards( $usnews_cat, $usnews_count[ $usnews_layout ] ?? 5 );
if ( ! $usnews_posts ) {
	return;
}
?>
<section class="news-block news-block--<?php echo esc_attr( $usnews_layout ); ?>" style="--cat:<?php echo esc_attr( usnews_cat_color( $usnews_cat ) ); ?>">
	<?php usnews_section_title( $usnews_title, $usnews_cat ); ?>

	<?php if ( 'grid' === $usnews_layout ) : ?>
		<div class="news-block__grid">
			<?php foreach ( $usnews_posts as $usnews_post ) : ?>
				<?php usnews_card( $usnews_post, 'grid', array( 'size' => array( 600, 400 ) ) ); ?>
			<?php endforeach; ?>
		</div>

	<?php elseif ( 'tiles' === $usnews_layout || 'thumbs' === $usnews_layout ) : ?>
		<?php $usnews_lead = array_shift( $usnews_posts ); ?>
		<div class="news-block__lead">
			<?php usnews_card( $usnews_lead, 'overlay', array( 'size' => array( 800, 500 ), 'meta' => array( 'author', 'date' ) ) ); ?>
		</div>
		<?php if ( 'tiles' === $usnews_layout ) : ?>
			<div class="news-block__tiles">
				<?php foreach ( $usnews_posts as $usnews_post ) : ?>
					<?php usnews_card( $usnews_post, 'grid', array( 'size' => array( 400, 250 ), 'meta' => array( 'date' ) ) ); ?>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="news-block__list">
				<?php foreach ( $usnews_posts as $usnews_post ) : ?>
					<?php usnews_card( $usnews_post, 'list' ); ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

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
