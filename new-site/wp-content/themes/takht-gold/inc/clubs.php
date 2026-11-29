<?php
/**
 * Club pages (2026-11-27, owner: «همشون عالیه انجامشون بده»): /clubs/ and /club/<slug>/, built from the six seasons'
 * final standings in inc/seasons.json (tg_season_table() in functions.php resolves each row to the team's article).
 *
 * A club gathers the spellings the tables use for it. Only certain merges: spelling variants of one name (ذوب آهن /
 * ذوب‌آهن, صنعت نفت / صنعت‌نفت, پاس / پاس تهران, ماشین سازی / ماشین‌سازی تبریز, تراکتور / تراکتورسازی) and the Ahvaz
 * club the owner named (نورد اهواز ۱۳۵۲، آب و برق اهواز ۱۳۵۳، نیرو اهواز ۱۳۵۴–۵۷; shown as «نیرو اهواز»).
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
		// 2026-11-29 (owner): the club is «نیرو اهواز» on the site; no «فولاد» name anywhere (old address /club/foolad/ → 301)
		'niroo-ahvaz'  => array( 'نیرو اهواز', array( 'نیرو اهواز', 'نیرو', 'نورد اهواز', 'آب و برق اهواز' ), 'نورد اهواز (۱۳۵۲)، آب و برق اهواز (۱۳۵۳)، نیرو اهواز (۱۳۵۴ تا ۱۳۵۷)' ),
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
	$own = array( 'bank-melli' => 'club-bank-melli.webp' ); // 2026-11-29: team photo the owner sent
	if ( isset( $own[ $slug ] ) ) {
		$c['photo'] = get_template_directory_uri() . '/assets/img/' . $own[ $slug ];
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

/**
 * «رتبه در فصل‌ها» (2026-11-27, owner: «خیلی خلاقانه‌تر … مخصوصاً رتبه در فصل‌ها», ideas from 21st.dev «Bump Chart»
 * (curved paths between periods, rank dots with a readout) and «Peak Chart» (the line draws in on view, a bright head
 * rides the tip, a pulse lands on the best point, numbers count up, a grid that fades out). Plain SVG + plus.js.
 * Years run right to left (1352 on the right). Ranks 1–3 sit on a gold «podium» band.
 */
