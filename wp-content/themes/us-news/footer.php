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
			<?php echo usnews_get_footer_about(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
		</div>
		<?php
		foreach ( usnews_footer_fallback_columns() as $location => $column ) {
			usnews_footer_column( $location, $column[0], $column[1] );
		}
		?>
	</div>
	<div class="site-footer__bottom">
		<div class="container site-footer__bottom-inner">
			<p class="site-footer__copyright"><?php echo usnews_get_footer_copyright(); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses'd. ?></p>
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
