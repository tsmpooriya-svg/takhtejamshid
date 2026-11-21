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

define( 'TG_VERSION', '1.0.0' );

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
	wp_localize_script( 'tg-app', 'TG', array(
		'search'   => esc_url_raw( rest_url( 'takht/v1/search' ) ),
		'gallery'  => esc_url_raw( rest_url( 'takht/v1/gallery' ) ),
		'searchUrl' => esc_url_raw( home_url( '/' ) ),
		'nav'      => tg_palette_nav(),
	) );
} );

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
	foreach ( array( 'home' => array( 'خانه', 'صفحهٔ اول' ), 'archive' => array( 'آرشیو کامل', 'همهٔ مقاله‌ها و گزارش‌ها' ), 'seasons' => array( 'فصل‌ها', 'شش فصل جام، ۱۳۵۲ تا ۱۳۵۷' ), 'legends' => array( 'افسانه‌ها', 'بازیکنان و مربیان' ), 'gallery' => array( 'گالری تصاویر', 'عکس‌های تاریخی' ), 'about' => array( 'درباره', 'دربارهٔ جام و این آرشیو' ) ) as $key => $l ) {
		$nav[] = array( 't' => $l[0], 's' => $l[1], 'u' => tg_url( $key ), 'g' => 'صفحه‌ها' );
	}
	if ( function_exists( 'tg_random_url' ) ) {
		$nav[] = array( 't' => 'یک مقالهٔ تصادفی', 's' => 'گشتی اتفاقی در آرشیو', 'u' => tg_random_url(), 'g' => 'صفحه‌ها' );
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

add_action( 'wp_head', function () {
	echo "<script>document.documentElement.classList.remove('no-js');(function(d){try{if(sessionStorage.getItem('tgIntro')||matchMedia('(prefers-reduced-motion: reduce)').matches)return;sessionStorage.setItem('tgIntro','1');d.classList.add('lux-intro');setTimeout(function(){d.classList.add('lux-intro-out')},900);setTimeout(function(){d.classList.remove('lux-intro','lux-intro-out')},1700)}catch(e){}})(document.documentElement)</script>\n";
	echo '<meta name="theme-color" content="#14100b">' . "\n";
	$icon = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%2314100b'/%3E%3Cpath d='M10 7h12v3a6 6 0 0 1-12 0V7Z' fill='none' stroke='%23d8b24a' stroke-width='1.6'/%3E%3Cpath d='M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z' fill='none' stroke='%23d8b24a' stroke-width='1.6' stroke-linejoin='round'/%3E%3C/svg%3E";
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_attr( $icon ) . '">' . "\n";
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
	$path = ABSPATH . ltrim( rawurldecode( strtok( $src, '?#' ) ), '/' );
	return false === strpos( $path, '..' ) && is_file( $path );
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

function tg_image_count( $post = null ) {
	return (int) preg_match_all( '/<img\b/i', get_post_field( 'post_content', $post ) );
}

function tg_views( $post = null ) {
	return (int) get_post_meta( get_post( $post )->ID, '_takht_hits', true );
}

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

function tg_card( $post = null ) {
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
				<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( get_the_title( $post ) ); ?>" loading="lazy" decoding="async">
			<?php else : ?>
				<?php echo tg_icon( 'cup', 46 ); // phpcs:ignore ?>
			<?php endif; ?>
			<span class="tag <?php echo esc_attr( $cclass ); ?>"><?php echo esc_html( $cname ); ?></span>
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
		$thumb = '';
		foreach ( get_posts( array( 'category' => $t->term_id, 'numberposts' => 6, 'orderby' => 'date', 'order' => 'ASC' ) ) as $p ) {
			$thumb = tg_image( $p );
			if ( $thumb ) {
				break;
			}
		}
		$out[] = array( 'year' => $y, 'count' => (int) $t->count, 'link' => get_category_link( $t ), 'thumb' => $thumb );
	}
	return $out;
}

/**
 * Legends: a curated list of names (same as the static site), each matched to the most-read
 * published article whose title contains the name and that has a photo.
 */
function tg_legend_names() {
	return apply_filters( 'tg_legend_names', array( 'حسن روشن', 'غفور جهانی', 'علی پروین', 'پرویز دهداری', 'همایون بهزادی', 'صفر ایرانپاک', 'ناصر حجازی', 'علی دایی', 'مهدی مهدوی کیا', 'یحیی گل محمدی', 'مارادونا', 'یوهان کرایف', 'روماریو', 'Rivellino|ریولینو', 'محمدرضا عادلخانی', 'محمد نصیری', 'حسین کلانی', 'جعفر کاشانی' ) );
}

function tg_legends() {
	$key = 'tg_legends_' . (int) wp_count_posts()->publish;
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
		esc_url( tg_image( $l['id'] ) ),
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
	$stamp  = (int) wp_count_posts()->publish . '-' . (string) get_option( 'tg_gallery_stamp', 0 );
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

/** «سال به سال»: for each cup season, its most-read published report that has a photo. */
function tg_timeline() {
	$key = 'tg_timeline_' . (int) wp_count_posts()->publish;
	$ids = get_transient( $key );
	if ( ! is_array( $ids ) ) {
		$ids = array();
		foreach ( tg_seasons() as $s ) {
			$t = get_term_by( 'slug', 'season-' . $s['year'], 'category' );
			foreach ( get_posts( array( 'category' => $t->term_id, 'numberposts' => 12, 'meta_key' => '_takht_hits', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ) as $p ) {
				if ( tg_image( $p ) ) {
					$ids[ $s['year'] ] = $p->ID;
					break;
				}
			}
		}
		if ( $ids ) {
			set_transient( $key, $ids, DAY_IN_SECONDS );
		}
	}
	$out = array();
	foreach ( tg_seasons() as $s ) {
		$id = $ids[ $s['year'] ] ?? 0;
		if ( $id && 'publish' === get_post_status( $id ) && ( $img = tg_image( $id ) ) ) {
			$out[] = array( 'year' => $s['year'], 'count' => $s['count'], 'link' => $s['link'], 'id' => $id, 'img' => $img );
		}
	}
	return $out;
}

/** Eight photos for the home orbit: spread evenly over the gallery index, one per article. */
function tg_orbit_photos() {
	$g    = tg_gallery_index();
	$out  = array();
	$seen = array();
	$step = max( 1, (int) floor( count( $g ) / 8 ) );
	for ( $i = (int) floor( $step / 2 ); $i < count( $g ) && count( $out ) < 8; $i++ ) {
		if ( isset( $seen[ $g[ $i ][2] ] ) ) {
			continue;
		}
		$seen[ $g[ $i ][2] ] = true;
		$out[] = $g[ $i ];
		$i    += $step - 1;
	}
	return $out;
}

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
		$i, esc_attr( $src ), esc_attr( $cap ), esc_url( get_permalink( $pid ) ), esc_url( $src ), esc_attr( $cap ), tg_icon( 'maximize' ),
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
				'items' => array_map( fn( $x ) => array( 'src' => $x[0], 'cap' => $x[1], 'link' => get_permalink( $x[2] ) ), $slice ),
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
	$tree = get_transient( 'tg_cat_tree' );
	if ( is_array( $tree ) ) {
		return $tree;
	}
	$order = array( 'takht-jamshid-cup', 'national-team', 'competitions', 'clubs', 'people', 'other-sports', 'women', 'world-football', 'news', 'features' );
	$tree  = array();
	foreach ( get_categories( array( 'parent' => 0, 'hide_empty' => false ) ) as $c ) {
		$kids  = array();
		$total = (int) $c->count;
		foreach ( get_categories( array( 'parent' => $c->term_id, 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) ) as $k ) {
			$kids[] = array( 'name' => $k->name, 'link' => get_category_link( $k ), 'count' => (int) $k->count, 'slug' => $k->slug );
			$total += (int) $k->count;
		}
		if ( ! $total || 'uncategorized' === $c->slug ) {
			continue;
		}
		// The six seasons read better in year order than by size.
		if ( 'takht-jamshid-cup' === $c->slug ) {
			usort( $kids, fn( $a, $b ) => strcmp( $a['slug'], $b['slug'] ) );
		}
		$pos    = array_search( $c->slug, $order, true );
		$tree[] = array( 'name' => $c->name, 'link' => get_category_link( $c ), 'total' => $total, 'slug' => $c->slug, 'kids' => $kids, 'pos' => 'archive' === $c->slug ? 999 : ( false === $pos ? 100 : $pos ) );
	}
	usort( $tree, fn( $a, $b ) => ( $a['pos'] <=> $b['pos'] ) ?: ( $b['total'] <=> $a['total'] ) );
	if ( $tree ) { // never cache "no categories" (a site that is still being imported)
		set_transient( 'tg_cat_tree', $tree, 10 * MINUTE_IN_SECONDS );
	}
	return $tree;
}
foreach ( array( 'save_post_post', 'created_category', 'edited_category', 'delete_category', 'import_end' ) as $tg_hook ) {
	add_action( $tg_hook, function () {
		delete_transient( 'tg_cat_tree' );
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
