<?php
/**
 * Template Name: Photo Album
 * Template Post Type: page
 *
 * One album: intro content + photo grid. Each photo links to its full-size
 * file (works without JS); main.js opens it in the popup viewer with
 * previous/next, keyboard and swipe.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main site-main--page site-main--album">
	<div class="container">
		<?php
		while ( have_posts() ) :
			the_post();
			$usnews_photos = usnews_get_photos( get_the_ID() );
			$usnews_parent = wp_get_post_parent_id( get_the_ID() );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'article article--page article--library' ); ?>>
				<?php get_template_part( 'template-parts/page/header', null, array( 'media' => false ) ); ?>

				<p class="album-meta">
					<?php echo usnews_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo esc_html( count( $usnews_photos ) . ' ảnh · ' . get_the_date() ); ?>
				</p>

				<?php if ( '' !== trim( get_the_content() ) ) : ?>
					<div class="article__content entry-content">
						<?php the_content(); ?>
					</div>
				<?php endif; ?>

				<?php if ( $usnews_photos ) : ?>
					<?php
					$usnews_items = array();
					foreach ( $usnews_photos as $usnews_i => $usnews_id ) {
						$usnews_items[] = array(
							'full'    => wp_get_attachment_image_url( $usnews_id, 'full' ),
							'thumb'   => wp_get_attachment_image( $usnews_id, 'medium_large', false, array( 'loading' => $usnews_i < 8 ? 'eager' : 'lazy' ) ),
							'caption' => (string) wp_get_attachment_caption( $usnews_id ),
						);
					}
					get_template_part( 'template-parts/library/photo-grid', null, array( 'photos' => $usnews_items ) );
					?>
				<?php else : ?>
					<p class="library-empty">
						Album chưa có ảnh.
						<?php if ( current_user_can( 'edit_post', get_the_ID() ) ) : ?>
							Thêm ảnh trong khung "Ảnh trong album" khi sửa trang này.
						<?php endif; ?>
					</p>
				<?php endif; ?>

				<?php if ( $usnews_parent ) : ?>
					<p class="album-back"><a href="<?php echo esc_url( get_permalink( $usnews_parent ) ); ?>">&larr; Tất cả album</a></p>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
