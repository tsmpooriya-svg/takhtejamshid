<?php
/**
 * Timeline 1352–1357 (2026-11-27): /timeline/ — one column per year of the Takht Jamshid Cup: champion (with the
 * season's champion photo from inc/seasons.json), runner-up, top scorer, number of teams, then the archive's dated
 * events of that year (inc/today.json, kind «event»: a full date in the text and the same year in the title).
 * Template: timeline.php. Script: assets/js/plus.js (drag, year chips). Styles: plus.css «Timeline».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tg_timeline_url() {
	return home_url( '/timeline/' );
}

/** year => { season (tg_club_seasons row), champ, second, scorer, photo, events: [ {post, m, d} ] } */
function tg_timeline() {
	$out     = array();
	$seasons = function_exists( 'tg_club_seasons' ) ? tg_club_seasons() : array();
	$data    = json_decode( (string) @file_get_contents( __DIR__ . '/today.json' ), true ); // phpcs:ignore
	$jids    = array();
	$by_year = array();
	foreach ( (array) $data as $k => $list ) {
		if ( '_' === $k[0] ) {
			continue;
		}
		list( $m, $d ) = array_map( 'intval', explode( '-', $k ) );
		foreach ( $list as $x ) {
			if ( 'event' === ( $x['kind'] ?? '' ) && $x['y'] >= 1352 && $x['y'] <= 1357 ) {
				$by_year[ $x['y'] ][] = array( 'jid' => (int) $x['jid'], 'm' => $m, 'd' => $d );
				$jids[]               = (int) $x['jid'];
			}
		}
	}
	$map  = function_exists( 'tg_today_posts_map' ) ? tg_today_posts_map( array_values( array_unique( $jids ) ) ) : array();
	$json = json_decode( (string) @file_get_contents( __DIR__ . '/seasons.json' ), true ); // phpcs:ignore
	for ( $y = 1352; $y <= 1357; $y++ ) {
		$s   = $seasons[ $y ] ?? null;
		$row = array( 'year' => $y, 'season' => $s, 'champ' => null, 'second' => null, 'scorer' => null, 'photo' => '', 'events' => array() );
		if ( $s ) {
			foreach ( $s['rows'] as $r ) {
				if ( 1 === (int) $r['rank'] ) {
					$row['champ'] = $r;
				} elseif ( 2 === (int) $r['rank'] ) {
					$row['second'] = $r;
				}
			}
			$row['scorer'] = $s['scorers'][0] ?? null;
		}
		if ( ! empty( $json[ $y ]['photo']['src'] ) ) {
			$p            = $json[ $y ]['photo'];
			$row['photo'] = get_template_directory_uri() . '/assets/img/' . ( $p['sm'] ?? $p['src'] );
		}
		$ev = $by_year[ $y ] ?? array();
		usort( $ev, fn( $a, $b ) => $a['m'] * 40 + $a['d'] <=> $b['m'] * 40 + $b['d'] );
		foreach ( $ev as $e ) {
			if ( isset( $map[ $e['jid'] ] ) ) {
				$row['events'][] = array( 'post' => $map[ $e['jid'] ], 'm' => $e['m'], 'd' => $e['d'] );
			}
		}
		$out[ $y ] = $row;
	}
	return $out;
}

add_action( 'init', function () {
	add_rewrite_rule( '^timeline/?$', 'index.php?tg_timeline=1', 'top' );
	if ( get_option( 'tg_timeline_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'tg_timeline_rewrite', '1' );
	}
} );
add_filter( 'query_vars', function ( $v ) {
	$v[] = 'tg_timeline';
	return $v;
} );
function tg_is_timeline() {
	return '1' === (string) get_query_var( 'tg_timeline' );
}
add_action( 'pre_get_posts', function ( $q ) {
	if ( $q->is_main_query() && '1' === (string) $q->get( 'tg_timeline' ) ) {
		$q->is_home = false; // not the home page
		$q->set( 'posts_per_page', 1 );
		$q->set( 'no_found_rows', true );
	}
} );
add_filter( 'template_include', fn( $t ) => tg_is_timeline() ? get_template_directory() . '/timeline.php' : $t );
add_filter( 'body_class', fn( $c ) => tg_is_timeline() ? array_merge( array_diff( $c, array( 'home', 'blog' ) ), array( 'tg-timeline-page' ) ) : $c );
add_filter( 'document_title_parts', function ( $p ) {
	if ( tg_is_timeline() ) {
		$p['title'] = 'خط زمانی جام تخت جمشید (۱۳۵۲ تا ۱۳۵۷)';
	}
	return $p;
} );
add_action( 'wp_head', function () {
	if ( tg_is_timeline() ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( tg_timeline_url() ) );
		echo '<meta name="description" content="' . esc_attr( 'شش سال جام تخت جمشید سال به سال: قهرمان، نایب‌قهرمان، آقای گل و مسابقه‌ها و رویدادهای هر سال در آرشیو.' ) . '">' . "\n";
	}
}, 2 );
add_filter( 'tg_reader_og_enabled', fn( $on ) => tg_is_timeline() ? false : $on );
