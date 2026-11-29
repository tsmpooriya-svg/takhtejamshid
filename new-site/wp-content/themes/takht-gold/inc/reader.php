<?php
/**
 * Reader layer (2026-11-15): share card, random article, reading path, visitor reports.
 *
 * Loaded by one `require` line in functions.php; removing that line unloads the whole layer
 * (single.php, header.php, footer.php and 404.php check function_exists() before using it).
 * The reports themselves are stored by the mu-plugin takht-reports.php, not by the theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'tg-reader', $uri . '/assets/css/reader.css', array( 'tg-wp' ), TG_VERSION );
	wp_enqueue_script( 'tg-reader', $uri . '/assets/js/reader.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'tg-reader', 'TG_READER', array(
		'report' => function_exists( 'takht_reports_receive' ) ? esc_url_raw( rest_url( 'takht/v1/report' ) ) : '',
		'site'   => get_bloginfo( 'name' ),
		'host'   => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
	) );
}, 20 );

function tg_reader_icon( $name, $size = 18 ) {
	$i = array(
		'share'   => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.5M8.2 13.2l7.6 4.5"/>',
		'flag'    => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
		'shuffle' => '<path d="M2 18h1.4c1.3 0 2.5-.6 3.3-1.7l6.1-8.6c.7-1.1 2-1.7 3.3-1.7H22"/><path d="m18 2 4 4-4 4"/><path d="M2 6h1.9c1.5 0 2.9.9 3.6 2.2"/><path d="M22 18h-5.9c-1.3 0-2.6-.7-3.3-1.8l-.5-.8"/><path d="m18 14 4 4-4 4"/>',
		'lost'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m4 17 4.5-4.5 3 3"/><path d="m14 9 5 5M19 9l-5 5"/>',
	);
	return sprintf( '<svg viewBox="0 0 24 24" width="%1$d" height="%1$d" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>', $size, $i[ $name ] ?? '' );
}

/* ============================================================
   Random article: /?random=1 (optionally &in=<category id>&not=<post id>)
   ============================================================ */

function tg_random_url( $cat = 0, $not = 0 ) {
	return add_query_arg( array_filter( array( 'random' => 1, 'in' => (int) $cat, 'not' => (int) $not ) ), home_url( '/' ) );
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['random'] ) ) { // phpcs:ignore
		return;
	}
	// The pick is made in PHP (not ORDER BY RAND()): every article is equally likely on any database.
	$args = array( 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' );
	$in   = isset( $_GET['in'] ) ? absint( $_GET['in'] ) : 0; // phpcs:ignore
	$not  = isset( $_GET['not'] ) ? absint( $_GET['not'] ) : 0; // phpcs:ignore
	if ( $not ) {
		$args['post__not_in'] = array( $not );
	}
	$ids = $in ? get_posts( $args + array( 'category' => $in ) ) : array();
	if ( ! $ids ) {
		$ids = get_posts( $args );
	}
	$ids = $ids ? array( $ids[ wp_rand( 0, count( $ids ) - 1 ) ] ) : array();
	nocache_headers();
	header( 'X-Robots-Tag: noindex' );
	wp_safe_redirect( $ids ? get_permalink( $ids[0] ) : home_url( '/' ), 302 );
	exit;
}, 1 );

/* ============================================================
   Link previews (Telegram, WhatsApp, …): title, summary and the article's own photo.
   Stays silent when an SEO plugin that prints these tags is active.
   ============================================================ */

add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
		return;
	}
	if ( ! apply_filters( 'tg_reader_og_enabled', true ) ) { // e.g. a single video page prints its own (inc/video-api.php)
		return;
	}
	$site = get_bloginfo( 'name' );
	$desc = get_bloginfo( 'description' );
	$tags = array( 'og:site_name' => $site, 'og:locale' => 'fa_IR', 'og:type' => 'website', 'og:title' => wp_get_document_title() );
	$img  = '';
	if ( is_singular() ) {
		$post = get_queried_object();
		$tags['og:type']  = is_single() ? 'article' : 'website';
		$tags['og:title'] = get_the_title( $post );
		$tags['og:url']   = get_permalink( $post );
		$desc             = tg_excerpt( $post, 32 ) ?: $desc;
		$img              = tg_image( $post, 'large' );
	} elseif ( is_front_page() ) {
		$tags['og:url'] = home_url( '/' );
	}
	if ( $img && '/' === $img[0] && '/' !== ( $img[1] ?? '' ) ) {
		$img = home_url( $img );
	}
	$tags['og:description'] = $desc;
	if ( $img ) {
		$tags['og:image'] = $img;
	}
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	foreach ( $tags as $k => $v ) {
		if ( '' !== (string) $v ) {
			echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n";
		}
	}
	echo '<meta name="twitter:card" content="' . ( $img ? 'summary_large_image' : 'summary' ) . '">' . "\n";
}, 5 );

