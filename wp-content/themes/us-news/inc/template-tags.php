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
 * Vietnamese long date, e.g. "Thứ Ba, 29/12/2026".
 *
 * Built by hand so it does not depend on the site locale (WPLANG) being vi.
 * Uses the site timezone (Settings > General).
 *
 * @param int|null $timestamp Unix timestamp; defaults to now.
 * @return string
 */
function usnews_vn_date( $timestamp = null ) {
	$weekdays = array( 'Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy' );
	$ts       = null === $timestamp ? time() : (int) $timestamp;

	return $weekdays[ (int) wp_date( 'w', $ts ) ] . ', ' . wp_date( 'd/m/Y', $ts );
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
		'moon'      => '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
		'cloud-sun' => '<path d="M12 3v1.5M5.6 5.6l1 1M3 12h1.5M18.4 5.6l-1 1"/><path d="M8.3 10.2a4 4 0 0 1 7.4-1.4"/><path d="M8 20h9a4 4 0 0 0 .5-8 5.5 5.5 0 0 0-10.4 1.5A3.3 3.3 0 0 0 8 20z"/>',
		'cloud'     => '<path d="M7 19h10a4.5 4.5 0 0 0 .6-9 6 6 0 0 0-11.4 1.8A3.6 3.6 0 0 0 7 19z"/>',
		'fog'       => '<path d="M7 14h10a4 4 0 0 0 .5-8 5.5 5.5 0 0 0-10.4 1.6A3.2 3.2 0 0 0 7 14z"/><path d="M4 18h16M6 21h12"/>',
		'rain'      => '<path d="M7 15h10a4 4 0 0 0 .5-8 5.5 5.5 0 0 0-10.4 1.6A3.2 3.2 0 0 0 7 15z"/><path d="M8 18l-1 3M12 18l-1 3M16 18l-1 3"/>',
		'storm'     => '<path d="M7 14h10a4 4 0 0 0 .5-8 5.5 5.5 0 0 0-10.4 1.6A3.2 3.2 0 0 0 7 14z"/><path d="m12.5 15-2.5 4h3l-2 3"/>',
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
 * Card image for a real post: featured image, else first inline image, else
 * the theme placeholder (never a random stock photo).
 *
 * @param WP_Post|int $post Post.
 * @return string
 */
function usnews_post_image_url( $post ) {
	$post = get_post( $post );
	$url  = get_the_post_thumbnail_url( $post, 'medium_large' );
	if ( $url ) {
		return $url;
	}
	// Imported posts often have an inline image but no featured image.
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $m ) ) {
		return $m[1];
	}
	return USNEWS_URI . '/assets/images/placeholder.svg';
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
		'thumb'    => usnews_post_image_url( $post ),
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
	// Video cards (usnews_video_cards) open in the popup player instead of navigating.
	$popup = '';
	if ( ! empty( $post['youtube'] ) ) {
		$popup = sprintf(
			' data-lightbox="%1$s" data-youtube="%2$s" data-caption="%3$s"',
			esc_attr( ! empty( $args['lightbox'] ) ? $args['lightbox'] : 'videos' ),
			esc_attr( $post['youtube'] ),
			esc_attr( $post['title'] )
		);
	}
	?>
	<article class="card card--<?php echo esc_attr( $variant ); ?>">
		<?php if ( 'text' !== $variant ) : ?>
			<a class="card__media<?php echo ! empty( $post['thumb'] ) && false !== strpos( $post['thumb'], 'hqdefault' ) ? ' card__media--yt43' : ''; ?>" href="<?php echo esc_url( $post['url'] ); ?>" tabindex="-1" aria-hidden="true"<?php echo $popup; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>>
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
				<a href="<?php echo esc_url( $post['url'] ); ?>"<?php echo $popup; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>><?php echo esc_html( $post['title'] ); ?></a>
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
 * Section heading; links to the category archive when $cat is a real category.
 *
 * @param string $title Heading text.
 * @param string $cat   Category slug (for the accent color).
 * @param bool   $more  Link the title + show "Xem tất cả".
 * @param string $url   Link target; defaults to the category archive of $cat.
 */
function usnews_section_title( $title, $cat = '', $more = true, $url = '' ) {
	$color = $cat ? usnews_cat_color( $cat ) : 'var(--c-primary)';
	if ( ! $url && $cat && $more ) {
		$term = get_category_by_slug( $cat );
		$url  = $term ? get_category_link( $term ) : '';
	}
	$url = $more ? $url : '';
	?>
	<div class="section-title" style="--cat:<?php echo esc_attr( $color ); ?>">
		<h2 class="section-title__text">
			<?php if ( $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $title ); ?>
			<?php endif; ?>
		</h2>
		<?php if ( $url ) : ?>
			<a class="section-title__more" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( 'Xem tất cả: ' . $title ); ?>">Xem tất cả <?php echo usnews_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<?php endif; ?>
	</div>
	<?php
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
 * Share buttons: Facebook + copy link only (user decision 2026-12-29).
 *
 * @param array  $post  Post array (title, url).
 * @param string $class Extra wrapper class.
 */
function usnews_share_buttons( $post, $class = '' ) {
	$facebook = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $post['url'] );

	echo '<ul class="share ' . esc_attr( $class ) . '">';
	printf(
		'<li><a class="share__btn share__btn--facebook" href="%1$s" target="_blank" rel="noopener noreferrer" aria-label="Chia sẻ lên Facebook"><span aria-hidden="true">f</span><span class="share__text">Facebook</span></a></li>',
		esc_url( $facebook )
	);
	printf(
		'<li><button type="button" class="share__btn share__btn--copy" data-copy-url="%1$s" data-copied-label="Đã sao chép!" aria-label="Sao chép liên kết"><span aria-hidden="true">&#128279;</span><span class="share__text">Sao chép liên kết</span></button></li>',
		esc_attr( $post['url'] )
	);
	echo '</ul>';
}

/**
 * Social icon links.
 *
 * @param string $class Wrapper class.
 */
function usnews_social_links( $class = 'social-links' ) {
	$profiles = usnews_social_profiles(); // Customize > Mạng xã hội (inc/customizer.php).
	if ( ! $profiles ) {
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( $profiles as $key => $social ) {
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
