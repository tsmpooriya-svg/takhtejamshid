<?php
/**
 * Takht Jamshid theme functions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_VERSION', '2.1.0' );

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'takht', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'takht-card', 640, 480, true );
	add_image_size( 'takht-lead', 1200, 750, true );
	register_nav_menus(
		array(
			'primary' => 'منوی اصلی',
			'footer'  => 'منوی پایین',
		)
	);
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'takht', get_stylesheet_uri(), array(), TAKHT_VERSION );
	wp_enqueue_script( 'takht', get_template_directory_uri() . '/assets/js/takht.js', array(), TAKHT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

// Lets CSS hide scroll-reveal items only when JS is running.
add_action( 'wp_head', function () {
	echo "<script>document.documentElement.classList.add('js')</script>\n";
}, 0 );

add_action( 'wp_head', function () {
	$dir = get_template_directory_uri() . '/assets/fonts/';
	foreach ( array( 'Vazirmatn-wght.woff2', 'NotoNaskhArabic-wght.woff2' ) as $f ) {
		if ( file_exists( get_template_directory() . '/assets/fonts/' . $f ) ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $dir . $f ) );
		}
	}
}, 1 );

/* -------------------------------------------------------------------------
 * Persian helpers
 * ---------------------------------------------------------------------- */

/** Convert Latin digits to Persian digits. */
function takht_fa( $s ) {
	return strtr( (string) $s, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', ',' => '٬' ) );
}

/** Format a number with Persian digits and thousands separators. */
function takht_num( $n ) {
	return takht_fa( number_format_i18n( (int) $n ) );
}

/** Gregorian → Jalali. Returns [year, month, day]. */
function takht_g2j( $gy, $gm, $gd ) {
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

function takht_month_name( $m ) {
	$names = array( 1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
	return $names[ (int) $m ];
}

/** Jalali date string for a timestamp (site timezone) or a post. */
function takht_date( $post_or_ts = null, $with_year = true ) {
	if ( is_numeric( $post_or_ts ) ) {
		$dt = ( new DateTimeImmutable( '@' . $post_or_ts ) )->setTimezone( wp_timezone() );
	} else {
		$dt = get_post_datetime( $post_or_ts ) ?: new DateTimeImmutable( 'now', wp_timezone() );
	}
	list( $y, $m, $d ) = takht_g2j( (int) $dt->format( 'Y' ), (int) $dt->format( 'n' ), (int) $dt->format( 'j' ) );
	return takht_fa( $d ) . ' ' . takht_month_name( $m ) . ( $with_year ? ' ' . takht_fa( $y ) : '' );
}

/* -------------------------------------------------------------------------
 * Content helpers
 * ---------------------------------------------------------------------- */

/** Clean excerpt: strips the decorative "=====" / "*" runs the old site used. */
function takht_excerpt( $post = null, $length = 40 ) {
	$post = get_post( $post );
	$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
	$text = wp_strip_all_tags( strip_shortcodes( $text ) );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = preg_replace( '/[=_*\-]{3,}/u', ' ', $text );
	$text = preg_replace( '/^[\s*•.]+/u', '', $text );
	$text = preg_replace( '/\s*\.{3,}\s*/u', '… ', $text );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	return wp_trim_words( $text, $length, '…' );
}

/**
 * Best image URL for a post: featured image → imported "_takht_image" meta → first <img> in content.
 * Imported articles keep their original /images/... paths, so no attachment is required.
 */
function takht_image_url( $post = null, $size = 'takht-card' ) {
	$post = get_post( $post );
	if ( has_post_thumbnail( $post ) ) {
		return get_the_post_thumbnail_url( $post, $size );
	}
	$meta = get_post_meta( $post->ID, '_takht_image', true );
	if ( $meta ) {
		return $meta;
	}
	// First image in the body whose file really exists: some photos were already missing on the old
	// site, and a broken thumbnail looks worse than using the article's next photo (or none).
	if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)/i', $post->post_content, $m ) ) {
		foreach ( array_slice( $m[1], 0, 8 ) as $src ) {
			if ( '/' !== $src[0] || '/' === ( $src[1] ?? '' ) ) {
				return $src; // external image: cannot be checked on disk.
			}
			$path = ABSPATH . ltrim( rawurldecode( strtok( $src, '?' ) ), '/' );
			if ( false === strpos( $path, '..' ) && is_file( $path ) ) {
				return $src;
			}
		}
	}
	return '';
}

/** Ink-printed photo (see .ink in style.css). $link=false renders it without a link. */
function takht_thumb( $post = null, $size = 'takht-card', $link = true, $eager = false ) {
	$url = takht_image_url( $post, $size );
	if ( ! $url ) {
		return '';
	}
	$img = sprintf( '<span class="ink"><img src="%s" alt="" %s decoding="async"></span>', esc_url( $url ), $eager ? 'fetchpriority="high"' : 'loading="lazy"' );
	if ( ! $link ) {
		return $img;
	}
	return sprintf( '<a href="%s" tabindex="-1" aria-hidden="true">%s</a>', esc_url( get_permalink( $post ) ), $img );
}

function takht_reading_minutes( $post = null ) {
	$words = count( preg_split( '/\s+/u', wp_strip_all_tags( get_post_field( 'post_content', $post ) ) ) );
	return max( 1, (int) round( $words / 200 ) );
}

function takht_views( $post = null ) {
	return (int) get_post_meta( get_post( $post )->ID, '_takht_hits', true );
}

/* -------------------------------------------------------------------------
 * Front page data
 * ---------------------------------------------------------------------- */

/** A post published on today's month/day in an earlier year ("on this day"). Cached per day. */
function takht_on_this_day() {
	$now = new DateTimeImmutable( 'now', wp_timezone() );
	$key = 'takht_otd_' . $now->format( 'Ymd' );
	$id  = (int) get_transient( $key );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		$q  = new WP_Query(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => 1,
				'orderby'             => 'rand',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'date_query'          => array(
					array( 'month' => (int) $now->format( 'n' ), 'day' => (int) $now->format( 'j' ) ),
					array( 'before' => $now->format( 'Y-01-01' ) ),
				),
			)
		);
		$id = $q->posts ? $q->posts[0]->ID : 0;
		if ( ! $id ) { // nothing on this exact day: fall back to a random archive piece.
			$r  = get_posts( array( 'numberposts' => 1, 'orderby' => 'rand', 'fields' => 'ids' ) );
			$id = $r ? $r[0] : 0;
		}
		if ( $id ) { // never cache "nothing" (e.g. while an import is still running).
			set_transient( $key, $id, DAY_IN_SECONDS );
		}
	}
	return $id ? get_post( $id ) : null;
}

