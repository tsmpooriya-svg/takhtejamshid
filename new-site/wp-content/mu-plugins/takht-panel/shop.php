<?php
/**
 * «پنل ← فروشگاه» (2026-11-17): server side of the shop manager in panel-shop.js.
 *
 * Items and settings are two options read by the theme (themes/takht-gold/inc/shop.php): `takht_shop_items`,
 * `takht_shop_settings`. Until the owner saves here, the theme uses its built-in list (the old Joomla shop's items).
 * Orders are the visitor reports of kind «order» (mu-plugins/takht-reports.php) with a state in `_tr_state`:
 * new → contacted → paid → sent, or cancelled. "Delete" moves an item to the shop's own bin, or an order to
 * WordPress's trash; both come back. Nothing is erased for good from here.
 *
 * Required by takht-panel.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function takht_shop_states() {
	// await / reported: card-to-card (theme inc/shop-pay.php) — waiting for the buyer's transfer / the buyer says they paid
	return array( 'new' => 'تازه', 'await' => 'در انتظار واریز', 'reported' => 'واریز اعلام شد', 'contacted' => 'تماس گرفته شد', 'paid' => 'واریز شد', 'sent' => 'ارسال شد', 'cancelled' => 'لغو شد' );
}

function takht_shop_ready() {
	return function_exists( 'tg_shop_all_items' ) && function_exists( 'tg_shop_settings' );
}

/** Orders waiting for a first answer (for the panel badge). */
function takht_shop_new_orders() {
	if ( ! post_type_exists( 'takht_report' ) ) {
		return 0;
	}
	$q = new WP_Query( array( 'post_type' => 'takht_report', 'post_status' => 'pending', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_tr_kind', 'meta_value' => 'order' ) );
	return (int) $q->found_posts;
}

add_action( 'rest_api_init', function () {
	$can   = function () {
		return current_user_can( TAKHT_PANEL_CAP );
	};
	$route = function ( $path, $methods, $cb ) use ( $can ) {
		register_rest_route( 'takht-panel/v1', $path, array( 'methods' => $methods, 'permission_callback' => $can, 'callback' => $cb ) );
	};
	$route( '/shop', 'GET', 'takht_shop_get' );
	$route( '/shop/items', 'POST', 'takht_shop_save_items' );
	$route( '/shop/settings', 'POST', 'takht_shop_save_settings' );
	$route( '/shop/orders', 'GET', 'takht_shop_orders' );
	$route( '/shop/orders/(?P<id>\d+)', 'POST', 'takht_shop_order_update' );
	$route( '/shop/page', 'POST', 'takht_shop_make_page' );
} );

function takht_shop_err( $msg, $status = 400 ) {
	return new WP_Error( 'takht_shop', $msg, array( 'status' => $status ) );
}

function takht_shop_page_info() {
	$p = get_page_by_path( 'shop' );
	return $p ? array( 'id' => $p->ID, 'link' => get_permalink( $p ), 'status' => $p->post_status ) : null;
}

function takht_shop_order_counts() {
	$out = array_fill_keys( array_keys( takht_shop_states() ), 0 );
	$out['trash'] = 0;
	if ( ! post_type_exists( 'takht_report' ) ) {
		return $out;
	}
	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore
		"SELECT p.post_status AS st, COALESCE(s.meta_value, 'new') AS state, COUNT(*) AS n FROM {$wpdb->posts} p
		 JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = '_tr_kind' AND k.meta_value = 'order'
		 LEFT JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_tr_state'
		 WHERE p.post_type = 'takht_report' AND p.post_status IN ('pending','private','trash')
		 GROUP BY st, state",
		ARRAY_A
	);
	foreach ( $rows as $r ) {
		if ( 'trash' === $r['st'] ) {
			$out['trash'] += (int) $r['n'];
		} else {
			$k         = isset( $out[ $r['state'] ] ) && '' !== $r['state'] ? $r['state'] : 'new';
			$out[ $k ] += (int) $r['n'];
		}
	}
	return $out;
}

function takht_shop_get() {
	if ( ! takht_shop_ready() ) {
		return array( 'ready' => false );
	}
	return array(
		'ready'    => true,
		'items'    => tg_shop_all_items( true ),
		'custom'   => is_array( get_option( 'takht_shop_items', null ) ),
		'settings' => tg_shop_settings(),
		'kinds'    => tg_shop_kinds(),
		'states'   => takht_shop_states(),
		'orders'   => takht_shop_order_counts(),
		'page'     => takht_shop_page_info(),
		'admin'    => get_option( 'admin_email' ),
		'home'     => home_url( '/' ),
	);
}

/** Save the whole list (the panel always sends every item, in order). */
function takht_shop_save_items( WP_REST_Request $req ) {
	if ( ! takht_shop_ready() ) {
		return takht_shop_err( 'قالب سایت (takht-gold) فعال نیست.' );
	}
	$in = $req->get_param( 'items' );
	if ( ! is_array( $in ) ) {
		return takht_shop_err( 'فهرست آیتم‌ها نرسید.' );
	}
	$seen = array();
	$out  = array();
	foreach ( $in as $raw ) {
		$it = tg_shop_normalize( is_array( $raw ) ? wp_unslash( $raw ) : array() );
		if ( '' === $it['code'] ) {
			return takht_shop_err( 'یک آیتم کد ندارد.' );
		}
		if ( isset( $seen[ $it['code'] ] ) ) {
			return takht_shop_err( 'کد «' . $it['code'] . '» دو بار آمده است؛ کد هر آیتم باید یکتا باشد.' );
		}
		if ( '' === trim( $it['title'] ) ) {
			return takht_shop_err( 'آیتم ' . $it['code'] . ' عنوان ندارد.' );
		}
		$seen[ $it['code'] ] = true;
		$it['title']         = sanitize_text_field( $it['title'] );
		$it['img']           = esc_url_raw( $it['img'] );
		$it['per']           = sanitize_text_field( $it['per'] );
		$it['note']          = sanitize_text_field( $it['note'] );
		$it['link']          = esc_url_raw( $it['link'] );
		$it['specs']         = array_map( fn( $s ) => array( sanitize_text_field( $s[0] ), sanitize_text_field( $s[1] ) ), $it['specs'] );
		$it['points']        = array_map( 'sanitize_text_field', $it['points'] );
		unset( $it['sold'] );
		$out[] = $it;
	}
	update_option( 'takht_shop_items', $out, false );
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'shop', 0, 'فهرست فروشگاه ذخیره شد (' . count( $out ) . ' آیتم)' );
	}
	return array( 'ok' => true, 'items' => tg_shop_all_items( true ), 'custom' => true );
}

