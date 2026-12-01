<?php
/**
 * SMS templates (2026-12-01, owner: «اضافه کردن قالب‌های بیشتر پیامک … با متغیرهای مختلف» + a screenshot of sms.ir's
 * variable list #NAME# #ORDERID# #AMOUNT# …). Before this the site sent one SMS only: the login code, with one variable.
 *
 * Option `takht_sms_tpl` = event => { on, tpl (sms.ir template number / Kavenegar template name), vars: [[name, source,
 * text]], states (order_state only) } + `_admin` (owner's mobiles, comma separated). The provider and its key stay in
 * `takht_account` (inc/account.php; typed by the owner in «کاربران سایت», never by Claude). Edited in the panel
 * («کاربران سایت ← قالب‌های پیامک», mu-plugins/takht-panel/members.php + panel-members.js).
 *
 * Events: login (the code; falls back to the older single template settings), welcome (a mobile is added to an account),
 * order_new (to the buyer), order_admin (to the owner), order_state (to the buyer when the panel changes the state),
 * pay_admin (the buyer reported a transfer). A failed send is logged in «گزارش رویدادها» and never stops the order.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tg_sms_sources() {
	return array(
		'code'    => 'کد ورود',
		'name'    => 'نام',
		'mobile'  => 'شمارهٔ موبایل',
		'orderid' => 'شمارهٔ سفارش',
		'title'   => 'عنوان آیتم',
		'price'   => 'مبلغ (تومان)',
		'status'  => 'وضعیت سفارش',
		'count'   => 'تعداد آیتم',
		'link'    => 'لینک',
		'date'    => 'تاریخ امروز (شمسی)',
		'time'    => 'ساعت',
		'site'    => 'نام سایت',
		'text'    => 'متن ثابت',
	);
}

function tg_sms_events() {
	$order = array( 'orderid', 'title', 'price', 'name', 'mobile', 'status', 'count', 'link', 'date', 'time', 'site', 'text' );
	return array(
		'login'       => array( 'label' => 'کد ورود و عضویت', 'to' => 'person', 'desc' => 'وقتی کسی با شمارهٔ موبایل وارد یا عضو می‌شود.', 'src' => array( 'code', 'name', 'date', 'time', 'site', 'text' ), 'vars' => array( array( 'OTP', 'code', '' ) ) ),
		'welcome'     => array( 'label' => 'خوش‌آمد به عضو تازه', 'to' => 'person', 'desc' => 'وقتی شمارهٔ موبایلی برای اولین بار به یک حساب وصل می‌شود.', 'src' => array( 'name', 'mobile', 'link', 'date', 'site', 'text' ), 'vars' => array( array( 'NAME', 'name', '' ) ) ),
		'order_new'   => array( 'label' => 'ثبت سفارش (به خریدار)', 'to' => 'buyer', 'desc' => 'بلافاصله پس از ثبت درخواست خرید، اگر خریدار شمارهٔ موبایل داده باشد.', 'src' => $order, 'vars' => array( array( 'NAME', 'name', '' ), array( 'ORDERID', 'orderid', '' ) ) ),
		'order_admin' => array( 'label' => 'سفارش تازه (به مدیر)', 'to' => 'admin', 'desc' => 'به شماره‌های مدیر که بالای همین بخش نوشته‌اید.', 'src' => $order, 'vars' => array( array( 'ORDERID', 'orderid', '' ), array( 'TITLE', 'title', '' ) ) ),
		'order_state' => array( 'label' => 'تغییر وضعیت سفارش (به خریدار)', 'to' => 'buyer', 'desc' => 'وقتی در «فروشگاه ← سفارش‌ها» وضعیت سفارش را عوض می‌کنید.', 'src' => $order, 'vars' => array( array( 'ORDERID', 'orderid', '' ), array( 'STATUS', 'status', '' ) ) ),
		'pay_admin'   => array( 'label' => 'اعلام واریز (به مدیر)', 'to' => 'admin', 'desc' => 'وقتی خریدار عکس رسید کارت‌به‌کارت را می‌فرستد.', 'src' => $order, 'vars' => array( array( 'ORDERID', 'orderid', '' ), array( 'AMOUNT', 'price', '' ) ) ),
	);
}

/** Saved templates over the defaults (every event present). */
function tg_sms_tpls() {
	$saved = get_option( 'takht_sms_tpl', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$out   = array( '_admin' => (string) ( $saved['_admin'] ?? '' ) );
	foreach ( tg_sms_events() as $k => $e ) {
		$s    = is_array( $saved[ $k ] ?? null ) ? $saved[ $k ] : array();
		$vars = array();
		foreach ( (array) ( $s['vars'] ?? $e['vars'] ) as $v ) {
			$name = strtoupper( preg_replace( '/[^A-Za-z0-9_]/', '', (string) ( $v[0] ?? '' ) ) );
			$src  = in_array( $v[1] ?? '', $e['src'], true ) ? $v[1] : 'text';
			if ( '' !== $name ) {
				$vars[] = array( $name, $src, sanitize_text_field( (string) ( $v[2] ?? '' ) ) );
			}
		}
		$out[ $k ] = array(
			'on'     => ! empty( $s['on'] ),
			'tpl'    => sanitize_text_field( (string) ( $s['tpl'] ?? '' ) ),
			'vars'   => array_slice( $vars, 0, 10 ),
			'states' => array_values( array_map( 'sanitize_key', (array) ( $s['states'] ?? array( 'paid', 'sent', 'cancelled' ) ) ) ),
		);
	}
	// the login code before 2026-12-01 lived in takht_account (sms_template + sms_param): use it until this one is filled
	if ( '' === $out['login']['tpl'] && function_exists( 'tg_acc_settings' ) ) {
		$a = tg_acc_settings();
		if ( '' !== trim( (string) $a['sms_template'] ) ) {
			$out['login'] = array( 'on' => true, 'tpl' => trim( (string) $a['sms_template'] ), 'vars' => array( array( trim( (string) $a['sms_param'] ) ?: 'CODE', 'code', '' ) ), 'states' => array(), 'legacy' => true );
		}
	}
	return $out;
}

/** Gregorian → Jalali «۱۴۰۵/۰۹/۱۰» (no plugin on the host converts dates). */
function tg_sms_jdate( $ts = null ) {
	$ts = $ts ?: time();
	list( $gy, $gm, $gd ) = array_map( 'intval', explode( '-', wp_date( 'Y-n-j', $ts ) ) );
	$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2   = $gm > 2 ? $gy + 1 : $gy;
	$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
	$jy    = -1595 + ( 33 * intdiv( $days, 12053 ) );
	$days %= 12053;
	$jy   += 4 * intdiv( $days, 1461 );
	$days %= 1461;
	if ( $days > 365 ) {
		$jy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	$jm = $days < 186 ? 1 + intdiv( $days, 31 ) : 7 + intdiv( $days - 186, 30 );
	$jd = 1 + ( $days < 186 ? $days % 31 : ( $days - 186 ) % 30 );
	return tg_fa( sprintf( '%04d/%02d/%02d', $jy, $jm, $jd ) );
}

/** Values every message can use, plus what the event knows ($ctx). */
function tg_sms_values( $ctx ) {
	return array_merge(
		array(
			'site'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'date'  => tg_sms_jdate(),
			'time'  => tg_fa( wp_date( 'H:i' ) ),
			'link'  => home_url( '/' ),
			'count' => tg_fa( '1' ),
		),
		array_filter( $ctx, fn( $v ) => null !== $v && '' !== $v )
	);
}

/** What an order tells a message. */
function tg_sms_order_ctx( $id ) {
	$item  = (string) get_post_meta( $id, '_tr_item', true );
	$it    = $item && function_exists( 'tg_shop_item' ) ? tg_shop_item( $item ) : null;
	$uid   = (int) get_post_meta( $id, '_tr_user', true );
	$mob   = function_exists( 'tg_acc_mobile' ) ? tg_acc_mobile( (string) get_post_meta( $id, '_tr_contact', true ) ) : '';
	$mob   = $mob ?: ( $uid ? (string) get_user_meta( $uid, 'tg_mobile', true ) : '' );
	$amt   = (int) get_post_meta( $id, '_tr_amount', true );
	$amt   = $amt ?: ( $it && null !== $it['price'] ? (int) $it['price'] : 0 );
	$state = (string) get_post_meta( $id, '_tr_state', true );
	$sts   = function_exists( 'takht_shop_states' ) ? takht_shop_states() : array();
	return array(
		'orderid' => tg_fa( (string) $id ),
		'title'   => $it ? $it['title'] : '',
		'price'   => $amt && function_exists( 'tg_shop_money' ) ? tg_shop_money( $amt ) : '',
		'name'    => (string) get_post_meta( $id, '_tr_name', true ),
		'mobile'  => $mob,
		'status'  => $sts[ $state ] ?? '',
		'link'    => $uid ? home_url( '/account/' ) : home_url( '/shop/' ),
		'_to'     => $mob,
	);
}

/** Send one event's message. $to = mobile (09…). Returns true / false; failures are logged. */
function tg_sms_send( $event, $to, $ctx = array() ) {
	$all = tg_sms_tpls();
	$t   = $all[ $event ] ?? null;
	$a   = function_exists( 'tg_acc_settings' ) ? tg_acc_settings() : array();
	$to  = function_exists( 'tg_acc_mobile' ) ? tg_acc_mobile( (string) $to ) : '';
	if ( ! $t || ! $t['on'] || '' === $t['tpl'] || ! $to || ! in_array( $a['sms_provider'] ?? '', array( 'kavenegar', 'smsir' ), true ) || '' === trim( (string) ( $a['sms_key'] ?? '' ) ) ) {
		return false;
	}
	$vals   = tg_sms_values( $ctx );
	$params = array();
	foreach ( $t['vars'] as $v ) {
		$val = 'text' === $v[1] ? $v[2] : (string) ( $vals[ $v[1] ] ?? '' );
		$params[ $v[0] ] = '' !== $val ? $val : '-';
	}
	$pre = apply_filters( 'tg_sms_pre', null, $event, $to, $t['tpl'], $params ); // tests can answer instead of the gateway
	if ( null !== $pre ) {
		return (bool) $pre;
	}
	$what = tg_sms_events()[ $event ]['label'];
	if ( 'kavenegar' === $a['sms_provider'] ) {
		// Kavenegar names its variables token, token2, token3, token10, token20; token…token3 take no spaces
		$q = array( 'receptor' => $to, 'template' => $t['tpl'] );
		foreach ( $params as $k => $v ) {
			$k       = strtolower( $k );
			$q[ $k ] = in_array( $k, array( 'token', 'token2', 'token3' ), true ) ? str_replace( ' ', "\u{200C}", $v ) : $v;
		}
		$r  = wp_remote_get( 'https://api.kavenegar.com/v1/' . rawurlencode( trim( $a['sms_key'] ) ) . '/verify/lookup.json?' . http_build_query( $q ), array( 'timeout' => 10 ) );
		$j  = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		$ok = isset( $j['return']['status'] ) && 200 === (int) $j['return']['status'];
		if ( ! $ok && function_exists( 'tg_acc_sms_fail' ) ) {
			tg_acc_sms_fail( 'کاوه‌نگار', $r, $j['return']['status'] ?? '', $j['return']['message'] ?? '', $what );
		}
		return $ok;
	}
	$list = array();
	foreach ( $params as $k => $v ) {
		$list[] = array( 'name' => $k, 'value' => $v );
	}
	$r  = wp_remote_post(
		'https://api.sms.ir/v1/send/verify',
		array(
			'timeout' => 10,
			'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'text/plain', 'x-api-key' => trim( $a['sms_key'] ) ),
			'body'    => wp_json_encode( array( 'mobile' => $to, 'templateId' => (int) $t['tpl'], 'parameters' => $list ) ),
		)
	);
	$j  = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
	$ok = isset( $j['status'] ) && 1 === (int) $j['status'];
	if ( ! $ok && function_exists( 'tg_acc_sms_fail' ) ) {
		tg_acc_sms_fail( 'sms.ir', $r, $j['status'] ?? '', $j['message'] ?? '', $what );
	}
	return $ok;
}

function tg_sms_admins() {
	$out = array();
	foreach ( preg_split( '/[\s,،;]+/u', tg_sms_tpls()['_admin'] ) as $m ) {
		$m = function_exists( 'tg_acc_mobile' ) ? tg_acc_mobile( $m ) : '';
		if ( $m ) {
			$out[] = $m;
		}
	}
	return array_unique( $out );
}

/* ---------- the events ---------- */

add_action( 'takht_order_received', function ( $id ) {
	if ( 'order' !== get_post_meta( $id, '_tr_kind', true ) ) {
		return;
	}
	$c = tg_sms_order_ctx( $id );
	if ( $c['_to'] ) {
		tg_sms_send( 'order_new', $c['_to'], $c );
	}
	foreach ( tg_sms_admins() as $m ) {
		tg_sms_send( 'order_admin', $m, $c );
	}
}, 20 );

add_action( 'takht_pay_reported', function ( $id ) {
	$c = tg_sms_order_ctx( $id );
	foreach ( tg_sms_admins() as $m ) {
		tg_sms_send( 'pay_admin', $m, $c );
	}
}, 20 );

// fired by mu-plugins/takht-panel/shop.php when the owner changes an order's state
add_action( 'takht_order_state', function ( $id, $state, $old ) {
	if ( $state === $old || ! in_array( $state, tg_sms_tpls()['order_state']['states'], true ) ) {
		return;
	}
	$c = tg_sms_order_ctx( $id );
	if ( $c['_to'] ) {
		tg_sms_send( 'order_state', $c['_to'], $c );
	}
}, 10, 3 );

// a mobile joins an account for the first time (sign-up by SMS, or added later in «حساب من»)
add_action( 'added_user_meta', function ( $mid, $uid, $key, $value ) {
	if ( 'tg_mobile' !== $key || ! $value || user_can( $uid, 'edit_posts' ) ) {
		return;
	}
	$u = get_userdata( $uid );
	tg_sms_send( 'welcome', (string) $value, array( 'name' => $u ? $u->display_name : '', 'mobile' => (string) $value, 'link' => home_url( '/account/' ) ) );
}, 10, 4 );
