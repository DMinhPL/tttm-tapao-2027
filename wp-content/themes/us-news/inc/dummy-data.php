<?php
/**
 * Dummy data for phase 1 (static UI).
 *
 * Every template reads content through the functions in this file. When a
 * section gets wired to real WordPress data, replace the matching function
 * body (e.g. with WP_Query) and keep the returned array shape.
 *
 * Post shape: id, title, excerpt, url, cat (slug), cat_name, author, date,
 * comments, views, image (seed string for usnews_image_url()).
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categories: slug => [ name, accent color ].
 *
 * @return array
 */
function usnews_dummy_categories() {
	return array(
		'world'         => array( 'World', '#354b9c' ),
		'national'      => array( 'National', '#1d4ed8' ),
		'technology'    => array( 'Technology', '#0891b2' ),
		'finance'       => array( 'Finance', '#15803d' ),
		'politics'      => array( 'Politics', '#7c3aed' ),
		'sports'        => array( 'Sports', '#ea580c' ),
		'entertainment' => array( 'Entertainment', '#db2777' ),
		'health'        => array( 'Health & Fitness', '#059669' ),
		'lifestyle'     => array( 'Lifestyle', '#ca8a04' ),
		'food'          => array( 'Food & Recipes', '#b45309' ),
		'travel'        => array( 'Travel', '#0284c7' ),
		'video'         => array( 'Video', '#354b9c' ),
	);
}

/**
 * Headline pool per category (fictional).
 *
 * @return array
 */
function usnews_dummy_headlines() {
	return array(
		'world'         => array(
			'Coastal nations sign landmark pact to protect shared fishing grounds',
			'Leaders gather for emergency summit as river levels keep rising',
			'Historic rail link reopens after two decades of negotiations',
			'Aid convoys reach remote mountain villages ahead of winter',
			'New trade corridor promises faster routes between three continents',
			'Island nation unveils plan to run entirely on renewable power',
		),
		'national'      => array(
			'Congress weighs bipartisan plan to rebuild aging bridges',
			'Record turnout expected as early voting opens in key states',
			'Wildfire season starts early across the western states',
			'New census estimates show fastest-growing cities of the decade',
			'Federal agency announces overhaul of passport processing',
			'Small towns bet on remote workers to revive main streets',
		),
		'technology'    => array(
			'Chipmakers race to build next generation of low-power processors',
			'Startup claims battery breakthrough that charges in five minutes',
			'Open-source project hits a milestone as volunteers pass one million',
			'Regulators propose new rules for consumer data portability',
			'Satellite internet expands coverage to rural school districts',
			'Why your next laptop might not have a single fan',
		),
		'finance'       => array(
			'Markets close higher as inflation data comes in below forecast',
			'Central bank signals patience on interest rate cuts',
			'Housing starts climb for the third straight month',
			'Retail investors pour money into dividend-paying stocks',
			'Small businesses report easier access to credit this quarter',
			'What a stronger dollar means for your summer travel budget',
		),
		'politics'      => array(
			'Governors push for more say in federal infrastructure spending',
			'Debate night: five takeaways from the first primary showdown',
			'Senate committee advances sweeping election security bill',
			'Mayors form coalition to tackle the housing affordability crisis',
			'Poll shows voters split on proposed tax overhaul',
			'Inside the late-night negotiations that saved the budget deal',
		),
		'sports'        => array(
			'Underdogs stun defending champions in overtime thriller',
			'Rookie quarterback breaks franchise record in debut season',
			'Marathon organizers expect record field for spring race',
			'Veteran striker announces retirement after 18 seasons',
			'League approves expansion team for the Pacific Northwest',
			'Tennis star returns from injury with straight-sets win',
		),
		'entertainment' => array(
			'Indie drama sweeps top honors at the film festival',
			'Long-awaited sequel breaks opening weekend box office records',
			'Legendary band announces surprise reunion tour',
			'Streaming wars heat up as two platforms announce merger',
			'Debut novelist lands seven-figure deal for fantasy trilogy',
			'Behind the scenes of the year\'s most ambitious stage musical',
		),
		'health'        => array(
			'Doctors say a 20-minute walk can boost your mood for hours',
			'New guidelines recommend earlier screening for common cancers',
			'The science behind why sleep matters more than you think',
			'Hospitals adopt AI tools to cut emergency room wait times',
			'Five simple stretches for people who sit all day',
			'Study links Mediterranean diet to sharper memory in older adults',
		),
		'lifestyle'     => array(
			'Minimalist living: how one family cut their belongings in half',
			'The return of the dinner party, and how to host one on a budget',
			'Urban gardening is booming on city rooftops',
			'Designers predict the colors that will define home decor next year',
			'How to build a morning routine that actually sticks',
			'Vintage fashion finds new life with younger shoppers',
		),
		'food'          => array(
			'Weeknight one-pan lemon chicken ready in 30 minutes',
			'The chefs bringing forgotten heirloom grains back to the table',
			'Street food markets you should visit at least once',
			'A beginner\'s guide to baking sourdough at home',
		),
		'travel'        => array(
			'Ten underrated national parks to visit before the crowds',
			'Night trains are back, and travelers are loving the slow route',
			'How to plan a week in the mountains without breaking the bank',
			'Coastal towns where the seafood is worth the drive',
		),
		'video'         => array(
			'Watch: drone footage captures the aurora over the northern lakes',
			'Video explainer: how the new transit line will change commutes',
			'Live session: rising singer performs new album in full',
			'Mini documentary: the last lighthouse keepers on the coast',
			'Highlights: every goal from the weekend\'s derby',
		),
	);
}

