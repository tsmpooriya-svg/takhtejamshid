<?php
/**
 * پنل تخت جمشید — tools (2026-11-17, owner's request).
 *
 * Loaded by takht-panel.php. Adds, for the panel:
 *   1. Broken links: every 404 is logged (address, count, first/last time, referring site's host only; never an IP
 *      address), and the owner can send any of them to an article or address with a 301.
 *   2. Missing photos: scans article images, lists the ones whose file is not on the server, replaces one with an
 *      uploaded photo (only the image address in that article changes).
 *   3. Visitor reports inside the panel (same data and actions as the «گزارش‌های بازدیدکنندگان» page).
 *   4. Content quality lists: no photo, very short text, duplicate titles, drafts.
 *   5. Home showcase: the featured article and hand-picked articles for «تازه‌های آرشیو» (option read by the theme).
 *   6. Search and replace in article text: preview first; replaces only text outside HTML tags; each change is a
 *      normal WordPress update, so a revision of the old text is kept.
 *   7. Statistics: own view counter (per day and article; bots, previews and logged-in editors are not counted; no
 *      IP or cookie), and a log of changes made by site users.
 * Nothing here deletes an article. Rows that are deleted are log rows (old 404 records) or redirect rules.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_TOOLS_DB', '1' );

/* ============================================================
   Tables
   ============================================================ */

function takht_tools_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'takht_' . $name;
}

add_action(
	'init',
	function () {
		if ( TAKHT_TOOLS_DB === get_option( 'takht_tools_db' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . takht_tools_table( 'views' ) . " (
			day date NOT NULL,
			post_id bigint(20) unsigned NOT NULL,
			n int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (day,post_id),
			KEY post_id (post_id)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . takht_tools_table( '404' ) . " (
			hash char(32) NOT NULL,
			path varchar(500) NOT NULL,
			hits int(10) unsigned NOT NULL DEFAULT 0,
			first_seen datetime NOT NULL,
			last_seen datetime NOT NULL,
			referrer varchar(190) NOT NULL DEFAULT '',
			state tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (hash),
			KEY hits (hits)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . takht_tools_table( 'log' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			action varchar(40) NOT NULL,
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			detail varchar(500) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created (created)
		) $c;" );
		update_option( 'takht_tools_db', TAKHT_TOOLS_DB );
	},
	5
);

/* ============================================================
   Activity log
   ============================================================ */

function takht_log( $action, $object_id = 0, $detail = '' ) {
	global $wpdb;
	$wpdb->insert(
		takht_tools_table( 'log' ),
		array(
			'created'   => current_time( 'mysql' ),
			'user_id'   => get_current_user_id(),
			'action'    => substr( $action, 0, 40 ),
			'object_id' => (int) $object_id,
			'detail'    => mb_substr( (string) $detail, 0, 500 ),
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery	do_action( 'takht_log_written', $action, $object_id, $detail ); // 2026-11-29: also into «گزارش رویدادها» (audit.php)
}

add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( $new === $old || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || ! get_current_user_id() || wp_is_post_revision( $post ) ) {
			return;
		}
		if ( 'trash' === $old ) {
			takht_log( 'restore', $post->ID, $post->post_title );
		} elseif ( 'publish' === $new ) {
			takht_log( 'publish', $post->ID, $post->post_title );
		} elseif ( 'private' === $new ) {
			takht_log( 'archive', $post->ID, $post->post_title );
		} elseif ( 'draft' === $new && 'publish' === $old ) {
			takht_log( 'unpublish', $post->ID, $post->post_title );
		} elseif ( 'trash' === $new ) {
			takht_log( 'trash', $post->ID, $post->post_title );
		}
	},
	10,
	3
);

add_action(
	'post_updated',
	function ( $id, $after, $before ) {
		if ( ! in_array( $after->post_type, array( 'post', 'page' ), true ) || ! get_current_user_id() || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		if ( $after->post_title !== $before->post_title || $after->post_content !== $before->post_content ) {
			takht_log( 'edit', $id, $after->post_title );
		}
	},
	10,
	3
);

add_action(
	'set_object_terms',
	function ( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		if ( 'category' !== $taxonomy || ! get_current_user_id() || 'post' !== get_post_type( $object_id ) ) {
			return;
		}
		sort( $tt_ids );
		sort( $old_tt_ids );
		if ( array_map( 'intval', $tt_ids ) === array_map( 'intval', $old_tt_ids ) || ! $old_tt_ids ) {
			return;
		}
		$names = wp_list_pluck( get_the_category( $object_id ), 'name' );
		takht_log( 'category', $object_id, get_the_title( $object_id ) . ' ← ' . implode( '، ', $names ) );
	},
	10,
	6
);

/* ============================================================
   Public side: view counter, custom redirects, 404 log
   ============================================================ */

function takht_is_bot() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore
	if ( '' === $ua ) {
		return true;
	}
	return (bool) preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|whatsapp|telegram|curl|wget|python|httpclient|headless|lighthouse|monitor|uptime/', $ua );
}

add_action(
	'template_redirect',
	function () {
		if ( ! is_singular( 'post' ) || is_preview() || takht_is_bot() || current_user_can( 'edit_posts' ) || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) { // phpcs:ignore
			return;
		}
		$purpose = strtolower( (string) ( $_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? '' ) ); // phpcs:ignore
		if ( false !== strpos( $purpose, 'prefetch' ) ) {
			return;
		}
		global $wpdb;
		$id = get_queried_object_id();
		$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . takht_tools_table( 'views' ) . ' (day, post_id, n) VALUES (%s, %d, 1) ON DUPLICATE KEY UPDATE n = n + 1', current_time( 'Y-m-d' ), $id ) ); // phpcs:ignore
		update_post_meta( $id, '_takht_hits', (int) get_post_meta( $id, '_takht_hits', true ) + 1 );
	},
	20
);

/** "/path/?a=b" in one comparable form: decoded, no trailing slash, without the site's sub-path. */
function takht_norm_path( $uri ) {
	$p     = wp_parse_url( (string) $uri );
	$path  = rawurldecode( isset( $p['path'] ) ? $p['path'] : '/' );
	$home  = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	$path  = '/' . trim( $path, '/' );
	$query = isset( $p['query'] ) ? rawurldecode( $p['query'] ) : '';
	return mb_substr( $path . ( '' !== $query ? '?' . $query : '' ), 0, 500 );
}

function takht_redirect_rules() {
	$r = get_option( 'takht_redirects', array() );
	return is_array( $r ) ? $r : array();
}

function takht_redirect_target( $rule ) {
	if ( ! empty( $rule['post'] ) && 'publish' === get_post_status( (int) $rule['post'] ) ) {
		return get_permalink( (int) $rule['post'] );
	}
	return isset( $rule['url'] ) ? $rule['url'] : '';
}

