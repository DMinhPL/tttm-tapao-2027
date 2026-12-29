<?php
/**
 * Homepage hero: 4 stories, the first one large. Pinned posts first
 * (Ghim lên đầu trang), then the newest posts. See usnews_hero_cards().
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_featured = usnews_hero_cards( 4 );
if ( ! $usnews_featured ) {
	return;
}
$usnews_main = array_shift( $usnews_featured );
?>
<section class="hero" aria-label="Bài viết nổi bật">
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
