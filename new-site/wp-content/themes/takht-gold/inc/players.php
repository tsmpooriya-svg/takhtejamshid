<?php
/**
 * Player pages (2026-11-27): /players/ and /player/<name>/ for every scorer of the six seasons (inc/seasons.json
 * scorer lists) and every name of «افسانه‌ها» (tg_legend_names()). A page shows the player's goals per season and club
 * (clubs link to inc/clubs.php pages) and the archive articles whose title names him, most read first.
 * Template: player.php. Styles: assets/css/plus.css.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** name => array( seasons: [ year, goals, rank, club slug, club name ] ), legend: bool ). Cached per request. */
function tg_players() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	$all = json_decode( (string) @file_get_contents( __DIR__ . '/seasons.json' ), true ); // phpcs:ignore
	foreach ( (array) $all as $y => $s ) {
		if ( ! is_array( $s ) || empty( $s['scorers'] ) ) {
			continue;
		}
		foreach ( $s['scorers'] as $r ) {
			$name = trim( (string) $r[1] );
			$club = isset( $r[3] ) ? (string) $r[3] : '';
			$out[ $name ]['seasons'][] = array( 'year' => (int) $y, 'goals' => (int) $r[2], 'rank' => (int) $r[0], 'club' => function_exists( 'tg_club_of' ) ? tg_club_of( $club ) : '', 'team' => $club );
		}
	}
	foreach ( tg_legend_names() as $entry ) {
		$parts = explode( '|', $entry );
		$name  = end( $parts );
		$out[ $name ]['legend'] = true;
		$out[ $name ]['match']  = $parts[0];
	}
	foreach ( $out as $n => &$p ) {
		$p = array_merge( array( 'name' => $n, 'seasons' => array(), 'legend' => false, 'match' => $n ), $p );
		usort( $p['seasons'], fn( $a, $b ) => $a['year'] <=> $b['year'] );
		$p['goals'] = array_sum( array_column( $p['seasons'], 'goals' ) );
		$p['crowns'] = count( array_filter( $p['seasons'], fn( $s ) => 1 === $s['rank'] ) );
	}
	unset( $p );
	return $out;
}

function tg_player_slug( $name ) {
	return str_replace( ' ', '-', trim( $name ) );
}

/** Link to a player's page ('' when the name is not one of them). */
function tg_player_url( $name = '' ) {
	if ( '' === $name ) {
		return home_url( '/players/' );
	}
	return isset( tg_players()[ trim( $name ) ] ) ? home_url( '/player/' . rawurlencode( tg_player_slug( $name ) ) . '/' ) : '';
}

/** The player asked for by the address, 'all', '404' or ''. */
function tg_player_request() {
	$q = (string) get_query_var( 'tg_player' );
	if ( '' === $q ) {
		return '';
	}
	if ( 'all' === $q ) {
		return 'all';
	}
	$name = str_replace( '-', ' ', rawurldecode( $q ) );
	foreach ( array_keys( tg_players() ) as $n ) {
		if ( tg_club_norm( $n ) === tg_club_norm( $name ) ) {
			return $n;
		}
	}
	return '404';
}

/** The player's photo: his legend card's photo, else the most read article with a photo that names him. */
function tg_player_photo( $p, $posts ) {
	foreach ( $posts as $id ) {
		$img = tg_image( $id );
		if ( $img ) {
			return $img;
		}
	}
	return '';
}

/** Articles naming the player in their title (whole name), most read first. Cached 12 h. */
function tg_player_posts( $p, $n = 12 ) {
	$key = 'tg_player_posts_' . md5( $p['name'] ) . '_' . (int) wp_count_posts()->publish;
	$ids = get_transient( $key );
	if ( false === $ids ) {
		global $wpdb;
		$rows = $wpdb->get_col( $wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_takht_hits'
			 WHERE p.post_type = 'post' AND p.post_status = 'publish' AND p.post_title LIKE %s
			 ORDER BY CAST(COALESCE(m.meta_value, 0) AS UNSIGNED) DESC LIMIT 40",
			'%' . $wpdb->esc_like( $p['match'] ) . '%'
		) );
		$ids = array_map( 'intval', $rows );
		set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
	}
	return array_slice( $ids, 0, $n );
}

/* ------------------------------------------------------------
   Addresses: /players/ and /player/<name>/
   ------------------------------------------------------------ */

add_action( 'init', function () {
	add_rewrite_rule( '^players/?$', 'index.php?tg_player=all', 'top' );
	add_rewrite_rule( '^player/([^/]+)/?$', 'index.php?tg_player=$matches[1]', 'top' );
	if ( get_option( 'tg_player_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'tg_player_rewrite', '1' );
	}
} );
add_filter( 'query_vars', function ( $v ) {
	$v[] = 'tg_player';
	return $v;
} );
add_action( 'pre_get_posts', function ( $q ) {
	if ( $q->is_main_query() && '' !== (string) $q->get( 'tg_player' ) ) {
		// not the home page (is_front_page() would play the intro curtain and load the home-only assets)
		$q->is_home = false;
		$q->set( 'posts_per_page', 1 );
		$q->set( 'no_found_rows', true );
	}
} );
add_action( 'template_redirect', function () {
	if ( '404' === tg_player_request() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
	}
} );
add_filter( 'template_include', function ( $t ) {
	$r = tg_player_request();
	return ( '' !== $r && '404' !== $r ) ? get_template_directory() . '/player.php' : $t;
} );
add_filter( 'body_class', function ( $cls ) {
	$r = tg_player_request();
	return ( '' === $r || '404' === $r ) ? $cls : array_merge( array_diff( $cls, array( 'home', 'blog' ) ), array( 'tg-player-page' ) );
} );
add_filter( 'document_title_parts', function ( $parts ) {
	$r = tg_player_request();
	if ( 'all' === $r ) {
		$parts['title'] = 'گلزنان و چهره‌های جام تخت جمشید';
	} elseif ( '' !== $r && '404' !== $r ) {
		$parts['title'] = $r . ' — پروندهٔ بازیکن';
	}
	return $parts;
} );
add_action( 'wp_head', function () {
	$r = tg_player_request();
	if ( '' === $r || '404' === $r ) {
		return;
	}
	printf( '<link rel="canonical" href="%s">' . "\n", esc_url( 'all' === $r ? tg_player_url() : tg_player_url( $r ) ) );
	if ( 'all' !== $r ) {
		$p = tg_players()[ $r ];
		$d = $p['goals'] ? sprintf( '%s: %s گل در جام تخت جمشید؛ گل‌های فصل‌به‌فصل، باشگاه‌ها و گزارش‌های آرشیو.', $r, tg_fa( (string) $p['goals'] ) ) : sprintf( '%s در آرشیو جام تخت جمشید: گزارش‌ها و عکس‌ها.', $r );
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $d ) );
	}
}, 2 );
add_filter( 'tg_reader_og_enabled', fn( $on ) => '' !== tg_player_request() ? false : $on );
add_action( 'init', function () {
	if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( 'WP_Sitemaps_Provider' ) ) {
		return;
	}
	wp_register_sitemap_provider( 'players', new class() extends WP_Sitemaps_Provider {
		public function __construct() {
			$this->name        = 'players';
			$this->object_type = 'players';
		}
		public function get_url_list( $page_num, $object_subtype = '' ) {
			$out = array( array( 'loc' => tg_player_url() ) );
			foreach ( array_keys( tg_players() ) as $n ) {
				$out[] = array( 'loc' => tg_player_url( $n ) );
			}
			return $out;
		}
		public function get_max_num_pages( $object_subtype = '' ) {
			return 1;
		}
	} );
}, 20 );