add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$path  = takht_norm_path( $_SERVER['REQUEST_URI'] ?? '/' ); // phpcs:ignore
		$rules = takht_redirect_rules();
		if ( isset( $rules[ $path ] ) ) {
			$to = takht_redirect_target( $rules[ $path ] );
			if ( $to ) {
				$rules[ $path ]['hits'] = (int) ( $rules[ $path ]['hits'] ?? 0 ) + 1;
				update_option( 'takht_redirects', $rules, false );
				wp_redirect( $to, 301, 'Takht' ); // phpcs:ignore WordPress.Security.SafeRedirect -- the owner set this target.
				exit;
			}
		}
		if ( takht_is_bot() && ! preg_match( '/googlebot|bingbot/i', (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) ) { // phpcs:ignore
			return; // search engines' misses are worth seeing; other bots' scans are noise.
		}
		if ( function_exists( 'takht_is_probe' ) && takht_is_probe( $path ) ) {
			return; // 2026-11-19: vulnerability scans (/administrator, plugin readme.txt, config files …) are not broken links.
		}
		global $wpdb;
		$ref  = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_parse_url( (string) $_SERVER['HTTP_REFERER'], PHP_URL_HOST ) : ''; // phpcs:ignore
		$now  = current_time( 'mysql' );
		$t    = takht_tools_table( '404' );
		$wpdb->query( $wpdb->prepare( "INSERT INTO $t (hash, path, hits, first_seen, last_seen, referrer, state) VALUES (%s, %s, 1, %s, %s, %s, 0) ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen), referrer = IF(VALUES(referrer) = '', referrer, VALUES(referrer))", md5( $path ), $path, $now, $now, mb_substr( $ref, 0, 190 ) ) ); // phpcs:ignore
		if ( 1 === wp_rand( 1, 60 ) ) { // keep the log small: drop the oldest single misses beyond 3000 rows.
			$rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ); // phpcs:ignore
			if ( $rows > 3000 ) {
				$wpdb->query( "DELETE FROM $t WHERE hits = 1 AND state = 0 ORDER BY last_seen ASC LIMIT " . ( $rows - 3000 ) ); // phpcs:ignore
			}
		}
	},
	2
);

/* ============================================================
   Helpers
   ============================================================ */

function takht_tools_row( $id ) {
	return array(
		'id'     => (int) $id,
		'title'  => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'link'   => get_permalink( $id ),
		'status' => get_post_status( $id ),
		'hits'   => (int) get_post_meta( $id, '_takht_hits', true ),
		'date'   => get_post_modified_time( 'c', false, $id ),
	);
}

/** Server path of a site-local image address, or '' for external images. */
function takht_local_image_path( $src ) {
	$src = html_entity_decode( trim( (string) $src ), ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '#^(?:https?:)?//(?:www\.)?([^/]+)(/.*)$#i', $src, $m ) ) {
		$hosts = array( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'takhtejamshidcup.com', 'takhtejamshidcup.net' );
		if ( ! in_array( strtolower( preg_replace( '/^www\./', '', $m[1] ) ), array_map( fn( $h ) => preg_replace( '/^www\./', '', strtolower( $h ) ), $hosts ), true ) ) {
			return '';
		}
		$src = $m[2];
	}
	if ( 0 === strpos( $src, 'data:' ) ) {
		return '';
	}
	$rel = ltrim( rawurldecode( strtok( $src, '?#' ) ), '/' );
	if ( '' === $rel || false !== strpos( $rel, '..' ) ) {
		return '';
	}
	foreach ( array( ABSPATH . $rel, dirname( ABSPATH ) . '/' . $rel ) as $f ) {
		if ( is_file( $f ) ) {
			return $f;
		}
	}
	return ABSPATH . $rel; // local but missing
}

