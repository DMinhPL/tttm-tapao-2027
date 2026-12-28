<?php
/**
 * Site header: top bar, branding, navigation, breaking news ticker.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'us-news' ); ?></a>

<div class="topbar">
	<div class="container topbar__inner">
		<div class="topbar__left">
			<span class="topbar__item"><?php echo usnews_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( date_i18n( 'l, F j, Y' ) ); ?></span>
			<span class="topbar__item topbar__weather"><?php echo usnews_icon( 'sun' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'New York', 'us-news' ); ?> <strong>21&deg;C</strong></span>
		</div>
		<div class="topbar__right">
			<label class="screen-reader-text" for="usnews-lang"><?php esc_html_e( 'Language', 'us-news' ); ?></label>
			<select id="usnews-lang" class="topbar__lang">
				<option>English</option>
				<option>Español</option>
				<option>Français</option>
			</select>
			<?php usnews_social_links( 'social-links social-links--topbar' ); ?>
		</div>
	</div>
</div>

<header class="site-header">
	<div class="site-header__inner">
		<?php usnews_header_banner(); ?>
	</div>
</header>

<nav class="main-nav" aria-label="<?php esc_attr_e( 'Primary', 'us-news' ); ?>">
	<div class="container main-nav__inner">
		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="usnews-menu">
			<?php echo usnews_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Toggle navigation', 'us-news' ); ?></span>
		</button>
		<div class="main-nav__menu" id="usnews-menu">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'main-menu',
						'depth'          => 2,
					)
				);
			} else {
				usnews_fallback_menu();
			}
			?>
		</div>
		<button class="search-toggle" type="button" aria-expanded="false" aria-controls="usnews-search">
			<?php echo usnews_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Search', 'us-news' ); ?></span>
		</button>
	</div>
	<div class="search-panel" id="usnews-search" hidden>
		<div class="container">
			<form role="search" method="get" class="search-panel__form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="usnews-s"><?php esc_html_e( 'Search for:', 'us-news' ); ?></label>
				<input type="search" id="usnews-s" name="s" placeholder="<?php esc_attr_e( 'Search news, topics, authors…', 'us-news' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>">
				<button type="submit"><?php esc_html_e( 'Search', 'us-news' ); ?></button>
			</form>
		</div>
	</div>
</nav>

<div class="ticker">
	<div class="container ticker__inner">
		<span class="ticker__label"><?php echo usnews_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Breaking', 'us-news' ); ?></span>
		<div class="ticker__viewport">
			<ul class="ticker__track">
				<?php foreach ( usnews_get_mixed_posts( array( 'world', 'finance', 'sports', 'technology', 'politics', 'health' ), 1 ) as $post ) : ?>
					<li><a href="<?php echo esc_url( $post['url'] ); ?>"><?php echo esc_html( $post['title'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<span class="ticker__time"><?php esc_html_e( 'Updated 12 min ago', 'us-news' ); ?></span>
	</div>
</div>
