<?php
/**
 * Takht Jamshid Gold — WordPress port of the static dark-and-gold design.
 *
 * Every article has its own real URL (good for search engines and for the 301
 * redirects from the old Joomla site); the static site's look and behaviour
 * (search overlay, lightbox, reveals, count-up) are rebuilt on top of it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TG_VERSION', '1.17.2' );

/* ============================================================
   Setup and assets
   ============================================================ */

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'takht-gold', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'tg-card', 640, 400, true );
} );

// 2026-11-28 (owner: plain everyday Persian): the stored page titles «افسانه‌ها» / «سینمای تخت جمشید» show as «چهره‌ها» / «ویدیوها»
add_filter( 'the_title', function ( $t, $id = 0 ) {
	return 'افسانه‌ها' === $t ? 'چهره‌ها' : ( 'سینمای تخت جمشید' === $t ? 'ویدیوهای جام تخت جمشید' : $t );
}, 10, 2 );
add_filter( 'document_title_parts', function ( $p ) {
	if ( isset( $p['title'] ) ) {
		$p['title'] = 'افسانه‌ها' === $p['title'] ? 'چهره‌ها' : ( 'سینمای تخت جمشید' === $p['title'] ? 'ویدیوهای جام تخت جمشید' : $p['title'] );
	}
	return $p;
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'tg-fonts', $uri . '/assets/css/fonts.css', array(), TG_VERSION );
	wp_enqueue_style( 'tg-base', $uri . '/assets/css/base.css', array( 'tg-fonts' ), TG_VERSION );
	wp_enqueue_style( 'tg-wp', get_stylesheet_uri(), array( 'tg-base' ), TG_VERSION );
	wp_enqueue_script( 'tg-app', $uri . '/assets/js/app.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	// ui21.*: motion and interaction patterns adapted from 21st.dev components; removing these two lines restores the plain static design.
	wp_enqueue_style( 'tg-ui21', $uri . '/assets/css/ui21.css', array( 'tg-wp' ), TG_VERSION );
	wp_enqueue_script( 'tg-ui21', $uri . '/assets/js/ui21.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	// lux.*: the premium layer (page transitions, hero dust, marquee, film strip, tilt, cursor). Also removable on its own.
	wp_enqueue_style( 'tg-lux', $uri . '/assets/css/lux.css', array( 'tg-ui21' ), TG_VERSION );
	wp_enqueue_script( 'tg-lux', $uri . '/assets/js/lux.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	// type.css: two accent typefaces (IranNastaliq for titles, Titr for descriptions and captions). Removing this line returns to Lalezar + Vazirmatn only.
	wp_enqueue_style( 'tg-type', $uri . '/assets/css/type.css', array( 'tg-lux' ), TG_VERSION );
	// archive tree in the «دسته‌ها» panel and the mobile menu (2026-11-20, inc/archive-tree.php)
	wp_enqueue_style( 'tg-atree', $uri . '/assets/css/tree-menu.css', array( 'tg-type' ), TG_VERSION );
	wp_enqueue_script( 'tg-atree', $uri . '/assets/js/tree-menu.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	// clubs, players, «امروز در تاریخ», quiz, timeline (2026-11-27)
	wp_enqueue_style( 'tg-plus', $uri . '/assets/css/plus.css', array( 'tg-atree' ), TG_VERSION );
	// skeleton loading (2026-12-01): photos, search window, «دسته‌ها» tree; dropping these two lines removes it
	wp_enqueue_style( 'tg-skel', $uri . '/assets/css/skel.css', array( 'tg-plus' ), TG_VERSION );
	wp_enqueue_script( 'tg-skel', $uri . '/assets/js/skel.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( is_front_page() || ( function_exists( 'tg_is_timeline' ) && tg_is_timeline() ) || ( function_exists( 'tg_club_request' ) && '' !== tg_club_request() ) ) {
		wp_enqueue_script( 'tg-plus', $uri . '/assets/js/plus.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	wp_localize_script( 'tg-atree', 'TG_ATREE', array( 'url' => esc_url_raw( add_query_arg( 'v', function_exists( 'tg_tree_version' ) ? tg_tree_version() : TG_VERSION, rest_url( 'takht/v1/tree' ) ) ), 'cats' => function_exists( 'tg_ctree_stamp' ) ? esc_url_raw( add_query_arg( 'v', tg_ctree_stamp(), rest_url( 'takht/v1/cat-tree' ) ) ) : '', 'search' => home_url( '/?s=' ) ) );
	wp_localize_script( 'tg-app', 'TG', array(
		'search'   => esc_url_raw( rest_url( 'takht/v1/search' ) ),
		'gallery'  => esc_url_raw( rest_url( 'takht/v1/gallery' ) ),
		'searchUrl' => esc_url_raw( home_url( '/' ) ),
		'nav'      => tg_palette_nav(),
	) );
} );
// phone.css: the phone layout (≤700px, 2026-11-26): sideways rows, 3 home articles, compact hero/shop/categories/footer.
// Priority 99 so it prints after every other stylesheet (shop.css, video.css included). Removing this line restores the earlier phone layout.
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'tg-phone', get_template_directory_uri() . '/assets/css/phone.css', array( 'tg-wp' ), TG_VERSION );
}, 99 );

/**
 * «تازه‌های آرشیو» on the home page: the showcase chosen in the panel (featured article, then the owner's picks),
 * then pinned (sticky) articles, then the newest — no article twice. With nothing chosen it is simply the newest.
 */
/* «ویترین صفحهٔ اول» settings (2026-12-01, owner: the showcase page had too few options). Option `takht_showcase`,
   edited in «پنل ← محتوا ← ویترین صفحهٔ اول» (mu-plugin takht-panel/tools.php). */
function tg_showcase_opts() {
	$s = get_option( 'takht_showcase', array() );
	$s = is_array( $s ) ? $s : array();
	$o = wp_parse_args(
		$s,
		array(
			'featured'       => 0,
			'featured_until' => 0,          // timestamp; 0 = no end
			'picks'          => array(),
			'count'          => 9,          // cards in «تازه‌های آرشیو»: 5 | 9 | 13 (one big + 4 / 8 / 12)
			'fill'           => 'newest',   // empty places: newest | popular (30 days) | random (changes daily) | cat
			'fill_cat'       => 0,
			'photo_only'     => false,      // fill only with articles that have a photo
			'exclude_cats'   => array(),    // never fill from these categories
			'fresh_mode'     => 'newest',   // «تازه‌ترین مطلب»: newest | pin | off
			'fresh_pin'      => 0,
			'hide'           => array(),    // home sections switched off (section ids)
		)
	);
	$o['count']        = in_array( (int) $o['count'], array( 5, 9, 13 ), true ) ? (int) $o['count'] : 9;
	$o['picks']        = array_values( array_filter( array_map( 'intval', (array) $o['picks'] ) ) );
	$o['exclude_cats'] = array_values( array_filter( array_map( 'intval', (array) $o['exclude_cats'] ) ) );
	$o['hide']         = array_values( array_filter( array_map( 'sanitize_key', (array) $o['hide'] ) ) );
	return $o;
}

/** Home section ids the showcase can switch off (id => label). */
function tg_home_sections() {
	return array(
		'marquee'         => 'نوار نام باشگاه‌ها',
		'fresh'           => 'تازه‌ترین مطلب',
		'today'           => 'امروز در تاریخ ورزش ایران',
		'archive-preview' => 'تازه‌های آرشیو',
		'shop-preview'    => 'فروشگاه',
		'seasons'         => 'فصل‌های مسابقات',
		'topics'          => 'همهٔ دسته‌های آرشیو',
		'legends'         => 'چهره‌ها',
		'quiz'            => 'این کیست؟',
		'video-preview'   => 'سینمای تخت جمشید',
		'gallery-preview' => 'گالری عکس',
		'about-teaser'    => 'دربارهٔ جام',
	);
}

/** Articles for the automatic places, in the chosen order (ids), not counting $skip. */
function tg_showcase_fill_ids( $o, $want, $skip ) {
	$base = array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'ignore_sticky_posts' => true, 'no_found_rows' => true );
	if ( $o['exclude_cats'] ) {
		$base['category__not_in'] = $o['exclude_cats'];
	}
	if ( 'cat' === $o['fill'] && $o['fill_cat'] ) {
		$base['cat'] = (int) $o['fill_cat'];
	}
	$pool = $want * ( $o['photo_only'] ? 6 : 2 ) + count( $skip );
	if ( 'popular' === $o['fill'] ) {
		global $wpdb;
		$key = 'tg_sc_pop30';
		$ids = get_transient( $key );
		if ( false === $ids ) {
			$t   = $wpdb->prefix . 'takht_views';
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$t} WHERE day >= %s GROUP BY post_id ORDER BY SUM(n) DESC LIMIT 300", gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
			$ids = array_map( 'intval', (array) $ids );
			set_transient( $key, $ids, HOUR_IN_SECONDS );
		}
		$ids = $ids ? get_posts( $base + array( 'post__in' => $ids, 'orderby' => 'post__in', 'numberposts' => 300 ) ) : array();
	} elseif ( 'random' === $o['fill'] ) {
		$all = get_posts( $base + array( 'numberposts' => 1500, 'orderby' => 'date', 'order' => 'DESC' ) );
		mt_srand( (int) wp_date( 'Ymd' ) ); // the same choice all day
		shuffle( $all );
		mt_srand();
		$ids = $all;
	} else {
		$ids = get_posts( $base + array( 'numberposts' => $pool, 'orderby' => 'date', 'order' => 'DESC' ) );
	}
	$out = array();
	foreach ( $ids as $id ) {
		if ( in_array( (int) $id, $skip, true ) ) {
			continue;
		}
		if ( $o['photo_only'] && ! tg_image( $id ) ) {
			continue;
		}
		$out[] = (int) $id;
		if ( count( $out ) >= $want ) {
			break;
		}
	}
	return $out;
}

