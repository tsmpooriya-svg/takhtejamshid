<?php
/**
 * Archive tree (2026-11-20, owner's request): the three trees from the owner's images — «تیم ملی», «مسابقات»,
 * «ورزش بانوان» — as drill-down menus inside the header's «دسته‌ها» panel and the mobile menu.
 *
 * Data: inc/archive-tree.json (transcribed from the images; edit there). Links are only ever certain ones:
 *   1. an explicit third value on a node: a post ID, or "joomla:N" (the article that came from Joomla article N);
 *   2. for the three topics only: the category with exactly that name («تیم ملی» …);
 *   3. the ONE published article whose title is exactly the label (spacing, ی/ک, half-spaces and digits normalised);
 *      a title shared by two articles is ambiguous and gets no automatic link.
 * Anything else stays without a link and is shown dimmed with «به‌زودی»; it becomes a link by itself once such an
 * article exists. Nothing is matched loosely.
 *
 * Served lazily from REST GET takht/v1/tree (public, cached 12 h, cleared when posts or categories change), so pages
 * only pay for it when someone opens the menu. Loaded by one `require` line in functions.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tg_tree_norm( $s ) {
	$s = str_replace( array( 'ي', 'ك', 'ة', 'أ', 'إ' ), array( 'ی', 'ک', 'ه', 'ا', 'ا' ), (string) $s );
	$s = strtr( $s, array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
	$s = preg_replace( '/[\x{200c}\x{200e}\x{200f}\s()\[\]«»"\'.،,:؛]+/u', '', $s );
	return mb_strtolower( $s );
}

/** Changes whenever the data file or the owner's choices change: part of the menu's data address, so browsers never keep an old tree. */
function tg_tree_version() {
	return filemtime( __DIR__ . '/archive-tree.json' ) . '-' . crc32( wp_json_encode( tg_tree_choices() ) );
}

/** The owner's choices from «پنل ← ساختار سایت ← فهرست تاریخی»: path → array( 'post' => ID ) | array( 'cat' => term ID ) | array( 'none' => 1 ). */
function tg_tree_choices() {
	$c = get_option( 'takht_tree_links', array() );
	return is_array( $c ) ? $c : array();
}

/**
 * @param bool $meta false: the public, cached menu data; true: every node also carries its key (the path of labels
 *                   joined by « › »), where its link comes from and the post / category behind it (for the panel).
 */
