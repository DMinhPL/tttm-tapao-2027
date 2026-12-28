<?php
/**
 * Site footer.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;
?>
<footer class="site-footer">
	<div class="container site-footer__grid">
		<div class="footer-col footer-col--about">
			<a class="site-logo site-logo--light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="site-logo__mark">US</span><span class="site-logo__text">NEWS</span>
			</a>
			<p><?php esc_html_e( 'Independent reporting on the stories that shape the nation and the world. This text is placeholder copy for the about section.', 'us-news' ); ?></p>
			<ul class="footer-contact">
				<li><?php echo usnews_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>123 Example Avenue, New York, NY</li>
				<li><?php echo usnews_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="mailto:newsroom@example.com">newsroom@example.com</a></li>
				<li><?php echo usnews_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="tel:+10000000000">+1 (000) 000-0000</a></li>
			</ul>
		</div>
		<?php foreach ( usnews_dummy_footer_links() as $title => $links ) : ?>
			<div class="footer-col">
				<h3 class="footer-col__title"><?php echo esc_html( $title ); ?></h3>
				<ul class="footer-links">
					<?php foreach ( $links as $label ) : ?>
						<li><a href="#"><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="site-footer__bottom">
		<div class="container site-footer__bottom-inner">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> US News. <?php esc_html_e( 'All rights reserved.', 'us-news' ); ?></p>
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'footer-menu',
						'depth'          => 1,
					)
				);
			} else {
				echo '<ul class="footer-menu"><li><a href="#">' . esc_html__( 'Home', 'us-news' ) . '</a></li><li><a href="#">' . esc_html__( 'FAQ', 'us-news' ) . '</a></li><li><a href="#">' . esc_html__( 'Support', 'us-news' ) . '</a></li></ul>';
			}
			?>
			<?php usnews_social_links( 'social-links social-links--footer' ); ?>
		</div>
	</div>
</footer>
<button class="back-to-top" type="button" aria-label="<?php esc_attr_e( 'Back to top', 'us-news' ); ?>" hidden>&uarr;</button>
<?php wp_footer(); ?>
</body>
</html>
