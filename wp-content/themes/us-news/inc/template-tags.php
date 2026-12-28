<?php
/**
 * Rendering helpers shared by templates.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

/**
 * Placeholder image URL (phase 1). Swap for get_the_post_thumbnail_url() later.
 *
 * @param string $seed Stable seed so the same post always gets the same image.
 * @param int    $w    Width.
 * @param int    $h    Height.
 * @return string
 */
function usnews_image_url( $seed, $w = 800, $h = 500 ) {
	return sprintf( 'https://picsum.photos/seed/%s/%d/%d', rawurlencode( $seed ), (int) $w, (int) $h );
}

/**
 * Inline SVG icon (stroke icons, 24x24 grid).
 *
 * @param string $name Icon name.
 * @return string Safe SVG markup.
 */
function usnews_icon( $name ) {
	$paths = array(
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
		'comment'  => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
		'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'play'     => '<path d="M8 5v14l11-7z" fill="currentColor"/>',
		'pin'      => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'chevron'  => '<path d="m6 9 6 6 6-6"/>',
		'bolt'     => '<path d="M13 2 4 14h7l-1 8 9-12h-7z" fill="currentColor"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'camera'   => '<path d="M4 7h3l2-3h6l2 3h3v13H4z"/><circle cx="12" cy="13" r="4"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'home'     => '<path d="M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z" fill="currentColor" stroke="none"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return '<svg class="icon icon-' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Accent color for a category.
 *
 * @param string $cat Category slug.
 * @return string Hex color.
 */
function usnews_cat_color( $cat ) {
	$cats = usnews_dummy_categories();
	return isset( $cats[ $cat ] ) ? $cats[ $cat ][1] : '#354b9c';
}

/**
 * Card data (same shape as the dummy posts) from a real WordPress post.
 *
 * @param WP_Post|int $post Post.
 * @return array
 */
function usnews_post_card( $post ) {
	$post = get_post( $post );
	$cats = get_the_category( $post->ID );
	// Prefer the most specific (child) category for the badge.
	usort(
		$cats,
		static function ( $a, $b ) {
			return (int) ( 0 === $a->parent ) - (int) ( 0 === $b->parent );
		}
	);
	$cat = $cats ? $cats[0] : null;

	return array(
		'id'       => (string) $post->ID,
		'title'    => get_the_title( $post ),
		'excerpt'  => wp_trim_words( get_the_excerpt( $post ), 28 ),
		'url'      => get_permalink( $post ),
		'cat'      => $cat ? $cat->slug : '',
		'cat_name' => $cat ? $cat->name : '',
		'cat_url'  => $cat ? get_category_link( $cat ) : '',
		'author'   => get_the_author_meta( 'display_name', $post->post_author ),
		'date'     => get_the_date( '', $post ),
		'comments' => 0,
		'views'    => (int) get_post_meta( $post->ID, 'usnews_views', true ),
		'image'    => 'usnews-wp-' . $post->ID,
		'thumb'    => get_the_post_thumbnail_url( $post, 'medium_large' ),
	);
}

/**
 * Category badge.
 *
 * @param array $post Post array.
 */
function usnews_cat_badge( $post ) {
	printf(
		'<a class="cat-badge" href="%3$s" style="--cat:%1$s">%2$s</a>',
		esc_attr( usnews_cat_color( $post['cat'] ) ),
		esc_html( $post['cat_name'] ),
		esc_url( ! empty( $post['cat_url'] ) ? $post['cat_url'] : '#' )
	);
}

/**
 * Post meta line.
 *
 * @param array $post   Post array.
 * @param array $fields Any of: author, date, comments, views.
 */
function usnews_post_meta( $post, $fields = array( 'author', 'date' ) ) {
	$icons = array(
		'author'   => 'user',
		'date'     => 'clock',
		'comments' => 'comment',
		'views'    => 'eye',
	);

	echo '<div class="post-meta">';
	foreach ( $fields as $field ) {
		if ( ! isset( $post[ $field ], $icons[ $field ] ) ) {
			continue;
		}
		$value = 'views' === $field ? number_format_i18n( $post[ $field ] ) : $post[ $field ];
		printf(
			'<span class="post-meta__item post-meta__%1$s">%2$s%3$s</span>',
			esc_attr( $field ),
			usnews_icon( $icons[ $field ] ), // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
			esc_html( $value )
		);
	}
	echo '</div>';
}

/**
 * Post card.
 *
 * Variants:
 * - overlay: image with title on top (hero).
 * - lead:    large image, badge, title, meta, excerpt.
 * - grid:    image, title, meta.
 * - list:    small thumbnail left, title + date right.
 * - text:    title + date only.
 *
 * @param array  $post    Post array.
 * @param string $variant Card variant.
 * @param array  $args    Optional: excerpt (bool), meta (array), video (bool), size (array w,h).
 */
function usnews_card( $post, $variant = 'grid', $args = array() ) {
	$defaults = array(
		'excerpt' => 'lead' === $variant,
		'meta'    => 'list' === $variant || 'text' === $variant ? array( 'date' ) : array( 'author', 'date' ),
		'video'   => false,
		'size'    => 'list' === $variant ? array( 160, 120 ) : array( 800, 500 ),
		'heading' => 'h3',
	);
	$args     = wp_parse_args( $args, $defaults );
	$tag      = in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
	?>
	<article class="card card--<?php echo esc_attr( $variant ); ?>">
		<?php if ( 'text' !== $variant ) : ?>
			<a class="card__media" href="<?php echo esc_url( $post['url'] ); ?>" tabindex="-1" aria-hidden="true">
				<img src="<?php echo esc_url( ! empty( $post['thumb'] ) ? $post['thumb'] : usnews_image_url( $post['image'], $args['size'][0], $args['size'][1] ) ); ?>" alt="" loading="lazy" width="<?php echo (int) $args['size'][0]; ?>" height="<?php echo (int) $args['size'][1]; ?>">
				<?php if ( $args['video'] ) : ?>
					<span class="card__play"><?php echo usnews_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php endif; ?>
			</a>
		<?php endif; ?>
		<div class="card__body">
			<?php if ( in_array( $variant, array( 'overlay', 'lead', 'grid' ), true ) ) : ?>
				<?php usnews_cat_badge( $post ); ?>
			<?php endif; ?>
			<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput -- whitelisted. ?> class="card__title">
				<a href="<?php echo esc_url( $post['url'] ); ?>"><?php echo esc_html( $post['title'] ); ?></a>
			</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php usnews_post_meta( $post, $args['meta'] ); ?>
			<?php if ( $args['excerpt'] ) : ?>
				<p class="card__excerpt"><?php echo esc_html( $post['excerpt'] ); ?></p>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/**
 * Section heading with optional "View all" link.
 *
 * @param string $title Heading text.
 * @param string $cat   Category slug (for the accent color).
 * @param bool   $more  Show "View all" link.
 */
function usnews_section_title( $title, $cat = '', $more = true ) {
	$color = $cat ? usnews_cat_color( $cat ) : 'var(--c-primary)';
	?>
	<div class="section-title" style="--cat:<?php echo esc_attr( $color ); ?>">
		<h2 class="section-title__text"><?php echo esc_html( $title ); ?></h2>
		<?php if ( $more ) : ?>
			<a class="section-title__more" href="#"><?php esc_html_e( 'View all', 'us-news' ); ?> <?php echo usnews_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Ad placeholder box.
 *
 * @param int    $w     Width.
 * @param int    $h     Height.
 * @param string $class Extra class.
 */
function usnews_ad( $w, $h, $class = '' ) {
	printf(
		'<div class="ad-slot %1$s" style="--ad-w:%2$dpx;--ad-ratio:%2$d/%3$d"><span>%4$s %2$d&times;%3$d</span></div>',
		esc_attr( $class ),
		(int) $w,
		(int) $h,
		esc_html__( 'Advertisement', 'us-news' )
	);
}

/**
 * Fallback primary menu built from dummy data (used when no menu is assigned).
 */
function usnews_fallback_menu() {
	echo '<ul class="main-menu">';
	foreach ( usnews_dummy_nav() as $item ) {
		$classes = array( 'main-menu__item' );
		if ( ! empty( $item['current'] ) ) {
			$classes[] = 'is-current';
		}
		if ( ! empty( $item['mega'] ) || ! empty( $item['children'] ) ) {
			$classes[] = 'has-dropdown';
		}
		if ( ! empty( $item['mega'] ) ) {
			$classes[] = 'has-mega';
		}

		echo '<li class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		printf( '<a href="%s">%s', esc_url( $item['url'] ), esc_html( $item['label'] ) );
		if ( in_array( 'has-dropdown', $classes, true ) ) {
			echo usnews_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</a>';

		if ( ! empty( $item['mega'] ) ) {
			echo '<div class="mega-menu"><div class="mega-menu__grid">';
			foreach ( usnews_get_posts( $item['mega'], 4 ) as $post ) {
				usnews_card( $post, 'grid', array( 'meta' => array( 'date' ), 'size' => array( 400, 250 ), 'heading' => 'h4' ) );
			}
			echo '</div></div>';
		} elseif ( ! empty( $item['children'] ) ) {
			echo '<ul class="sub-menu">';
			foreach ( $item['children'] as $child ) {
				$is_current = ! empty( $child['current'] );
				printf(
					'<li%3$s><a href="%1$s"%4$s>%2$s</a></li>',
					esc_url( $child['url'] ),
					esc_html( $child['label'] ),
					$is_current ? ' class="is-current"' : '',
					$is_current ? ' aria-current="page"' : ''
				);
			}
			echo '</ul>';
		}
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * Share buttons (real share URLs + copy link).
 *
 * @param array  $post  Post array (title, url).
 * @param string $class Extra wrapper class.
 */
function usnews_share_buttons( $post, $class = '' ) {
	$url   = rawurlencode( $post['url'] );
	$title = rawurlencode( $post['title'] );
	$links = array(
		'facebook' => array( 'Facebook', 'f', 'https://www.facebook.com/sharer/sharer.php?u=' . $url ),
		'x'        => array( 'X', 'X', 'https://x.com/intent/post?url=' . $url . '&text=' . $title ),
		'linkedin' => array( 'LinkedIn', 'in', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url ),
		'whatsapp' => array( 'WhatsApp', 'wa', 'https://wa.me/?text=' . $title . '%20' . $url ),
		'email'    => array( __( 'Email', 'us-news' ), '', 'mailto:?subject=' . $title . '&body=' . $url ),
	);

	echo '<ul class="share ' . esc_attr( $class ) . '">';
	foreach ( $links as $key => $link ) {
		printf(
			'<li><a class="share__btn share__btn--%1$s" href="%2$s" target="_blank" rel="noopener noreferrer" aria-label="%3$s"><span aria-hidden="true">%4$s</span><span class="share__text">%5$s</span></a></li>',
			esc_attr( $key ),
			esc_url( $link[2] ),
			/* translators: %s: network name. */
			esc_attr( sprintf( __( 'Share on %s', 'us-news' ), $link[0] ) ),
			'email' === $key ? usnews_icon( 'mail' ) : esc_html( $link[1] ), // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG or escaped.
			esc_html( $link[0] )
		);
	}
	printf(
		'<li><button type="button" class="share__btn share__btn--copy" data-copy-url="%1$s" data-copied-label="%2$s" aria-label="%3$s"><span aria-hidden="true">%4$s</span><span class="share__text">%3$s</span></button></li>',
		esc_attr( $post['url'] ),
		esc_attr__( 'Link copied!', 'us-news' ),
		esc_attr__( 'Copy link', 'us-news' ),
		'&#128279;'
	);
	echo '</ul>';
}

/**
 * Social icon links.
 *
 * @param string $class Wrapper class.
 */
function usnews_social_links( $class = 'social-links' ) {
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( usnews_dummy_social() as $key => $social ) {
		printf(
			'<li><a class="social social--%1$s" href="%4$s" target="_blank" rel="noopener noreferrer" aria-label="%2$s"><span aria-hidden="true">%3$s</span></a></li>',
			esc_attr( $key ),
			esc_attr( $social[0] ),
			esc_html( $social[1] ),
			esc_url( $social[2] )
		);
	}
	echo '</ul>';
}