/**
 * The cup seasons: categories named «مسابقات سال ۵۲» … «مسابقات سال ۵۷», oldest first.
 * Returns [ [id, year (e.g. ۱۳۵۲), short (۵۲), count, link], ... ]. Empty if the site has no such categories.
 */
function takht_seasons() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	foreach ( get_categories( array( 'hide_empty' => true ) ) as $c ) {
		// Seasons are the categories with slug season-1352 … season-1357 (older imports: «مسابقات سال ۵۲»).
		if ( preg_match( '/^season-13(5[2-7])$/', $c->slug, $m ) || preg_match( '/^مسابقات سال\s*([۰-۹0-9]{2})$/u', trim( $c->name ), $m ) ) {
			$short = takht_fa( $m[1] );
			$out[ $short ] = array(
				'id'    => $c->term_id,
				'year'  => '۱۳' . $short,
				'short' => $short,
				'count' => (int) $c->count,
				'link'  => get_category_link( $c ),
			);
		}
	}
	ksort( $out );
	$out = array_values( $out );
	return $out;
}

function takht_popular( $n = 6 ) {
	return get_posts(
		array(
			'numberposts' => $n,
			'meta_key'    => '_takht_hits',
			'orderby'     => 'meta_value_num',
			'order'       => 'DESC',
		)
	);
}

/** Count local images referenced across posts (cached for a week). */
function takht_photo_count() {
	// Keyed by the post count so the number refreshes whenever posts are added or imported.
	$key = 'takht_photos_' . (int) wp_count_posts()->publish;
	$c   = get_transient( $key );
	if ( false === $c ) {
		global $wpdb;
		$c = (int) $wpdb->get_var( "SELECT SUM( (LENGTH(post_content) - LENGTH(REPLACE(LOWER(post_content), '<img', ''))) / 4 ) FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish'" );
		set_transient( $key, $c, WEEK_IN_SECONDS );
	}
	return $c;
}

