<?php
/**
 * Homepage hero: one large featured story + three secondary stories.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_featured = usnews_get_mixed_posts( array( 'world', 'national', 'technology', 'entertainment' ) );
if ( ! $usnews_featured ) {
	return;
}
$usnews_main = array_shift( $usnews_featured );
?>
<section class="hero" aria-label="<?php esc_attr_e( 'Featured stories', 'us-news' ); ?>">
	<div class="hero__main">
		<?php usnews_card( $usnews_main, 'overlay', array( 'size' => array( 1200, 800 ), 'heading' => 'h2', 'excerpt' => true ) ); ?>
	</div>
	<div class="hero__side">
		<?php foreach ( $usnews_featured as $usnews_i => $usnews_post ) : ?>
			<div class="hero__item hero__item--<?php echo (int) $usnews_i; ?>">
				<?php usnews_card( $usnews_post, 'overlay', array( 'size' => 0 === $usnews_i ? array( 900, 450 ) : array( 600, 450 ), 'meta' => array( 'date' ) ) ); ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