/** Literal replacement in text only — never inside HTML tags or their attributes. */
function takht_replace_text( $html, $find, $replace, &$count = 0 ) {
	$parts = preg_split( '/(<[^>]*>)/u', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$count = 0;
	foreach ( $parts as $i => $part ) {
		if ( '' === $part || '<' === $part[0] ) {
			continue;
		}
		$n = 0;
		$parts[ $i ] = str_replace( $find, $replace, $part, $n );
		$count += $n;
	}
	return implode( '', $parts );
}

/* ============================================================
   REST endpoints for the panel
   ============================================================ */

add_action(
	'rest_api_init',
	function () {
		$can   = function () {
			return current_user_can( TAKHT_PANEL_CAP );
		};
		$route = function ( $path, $methods, $cb, $args = array() ) use ( $can ) {
			register_rest_route( 'takht-panel/v1', $path, array( 'methods' => $methods, 'permission_callback' => $can, 'callback' => $cb, 'args' => $args ) );
		};
		$route( '/stats', 'GET', 'takht_tools_stats' );
		$route( '/links', 'GET', 'takht_tools_links' );
		$route( '/links/redirect', 'POST', 'takht_tools_link_redirect' );
		$route( '/links/state', 'POST', 'takht_tools_link_state' );
		$route( '/links/rule', 'DELETE', 'takht_tools_rule_remove' );
		$route( '/photos', 'GET', 'takht_tools_photos' );
		$route( '/photos/replace', 'POST', 'takht_tools_photo_replace' );
		$route( '/reports', 'GET', 'takht_tools_reports' );
		$route( '/reports/(?P<id>\d+)', 'POST', 'takht_tools_report_do' );
		$route( '/quality', 'GET', 'takht_tools_quality' );
		$route( '/showcase', 'GET', 'takht_tools_showcase_get' );
		$route( '/showcase', 'POST', 'takht_tools_showcase_set' );
		$route( '/showcase/preview', 'POST', 'takht_tools_showcase_preview' );
		$route( '/showcase/restore', 'POST', 'takht_tools_showcase_restore' );
		$route( '/replace/preview', 'POST', 'takht_tools_replace_preview' );
		$route( '/replace/apply', 'POST', 'takht_tools_replace_apply' );
		$route( '/counts', 'GET', 'takht_tools_counts' );
		$route( '/restore/(?P<id>\d+)', 'POST', 'takht_tools_restore' );
	}
);

/** Take an article or page out of the trash with the status it had before (WordPress alone would make it a draft). */
function takht_tools_restore( WP_REST_Request $req ) {
	$id   = absint( $req['id'] );
	$post = get_post( $id );
	if ( ! $post || 'trash' !== $post->post_status || ! current_user_can( 'delete_post', $id ) ) {
		return new WP_Error( 'takht_restore', 'این مورد در زباله‌دان نیست.', array( 'status' => 404 ) );
	}
	$was = get_post_meta( $id, '_wp_trash_meta_status', true );
	$keep = function () use ( $was ) {
		return in_array( $was, array( 'publish', 'draft', 'private', 'pending' ), true ) ? $was : 'draft';
	};
	add_filter( 'wp_untrash_post_status', $keep );
	$r = wp_untrash_post( $id );
	remove_filter( 'wp_untrash_post_status', $keep );
	if ( ! $r ) {
		return new WP_Error( 'takht_restore', 'بازگردانی انجام نشد.', array( 'status' => 500 ) );
	}
	return array( 'ok' => true, 'status' => get_post_status( $id ) );
}

/** Small numbers for the tab badges. */
function takht_tools_counts() {
	global $wpdb;
	$t = takht_tools_table( '404' );
	return array(
		'reports' => post_type_exists( 'takht_report' ) ? takht_tools_report_count( 'pending' ) : 0,
		'orders'  => function_exists( 'takht_shop_new_orders' ) ? takht_shop_new_orders() : 0,
		'links'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE state = 0 AND hits >= 2" ), // phpcs:ignore
		'review'  => takht_tools_waiting(),
		'comments' => (int) wp_count_comments()->moderated,
	);
}

/** Articles still in «آرشیو» (published or draft): the same number as the dashboard's «در انتظار دسته‌بندی». */
function takht_tools_waiting() {
	$archive = get_term_by( 'slug', 'archive', 'category' );
	if ( ! $archive ) {
		return 0;
	}
	$q = new WP_Query( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft' ), 'cat' => $archive->term_id, 'fields' => 'ids', 'posts_per_page' => 1, 'no_found_rows' => false ) );
	return (int) $q->found_posts;
}

/* ---------- stats ---------- */
function takht_tools_stats( WP_REST_Request $req ) {
	global $wpdb;
	$v     = takht_tools_table( 'views' );
	$days  = 30;
	$from  = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . ( $days - 1 ) . ' days' ) );
	$daily = $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(n) AS n FROM $v WHERE day >= %s GROUP BY day ORDER BY day", $from ), ARRAY_A ); // phpcs:ignore
	$map   = array();
	foreach ( $daily as $d ) {
		$map[ $d['day'] ] = (int) $d['n'];
	}
	$series = array();
	for ( $i = 0; $i < $days; $i++ ) {
		$day      = gmdate( 'Y-m-d', strtotime( $from . ' +' . $i . ' days' ) );
		$series[] = array( 'day' => $day, 'n' => $map[ $day ] ?? 0 );
	}
	$sum = function ( $since ) use ( $wpdb, $v ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(n),0) FROM $v WHERE day >= %s", $since ) ); // phpcs:ignore
	};
	$today = current_time( 'Y-m-d' );
	$top   = function ( $since ) use ( $wpdb, $v ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, SUM(n) AS n FROM $v WHERE day >= %s GROUP BY post_id ORDER BY n DESC LIMIT 10", $since ), ARRAY_A ); // phpcs:ignore
		return array_values( array_filter( array_map( function ( $r ) {
			if ( ! get_post( (int) $r['post_id'] ) ) {
				return null;
			}
			return array_merge( takht_tools_row( (int) $r['post_id'] ), array( 'views' => (int) $r['n'] ) );
		}, $rows ) ) );
	};
	$cats = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore
		"SELECT t.term_id, SUM(v.n) AS n FROM $v v
		 JOIN {$wpdb->term_relationships} tr ON tr.object_id = v.post_id
		 JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'category'
		 JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
		 WHERE v.day >= %s GROUP BY t.term_id ORDER BY n DESC LIMIT 8",
		$from
	), ARRAY_A );
	$log  = $wpdb->get_results( 'SELECT * FROM ' . takht_tools_table( 'log' ) . ' ORDER BY id DESC LIMIT 60', ARRAY_A ); // phpcs:ignore
	$since_counting = $wpdb->get_var( "SELECT MIN(day) FROM $v" ); // phpcs:ignore
	return array(
		'series'   => $series,
		'today'    => $sum( $today ),
		'week'     => $sum( gmdate( 'Y-m-d', strtotime( $today . ' -6 days' ) ) ),
		'month'    => $sum( $from ),
		'since'    => $since_counting,
		'top7'     => $top( gmdate( 'Y-m-d', strtotime( $today . ' -6 days' ) ) ),
		'top30'    => $top( $from ),
		'cats'     => array_map( function ( $c ) {
			$t = get_term( (int) $c['term_id'], 'category' );
			return array( 'name' => $t ? $t->name : '—', 'n' => (int) $c['n'], 'link' => $t ? get_category_link( $t ) : '' );
		}, $cats ),
		'log'      => array_map( function ( $l ) {
			$u = get_userdata( (int) $l['user_id'] );
			return array(
				'time'   => mysql2date( 'c', $l['created'], false ),
				'user'   => $u ? $u->display_name : '—',
				'action' => $l['action'],
				'object' => (int) $l['object_id'],
				'detail' => $l['detail'],
			);
		}, $log ),
	);
}

/* ---------- broken links ---------- */
function takht_tools_links( WP_REST_Request $req ) {
	global $wpdb;
	$t     = takht_tools_table( '404' );
	$state = in_array( $req['state'], array( '0', '1', '2' ), true ) ? (int) $req['state'] : 0;
	$junk  = "path REGEXP '(wp-login|xmlrpc|wp-admin|wp-includes|\\\\.env|\\\\.git|phpmyadmin|\\\\.(php|asp|aspx|cgi|sql|zip|bak)$)'";
	$where = 'state = ' . $state . ( '1' === (string) $req['junk'] ? '' : " AND NOT ($junk)" );
	$rows  = $wpdb->get_results( "SELECT hash, path, hits, first_seen, last_seen, referrer, state FROM $t WHERE $where ORDER BY hits DESC, last_seen DESC LIMIT 200", ARRAY_A ); // phpcs:ignore
	$rules = array();
	foreach ( takht_redirect_rules() as $from => $r ) {
		$to      = takht_redirect_target( $r );
		$rules[] = array(
			'from'    => $from,
			'to'      => $to,
			'post'    => (int) ( $r['post'] ?? 0 ),
			'title'   => ! empty( $r['post'] ) ? get_the_title( (int) $r['post'] ) : '',
			'hits'    => (int) ( $r['hits'] ?? 0 ),
			'created' => $r['created'] ?? '',
		);
	}
	return array(
		'rows'   => array_map( function ( $r ) {
			$r['hits']       = (int) $r['hits'];
			$r['state']      = (int) $r['state'];
			$r['last_seen']  = mysql2date( 'c', $r['last_seen'], false );
			$r['first_seen'] = mysql2date( 'c', $r['first_seen'], false );
			return $r;
		}, $rows ),
		'rules'  => $rules,
		'counts' => array_map( 'intval', (array) $wpdb->get_row( "SELECT SUM(state=0) AS open, SUM(state=1) AS ignored, SUM(state=2) AS fixed, COALESCE(SUM(hits),0) AS hits FROM $t", ARRAY_A ) ), // phpcs:ignore
	);
}