/**
 * Get dummy posts for a category.
 *
 * @param string $cat    Category slug from usnews_dummy_categories().
 * @param int    $count  Number of posts.
 * @param int    $offset Start offset (wraps around the headline pool).
 * @return array
 */
function usnews_get_posts( $cat, $count = 5, $offset = 0 ) {
	$cats      = usnews_dummy_categories();
	$headlines = usnews_dummy_headlines();
	$authors   = array( 'Jordan Ellis', 'Priya Nair', 'Marcus Reed', 'Sofia Alvarez', 'Daniel Kim', 'Hannah Brooks' );
	$excerpt   = __( 'A short summary of the story goes here. This dummy paragraph will be replaced by the real post excerpt once the section is connected to WordPress content.', 'us-news' );

	if ( ! isset( $headlines[ $cat ] ) ) {
		return array();
	}

	$pool  = $headlines[ $cat ];
	$posts = array();
	$seed  = crc32( $cat );

	for ( $i = 0; $i < $count; $i++ ) {
		$n       = $offset + $i;
		$hours   = ( ( $seed + $n * 7 ) % 40 ) + $n * 3;
		$posts[] = array(
			'id'       => $cat . '-' . $n,
			'title'    => $pool[ $n % count( $pool ) ],
			'excerpt'  => $excerpt,
			'url'      => usnews_demo_post_url( $cat . '-' . $n ),
			'cat'      => $cat,
			'cat_name' => $cats[ $cat ][0],
			'author'   => $authors[ ( $seed + $n ) % count( $authors ) ],
			'date'     => date_i18n( get_option( 'date_format' ), time() - $hours * HOUR_IN_SECONDS ),
			'comments' => ( $seed + $n * 13 ) % 60,
			'views'    => ( ( $seed + $n * 977 ) % 9000 ) + 500,
			'image'    => 'usnews-' . $cat . '-' . $n,
		);
	}

	return $posts;
}

/**
 * URL of the demo single view for a dummy post (see inc/demo-routes.php).
 *
 * @param string $id Dummy post id, e.g. "world-3".
 * @return string
 */
function usnews_demo_post_url( $id ) {
	return add_query_arg( 'usnews_post', $id, home_url( '/' ) );
}

/**
 * Look up one dummy post by id ("{cat}-{n}").
 *
 * @param string $id Dummy post id.
 * @return array|null
 */