/* -------------------------------------------------------------------------
 * Infobox (facts box) — one "label: value" per line, edited in a meta box.
 * ---------------------------------------------------------------------- */

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'takht_infobox', 'جعبه اطلاعات (کنار مقاله)', 'takht_infobox_box', 'post', 'side' );
} );

function takht_infobox_box( $post ) {
	wp_nonce_field( 'takht_infobox', 'takht_infobox_nonce' );
	printf(
		'<p style="margin-top:0">هر خط یک مورد، به شکل <code>عنوان: مقدار</code><br>مثال: <code>تولد: ۱۳۲۵، تهران</code></p><textarea name="takht_infobox" rows="7" style="width:100%%" dir="rtl">%s</textarea>',
		esc_textarea( get_post_meta( $post->ID, '_takht_infobox', true ) )
	);
}

add_action( 'save_post_post', function ( $post_id ) {
	if ( ! isset( $_POST['takht_infobox_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['takht_infobox_nonce'] ), 'takht_infobox' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$val = isset( $_POST['takht_infobox'] ) ? sanitize_textarea_field( wp_unslash( $_POST['takht_infobox'] ) ) : '';
	update_post_meta( $post_id, '_takht_infobox', $val );
} );

/** Parsed infobox rows: [ [label, value], ... ]. */
function takht_infobox_rows( $post = null ) {
	$raw  = (string) get_post_meta( get_post( $post )->ID, '_takht_infobox', true );
	$rows = array();
	foreach ( preg_split( '/\R/u', $raw ) as $line ) {
		$parts = preg_split( '/\s*[:：]\s*/u', trim( $line ), 2 );
		if ( 2 === count( $parts ) && '' !== $parts[0] && '' !== $parts[1] ) {
			$rows[] = $parts;
		}
	}
	return $rows;
}

function takht_related( $post = null, $n = 5 ) {
	$post = get_post( $post );
	$tags = wp_get_post_tags( $post->ID, array( 'fields' => 'ids' ) );
	$args = array(
		'numberposts'  => $n,
		'post__not_in' => array( $post->ID ),
	);
	if ( $tags ) {
		$args['tag__in'] = $tags;
	} else {
		$args['category__in'] = wp_get_post_categories( $post->ID );
		$args['orderby']      = 'rand';
	}
	return get_posts( $args );
}

/* -------------------------------------------------------------------------
 * Misc
 * ---------------------------------------------------------------------- */

add_filter( 'excerpt_more', fn() => '…' );

// Archive headings without the "دسته:" / "برچسب:" prefix.
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

// Search results: 15 per page, newest first.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_search() || $q->is_archive() ) ) {
		$q->set( 'posts_per_page', 15 );
	}
} );

// Fallback for the primary menu until the editor builds one in Appearance → Menus.
function takht_menu_fallback() {
	// Approved menu order (see migration/MENU-PROPOSAL.md). Missing categories are skipped.
	$order = array( 'takht-jamshid-cup', 'national-team', 'competitions', 'people', 'clubs', 'other-sports', 'women' );
	echo '<ul>';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">خانه</a></li>';
	$shown = 0;
	foreach ( $order as $slug ) {
		$t = get_term_by( 'slug', $slug, 'category' );
		if ( $t ) {
			$class = ( is_category() && ( is_category( $t->term_id ) || cat_is_ancestor_of( $t->term_id, get_queried_object_id() ) ) ) ? ' class="current-cat"' : '';
			printf( '<li%s><a href="%s">%s</a></li>', $class, esc_url( get_category_link( $t ) ), esc_html( $t->name ) ); // phpcs:ignore
			++$shown;
		}
	}
	if ( ! $shown ) { // site without the approved tree: biggest top-level categories.
		wp_list_categories( array( 'title_li' => '', 'depth' => 1, 'number' => 8, 'orderby' => 'count', 'order' => 'DESC' ) );
	}
	echo '</ul>';
}

function takht_pagination() {
	$links = paginate_links( array( 'type' => 'array', 'prev_text' => '→ قبلی', 'next_text' => 'بعدی ←', 'mid_size' => 1 ) );
	if ( $links ) {
		// Persian digits in the link text only — never inside href.
		$html = preg_replace_callback( '/>([^<]*)</u', fn( $m ) => '>' . takht_fa( $m[1] ) . '<', implode( '', $links ) );
		echo '<nav class="pagination" aria-label="صفحه‌ها">' . $html . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