function takht_tools_link_redirect( WP_REST_Request $req ) {
	$from = takht_norm_path( (string) $req['from'] );
	$post = absint( $req['post'] );
	$url  = esc_url_raw( trim( (string) $req['url'] ) );
	if ( '/' === $from ) {
		return new WP_Error( 'takht_root', 'صفحهٔ اول را نمی‌شود ریدایرکت کرد.', array( 'status' => 400 ) );
	}
	if ( $post && 'publish' !== get_post_status( $post ) ) {
		return new WP_Error( 'takht_post', 'مقالهٔ مقصد منتشرشده نیست.', array( 'status' => 400 ) );
	}
	if ( ! $post && ! $url ) {
		return new WP_Error( 'takht_target', 'مقصد را انتخاب کنید.', array( 'status' => 400 ) );
	}
	if ( $url && takht_norm_path( $url ) === $from && wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return new WP_Error( 'takht_loop', 'مقصد همان نشانی است.', array( 'status' => 400 ) );
	}
	$rules          = takht_redirect_rules();
	$rules[ $from ] = array( 'post' => $post, 'url' => $post ? '' : $url, 'hits' => 0, 'created' => current_time( 'Y-m-d' ), 'by' => get_current_user_id() );
	update_option( 'takht_redirects', $rules, false );
	global $wpdb;
	$wpdb->update( takht_tools_table( '404' ), array( 'state' => 2 ), array( 'hash' => md5( $from ) ) ); // phpcs:ignore
	takht_log( 'redirect', $post, $from . ' → ' . ( $post ? get_the_title( $post ) : $url ) );
	return array( 'ok' => true, 'from' => $from, 'to' => $post ? get_permalink( $post ) : $url );
}

function takht_tools_link_state( WP_REST_Request $req ) {
	global $wpdb;
	$state = (int) $req['state'];
	if ( ! in_array( $state, array( 0, 1 ), true ) ) {
		return new WP_Error( 'takht_state', 'وضعیت نامعتبر است.', array( 'status' => 400 ) );
	}
	$hashes = array_filter( array_map( fn( $h ) => preg_replace( '/[^a-f0-9]/', '', (string) $h ), (array) $req['hashes'] ) );
	foreach ( $hashes as $h ) {
		$wpdb->update( takht_tools_table( '404' ), array( 'state' => $state ), array( 'hash' => $h ) ); // phpcs:ignore
	}
	return array( 'ok' => true, 'n' => count( $hashes ) );
}

function takht_tools_rule_remove( WP_REST_Request $req ) {
	$from  = (string) $req['from'];
	$rules = takht_redirect_rules();
	if ( ! isset( $rules[ $from ] ) ) {
		return new WP_Error( 'takht_rule', 'این ریدایرکت پیدا نشد.', array( 'status' => 404 ) );
	}
	unset( $rules[ $from ] );
	update_option( 'takht_redirects', $rules, false );
	global $wpdb;
	$wpdb->update( takht_tools_table( '404' ), array( 'state' => 0 ), array( 'hash' => md5( $from ) ) ); // phpcs:ignore
	takht_log( 'redirect-off', 0, $from );
	return array( 'ok' => true );
}

/* ---------- missing photos ---------- */
function takht_tools_photo_scan() {
	global $wpdb;
	$rows  = $wpdb->get_results( "SELECT ID, post_title, post_status, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','draft') ORDER BY post_date DESC" ); // phpcs:ignore
	$out   = array();
	$total = 0;
	$bad   = 0;
	foreach ( $rows as $r ) {
		if ( ! preg_match_all( '/<img\b[^>]*>/i', $r->post_content, $tags ) ) {
			continue;
		}
		$missing = array();
		foreach ( $tags[0] as $tag ) {
			if ( ! preg_match( '/\ssrc\s*=\s*["\']([^"\']+)/i', $tag, $s ) ) {
				continue;
			}
			$file = takht_local_image_path( $s[1] );
			if ( '' === $file ) {
				continue;
			}
			$total++;
			if ( is_file( $file ) ) {
				continue;
			}
			$bad++;
			$alt       = preg_match( '/\salt\s*=\s*["\']([^"\']*)/i', $tag, $a ) ? html_entity_decode( $a[1], ENT_QUOTES, 'UTF-8' ) : '';
			$missing[] = array( 'src' => html_entity_decode( $s[1], ENT_QUOTES, 'UTF-8' ), 'raw' => $s[1], 'alt' => $alt );
		}
		if ( $missing ) {
			$out[] = array(
				'id'     => (int) $r->ID,
				'title'  => $r->post_title,
				'status' => $r->post_status,
				'link'   => get_permalink( $r->ID ),
				'images' => $missing,
			);
		}
	}
	return array( 'posts' => $out, 'images' => $bad, 'checked' => $total, 'scanned' => current_time( 'c' ) );
}

function takht_tools_photos( WP_REST_Request $req ) {
	$cache = get_transient( 'takht_photo_scan' );
	if ( false === $cache || '1' === (string) $req['fresh'] ) {
		$cache = takht_tools_photo_scan();
		set_transient( 'takht_photo_scan', $cache, 6 * HOUR_IN_SECONDS );
	}
	return $cache;
}

function takht_tools_photo_replace( WP_REST_Request $req ) {
	$id    = absint( $req['post'] );
	$raw   = (string) $req['raw'];
	$media = absint( $req['media'] );
	$post  = get_post( $id );
	if ( ! $post || 'post' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
		return new WP_Error( 'takht_post', 'مقاله پیدا نشد.', array( 'status' => 404 ) );
	}
	if ( '' === $raw || false === strpos( $post->post_content, $raw ) ) {
		return new WP_Error( 'takht_src', 'این عکس دیگر در متن مقاله نیست (شاید کسی متن را ویرایش کرده). فهرست را تازه کنید.', array( 'status' => 409 ) );
	}
	$url = $media ? wp_get_attachment_url( $media ) : '';
	if ( ! $url || ! wp_attachment_is_image( $media ) ) {
		return new WP_Error( 'takht_media', 'فایل بارگذاری‌شده عکس نیست.', array( 'status' => 400 ) );
	}
	$path    = (string) wp_parse_url( $url, PHP_URL_PATH ); // site-relative, like the archive's own /images/... addresses
	$content = str_replace( $raw, esc_attr( $path ), $post->post_content );
	$r       = wp_update_post( array( 'ID' => $id, 'post_content' => $content ), true );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	wp_update_post( array( 'ID' => $media, 'post_parent' => $id ) );
	delete_transient( 'takht_photo_scan' );
	takht_log( 'photo', $id, $post->post_title . ': ' . $raw . ' → ' . $path );
	return array( 'ok' => true, 'url' => $path );
}

