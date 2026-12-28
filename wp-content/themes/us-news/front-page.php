<?php
/**
 * Homepage.
 *
 * Phase 1: every section renders dummy data. Order/layout is defined here so
 * sections can be rearranged or wired to real content independently.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main site-main--home">
	<div class="container">

		<?php get_template_part( 'template-parts/home/hero' ); ?>

		<div class="layout-sidebar">
			<div class="layout-sidebar__main">
				<?php
				get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'world', 'layout' => 'split' ) );
				get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'technology', 'layout' => 'grid' ) );
				usnews_ad( 728, 90, 'ad-slot--inline' );
				?>
				<div class="columns-2">
					<?php
					get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'finance', 'layout' => 'column' ) );
					get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'politics', 'layout' => 'column' ) );
					?>
				</div>
				<?php
				get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'sports', 'layout' => 'stack' ) );
				get_template_part( 'template-parts/home/video-block' );
				?>
				<div class="columns-2">
					<?php
					get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'health', 'layout' => 'column' ) );
					get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'lifestyle', 'layout' => 'column' ) );
					?>
				</div>
				<?php get_template_part( 'template-parts/home/category-block', null, array( 'cat' => 'food', 'layout' => 'grid' ) ); ?>
			</div>

			<?php get_sidebar(); ?>
		</div>

		<?php usnews_ad( 970, 90, 'ad-slot--wide' ); ?>
		<?php get_template_part( 'template-parts/home/gallery' ); ?>

	</div>
</main>
<?php
get_footer();
