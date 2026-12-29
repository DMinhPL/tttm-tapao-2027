<?php
/**
 * Homepage.
 *
 * Hero = latest posts; blocks below are fed by real categories as listed in
 * usnews_home_blocks() (inc/home-data.php).
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main site-main--home">
	<div class="container">

		<?php get_template_part( 'template-parts/home/hero' ); ?>

		<?php get_template_part( 'template-parts/home/intro-block' ); ?>

		<div class="layout-sidebar">
			<div class="layout-sidebar__main">
				<?php
				foreach ( usnews_home_blocks() as $usnews_block ) {
					if ( isset( $usnews_block['pair'] ) ) {
						echo '<div class="columns-2">';
						// Each item: a category slug (column layout) or array( cat, layout ).
						foreach ( $usnews_block['pair'] as $usnews_item ) {
							$usnews_item = is_array( $usnews_item ) ? $usnews_item : array( 'cat' => $usnews_item );
							get_template_part( 'template-parts/home/category-block', null, $usnews_item + array( 'layout' => 'column' ) );
						}
						echo '</div>';
					} elseif ( isset( $usnews_block['video'] ) ) {
						get_template_part( 'template-parts/home/video-block' );
					} else {
						get_template_part( 'template-parts/home/category-block', null, $usnews_block );
					}
				}
				?>
			</div>

			<?php get_sidebar(); ?>
		</div>

		<?php get_template_part( 'template-parts/home/gallery' ); ?>

	</div>
</main>
<?php
get_footer();