function usnews_get_post( $id ) {
	if ( ! preg_match( '/^([a-z]+)-(\d{1,3})$/', (string) $id, $m ) ) {
		return null;
	}
	$found = usnews_get_posts( $m[1], 1, (int) $m[2] );
	return $found ? $found[0] : null;
}

/**
 * Tags for a dummy post.
 *
 * @param array $post Post array.
 * @return string[]
 */
function usnews_dummy_tags( $post ) {
	$pool = array( 'Breaking', 'Analysis', 'Explainer', 'Economy', 'Climate', 'Policy', 'Community', 'Innovation', 'Opinion', 'Data' );
	$seed = crc32( $post['id'] );
	$tags = array( $post['cat_name'] );
	for ( $i = 0; $i < 4; $i++ ) {
		$tags[] = $pool[ ( $seed + $i * 3 ) % count( $pool ) ];
	}
	return array_values( array_unique( $tags ) );
}

/**
 * Dummy article body (HTML). Mirrors what the_content() will output later:
 * paragraphs, subheadings, a list, an inline figure and a blockquote.
 *
 * @param array $post Post array.
 * @return string Trusted static HTML.
 */
function usnews_dummy_article_body( $post ) {
	$p = array(
		__( 'This opening paragraph sets the scene for the story. In the real article it will summarize who, what, when and where, giving readers the essential facts before the details that follow. For now it is placeholder text so the layout can be reviewed.', 'us-news' ),
		__( 'Officials described the development as a turning point, while independent observers urged caution until more data becomes available. The coming weeks are expected to bring further announcements as the situation evolves.', 'us-news' ),
		__( 'Residents interviewed for this story shared a mix of optimism and concern. Several said they had been following the issue closely for months, and that clear communication would matter as much as the decision itself.', 'us-news' ),
		__( 'Analysts note that similar efforts elsewhere have produced uneven results. Funding, local support and long-term planning tend to separate the projects that succeed from those that stall.', 'us-news' ),
		__( 'What happens next will depend on several moving parts. Our newsroom will keep updating this story as new information is confirmed.', 'us-news' ),
	);

	$h = static function ( $text ) {
		return esc_html( $text );
	};

	ob_start();
	?>
	<p class="article__lead"><?php echo $h( $p[0] ); ?></p>
	<p><?php echo $h( $p[1] ); ?></p>
	<h2><?php esc_html_e( 'How we got here', 'us-news' ); ?></h2>
	<p><?php echo $h( $p[2] ); ?></p>
	<ul>
		<li><?php esc_html_e( 'The proposal was first introduced earlier this year.', 'us-news' ); ?></li>
		<li><?php esc_html_e( 'Public hearings drew record attendance.', 'us-news' ); ?></li>
		<li><?php esc_html_e( 'A revised version addressed most early objections.', 'us-news' ); ?></li>
		<li><?php esc_html_e( 'Final approval is expected within the next quarter.', 'us-news' ); ?></li>
	</ul>
	<figure class="wp-block-image">
		<img src="<?php echo esc_url( usnews_image_url( $post['image'] . '-inline', 1200, 700 ) ); ?>" alt="" loading="lazy" width="1200" height="700">
		<figcaption><?php esc_html_e( 'Placeholder photo caption describing the scene. Photo: Staff photographer', 'us-news' ); ?></figcaption>
	</figure>
	<p><?php echo $h( $p[3] ); ?></p>
	<blockquote class="wp-block-quote">
		<p><?php esc_html_e( 'We have a real chance to get this right, but only if we keep listening to the people it affects most.', 'us-news' ); ?></p>
		<cite><?php esc_html_e( 'Community leader, speaking at a public forum', 'us-news' ); ?></cite>
	</blockquote>
	<h2><?php esc_html_e( 'What comes next', 'us-news' ); ?></h2>
	<p><?php echo $h( $p[4] ); ?></p>
	<?php
	return (string) ob_get_clean();
}

