<?php
/**
 * Full-width photo gallery strip.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_photos = usnews_get_mixed_posts( array( 'travel', 'lifestyle', 'world', 'sports', 'food' ), 2 );
?>
<section class="news-block gallery-block">
	<?php usnews_section_title( __( 'Photo Gallery', 'us-news' ) ); ?>
	<div class="gallery-block__grid">
		<?php foreach ( $usnews_photos as $usnews_i => $usnews_photo ) : ?>
			<figure class="gallery-item<?php echo 0 === $usnews_i ? ' gallery-item--wide' : ''; ?>">
				<a href="<?php echo esc_url( $usnews_photo['url'] ); ?>">
					<img src="<?php echo esc_url( usnews_image_url( $usnews_photo['image'] . '-g', 0 === $usnews_i ? 900 : 500, 0 === $usnews_i ? 620 : 300 ) ); ?>" alt="" loading="lazy">
					<span class="gallery-item__icon"><?php echo usnews_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</a>
				<figcaption><?php echo esc_html( $usnews_photo['title'] ); ?></figcaption>
			</figure>
		<?php endforeach; ?>
	</div>
</section>
