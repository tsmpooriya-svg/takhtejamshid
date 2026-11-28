<?php
/**
 * Notifications for the site's staff (2026-11-28, owner: «سیستم نوتیفیکیشن … نظر جدید، سفارش جدید یا هر چیزی که باید
 * به ادمین گفته شود»).
 *
 * Events write one row each into `{prefix}takht_notes`: new order, payment receipt sent, order cancelled by the buyer,
 * new comment waiting for approval, new member, visitor report. A bell in WordPress's top bar (wp-admin and the public
 * site, for users with TAKHT_PANEL_CAP) shows the unread count and opens the list (notes.js / notes.css), after the
 * 21st.dev «Notification Center» (infiniterraetincelle, id 47830, code retrieved 2026-11-28): All / Unread tabs with a
 * sliding pill, groups by day, read/unread toggle, dismiss with Undo, mark all read, animated counter, empty state.
 * The page asks for new rows every 45 s while it is visible; optional browser notifications (per browser).
 *
 * Read state is per user (user meta `takht_notes_state`: all read up to id `upto`, plus single `read` / `gone` ids),
 * so each admin has their own unread count. Rows older than 60 days are removed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_NOTES_DB', '1' );

function takht_notes_table() {
	global $wpdb;
	return $wpdb->prefix . 'takht_notes';
}

add_action(
	'init',
	function () {
		if ( get_option( 'takht_notes_db' ) === TAKHT_NOTES_DB ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . takht_notes_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL,
			kind varchar(20) NOT NULL,
			ref bigint(20) unsigned NOT NULL DEFAULT 0,
			title varchar(200) NOT NULL DEFAULT '',
			body varchar(300) NOT NULL DEFAULT '',
			url varchar(300) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created (created)
		) " . $wpdb->get_charset_collate() . ';' );
		update_option( 'takht_notes_db', TAKHT_NOTES_DB );
	},
	6
);

/** Add one notification. $url = a panel hash like '#orders' or a full address. */
function takht_note( $kind, $ref, $title, $body = '', $url = '' ) {
	global $wpdb;
	if ( get_option( 'takht_notes_db' ) !== TAKHT_NOTES_DB ) {
		return 0;
	}
	$wpdb->insert(
		takht_notes_table(),
		array(
			'created' => current_time( 'mysql', true ),
			'kind'    => substr( $kind, 0, 20 ),
			'ref'     => (int) $ref,
			'title'   => mb_substr( wp_strip_all_tags( (string) $title ), 0, 200 ),
			'body'    => mb_substr( wp_strip_all_tags( (string) $body ), 0, 300 ),
			'url'     => substr( (string) $url, 0, 300 ),
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( 1 === wp_rand( 1, 40 ) ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . takht_notes_table() . ' WHERE created < %s', gmdate( 'Y-m-d H:i:s', time() - 60 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}
	return (int) $wpdb->insert_id;
}

/* ---------- the events ---------- */

function takht_notes_order_label( $id ) {
	$t = preg_replace( '/^[^:]+:\s*/u', '', (string) get_the_title( $id ) );
	return '' !== $t ? $t : 'سفارش ' . $id;
}

add_action(
	'takht_order_received',
	function ( $id ) {
		$name = (string) get_post_meta( $id, '_tr_name', true );
		takht_note( 'order', $id, 'سفارش تازه: ' . takht_notes_order_label( $id ), trim( $name . ( $name ? '، ' : '' ) . get_post_meta( $id, '_tr_contact', true ) ), '#orders' );
	},
	20
);

add_action(
	'takht_pay_reported',
	function ( $id ) {
		takht_note( 'pay', $id, 'رسید واریز رسید: ' . takht_notes_order_label( $id ), 'خریدار عکس رسید کارت‌به‌کارت را فرستاد. واریز را بررسی و تأیید کنید.', '#orders?state=reported' );
	},
	20
);

add_action(
	'takht_order_cancelled',
	function ( $id, $why = '' ) {
		takht_note( 'cancel', $id, 'سفارش لغو شد: ' . takht_notes_order_label( $id ), $why ? 'دلیل خریدار: ' . $why : 'خریدار از «حساب من» سفارش را لغو کرد.', '#orders?state=cancelled' );
	},
	20,
	2
);

// a comment waiting for approval (members' comments are always held)
add_action(
	'wp_insert_comment',
	function ( $cid, $c ) {
		if ( '0' !== (string) $c->comment_approved || ( $c->comment_type && 'comment' !== $c->comment_type ) || user_can( (int) $c->user_id, TAKHT_PANEL_CAP ) ) {
			return;
		}
		takht_note( 'comment', $cid, 'نظر تازه زیر «' . get_the_title( (int) $c->comment_post_ID ) . '»', ( $c->comment_author ? $c->comment_author . ': ' : '' ) . wp_trim_words( $c->comment_content, 22, '…' ), '#comments' );
	},
	20,
	2
);

// a new member (visitor account)
add_action(
	'user_register',
	function ( $uid ) {
		$u = get_userdata( $uid );
		if ( ! $u || user_can( $u, 'edit_posts' ) ) {
			return;
		}
		takht_note( 'member', $uid, 'عضو تازه: ' . $u->display_name, $u->user_email ? $u->user_email : '', '#members' );
	},
	30
);

// a visitor report (mistake, missing photo, …); orders have their own event above
add_action(
	'wp_after_insert_post',
	function ( $id, $post, $update ) {
		if ( $update || 'takht_report' !== $post->post_type ) {
			return;
		}
		$kind = (string) get_post_meta( $id, '_tr_kind', true );
		if ( 'order' === $kind || '' === $kind ) {
			return;
		}
		takht_note( 'report', $id, $post->post_title, wp_trim_words( $post->post_content, 22, '…' ), '#reports' );
	},
	20,
	3
);

/* ---------- read state per user ---------- */

function takht_notes_state( $uid = 0 ) {
	$s = get_user_meta( $uid ? $uid : get_current_user_id(), 'takht_notes_state', true );
	$s = is_array( $s ) ? $s : array();
	return array(
		'upto' => (int) ( $s['upto'] ?? 0 ),
		'read' => array_map( 'intval', (array) ( $s['read'] ?? array() ) ),
		'gone' => array_map( 'intval', (array) ( $s['gone'] ?? array() ) ),
		'done' => array_map( 'intval', (array) ( $s['done'] ?? array() ) ), // 2026-11-28: «انجام شد» = dealt with, apart from «خوانده شد»
	);
}

function takht_notes_save_state( $s ) {
	$s['read'] = array_slice( array_values( array_unique( $s['read'] ) ), -300 );
	$s['gone'] = array_slice( array_values( array_unique( $s['gone'] ) ), -300 );
	$s['done'] = array_slice( array_values( array_unique( $s['done'] ) ), -300 );
	update_user_meta( get_current_user_id(), 'takht_notes_state', $s );
}

function takht_notes_list( $after = 0, $limit = 60 ) {
	global $wpdb;
	if ( get_option( 'takht_notes_db' ) !== TAKHT_NOTES_DB ) {
		return array( 'items' => array(), 'unread' => 0, 'last' => 0 );
	}
	$s    = takht_notes_state();
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . takht_notes_table() . ' WHERE id > %d ORDER BY id DESC LIMIT %d', (int) $after, (int) $limit ), ARRAY_A ); // phpcs:ignore
	$base = admin_url( 'admin.php?page=takht-panel' );
	$out  = array();
	foreach ( $rows as $r ) {
		$id = (int) $r['id'];
		if ( in_array( $id, $s['gone'], true ) ) {
			continue;
		}
		$out[] = array(
			'id'    => $id,
			'kind'  => $r['kind'],
			'title' => $r['title'],
			'body'  => $r['body'],
			'url'   => 0 === strpos( $r['url'], '#' ) ? $base . $r['url'] : $r['url'],
			'ts'    => strtotime( $r['created'] . ' UTC' ),
			'read'  => $id <= $s['upto'] || in_array( $id, $s['read'], true ),
			'done'  => in_array( $id, $s['done'], true ),
			'ref'   => (int) $r['ref'],
		);
	}
	return array( 'items' => $out, 'unread' => takht_notes_unread(), 'last' => $rows ? (int) $rows[0]['id'] : (int) $after );
}

function takht_notes_unread() {
	global $wpdb;
	if ( get_option( 'takht_notes_db' ) !== TAKHT_NOTES_DB ) {
		return 0;
	}
	$s   = takht_notes_state();
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . takht_notes_table() . ' WHERE id > %d ORDER BY id DESC LIMIT 200', $s['upto'] ) ); // phpcs:ignore
	return count( array_diff( array_map( 'intval', $ids ), $s['read'], $s['gone'] ) );
}

