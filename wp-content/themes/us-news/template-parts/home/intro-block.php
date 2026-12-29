<?php
/**
 * Homepage "Giới thiệu" block: up to 5 Bài giới thiệu as overlay tiles,
 * two small | one large | two small (themelooks usnews lifestyle layout).
 * Entry 1 (lowest order) is the large centre tile. Fewer entries get a
 * simpler grid (intro-grid--n1 … n4). Hidden when there are none.
 *
 * Order: see usnews_intro_home_posts() in inc/intro-posts.php.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_intro = array_map( 'usnews_intro_card', usnews_intro_home_posts() );
if ( ! $usnews_intro ) {
	return;
}
$usnews_n = count( $usnews_intro );
?>
<section class="intro-block" aria-label="Giới thiệu Trung Tâm Thánh Mẫu Tàpao">
	<div class="intro-grid intro-grid--n<?php echo (int) $usnews_n; ?>">
		<?php foreach ( $usnews_intro as $usnews_i => $usnews_card ) : ?>
			<div class="intro-grid__item intro-grid__item--<?php echo (int) $usnews_i; ?>">
				<?php
				usnews_card(
					$usnews_card,
					'overlay',
					array(
						'size'    => 0 === $usnews_i ? array( 1000, 700 ) : array( 600, 420 ),
						'heading' => 0 === $usnews_i ? 'h2' : 'h3',
						'meta'    => array( 'date' ),
					)
				);
				?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