/** The «تازه‌های آرشیو» list: featured → picks → sticky → automatic fill. With $explain, rows say where each came from. */
function tg_home_latest( $n = 9, $explain = false ) {
	$o    = tg_showcase_opts();
	$ok   = fn( $id ) => $id && 'post' === get_post_type( $id ) && 'publish' === get_post_status( $id );
	$feat = $o['featured'] && ( ! $o['featured_until'] || $o['featured_until'] > time() ) ? (int) $o['featured'] : 0;
	$src  = array();
	foreach ( array_merge( array( $feat ), $o['picks'], array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) ) as $i => $id ) {
		if ( $ok( $id ) && ! isset( $src[ $id ] ) ) {
			$src[ $id ] = $id === $feat ? 'featured' : ( in_array( $id, $o['picks'], true ) ? 'pick' : 'sticky' );
		}
	}
	$src = array_slice( $src, 0, $n, true );
	if ( count( $src ) < $n ) {
		foreach ( tg_showcase_fill_ids( $o, $n - count( $src ), array_keys( $src ) ) as $id ) {
			$src[ $id ] = 'auto';
		}
	}
	if ( $explain ) {
		return $src;
	}
	return array_values( array_filter( array_map( 'get_post', array_keys( $src ) ) ) );
}

/**
 * The newest published article, for the «تازه‌ترین مطلب» spotlight right under the home hero (2026-11-23, the employer:
 * a new article should sit at the top, its lead photo is what catches the eye). Always the newest by publication date,
 * whatever the showcase says; the showcase keeps deciding the «تازه‌های آرشیو» grid below it.
 */
function tg_fresh_post() {
	// 2026-12-01: the showcase can pin another article here or switch the spotlight off
	$o = function_exists( 'tg_showcase_opts' ) ? tg_showcase_opts() : array( 'fresh_mode' => 'newest' );
	if ( 'off' === $o['fresh_mode'] ) {
		return null;
	}
	if ( 'pin' === $o['fresh_mode'] && $o['fresh_pin'] && 'publish' === get_post_status( $o['fresh_pin'] ) && 'post' === get_post_type( $o['fresh_pin'] ) ) {
		return get_post( $o['fresh_pin'] );
	}
	$p = get_posts( array( 'numberposts' => 1, 'ignore_sticky_posts' => true, 'orderby' => 'date', 'order' => 'DESC', 'post_status' => 'publish' ) );
	return $p ? $p[0] : null;
}

// home sections switched off in the showcase: hidden by id (their content is still built, so links keep working)
add_action( 'wp_head', function () {
	if ( ! is_front_page() || ! function_exists( 'tg_showcase_opts' ) ) {
		return;
	}
	$hide = array_intersect( tg_showcase_opts()['hide'], array_keys( tg_home_sections() ) );
	if ( ! $hide ) {
		return;
	}
	$sel = array_map( fn( $id ) => 'marquee' === $id ? '#home .lux-marquee' : '#' . $id, $hide );
	echo '<style id="tg-home-hide">' . esc_html( implode( ',', $sel ) ) . '{display:none !important}</style>' . "\n";
}, 20 );

/** «امروز» / «دیروز» / «۵ روز پیش» / … for a post's publication date; older than two months → the plain date. */
function tg_ago( $post = null ) {
	$t = get_post_timestamp( $post );
	if ( ! $t ) {
		return '';
	}
	$days = (int) floor( ( time() - $t ) / DAY_IN_SECONDS );
	$today_start = strtotime( wp_date( 'Y-m-d 00:00:00' ) . ' ' . wp_timezone_string() );
	if ( $t >= $today_start ) {
		return 'امروز';
	}
	if ( $t >= $today_start - DAY_IN_SECONDS ) {
		return 'دیروز';
	}
	if ( $days < 7 ) {
		return tg_num( max( 2, $days ) ) . ' روز پیش';
	}
	if ( $days < 60 ) {
		return tg_num( (int) floor( $days / 7 ) ) . ' هفته پیش';
	}
	return tg_date( $post );
}

/** Club tags for the home-page marquee: [name, link], most written-about first. */
function tg_clubs() {
	$tags = get_tags( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 26, 'hide_empty' => true ) );
	return is_wp_error( $tags ) ? array() : array_map( fn( $t ) => array( $t->name, get_tag_link( $t ) ), $tags );
}

