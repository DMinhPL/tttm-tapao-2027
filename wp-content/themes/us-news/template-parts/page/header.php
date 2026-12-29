<?php
/**
 * Page header: breadcrumb (with parent pages), title, optional excerpt, featured image.
 *
 * Must be called inside the loop. Args: media (bool, default true) shows the
 * featured image; gallery templates pass false (the image is the album cover).
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
?>
<header class="article__header page-header">
	<nav class="breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'us-news' ); ?>">
		<ol>
			<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a></li>
			<?php foreach ( $usnews_ancestors as $usnews_ancestor ) : ?>
				<li><a href="<?php echo esc_url( get_permalink( $usnews_ancestor ) ); ?>"><?php echo esc_html( get_the_title( $usnews_ancestor ) ); ?></a></li>
			<?php endforeach; ?>
			<li aria-current="page"><span><?php the_title(); ?></span></li>
		</ol>
	</nav>

	<h1 class="article__title"><?php the_title(); ?></h1>

	<?php if ( has_excerpt() ) : ?>
		<p class="article__standfirst"><?php echo esc_html( get_the_excerpt() ); ?></p>
	<?php endif; ?>
</header>

<?php if ( ( ! isset( $args['media'] ) || false !== $args['media'] ) && has_post_thumbnail() ) : ?>
	<figure class="article__media">
		<?php the_post_thumbnail( 'full', array( 'fetchpriority' => 'high' ) ); ?>
		<?php if ( get_the_post_thumbnail_caption() ) : ?>
			<figcaption><?php the_post_thumbnail_caption(); ?></figcaption>
		<?php endif; ?>
	</figure>
<?php endif; ?>
