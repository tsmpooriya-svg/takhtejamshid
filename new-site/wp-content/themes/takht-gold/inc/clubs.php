<?php
/**
 * Club pages (2026-11-27, owner: «همشون عالیه انجامشون بده»): /clubs/ and /club/<slug>/, built from the six seasons'
 * final standings in inc/seasons.json (tg_season_table() in functions.php resolves each row to the team's article).
 *
 * A club gathers the spellings the tables use for it. Only certain merges: spelling variants of one name (ذوب آهن /
 * ذوب‌آهن, صنعت نفت / صنعت‌نفت, پاس / پاس تهران, ماشین سازی / ماشین‌سازی تبریز, تراکتور / تراکتورسازی) and the Ahvaz
 * club the owner named (نورد اهواز ۱۳۵۲، آب و برق اهواز ۱۳۵۳، نیرو اهواز ۱۳۵۴–۵۷ = فولاد خوزستان).
 * Template: club.php. Styles: assets/css/plus.css.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** slug => array( display name, every spelling used in the tables / scorer lists, optional note ) */
function tg_clubs_list() {
	return array(
		'persepolis'   => array( 'پرسپولیس', array( 'پرسپولیس' ), '' ),
		'taj'          => array( 'تاج', array( 'تاج' ), 'استقلال امروز' ),
		'pas'          => array( 'پاس', array( 'پاس', 'پاس تهران' ), '' ),
		'homa'         => array( 'هما', array( 'هما' ), '' ),
		'shahbaz'      => array( 'شهباز', array( 'شهباز' ), '' ),
		'malavan'      => array( 'ملوان', array( 'ملوان' ), '' ),
		'oghab'        => array( 'عقاب', array( 'عقاب' ), '' ),
		'ararat'       => array( 'آرارات', array( 'آرارات' ), '' ),
		'abomoslem'    => array( 'ابومسلم', array( 'ابومسلم' ), '' ),
		'bank-melli'   => array( 'بانک ملی', array( 'بانک ملی' ), '' ),
		'bargh-tehran' => array( 'برق تهران', array( 'برق تهران' ), '' ),
		'bargh-shiraz' => array( 'برق شیراز', array( 'برق شیراز' ), '' ),
		'daraei'       => array( 'دارایی', array( 'دارایی' ), '' ),
		'rahahan'      => array( 'راه‌آهن', array( 'راه‌آهن', 'راه آهن' ), '' ),
		'sepahan'      => array( 'سپاهان', array( 'سپاهان' ), '' ),
		'zobahan'      => array( 'ذوب‌آهن', array( 'ذوب‌آهن', 'ذوب آهن' ), '' ),
		'sanat-naft'   => array( 'صنعت نفت', array( 'صنعت نفت', 'صنعت‌نفت' ), '' ),
		'foolad'       => array( 'فولاد خوزستان', array( 'فولاد خوزستان', 'فولاد', 'نورد اهواز', 'آب و برق اهواز', 'نیرو اهواز', 'نیرو' ), 'نورد اهواز (۱۳۵۲)، آب و برق اهواز (۱۳۵۳)، نیرو اهواز (۱۳۵۴ تا ۱۳۵۷)' ),
		'tractor'      => array( 'تراکتورسازی', array( 'تراکتورسازی', 'تراکتور' ), '' ),
		'mashin-sazi'  => array( 'ماشین‌سازی تبریز', array( 'ماشین‌سازی تبریز', 'ماشین سازی', 'ماشین‌سازی' ), '' ),
		'rastakhiz'    => array( 'رستاخیز خرمشهر', array( 'رستاخیز خرمشهر' ), '' ),
	);
}

/** Compare names without spaces / half-spaces. */
function tg_club_norm( $s ) {
	return preg_replace( '/[\s\x{200c}]+/u', '', (string) $s );
}

/** The club slug of a team name as written in a table or a scorer list ('' when unknown). */
function tg_club_of( $team ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( tg_clubs_list() as $slug => $c ) {
			foreach ( $c[1] as $n ) {
				$map[ tg_club_norm( $n ) ] = $slug;
			}
		}
	}
	return $map[ tg_club_norm( trim( preg_replace( '/\(.*$/u', '', (string) $team ) ) ) ] ?? '';
}

function tg_club_url( $slug = '' ) {
	return home_url( '' === $slug ? '/clubs/' : '/club/' . $slug . '/' );
}

/** Every season table (resolved), cached per request. */
function tg_club_seasons() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	for ( $y = 1352; $y <= 1357; $y++ ) {
		$cat = get_term_by( 'slug', 'season-' . $y, 'category' );
		$t   = $cat ? tg_season_table( $cat ) : null;
		if ( $t ) {
			$t['link'] = get_category_link( $cat );
			$t['n']    = count( $t['rows'] );
			$out[ $y ] = $t;
		}
	}
	return $out;
}