/** Pages and main categories offered by the search palette before (and while) the visitor types. */
function tg_palette_nav() {
	$nav = get_transient( 'tg_palette_nav' );
	if ( is_array( $nav ) ) {
		return $nav;
	}
	$nav = array();
	foreach ( array( 'home' => array( 'خانه', 'صفحهٔ اول' ), 'archive' => array( 'آرشیو کامل', 'همهٔ مقاله‌ها و گزارش‌ها' ), 'seasons' => array( 'فصل‌ها', 'شش فصل جام، ۱۳۵۲ تا ۱۳۵۷' ), 'legends' => array( 'چهره‌ها', 'بازیکنان و مربیان' ), 'gallery' => array( 'گالری تصاویر', 'عکس‌های تاریخی' ), 'about' => array( 'درباره', 'دربارهٔ جام و این آرشیو' ) ) as $key => $l ) {
		$nav[] = array( 't' => $l[0], 's' => $l[1], 'u' => tg_url( $key ), 'g' => 'صفحه‌ها' );
	}
	if ( function_exists( 'tg_random_url' ) ) {
		$nav[] = array( 't' => 'یک مقالهٔ تصادفی', 's' => 'یکی از مقاله‌ها، به‌تصادف', 'u' => tg_random_url(), 'g' => 'صفحه‌ها' );
	}
	$cats = get_categories( array( 'parent' => 0, 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
	foreach ( $cats as $c ) {
		if ( 'archive' === $c->slug ) {
			continue;
		}
		$n = (int) $c->count;
		foreach ( get_categories( array( 'parent' => $c->term_id, 'hide_empty' => true ) ) as $kid ) {
			$n += (int) $kid->count;
		}
		$nav[] = array( 't' => $c->name, 's' => tg_num( $n ) . ' مقاله', 'u' => get_category_link( $c ), 'g' => 'دسته‌ها' );
	}
	set_transient( 'tg_palette_nav', $nav, 10 * MINUTE_IN_SECONDS );
	return $nav;
}

// 2026-11-30: page-to-page view transitions (lux.css @view-transition) are skipped by the browser on some navigations
// (reload, new tab, a page without the opt-in) and then reject their promises: «Transition was aborted because of invalid
// state» / «ViewTransition opt-in disabled». Harmless, but unhandled. Caught here, before any other script, because
// `pagereveal` can fire before the deferred lux.js runs.
add_action( 'wp_head', function () {
	echo "<script>['pageswap','pagereveal'].forEach(function(n){addEventListener(n,function(e){var v=e.viewTransition;if(v)['finished','ready','updateCallbackDone'].forEach(function(k){if(v[k]&&v[k].catch)v[k].catch(function(){})})})})</script>
";
}, 0 );

// 2026-11-30 (owner): eNamad (اینماد) site verification tag, early in <head> on every page (the check reads the home page)
add_action( 'wp_head', function () {
	echo '<meta name="enamad" content="70235389" />' . "
";
}, 1 );

add_action( 'wp_head', function () {
	// Intro curtain: on the home page it plays on every load, refresh and Back/Forward return (the owner asked for
	// that, 2026-11-17); on other pages only once per browser session, as before.
	// 2026-12-01 (owner): on phones (≤700px) once a day per visitor on any page (localStorage tgIntroDay, 24 h), desktop unchanged.
	$home = is_front_page() ? '1' : '0';
	// 2026-11-19: longer, staged intro (tile + frame draw, trophy rises, name, exit). A click or key skips it; on the
	// home page the trophy flies into the hero trophy (.hero-cup-img) before the curtain lifts.
	$cup = get_template_directory_uri() . '/assets/img/trophy.webp';
	echo '<link rel="preload" as="image" href="' . esc_url( $cup ) . '" fetchpriority="high">' . "\n";
	echo "<script>document.documentElement.classList.remove('no-js');(function(d,home){var t=[],on=0;function q(s){return document.querySelector(s)}function end(){t.forEach(clearTimeout);d.classList.remove('lux-intro','lux-intro-out','lux-fly');on=0;removeEventListener('pointerdown',out,true);removeEventListener('keydown',out,true)}function fly(){var c=q('.lc-fly'),h=q('.hero-cup-img');if(!c||!h)return;var a=c.getBoundingClientRect(),b=h.getBoundingClientRect();if(!b.width||b.bottom<0||b.top>innerHeight)return;c.style.transform='translate('+(b.left+b.width/2-a.left-a.width/2)+'px,'+(b.top+b.height/2-a.top-a.height/2)+'px) scale('+(b.height/a.height)+')';d.classList.add('lux-fly')}function out(){if(on!==1)return;on=2;t.forEach(clearTimeout);d.classList.add('lux-intro-out');if(home)fly();t=[setTimeout(end,d.classList.contains('lux-fly')?900:1200)]}function play(){end();var c=q('.lc-fly');if(c)c.style.transform='';d.classList.remove('lux-fly');void d.offsetWidth;d.classList.add('lux-intro');on=1;t=[setTimeout(out,2900),setTimeout(end,4200)];addEventListener('pointerdown',out,true);addEventListener('keydown',out,true)}try{if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;if(matchMedia('(max-width:700px)').matches){var k='tgIntroDay',n=Date.now(),l=0;try{l=+localStorage.getItem(k)||0}catch(x){}if(n-l<864e5&&n>=l)return;try{localStorage.setItem(k,String(n))}catch(x){if(sessionStorage.getItem('tgIntro'))return;sessionStorage.setItem('tgIntro','1')}play();return}if(home){play();addEventListener('pageshow',function(e){if(e.persisted)play()});return}if(sessionStorage.getItem('tgIntro'))return;sessionStorage.setItem('tgIntro','1');play()}catch(e){}})(document.documentElement,{$home})</script>\n";
	echo '<meta name="theme-color" content="#14100b">' . "\n";
	$icon = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%2314100b'/%3E%3Cpath d='M10 7h12v3a6 6 0 0 1-12 0V7Z' fill='none' stroke='%23d8b24a' stroke-width='1.6'/%3E%3Cpath d='M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z' fill='none' stroke='%23d8b24a' stroke-width='1.6' stroke-linejoin='round'/%3E%3C/svg%3E";
	if ( ! has_site_icon() ) {
		// 2026-11-19: the real trophy (assets/img, made from the owner's picture); the drawn SVG above is no longer used.
		$img = get_template_directory_uri() . '/assets/img/';
		echo '<link rel="icon" href="' . esc_url( $img . 'favicon.ico' ) . '" sizes="48x48">' . "\n";
		echo '<link rel="icon" type="image/png" href="' . esc_url( $img . 'favicon-32.png' ) . '" sizes="32x32">' . "\n";
		echo '<link rel="icon" type="image/png" href="' . esc_url( $img . 'icon-192.png' ) . '" sizes="192x192">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( $img . 'apple-touch-icon.png' ) . '">' . "\n";
	}
	if ( is_front_page() ) { // 2026-12-01 (performance): the hero trophy (LCP) and the Nastaliq title face arrive first
		echo '<link rel="preload" as="image" href="' . esc_url( get_template_directory_uri() . '/assets/img/trophy-sm.webp' ) . '" fetchpriority="high">' . "\n";
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . '/assets/fonts/irannastaliq.woff2' ) );
	}
	foreach ( array( 'f0', 'f4' ) as $f ) { // Lalezar + Vazirmatn (Arabic script)
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . "/assets/fonts/$f.woff2" ) );
	}
}, 1 );

add_filter( 'language_attributes', function ( $out ) {
	return $out . ' class="no-js"';
} );

// Reader layer: share card, random article, reading path, visitor reports. Removing this line unloads it.
require get_template_directory() . '/inc/reader.php';
require get_template_directory() . '/inc/read-tools.php'; // reading tools on articles (2026-12-01); removing this line unloads them

// Login layer: wp-login.php in the site's dark-and-gold look (adapted from 21st.dev "Sign In Card"). Removing this line unloads it.
require get_template_directory() . '/inc/login.php';

// Admin font: wp-admin and the toolbar in Vazirmatn. Removing this line returns WordPress's default admin fonts.
require get_template_directory() . '/inc/admin.php';

// Guard layer: visitors cannot select/copy text, right-click, drag or long-press photos. Removing this line unloads it.
require get_template_directory() . '/inc/guard.php';

// Shop layer: «فروشگاه جام تخت جمشید» page and home section (items from the old site's shop). Removing this line unloads it.
require get_template_directory() . '/inc/shop.php';

// Video layer: the YouTube channel as «سینمای تخت جمشید», home film strip, article cards. Removing this line unloads it.
require get_template_directory() . '/inc/video.php';

// Archive tree (the owner's «تیم ملی / مسابقات / ورزش بانوان» trees) for the «دسته‌ها» menu. Removing this line unloads it.
require get_template_directory() . '/inc/archive-tree.php';
require_once get_template_directory() . '/inc/cat-tree.php'; // 2026-11-29: «دسته‌های آرشیو» drill-down data