/* ---------- visitor reports ---------- */
function takht_tools_reports( WP_REST_Request $req ) {
	if ( ! post_type_exists( 'takht_report' ) ) {
		return array( 'rows' => array(), 'counts' => array(), 'missing' => true );
	}
	$status = in_array( $req['status'], array( 'pending', 'private', 'trash' ), true ) ? $req['status'] : 'pending';
	$page   = max( 1, absint( $req['page'] ) );
	// purchase requests («order») have their own list: «پنل ← فروشگاه ← سفارش‌ها» (takht-panel/shop.php)
	$q      = new WP_Query( array( 'post_type' => 'takht_report', 'post_status' => $status, 'posts_per_page' => 20, 'paged' => $page, 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => takht_tools_not_orders() ) );
	$kinds  = function_exists( 'takht_reports_kinds' ) ? takht_reports_kinds() : array();
	$counts = (object) array( 'pending' => takht_tools_report_count( 'pending' ), 'private' => takht_tools_report_count( 'private' ), 'trash' => takht_tools_report_count( 'trash' ) );
	return array(
		'rows'   => array_map( function ( $r ) use ( $kinds ) {
			$a    = get_post( $r->post_parent );
			$kind = (string) get_post_meta( $r->ID, '_tr_kind', true );
			return array(
				'id'      => $r->ID,
				'date'    => get_post_time( 'c', false, $r ),
				'kind'    => $kind,
				'kindL'   => $kinds[ $kind ] ?? $kind,
				'message' => $r->post_content,
				'image'   => (string) get_post_meta( $r->ID, '_tr_image', true ),
				'name'    => (string) get_post_meta( $r->ID, '_tr_name', true ),
				'contact' => (string) get_post_meta( $r->ID, '_tr_contact', true ),
				'article' => $a ? array( 'id' => $a->ID, 'title' => $a->post_title, 'link' => get_permalink( $a ) ) : null,
				// the visitor's own photo, waiting for approval (takht-reports.php)
				'file'    => '' !== (string) get_post_meta( $r->ID, '_tr_file', true ) ? add_query_arg( array( 'action' => 'takht_report_photo', 'id' => $r->ID, '_wpnonce' => wp_create_nonce( 'takht_report_photo_' . $r->ID ) ), admin_url( 'admin-post.php' ) ) : '',
				'placed'  => (int) get_post_meta( $r->ID, '_tr_placed', true ),
				'inText'  => $a && '' !== (string) get_post_meta( $r->ID, '_tr_image', true ) && false !== strpos( $a->post_content, (string) get_post_meta( $r->ID, '_tr_image', true ) ),
			);
		}, $q->posts ),
		'pages'  => (int) $q->max_num_pages,
		'counts' => array( 'pending' => (int) $counts->pending, 'private' => (int) $counts->private, 'trash' => (int) $counts->trash ),
	);
}

/**
 * The owner approves a visitor's photo (2026-11-27): it goes into the media library (attached to the article) and, when
 * the report named a missing photo that is still in the text, takes its place there — the same change «عکس‌های گم‌شده»
 * makes by hand (WordPress keeps the previous text as a revision). Otherwise it only joins the library, for the owner to
 * place. The report is marked handled.
 */
function takht_tools_report_place( $r ) {
	$name = basename( (string) get_post_meta( $r->ID, '_tr_file', true ) );
	$path = function_exists( 'takht_reports_photo_dir' ) ? takht_reports_photo_dir() . '/' . $name : '';
	$post = get_post( $r->post_parent );
	if ( '' === $name || ! is_file( $path ) ) {
		return new WP_Error( 'takht_file', 'عکس این گزارش پیدا نشد.', array( 'status' => 404 ) );
	}
	if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
		return new WP_Error( 'takht_post', 'مقالهٔ این گزارش پیدا نشد.', array( 'status' => 404 ) );
	}
	if ( (int) get_post_meta( $r->ID, '_tr_placed', true ) ) {
		return new WP_Error( 'takht_done', 'این عکس پیش‌تر گذاشته شده است.', array( 'status' => 409 ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $name );
	copy( $path, $tmp );
	$who = (string) get_post_meta( $r->ID, '_tr_name', true );
	$att = media_handle_sideload( array( 'name' => 'visitor-' . $post->ID . '-' . $r->ID . '.jpg', 'tmp_name' => $tmp ), $post->ID, $post->post_title . ( '' !== $who ? ' — عکس از ' . $who : '' ) );
	if ( is_wp_error( $att ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return $att;
	}
	$raw    = (string) get_post_meta( $r->ID, '_tr_image', true );
	$placed = false;
	if ( '' !== $raw && false !== strpos( $post->post_content, $raw ) ) {
		$url = (string) wp_parse_url( wp_get_attachment_url( $att ), PHP_URL_PATH );
		$res = wp_update_post( array( 'ID' => $post->ID, 'post_content' => str_replace( $raw, esc_attr( $url ), $post->post_content ) ), true );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$placed = true;
		delete_transient( 'takht_photo_scan' );
	}
	update_post_meta( $r->ID, '_tr_placed', (int) $att );
	wp_update_post( array( 'ID' => $r->ID, 'post_status' => 'private' ) );
	takht_log( 'photo', $post->ID, $post->post_title . ': عکس بازدیدکننده ' . ( $placed ? '(' . $raw . ' → جای عکس گم‌شده)' : '(به کتابخانهٔ رسانه)' ) );
	return array( 'ok' => true, 'placed' => $placed, 'media' => (int) $att, 'edit' => get_edit_post_link( $att, 'raw' ) );
}

/** Reader reports only (purchase requests are listed in the shop section). */
function takht_tools_not_orders() {
	return array( 'relation' => 'OR', array( 'key' => '_tr_kind', 'value' => 'order', 'compare' => '!=' ), array( 'key' => '_tr_kind', 'compare' => 'NOT EXISTS' ) );
}
function takht_tools_report_count( $status ) {
	$q = new WP_Query( array( 'post_type' => 'takht_report', 'post_status' => $status, 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => takht_tools_not_orders() ) );
	return (int) $q->found_posts;
}

function takht_tools_report_do( WP_REST_Request $req ) {
	$id = absint( $req['id'] );
	$do = sanitize_key( (string) $req['do'] );
	$r  = get_post( $id );
	if ( ! $r || 'takht_report' !== $r->post_type ) {
		return new WP_Error( 'takht_report', 'گزارش پیدا نشد.', array( 'status' => 404 ) );
	}
	if ( 'done' === $do ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'private' ) );
	} elseif ( 'reopen' === $do ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
	} elseif ( 'trash' === $do ) {
		wp_trash_post( $id );
	} elseif ( 'restore' === $do ) {
		wp_untrash_post( $id );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
	} elseif ( 'place' === $do ) {
		return takht_tools_report_place( $r );
	} else {
		return new WP_Error( 'takht_do', 'کار نامعتبر است.', array( 'status' => 400 ) );
	}
	takht_log( 'report-' . $do, $r->post_parent, $r->post_title );
	return array( 'ok' => true );
}

