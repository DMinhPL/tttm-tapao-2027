<?php
/**
 * Fallback template (archives, blog, search). Placeholder until those views are built.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<div class="container">
		<div class="layout-sidebar">
			<div class="layout-sidebar__main">
				<?php if ( have_posts() ) : ?>
					<div class="news-block__grid">
						<?php
						while ( have_posts() ) :
							the_post();
							?>
							<article <?php post_class( 'card card--grid' ); ?>>
								<?php if ( has_post_thumbnail() ) : ?>
									<a class="card__media" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large' ); ?></a>
								<?php endif; ?>
								<div class="card__body">
									<h2 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
									<div class="post-meta"><span class="post-meta__item"><?php echo esc_html( get_the_date() ); ?></span></div>
								</div>
							</article>
						<?php endwhile; ?>
					</div>
					<?php the_posts_pagination(); ?>
				<?php else : ?>
					<p><?php esc_html_e( 'Nothing found.', 'us-news' ); ?></p>
				<?php endif; ?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