// 2026-11-27 (owner: «همشون عالیه انجامشون بده»): club pages /clubs/ /club/<slug>/ and player pages /players/ /player/<name>/,
// built from inc/seasons.json. Styles in assets/css/plus.css. Removing a line unloads that feature.
require get_template_directory() . '/inc/img.php'; // fast photos: WebP copies in the sizes each place needs
require get_template_directory() . '/inc/clubs.php';
require get_template_directory() . '/inc/players.php';
require get_template_directory() . '/inc/today.php'; // «امروز در تاریخ ورزش ایران» on the home page
require get_template_directory() . '/inc/quiz.php'; // «این کیست؟» weekly photo quiz on the home page
require get_template_directory() . '/inc/timeline.php'; // /timeline/
require get_template_directory() . '/inc/account.php';
require get_template_directory() . '/inc/sms.php'; // SMS templates for login, welcome and orders (2026-12-01) // visitor accounts: /account/, sign-in window, saves, history, comments (2026-11-27)

/* ============================================================
   Persian helpers
   ============================================================ */

function tg_fa( $s ) {
	return strtr( (string) $s, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) );
}

/** Persian digits with the Persian thousands separator. */
function tg_num( $n ) {
	return tg_fa( number_format( (int) $n, 0, '.', '٬' ) );
}

/** Gregorian → Jalali. */
function tg_g2j( $gy, $gm, $gd ) {
	$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
	$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
	$jy    = -1595 + ( 33 * intdiv( $days, 12053 ) );
	$days %= 12053;
	$jy   += 4 * intdiv( $days, 1461 );
	$days %= 1461;
	if ( $days > 365 ) {
		$jy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	if ( $days < 186 ) {
		$jm = 1 + intdiv( $days, 31 );
		$jd = 1 + ( $days % 31 );
	} else {
		$jm = 7 + intdiv( $days - 186, 30 );
		$jd = 1 + ( ( $days - 186 ) % 30 );
	}
	return array( $jy, $jm, $jd );
}

function tg_month( $m ) {
	$n = array( 1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
	return $n[ (int) $m ];
}

/** «۹ شهریور ۱۴۰۰» for a post (default: current post). */
function tg_date( $post = null ) {
	$dt = get_post_datetime( $post );
	if ( ! $dt ) {
		return '';
	}
	list( $y, $m, $d ) = tg_g2j( (int) $dt->format( 'Y' ), (int) $dt->format( 'n' ), (int) $dt->format( 'j' ) );
	return tg_fa( $d ) . ' ' . tg_month( $m ) . ' ' . tg_fa( $y );
}

/* ============================================================
   Content helpers
   ============================================================ */

function tg_excerpt( $post = null, $words = 26 ) {
	$post = get_post( $post );
	$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
	$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $text ) ), ENT_QUOTES, 'UTF-8' );
	$text = preg_replace( array( '/[=_*\-]{3,}/u', '/^[\s*•.]+/u', '/\s*\.{3,}\s*/u', '/\s+/u' ), array( ' ', '', '… ', ' ' ), $text );
	return wp_trim_words( trim( $text ), $words, '…' );
}

/** Is a site-relative image path present on disk? (Some photos were already missing on the old site.) */
function tg_local_exists( $src ) {
	if ( '' === $src || '/' !== $src[0] || ( isset( $src[1] ) && '/' === $src[1] ) ) {
		return true; // external or protocol-relative: cannot check, assume fine.
	}
	$rel = ltrim( rawurldecode( strtok( $src, '?#' ) ), '/' );
	if ( false !== strpos( $rel, '..' ) ) {
		return false;
	}
	// WordPress may live in a sub-folder of the web root (on the host: public_html/takht-new) while the old
	// site's /images/ stays in the web root, so look in both places.
	return is_file( ABSPATH . $rel ) || is_file( dirname( ABSPATH ) . '/' . $rel );
}

/** Best image for a post: featured image → imported lead image → first body image that exists. */
function tg_image( $post = null, $size = 'tg-card' ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( has_post_thumbnail( $post ) ) {
		return get_the_post_thumbnail_url( $post, $size );
	}
	$meta = get_post_meta( $post->ID, '_takht_image', true );
	if ( $meta && tg_local_exists( $meta ) ) {
		return $meta;
	}
	if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)/i', $post->post_content, $m ) ) {
		foreach ( array_slice( $m[1], 0, 8 ) as $src ) {
			if ( tg_local_exists( $src ) ) {
				return $src;
			}
		}
	}
	return '';
}

/**
 * The article page shows the lead photo as its hero; when the body starts with the same photo, drop that copy
 * (2026-11-23: the employer saw it twice). Works whatever wraps the photo (<p>, <h2>, <a>, <figure>…) and also for a
 * different size of the same file (photo-1024x494.jpg vs photo-600x400.jpg). Then the wrappers it leaves empty at the
 * top are removed too. Only the page is changed; the stored article stays as written.
 */
