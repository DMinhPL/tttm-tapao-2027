<?php
/**
 * Template Name: Photo Albums
 * Template Post Type: page
 *
 * Album index ("Hình ảnh"): intro content + a grid of the page's child pages
 * (each one an album using the "Photo Album" template), newest first.
 *
 * Static preview: while no real album exists, sample albums are listed and
 * ?album={slug} renders a sample album (inc/library.php, dummy-data.php).
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_demo_album = usnews_demo_current_album();

get_header();
?>
<main id="main" class="site-main site-main--page site-main--albums">
	<div class="container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<?php if ( $usnews_demo_album ) : ?>
				<?php // Sample album view. ?>
				<article <?php post_class( 'article article--page article--library' ); ?>>
					<header class="article__header page-header">
						<nav class="breadcrumb" aria-label="Breadcrumb">
							<ol>
								<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a></li>
								<li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
								<li aria-current="page"><span><?php echo esc_html( $usnews_demo_album['title'] ); ?></span></li>
							</ol>
						</nav>
						<h1 class="article__title"><?php echo esc_html( $usnews_demo_album['title'] ); ?></h1>
						<p class="article__standfirst"><?php echo esc_html( $usnews_demo_album['intro'] ); ?></p>
					</header>
					<p class="album-meta">
						<?php echo usnews_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php echo esc_html( $usnews_demo_album['count'] . ' ảnh · ' . $usnews_demo_album['date'] ); ?>
						<span class="album-meta__demo">Dữ liệu mẫu</span>
					</p>
					<?php get_template_part( 'template-parts/library/photo-grid', null, array( 'photos' => $usnews_demo_album['photos'] ) ); ?>
					<p class="album-back"><a href="<?php the_permalink(); ?>">&larr; Tất cả album</a></p>
				</article>

			<?php else : ?>
				<?php
				$usnews_paged  = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
				$usnews_albums = usnews_album_query( get_the_ID(), USNEWS_ALBUMS_PER_PAGE, $usnews_paged );
				$usnews_cards  = array();
				foreach ( $usnews_albums->posts as $usnews_album ) {
					$usnews_cover   = usnews_album_cover_id( $usnews_album->ID );
					$usnews_cards[] = array(
						'title' => get_the_title( $usnews_album ),
						'url'   => get_permalink( $usnews_album ),
						'thumb' => $usnews_cover ? wp_get_attachment_image_url( $usnews_cover, 'medium_large' ) : USNEWS_URI . '/assets/images/placeholder.svg',
						'count' => count( usnews_get_photos( $usnews_album->ID ) ),
						'date'  => get_the_date( '', $usnews_album ),
					);
				}
				$usnews_is_demo = ! $usnews_cards && usnews_albums_use_demo();
				if ( $usnews_is_demo ) {
					$usnews_cards = usnews_demo_album_cards();
				}
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'article article--page article--library' ); ?>>
					<?php get_template_part( 'template-parts/page/header', null, array( 'media' => false ) ); ?>

					<?php if ( '' !== trim( get_the_content() ) ) : ?>
						<div class="article__content entry-content">
							<?php the_content(); ?>
						</div>
					<?php endif; ?>

					<?php if ( $usnews_is_demo && current_user_can( 'publish_pages' ) ) : ?>
						<p class="library-empty">
							Đang hiển thị <strong>album mẫu</strong> (chỉ để xem bố cục). Album mẫu tự ẩn khi có album thật:
							Pages → Add New, chọn Parent = "<?php the_title(); ?>" và Template = "Photo Album".
						</p>
					<?php endif; ?>

					<?php if ( $usnews_cards ) : ?>
						<ul class="album-grid">
							<?php foreach ( $usnews_cards as $usnews_card ) : ?>
								<li class="album-card">
									<a class="album-card__link" href="<?php echo esc_url( $usnews_card['url'] ); ?>">
										<span class="album-card__cover">
											<img src="<?php echo esc_url( $usnews_card['thumb'] ); ?>" alt="" width="800" height="600" loading="lazy">
											<span class="album-card__count"><?php echo usnews_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $usnews_card['count'] . ' ảnh' ); ?></span>
										</span>
										<span class="album-card__title"><?php echo esc_html( $usnews_card['title'] ); ?></span>
										<span class="album-card__date"><?php echo esc_html( $usnews_card['date'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>

						<?php
						$usnews_links = paginate_links(
							array(
								'base'      => trailingslashit( get_permalink() ) . '%_%',
								'format'    => 'page/%#%/',
								'current'   => $usnews_paged,
								'total'     => (int) $usnews_albums->max_num_pages,
								'prev_text' => '&larr; Trước',
								'next_text' => 'Sau &rarr;',
							)
						);
						if ( $usnews_links ) :
							?>
							<nav class="pagination" aria-label="Phân trang album"><div class="nav-links"><?php echo $usnews_links; // phpcs:ignore WordPress.Security.EscapeOutput ?></div></nav>
						<?php endif; ?>
					<?php else : ?>
						<p class="library-empty">Chưa có album nào.</p>
					<?php endif; ?>
				</article>
			<?php endif; ?>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
