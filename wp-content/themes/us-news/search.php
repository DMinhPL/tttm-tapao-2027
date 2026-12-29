<?php
/**
 * Search results: the query, result count, a search box, then results with
 * the query highlighted in titles and snippets (see inc/search.php).
 *
 * When the exact phrase finds nothing, posts containing all of its words are
 * shown instead, labelled as such.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;

$usnews_q        = usnews_search_clean( get_search_query( false ) );
$usnews_results  = array();
$usnews_fallback = false;
$usnews_regex    = usnews_search_regex( array( $usnews_q ) );

if ( '' !== $usnews_q ) {
	if ( have_posts() ) {
		$usnews_results = $wp_query->posts;
	} else {
		$usnews_words = preg_split( '/\s+/u', $usnews_q, -1, PREG_SPLIT_NO_EMPTY );
		if ( count( $usnews_words ) > 1 ) {
			$usnews_more = new WP_Query(
				array(
					's'                   => $usnews_q,
					'usnews_search'       => true,
					'posts_per_page'      => 10,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
			if ( $usnews_more->posts ) {
				$usnews_results  = $usnews_more->posts;
				$usnews_fallback = true;
				$usnews_regex    = usnews_search_regex( $usnews_words );
			}
		}
	}
}

get_header();
?>
<main id="main" class="site-main site-main--archive site-main--search">
	<div class="container">
		<div class="layout-sidebar layout-sidebar--single">
			<div class="layout-sidebar__main">
				<header class="archive-header search-header">
					<nav class="breadcrumb" aria-label="Đường dẫn">
						<ol>
							<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a></li>
							<li aria-current="page"><span>Tìm kiếm</span></li>
						</ol>
					</nav>

					<h1 class="archive-header__title">
						<?php if ( '' !== $usnews_q ) : ?>
							Kết quả tìm kiếm cho <span class="search-header__query">“<?php echo esc_html( $usnews_q ); ?>”</span>
						<?php else : ?>
							Tìm kiếm
						<?php endif; ?>
					</h1>

					<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
						<label class="screen-reader-text" for="usnews-search-page">Từ khóa</label>
						<input type="search" id="usnews-search-page" name="s" value="<?php echo esc_attr( $usnews_q ); ?>" placeholder="Nhập từ khóa, ví dụ: Đức Mẹ Tàpao">
						<button type="submit"><?php echo usnews_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Tìm kiếm</span></button>
					</form>

					<?php if ( '' !== $usnews_q ) : ?>
						<p class="search-header__summary">
							<?php
							if ( $usnews_fallback ) {
								printf( 'Không có bài nào chứa đúng cụm “%s”. Dưới đây là các bài có đủ các từ trong cụm này.', esc_html( $usnews_q ) );
							} elseif ( $usnews_results ) {
								printf( 'Tìm thấy <strong>%s</strong> kết quả.', esc_html( number_format_i18n( $wp_query->found_posts ) ) );
							}
							?>
						</p>
					<?php endif; ?>
				</header>

				<?php if ( $usnews_results ) : ?>
					<div class="search-results">
						<?php foreach ( $usnews_results as $usnews_post ) : ?>
							<?php
							$usnews_card = usnews_post_card( $usnews_post );
							$usnews_type = 'page' === $usnews_post->post_type ? 'Trang' : $usnews_card['cat_name'];
							?>
							<article class="search-result">
								<a class="search-result__media" href="<?php echo esc_url( $usnews_card['url'] ); ?>" tabindex="-1" aria-hidden="true">
									<img src="<?php echo esc_url( $usnews_card['thumb'] ); ?>" alt="" loading="lazy" width="240" height="150">
								</a>
								<div class="search-result__body">
									<div class="search-result__meta">
										<?php if ( $usnews_type ) : ?>
											<span class="search-result__type"><?php echo esc_html( $usnews_type ); ?></span>
										<?php endif; ?>
										<?php if ( 'post' === $usnews_post->post_type ) : ?>
											<span><?php echo esc_html( $usnews_card['date'] ); ?></span>
										<?php endif; ?>
									</div>
									<h2 class="search-result__title"><a href="<?php echo esc_url( $usnews_card['url'] ); ?>"><?php echo usnews_search_highlight( $usnews_card['title'], $usnews_regex ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?></a></h2>
									<p class="search-result__snippet"><?php echo usnews_search_highlight( usnews_search_snippet( $usnews_post, $usnews_regex ), $usnews_regex ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?></p>
								</div>
							</article>
						<?php endforeach; ?>
					</div>

					<?php
					if ( ! $usnews_fallback ) {
						the_posts_pagination(
							array(
								'mid_size'  => 1,
								'prev_text' => '&larr; Trang trước',
								'next_text' => 'Trang sau &rarr;',
							)
						);
					}
					?>
				<?php elseif ( '' !== $usnews_q ) : ?>
					<div class="archive-empty search-empty">
						<p>Không tìm thấy kết quả nào cho <strong>“<?php echo esc_html( $usnews_q ); ?>”</strong>.</p>
						<ul>
							<li>Kiểm tra lại chính tả, hoặc thử từ khóa ngắn hơn.</li>
							<?php if ( usnews_search_has_marks( $usnews_q ) ) : ?>
								<li>Gõ không dấu để tìm rộng hơn, ví dụ: <a href="<?php echo esc_url( get_search_link( remove_accents( $usnews_q ) ) ); ?>"><?php echo esc_html( remove_accents( $usnews_q ) ); ?></a></li>
							<?php endif; ?>
						</ul>
						<a class="read-more" href="<?php echo esc_url( home_url( '/' ) ); ?>">Về trang chủ <?php echo usnews_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					</div>
				<?php else : ?>
					<div class="archive-empty search-empty">
						<p>Nhập từ khóa để tìm bài viết.</p>
					</div>
				<?php endif; ?>
			</div>

			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