/** Everything about one club: seasons, totals, scorers, photo. null for an unknown slug. */
function tg_club( $slug ) {
	$list = tg_clubs_list();
	if ( ! isset( $list[ $slug ] ) ) {
		return null;
	}
	static $cache = array();
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}
	$c   = array( 'slug' => $slug, 'name' => $list[ $slug ][0], 'names' => $list[ $slug ][1], 'note' => $list[ $slug ][2], 'seasons' => array(), 'scorers' => array(), 'titles' => 0, 'best' => 0, 'photo' => '' );
	$tot = array( 'p' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'pts' => 0 );
	foreach ( tg_club_seasons() as $y => $t ) {
		foreach ( $t['rows'] as $r ) {
			if ( tg_club_of( $r['team'] ) !== $slug ) {
				continue;
			}
			$c['seasons'][ $y ] = array_merge( $r, array( 'year' => $y, 'of' => $t['n'], 'link' => $t['link'], 'unfinished' => $t['unfinished'] ) );
			foreach ( $tot as $k => $v ) {
				$tot[ $k ] += (int) $r[ $k ];
			}
			if ( 1 === (int) $r['rank'] && ! $t['unfinished'] ) {
				$c['titles']++;
			}
			$c['best'] = $c['best'] ? min( $c['best'], (int) $r['rank'] ) : (int) $r['rank'];
			if ( $r['post'] ) {
				$img = tg_image( $r['post'] );
				$c['photo'] = $img ?: $c['photo'];
			}
		}
		foreach ( (array) $t['scorers'] as $s ) {
			if ( isset( $s[3] ) && tg_club_of( $s[3] ) === $slug ) {
				$c['scorers'][] = array( 'year' => $y, 'rank' => (int) $s[0], 'name' => (string) $s[1], 'goals' => (int) $s[2] );
			}
		}
	}
	$c['total'] = $tot;
	usort( $c['scorers'], fn( $a, $b ) => $b['goals'] <=> $a['goals'] ?: $a['year'] <=> $b['year'] );
	return $cache[ $slug ] = $c;
}

/** Articles that name the club in their title (whole word), most read first. Cached 12 h. */
function tg_club_posts( $c, $n = 12 ) {
	$key = 'tg_club_posts_' . $c['slug'] . '_' . (int) wp_count_posts()->publish;
	$ids = get_transient( $key );
	if ( false === $ids ) {
		global $wpdb;
		$ids = array();
		$all = array();
		foreach ( $c['names'] as $name ) {
			$rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT p.ID, p.post_title, CAST(COALESCE(m.meta_value, 0) AS UNSIGNED) AS hits FROM {$wpdb->posts} p
				 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_takht_hits'
				 WHERE p.post_type = 'post' AND p.post_status = 'publish' AND p.post_title LIKE %s LIMIT 300",
				'%' . $wpdb->esc_like( $name ) . '%'
			) );
			$re = '/(^|[\s(«،:\-])' . preg_quote( $name, '/' ) . '($|[\s)»،:\-.])/u';
			foreach ( $rows as $r ) {
				if ( preg_match( $re, $r->post_title ) ) {
					$all[ (int) $r->ID ] = (int) $r->hits;
				}
			}
		}
		arsort( $all );
		$ids = array_slice( array_keys( $all ), 0, 40 );
		set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
	}
	return array_slice( $ids, 0, $n );
}

/** Rank across the seasons as a small SVG (1352 on the right, like the page reads). */
function tg_club_chart( $c ) {
	$years = range( 1352, 1357 );
	$w     = 560;
	$h     = 200;
	$px    = 40;
	$top   = 26;
	$bot   = 34;
	$maxr  = 16;
	$x     = fn( $i ) => $w - $px - $i * ( ( $w - 2 * $px ) / ( count( $years ) - 1 ) );
	$y     = fn( $r ) => $top + ( $r - 1 ) * ( ( $h - $top - $bot ) / ( $maxr - 1 ) );
	$pts   = array();
	$out   = '<svg class="club-chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr( 'رتبهٔ ' . $c['name'] . ' در فصل‌های جام تخت جمشید' ) . '">';
	foreach ( array( 1, 4, 8, 12, 16 ) as $r ) {
		$out .= '<line class="g" x1="' . $px . '" x2="' . ( $w - $px ) . '" y1="' . $y( $r ) . '" y2="' . $y( $r ) . '"/><text class="gl" x="' . ( $px - 10 ) . '" y="' . ( $y( $r ) + 4 ) . '">' . esc_html( tg_fa( (string) $r ) ) . '</text>';
	}
	foreach ( $years as $i => $yr ) {
		$out .= '<text class="yl" x="' . $x( $i ) . '" y="' . ( $h - 8 ) . '">' . esc_html( tg_fa( (string) $yr ) ) . '</text>';
		if ( isset( $c['seasons'][ $yr ] ) ) {
			$pts[] = array( $x( $i ), $y( $c['seasons'][ $yr ]['rank'] ), $c['seasons'][ $yr ] );
		} else {
			$pts[] = null;
		}
	}
	// the line breaks where the club did not play that season
	$seg = array();
	foreach ( $pts as $p ) {
		if ( $p ) {
			$seg[] = round( $p[0], 1 ) . ',' . round( $p[1], 1 );
		} else {
			if ( count( $seg ) > 1 ) {
				$out .= '<polyline class="ln" points="' . implode( ' ', $seg ) . '"/>';
			}
			$seg = array();
		}
	}
	if ( count( $seg ) > 1 ) {
		$out .= '<polyline class="ln" points="' . implode( ' ', $seg ) . '"/>';
	}
	foreach ( $pts as $p ) {
		if ( ! $p ) {
			continue;
		}
		$r    = (int) $p[2]['rank'];
		$cls  = 1 === $r && ! $p[2]['unfinished'] ? 'pt is-champ' : ( 'relegated' === $p[2]['zone'] ? 'pt is-down' : 'pt' );
		$out .= '<g class="' . $cls . '"><circle cx="' . round( $p[0], 1 ) . '" cy="' . round( $p[1], 1 ) . '" r="' . ( 1 === $r ? 9 : 6 ) . '"/><text x="' . round( $p[0], 1 ) . '" y="' . round( $p[1] - 14, 1 ) . '">' . esc_html( tg_fa( (string) $r ) ) . '</text></g>';
	}
	return $out . '</svg>';
}

