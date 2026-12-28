<?php
/**
 * Static page (e.g. "Giới thiệu sơ lược TTTM Tàpao").
 *
 * Content comes from the block editor. No comments, no ads.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main site-main--page">
	<div class="container">
		<div class="layout-sidebar layout-sidebar--single">
			<div class="layout-sidebar__main">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'article article--page' ); ?>>
						<?php get_template_part( 'template-parts/page/header' ); ?>

						<div class="article__content entry-content">
							<?php
							the_content();
							wp_link_pages(
								array(
									'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'us-news' ),
									'after'  => '</nav>',
								)
							);
							?>
						</div>

						<footer class="article__footer">
							<div class="article__share">
								<span class="article__label"><?php esc_html_e( 'Share', 'us-news' ); ?></span>
								<?php
								usnews_share_buttons(
									array(
										'title' => get_the_title(),
										'url'   => get_permalink(),
									)
								);
								?>
							</div>
						</footer>
					</article>
				<?php endwhile; ?>
			</div>

			<?php get_sidebar( null, array( 'ads' => false ) ); ?>
		</div>
	</div>
</main>
<?php
get_footer();
