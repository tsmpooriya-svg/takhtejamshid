<?php
/**
 * Card-to-card payment for the shop (2026-11-27, owner: «درگاه پرداخت … روی کارت به کارت»).
 *
 * No bank gateway: the buyer pays by card-to-card and tells us the tracking number; the owner checks the bank and
 * confirms in «پنل ← فروشگاه ← سفارش‌ها».
 *   1. An order (visitor report of kind «order», mu-plugins/takht-reports.php) for an available item with a single
 *      price starts a payment: state «await», a secret token for the buyer, the amount, and a hold on the item for
 *      `pay_hold` hours (option `takht_shop_holds`), so two people do not pay for the same one-off item.
 *   2. The buyer sees the shop's card (settings `pay_card`, `pay_holder`, `pay_bank`, `pay_sheba`, typed by the owner
 *      in the panel; never in code) and reports the transfer: POST takht/v1/pay → state «reported», owner e-mailed.
 *      The hold then stays until the owner decides.
 *   3. The owner confirms («واریز شد», item can be marked sold) or cancels (hold released). takht-panel/shop.php.
 * Only the last 4 digits of the buyer's card are asked for, never the whole number.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Latin digits from Persian/Arabic ones. */
function tg_pay_digits( $s ) {
	return strtr( (string) $s, array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
}

/** A 16-digit bank card number that passes the Luhn check (Iranian cards do). */
function tg_pay_card_ok( $n ) {
	$n = preg_replace( '/\D/', '', tg_pay_digits( $n ) );
	if ( 16 !== strlen( $n ) ) {
		return false;
	}
	$sum = 0;
	for ( $i = 0; $i < 16; $i++ ) {
		$d = (int) $n[ $i ];
		if ( 0 === $i % 2 ) {
			$d *= 2;
			if ( $d > 9 ) {
				$d -= 9;
			}
		}
		$sum += $d;
	}
	return 0 === $sum % 10;
}

/** «6037 9900 0000 0000» (Latin digits, read left to right like on the card). */
function tg_pay_card_fmt( $n ) {
	return trim( chunk_split( preg_replace( '/\D/', '', tg_pay_digits( $n ) ), 4, ' ' ) );
}

/** Card-to-card is on when the owner has entered a valid card. */
function tg_shop_pay_on( $s = null ) {
	$s = $s ?: tg_shop_settings();
	return $s['enabled'] && tg_pay_card_ok( $s['pay_card'] );
}

/** One item by code (any status). */
function tg_shop_item( $code ) {
	foreach ( tg_shop_all_items( true ) as $it ) {
		if ( (string) $it['code'] === (string) $code ) {
			return function_exists( 'tg_shop_site_price' ) ? tg_shop_site_price( $it ) : $it;
		}
	}
	return null;
}

/* ------------------------------------------------------------
   Holds: an item waiting for a buyer's transfer is «رزرو شده»
   ------------------------------------------------------------ */

/** The active hold on an item: array( order, until ) or null. Expired / cancelled holds do not count. */
function tg_shop_hold_of( $code ) {
	$all = get_option( 'takht_shop_holds', array() );
	$h   = is_array( $all ) && isset( $all[ $code ] ) ? $all[ $code ] : null;
	if ( ! $h ) {
		return null;
	}
	$o = get_post( (int) $h['order'] );
	if ( ! $o || 'trash' === $o->post_status ) {
		return null;
	}
	$state = (string) get_post_meta( $o->ID, '_tr_state', true );
	if ( 'reported' === $state ) {
		return $h; // the buyer says they paid: held until the owner decides
	}
	return ( 'await' === $state && (int) $h['until'] > time() ) ? $h : null;
}

function tg_shop_hold_set( $code, $order, $until ) {
	$all          = get_option( 'takht_shop_holds', array() );
	$all          = is_array( $all ) ? $all : array();
	$all[ $code ] = array( 'order' => (int) $order, 'until' => (int) $until );
	update_option( 'takht_shop_holds', $all, false );
}

/** Release the hold of an item (only if it belongs to that order, when one is given). */
function tg_shop_hold_drop( $code, $order = 0 ) {
	$all = get_option( 'takht_shop_holds', array() );
	if ( is_array( $all ) && isset( $all[ $code ] ) && ( ! $order || (int) $all[ $code ]['order'] === (int) $order ) ) {
		unset( $all[ $code ] );
		update_option( 'takht_shop_holds', $all, false );
	}
}

/* ------------------------------------------------------------
   Starting and showing a payment
   ------------------------------------------------------------ */

/**
 * Called by takht_reports_receive() right after an order is stored. Returns what the buyer needs (with the secret
 * token) or null when this order is a plain request (no card set, price on request, priced per unit, sold, or held).
 */
function tg_shop_pay_start( $order_id, $code ) {
	$s = tg_shop_settings();
	if ( ! tg_shop_pay_on( $s ) ) {
		return null;
	}
	$it = tg_shop_item( $code );
	if ( ! $it || 'avail' !== $it['status'] || null === $it['price'] || $it['price'] <= 0 || '' !== $it['per'] || tg_shop_hold_of( $it['code'] ) ) {
		return null;
	}
	$token = wp_generate_password( 24, false, false );
	$until = time() + $s['pay_hold'] * HOUR_IN_SECONDS;
	update_post_meta( $order_id, '_tr_pay_key', wp_hash( $token ) );
	update_post_meta( $order_id, '_tr_amount', $it['price'] + $s['pay_ship'] );
	update_post_meta( $order_id, '_tr_hold_until', $until );
	update_post_meta( $order_id, '_tr_state', 'await' );
	// waiting for the buyer, not for the owner: out of the panel's red count until the transfer is reported
	wp_update_post( array( 'ID' => $order_id, 'post_status' => 'private' ) );
	tg_shop_hold_set( $it['code'], $order_id, $until );
	return array_merge( array( 'token' => $token ), tg_shop_pay_view( $order_id ) );
}

/** Jalali date-time for the buyer, e.g. «۸ آذر ۱۴۰۵، ساعت ۱۴:۳۰». */
function tg_pay_when( $ts ) {
	// wp_date() gives the site's local time but Gregorian months; the day itself is converted to Jalali here
	list( $gy, $gm, $gd ) = array_map( 'intval', explode( ' ', wp_date( 'Y n j', $ts ) ) );
	list( $jy, $jm, $jd ) = tg_g2j( $gy, $gm, $gd );
	return tg_fa( $jd ) . ' ' . tg_month( $jm ) . ' ' . tg_fa( $jy ) . '، ساعت ' . tg_fa( wp_date( 'H:i', $ts ) );
}

/** What the buyer sees for an order (no token). */
function tg_shop_pay_view( $order_id ) {
	$s      = tg_shop_settings();
	$code   = (string) get_post_meta( $order_id, '_tr_item', true );
	$it     = tg_shop_item( $code );
	$amount = (int) get_post_meta( $order_id, '_tr_amount', true );
	$until  = (int) get_post_meta( $order_id, '_tr_hold_until', true );
	$state  = (string) get_post_meta( $order_id, '_tr_state', true );
	$paid   = get_post_meta( $order_id, '_tr_pay', true );
	return array(
		'order'     => (int) $order_id,
		'number'    => tg_fa( (string) $order_id ),
		'state'     => $state,
		'item'      => $it ? array( 'code' => tg_fa( $it['code'] ), 'title' => $it['title'], 'img' => $it['img'] ) : null,
		'amount'    => $amount,
		'amount_fa' => tg_num( $amount ),
		'ship'      => $s['pay_ship'] > 0 ? tg_num( $s['pay_ship'] ) : '',
		'card'      => tg_shop_pay_on( $s ) ? tg_pay_card_fmt( $s['pay_card'] ) : '',
		'holder'    => $s['pay_holder'],
		'bank'      => $s['pay_bank'],
		'sheba'     => $s['pay_sheba'],
		'note'      => str_replace( 'پس از واریز، شمارهٔ پیگیری رسید را همین‌جا بفرستید.', 'پس از واریز، عکس رسید را همین‌جا بفرستید.', (string) $s['pay_note'] ), // the old default asked for a tracking number
		'until'     => $until ? tg_pay_when( $until ) : '',
		'expired'   => $until && $until < time() && 'await' === $state,
		'hours'     => tg_fa( (string) $s['pay_hold'] ),
		'reported'  => is_array( $paid ) ? array( 'ref' => tg_fa( $paid['ref'] ), 'when' => $paid['when'], 'receipt' => ! empty( $paid['receipt'] ) ) : null,
	);
}

/** The order, if this token belongs to it. */
function tg_shop_pay_order( $id, $token ) {
	$o = get_post( absint( $id ) );
	// 2026-11-27: a signed-in member opens their own order from «حساب من» without the e-mailed secret
	if ( 'me' === (string) $token && $o && 'takht_report' === $o->post_type && function_exists( 'tg_acc_owns_order' ) && tg_acc_owns_order( $o->ID ) ) {
		return $o;
	}
	$key = $o ? (string) get_post_meta( $o->ID, '_tr_pay_key', true ) : '';
	if ( ! $o || 'takht_report' !== $o->post_type || 'trash' === $o->post_status || '' === $key || ! hash_equals( $key, wp_hash( (string) $token ) ) ) {
		return null;
	}
	return $o;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'takht/v1', '/pay', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'tg_shop_pay_get',
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => 'tg_shop_pay_report',
		),
	) );
} );

