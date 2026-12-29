<?php
/**
 * Full-width strip of the latest photo albums (Thư viện › Hình ảnh page).
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_page   = usnews_library_page( 'photos' );
$usnews_albums = usnews_album_cards( 5 );
if ( ! $usnews_page || ! $usnews_albums ) {
	return;
}
?>
<section class="news-block gallery-block">
	<?php usnews_section_title( get_the_title( $usnews_page ), '', true, get_permalink( $usnews_page ) ); ?>
	<div class="gallery-block__grid gallery-block__grid--<?php echo (int) count( $usnews_albums ); ?>">
		<?php foreach ( $usnews_albums as $usnews_i => $usnews_album ) : ?>
			<figure class="gallery-item<?php echo 0 === $usnews_i ? ' gallery-item--wide' : ''; ?>">
				<a href="<?php echo esc_url( $usnews_album['url'] ); ?>">
					<img src="<?php echo esc_url( $usnews_album['thumb'] ); ?>" alt="" loading="lazy">
					<span class="gallery-item__icon"><?php echo usnews_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</a>
				<figcaption><?php echo esc_html( $usnews_album['title'] ); ?> <span class="gallery-item__count">· <?php echo esc_html( $usnews_album['count'] . ' ảnh' ); ?></span></figcaption>
			</figure>
		<?php endforeach; ?>
	</div>
</section>