/* ---------- content quality ---------- */
function takht_tools_quality( WP_REST_Request $req ) {
	$cache = get_transient( 'takht_quality' );
	if ( false !== $cache && '1' !== (string) $req['fresh'] ) {
		return $cache;
	}
	global $wpdb;
	$rows    = $wpdb->get_results( "SELECT ID, post_title, post_status, post_content, post_modified FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','draft') ORDER BY post_date DESC" ); // phpcs:ignore
	$noimg   = array();
	$short   = array();
	$drafts  = array();
	$titles  = array();
	foreach ( $rows as $r ) {
		$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $r->post_content ), ENT_QUOTES, 'UTF-8' ) ) );
		$len  = mb_strlen( str_replace( "\xc2\xa0", ' ', $text ) );
		$row  = array( 'id' => (int) $r->ID, 'title' => $r->post_title, 'status' => $r->post_status, 'len' => $len, 'link' => get_permalink( $r->ID ), 'date' => mysql2date( 'c', $r->post_modified, false ) );
		if ( 'draft' === $r->post_status ) {
			$drafts[] = $row;
		}
		if ( $len < 400 ) {
			$short[] = $row;
		}
		$has = function_exists( 'tg_image' ) ? (bool) tg_image( (int) $r->ID ) : (bool) preg_match( '/<img\b/i', $r->post_content );
		if ( ! $has && 'publish' === $r->post_status ) {
			$noimg[] = $row;
		}
		$key              = preg_replace( '/[\s\x{200C}\-–—:،.»«"\'()]+/u', '', mb_strtolower( $r->post_title ) );
		$titles[ $key ][] = $row;
	}
	usort( $short, fn( $a, $b ) => $a['len'] <=> $b['len'] );
	$dups = array_values( array_filter( $titles, fn( $g ) => count( $g ) > 1 ) );
	$out  = array(
		'noimg'   => array_slice( $noimg, 0, 300 ),
		'short'   => array_slice( $short, 0, 300 ),
		'dups'    => array_slice( $dups, 0, 150 ),
		'drafts'  => $drafts,
		'counts'  => array( 'noimg' => count( $noimg ), 'short' => count( $short ), 'dups' => count( $dups ), 'drafts' => count( $drafts ), 'all' => count( $rows ) ),
		'scanned' => current_time( 'c' ),
	);
	set_transient( 'takht_quality', $out, HOUR_IN_SECONDS );
	return $out;
}

/* ---------- home showcase (rebuilt 2026-12-01, owner: «کل صفحه باگه و خیلی کم آپشنه»): number of cards, how empty places
   fill, featured expiry, «تازه‌ترین مطلب» newest / pinned / off, home sections on/off, last 10 versions. The theme reads the
   option through tg_showcase_opts() / tg_home_latest() / tg_fresh_post(). ---------- */
function takht_showcase() {
	if ( function_exists( 'tg_showcase_opts' ) ) {
		return tg_showcase_opts();
	}
	$s = get_option( 'takht_showcase', array() );
	$s = is_array( $s ) ? $s : array();
	return array_merge(
		$s,
		array(
			'featured' => (int) ( $s['featured'] ?? 0 ),
			'picks'    => array_values( array_filter( array_map( 'intval', (array) ( $s['picks'] ?? array() ) ) ) ),
			'count'    => 9,
		)
	);
}

function takht_sc_ok( $id ) {
	return $id && 'post' === get_post_type( $id ) && 'publish' === get_post_status( $id );
}