function tg_shop_pay_get( WP_REST_Request $req ) {
	$o = tg_shop_pay_order( $req['order'], $req['t'] );
	if ( ! $o ) {
		return new WP_Error( 'tg_pay_none', 'این سفارش پیدا نشد. اگر نشانی را از جایی کپی کرده‌اید، کامل نیست.', array( 'status' => 404 ) );
	}
	return tg_shop_pay_view( $o->ID );
}

/**
 * The buyer reports the transfer. Since 2026-11-27 (owner) by a photo of the receipt (field `receipt`, stored like a
 * visitor photo: re-encoded JPEG, random name, uploads/takht-visitor/ closed to the web; the panel shows it to the owner).
 * The older fields (tracking number, last 4 digits, time) are still accepted when no photo is sent.
 */
function tg_shop_pay_report( WP_REST_Request $req ) {
	$o = tg_shop_pay_order( $req['order'], $req['t'] );
	if ( ! $o ) {
		return new WP_Error( 'tg_pay_none', 'این سفارش پیدا نشد. صفحه را تازه کنید.', array( 'status' => 404 ) );
	}
	$state = (string) get_post_meta( $o->ID, '_tr_state', true );
	if ( 'await' !== $state && 'reported' !== $state ) {
		return new WP_Error( 'tg_pay_state', 'وضعیت این سفارش عوض شده است؛ برای پیگیری با فروشگاه تماس بگیرید.', array( 'status' => 409 ) );
	}
	$key  = 'tg_pay_' . md5( wp_salt() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore -- salted hash only, one hour
	$sent = (int) get_transient( $key );
	if ( $sent >= 6 ) {
		return new WP_Error( 'tg_pay_slow', 'چند بار پشت سر هم فرستاده‌اید. کمی بعد دوباره تلاش کنید.', array( 'status' => 429 ) );
	}
	$ref   = preg_replace( '/\D/', '', tg_pay_digits( (string) $req['ref'] ) );
	$last4 = preg_replace( '/\D/', '', tg_pay_digits( (string) $req['last4'] ) );
	$when  = mb_substr( sanitize_text_field( (string) $req['when'] ), 0, 40 );
	$files = $req->get_file_params();
	if ( ! empty( $files['receipt'] ) && function_exists( 'takht_reports_store_photo' ) ) {
		set_transient( $key, $sent + 1, HOUR_IN_SECONDS );
		$name = takht_reports_store_photo( $files['receipt'] );
		if ( is_wp_error( $name ) ) {
			return $name;
		}
		$old = get_post_meta( $o->ID, '_tr_pay', true );
		$old = is_array( $old ) && ! empty( $old['receipts'] ) ? (array) $old['receipts'] : array();
		update_post_meta( $o->ID, '_tr_pay', array( 'ref' => '', 'last4' => '', 'when' => '', 'at' => time(), 'receipt' => $name, 'receipts' => array_slice( array_merge( $old, array( $name ) ), -5 ) ) );
		return tg_shop_pay_reported( $o->ID );
	}
	if ( strlen( $ref ) < 4 || strlen( $ref ) > 24 ) {
		return new WP_Error( 'tg_pay_ref', 'شمارهٔ پیگیری یا شمارهٔ مرجع رسید را بنویسید (فقط عدد).', array( 'status' => 400 ) );
	}
	if ( 4 !== strlen( $last4 ) ) {
		return new WP_Error( 'tg_pay_last4', 'چهار رقم آخر کارتی را که با آن واریز کردید بنویسید.', array( 'status' => 400 ) );
	}
	set_transient( $key, $sent + 1, HOUR_IN_SECONDS );
	update_post_meta( $o->ID, '_tr_pay', array( 'ref' => $ref, 'last4' => $last4, 'when' => $when, 'at' => time() ) );
	return tg_shop_pay_reported( $o->ID );
}

/** After a report: state «واریز اعلام شد», back into the panel's red count, log, e-mail. */
function tg_shop_pay_reported( $id ) {
	update_post_meta( $id, '_tr_state', 'reported' );
	wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'shop', 0, 'سفارش #' . $id . ': واریز اعلام شد' );
	}
	do_action( 'takht_pay_reported', $id );
	return tg_shop_pay_view( $id );
}

