<?php
/**
 * Archive (categories, tags, dates, authors).
 *
 * Category pages show a breadcrumb through parent categories, the category
 * description, and quick links to its sub-categories (or sibling
 * categories, when on a sub-category), followed by the posts.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

$usnews_term     = get_queried_object();
$usnews_is_cat   = is_category() && $usnews_term instanceof WP_Term;
$usnews_crumbs   = array();
$usnews_chips    = array();
$usnews_chip_all = null;

if ( $usnews_is_cat ) {
	foreach ( array_reverse( get_ancestors( $usnews_term->term_id, 'category', 'taxonomy' ) ) as $usnews_ancestor_id ) {
		$usnews_ancestor = get_term( $usnews_ancestor_id, 'category' );
		$usnews_crumbs[] = array( $usnews_ancestor->name, get_category_link( $usnews_ancestor ) );
	}

	// Children of this category; on a leaf category, its siblings instead.
	$usnews_parent_id = $usnews_term->term_id;
	$usnews_chips     = get_categories( array( 'parent' => $usnews_term->term_id, 'hide_empty' => false ) );
	if ( ! $usnews_chips && $usnews_term->parent ) {
		$usnews_parent_id = $usnews_term->parent;
		$usnews_chips     = get_categories( array( 'parent' => $usnews_term->parent, 'hide_empty' => false ) );
	}
	if ( $usnews_chips ) {
		$usnews_parent   = get_term( $usnews_parent_id, 'category' );
		$usnews_chip_all = array( __( 'All', 'us-news' ), get_category_link( $usnews_parent ), $usnews_parent->term_id === $usnews_term->term_id );
	}
}

get_header();
?>
<main id="main" class="site-main site-main--archive">
	<div class="container">
		<div class="layout-sidebar layout-sidebar--single">
			<div class="layout-sidebar__main">
				<header class="archive-header">
					<nav class="breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'us-news' ); ?>">
						<ol>
							<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'us-news' ); ?></a></li>
							<?php foreach ( $usnews_crumbs as $usnews_crumb ) : ?>
								<li><a href="<?php echo esc_url( $usnews_crumb[1] ); ?>"><?php echo esc_html( $usnews_crumb[0] ); ?></a></li>
							<?php endforeach; ?>
							<li aria-current="page"><span><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></span></li>
						</ol>
					</nav>

					<h1 class="archive-header__title"><?php echo esc_html( $usnews_is_cat ? single_cat_title( '', false ) : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>

					<?php if ( get_the_archive_description() ) : ?>
						<div class="archive-header__desc"><?php the_archive_description(); ?></div>
					<?php endif; ?>

					<?php if ( $usnews_chips ) : ?>
						<nav class="cat-chips" aria-label="<?php esc_attr_e( 'Sub-categories', 'us-news' ); ?>">
							<a class="cat-chip<?php echo $usnews_chip_all[2] ? ' is-active' : ''; ?>" href="<?php echo esc_url( $usnews_chip_all[1] ); ?>"<?php echo $usnews_chip_all[2] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $usnews_chip_all[0] ); ?></a>
							<?php foreach ( $usnews_chips as $usnews_chip ) : ?>
								<?php $usnews_active = $usnews_chip->term_id === $usnews_term->term_id; ?>
								<a class="cat-chip<?php echo $usnews_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( get_category_link( $usnews_chip ) ); ?>"<?php echo $usnews_active ? ' aria-current="page"' : ''; ?>>
									<?php echo esc_html( $usnews_chip->name ); ?>
									<span class="cat-chip__count"><?php echo (int) $usnews_chip->count; ?></span>
								</a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
				</header>

				<?php if ( have_posts() ) : ?>
					<?php
					$usnews_index = 0;
					$usnews_paged = max( 1, (int) get_query_var( 'paged' ) );
					?>
					<div class="archive-list">
						<?php
						while ( have_posts() ) :
							the_post();
							$usnews_card = usnews_post_card( get_post() );
							if ( 0 === $usnews_index && 1 === $usnews_paged ) {
								echo '<div class="archive-list__lead">';
								usnews_card( $usnews_card, 'lead', array( 'size' => array( 1200, 675 ), 'heading' => 'h2' ) );
								echo '</div>';
							} else {
								usnews_card( $usnews_card, 'grid', array( 'size' => array( 600, 400 ), 'heading' => 'h2', 'excerpt' => true ) );
							}
							++$usnews_index;
						endwhile;
						?>
					</div>

					<?php
					the_posts_pagination(
						array(
							'mid_size'  => 1,
							'prev_text' => '&larr; ' . __( 'Newer', 'us-news' ),
							'next_text' => __( 'Older', 'us-news' ) . ' &rarr;',
						)
					);
					?>
				<?php else : ?>
					<div class="archive-empty">
						<p><?php esc_html_e( 'There are no articles in this section yet.', 'us-news' ); ?></p>
						<a class="read-more" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the homepage', 'us-news' ); ?> <?php echo usnews_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					</div>
				<?php endif; ?>
			</div>

			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