function takht_shop_save_settings( WP_REST_Request $req ) {
	if ( ! takht_shop_ready() ) {
		return takht_shop_err( 'قالب سایت (takht-gold) فعال نیست.' );
	}
	$in  = (array) $req->get_param( 'settings' );
	$cur = tg_shop_settings();
	$new = array();
	foreach ( $cur as $k => $v ) {
		if ( ! array_key_exists( $k, $in ) ) {
			$new[ $k ] = $v;
			continue;
		}
		$x = wp_unslash( $in[ $k ] );
		if ( is_bool( $v ) ) {
			$new[ $k ] = (bool) $x;
		} elseif ( 'terms' === $k ) {
			$new[ $k ] = array_values( array_filter( array_map( 'sanitize_text_field', (array) $x ), fn( $t ) => '' !== trim( $t ) ) );
		} elseif ( 'home_count' === $k ) {
			$new[ $k ] = min( 8, max( 2, (int) $x ) );
		} elseif ( 'pay_card' === $k ) {
			$n = preg_replace( '/\D/', '', tg_pay_digits( (string) $x ) );
			if ( '' !== $n && ! tg_pay_card_ok( $n ) ) {
				return takht_shop_err( 'شمارهٔ کارت درست نیست: باید ۱۶ رقم باشد و رقم‌ها با هم بخوانند. دوباره از روی کارت بنویسید.' );
			}
			$new[ $k ] = $n;
		} elseif ( 'pay_sheba' === $k ) {
			$n = strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', tg_pay_digits( (string) $x ) ) );
			$n = '' !== $n && 0 !== strpos( $n, 'IR' ) ? 'IR' . $n : $n;
			if ( '' !== $n && ! preg_match( '/^IR\d{24}$/', $n ) ) {
				return takht_shop_err( 'شمارهٔ شبا درست نیست: IR و ۲۴ رقم.' );
			}
			$new[ $k ] = $n;
		} elseif ( 'pay_hold' === $k ) {
			$new[ $k ] = min( 72, max( 1, (int) tg_pay_digits( (string) $x ) ) );
		} elseif ( 'pay_ship' === $k ) {
			$new[ $k ] = max( 0, (int) preg_replace( '/\D/', '', tg_pay_digits( (string) $x ) ) );
		} elseif ( 'pay_note' === $k ) {
			$new[ $k ] = sanitize_textarea_field( (string) $x );
		} elseif ( in_array( $k, array( 'intro', 'closed_msg', 'success', 'price_note' ), true ) ) {
			$new[ $k ] = sanitize_textarea_field( (string) $x );
		} elseif ( in_array( $k, array( 'email', 'notify_to' ), true ) ) {
			$e = sanitize_email( (string) $x );
			if ( '' !== trim( (string) $x ) && ! is_email( $e ) ) {
				return takht_shop_err( 'نشانی ایمیل «' . sanitize_text_field( (string) $x ) . '» درست نیست.' );
			}
			$new[ $k ] = $e;
		} else {
			$new[ $k ] = sanitize_text_field( (string) $x );
		}
	}
	update_option( 'takht_shop_settings', $new, false );
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'shop', 0, 'تنظیمات فروشگاه ذخیره شد' );
	}
	return array( 'ok' => true, 'settings' => tg_shop_settings() );
}