function tg_drop_lead_dupe( $body, $hero ) {
	if ( ! $hero || ! preg_match( '/<img\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $body, $m, PREG_OFFSET_CAPTURE ) ) {
		return $body;
	}
	$stem = fn( $u ) => preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', strtolower( rawurldecode( basename( (string) strtok( $u, '?' ) ) ) ) );
	if ( $stem( html_entity_decode( $m[1][0] ) ) !== $stem( $hero ) ) {
		return $body;
	}
	$before = html_entity_decode( wp_strip_all_tags( substr( $body, 0, $m[0][1] ) ), ENT_QUOTES, 'UTF-8' );
	if ( '' !== trim( str_replace( "\xC2\xA0", ' ', $before ) ) ) {
		return $body; // there is text before it: the photo is not the lead
	}
	$body  = substr_replace( $body, '', $m[0][1], strlen( $m[0][0] ) );
	$empty = '/^(\s*)<(a|p|h[1-6]|figure|div|span|strong|b|em|center)\b[^>]*>(?:\s|&nbsp;|\xC2\xA0|<br\s*\/?>|<figcaption[^>]*>\s*<\/figcaption>)*<\/\2>/i';
	for ( $i = 0; $i < 8; $i++ ) {
		// an empty wrapper, or a stray closing tag left by wpautop around it (e.g. "</p>" after an empty <figure>)
		$next = preg_replace( array( $empty, '/^(\s*)<\/(?:p|div|span|a)>/i' ), '$1', $body, 1 );
		if ( $next === $body ) {
			break;
		}
		$body = $next;
	}
	// a line break left at the start of the first paragraph
	return preg_replace( '/^(\s*<(?:p|h[1-6]|div)\b[^>]*>)\s*(?:<br\s*\/?>\s*)+/i', '$1', $body, 1 );
}

function tg_image_count( $post = null ) {
	return (int) preg_match_all( '/<img\b/i', get_post_field( 'post_content', $post ) );
}

function tg_views( $post = null ) {
	return (int) get_post_meta( get_post( $post )->ID, '_takht_hits', true );
}

/**
 * 2026-11-29: an article can be linked to several categories from the panel («وصل کردن مقاله»). WordPress returns them
 * sorted by name, so the article's own category (post meta _tg_home_cat, set by the panel) is moved to the front:
 * cards, breadcrumbs, the category tag and the reading path keep showing it.
 */
add_filter(
	'get_the_categories',
	function ( $cats, $id = 0 ) {
		if ( count( $cats ) < 2 ) {
			return $cats;
		}
		$home = (int) get_post_meta( $id ?: get_the_ID(), '_tg_home_cat', true );
		if ( ! $home ) {
			return $cats;
		}
		usort( $cats, fn( $a, $b ) => ( (int) $b->term_id === $home ) <=> ( (int) $a->term_id === $home ) );
		return $cats;
	},
	10,
	2
);

/** Top-level category of a post: [name, slug, css class]. */
function tg_main_cat( $post = null ) {
	$cats = get_the_category( get_post( $post )->ID );
	if ( ! $cats ) {
		return array( 'آرشیو', 'archive', 'archive' );
	}
	$c = $cats[0];
	while ( $c->parent ) {
		$c = get_term( $c->parent, 'category' );
	}
	$class = array(
		'takht-jamshid-cup' => 'cup', 'national-team' => 'national', 'competitions' => 'competitions',
		'clubs' => 'clubs', 'people' => 'people', 'other-sports' => 'matches', 'women' => 'k2',
		'world-football' => 'national', 'news' => 'archive', 'features' => 'archive', 'archive' => 'archive',
	);
	return array( $c->name, $c->slug, $class[ $c->slug ] ?? 'archive' );
}

/** The most specific category name (e.g. «جام ۱۳۵۴» rather than «جام تخت جمشید»). */
function tg_cat_name( $post = null ) {
	$cats = get_the_category( get_post( $post )->ID );
	return $cats ? $cats[0]->name : '';
}

/* ============================================================
   Icons (same line set as the static site)
   ============================================================ */

function tg_icon( $name, $size = 16 ) {
	$i = array(
		'image'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 17 4.5-4.5 3 3L16 11l4 4"/>',
		'eye'      => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 9h18M8 3v4M16 3v4"/>',
		'maximize' => '<path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'arrow'    => '<path d="M14 6l-6 6 6 6"/>',
	);
	if ( 'cup' === $name ) {
		return sprintf( '<svg viewBox="0 0 32 32" width="%1$d" height="%1$d" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/></svg>', $size );
	}
	return sprintf( '<svg viewBox="0 0 24 24" width="%1$d" height="%1$d" fill="none" stroke="currentColor" stroke-width="%3$s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>', $size, $i[ $name ] ?? '', 'arrow' === $name ? '2' : '1.5' );
}

/* ============================================================
   Cards (same markup as the static site's cardHTML)
   ============================================================ */

function tg_card( $post = null, $badge = '' ) {
	$post  = get_post( $post );
	$img   = tg_image( $post );
	$count = tg_image_count( $post );
	list( $cname, , $cclass ) = tg_main_cat( $post );
	$ex = tg_excerpt( $post, 22 );
	ob_start();
	?>
	<a class="card reveal" href="<?php echo esc_url( get_permalink( $post ) ); ?>">
		<div class="card-thumb<?php echo $img ? '' : ' card-noimg'; ?>">
			<?php if ( $img ) : ?>
				<img <?php echo function_exists( 'tg_img_attrs' ) ? tg_img_attrs( $img ) : 'src="' . esc_url( $img ) . '"'; // phpcs:ignore ?> alt="<?php echo esc_attr( get_the_title( $post ) ); ?>" loading="lazy" decoding="async">
			<?php else : ?>
				<?php echo tg_icon( 'cup', 46 ); // phpcs:ignore ?>
			<?php endif; ?>
			<span class="tag <?php echo esc_attr( $cclass ); ?>"><?php echo esc_html( $cname ); ?></span>
			<?php if ( $badge ) : ?><span class="rank-badge"><?php echo $badge; // phpcs:ignore -- built from fixed words and numbers by the caller ?></span><?php endif; ?>
			<?php if ( $count ) : ?><span class="imgcount"><?php echo tg_icon( 'image' ); // phpcs:ignore ?> <?php echo esc_html( tg_num( $count ) ); ?></span><?php endif; ?>
		</div>
		<div class="card-body">
			<h3 class="card-title"><?php echo esc_html( get_the_title( $post ) ); ?></h3>
			<?php if ( $ex ) : ?><p class="card-excerpt"><?php echo esc_html( $ex ); ?></p><?php endif; ?>
			<div class="card-meta"><span><?php echo esc_html( tg_date( $post ) ?: '—' ); ?></span><span class="hits"><?php echo tg_icon( 'eye' ); // phpcs:ignore ?> <?php echo esc_html( tg_num( tg_views( $post ) ) ); ?></span></div>
		</div>
	</a>
	<?php
	return ob_get_clean();
}

function tg_empty( $title, $text = '' ) {
	return '<div class="empty" style="grid-column:1/-1">' . tg_icon( 'cup', 46 ) . '<h3>' . esc_html( $title ) . '</h3>' . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</div>';
}

/* ============================================================
   Site sections and data
   ============================================================ */

/** Pages the navigation points to (created by the setup; fall back to sensible URLs). */
function tg_url( $key ) {
	$map = array(
		'home'    => home_url( '/' ),
		'archive' => 'archive',
		'seasons' => 'seasons',
		'legends' => 'legends',
		'gallery' => 'gallery',
		'about'   => 'about',
		'shop'    => 'shop',
		'video'   => 'video',
	);
	if ( 'home' === $key ) {
		return $map['home'];
	}
	$page = get_page_by_path( $map[ $key ] );
	return $page ? get_permalink( $page ) : home_url( '/' . $map[ $key ] . '/' );
}

/** Which nav item is active on the current request. */
function tg_section() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_page() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		return in_array( $slug, array( 'archive', 'seasons', 'legends', 'gallery', 'about' ), true ) ? $slug : '';
	}
	if ( is_category() ) {
		$t = get_queried_object();
		return preg_match( '/^season-13/', $t->slug ) || 'top-scorers' === $t->slug ? 'seasons' : 'archive';
	}
	return ( is_single() || is_search() || is_archive() ) ? 'archive' : '';
}

/** The six cup seasons: categories season-1352 … season-1357, with a cover photo. */
function tg_seasons() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	for ( $y = 1352; $y <= 1357; $y++ ) {
		$t = get_term_by( 'slug', 'season-' . $y, 'category' );
		if ( ! $t ) {
			continue;
		}
		// the owner's own card photos (2026-11-29: 1352 = the team with the flower basket); otherwise the season's first photo
		// file, horizontal focus while the card is narrow, focus when it widens (desktop hover) — the photo always fills the card
		$own   = array(
			1352 => array( 'season-1352.webp', '12%', '28%' ), // the flower basket, then basket + players
			1353 => array( 'season-1353.webp', '60%', '55%' ), // the trophy in the middle
		);
		$thumb = isset( $own[ $y ] ) ? get_template_directory_uri() . '/assets/img/' . $own[ $y ][0] : '';
		foreach ( $thumb ? array() : get_posts( array( 'category' => $t->term_id, 'numberposts' => 6, 'orderby' => 'date', 'order' => 'ASC' ) ) as $p ) {
			$thumb = tg_image( $p );
			if ( $thumb ) {
				break;
			}
		}
		$out[] = array( 'year' => $y, 'count' => (int) $t->count, 'link' => get_category_link( $t ), 'thumb' => $thumb, 'own' => $own[ $y ] ?? null );
	}
	return $out;
}

/**
 * A season's final standings (inc/seasons.json, sent by the owner) with each team resolved to its article in the season
 * category: the post ID from the file when that post really is in the category, otherwise the ONE article of the category
 * whose title starts with the team's name (so a match report «پرسپولیس و …» never counts). null when there is no table.
 */