/** E-mail the owner when a transfer is reported (same switch and address as new orders). */
add_action( 'takht_pay_reported', function ( $id ) {
	$s = tg_shop_settings();
	if ( ! $s['notify'] ) {
		return;
	}
	$to = is_email( $s['notify_to'] ) ? $s['notify_to'] : get_option( 'admin_email' );
	$p  = get_post_meta( $id, '_tr_pay', true );
	$v  = tg_shop_pay_view( $id );
	if ( ! $to || ! is_array( $p ) ) {
		return;
	}
	$body = "خریدار می‌گوید مبلغ سفارش را کارت‌به‌کارت کرده است. لطفاً حساب را بررسی و در پنل تأیید کنید.\n\n" .
		'سفارش: #' . $id . ( $v['item'] ? ' — آیتم ' . $v['item']['code'] . ': ' . $v['item']['title'] : '' ) . "\n" .
		'مبلغ: ' . $v['amount_fa'] . " تومان\n" .
		( ! empty( $p['receipt'] ) ? "خریدار عکس رسید را فرستاده است؛ در پنل ببینید.
" :
		'شمارهٔ پیگیری: ' . $p['ref'] . "
" .
		'چهار رقم آخر کارت خریدار: ' . $p['last4'] . "
" .
		'زمان واریز (به گفتهٔ خریدار): ' . ( '' !== $p['when'] ? $p['when'] : '—' ) . "
" ) .
		'نام: ' . get_post_meta( $id, '_tr_name', true ) . ' — تماس: ' . get_post_meta( $id, '_tr_contact', true ) . "\n\n" .
		'رسیدگی در پنل: ' . admin_url( 'admin.php?page=takht-panel#orders?state=reported' );
	wp_mail( $to, 'واریز اعلام شد — سفارش #' . $id, $body );
} );
