<?php
/**
 * Previous / next article cards.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_a = $args['article'] ?? null;
if ( ! $usnews_a || ( empty( $usnews_a['prev'] ) && empty( $usnews_a['next'] ) ) ) {
	return;
}

$usnews_items = array(
	'prev' => array( __( 'Previous article', 'us-news' ), $usnews_a['prev'] ?? null ),
	'next' => array( __( 'Next article', 'us-news' ), $usnews_a['next'] ?? null ),
);
?>
<nav class="post-nav" aria-label="<?php esc_attr_e( 'More articles', 'us-news' ); ?>">
	<?php foreach ( $usnews_items as $usnews_dir => $usnews_item ) : ?>
		<?php if ( empty( $usnews_item[1] ) ) : ?>
			<span class="post-nav__item post-nav__item--empty"></span>
			<?php continue; ?>
		<?php endif; ?>
		<?php
		$usnews_p   = $usnews_item[1];
		$usnews_img = ! empty( $usnews_p['thumb'] ) ? $usnews_p['thumb'] : usnews_image_url( $usnews_p['image'], 200, 150 );
		?>
		<a class="post-nav__item post-nav__item--<?php echo esc_attr( $usnews_dir ); ?>" href="<?php echo esc_url( $usnews_p['url'] ); ?>" rel="<?php echo esc_attr( $usnews_dir ); ?>">
			<img src="<?php echo esc_url( $usnews_img ); ?>" alt="" width="200" height="150" loading="lazy">
			<span class="post-nav__text">
				<span class="post-nav__label"><?php echo esc_html( $usnews_item[0] ); ?></span>
				<span class="post-nav__title"><?php echo esc_html( $usnews_p['title'] ); ?></span>
				<span class="post-nav__date"><?php echo esc_html( $usnews_p['date'] ); ?></span>
			</span>
		</a>
	<?php endforeach; ?>
</nav>
