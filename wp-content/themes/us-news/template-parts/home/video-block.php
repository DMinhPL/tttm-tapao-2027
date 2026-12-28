<?php
/**
 * Dark "Video" block: featured video + playlist.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_videos = usnews_get_posts( 'video', 5 );
if ( ! $usnews_videos ) {
	return;
}
$usnews_main = array_shift( $usnews_videos );
?>
<section class="news-block video-block" style="--cat:<?php echo esc_attr( usnews_cat_color( 'video' ) ); ?>">
	<?php usnews_section_title( __( 'Audio & Video', 'us-news' ), 'video' ); ?>
	<div class="video-block__body">
		<div class="video-block__main">
			<?php usnews_card( $usnews_main, 'overlay', array( 'video' => true, 'size' => array( 1000, 560 ), 'meta' => array( 'date', 'views' ) ) ); ?>
		</div>
		<div class="video-block__list">
			<?php foreach ( $usnews_videos as $usnews_video ) : ?>
				<?php usnews_card( $usnews_video, 'list', array( 'video' => true, 'meta' => array( 'views' ) ) ); ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