function takht_shop_orders( WP_REST_Request $req ) {
	if ( ! post_type_exists( 'takht_report' ) ) {
		return array( 'missing' => true );
	}
	$state  = sanitize_key( (string) $req['state'] );
	$page   = max( 1, absint( $req['page'] ) );
	$meta   = array( array( 'key' => '_tr_kind', 'value' => 'order' ) );
	$status = array( 'pending', 'private' );
	if ( 'trash' === $state ) {
		$status = array( 'trash' );
	} elseif ( isset( takht_shop_states()[ $state ] ) ) {
		$meta[] = 'new' === $state
			? array( 'relation' => 'OR', array( 'key' => '_tr_state', 'value' => 'new' ), array( 'key' => '_tr_state', 'compare' => 'NOT EXISTS' ), array( 'key' => '_tr_state', 'value' => '' ) )
			: array( 'key' => '_tr_state', 'value' => $state );
	}
	$q     = new WP_Query( array( 'post_type' => 'takht_report', 'post_status' => $status, 'posts_per_page' => 20, 'paged' => $page, 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => $meta ) );
	$items = array();
	if ( takht_shop_ready() ) {
		foreach ( tg_shop_all_items( true ) as $it ) {
			$items[ $it['code'] ] = $it;
		}
	}
	$rows = array_map( function ( $r ) use ( $items ) {
		$code = (string) get_post_meta( $r->ID, '_tr_item', true );
		if ( '' === $code && preg_match( '/آیتم\s*([0-9۰-۹]+)/u', $r->post_content, $m ) ) {
			$code = strtr( $m[1], array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ) );
		}
		$it    = $items[ $code ] ?? null;
		$state = (string) get_post_meta( $r->ID, '_tr_state', true );
		return array(
			'id'      => $r->ID,
			'date'    => get_post_time( 'c', false, $r ),
			'status'  => $r->post_status,
			'state'   => '' !== $state ? $state : 'new',
			'message' => $r->post_content,
			'name'    => (string) get_post_meta( $r->ID, '_tr_name', true ),
			'contact' => (string) get_post_meta( $r->ID, '_tr_contact', true ),
			'note'    => (string) get_post_meta( $r->ID, '_tr_admin_note', true ),
			'byBuyer' => 'cancelled' === $state && 'buyer' === ( ( (array) get_post_meta( $r->ID, '_tr_cancel', true ) )['by'] ?? '' ), // the buyer called it off from «حساب من»
			'pay'     => takht_shop_order_pay( $r->ID ),
			'item'    => $it ? array( 'code' => $it['code'], 'title' => $it['title'], 'img' => $it['img'], 'status' => $it['status'], 'price' => $it['price'] ) : ( '' !== $code ? array( 'code' => $code ) : null ),
		);
	}, $q->posts );
	return array( 'rows' => $rows, 'pages' => (int) $q->max_num_pages, 'counts' => takht_shop_order_counts(), 'states' => takht_shop_states() );
}

