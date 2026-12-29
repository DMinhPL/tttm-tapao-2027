<?php
/**
 * Photo grid + popup links. Shared by real albums (attachments) and the
 * sample albums.
 *
 * Args:
 * - photos (array) Each: full (URL), thumb (URL or <img> HTML), caption.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_photos = isset( $args['photos'] ) ? (array) $args['photos'] : array();
if ( ! $usnews_photos ) {
	return;
}
?>
<ul class="photo-grid">
	<?php foreach ( $usnews_photos as $usnews_i => $usnews_photo ) : ?>
		<li>
			<a class="photo-grid__item" href="<?php echo esc_url( $usnews_photo['full'] ); ?>" data-lightbox="album" data-caption="<?php echo esc_attr( $usnews_photo['caption'] ); ?>" aria-label="<?php echo esc_attr( sprintf( 'Xem ảnh %d', $usnews_i + 1 ) ); ?>">
				<?php if ( 0 === strpos( $usnews_photo['thumb'], '<img' ) ) : ?>
					<?php echo $usnews_photo['thumb']; // phpcs:ignore WordPress.Security.EscapeOutput -- from wp_get_attachment_image(). ?>
				<?php else : ?>
					<img src="<?php echo esc_url( $usnews_photo['thumb'] ); ?>" alt="" width="600" height="600" loading="<?php echo $usnews_i < 8 ? 'eager' : 'lazy'; ?>">
				<?php endif; ?>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
