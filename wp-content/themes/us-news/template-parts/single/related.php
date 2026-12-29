<?php
/**
 * "You might also like" related articles.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_a = $args['article'] ?? null;
if ( ! $usnews_a || empty( $usnews_a['related'] ) ) {
	return;
}
?>
<section class="news-block related-posts">
	<?php usnews_section_title( 'Có thể bạn quan tâm', $usnews_a['cat'], false ); ?>
	<div class="related-posts__grid">
		<?php foreach ( $usnews_a['related'] as $usnews_post ) : ?>
			<div class="related-posts__item">
				<?php usnews_card( $usnews_post, 'lead', array( 'size' => array( 800, 500 ), 'meta' => array( 'author', 'date' ) ) ); ?>
				<a class="read-more" href="<?php echo esc_url( $usnews_post['url'] ); ?>">Đọc tiếp <?php echo usnews_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		<?php endforeach; ?>
	</div>
</section>