function tg_archive_tree( $meta = false ) {
	// the cache also renews itself when the data file or these rules change (stamp = file time + rules version)
	$stamp  = filemtime( __DIR__ . '/archive-tree.json' ) . '-r4';
	$cached = $meta ? null : get_transient( 'tg_archive_tree' );
	if ( is_array( $cached ) && ( $cached['stamp'] ?? '' ) === $stamp ) {
		return $cached;
	}
	$raw = json_decode( (string) file_get_contents( __DIR__ . '/archive-tree.json' ), true ); // phpcs:ignore
	if ( empty( $raw['tree'] ) ) {
		return array();
	}
	global $wpdb;
	// published articles: normalised title → the one article with that title (a shared title is ambiguous: no link)
	$titles = array();
	$rows   = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish'" ); // phpcs:ignore
	foreach ( $rows as $r ) {
		$k = tg_tree_norm( $r->post_title );
		if ( '' !== $k ) {
			$titles[ $k ] = isset( $titles[ $k ] ) ? array( 0, $titles[ $k ][1] + 1 ) : array( (int) $r->ID, 1 );
		}
	}
	$cats = array();
	foreach ( get_categories( array( 'hide_empty' => true ) ) as $c ) {
		$cats[ tg_tree_norm( $c->name ) ] = $c;
	}
	$choices = tg_tree_choices();
	$linked  = 0;
	$total   = 0;
	$walk    = function ( $nodes, $path ) use ( &$walk, $titles, $cats, $choices, $meta, &$linked, &$total ) {
		$out = array();
		foreach ( $nodes as $n ) {
			$label = (string) $n[0];
			$p     = array_merge( $path, array( $label ) );
			$key   = implode( ' › ', $p );
			$kids  = isset( $n[1] ) && is_array( $n[1] ) ? $walk( $n[1], $p ) : array();
			$pin   = isset( $n[2] ) ? $n[2] : ( isset( $n[1] ) && ! is_array( $n[1] ) ? $n[1] : null );
			$url   = '';
			$src   = '';
			$pid   = 0;
			$cid   = 0;
			$k     = tg_tree_norm( $label );
			$ch    = isset( $choices[ $key ] ) ? $choices[ $key ] : null;
			if ( $ch ) { // 1. the owner's choice wins, including "no link"
				if ( ! empty( $ch['post'] ) && 'publish' === get_post_status( (int) $ch['post'] ) ) {
					$pid = (int) $ch['post'];
					$url = get_permalink( $pid );
				} elseif ( ! empty( $ch['cat'] ) && ( $t = get_term( (int) $ch['cat'], 'category' ) ) && ! is_wp_error( $t ) ) { // phpcs:ignore
					$cid = (int) $t->term_id;
					$url = get_category_link( $t );
				}
				$src = ! empty( $ch['none'] ) ? 'none' : ( $url ? 'chosen' : 'lost' );
			}
			if ( ! $ch && 'none' === $pin ) { // "none" in the data file: never link (e.g. a same-named category about something else)
				$ch  = array( 'none' => 1 );
				$src = 'none';
			}
			if ( ! $ch && $pin ) { // 2. an explicit ID in the data file
				$id = 0;
				if ( is_string( $pin ) && 0 === strpos( $pin, 'joomla:' ) ) {
					$found = get_posts( array( 'post_type' => 'post', 'meta_key' => '_joomla_id', 'meta_value' => (int) substr( $pin, 7 ), 'numberposts' => 1, 'fields' => 'ids' ) );
					$id    = $found ? (int) $found[0] : 0;
				} else {
					$id = (int) $pin;
				}
				if ( $id && 'publish' === get_post_status( $id ) ) {
					$pid = $id;
					$url = get_permalink( $id );
					$src = 'pin';
				}
			}
			// 3. categories only for the three topics themselves: generic names deeper down («ستارگان», «تورنمنت»)
			// would point at a category about something else
			if ( ! $ch && ! $url && ! $path && isset( $cats[ $k ] ) ) {
				$cid = (int) $cats[ $k ]->term_id;
				$url = get_category_link( $cats[ $k ] );
				$src = 'auto';
			}
			// 4. the one published article with exactly this title
			if ( ! $ch && ! $url && isset( $titles[ $k ] ) && 1 === $titles[ $k ][1] ) {
				$pid = $titles[ $k ][0];
				$url = get_permalink( $pid );
				$src = 'auto';
			}
			$total++;
			if ( $url ) {
				$linked++;
			}
			$node = array( 'l' => $label );
			if ( $url ) {
				$node['u'] = $url;
			}
			if ( $meta ) {
				$node += array( 'key' => $key, 'src' => $src, 'post' => $pid, 'cat' => $cid );
			}
			if ( $kids ) {
				$node['k'] = $kids;
			}
			$out[] = $node;
		}
		return $out;
	};
	$tree = array( 'stamp' => $stamp, 'tree' => $walk( $raw['tree'], array() ) );
	$tree['linked'] = $linked;
	$tree['total']  = $total;
	if ( ! $meta ) {
		set_transient( 'tg_archive_tree', $tree, 12 * HOUR_IN_SECONDS );
	}
	return $tree;
}

foreach ( array( 'save_post_post', 'deleted_post', 'created_category', 'edited_category', 'delete_category' ) as $tg_hook ) {
	add_action( $tg_hook, fn() => delete_transient( 'tg_archive_tree' ) );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'takht/v1',
			'/tree',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$r = rest_ensure_response( tg_archive_tree() );
					$r->header( 'Cache-Control', 'public, max-age=600' );
					return $r;
				},
			)
		);
	}
);

/** The three topics, for the tab bars (labels only; the data loads on demand). */
function tg_archive_tree_topics() {
	$raw = json_decode( (string) file_get_contents( __DIR__ . '/archive-tree.json' ), true ); // phpcs:ignore
	return empty( $raw['tree'] ) ? array() : array_map( fn( $n ) => (string) $n[0], $raw['tree'] );
}

/* ============================================================
   Panel review («پنل ← ساختار سایت ← فهرست تاریخی»): suggestions from inc/archive-tree-suggest.json (made by
   migration/scripts/tree_suggest.py) and the owner's choices (option takht_tree_links). Nothing is linked from a
   suggestion until the owner accepts it here.
   ============================================================ */
