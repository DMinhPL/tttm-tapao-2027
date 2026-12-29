<?php
/**
 * Template Name: Video Gallery
 * Template Post Type: page
 *
 * Page intro (block editor content) + a featured player and a grid of
 * YouTube videos managed in the page's "Videos" meta box (inc/video-gallery.php).
 * Videos load only when clicked (thumbnail first) to keep the page fast.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main site-main--page site-main--videos">
	<div class="container">
		<div class="layout-sidebar layout-sidebar--single">
			<div class="layout-sidebar__main">
				<?php
				while ( have_posts() ) :
					the_post();
					$usnews_is_demo = usnews_videos_use_demo( get_the_ID() );
					$usnews_videos  = usnews_page_videos( get_the_ID() );
					$usnews_first  = $usnews_videos ? $usnews_videos[0] : null;
					?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'article article--page' ); ?>>
						<?php get_template_part( 'template-parts/page/header' ); ?>

						<?php if ( '' !== trim( get_the_content() ) ) : ?>
							<div class="article__content entry-content">
								<?php the_content(); ?>
							</div>
						<?php endif; ?>

						<?php if ( $usnews_is_demo ) : ?>
							<p class="album-meta">
								<?php echo usnews_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php echo esc_html( count( $usnews_videos ) . ' video' ); ?>
								<span class="album-meta__demo">Dữ liệu mẫu</span>
							</p>
							<?php if ( current_user_can( 'edit_post', get_the_ID() ) ) : ?>
								<p class="library-empty">Đang hiển thị <strong>video mẫu</strong> (chỉ để xem bố cục). Video mẫu tự ẩn khi bạn thêm link YouTube trong khung "Videos" của trang này.</p>
							<?php endif; ?>
						<?php endif; ?>

						<?php if ( $usnews_first ) : ?>
							<section class="video-gallery" data-video-gallery aria-label="<?php esc_attr_e( 'Videos', 'us-news' ); ?>">
								<div class="video-gallery__stage">
									<div class="video-gallery__player" data-player data-id="<?php echo esc_attr( $usnews_first['id'] ); ?>">
										<button type="button" class="video-gallery__poster" data-play aria-label="<?php echo esc_attr( sprintf( /* translators: %s: video title. */ __( 'Play video: %s', 'us-news' ), $usnews_first['title'] ) ); ?>">
											<img src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $usnews_first['id'] . '/hqdefault.jpg' ); ?>" alt="" width="480" height="360" data-poster>
											<span class="card__play"><?php echo usnews_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
										</button>
									</div>
									<h2 class="video-gallery__now" data-now><?php echo esc_html( $usnews_first['title'] ); ?></h2>
								</div>

								<?php if ( count( $usnews_videos ) > 1 ) : ?>
									<ol class="video-gallery__list">
										<?php foreach ( $usnews_videos as $usnews_i => $usnews_video ) : ?>
											<li>
												<button type="button" class="video-gallery__item<?php echo 0 === $usnews_i ? ' is-active' : ''; ?>" data-video="<?php echo esc_attr( $usnews_video['id'] ); ?>" data-title="<?php echo esc_attr( $usnews_video['title'] ); ?>"<?php echo 0 === $usnews_i ? ' aria-current="true"' : ''; ?>>
													<span class="video-gallery__thumb">
														<img src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $usnews_video['id'] . '/mqdefault.jpg' ); ?>" alt="" width="320" height="180" loading="lazy">
														<span class="card__play"><?php echo usnews_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
													</span>
													<span class="video-gallery__title"><?php echo esc_html( $usnews_video['title'] ); ?></span>
												</button>
											</li>
										<?php endforeach; ?>
									</ol>
								<?php endif; ?>
							</section>
						<?php else : ?>
							<p class="video-gallery__empty">
								Chưa có video.
								<?php if ( current_user_can( 'edit_post', get_the_ID() ) ) : ?>
									Thêm link YouTube trong khung "Videos" khi sửa trang này.
								<?php endif; ?>
							</p>
						<?php endif; ?>
					</article>
				<?php endwhile; ?>
			</div>

			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