function tg_club_rank_stage( $c, $mode = 'wide' ) {
	// 'phone' (2026-11-27, owner: the whole timeline on one phone screen, no sideways sliding): a narrower drawing
	// with the same type sizes, so nothing shrinks to unreadable when it fits a 375 px screen
	$phone = 'phone' === $mode;
	$years = range( 1352, 1357 );
	$w     = $phone ? 380 : 720;
	$h     = $phone ? 290 : 300;
	$px    = $phone ? 36 : 56;
	$rd    = $phone ? 15 : 17;
	$top   = 40;
	$bot   = 48;
	// the scale follows the club's own range (a top club no longer leaves an empty chart), at least ranks 1–6
	$worst = $c['seasons'] ? max( array_map( fn( $s ) => (int) $s['rank'], $c['seasons'] ) ) : 6;
	$maxr  = min( 16, max( 6, $worst + 2 ) );
	$ticks = array_values( array_unique( array( 1, 3, (int) round( ( $maxr + 3 ) / 2 ), $maxr ) ) );
	$x     = fn( $i ) => $w - $px - $i * ( ( $w - 2 * $px ) / ( count( $years ) - 1 ) );
	$y     = fn( $r ) => $top + ( $r - 1 ) * ( ( $h - $top - $bot ) / ( $maxr - 1 ) );
	$pts   = array();
	foreach ( $years as $i => $yr ) {
		$s     = $c['seasons'][ $yr ] ?? null;
		$pts[] = $s ? array( round( $x( $i ), 1 ), round( $y( (int) $s['rank'] ), 1 ), $s ) : null;
	}
	$best = $c['best'];
	$uid  = 'rk' . substr( md5( $c['slug'] ), 0, 6 ) . ( $phone ? 'p' : '' );
	ob_start();
	?>
	<svg class="rk-svg <?php echo $phone ? 'is-phone' : 'is-wide'; ?>" viewBox="0 0 <?php echo (int) $w; ?> <?php echo (int) $h; ?>" role="img" aria-label="<?php echo esc_attr( 'رتبهٔ ' . $c['name'] . ' در شش فصل جام تخت جمشید' ); ?>">
		<defs>
			<linearGradient id="<?php echo esc_attr( $uid ); ?>-ln" x1="1" x2="0" y1="0" y2="0"><stop offset="0" stop-color="#fbe7a8"/><stop offset=".55" stop-color="#d8b24a"/><stop offset="1" stop-color="#a8822c"/></linearGradient>
			<linearGradient id="<?php echo esc_attr( $uid ); ?>-ar" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#d8b24a" stop-opacity=".28"/><stop offset="1" stop-color="#d8b24a" stop-opacity="0"/></linearGradient>
			<radialGradient id="<?php echo esc_attr( $uid ); ?>-g1" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#fff6d0"/><stop offset=".5" stop-color="#e9c35a"/><stop offset="1" stop-color="#9c7424"/></radialGradient>
			<radialGradient id="<?php echo esc_attr( $uid ); ?>-g2" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#ffffff"/><stop offset=".5" stop-color="#c9ccd3"/><stop offset="1" stop-color="#7d828c"/></radialGradient>
			<radialGradient id="<?php echo esc_attr( $uid ); ?>-g3" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#ffe0c2"/><stop offset=".5" stop-color="#c98a52"/><stop offset="1" stop-color="#7a4b25"/></radialGradient>
		</defs>
		<rect class="rk-podium" x="<?php echo (int) ( $px - 26 ); ?>" y="<?php echo esc_attr( $y( 1 ) - 14 ); ?>" width="<?php echo (int) ( $w - 2 * $px + 52 ); ?>" height="<?php echo esc_attr( $y( 3 ) - $y( 1 ) + 28 ); ?>" rx="14"/>
		<text class="rk-podium-l" x="<?php echo (int) ( $w - $px + 22 ); ?>" y="<?php echo esc_attr( $phone ? $y( 3 ) + 30 : $y( 1 ) - 20 ); // phone: under the band, the champion's crown sits where it used to be ?>">سکوی قهرمانی</text>
		<?php foreach ( $ticks as $r ) : ?>
			<line class="rk-grid" x1="<?php echo (int) ( $px - 18 ); ?>" x2="<?php echo (int) ( $w - $px + 18 ); ?>" y1="<?php echo esc_attr( $y( $r ) ); ?>" y2="<?php echo esc_attr( $y( $r ) ); ?>"/>
			<text class="rk-gl" x="<?php echo (int) ( $phone ? 12 : $px - 30 ); ?>" y="<?php echo esc_attr( $y( $r ) + 5 ); ?>"><?php echo esc_html( tg_fa( (string) $r ) ); ?></text>
		<?php endforeach; ?>
		<?php foreach ( $years as $i => $yr ) : ?>
			<line class="rk-col" x1="<?php echo esc_attr( $x( $i ) ); ?>" x2="<?php echo esc_attr( $x( $i ) ); ?>" y1="<?php echo (int) ( $top - 18 ); ?>" y2="<?php echo (int) ( $h - $bot + 8 ); ?>"/>
			<text class="rk-yl<?php echo isset( $c['seasons'][ $yr ] ) ? '' : ' is-out'; ?>" x="<?php echo esc_attr( $x( $i ) ); ?>" y="<?php echo (int) ( $h - 16 ); ?>"><?php echo esc_html( tg_fa( (string) $yr ) ); ?></text>
		<?php endforeach; ?>
		<?php
		// curved segments (a missing season breaks the line); each segment's area + line draw in on view
		$segs = array();
		$cur  = array();
		foreach ( $pts as $p ) {
			if ( $p ) {
				$cur[] = $p;
			} else {
				if ( count( $cur ) > 1 ) {
					$segs[] = $cur;
				}
				$cur = array();
			}
		}
		if ( count( $cur ) > 1 ) {
			$segs[] = $cur;
		}
		foreach ( $segs as $k => $seg ) {
			$d = 'M' . $seg[0][0] . ' ' . $seg[0][1];
			for ( $i = 1, $n = count( $seg ); $i < $n; $i++ ) {
				$mx = ( $seg[ $i - 1 ][0] + $seg[ $i ][0] ) / 2;
				$d .= ' C' . $mx . ' ' . $seg[ $i - 1 ][1] . ' ' . $mx . ' ' . $seg[ $i ][1] . ' ' . $seg[ $i ][0] . ' ' . $seg[ $i ][1];
			}
			$area = $d . ' L' . end( $seg )[0] . ' ' . ( $h - $bot ) . ' L' . $seg[0][0] . ' ' . ( $h - $bot ) . ' Z';
			printf( '<path class="rk-area" d="%s" fill="url(#%s-ar)"/>', esc_attr( $area ), esc_attr( $uid ) );
			printf( '<path class="rk-glow" d="%s" pathLength="1"/><path class="rk-line" d="%s" pathLength="1" stroke="url(#%s-ln)" style="--seg:%d"/>', esc_attr( $d ), esc_attr( $d ), esc_attr( $uid ), (int) $k );
		}
		$order = 0;
		foreach ( $pts as $p ) {
			if ( ! $p ) {
				continue;
			}
			$s     = $p[2];
			$r     = (int) $s['rank'];
			$champ = 1 === $r && ! $s['unfinished'];
			$medal = $r <= 3 && ! $s['unfinished'] ? $r : 0;
			$fill  = $medal ? 'url(#' . $uid . '-g' . $medal . ')' : '';
			$tip   = 'فصل ' . tg_fa( (string) $s['year'] ) . ( $s['alias'] ? ' (' . $s['alias'] . ')' : '' ) . ' — ' . ( $champ ? 'قهرمان' : 'رتبهٔ ' . tg_fa( (string) $r ) . ' از ' . tg_fa( (string) $s['of'] ) ) . ( $s['unfinished'] ? '، فصل ناتمام' : '' ) .
				'؛ ' . tg_num( $s['pts'] ) . ' امتیاز؛ ' . tg_num( $s['w'] ) . ' برد، ' . tg_num( $s['d'] ) . ' مساوی، ' . tg_num( $s['l'] ) . ' باخت';
			$cls   = 'rk-pt' . ( $champ ? ' is-champ' : '' ) . ( $r === $best ? ' is-best' : '' ) . ( 'relegated' === $s['zone'] ? ' is-down' : '' ) . ( $medal ? ' is-medal' : '' );
			?>
			<g class="<?php echo esc_attr( $cls ); ?>" style="--o:<?php echo (int) $order++; ?>;--x:<?php echo esc_attr( round( 1 - ( $p[0] - $px ) / ( $w - 2 * $px ), 3 ) ); ?>" tabindex="0" role="button" data-tip="<?php echo esc_attr( $tip ); ?>" data-year="<?php echo (int) $s['year']; ?>">
				<?php if ( $r === $best ) : ?><circle class="rk-pulse" cx="<?php echo esc_attr( $p[0] ); ?>" cy="<?php echo esc_attr( $p[1] ); ?>" r="<?php echo (int) $rd; ?>"/><?php endif; ?>
				<circle class="rk-halo" cx="<?php echo esc_attr( $p[0] ); ?>" cy="<?php echo esc_attr( $p[1] ); ?>" r="<?php echo (int) ( $rd + 9 ); ?>"/>
				<circle class="rk-dot" cx="<?php echo esc_attr( $p[0] ); ?>" cy="<?php echo esc_attr( $p[1] ); ?>" r="<?php echo (int) $rd; ?>"<?php echo $fill ? ' style="fill:' . esc_attr( $fill ) . '"' : ''; // inline: the stylesheet's .rk-dot fill would beat an attribute ?>/>
				<text class="rk-n" x="<?php echo esc_attr( $p[0] ); ?>" y="<?php echo esc_attr( $p[1] + 6 ); ?>"><?php echo esc_html( tg_fa( (string) $r ) ); ?></text>
				<?php if ( $champ ) : ?><path class="rk-crown" d="M<?php echo esc_attr( $p[0] - 11 ); ?> <?php echo esc_attr( $p[1] - $rd - 5 ); ?> l4 -9 l7 6 l7 -6 l4 9 z"/><?php endif; ?>
			</g>
			<?php
		}
		?>
	</svg>
	<?php
	return ob_get_clean();
}

