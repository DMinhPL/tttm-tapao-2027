<?php
/**
 * Dark video block fed by the "Video Clip" page (Thư viện). Clicking a video
 * plays it in the popup player.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_page   = usnews_library_page( 'videos' );
$usnews_videos = usnews_video_cards( 5 );
if ( ! $usnews_page || ! $usnews_videos ) {
	return;
}
$usnews_main = array_shift( $usnews_videos );
?>
<section class="news-block video-block">
	<?php usnews_section_title( get_the_title( $usnews_page ), '', true, get_permalink( $usnews_page ) ); ?>
	<div class="video-block__body">
		<div class="video-block__main">
			<?php usnews_card( $usnews_main, 'overlay', array( 'video' => true, 'size' => array( 1000, 560 ), 'meta' => array(), 'lightbox' => 'home-videos' ) ); ?>
		</div>
		<?php if ( $usnews_videos ) : ?>
			<div class="video-block__list">
				<?php foreach ( $usnews_videos as $usnews_video ) : ?>
					<?php
					$usnews_video['thumb'] = str_replace( 'hqdefault', 'mqdefault', $usnews_video['thumb'] );
					usnews_card( $usnews_video, 'list', array( 'video' => true, 'meta' => array(), 'lightbox' => 'home-videos' ) );
					?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