function tg_season_table( $cat ) {
	if ( ! $cat || ! preg_match( '/^season-(13\d\d)$/', $cat->slug, $m ) ) {
		return null;
	}
	static $done = array();
	if ( array_key_exists( $cat->term_id, $done ) ) {
		return $done[ $cat->term_id ];
	}
	static $all = null;
	if ( null === $all ) {
		$all = json_decode( (string) @file_get_contents( __DIR__ . '/inc/seasons.json' ), true ); // phpcs:ignore
		$all = is_array( $all ) ? $all : array();
	}
	if ( empty( $all[ $m[1] ]['rows'] ) ) {
		return $done[ $cat->term_id ] = null;
	}
	$posts = get_posts( array( 'category' => $cat->term_id, 'numberposts' => -1, 'post_status' => 'publish' ) );
	$ids   = wp_list_pluck( $posts, 'ID' );
	$norm  = fn( $s ) => function_exists( 'tg_tree_norm' ) ? tg_tree_norm( $s ) : preg_replace( '/[\s\x{200c}]+/u', '', $s );
	$rows  = array();
	foreach ( $all[ $m[1] ]['rows'] as $r ) {
		list( $rank, $name, $pid ) = $r;
		$alias = isset( $r[12] ) ? (string) $r[12] : ''; // the club's name in that season, when it differs (e.g. a team listed under another name)
		$team  = $alias ?: $name;
		// a title "is" the team when one starts with the other (title without its "( … )" part): «تاج ( استقلال )» = «تاج»,
		// «پاس» = «پاس تهران»; titles with « و » are match reports, never a team
		$same = function ( $title ) use ( $norm, $team ) {
			if ( preg_match( '/\sو\s/u', $title ) && ! preg_match( '/\sو\s/u', $team ) ) { // «آب و برق اهواز» is a team, «پرسپولیس و پاس» a match
				return false;
			}
			$b = $norm( trim( preg_replace( '/\(.*$/u', '', $title ) ) );
			$t = $norm( $team );
			return '' !== $b && ( 0 === strpos( $b, $t ) || 0 === strpos( $t, $b ) );
		};
		// the ID counts only when it is in this season AND its title is the team
		$ok = $pid && in_array( (int) $pid, $ids, true ) && $same( (string) get_post_field( 'post_title', (int) $pid ) );
		if ( ! $ok ) {
			$hit = array_values( array_filter( $posts, fn( $p ) => $same( $p->post_title ) ) );
			$pid = 1 === count( $hit ) ? $hit[0]->ID : 0;
		}
		$rows[] = array(
			'rank' => (int) $rank, 'team' => $name, 'alias' => $alias, 'post' => (int) $pid,
			'p' => $r[3], 'w' => $r[4], 'd' => $r[5], 'l' => $r[6], 'gf' => $r[7], 'ga' => $r[8], 'gd' => $r[9], 'pts' => $r[10], 'zone' => $r[11] ?? '',
		);
	}
	return $done[ $cat->term_id ] = array( 'year' => (int) $m[1], 'unfinished' => ! empty( $all[ $m[1] ]['unfinished'] ), 'rows' => $rows, 'scorers' => $all[ $m[1] ]['scorers'] ?? array(), 'partial' => ! empty( $all[ $m[1] ]['scorers_partial'] ), 'photo' => $all[ $m[1] ]['photo'] ?? null, 'posts' => $posts );
}

/** «قهرمان» / «نایب‌قهرمان» / «سوم» … for a rank badge. */
function tg_rank_label( $rank ) {
	$w = array( 1 => 'قهرمان', 2 => 'نایب‌قهرمان', 3 => 'سوم', 4 => 'چهارم', 5 => 'پنجم', 6 => 'ششم', 7 => 'هفتم', 8 => 'هشتم', 9 => 'نهم', 10 => 'دهم', 11 => 'یازدهم', 12 => 'دوازدهم', 13 => 'سیزدهم', 14 => 'چهاردهم', 15 => 'پانزدهم', 16 => 'شانزدهم' );
	return $w[ $rank ] ?? ( tg_num( $rank ) . 'م' );
}

/**
 * Legends: a curated list of names (same as the static site), each matched to the most-read
 * published article whose title contains the name and that has a photo.
 */
function tg_legend_names() {
	return apply_filters( 'tg_legend_names', array( 'حسن روشن', 'غفور جهانی', 'علی پروین', 'پرویز دهداری', 'همایون بهزادی', 'صفر ایرانپاک', 'ناصر حجازی', 'علی دایی', 'مهدی مهدوی کیا', 'یحیی گل محمدی', 'مارادونا', 'یوهان کرایف', 'روماریو', 'Rivellino|ریولینو', 'محمدرضا عادلخانی', 'محمد نصیری', 'حسین کلانی', 'جعفر کاشانی' ) );
}

function tg_legends() {
	$key = 'tg_legends_v2_' . (int) wp_count_posts()->publish;
	$ids = get_transient( $key );
	if ( false === $ids ) {
		global $wpdb;
		$ids = array();
		foreach ( tg_legend_names() as $entry ) {
			list( $match, $name ) = array_pad( explode( '|', $entry ), 2, null );
			$name = $name ?: $match;
			$rows = $wpdb->get_col( $wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_takht_hits'
				 WHERE p.post_type = 'post' AND p.post_status = 'publish' AND p.post_title LIKE %s
				 ORDER BY CAST(m.meta_value AS UNSIGNED) DESC LIMIT 6",
				'%' . $wpdb->esc_like( $match ) . '%'
			) );
			foreach ( $rows as $id ) {
				if ( ! in_array( (int) $id, wp_list_pluck( $ids, 'id' ), true ) && tg_image( $id ) ) {
					$ids[] = array( 'id' => (int) $id, 'name' => $name );
					break;
				}
			}
		}
		set_transient( $key, $ids, DAY_IN_SECONDS );
	}
	return $ids;
}

function tg_legend_card( $l ) {
	return sprintf(
		'<a class="legend-card reveal" href="%s"><img src="%s" alt="%s" loading="lazy" decoding="async"><span class="legend-name"><b>%s</b><span>%s</span></span></a>',
		esc_url( get_permalink( $l['id'] ) ),
		esc_url( function_exists( 'tg_img' ) ? tg_img( tg_image( $l['id'] ), 480 ) : tg_image( $l['id'] ) ),
		esc_attr( $l['name'] ),
		esc_html( $l['name'] ),
		esc_html( tg_cat_name( $l['id'] ) )
	);
}

/**
 * Photo index: every image in a published article (once), with its caption (the img alt or
 * title the author wrote) and the article it belongs to. Built on demand and cached; any
 * post save invalidates it.
 */