/** A row for the panel: title, link, views, photo (small copy), category, publish date, and where it came from. */
function takht_sc_row( $id, $src = '' ) {
	$r    = takht_tools_row( $id );
	$img  = function_exists( 'tg_image' ) ? tg_image( $id ) : '';
	$cats = get_the_category( $id );
	$r['thumb'] = $img && function_exists( 'tg_img' ) ? tg_img( $img, 240 ) : $img;
	$r['cat']   = $cats ? html_entity_decode( $cats[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
	$r['pub']   = get_post_time( 'c', true, $id );
	if ( $src ) {
		$r['src'] = $src;
	}
	return $r;
}

/** What the home page shows with these settings: «تازه‌ترین مطلب» + the «تازه‌های آرشیو» cards (same rules as front-page.php). */
function takht_sc_resolve( $draft = null ) {
	if ( null !== $draft ) {
		$f = fn() => $draft;
		add_filter( 'pre_option_takht_showcase', $f );
	}
	$o     = takht_showcase();
	$fresh = function_exists( 'tg_fresh_post' ) ? tg_fresh_post() : null;
	$rows  = array();
	if ( function_exists( 'tg_home_latest' ) ) {
		$src = tg_home_latest( $o['count'] + 1, true );
		if ( $fresh ) {
			unset( $src[ $fresh->ID ] );
		}
		foreach ( array_slice( $src, 0, $o['count'], true ) as $id => $s ) {
			$rows[] = takht_sc_row( $id, $s );
		}
	}
	if ( null !== $draft ) {
		remove_filter( 'pre_option_takht_showcase', $f );
	}
	return array( 'preview' => $rows, 'freshNow' => $fresh ? takht_sc_row( $fresh->ID ) : null );
}

/** Settings sent by the panel, checked, on top of the saved ones (keys not sent stay as they are). */
function takht_sc_clean( $in, $base ) {
	$o = is_array( $base ) ? $base : array();
	if ( array_key_exists( 'count', $in ) ) {
		$o['count'] = in_array( (int) $in['count'], array( 5, 9, 13 ), true ) ? (int) $in['count'] : 9;
	}
	$count = in_array( (int) ( $o['count'] ?? 9 ), array( 5, 9, 13 ), true ) ? (int) $o['count'] : 9;
	if ( array_key_exists( 'featured', $in ) ) {
		$f             = absint( $in['featured'] );
		$o['featured'] = takht_sc_ok( $f ) ? $f : 0;
	}
	if ( array_key_exists( 'featured_until', $in ) ) {
		$t                   = (int) $in['featured_until'];
		$o['featured_until'] = $t > time() ? $t : 0;
	}
	if ( empty( $o['featured'] ) ) {
		$o['featured_until'] = 0;
	}
	if ( array_key_exists( 'picks', $in ) || array_key_exists( 'count', $in ) || array_key_exists( 'featured', $in ) ) {
		$picks      = array_key_exists( 'picks', $in ) ? (array) $in['picks'] : (array) ( $o['picks'] ?? array() );
		$picks      = array_values( array_unique( array_filter( array_map( 'absint', $picks ), 'takht_sc_ok' ) ) );
		$o['picks'] = array_slice( array_values( array_diff( $picks, array( (int) ( $o['featured'] ?? 0 ) ) ) ), 0, max( 12, $count - 1 ) );
	}
	if ( array_key_exists( 'fill', $in ) ) {
		$o['fill'] = in_array( $in['fill'], array( 'newest', 'popular', 'random', 'cat' ), true ) ? $in['fill'] : 'newest';
	}
	if ( array_key_exists( 'fill_cat', $in ) ) {
		$c             = absint( $in['fill_cat'] );
		$o['fill_cat'] = $c && term_exists( $c, 'category' ) ? $c : 0;
	}
	if ( 'cat' === ( $o['fill'] ?? '' ) && empty( $o['fill_cat'] ) ) {
		$o['fill'] = 'newest';
	}
	if ( array_key_exists( 'photo_only', $in ) ) {
		$o['photo_only'] = (bool) $in['photo_only'];
	}
	if ( array_key_exists( 'exclude_cats', $in ) ) {
		$o['exclude_cats'] = array_values( array_filter( array_map( 'absint', (array) $in['exclude_cats'] ), fn( $c ) => $c && term_exists( $c, 'category' ) ) );
	}
	if ( array_key_exists( 'fresh_mode', $in ) ) {
		$o['fresh_mode'] = in_array( $in['fresh_mode'], array( 'newest', 'pin', 'off' ), true ) ? $in['fresh_mode'] : 'newest';
	}
	if ( array_key_exists( 'fresh_pin', $in ) ) {
		$f              = absint( $in['fresh_pin'] );
		$o['fresh_pin'] = takht_sc_ok( $f ) ? $f : 0;
	}
	if ( 'pin' === ( $o['fresh_mode'] ?? '' ) && empty( $o['fresh_pin'] ) ) {
		$o['fresh_mode'] = 'newest';
	}
	if ( array_key_exists( 'hide', $in ) ) {
		$keys      = function_exists( 'tg_home_sections' ) ? array_keys( tg_home_sections() ) : array();
		$o['hide'] = array_values( array_intersect( array_map( 'sanitize_key', (array) $in['hide'] ), $keys ) );
	}
	return $o;
}

/** One line about a saved version, for the history list. */
function takht_sc_summary( $o ) {
	$o     = is_array( $o ) ? $o : array();
	$bits  = array();
	$fills = array( 'newest' => 'پر کردن با تازه‌ترین‌ها', 'popular' => 'پر کردن با پربازدیدها', 'random' => 'پر کردن تصادفی', 'cat' => 'پر کردن از یک دسته' );
	$bits[] = ! empty( $o['featured'] ) ? 'ویژه: «' . html_entity_decode( get_the_title( (int) $o['featured'] ), ENT_QUOTES, 'UTF-8' ) . '»' : 'بدون مقالهٔ ویژه';
	$bits[] = count( (array) ( $o['picks'] ?? array() ) ) . ' برگزیده';
	$bits[] = (int) ( $o['count'] ?? 9 ) . ' کارت';
	$bits[] = $fills[ $o['fill'] ?? 'newest' ] ?? '';
	if ( ! empty( $o['hide'] ) ) {
		$bits[] = count( (array) $o['hide'] ) . ' بخش خاموش';
	}
	return implode( '، ', array_filter( $bits ) );
}

function takht_tools_showcase_get() {
	$o   = takht_showcase();
	$res = takht_sc_resolve();
	global $wpdb;
	$in   = array_merge( array( (int) $o['featured'] ), $o['picks'] );
	$rows = fn( $ids ) => array_values( array_map( 'takht_sc_row', array_slice( array_values( array_filter( array_map( 'intval', (array) $ids ), 'takht_sc_ok' ) ), 0, 10 ) ) );
	$t    = $wpdb->prefix . 'takht_views';
	$pop  = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$t} WHERE day >= %s GROUP BY post_id ORDER BY SUM(n) DESC LIMIT 20", gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	$cats = array();
	foreach ( get_categories( array( 'hide_empty' => true ) ) as $c ) {
		$cats[] = array( 'id' => (int) $c->term_id, 'name' => html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' ), 'n' => (int) $c->count, 'parent' => (int) $c->parent );
	}
	$secs = array();
	foreach ( ( function_exists( 'tg_home_sections' ) ? tg_home_sections() : array() ) as $k => $label ) {
		$secs[] = array( 'id' => $k, 'label' => $label );
	}
	$hist = array();
	foreach ( (array) get_option( 'takht_showcase_hist', array() ) as $h ) {
		$u      = get_userdata( (int) ( $h['by'] ?? 0 ) );
		$hist[] = array( 'at' => (int) $h['at'], 'by' => $u ? $u->display_name : '', 'text' => takht_sc_summary( $h['o'] ?? array() ) );
	}
	return array(
		'opts'     => array(
			'count'          => (int) $o['count'],
			'fill'           => $o['fill'] ?? 'newest',
			'fill_cat'       => (int) ( $o['fill_cat'] ?? 0 ),
			'photo_only'     => ! empty( $o['photo_only'] ),
			'exclude_cats'   => array_values( array_map( 'intval', (array) ( $o['exclude_cats'] ?? array() ) ) ),
			'fresh_mode'     => $o['fresh_mode'] ?? 'newest',
			'hide'           => array_values( (array) ( $o['hide'] ?? array() ) ),
			'featured_until' => (int) ( $o['featured_until'] ?? 0 ),
		),
		'featured' => takht_sc_ok( $o['featured'] ) ? takht_sc_row( $o['featured'] ) : null,
		'picks'    => array_values( array_map( 'takht_sc_row', array_filter( $o['picks'], 'takht_sc_ok' ) ) ),
		'freshPin' => takht_sc_ok( (int) ( $o['fresh_pin'] ?? 0 ) ) ? takht_sc_row( (int) $o['fresh_pin'] ) : null,
		'freshNow' => $res['freshNow'],
		'preview'  => $res['preview'],
		'suggest'  => array(
			'popular' => $rows( array_diff( array_map( 'intval', (array) $pop ), $in ) ),
			'alltime' => $rows( array_diff( get_posts( array( 'numberposts' => 20, 'fields' => 'ids', 'meta_key' => '_takht_hits', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'ignore_sticky_posts' => true ) ), $in ) ),
			'newest'  => $rows( array_diff( get_posts( array( 'numberposts' => 20, 'fields' => 'ids', 'ignore_sticky_posts' => true ) ), $in ) ),
		),
		'sticky'   => count( array_filter( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ), 'takht_sc_ok' ) ),
		'cats'     => $cats,
		'sections' => $secs,
		'hist'     => $hist,
	);
}

/** Preview of unsaved settings (nothing is stored). */
function takht_tools_showcase_preview( WP_REST_Request $req ) {
	$draft = takht_sc_clean( (array) $req->get_json_params(), get_option( 'takht_showcase', array() ) );
	return takht_sc_resolve( $draft );
}

function takht_sc_store( $new, $what ) {
	$old = get_option( 'takht_showcase', array() );
	if ( $old !== $new ) {
		$hist = (array) get_option( 'takht_showcase_hist', array() );
		array_unshift( $hist, array( 'at' => time(), 'by' => get_current_user_id(), 'o' => is_array( $old ) ? $old : array() ) );
		update_option( 'takht_showcase_hist', array_slice( $hist, 0, 10 ), false );
		update_option( 'takht_showcase', $new, false );
		delete_transient( 'tg_sc_pop30' );
		takht_log( 'showcase', (int) ( $new['featured'] ?? 0 ), $what );
	}
	return takht_tools_showcase_get();
}

function takht_tools_showcase_set( WP_REST_Request $req ) {
	$in  = (array) $req->get_json_params();
	if ( ! $in ) {
		$in = $req->get_params();
	}
	$new = takht_sc_clean( $in, get_option( 'takht_showcase', array() ) );
	return takht_sc_store( $new, takht_sc_summary( $new ) );
}

/** Bring back one of the saved versions (the current one goes into the history, so this can be undone too). */
function takht_tools_showcase_restore( WP_REST_Request $req ) {
	foreach ( (array) get_option( 'takht_showcase_hist', array() ) as $h ) {
		if ( (int) $h['at'] === (int) $req['at'] ) {
			return takht_sc_store( (array) ( $h['o'] ?? array() ), 'نسخهٔ قبلی برگشت: ' . takht_sc_summary( $h['o'] ?? array() ) );
		}
	}
	return new WP_Error( 'takht_sc', 'این نسخه پیدا نشد.', array( 'status' => 404 ) );
}

/* ---------- search & replace ---------- */
function takht_tools_replace_scope( WP_REST_Request $req ) {
	$find = (string) $req['find'];
	if ( mb_strlen( trim( $find ) ) < 2 ) {
		return new WP_Error( 'takht_find', 'عبارت جست‌وجو دست‌کم دو حرف باشد.', array( 'status' => 400 ) );
	}
	return array(
		'find'    => $find,
		'replace' => (string) $req['replace'],
		'field'   => in_array( $req['field'], array( 'content', 'title', 'both' ), true ) ? $req['field'] : 'content',
		'cat'     => absint( $req['cat'] ),
	);
}

function takht_tools_replace_one( $post, $s ) {
	$c = 0;
	$t = 0;
	$content = $post->post_content;
	$title   = $post->post_title;
	if ( 'title' !== $s['field'] ) {
		$content = takht_replace_text( $content, $s['find'], $s['replace'], $c );
	}
	if ( 'content' !== $s['field'] ) {
		$title = str_replace( $s['find'], $s['replace'], $title, $t );
	}
	return array( $content, $title, $c + $t );
}

function takht_tools_snippet( $html, $find, $replace ) {
	$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	$pos  = mb_strpos( $text, $find );
	if ( false === $pos ) {
		return null;
	}
	$start = max( 0, $pos - 60 );
	return array(
		'pre'  => ( $start ? '…' : '' ) . mb_substr( $text, $start, $pos - $start ),
		'old'  => $find,
		'new'  => $replace,
		'post' => mb_substr( $text, $pos + mb_strlen( $find ), 60 ) . '…',
	);
}

function takht_tools_replace_preview( WP_REST_Request $req ) {
	$s = takht_tools_replace_scope( $req );
	if ( is_wp_error( $s ) ) {
		return $s;
	}
	global $wpdb;
	$like  = '%' . $wpdb->esc_like( $s['find'] ) . '%';
	$where = 'title' === $s['field'] ? 'post_title LIKE %s' : ( 'content' === $s['field'] ? 'post_content LIKE %s' : '(post_title LIKE %s OR post_content LIKE %s)' );
	$args  = 'both' === $s['field'] ? array( $like, $like ) : array( $like );
	$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','draft') AND $where ORDER BY post_date DESC LIMIT 500", $args ) ); // phpcs:ignore
	$out   = array();
	$total = 0;
	foreach ( $ids as $id ) {
		if ( $s['cat'] && ! has_category( $s['cat'], (int) $id ) ) {
			continue;
		}
		$p = get_post( (int) $id );
		list( , , $n ) = takht_tools_replace_one( $p, $s );
		if ( ! $n ) {
			continue; // matched only inside HTML: not touched.
		}
		$total += $n;
		$snip   = 'title' === $s['field'] ? null : takht_tools_snippet( $p->post_content, $s['find'], $s['replace'] );
		$out[]  = array( 'id' => $p->ID, 'title' => $p->post_title, 'status' => $p->post_status, 'link' => get_permalink( $p ), 'n' => $n, 'snip' => $snip,
			'newTitle' => 'content' !== $s['field'] ? str_replace( $s['find'], $s['replace'], $p->post_title ) : '' );
	}
	return array( 'rows' => $out, 'posts' => count( $out ), 'total' => $total, 'capped' => count( $ids ) >= 500 );
}

function takht_tools_replace_apply( WP_REST_Request $req ) {
	$s = takht_tools_replace_scope( $req );
	if ( is_wp_error( $s ) ) {
		return $s;
	}
	$ids     = array_slice( array_map( 'absint', (array) $req['ids'] ), 0, 500 );
	$changed = 0;
	$total   = 0;
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p || 'post' !== $p->post_type || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		list( $content, $title, $n ) = takht_tools_replace_one( $p, $s );
		if ( ! $n ) {
			continue;
		}
		$r = wp_update_post( array( 'ID' => $id, 'post_content' => $content, 'post_title' => $title ), true );
		if ( ! is_wp_error( $r ) ) {
			$changed++;
			$total += $n;
		}
	}
	delete_transient( 'takht_quality' );
	takht_log( 'replace', 0, '«' . $s['find'] . '» → «' . $s['replace'] . '» در ' . $changed . ' مقاله (' . $total . ' مورد)' );
	return array( 'ok' => true, 'posts' => $changed, 'total' => $total );
}

// 2026-11-19, once: scan rows already in the log move to «نادیده» (state 1). Nothing is deleted; they stay visible there.
add_action(
	'admin_init',
	function () {
		if ( '1' === get_option( 'takht_probe_sweep2' ) || ! function_exists( 'takht_is_probe' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $wpdb;
		$t    = takht_tools_table( '404' );
		$rows = $wpdb->get_results( "SELECT hash, path FROM $t WHERE state = 0", ARRAY_A ); // phpcs:ignore
		$n    = 0;
		foreach ( (array) $rows as $r ) {
			if ( takht_is_probe( $r['path'] ) ) {
				$wpdb->update( $t, array( 'state' => 1 ), array( 'hash' => $r['hash'] ) ); // phpcs:ignore
				$n++;
			}
		}
		update_option( 'takht_probe_sweep2', '1', false );
		if ( function_exists( 'takht_log' ) && $n ) {
			takht_log( 'redirect-off', 0, $n . ' نشانیِ ربات‌های اسکن به «نادیده» رفت' );
		}
	}
);