/* ============================================================
   Reading path: where this article sits in its own category, and what comes next there.
   Order = publication date on the site (oldest first), the order the author posted them in.
   ============================================================ */

/** The most specific category of a post (a sub-category wins over its parent). */
function tg_trail_term( $post ) {
	$cats = get_the_category( $post->ID );
	if ( ! $cats ) {
		return null;
	}
	$home = (int) get_post_meta( $post->ID, '_tg_home_cat', true ); // linked to several categories: follow its own (2026-11-29)
	foreach ( $cats as $c ) {
		if ( (int) $c->term_id === $home ) {
			return $c;
		}
	}
	usort( $cats, fn( $a, $b ) => count( get_ancestors( $b->term_id, 'category' ) ) <=> count( get_ancestors( $a->term_id, 'category' ) ) );
	return $cats[0];
}

/** [term, position, total, prev id, next id] or null when the category holds nothing else. */
function tg_trail( $post = null ) {
	global $wpdb;
	$post = get_post( $post );
	$term = $post ? tg_trail_term( $post ) : null;
	if ( ! $term ) {
		return null;
	}
	$from  = "FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID
	          WHERE r.term_taxonomy_id = %d AND p.post_type = 'post' AND p.post_status = 'publish'";
	$tt    = (int) $term->term_taxonomy_id;
	$d     = $post->post_date;
	$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) $from", $tt ) ); // phpcs:ignore
	if ( $total < 2 ) {
		return null;
	}
	// phpcs:disable
	$before = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) $from AND ( p.post_date < %s OR ( p.post_date = %s AND p.ID < %d ) )", $tt, $d, $d, $post->ID ) );
	$prev   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT p.ID $from AND ( p.post_date < %s OR ( p.post_date = %s AND p.ID < %d ) ) ORDER BY p.post_date DESC, p.ID DESC LIMIT 1", $tt, $d, $d, $post->ID ) );
	$next   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT p.ID $from AND ( p.post_date > %s OR ( p.post_date = %s AND p.ID > %d ) ) ORDER BY p.post_date ASC, p.ID ASC LIMIT 1", $tt, $d, $d, $post->ID ) );
	// phpcs:enable
	return array( 'term' => $term, 'pos' => $before + 1, 'total' => $total, 'prev' => $prev, 'next' => $next );
}

function tg_trail_html( $post = null ) {
	$post = get_post( $post );
	$t    = tg_trail( $post );
	if ( ! $t ) {
		return '';
	}
	$term = $t['term'];
	$link = get_category_link( $term );
	$pct  = (int) round( $t['pos'] / $t['total'] * 100 );
	ob_start();
	?>
	<nav class="trail" aria-label="مسیر مطالعه">
		<div class="trail-head">
			<span class="trail-kicker">مسیر مطالعه</span>
			<a class="trail-cat" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $term->name ); ?></a>
			<span class="trail-pos">مقالهٔ <?php echo esc_html( tg_num( $t['pos'] ) ); ?> از <?php echo esc_html( tg_num( $t['total'] ) ); ?></span>
			<span class="trail-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $pct; ?>" aria-label="جایگاه این مقاله در دسته"><i style="width:<?php echo (int) $pct; ?>%"></i></span>
		</div>
		<?php
		if ( $t['next'] ) :
			$img = tg_image( $t['next'] );
			$ex  = tg_excerpt( $t['next'], 24 );
			?>
			<a class="trail-next" href="<?php echo esc_url( get_permalink( $t['next'] ) ); ?>" rel="next">
				<span class="trail-thumb<?php echo $img ? '' : ' is-empty'; ?>"><?php echo $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" decoding="async">' : tg_icon( 'cup', 40 ); // phpcs:ignore ?></span>
				<span class="trail-text">
					<small>بعدی در «<?php echo esc_html( $term->name ); ?>»</small>
					<b><?php echo esc_html( get_the_title( $t['next'] ) ); ?></b>
					<?php if ( $ex ) : ?><span class="trail-ex"><?php echo esc_html( $ex ); ?></span><?php endif; ?>
				</span>
				<span class="trail-go" aria-hidden="true"><?php echo tg_icon( 'arrow', 22 ); // phpcs:ignore ?></span>
			</a>
		<?php else : ?>
			<div class="trail-end">
				<?php echo tg_icon( 'cup', 34 ); // phpcs:ignore ?>
				<span><b>به پایان «<?php echo esc_html( $term->name ); ?>» رسیدید</b><small>همهٔ <?php echo esc_html( tg_num( $t['total'] ) ); ?> مقالهٔ این دسته را می‌توانید یک‌جا ببینید.</small></span>
				<a class="btn btn-ghost" href="<?php echo esc_url( $link ); ?>">همهٔ مقاله‌های این دسته</a>
			</div>
		<?php endif; ?>
		<div class="trail-more">
			<?php if ( $t['prev'] ) : ?>
				<a class="trail-prev" href="<?php echo esc_url( get_permalink( $t['prev'] ) ); ?>" rel="prev"><small>→ قبلی</small><b><?php echo esc_html( get_the_title( $t['prev'] ) ); ?></b></a>
			<?php endif; ?>
			<a class="trail-random" href="<?php echo esc_url( tg_random_url( $term->term_id, $post->ID ) ); ?>" rel="nofollow"><?php echo tg_reader_icon( 'shuffle' ); // phpcs:ignore ?> یکی دیگر از همین دسته، تصادفی</a>
		</div>
	</nav>
	<?php
	return ob_get_clean();
}