/** Card-to-card facts of an order for the panel (null for a plain request). */
function takht_shop_order_pay( $id ) {
	$amount = get_post_meta( $id, '_tr_amount', true );
	if ( '' === $amount ) {
		return null;
	}
	$p     = get_post_meta( $id, '_tr_pay', true );
	$until = (int) get_post_meta( $id, '_tr_hold_until', true );
	return array(
		'amount'  => (int) $amount,
		'until'   => $until ? gmdate( 'c', $until ) : '',
		'expired' => $until && $until < time(),
		'ref'     => is_array( $p ) ? $p['ref'] : '',
		'last4'   => is_array( $p ) ? $p['last4'] : '',
		'when'    => is_array( $p ) ? $p['when'] : '',
		'at'      => is_array( $p ) && ! empty( $p['at'] ) ? gmdate( 'c', (int) $p['at'] ) : '',
		'receipt' => is_array( $p ) && ! empty( $p['receipt'] ) ? admin_url( 'admin-post.php?action=takht_shop_receipt&id=' . (int) $id . '&_wpnonce=' . wp_create_nonce( 'takht_shop_receipt_' . (int) $id ) ) : '',
	);
}

/** The buyer's receipt photo, for the owner only (stored by the theme's inc/shop-pay.php in uploads/takht-visitor/). */
add_action( 'admin_post_takht_shop_receipt', function () {
	$id = absint( $_GET['id'] ?? 0 ); // phpcs:ignore
	if ( ! current_user_can( TAKHT_PANEL_CAP ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'takht_shop_receipt_' . $id ) || ! function_exists( 'takht_reports_photo_dir' ) ) { // phpcs:ignore
		wp_die( 'اجازه ندارید.', '', array( 'response' => 403 ) );
	}
	$p    = get_post_meta( $id, '_tr_pay', true );
	$name = is_array( $p ) && ! empty( $p['receipt'] ) ? basename( (string) $p['receipt'] ) : '';
	$path = takht_reports_photo_dir() . '/' . $name;
	if ( '' === $name || ! is_file( $path ) ) {
		wp_die( 'عکس رسید پیدا نشد.', '', array( 'response' => 404 ) );
	}
	header( 'Content-Type: image/jpeg' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Cache-Control: private, max-age=86400' );
	readfile( $path ); // phpcs:ignore
	exit;
} );

/** Change an order's state / note; optionally mark its item sold. `do`: state | trash | restore. */
function takht_shop_order_update( WP_REST_Request $req ) {
	$id = absint( $req['id'] );
	$r  = get_post( $id );
	if ( ! $r || 'takht_report' !== $r->post_type || 'order' !== get_post_meta( $id, '_tr_kind', true ) ) {
		return takht_shop_err( 'سفارش پیدا نشد.', 404 );
	}
	$do = sanitize_key( (string) $req['do'] );
	if ( 'trash' === $do ) {
		wp_trash_post( $id );
		return array( 'ok' => true );
	}
	if ( 'restore' === $do ) {
		wp_untrash_post( $id );
		$st = (string) get_post_meta( $id, '_tr_state', true );
		wp_update_post( array( 'ID' => $id, 'post_status' => ( '' === $st || 'new' === $st ) ? 'pending' : 'private' ) );
		return array( 'ok' => true );
	}
	if ( null !== $req['note'] ) {
		update_post_meta( $id, '_tr_admin_note', sanitize_textarea_field( (string) $req['note'] ) );
	}
	$state = sanitize_key( (string) $req['state'] );
	if ( isset( takht_shop_states()[ $state ] ) ) {
		$was = (string) get_post_meta( $id, '_tr_state', true );
		update_post_meta( $id, '_tr_state', $state );
		do_action( 'takht_order_state', $id, $state, $was ); // SMS to the buyer (theme inc/sms.php)
		// «تازه» and «واریز اعلام شد» need the owner (pending = in the badge count); every other state is answered.
		wp_update_post( array( 'ID' => $id, 'post_status' => in_array( $state, array( 'new', 'reported' ), true ) ? 'pending' : 'private' ) );
		// a cancelled order, or one settled by the owner, no longer keeps its item reserved
		if ( in_array( $state, array( 'cancelled', 'paid', 'sent', 'contacted', 'new' ), true ) && function_exists( 'tg_shop_hold_drop' ) ) {
			tg_shop_hold_drop( (string) get_post_meta( $id, '_tr_item', true ), $id );
		}
		if ( function_exists( 'takht_log' ) ) {
			takht_log( 'shop', 0, 'سفارش #' . $id . ': ' . takht_shop_states()[ $state ] );
		}
	}
	$sold = false;
	if ( $req['sold'] && takht_shop_ready() ) {
		$code = (string) get_post_meta( $id, '_tr_item', true );
		$list = tg_shop_all_items( true );
		foreach ( $list as &$it ) {
			if ( $it['code'] === $code && 'sold' !== $it['status'] ) {
				$it['status'] = 'sold';
				$sold         = true;
			}
			unset( $it['sold'] );
		}
		unset( $it );
		if ( $sold ) {
			update_option( 'takht_shop_items', $list, false );
		}
	}
	return array( 'ok' => true, 'sold' => $sold );
}

/** Re-create the shop page if it is missing (e.g. after moving the site). */
function takht_shop_make_page() {
	$p = get_page_by_path( 'shop' );
	if ( ! $p ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'shop', 'post_title' => 'فروشگاه' ), true );
		if ( is_wp_error( $id ) ) {
			return takht_shop_err( 'ساختن برگه ممکن نشد.' );
		}
		update_post_meta( $id, '_wp_page_template', 'page-templates/shop.php' );
	} elseif ( 'publish' !== $p->post_status ) {
		wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish' ) );
	}
	return array( 'ok' => true, 'page' => takht_shop_page_info() );
}

/** E-mail the owner when a purchase request arrives (settings: notify, notify_to). */
add_action( 'takht_order_received', function ( $id ) {
	if ( ! takht_shop_ready() ) {
		return;
	}
	$s = tg_shop_settings();
	if ( ! $s['notify'] ) {
		return;
	}
	$to = is_email( $s['notify_to'] ) ? $s['notify_to'] : get_option( 'admin_email' );
	$r  = get_post( $id );
	if ( ! $r || ! $to ) {
		return;
	}
	$name    = (string) get_post_meta( $id, '_tr_name', true );
	$contact = (string) get_post_meta( $id, '_tr_contact', true );
	$body    = "درخواست خرید تازه در فروشگاه جام تخت جمشید\n\n" . $r->post_content . "\n\nنام: " . ( '' !== $name ? $name : '—' ) . "\nراه تماس: " . $contact .
		"\n\nرسیدگی در پنل: " . admin_url( 'admin.php?page=takht-panel#orders' );
	wp_mail( $to, 'درخواست خرید تازه — ' . wp_trim_words( $r->post_title, 12, '…' ), $body );
} );