/* ------------------------------------------------------------
   Addresses: /clubs/ and /club/<slug>/
   ------------------------------------------------------------ */

add_action( 'init', function () {
	add_rewrite_rule( '^clubs/?$', 'index.php?tg_club=all', 'top' );
	add_rewrite_rule( '^club/([a-z-]+)/?$', 'index.php?tg_club=$matches[1]', 'top' );
	if ( get_option( 'tg_club_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'tg_club_rewrite', '1' );
	}
} );
add_filter( 'query_vars', function ( $v ) {
	$v[] = 'tg_club';
	return $v;
} );

/** 'all', a known slug, or '' (not a club address). */
function tg_club_request() {
	$q = (string) get_query_var( 'tg_club' );
	return ( 'all' === $q || isset( tg_clubs_list()[ $q ] ) ) ? $q : ( '' !== $q ? '404' : '' );
}

add_action( 'pre_get_posts', function ( $q ) {
	if ( $q->is_main_query() && '' !== (string) $q->get( 'tg_club' ) ) {
		// not the home page (is_front_page() would play the intro curtain and load the home-only assets)
		$q->is_home = false;
		$q->set( 'posts_per_page', 1 ); // the page draws its own lists
		$q->set( 'no_found_rows', true );
	}
} );
add_action( 'template_redirect', function () {
	if ( '404' === tg_club_request() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
	}
} );
add_filter( 'template_include', function ( $t ) {
	$r = tg_club_request();
	return ( '' !== $r && '404' !== $r ) ? get_template_directory() . '/club.php' : $t;
} );
add_filter( 'body_class', function ( $cls ) {
	$r = tg_club_request();
	if ( '' === $r || '404' === $r ) {
		return $cls;
	}
	return array_merge( array_diff( $cls, array( 'home', 'blog' ) ), array( 'tg-club-page' ) );
} );
add_filter( 'document_title_parts', function ( $parts ) {
	$r = tg_club_request();
	if ( 'all' === $r ) {
		$parts['title'] = 'باشگاه‌های جام تخت جمشید';
	} elseif ( '' !== $r && '404' !== $r ) {
		$parts['title'] = tg_clubs_list()[ $r ][0] . ' در جام تخت جمشید (۱۳۵۲ تا ۱۳۵۷)';
	}
	return $parts;
} );
add_action( 'wp_head', function () {
	$r = tg_club_request();
	if ( '' === $r || '404' === $r ) {
		return;
	}
	$url = tg_club_url( 'all' === $r ? '' : $r );
	printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
	if ( 'all' !== $r ) {
		$c = tg_club( $r );
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( sprintf( '%s در جام تخت جمشید: %s فصل، %s قهرمانی، بهترین رتبه %s؛ جدول فصل‌به‌فصل، گلزنان و گزارش‌ها.', $c['name'], tg_fa( (string) count( $c['seasons'] ) ), tg_fa( (string) $c['titles'] ), tg_fa( (string) $c['best'] ) ) ) );
	}
}, 2 );
add_filter( 'tg_reader_og_enabled', fn( $on ) => '' !== tg_club_request() ? false : $on );

/* sitemap: the club pages */
add_action( 'init', function () {
	if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( 'WP_Sitemaps_Provider' ) ) {
		return;
	}
	wp_register_sitemap_provider( 'clubs', new class() extends WP_Sitemaps_Provider {
		public function __construct() {
			$this->name        = 'clubs';
			$this->object_type = 'clubs';
		}
		public function get_url_list( $page_num, $object_subtype = '' ) {
			$out = array( array( 'loc' => tg_club_url() ) );
			foreach ( array_keys( tg_clubs_list() ) as $s ) {
				$out[] = array( 'loc' => tg_club_url( $s ) );
			}
			return $out;
		}
		public function get_max_num_pages( $object_subtype = '' ) {
			return 1;
		}
	} );
}, 20 );