/* ---------- REST: takht-panel/v1/notes ---------- */

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( TAKHT_PANEL_CAP );
		register_rest_route(
			'takht-panel/v1',
			'/notes',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => fn( WP_REST_Request $r ) => takht_notes_list( (int) $r['after'] ),
			)
		);
		register_rest_route(
			'takht-panel/v1',
			'/notes/(?P<do>read|unread|dismiss|restore|all|done|undone|clearread)',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$s  = takht_notes_state();
					$id = (int) $r['id'];
					switch ( $r['do'] ) {
						case 'all':
							$s['upto'] = (int) $wpdb->get_var( 'SELECT MAX(id) FROM ' . takht_notes_table() ); // phpcs:ignore
							$s['read'] = array();
							break;
						case 'read':
							$s['read'][] = $id;
							break;
						case 'unread':
							$s['read'] = array_diff( $s['read'], array( $id ) );
							if ( $id <= $s['upto'] ) { // read through "all": move the line below this one, keep the rest read
								foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . takht_notes_table() . ' WHERE id > %d AND id <= %d', $id, $s['upto'] ) ) as $x ) { // phpcs:ignore
									$s['read'][] = (int) $x;
								}
								$s['upto'] = $id - 1;
							}
							break;
						case 'dismiss':
							$s['gone'][] = $id;
							break;
						case 'restore':
							$s['gone'] = array_diff( $s['gone'], array( $id ) );
							break;
						case 'done':
							$s['done'][] = $id;
							$s['read'][] = $id;
							break;
						case 'undone':
							$s['done'] = array_diff( $s['done'], array( $id ) );
							break;
						case 'clearread': // take every read one off the list (they stay in the table for the other admins)
							foreach ( $wpdb->get_col( 'SELECT id FROM ' . takht_notes_table() . ' ORDER BY id DESC LIMIT 300' ) as $x ) { // phpcs:ignore
								$x = (int) $x;
								if ( $x <= $s['upto'] || in_array( $x, $s['read'], true ) ) {
									$s['gone'][] = $x;
								}
							}
							break;
					}
					takht_notes_save_state( $s );
					return array( 'ok' => true, 'unread' => takht_notes_unread() );
				},
			)
		);
	}
);