/* ============================================================
   Article actions: share card, report a mistake, random article
   ============================================================ */

function tg_reader_actions( $post = null ) {
	$post  = get_post( $post );
	$url   = wp_get_shortlink( $post->ID ) ?: get_permalink( $post );
	$title = get_the_title( $post );
	$data  = array(
		'id'    => $post->ID,
		'title' => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
		'cat'   => tg_cat_name( $post ),
		'img'   => tg_image( $post, 'large' ),
		'url'   => $url,
	);
	$tme   = 'https://t.me/share/url?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $data['title'] );
	ob_start();
	?>
	<div class="rd-actions" data-article="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
		<a class="btn btn-gold" href="<?php echo esc_url( $tme ); ?>" target="_blank" rel="noopener nofollow" data-rd="share"><?php echo tg_reader_icon( 'share' ); // phpcs:ignore ?> اشتراک‌گذاری</a>
		<button type="button" class="btn btn-ghost" data-rd="report" hidden><?php echo tg_reader_icon( 'flag' ); // phpcs:ignore ?> گزارش اشتباه</button>
		<a class="btn btn-ghost" href="<?php echo esc_url( tg_random_url( 0, $post->ID ) ); ?>" rel="nofollow"><?php echo tg_reader_icon( 'shuffle' ); // phpcs:ignore ?> یک مقالهٔ تصادفی</a>
	</div>
	<?php
	return ob_get_clean();
}

/* ============================================================
   Photos that were already missing on the old site: instead of silently hiding them, say so
   and let a reader who owns the photo get in touch. Only when the site has its images folder
   (on a machine without the photos every image would count as "missing").
   ============================================================ */

function tg_lost_photos( $html ) {
	if ( ! apply_filters( 'tg_lost_photos', is_dir( ABSPATH . 'images' ) || is_dir( dirname( ABSPATH ) . '/images' ) ) ) {
		return $html;
	}
	return preg_replace_callback( '/<img\b[^>]*>/i', function ( $m ) {
		if ( ! preg_match( '/\ssrc=["\']([^"\']+)/i', $m[0], $s ) || tg_local_exists( $s[1] ) ) {
			return $m[0];
		}
		$cap = '';
		foreach ( array( 'alt', 'title' ) as $attr ) {
			if ( preg_match( '/\s' . $attr . '=["\']([^"\']*)/i', $m[0], $c ) ) {
				$c = trim( html_entity_decode( $c[1], ENT_QUOTES, 'UTF-8' ) );
				if ( '' !== $c && ! preg_match( '/^[\d\s._-]+(jpe?g|png|gif)?$/i', $c ) ) {
					$cap = $c;
					break;
				}
			}
		}
		return '<span class="rd-lost">' . tg_reader_icon( 'lost', 26 )
			. '<span class="rd-lost-t"><b>این عکس در آرشیو گم شده است</b>' . ( $cap ? '<small>«' . esc_html( $cap ) . '»</small>' : '' ) . '</span>'
			. '<button type="button" class="rd-lost-btn" data-rd="photo" data-image="' . esc_attr( $s[1] ) . '" data-cap="' . esc_attr( $cap ) . '" hidden>این عکس را دارید؟</button></span>';
	}, $html );
}