/**
 * Mixed posts across several categories (hero, ticker, tabs...).
 *
 * @param array $cats   Category slugs.
 * @param int   $offset Offset passed to each category.
 * @return array One post per category.
 */
function usnews_get_mixed_posts( array $cats, $offset = 0 ) {
	$posts = array();
	foreach ( $cats as $cat ) {
		$found = usnews_get_posts( $cat, 1, $offset );
		if ( $found ) {
			$posts[] = $found[0];
		}
	}
	return $posts;
}

/**
 * Primary navigation (fallback when no menu is assigned).
 *
 * `mega` => category slug renders a 4-card mega menu.
 *
 * @return array
 */
function usnews_dummy_nav() {
	$nav = array(
		array( 'label' => __( 'Home', 'us-news' ), 'url' => home_url( '/' ), 'current' => is_front_page() && ! usnews_is_article_view() ),
	);

	// "Giới thiệu" dropdown: real pages, looked up by slug (skipped if missing).
	$intro = array();
	foreach ( array( 'gioi-thieu-so-luoc-tttm-tapao', 'video-gioi-thieu-tttm-tapao' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$intro[] = array(
				'label'   => get_the_title( $page ),
				'url'     => get_permalink( $page ),
				'current' => is_page( $page->ID ),
			);
		}
	}
	if ( $intro ) {
		$nav[] = array(
			'label'    => 'Giới thiệu',
			'url'      => $intro[0]['url'],
			'current'  => (bool) array_filter( wp_list_pluck( $intro, 'current' ) ),
			'children' => $intro,
		);
	}

	return array_merge( $nav, usnews_dummy_nav_rest() );
}

/**
 * Remaining dummy navigation items (to be replaced by real sections).
 *
 * @return array
 */
function usnews_dummy_nav_rest() {
	return array(
		array( 'label' => __( 'World', 'us-news' ), 'url' => '#', 'mega' => 'world' ),
		array( 'label' => __( 'National', 'us-news' ), 'url' => '#' ),
		array( 'label' => __( 'Finance', 'us-news' ), 'url' => '#' ),
		array( 'label' => __( 'Entertainment', 'us-news' ), 'url' => '#' ),
		array( 'label' => __( 'Lifestyle', 'us-news' ), 'url' => '#' ),
		array( 'label' => __( 'Technology', 'us-news' ), 'url' => '#' ),
		array( 'label' => __( 'Sports', 'us-news' ), 'url' => '#' ),
		array( 'label' => __( 'Travel', 'us-news' ), 'url' => '#', 'mega' => 'travel' ),
		array(
			'label'    => __( 'More', 'us-news' ),
			'url'      => '#',
			'children' => array(
				array( 'label' => __( 'Politics', 'us-news' ), 'url' => '#' ),
				array( 'label' => __( 'Health & Fitness', 'us-news' ), 'url' => '#' ),
				array( 'label' => __( 'Food & Recipes', 'us-news' ), 'url' => '#' ),
				array( 'label' => __( 'Video', 'us-news' ), 'url' => '#' ),
				array( 'label' => __( 'Contact', 'us-news' ), 'url' => '#' ),
			),
		),
	);
}

/**
 * Social profiles: key => [ label, short mark, profile URL ].
 * The site only uses Facebook and YouTube. Set the real URLs here.
 *
 * @return array
 */
function usnews_dummy_social() {
	return array(
		'facebook' => array( 'Facebook', 'f', '#' ),
		'youtube'  => array( 'YouTube', '▶', '#' ),
	);
}


/**
 * Sample photo albums for the Hình ảnh page (shown only while no real album
 * exists). slug => [ title, days ago, photo count, intro ].
 *
 * @return array
 */
