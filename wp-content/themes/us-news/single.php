<?php
/**
 * Single article.
 *
 * Renders a real post or a demo post (inc/demo-routes.php) through the same
 * article array. No comments, no author box, no ads by design.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_article = usnews_get_article();

get_header();
?>
<div class="reading-progress" aria-hidden="true"><span></span></div>

<main id="main" class="site-main site-main--single">
	<div class="container">
		<?php if ( ! $usnews_article ) : ?>
			<p><?php esc_html_e( 'Article not found.', 'us-news' ); ?></p>
		<?php else : ?>
			<div class="layout-sidebar layout-sidebar--single">
				<div class="layout-sidebar__main">
					<article class="article" style="--cat:<?php echo esc_attr( usnews_cat_color( $usnews_article['cat'] ) ); ?>">
						<?php get_template_part( 'template-parts/single/header', null, array( 'article' => $usnews_article ) ); ?>

						<div class="article__content entry-content">
							<?php echo $usnews_article['body']; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content() output or escaped dummy HTML. ?>
						</div>

						<?php get_template_part( 'template-parts/single/footer', null, array( 'article' => $usnews_article ) ); ?>
					</article>

					<?php get_template_part( 'template-parts/single/post-nav', null, array( 'article' => $usnews_article ) ); ?>
					<?php get_template_part( 'template-parts/single/related', null, array( 'article' => $usnews_article ) ); ?>
				</div>

				<?php get_sidebar( null, array( 'ads' => false ) ); ?>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