/** Summary beside the chart: best rank, average rank, titles, podiums, best points season. */
function tg_club_rank_facts( $c ) {
	$ranks = array_map( fn( $s ) => (int) $s['rank'], $c['seasons'] );
	$pod   = count( array_filter( $c['seasons'], fn( $s ) => (int) $s['rank'] <= 3 && ! $s['unfinished'] ) );
	$avg   = $ranks ? array_sum( $ranks ) / count( $ranks ) : 0;
	$top   = null;
	foreach ( $c['seasons'] as $s ) {
		if ( ! $top || $s['pts'] > $top['pts'] ) {
			$top = $s;
		}
	}
	return array(
		array( 'v' => $c['best'], 'l' => 'بهترین رتبه', 'gold' => 1 === $c['best'] ),
		array( 'v' => round( $avg, 1 ), 'l' => 'میانگین رتبه', 'dec' => 1 ),
		array( 'v' => $pod, 'l' => 'بار روی سکو' ),
		array( 'v' => $top ? (int) $top['pts'] : 0, 'l' => 'بیشترین امتیاز' . ( $top ? ' (' . tg_fa( (string) $top['year'] ) . ')' : '' ) ),
	);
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
	if ( 'foolad' === (string) get_query_var( 'tg_club' ) ) { // renamed 2026-11-29
		wp_safe_redirect( home_url( '/club/niroo-ahvaz/' ), 301 );
		exit;
	}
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