function tg_tree_review() {
	$tree = tg_archive_tree( true );
	$sugg = json_decode( (string) @file_get_contents( __DIR__ . '/archive-tree-suggest.json' ), true ); // phpcs:ignore
	$sugg = is_array( $sugg ) ? $sugg : array();
	// Joomla article id → WordPress post, in one query
	$jids = array();
	foreach ( $sugg as $list ) {
		foreach ( $list as $c ) {
			if ( ! empty( $c['joomla'] ) ) {
				$jids[] = (int) $c['joomla'];
			}
		}
	}
	$map = array();
	if ( $jids ) {
		global $wpdb;
		$in   = implode( ',', array_map( 'intval', array_unique( $jids ) ) );
		$rows = $wpdb->get_results( "SELECT m.meta_value AS j, p.ID FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_status = 'publish' AND p.post_type = 'post' WHERE m.meta_key = '_joomla_id' AND m.meta_value IN ($in)" ); // phpcs:ignore
		foreach ( $rows as $r ) {
			$map[ (int) $r->j ] = (int) $r->ID;
		}
	}
	$post_info = fn( $id ) => $id ? array( 'id' => $id, 'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $id ) ) : null;
	$cat_info  = function ( $id ) {
		$t = $id ? get_term( (int) $id, 'category' ) : null;
		return ( $t && ! is_wp_error( $t ) ) ? array( 'id' => (int) $t->term_id, 'name' => $t->name, 'url' => get_category_link( $t ), 'count' => (int) $t->count ) : null;
	};
	$flat = array();
	$walk = function ( $nodes, $depth ) use ( &$walk, &$flat, $sugg, $map, $post_info, $cat_info ) {
		foreach ( $nodes as $n ) {
			$s = array();
			foreach ( $sugg[ $n['key'] ] ?? array() as $c ) {
				$item = array( 'level' => $c['level'], 'why' => $c['why'] );
				if ( ! empty( $c['joomla'] ) && ! empty( $map[ (int) $c['joomla'] ] ) ) {
					$item['post'] = $post_info( $map[ (int) $c['joomla'] ] );
				} elseif ( ! empty( $c['cat'] ) && ( $t = get_category_by_slug( $c['cat'] ) ) ) { // phpcs:ignore
					$item['cat'] = $cat_info( $t->term_id );
				} else {
					continue;
				}
				$s[] = $item;
			}
			$parts  = explode( ' › ', $n['key'] );
			$flat[] = array(
				'key'   => $n['key'],
				'label' => $n['l'],
				'path'  => array_slice( $parts, 0, -1 ),
				'depth' => $depth,
				'kids'  => ! empty( $n['k'] ) ? count( $n['k'] ) : 0,
				'src'   => $n['src'],
				'post'  => $post_info( $n['post'] ),
				'cat'   => $cat_info( $n['cat'] ),
				'sugg'  => $s,
			);
			if ( ! empty( $n['k'] ) ) {
				$walk( $n['k'], $depth + 1 );
			}
		}
	};
	$walk( $tree['tree'], 0 );
	return array( 'nodes' => $flat, 'linked' => $tree['linked'], 'total' => $tree['total'] );
}

function tg_tree_save_choice( $key, $choice ) {
	$all = tg_tree_choices();
	if ( null === $choice ) {
		unset( $all[ $key ] );
	} else {
		$all[ $key ] = $choice;
	}
	update_option( 'takht_tree_links', $all, false );
	delete_transient( 'tg_archive_tree' );
}

add_action(
	'rest_api_init',
	function () {
		$can   = fn() => current_user_can( 'edit_others_posts' );
		$clean = function ( $c ) {
			if ( ! empty( $c['clear'] ) ) {
				return null;
			}
			if ( ! empty( $c['none'] ) ) {
				return array( 'none' => 1 );
			}
			if ( ! empty( $c['post'] ) && 'publish' === get_post_status( (int) $c['post'] ) ) {
				return array( 'post' => (int) $c['post'] );
			}
			if ( ! empty( $c['cat'] ) && term_exists( (int) $c['cat'], 'category' ) ) {
				return array( 'cat' => (int) $c['cat'] );
			}
			return false;
		};
		register_rest_route( 'takht-panel/v1', '/tree-review', array(
			array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => fn() => tg_tree_review() ),
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $r ) use ( $clean ) {
					$items = $r['items'] ? (array) $r['items'] : array( array( 'key' => $r['key'] ) + (array) $r->get_json_params() );
					$keys  = wp_list_pluck( tg_tree_review()['nodes'], 'key' );
					$n     = 0;
					foreach ( $items as $it ) {
						$key = isset( $it['key'] ) ? (string) $it['key'] : '';
						$ch  = $clean( $it );
						if ( ! in_array( $key, $keys, true ) || false === $ch ) {
							continue;
						}
						tg_tree_save_choice( $key, $ch );
						$n++;
					}
					if ( function_exists( 'takht_log' ) && $n ) {
						takht_log( 'tree', 0, $n . ' مورد در «فهرست تاریخی» تعیین شد' );
					}
					return array( 'ok' => true, 'saved' => $n, 'tree' => tg_tree_review() );
				},
			),
		) );
	}
);