function usnews_dummy_albums() {
	return array(
		'le-duc-me-hon-xac-len-troi'  => array( 'Đại lễ Đức Mẹ Hồn Xác Lên Trời', 4, 16, 'Hàng ngàn khách hành hương về Tàpao dâng lễ kính Đức Mẹ Hồn Xác Lên Trời.' ),
		'mung-chua-giang-sinh'        => array( 'Mừng Chúa Giáng Sinh tại Trung tâm', 9, 12, 'Hang đá, đèn hoa và Thánh lễ đêm Giáng Sinh bên Mẹ Tàpao.' ),
		'thang-hoa-kinh-duc-me'       => array( 'Dâng hoa kính Đức Mẹ tháng Năm', 21, 10, 'Các ca đoàn và đội dâng hoa từ các giáo xứ trong giáo phận.' ),
		'hanh-huong-giao-xu'          => array( 'Hành hương của các giáo xứ', 35, 14, 'Đoàn hành hương từ nhiều giáo xứ lần chuỗi và viếng Đàng Thánh Giá.' ),
		'chau-thanh-the-dem'          => array( 'Đêm Chầu Thánh Thể', 48, 8, 'Giờ chầu Thánh Thể và lần chuỗi Mân Côi dưới chân tượng Đức Mẹ.' ),
		'canh-quan-trung-tam'         => array( 'Cảnh quan Trung tâm Thánh Mẫu Tàpao', 60, 18, 'Núi Tàpao, quảng trường và những góc cầu nguyện trong khuôn viên.' ),
		'khoa-hoc-giao-ly'            => array( 'Khóa học Giáo lý hè', 75, 9, 'Các em thiếu nhi tham dự khóa giáo lý hè tại Trung tâm.' ),
	);
}

/**
 * One sample album as a card + its photos (picsum placeholders, varied sizes).
 *
 * @param string $slug Album slug from usnews_dummy_albums().
 * @return array|null title, slug, intro, date, count, thumb, photos[ full, thumb, caption ].
 */
function usnews_dummy_album( $slug ) {
	$albums = usnews_dummy_albums();
	if ( ! isset( $albums[ $slug ] ) ) {
		return null;
	}
	list( $title, $days, $count, $intro ) = $albums[ $slug ];
	$sizes  = array( array( 1600, 1067 ), array( 1067, 1600 ), array( 1600, 900 ), array( 1400, 1400 ) );
	$photos = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$size     = $sizes[ ( crc32( $slug ) + $i ) % count( $sizes ) ];
		$seed     = 'tapao-' . $slug . '-' . $i;
		$photos[] = array(
			'full'    => usnews_image_url( $seed, $size[0], $size[1] ),
			'thumb'   => usnews_image_url( $seed, 600, 600 ),
			'caption' => sprintf( '%s – ảnh %d', $title, $i + 1 ),
		);
	}
	return array(
		'slug'   => $slug,
		'title'  => $title,
		'intro'  => $intro,
		'date'   => wp_date( get_option( 'date_format' ), time() - $days * DAY_IN_SECONDS ),
		'count'  => $count,
		'thumb'  => usnews_image_url( 'tapao-' . $slug . '-0', 800, 600 ),
		'photos' => $photos,
	);
}

/**
 * Sample videos for the Video Clip page (shown only while it has no videos).
 * Real, public YouTube videos about TTTM Tàpao; titles from YouTube oEmbed
 * (checked 2026-12-29). Same shape as usnews_get_videos().
 *
 * @return array[] Each: title, id.
 */
function usnews_dummy_videos() {
	return array(
		array( 'title' => 'Trung Tâm Thánh Mẫu Tàpao năm 2023', 'id' => 'N6SaQlj-Rgs' ),
		array( 'title' => 'Tàpao nghĩa là gì?', 'id' => '_VLJ4CjlGhA' ),
		array( 'title' => 'Kinh Đức Mẹ Tàpao', 'id' => 'ty7KJtjQ1Mg' ),
		array( 'title' => 'Giới thiệu Trung tâm hành hương Thánh Mẫu Tàpao', 'id' => '0oX9gOWHA0c' ),
		array( 'title' => 'Phóng sự Trung Tâm Thánh Mẫu Tà Pao, xã Đồng Kho, huyện Tánh Linh', 'id' => 'D5llEIRi8wo' ),
	);
}
