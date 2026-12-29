<?php
/**
 * Article header: breadcrumb, category, title, standfirst, meta, share, featured image.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_a = $args['article'] ?? null;
if ( ! $usnews_a ) {
	return;
}
$usnews_img = ! empty( $usnews_a['thumb'] ) ? $usnews_a['thumb'] : usnews_image_url( $usnews_a['image'], 1400, 800 );
?>
<header class="article__header">
	<nav class="breadcrumb" aria-label="Đường dẫn">
		<ol>
			<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a></li>
			<li><a href="<?php echo esc_url( ! empty( $usnews_a['cat_url'] ) ? $usnews_a['cat_url'] : home_url( '/' ) ); ?>"><?php echo esc_html( $usnews_a['cat_name'] ); ?></a></li>
			<li aria-current="page"><span><?php echo esc_html( $usnews_a['title'] ); ?></span></li>
		</ol>
	</nav>

	<?php usnews_cat_badge( $usnews_a ); ?>

	<h1 class="article__title"><?php echo esc_html( $usnews_a['title'] ); ?></h1>

	<?php if ( ! empty( $usnews_a['excerpt'] ) ) : ?>
		<p class="article__standfirst"><?php echo esc_html( wp_strip_all_tags( $usnews_a['excerpt'] ) ); ?></p>
	<?php endif; ?>

	<div class="article__meta-row">
		<div class="article__byline">
			<span class="article__avatar" aria-hidden="true"><?php echo esc_html( mb_substr( $usnews_a['author'], 0, 1 ) ); ?></span>
			<div>
				<span class="article__author">
					<?php
					echo esc_html( $usnews_a['author'] );
					?>
				</span>
				<div class="post-meta">
					<span class="post-meta__item"><?php echo usnews_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $usnews_a['date'] ); ?></span>
					<span class="post-meta__item"><?php echo usnews_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php
						echo esc_html( sprintf( '%d phút đọc', $usnews_a['reading_time'] ) );
						?>
					</span>
					<?php if ( ! empty( $usnews_a['views'] ) ) : ?>
						<span class="post-meta__item"><?php echo usnews_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php
							echo esc_html( sprintf( '%s lượt xem', number_format_i18n( $usnews_a['views'] ) ) );
							?>
						</span>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php usnews_share_buttons( $usnews_a, 'share--compact' ); ?>
	</div>
</header>

<?php if ( ! isset( $usnews_a['media'] ) || $usnews_a['media'] ) : ?>
	<figure class="article__media">
		<img src="<?php echo esc_url( $usnews_img ); ?>" alt="" width="1400" height="800" fetchpriority="high">
		<?php if ( ! empty( $usnews_a['caption'] ) ) : ?>
			<figcaption><?php echo esc_html( $usnews_a['caption'] ); ?></figcaption>
		<?php endif; ?>
	</figure>
<?php endif; ?>
