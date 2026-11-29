<?php
/**
 * «دسته‌های آرشیو» as a drill-down (2026-11-29, owner: the first tab of the «دسته‌ها» panel should open level by level
 * like the historical trees — «مسابقات › سراسری › جام تخت جمشید › دورهٔ ۱۳۵۳» — and end with the articles themselves,
 * not send the visitor to a category page in between).
 *
 * REST GET takht/v1/cat-tree → { tree: [ { l: 'دسته‌های آرشیو', k: [ category… ] } ] } in the same shape as the archive
 * tree (inc/archive-tree.php) so assets/js/tree-menu.js draws it: a category = { l, u (its page), k: [ sub-categories…,
 * then its own articles ] }, an article = { l, u, a: 1 }. Every category at any depth; branches without a published
 * article are left out. Articles newest first (like the category pages); an article linked to several categories
 * appears under each. Links are site-relative and decoded (Persian letters instead of %D8…: a third of the size).
 * Cached in a transient; the stamp (option tg_ctree_stamp) changes whenever posts or categories change and is part of
 * the data URL, so browsers never show an old tree.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tg_ctree_stamp() {
	$s = get_option( 'tg_ctree_stamp' );
	if ( ! $s ) {
		$s = (string) time();
		update_option( 'tg_ctree_stamp', $s, true );
	}
	return $s;
}
function tg_ctree_touch() {
	delete_transient( 'tg_ctree' );
	update_option( 'tg_ctree_stamp', (string) time(), true );
}
foreach ( array( 'save_post_post', 'deleted_post', 'set_object_terms', 'created_category', 'edited_category', 'delete_category', 'import_end' ) as $tg_h ) {
	add_action(
		$tg_h,
		function () use ( $tg_h ) {
			if ( 'set_object_terms' === $tg_h ) {
				$a = func_get_args();
				if ( ( $a[3] ?? '' ) !== 'category' ) {
					return;
				}
			}
			tg_ctree_touch();
		},
		10,
		6
	);
}

function tg_ctree_build() {
	$tree = get_transient( 'tg_ctree' );
	if ( is_array( $tree ) ) {
		return $tree;
	}
	global $wpdb;
	$cats = array();
	$by   = array();
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) {
		if ( 'uncategorized' === $c->slug ) {
			continue;
		}
		$cats[ (int) $c->term_id ] = $c;
		$by[ (int) $c->parent ][]  = (int) $c->term_id;
	}
	// every published article with its categories, newest first (one query)
	$rows  = $wpdb->get_results( "SELECT p.ID, p.post_title, tt.term_id FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'category' WHERE p.post_type = 'post' AND p.post_status = 'publish' ORDER BY p.post_date DESC, p.ID DESC" ); // phpcs:ignore
	$posts = array();
	$ids   = array();
	foreach ( $rows as $r ) {
		$posts[ (int) $r->term_id ][] = (int) $r->ID;
		$ids[ (int) $r->ID ]          = $r->post_title;
	}
	if ( $ids ) {
		_prime_post_caches( array_keys( $ids ), false, false );
	}
	$link = array();
	$rel  = function ( $u ) {
		return rawurldecode( wp_make_link_relative( $u ) );
	};
	$order = array( 'takht-jamshid-cup', 'national-team', 'competitions', 'clubs', 'people', 'other-sports', 'women', 'world-football', 'news', 'features' );
	$node  = function ( $id, $depth ) use ( &$node, $cats, $by, $posts, $ids, &$link, $rel ) {
		$c    = $cats[ $id ];
		$kids = array();
		$n    = 0;
		foreach ( $by[ $id ] ?? array() as $k ) {
			$x = $node( $k, $depth + 1 );
			if ( $x ) {
				$kids[] = $x;
				$n     += $x['n'];
			}
		}
		if ( 0 === $depth ) {
			usort( $kids, fn( $a, $b ) => $b['n'] <=> $a['n'] );
		} else {
			usort( $kids, fn( $a, $b ) => strcmp( $a['l'], $b['l'] ) );
		}
		if ( 'takht-jamshid-cup' === $c->slug ) { // the six seasons read better in year order
			usort( $kids, fn( $a, $b ) => strcmp( $a['s'], $b['s'] ) );
		}
		foreach ( $posts[ $id ] ?? array() as $pid ) {
			$link[ $pid ] = $link[ $pid ] ?? $rel( get_permalink( $pid ) );
			$kids[]       = array( 'l' => html_entity_decode( wp_strip_all_tags( $ids[ $pid ] ), ENT_QUOTES, 'UTF-8' ), 'u' => $link[ $pid ], 'a' => 1 );
			$n++;
		}
		if ( ! $n ) {
			return null;
		}
		return array( 'l' => $c->name, 'u' => $rel( get_category_link( $c ) ), 's' => $c->slug, 'n' => $n, 'k' => $kids );
	};
	$top = array();
	foreach ( $by[0] ?? array() as $id ) {
		$x = $node( $id, 0 );
		if ( $x ) {
			$pos      = array_search( $x['s'], $order, true );
			$x['pos'] = 'archive' === $x['s'] ? 999 : ( false === $pos ? 100 : $pos );
			$top[]    = $x;
		}
	}
	usort( $top, fn( $a, $b ) => ( $a['pos'] <=> $b['pos'] ) ?: ( $b['n'] <=> $a['n'] ) );
	$strip = function ( &$list ) use ( &$strip ) { // only what the menu needs
		foreach ( $list as &$x ) {
			unset( $x['s'], $x['pos'] );
			if ( ! empty( $x['k'] ) ) {
				$strip( $x['k'] );
			}
		}
	};
	$strip( $top );
	$tree = array( array( 'l' => 'دسته‌های آرشیو', 'u' => rawurldecode( wp_make_link_relative( home_url( '/archive/' ) ) ), 'cats' => 1, 'k' => $top ) );
	set_transient( 'tg_ctree', $tree, 12 * HOUR_IN_SECONDS );
	return $tree;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'takht/v1',
			'/cat-tree',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$r = rest_ensure_response( array( 'tree' => tg_ctree_build() ) );
					$r->header( 'Cache-Control', 'public, max-age=86400' ); // the URL carries the stamp
					return $r;
				},
			)
		);
	}
);
