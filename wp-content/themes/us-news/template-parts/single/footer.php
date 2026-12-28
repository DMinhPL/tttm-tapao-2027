<?php
/**
 * Article footer: tags + share.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_a = $args['article'] ?? null;
if ( ! $usnews_a ) {
	return;
}
?>
<footer class="article__footer">
	<?php if ( ! empty( $usnews_a['tags'] ) ) : ?>
		<div class="article__tags">
			<span class="article__label"><?php esc_html_e( 'Tags', 'us-news' ); ?></span>
			<div class="tag-cloud">
				<?php foreach ( $usnews_a['tags'] as $usnews_tag ) : ?>
					<a href="#">#<?php echo esc_html( $usnews_tag ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	<div class="article__share">
		<span class="article__label"><?php esc_html_e( 'Share this story', 'us-news' ); ?></span>
		<?php usnews_share_buttons( $usnews_a ); ?>
	</div>
</footer>
