<?php
/**
 * Homepage sidebar (dummy widgets).
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_tabs = array(
	'popular'  => array( __( 'Popular', 'us-news' ), usnews_get_mixed_posts( array( 'world', 'finance', 'sports', 'health' ), 2 ) ),
	'trending' => array( __( 'Trending', 'us-news' ), usnews_get_mixed_posts( array( 'technology', 'entertainment', 'politics', 'travel' ), 3 ) ),
	'watched'  => array( __( 'Most Watched', 'us-news' ), usnews_get_posts( 'video', 4, 1 ) ),
);
// Pass array( 'ads' => false ) via get_sidebar() to hide ad slots (article pages).
$usnews_ads = ! isset( $args['ads'] ) || false !== $args['ads'];
?>
<aside class="layout-sidebar__aside sidebar" aria-label="<?php esc_attr_e( 'Sidebar', 'us-news' ); ?>">

	<section class="widget widget--tabs" data-tabs>
		<div class="tabs__nav" role="tablist">
			<?php $usnews_first = true; ?>
			<?php foreach ( $usnews_tabs as $usnews_key => $usnews_tab ) : ?>
				<button type="button" role="tab" id="tab-<?php echo esc_attr( $usnews_key ); ?>" aria-controls="panel-<?php echo esc_attr( $usnews_key ); ?>" aria-selected="<?php echo $usnews_first ? 'true' : 'false'; ?>" tabindex="<?php echo $usnews_first ? '0' : '-1'; ?>"><?php echo esc_html( $usnews_tab[0] ); ?></button>
				<?php $usnews_first = false; ?>
			<?php endforeach; ?>
		</div>
		<?php $usnews_first = true; ?>
		<?php foreach ( $usnews_tabs as $usnews_key => $usnews_tab ) : ?>
			<div class="tabs__panel" role="tabpanel" id="panel-<?php echo esc_attr( $usnews_key ); ?>" aria-labelledby="tab-<?php echo esc_attr( $usnews_key ); ?>"<?php echo $usnews_first ? '' : ' hidden'; ?>>
				<ol class="ranked-list">
					<?php foreach ( $usnews_tab[1] as $usnews_post ) : ?>
						<li><?php usnews_card( $usnews_post, 'list', array( 'video' => 'watched' === $usnews_key ) ); ?></li>
					<?php endforeach; ?>
				</ol>
			</div>
			<?php $usnews_first = false; ?>
		<?php endforeach; ?>
	</section>

	<?php
	if ( $usnews_ads ) {
		usnews_ad( 300, 250 );
	}
	?>

	<section class="widget widget--tags">
		<h2 class="widget__title"><?php esc_html_e( 'Trending Tags', 'us-news' ); ?></h2>
		<div class="tag-cloud">
			<?php foreach ( array( 'Election', 'Economy', 'Climate', 'AI', 'Health', 'Housing', 'Football', 'Travel', 'Markets', 'Space' ) as $usnews_tag ) : ?>
				<a href="#">#<?php echo esc_html( $usnews_tag ); ?></a>
			<?php endforeach; ?>
		</div>
	</section>

	<?php if ( $usnews_ads ) : ?>
		<div class="sidebar__sticky">
			<?php usnews_ad( 300, 250 ); ?>
		</div>
	<?php endif; ?>
</aside>