function tg_gallery_index() {
	$cached = get_option( 'tg_gallery_index' );
	$stamp  = 'v2-' . (int) wp_count_posts()->publish . '-' . (string) get_option( 'tg_gallery_stamp', 0 );
	if ( is_array( $cached ) && ( $cached['stamp'] ?? '' ) === $stamp ) {
		return $cached['items'];
	}
	global $wpdb;
	$items = array();
	$seen  = array();
	$rows  = $wpdb->get_results( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' ORDER BY post_date DESC" );
	foreach ( $rows as $r ) {
		if ( ! preg_match_all( '/<img\b[^>]*>/i', $r->post_content, $tags ) ) {
			continue;
		}
		foreach ( $tags[0] as $tag ) {
			if ( ! preg_match( '/\ssrc=["\']([^"\']+)/i', $tag, $s ) ) {
				continue;
			}
			$src = $s[1];
			if ( isset( $seen[ $src ] ) || '/' !== $src[0] || ! tg_local_exists( $src ) ) {
				continue;
			}
			$seen[ $src ] = true;
			$cap = '';
			foreach ( array( 'alt', 'title' ) as $attr ) {
				if ( preg_match( '/\s' . $attr . '=["\']([^"\']*)/i', $tag, $c ) ) {
					$c = trim( html_entity_decode( $c[1], ENT_QUOTES, 'UTF-8' ) );
					if ( '' !== $c && ! preg_match( '/^[\d\s._-]+(jpe?g|png|gif)?$/i', $c ) ) {
						$cap = $c;
						break;
					}
				}
			}
			$items[] = array( $src, $cap, (int) $r->ID );
		}
	}
	update_option( 'tg_gallery_index', array( 'stamp' => $stamp, 'items' => $items ), false );
	return $items;
}
add_action( 'save_post_post', function () {
	update_option( 'tg_gallery_stamp', time(), false );
} );

function tg_stats() {
	$g = tg_gallery_index();
	return array(
		'articles' => (int) wp_count_posts()->publish,
		'photos'   => count( $g ),
		'captions' => count( array_filter( $g, fn( $x ) => '' !== $x[1] ) ),
		'seasons'  => max( 6, count( tg_seasons() ) ),
	);
}

function tg_photo_figure( $item, $i ) {
	list( $src, $cap, $pid ) = $item;
	return sprintf(
		'<figure data-i="%d" data-src="%s" data-cap="%s" data-link="%s"><img src="%s" alt="%s" loading="lazy" decoding="async"><span class="zoom">%s</span>%s</figure>',
		$i, esc_attr( $src ), esc_attr( $cap ), esc_url( get_permalink( $pid ) ), esc_url( function_exists( 'tg_img' ) ? tg_img( $src, 480 ) : $src ), esc_attr( $cap ), tg_icon( 'maximize' ),
		$cap ? '<figcaption>' . esc_html( $cap ) . '</figcaption>' : ''
	);
}

/* ============================================================
   REST: live search overlay + gallery paging
   ============================================================ */

add_action( 'rest_api_init', function () {
	register_rest_route( 'takht/v1', '/search', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'q' => array( 'sanitize_callback' => 'sanitize_text_field' ) ),
		'callback'            => function ( WP_REST_Request $r ) {
			$q = trim( (string) $r['q'] );
			if ( '' === $q ) {
				return array( 'total' => 0, 'items' => array() );
			}
			$query = new WP_Query( array( 's' => $q, 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 30, 'no_found_rows' => false ) );
			$items = array();
			foreach ( $query->posts as $p ) {
				$items[] = array( 'title' => get_the_title( $p ), 'link' => get_permalink( $p ), 'thumb' => tg_image( $p ), 'cat' => tg_cat_name( $p ), 'date' => tg_date( $p ) );
			}
			return array( 'total' => (int) $query->found_posts, 'items' => $items );
		},
	) );
	register_rest_route( 'takht/v1', '/gallery', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$all  = tg_gallery_index();
			$q    = trim( (string) $r['q'] );
			$cap  = ! empty( $r['cap'] );
			$page = max( 1, (int) $r['page'] );
			if ( '' !== $q || $cap ) {
				$all = array_values( array_filter( $all, fn( $x ) => ( ! $cap || '' !== $x[1] ) && ( '' === $q || false !== mb_stripos( $x[1], $q ) ) ) );
			}
			$per   = 60;
			$slice = array_slice( $all, ( $page - 1 ) * $per, $per );
			return array(
				'total' => count( $all ),
				'more'  => count( $all ) > $page * $per,
				'items' => array_map( fn( $x ) => array( 'src' => $x[0], 'thumb' => function_exists( 'tg_img' ) ? tg_img( $x[0], 480 ) : $x[0], 'cap' => $x[1], 'link' => get_permalink( $x[2] ) ), $slice ),
			);
		},
	) );
} );

/* ============================================================
   Queries
   ============================================================ */

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_search() || $q->is_archive() ) {
		$q->set( 'posts_per_page', 24 );
		$sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : ''; // phpcs:ignore
		if ( 'hits' === $sort ) {
			$q->set( 'meta_key', '_takht_hits' );
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'order', 'DESC' );
		} elseif ( 'title' === $sort ) {
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
		} elseif ( $q->is_category() && ! $q->is_search() ) {
			// a season page with a standings table shows the whole season at once (teams in rank order + the rest)
			$c = get_term_by( 'slug', (string) $q->get( 'category_name' ), 'category' );
			if ( $c && tg_season_table( $c ) ) {
				$q->set( 'posts_per_page', -1 );
			}
		}
	}
} );

function tg_pagination( $query = null ) {
	global $wp_query;
	$query = $query ?: $wp_query;
	$links = paginate_links( array(
		'total'     => $query->max_num_pages,
		'current'   => max( 1, (int) get_query_var( 'paged' ), (int) ( $_GET['pg'] ?? 0 ) ), // phpcs:ignore
		'type'      => 'array',
		'prev_text' => '→',
		'next_text' => '←',
		'mid_size'  => 1,
	) );
	if ( $links ) {
		$html = preg_replace_callback( '/>([^<]*)</u', fn( $m ) => '>' . tg_fa( $m[1] ) . '<', implode( '', $links ) );
		echo '<nav class="pagination" aria-label="صفحه‌ها">' . $html . '</nav>'; // phpcs:ignore
	}
}

/**
 * Every main category with its sub-categories, for the «دسته‌ها» menu and the home page:
 * [ name, link, total articles (own + sub-categories), slug, kids => [ name, link, count ] ].
 * Built from the real categories only; «آرشیو» (articles still waiting for a category) comes last.
 */
function tg_cat_tree() {
	// v3 (2026-11-29, owner): sub-categories to ANY depth — every kid carries its own kids; a count covers the whole branch
	$tree = get_transient( 'tg_cat_tree3' );
	if ( is_array( $tree ) ) {
		return $tree;
	}
	$order = array( 'takht-jamshid-cup', 'national-team', 'competitions', 'clubs', 'people', 'other-sports', 'women', 'world-football', 'news', 'features' );
	$by    = array();
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) {
		$by[ (int) $c->parent ][] = $c;
	}
	// one branch: [ node, total ]; empty branches are dropped; second level by size, deeper levels by name
	$branch = function ( $c, $depth ) use ( &$branch, $by ) {
		$kids = array();
		$sum  = (int) $c->count;
		foreach ( $by[ (int) $c->term_id ] ?? array() as $k ) {
			list( $node, $n ) = $branch( $k, $depth + 1 );
			if ( $n ) {
				$kids[] = $node;
				$sum   += $n;
			}
		}
		if ( 0 === $depth ) {
			usort( $kids, fn( $a, $b ) => $b['count'] <=> $a['count'] );
		} else {
			usort( $kids, fn( $a, $b ) => strcmp( $a['name'], $b['name'] ) );
		}
		return array( array( 'name' => $c->name, 'link' => get_category_link( $c ), 'count' => $sum, 'slug' => $c->slug, 'kids' => $kids ), $sum );
	};
	$tree = array();
	foreach ( $by[0] ?? array() as $c ) {
		if ( 'uncategorized' === $c->slug ) {
			continue;
		}
		list( $node, $total ) = $branch( $c, 0 );
		if ( ! $total ) {
			continue;
		}
		$kids = $node['kids'];
		// The six seasons read better in year order than by size.
		if ( 'takht-jamshid-cup' === $c->slug ) {
			usort( $kids, fn( $a, $b ) => strcmp( $a['slug'], $b['slug'] ) );
		}
		$pos    = array_search( $c->slug, $order, true );
		$tree[] = array( 'name' => $c->name, 'link' => $node['link'], 'total' => $total, 'slug' => $c->slug, 'kids' => $kids, 'pos' => 'archive' === $c->slug ? 999 : ( false === $pos ? 100 : $pos ) );
	}
	usort( $tree, fn( $a, $b ) => ( $a['pos'] <=> $b['pos'] ) ?: ( $b['total'] <=> $a['total'] ) );
	if ( $tree ) { // never cache "no categories" (a site that is still being imported)
		set_transient( 'tg_cat_tree3', $tree, 10 * MINUTE_IN_SECONDS );
	}
	return $tree;
}
/** Deeper rows of the «دسته‌ها» mega menu (level 3 and below), nested as far as the categories go. */
function tg_nm_deep( $kids, $depth = 2 ) {
	$h = '<div class="nm-sub2' . ( $depth > 2 ? ' is-deep' : '' ) . '">';
	foreach ( $kids as $g ) {
		$h .= '<a href="' . esc_url( $g['link'] ) . '"' . ( $g['kids'] ? ' class="has-kids"' : '' ) . '>' . esc_html( $g['name'] ) . '<span>' . esc_html( tg_num( $g['count'] ) ) . '</span></a>';
		if ( $g['kids'] ) {
			$h .= tg_nm_deep( $g['kids'], $depth + 1 );
		}
	}
	return $h . '</div>';
}
/** The same for the phone menu: a branch with kids is a <details> with «همهٔ …» first. */
function tg_mm_deep( $kid ) {
	if ( empty( $kid['kids'] ) ) {
		return '<a href="' . esc_url( $kid['link'] ) . '">' . esc_html( $kid['name'] ) . ' <span>' . esc_html( tg_num( $kid['count'] ) ) . '</span></a>';
	}
	$h = '<details class="mm-sub2"><summary>' . esc_html( $kid['name'] ) . ' <span>' . esc_html( tg_num( $kid['count'] ) ) . '</span></summary><div class="mm-sub2-list"><a href="' . esc_url( $kid['link'] ) . '">همهٔ «' . esc_html( $kid['name'] ) . '»</a>';
	foreach ( $kid['kids'] as $g ) {
		$h .= tg_mm_deep( $g );
	}
	return $h . '</div></details>';
}
/** A photo for a category card on the home page: the newest article in that category (or its children) with a photo. */
function tg_topic_cover( $slug ) {
	$all = get_transient( 'tg_topic_covers' );
	$all = is_array( $all ) ? $all : array();
	if ( ! array_key_exists( $slug, $all ) ) {
		$img = '';
		foreach ( get_posts( array( 'category_name' => $slug, 'posts_per_page' => 12, 'no_found_rows' => true, 'orderby' => 'date', 'order' => 'DESC' ) ) as $p ) {
			$img = tg_image( $p );
			if ( $img ) {
				break;
			}
		}
		$all[ $slug ] = $img;
		set_transient( 'tg_topic_covers', $all, 12 * HOUR_IN_SECONDS );
	}
	return $all[ $slug ];
}
foreach ( array( 'save_post_post', 'created_category', 'edited_category', 'delete_category', 'import_end' ) as $tg_hook ) {
	add_action( $tg_hook, function () {
		delete_transient( 'tg_cat_tree2' );
		delete_transient( 'tg_cat_tree3' );
		delete_transient( 'tg_topic_covers' );
	} );
}