/* ---------- the bell in the top bar (wp-admin and the public site) ---------- */

function takht_notes_on() {
	return is_user_logged_in() && current_user_can( TAKHT_PANEL_CAP ) && is_admin_bar_showing();
}

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( ! takht_notes_on() || ( is_admin() && function_exists( 'takht_shell_on' ) && takht_shell_on() ) ) {
			return;
		}
		$n = takht_notes_unread();
		$bar->add_node(
			array(
				'id'     => 'tk-notes',
				'parent' => 'top-secondary',
				'title'  => '<span class="tk-bell" aria-hidden="true"><svg class="tkb" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><defs><linearGradient id="tkbgBar" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fbe7a6"/><stop offset=".55" stop-color="#d8b24a"/><stop offset="1" stop-color="#9c7424"/></linearGradient></defs><g class="tkb-body"><circle cx="12" cy="3.3" r="1.25" fill="#d8b24a"/><path d="M12 4.2a5.8 5.8 0 0 0-5.8 5.8v3.1c0 .95-.32 1.86-.9 2.6L4.2 17h15.6l-1.1-1.3a4.1 4.1 0 0 1-.9-2.6V10A5.8 5.8 0 0 0 12 4.2Z" fill="url(#tkbgBar)"/><path d="M8.6 7.6a4.3 4.3 0 0 1 2.6-1.9" fill="none" stroke="#fff6da" stroke-width="1.1" stroke-linecap="round" opacity=".75"/><rect x="4.2" y="16.2" width="15.6" height="1.6" rx=".8" fill="#b8892a"/></g><g class="tkb-clap"><circle cx="12" cy="19.6" r="1.9" fill="#c99a33"/></g></svg></span><span class="tk-bell-n' . ( $n ? '' : ' is-0' ) . '">' . ( $n > 99 ? '۹۹+' : esc_html( takht_notes_fa( $n ) ) ) . '</span><span class="screen-reader-text">اعلان‌ها</span>',
				'href'   => admin_url( 'admin.php?page=takht-panel' ),
				'meta'   => array( 'class' => 'tk-notes-node', 'title' => 'اعلان‌ها' ),
			)
		);
	},
	5
);

function takht_notes_fa( $n ) {
	return strtr( (string) $n, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) );
}

function takht_notes_assets() {
	if ( ! takht_notes_on() ) {
		return;
	}
	$base = content_url( 'mu-plugins/takht-panel/' );
	wp_enqueue_style( 'takht-notes', $base . 'notes.css', array(), TAKHT_PANEL_VERSION );
	wp_enqueue_script( 'takht-notes', $base . 'notes.js', array(), TAKHT_PANEL_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script(
		'takht-notes',
		'TK_NOTES',
		array(
			'api'   => esc_url_raw( rest_url( 'takht-panel/v1/notes' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'panel'  => admin_url( 'admin.php?page=takht-panel' ),
			'unread' => takht_notes_unread(),
			'mod'    => current_user_can( 'moderate_comments' ),
			'icon'   => get_template_directory_uri() . '/assets/img/icon-192.png',
		)
	);
}
add_action( 'admin_enqueue_scripts', 'takht_notes_assets' );
add_action( 'wp_enqueue_scripts', 'takht_notes_assets' );