/** Main categories for the archive filter chips (top level, with posts, biggest first; archive last). */
function tg_filter_cats() {
	// pad_counts adds sub-category posts to their parent («چهره‌ها» has no posts of its own).
	$all  = get_categories( array( 'hide_empty' => false, 'pad_counts' => true ) );
	$cats = array_values( array_filter( $all, fn( $c ) => 0 === (int) $c->parent && $c->count > 0 && 'uncategorized' !== $c->slug ) );
	usort( $cats, fn( $a, $b ) => ( ( 'archive' === $a->slug ) <=> ( 'archive' === $b->slug ) ) ?: $b->count <=> $a->count );
	return $cats;
}

/* 2026-12-01 (owner: «رنگ متن یا پس زمینه … توی سایت اصلی دیده نمیشه»): base.css has `.article-body span{color:inherit
   !important}` so the old Joomla articles' copied colours (dark text on the dark page) stay neutral. Colours chosen on the
   writing page are kept: spans marked tg-ink / tg-hl by the panel, and — for articles coloured before the marks — spans
   whose colour is one of the writing page's own palette colours. Their declaration gets !important inline, which beats
   the stylesheet's !important. Everything else (old Joomla colours) is left as it was. */
function tg_keep_ink( $html ) {
	if ( false === stripos( $html, '<span' ) || false === stripos( $html, 'style=' ) ) {
		return $html;
	}
	static $pal = null; // writing-page colours (colour / background); font-size is kept only with the tg-fs mark
	if ( null === $pal ) {
		$pal = array( 'color' => array(), 'background-color' => array() );
		$sets = array(
			'color'            => array( 'f1d27a', 'd8b24a', 'f3e9d2', 'ffffff', 'e8734f', 'e05252', 'ff9bb3', '7fcf86', '5fc4b8', '7fb2e8', 'b79bf0', 'a8a090' ),
			'background-color' => array( '5a4614', '6b3a1c', '6a2323', '5b2340', '24472c', '1d4a47', '1f3b5c', '3b2c5c', '3a3a3a', '8a6d1f', '2f5d34', '7a2e48' ),
		);
		foreach ( $sets as $k => $hexes ) {
			foreach ( $hexes as $h ) {
				$pal[ $k ][] = '#' . $h;
				$pal[ $k ][] = 'rgb(' . hexdec( substr( $h, 0, 2 ) ) . ',' . hexdec( substr( $h, 2, 2 ) ) . ',' . hexdec( substr( $h, 4, 2 ) ) . ')';
			}
		}
	}
	return preg_replace_callback(
		'/<span\b([^>]*)>/i',
		function ( $m ) use ( $pal ) {
			$attrs = $m[1];
			if ( ! preg_match( '/\bstyle\s*=\s*(["\'])(.*?)\1/is', $attrs, $sm ) ) {
				return $m[0];
			}
			$cls   = preg_match( '/\bclass\s*=\s*(["\'])(.*?)\1/is', $attrs, $cm ) ? ' ' . $cm[2] . ' ' : '';
			// font-size: sizes chosen on the writing page (tg-fs, 2026-12-01) win over base.css's font-size:inherit !important
			$marks = array( 'color' => false !== strpos( $cls, ' tg-ink ' ), 'background-color' => false !== strpos( $cls, ' tg-hl ' ), 'font-size' => false !== strpos( $cls, ' tg-fs ' ) );
			$style = preg_replace_callback(
				'/(^|;)\s*(color|background-color|font-size)\s*:\s*([^;!]+?)\s*(?=;|$)/i',
				function ( $d ) use ( $marks, $pal ) {
					$prop = strtolower( $d[2] );
					$val  = strtolower( preg_replace( '/\s+/', '', $d[3] ) );
					if ( 'inherit' === $val || 'transparent' === $val || 0 === strpos( $val, 'rgba(0,0,0,0' ) ) {
						return $d[0];
					}
					if ( 'font-size' === $prop && $marks[ $prop ] && preg_match( '/^([\d.]+)px$/', $val, $px ) ) {
						return $d[1] . ' font-size: ' . round( (float) $px[1] / 16, 4 ) . 'rem !important'; // sizes saved in px before 2026-12-01 round 3
					}
					if ( $marks[ $prop ] || in_array( $val, $pal[ $prop ] ?? array(), true ) ) {
						return $d[1] . ' ' . $prop . ': ' . trim( $d[3] ) . ' !important';
					}
					return $d[0];
				},
				$sm[2]
			);
			if ( $style === $sm[2] ) {
				return $m[0];
			}
			$out = str_replace( $sm[0], 'style=' . $sm[1] . $style . $sm[1], $m[0] );
			// a kept text colour also marks the span tg-ink, so bold / italic text inside it takes the same colour (style.css)
			if ( preg_match( '/(^|;)\s*color\s*:[^;]*!important/i', $style ) && false === strpos( $cls, ' tg-ink ' ) ) {
				$out = '' !== $cls ? preg_replace( '/\bclass\s*=\s*(["\'])/i', 'class=$1tg-ink ', $out, 1 ) : preg_replace( '/^<span\b/i', '<span class="tg-ink"', $out );
			}
			return $out;
		},
		$html
	);
}
add_filter( 'the_content', 'tg_keep_ink', 30 );
