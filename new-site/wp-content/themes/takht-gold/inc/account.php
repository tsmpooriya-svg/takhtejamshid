<?php
/**
 * Visitor accounts (2026-11-27, owner: «حساب کاربری … که همه چیز تمام باشه»; owner chose email + password AND mobile
 * with an SMS code, saves, reading history, shop orders, comments, and a «کاربران سایت» screen in the panel).
 *
 * - Members are WordPress users with the `subscriber` role. They never see wp-admin or the toolbar (sent to /account/).
 *   WordPress's own sign-up (wp-login.php?action=register) stays OFF: accounts are made only here.
 * - Sign-in window on every page (account.js, `[data-acc-open]`) + the page /account/ (template account.php).
 *   UI after the 21st.dev «Magic Link and OTP Code Login Form» (dhxwhy) and «Sign Up Flow» (romanvasnev), both
 *   code-retrieved 2026-11-27 and rewritten as plain JS/CSS: email|mobile switch with a sliding pill, one-time-code
 *   boxes (paste + SMS autofill, shake on a wrong code, resend countdown, attempts), password checklist, steps that
 *   slide, a success stamp.
 * - SMS sign-in works only after the owner saves a provider + API key in «پنل ← کاربران سایت ← تنظیمات» (Kavenegar or
 *   sms.ir «verify» templates). Claude never types the key.
 * - Data: user meta `tg_mobile` (09xxxxxxxxx, verified by code), `tg_saves` [{t:p|v, id, at}], `tg_hist`
 *   [{id, at, pct}], `tg_blocked` (1 = blocked in the panel). Orders: report meta `_tr_user`. Comments: WordPress
 *   comments made by members through takht/v1/comments, always held for the owner's approval.
 * Settings: option `takht_account` (see tg_acc_settings()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
   Settings and small helpers
   ------------------------------------------------------------------ */

function tg_acc_settings() {
	$s = get_option( 'takht_account', array() );
	return wp_parse_args(
		is_array( $s ) ? $s : array(),
		array(
			'register'     => true,   // new accounts allowed
			'comments'     => true,   // members can comment (held for approval)
			'sms_provider' => '',     // '' | kavenegar | smsir
			'sms_key'      => '',
			'sms_template' => '',     // Kavenegar template name / sms.ir template id
			'sms_param'    => 'CODE', // sms.ir parameter name
			'google_id'     => '',   // OAuth client ID (Web application), typed by the owner in the panel
			'google_secret' => '',   // its client secret, typed by the owner; never sent back to the browser
		)
	);
}

function tg_acc_sms_on( $s = null ) {
	$s = $s ?: tg_acc_settings();
	if ( ! in_array( $s['sms_provider'], array( 'kavenegar', 'smsir' ), true ) || '' === trim( $s['sms_key'] ) ) {
		return false;
	}
	if ( function_exists( 'tg_sms_tpls' ) ) { // 2026-12-01: the login template lives with the other templates (inc/sms.php)
		$l = tg_sms_tpls()['login'];
		return $l['on'] && '' !== $l['tpl'];
	}
	return '' !== trim( $s['sms_template'] );
}

function tg_acc_google_on( $s = null ) {
	$s = $s ?: tg_acc_settings();
	return '' !== trim( (string) $s['google_id'] ) && '' !== trim( (string) $s['google_secret'] );
}

/** The redirect URI to register in Google Cloud: a REST address, so no rewrite rule is needed. */
function tg_acc_google_back() {
	return rest_url( 'takht/v1/account/google' );
}

function tg_acc_url( $tab = '' ) {
	return home_url( '/account/' . ( $tab ? '#' . $tab : '' ) );
}

/** A visitor's member account (not staff). */
function tg_acc_is_member( $u = null ) {
	$u = $u ?: wp_get_current_user();
	return $u && $u->exists() && ! user_can( $u, 'edit_posts' );
}

/** Persian/Arabic digits → Latin, then a mobile in the 09xxxxxxxxx form or ''. */
function tg_acc_mobile( $s ) {
	$s = strtr( (string) $s, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
	$d = preg_replace( '/\D/', '', $s );
	if ( str_starts_with( $d, '0098' ) ) {
		$d = substr( $d, 4 );
	} elseif ( str_starts_with( $d, '98' ) && 12 === strlen( $d ) ) {
		$d = substr( $d, 2 );
	}
	if ( 10 === strlen( $d ) && '9' === $d[0] ) {
		$d = '0' . $d;
	}
	return preg_match( '/^09\d{9}$/', $d ) ? $d : '';
}

/** A moment as «امروز» / «۳ روز پیش» / «۱۲ آذر ۱۴۰۵» (site time zone, Jalali). */
function tg_acc_when( $ts ) {
	$ts = (int) $ts;
	if ( ! $ts ) {
		return '';
	}
	$days = (int) floor( ( time() - $ts ) / DAY_IN_SECONDS );
	if ( wp_date( 'Ymd', $ts ) === wp_date( 'Ymd' ) ) {
		return 'امروز';
	}
	if ( $days < 7 ) {
		return tg_fa( max( 1, $days ) ) . ' روز پیش';
	}
	list( $y, $m, $d ) = array_map( 'intval', explode( ' ', wp_date( 'Y n j', $ts ) ) );
	list( $jy, $jm, $jd ) = tg_g2j( $y, $m, $d );
	return tg_fa( $jd ) . ' ' . tg_month( $jm ) . ' ' . tg_fa( $jy );
}

function tg_acc_err( $code, $msg, $status = 400 ) {
	return new WP_Error( $code, $msg, array( 'status' => $status ) );
}

/** Simple per-key counter in a transient (no IP is stored: the key is a salted hash). */
function tg_acc_limit( $what, $max, $ttl ) {
	$key = 'tg_acc_' . $what . '_' . substr( md5( wp_salt() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 16 ); // phpcs:ignore
	$n   = (int) get_transient( $key );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $key, $n + 1, $ttl );
	return true;
}

function tg_acc_user_by_mobile( $m ) {
	$u = get_users( array( 'meta_key' => 'tg_mobile', 'meta_value' => $m, 'number' => 1, 'fields' => 'all' ) ); // phpcs:ignore
	return $u ? $u[0] : null;
}

function tg_acc_blocked( $u ) {
	return $u && '1' === (string) get_user_meta( $u->ID, 'tg_blocked', true );
}

/** What the browser needs about the signed-in member. */
function tg_acc_public( $u = null ) {
	$u = $u ?: wp_get_current_user();
	if ( ! $u || ! $u->exists() ) {
		return null;
	}
	$saves = (array) get_user_meta( $u->ID, 'tg_saves', true );
	return array(
		'id'     => $u->ID,
		'name'   => $u->display_name,
		'email'  => $u->user_email,
		'mobile' => (string) get_user_meta( $u->ID, 'tg_mobile', true ),
		'staff'  => user_can( $u, 'edit_posts' ),
		'saves'  => array_values( array_map( fn( $x ) => ( $x['t'] ?? 'p' ) . ':' . ( $x['id'] ?? '' ), array_filter( $saves, 'is_array' ) ) ),
		'url'    => tg_acc_url(),
	);
}

/** Sign the user in now (cookie) and return what the page needs, including a fresh REST nonce. */
function tg_acc_signin( $u, $remember = true ) {
	// the nonce below is tied to the session token, which WordPress reads from $_COOKIE: give it the new cookie now
	add_action( 'set_logged_in_cookie', function ( $cookie ) {
		$_COOKIE[ LOGGED_IN_COOKIE ] = $cookie;
	} );
	wp_set_current_user( $u->ID );
	wp_set_auth_cookie( $u->ID, $remember, is_ssl() );
	update_user_meta( $u->ID, 'tg_last_login', time() );
	do_action( 'wp_login', $u->user_login, $u ); // phpcs:ignore -- core hook, keeps WordPress's own bookkeeping
	return array( 'ok' => true, 'user' => tg_acc_public( $u ), 'nonce' => wp_create_nonce( 'wp_rest' ) );
}

/** A fresh member: random login name (never the e-mail or the number), subscriber role. */
function tg_acc_create( $name, $email = '', $mobile = '', $pass = '' ) {
	$login = 'm_' . strtolower( wp_generate_password( 10, false, false ) );
	$id    = wp_insert_user(
		array(
			'user_login'   => $login,
			'user_pass'    => '' !== $pass ? $pass : wp_generate_password( 24, true, true ),
			'user_email'   => $email,
			'display_name' => '' !== $name ? $name : 'عضو تخت جمشید',
			'nickname'     => '' !== $name ? $name : 'عضو',
			'first_name'   => $name,
			'role'         => 'subscriber',
		)
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( $mobile ) {
		update_user_meta( $id, 'tg_mobile', $mobile );
	}
	update_user_meta( $id, 'tg_joined_via', $mobile ? 'sms' : 'email' );
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'member', 0, 'عضو تازه: ' . ( '' !== $name ? $name : $login ) );
	}
	return get_user_by( 'id', $id );
}

/* ------------------------------------------------------------------
   Members stay out of wp-admin; blocked members cannot sign in
   ------------------------------------------------------------------ */

add_filter( 'show_admin_bar', fn( $show ) => is_user_logged_in() && ! current_user_can( 'edit_posts' ) ? false : $show );

add_action( 'admin_init', function () {
	if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! wp_doing_ajax() && 'admin-post.php' !== ( $GLOBALS['pagenow'] ?? '' ) ) {
		wp_safe_redirect( tg_acc_url() );
		exit;
	}
} );

add_filter( 'login_redirect', function ( $to, $req, $u ) {
	return $u instanceof WP_User && ! user_can( $u, 'edit_posts' ) ? tg_acc_url() : $to;
}, 10, 3 );

add_filter( 'authenticate', function ( $u ) {
	if ( $u instanceof WP_User && tg_acc_blocked( $u ) ) {
		return tg_acc_err( 'tg_blocked', 'این حساب از طرف مدیر سایت بسته شده است.', 403 );
	}
	return $u;
}, 99 );

// WordPress's own comment form is not used: closed everywhere, so wp-comments-post.php accepts nothing.
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );

/* ------------------------------------------------------------------
   SMS (one-time code)
   ------------------------------------------------------------------ */

function tg_acc_sms_send( $mobile, $code ) {
	$pre = apply_filters( 'tg_acc_sms_pre', null, $mobile, $code ); // tests / another gateway can answer instead
	if ( null !== $pre ) {
		return (bool) $pre;
	}
	if ( function_exists( 'tg_sms_send' ) ) { // 2026-12-01: template + variables from «قالب‌های پیامک» (inc/sms.php)
		return tg_sms_send( 'login', $mobile, array( 'code' => $code ) );
	}
	$s = tg_acc_settings();
	if ( 'kavenegar' === $s['sms_provider'] ) {
		$url = 'https://api.kavenegar.com/v1/' . rawurlencode( trim( $s['sms_key'] ) ) . '/verify/lookup.json?' . http_build_query( array( 'receptor' => $mobile, 'token' => $code, 'template' => trim( $s['sms_template'] ) ) );
		$r   = wp_remote_get( $url, array( 'timeout' => 15 ) );
		$j   = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		$ok  = isset( $j['return']['status'] ) && 200 === (int) $j['return']['status'];
		if ( ! $ok ) {
			tg_acc_sms_fail( 'کاوه‌نگار', $r, $j['return']['status'] ?? '', $j['return']['message'] ?? '' );
		}
		return $ok;
	}
	if ( 'smsir' === $s['sms_provider'] ) {
		$r = wp_remote_post(
			'https://api.sms.ir/v1/send/verify',
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'text/plain', 'x-api-key' => trim( $s['sms_key'] ) ),
				'body'    => wp_json_encode( array( 'mobile' => $mobile, 'templateId' => (int) $s['sms_template'], 'parameters' => array( array( 'name' => trim( $s['sms_param'] ) ?: 'CODE', 'value' => $code ) ) ) ),
			)
		);
		$j  = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		$ok = isset( $j['status'] ) && 1 === (int) $j['status'];
		if ( ! $ok ) {
			tg_acc_sms_fail( 'sms.ir', $r, $j['status'] ?? '', $j['message'] ?? '' );
		}
		return $ok;
	}
	return false;
}

/* 2026-12-01 (owner: «کد پیامکی نیومد»): the gateway's own answer was thrown away, so a refusal (template not approved,
   wrong parameter name, no credit, key limited to other IPs…) only showed «فرستادن پیامک ممکن نشد». Now the answer is
   kept for the panel's test button ($GLOBALS['tg_sms_err']) and written to «گزارش رویدادها» (channel http, level 3). */
function tg_acc_sms_fail( $who, $r, $status, $msg, $what = 'کد ورود' ) {
	if ( is_wp_error( $r ) ) {
		$why = 'سرور سایت به ' . $who . ' وصل نشد: ' . $r->get_error_message();
	} else {
		$why = $who . ' پیامک را نپذیرفت (کد HTTP ' . wp_remote_retrieve_response_code( $r ) . ( '' !== (string) $status ? '، وضعیت ' . $status : '' ) . ')' . ( $msg ? ': ' . $msg : '' );
	}
	$GLOBALS['tg_sms_err'] = $why;
	if ( function_exists( 'takht_audit' ) ) {
		takht_audit( 'http', 'sms_failed', 'پیامک «' . $what . '» فرستاده نشد', array( 'level' => 3, 'meta' => array( 'پاسخ سرویس پیامک' => mb_substr( $why, 0, 300 ) ) ) );
	}
}

function tg_acc_otp_key( $mobile ) {
	return 'tg_otp_' . md5( wp_salt() . $mobile );
}

/* ------------------------------------------------------------------
   REST: takht/v1/account/*, takht/v1/comments
   ------------------------------------------------------------------ */

add_action( 'rest_api_init', function () {
	$open = array( 'permission_callback' => '__return_true' );
	$mine = array( 'permission_callback' => fn() => is_user_logged_in() );
	$r    = fn( $path, $cb, $perm, $method = 'POST' ) => register_rest_route( 'takht/v1', $path, array_merge( array( 'methods' => $method, 'callback' => $cb ), $perm ) );
	$r( '/account/me', 'tg_acc_rest_me', $open, 'GET' );
	$r( '/account/login', 'tg_acc_rest_login', $open );
	$r( '/account/register', 'tg_acc_rest_register', $open );
	$r( '/account/lost', 'tg_acc_rest_lost', $open );
	$r( '/account/sms/send', 'tg_acc_rest_sms_send', $open );
	$r( '/account/sms/verify', 'tg_acc_rest_sms_verify', $open );
	$r( '/account/email/send', 'tg_acc_rest_email_send', $open );
	$r( '/account/email/verify', 'tg_acc_rest_email_verify', $open );
	$r( '/account/google', 'tg_acc_rest_google', $open, 'GET' );
	$r( '/account/logout', 'tg_acc_rest_logout', $mine );
	$r( '/account/profile', 'tg_acc_rest_profile', $mine );
	$r( '/account/password', 'tg_acc_rest_password', $mine );
	$r( '/account/delete', 'tg_acc_rest_delete', $mine );
	$r( '/account/save', 'tg_acc_rest_save', $mine );
	$r( '/account/progress', 'tg_acc_rest_progress', $mine );
	$r( '/account/history/clear', 'tg_acc_rest_hist_clear', $mine );
	$r( '/account/history/remove', 'tg_acc_rest_hist_remove', $mine );
	$r( '/account/order/cancel', 'tg_acc_rest_order_cancel', $mine );
	$r( '/account/order/hide', 'tg_acc_rest_order_hide', $mine );
	$r( '/account/comment/withdraw', 'tg_acc_rest_comment_withdraw', $mine );
	$r( '/account/sessions', 'tg_acc_rest_sessions', $mine );
	$r( '/account/export', 'tg_acc_rest_export', $mine, 'GET' );
	$r( '/comments', 'tg_acc_rest_comment', $mine );
} );

function tg_acc_rest_me() {
	return array( 'user' => tg_acc_public(), 'sms' => tg_acc_sms_on(), 'register' => (bool) tg_acc_settings()['register'] );
}

function tg_acc_rest_login( WP_REST_Request $req ) {
	if ( ! tg_acc_limit( 'login', 12, 15 * MINUTE_IN_SECONDS ) ) {
		return tg_acc_err( 'tg_slow', 'چند بار پشت سر هم تلاش شد. ربع ساعت دیگر دوباره امتحان کنید.', 429 );
	}
	$login = trim( (string) $req['login'] );
	$pass  = (string) $req['password'];
	if ( '' === $login || '' === $pass ) {
		return tg_acc_err( 'tg_empty', 'ایمیل (یا شمارهٔ موبایل) و رمز را بنویسید.' );
	}
	$u = null;
	if ( is_email( $login ) ) {
		$u = get_user_by( 'email', $login );
	} elseif ( $m = tg_acc_mobile( $login ) ) { // phpcs:ignore
		$u = tg_acc_user_by_mobile( $m );
	}
	$u = $u ?: get_user_by( 'login', $login );
	if ( ! $u || ! wp_check_password( $pass, $u->user_pass, $u->ID ) ) {
		return tg_acc_err( 'tg_wrong', 'ایمیل یا رمز درست نیست.', 403 );
	}
	if ( tg_acc_blocked( $u ) ) {
		return tg_acc_err( 'tg_blocked', 'این حساب از طرف مدیر سایت بسته شده است.', 403 );
	}
	return tg_acc_signin( $u, (bool) $req['remember'] );
}

function tg_acc_rest_register( WP_REST_Request $req ) {
	$s = tg_acc_settings();
	if ( ! $s['register'] ) {
		return tg_acc_err( 'tg_closed', 'ثبت‌نام تازه فعلاً بسته است.', 403 );
	}
	if ( '' !== (string) $req['website'] || (int) $req['elapsed'] < 2500 ) {
		return tg_acc_err( 'tg_bot', 'ثبت‌نام انجام نشد. صفحه را تازه کنید و دوباره تلاش کنید.' );
	}
	if ( ! tg_acc_limit( 'reg', 5, HOUR_IN_SECONDS ) ) {
		return tg_acc_err( 'tg_slow', 'از این اتصال چند حساب پشت سر هم ساخته شد. یک ساعت دیگر دوباره امتحان کنید.', 429 );
	}
	$name  = mb_substr( sanitize_text_field( (string) $req['name'] ), 0, 60 );
	$email = sanitize_email( (string) $req['email'] );
	$pass  = (string) $req['password'];
	if ( mb_strlen( $name ) < 2 ) {
		return tg_acc_err( 'tg_name', 'نام خود را بنویسید (دست‌کم دو حرف).' );
	}
	if ( ! is_email( $email ) ) {
		return tg_acc_err( 'tg_email', 'ایمیل درست نیست؛ مثل name@example.com.' );
	}
	if ( email_exists( $email ) ) {
		return tg_acc_err( 'tg_taken', 'با این ایمیل قبلاً حساب ساخته شده است. وارد شوید یا رمز را بازیابی کنید.', 409 );
	}
	if ( strlen( $pass ) < 8 || ! preg_match( '/\d/', $pass ) || ! preg_match( '/[^\d\s]/u', $pass ) ) {
		return tg_acc_err( 'tg_pass', 'رمز باید دست‌کم ۸ نویسه و شامل عدد و حرف باشد.' );
	}
	$u = tg_acc_create( $name, $email, '', $pass );
	if ( is_wp_error( $u ) ) {
		return tg_acc_err( 'tg_fail', 'ساختن حساب ممکن نشد. کمی بعد دوباره تلاش کنید.', 500 );
	}
	tg_acc_mail_welcome( $email, $name );
	return tg_acc_signin( $u );
}

function tg_acc_rest_lost( WP_REST_Request $req ) {
	if ( ! tg_acc_limit( 'lost', 5, HOUR_IN_SECONDS ) ) {
		return tg_acc_err( 'tg_slow', 'چند درخواست پشت سر هم فرستاده شد. یک ساعت دیگر دوباره امتحان کنید.', 429 );
	}
	$email = sanitize_email( (string) $req['email'] );
	$u     = is_email( $email ) ? get_user_by( 'email', $email ) : null;
	if ( $u && ! tg_acc_blocked( $u ) && function_exists( 'retrieve_password' ) ) {
		retrieve_password( $u->user_login );
	}
	// the same answer either way, so nobody can test which e-mails have accounts
	return array( 'ok' => true );
}

function tg_acc_rest_sms_send( WP_REST_Request $req ) {
	if ( ! tg_acc_sms_on() ) {
		return tg_acc_err( 'tg_nosms', 'ورود با پیامک هنوز راه‌اندازی نشده است؛ با ایمیل وارد شوید.', 503 );
	}
	$m = tg_acc_mobile( (string) $req['mobile'] );
	if ( ! $m ) {
		return tg_acc_err( 'tg_mobile', 'شمارهٔ موبایل درست نیست؛ مثل ۰۹۱۲۱۲۳۴۵۶۷.' );
	}
	$attach = (bool) $req['attach']; // adding a number to the signed-in account
	if ( $attach && ! is_user_logged_in() ) {
		return tg_acc_err( 'tg_auth', 'اول وارد حساب شوید.', 401 );
	}
	$other = tg_acc_user_by_mobile( $m );
	if ( $attach && $other && get_current_user_id() !== $other->ID ) {
		return tg_acc_err( 'tg_taken', 'این شماره به حساب دیگری وصل است.', 409 );
	}
	if ( ! $attach && ! $other && ! tg_acc_settings()['register'] ) {
		return tg_acc_err( 'tg_closed', 'ثبت‌نام تازه فعلاً بسته است.', 403 );
	}
	if ( ! tg_acc_limit( 'sms', 8, HOUR_IN_SECONDS ) ) {
		return tg_acc_err( 'tg_slow', 'از این اتصال چند کد پشت سر هم خواسته شد. یک ساعت دیگر دوباره امتحان کنید.', 429 );
	}
	$key  = tg_acc_otp_key( $m );
	$prev = get_transient( $key );
	if ( is_array( $prev ) && $prev['sent'] > time() - 60 ) {
		return tg_acc_err( 'tg_wait', 'کد قبلی کمتر از یک دقیقه پیش فرستاده شد. کمی صبر کنید.', 429 );
	}
	$code = (string) random_int( 10000, 99999 );
	if ( ! tg_acc_sms_send( $m, $code ) ) {
		return tg_acc_err( 'tg_smsfail', 'فرستادن پیامک ممکن نشد. چند دقیقهٔ دیگر دوباره تلاش کنید یا با ایمیل وارد شوید.', 502 );
	}
	set_transient( $key, array( 'hash' => wp_hash_password( $code ), 'sent' => time(), 'tries' => 0, 'n' => ( is_array( $prev ) ? $prev['n'] : 0 ) + 1 ), 5 * MINUTE_IN_SECONDS );
	return array( 'ok' => true, 'known' => (bool) $other, 'wait' => 60, 'length' => 5 );
}

function tg_acc_rest_sms_verify( WP_REST_Request $req ) {
	$m    = tg_acc_mobile( (string) $req['mobile'] );
	$code = preg_replace( '/\D/', '', strtr( (string) $req['code'], array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ), str_split( '0123456789' ) ) ) );
	$key  = tg_acc_otp_key( $m );
	$otp  = $m ? get_transient( $key ) : false;
	if ( ! is_array( $otp ) ) {
		return tg_acc_err( 'tg_expired', 'کد منقضی شده است. کد تازه بخواهید.', 410 );
	}
	if ( $otp['tries'] >= 5 ) {
		delete_transient( $key );
		if ( function_exists( 'takht_audit' ) ) { takht_audit( 'auth', 'code_tries', 'کد ورود چند بار اشتباه وارد شد (پیامک)', array( 'level' => 4, 'user_id' => 0, 'security' => true, 'meta' => array( 'برای' => substr( (string) $m, 0, 4 ) . '•••' . substr( (string) $m, -2 ) ) ) ); } // «گزارش رویدادها»
		return tg_acc_err( 'tg_tries', 'چند بار کد اشتباه وارد شد. کد تازه بخواهید.', 429 );
	}
	if ( ! wp_check_password( $code, $otp['hash'] ) ) {
		$otp['tries']++;
		set_transient( $key, $otp, 5 * MINUTE_IN_SECONDS );
		if ( function_exists( 'takht_audit' ) ) { takht_audit( 'auth', 'code_wrong', 'کد ورود اشتباه (پیامک)', array( 'level' => 3, 'user_id' => 0, 'security' => true, 'meta' => array( 'برای' => substr( (string) $m, 0, 4 ) . '•••' . substr( (string) $m, -2 ) ) ) ); } // «گزارش رویدادها»
		return tg_acc_err( 'tg_code', 'کد درست نیست. ' . ( 5 - $otp['tries'] > 0 ? tg_fa( 5 - $otp['tries'] ) . ' بار دیگر می‌توانید امتحان کنید.' : '' ), 403 );
	}
	delete_transient( $key );
	if ( $req['attach'] ) {
		if ( ! is_user_logged_in() ) {
			return tg_acc_err( 'tg_auth', 'اول وارد حساب شوید.', 401 );
		}
		update_user_meta( get_current_user_id(), 'tg_mobile', $m );
		return array( 'ok' => true, 'user' => tg_acc_public() );
	}
	$u = tg_acc_user_by_mobile( $m );
	if ( $u && tg_acc_blocked( $u ) ) {
		return tg_acc_err( 'tg_blocked', 'این حساب از طرف مدیر سایت بسته شده است.', 403 );
	}
	$created = false;
	if ( ! $u ) {
		$u = tg_acc_create( mb_substr( sanitize_text_field( (string) $req['name'] ), 0, 60 ), '', $m );
		if ( is_wp_error( $u ) ) {
			return tg_acc_err( 'tg_fail', 'ساختن حساب ممکن نشد. کمی بعد دوباره تلاش کنید.', 500 );
		}
		$created = true;
	}
	return array_merge( tg_acc_signin( $u ), array( 'created' => $created ) );
}

/* ---------- the login-code e-mail (2026-11-28, owner: «صفحه‌اش باید خیلی قشنگ‌تر باشه … به پوشهٔ اسپم نره») ----------
   A designed HTML message (tables + inline styles: what mail apps render) with a plain-text copy beside it (multipart:
   HTML-only mail scores worse), sent from «جام تخت جمشید <no-reply@domain>» instead of «WordPress <wordpress@…>».
   The domain's SPF and DKIM already pass on the host; DMARC is the owner's to add in cPanel → Email Deliverability. */

/* 2026-11-30 (owner: «کد ورود با info@takhtejamshidcup.com ارسال شه که اسپم نشه»): outgoing mail settings, option
   `takht_mail` (panel «ساختار سایت ← کاربران سایت ← ایمیل خروجی»). The sender is a real mailbox (info@ by default) and
   is also the envelope sender (Return-Path), so SPF lines up with the From domain for DMARC — with PHP's mail() the
   envelope was the cPanel account on the host. With `smtp` on, mail goes through the mailbox itself (authenticated SMTP,
   password typed by the OWNER in the panel, never sent back to the browser). If SMTP fails, the same message is sent at
   once with the host's normal mail(), so a login code is never lost; the failure stays in «گزارش رویدادها». */
function tg_mail_settings() {
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$s    = get_option( 'takht_mail', array() );
	$s    = wp_parse_args(
		is_array( $s ) ? $s : array(),
		array(
			'from'   => 'info@' . $host,
			'name'   => get_bloginfo( 'name' ),
			'smtp'   => false,
			'host'   => 'mail.' . $host,
			'port'   => 465,
			'secure' => 'ssl',   // ssl (465) | tls (587) | '' (25, no encryption)
			'user'   => '',      // empty = the sender address
			'pass'   => '',
		)
	);
	if ( ! is_email( $s['from'] ) ) {
		$s['from'] = 'info@' . $host;
	}
	return $s;
}

function tg_mail_smtp_on( $s = null ) {
	$s = $s ?: tg_mail_settings();
	return ! empty( $s['smtp'] ) && '' !== trim( (string) $s['host'] ) && '' !== (string) $s['pass'];
}

function tg_acc_mail_from() {
	$s = tg_mail_settings();
	return array( $s['from'], $s['name'] ?: get_bloginfo( 'name' ) );
}

// Every mail WordPress sends with its default sender (password reset, notices, shop orders) leaves as
// «جام تخت جمشید <info@…>» too (also the old no-reply@ default); a sender a plugin set on purpose is left alone.
add_filter( 'wp_mail_from', function ( $f ) {
	return ( 0 === strpos( (string) $f, 'wordpress@' ) || 0 === strpos( (string) $f, 'no-reply@' ) ) ? tg_acc_mail_from()[0] : $f;
} );

add_action( 'phpmailer_init', function ( $pm ) {
	$s = tg_mail_settings();
	if ( 0 === strcasecmp( (string) $pm->From, (string) $s['from'] ) ) {
		$pm->Sender = $s['from']; // envelope sender = the mailbox (bounces come back to it; SPF aligns)
	}
	if ( ! empty( $GLOBALS['tg_mail_plain'] ) || ! tg_mail_smtp_on( $s ) ) {
		return;
	}
	$pm->isSMTP();
	$pm->Host       = trim( (string) $s['host'] );
	$pm->Port       = (int) $s['port'] ?: 465;
	$pm->SMTPSecure = in_array( $s['secure'], array( 'ssl', 'tls' ), true ) ? $s['secure'] : '';
	$pm->SMTPAutoTLS = 'tls' === $s['secure'];
	$pm->SMTPAuth   = true;
	$pm->Username   = trim( (string) $s['user'] ) ?: $s['from'];
	$pm->Password   = (string) $s['pass'];
	$pm->Timeout    = 12;
	$GLOBALS['tg_mail_via_smtp'] = true;
}, 99 );

// SMTP failed → send the very same message (body, plain-text copy, recipients) with the host's mail().
add_action( 'wp_mail_failed', function ( $err ) {
	global $phpmailer;
	if ( empty( $GLOBALS['tg_mail_via_smtp'] ) || ! empty( $GLOBALS['tg_mail_no_fallback'] ) || ! ( $phpmailer instanceof PHPMailer\PHPMailer\PHPMailer ) ) {
		return;
	}
	$GLOBALS['tg_mail_via_smtp'] = false;
	try {
		$phpmailer->smtpClose();
		$phpmailer->isMail();
		$ok = $phpmailer->send();
	} catch ( Exception $e ) {
		$ok = false;
	}
	$GLOBALS['tg_mail_fallback_ok'] = $ok;
	if ( function_exists( 'takht_audit' ) ) {
		takht_audit( 'mail', $ok ? 'smtp_fallback' : 'smtp_fallback_failed', $ok ? 'SMTP جواب نداد؛ ایمیل با روش عادی سرور فرستاده شد' : 'SMTP جواب نداد و روش عادی سرور هم ایمیل را نفرستاد', array( 'level' => $ok ? 3 : 4, 'meta' => array( 'خطای SMTP' => mb_substr( $err->get_error_message(), 0, 200 ) ) ) );
	}
}, 5 );
add_action( 'wp_mail_succeeded', function () {
	$GLOBALS['tg_mail_via_smtp'] = false;
} );
add_filter( 'wp_mail_from_name', function ( $n ) {
	return 'WordPress' === $n ? tg_acc_mail_from()[1] : $n;
} );

// One frame for all account mails: dark header with the logo, white sheet, quiet footer. $mid = the centred block.
function tg_acc_mail_layout( $email, $pre, $title, $lead, $mid, $after, $why ) {
	/* Round 3 (2026-11-28, owner: background in the site's colours, moving, attractive; 21st.dev for the mail system).
	   Mail apps run no code and most ignore CSS animation, so the motion is in GIFs drawn from the 21st.dev «Sparkles Title»
	   (uilayout.contact, id 26153, code retrieved 2026-11-28: three-layer glowing line, twinkling particles fading to the
	   sides, faint grid) in the site's ink and gold with its own fonts:
	   assets/img/mail-head.gif (900×300, 16 frames: light sweeping over «جام تخت جمشید» in Nastaliq, sparkles under the
	   line) and mail-bg.gif (240×240 tile, twinkling gold points on ink) as the page background. Apple Mail / iOS also
	   get a slow CSS glow. Gmail shows the GIFs; where pictures are blocked the dark colours and the gold name remain. */
	$site = get_bloginfo( 'name' );
	$home = home_url( '/' );
	$img  = get_template_directory_uri() . '/assets/img/';
	$ff   = "Vazirmatn,'Segoe UI',Tahoma,Arial,sans-serif";
	$link = function ( $url, $label ) {
		return '<a href="' . esc_url( $url ) . '" style="color:#e2bb55;text-decoration:none;font-weight:bold;">' . esc_html( $label ) . '</a>';
	};
	$nav  = array( $link( $home, 'صفحهٔ اول' ), $link( tg_url( 'archive' ), 'آرشیو' ) );
	if ( function_exists( 'tg_shop_url' ) ) {
		$nav[] = $link( tg_shop_url(), 'فروشگاه' );
	}
	$nav[] = $link( tg_acc_url(), 'حساب من' );
	$bg = 'background-color:#120d08;background-image:url(' . esc_url( $img . 'mail-bg.gif' ) . ');background-repeat:repeat;';
	return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="dark light"><meta name="supported-color-schemes" content="dark light"><title>' . esc_html( $title ) . '</title>'
		. '<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700;800&display=swap" rel="stylesheet">'
		. '<style>'
		. '@media (max-width:520px){.tg-pad{padding-left:20px !important;padding-right:20px !important}.tg-dg{width:38px !important;height:50px !important;font-size:26px !important}}'
		. '@keyframes tgGlow{0%,100%{background-position:0 0,50% 0}50%{background-position:0 0,50% 40px}}'
		. '@keyframes tgLine{0%{background-position:200% 0}100%{background-position:-200% 0}}'
		. '.tg-bg{background-image:url(' . esc_url( $img . 'mail-bg.gif' ) . '),radial-gradient(60% 40% at 50% 0,rgba(216,178,74,.28),rgba(216,178,74,0)) !important;animation:tgGlow 6s ease-in-out infinite}'
		. '.tg-rule{background:linear-gradient(90deg,rgba(216,178,74,0),#f8e3a0,rgba(216,178,74,0)) !important;background-size:200% 100% !important;animation:tgLine 3.5s linear infinite}'
		. '</style></head>'
		. '<body style="margin:0;padding:0;' . $bg . '">'
		. '<div style="display:none;max-height:0;overflow:hidden;">' . esc_html( $pre ) . '</div>'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="tg-bg" background="' . esc_url( $img . 'mail-bg.gif' ) . '" bgcolor="#120d08" style="' . $bg . '"><tr><td align="center" style="padding:30px 12px 26px;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fdf9ef;border-radius:22px;overflow:hidden;border:1px solid #6b5420;box-shadow:0 26px 60px -24px rgba(0,0,0,.9);font-family:' . $ff . ';direction:rtl;text-align:right;">'
		// the moving header (on ink, so a blocked picture still shows the name in gold)
		. '<tr><td style="background:#0e0a06;padding:0;line-height:0;" align="center"><a href="' . esc_url( $home ) . '" style="text-decoration:none;"><img src="' . esc_url( $img . 'mail-head.gif' ) . '" width="600" height="200" alt="' . esc_attr( $site ) . '" style="display:block;width:100%;max-width:600px;height:auto;border:0;color:#f1d27a;font:bold 24px ' . $ff . ';line-height:200px;text-align:center;background:#0e0a06;"></a></td></tr>'
		. '<tr><td class="tg-rule" style="height:3px;line-height:3px;font-size:0;background:#c9a24a;">&nbsp;</td></tr>'
		// title with a gold mark
		. '<tr><td class="tg-pad" style="padding:34px 40px 4px;">'
		. '<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="width:5px;background:#d8b24a;border-radius:3px;"></td><td style="padding-right:12px;font-family:' . $ff . ';font-size:24px;font-weight:800;color:#1c1509;line-height:34px;">' . esc_html( $title ) . '</td></tr></table>'
		. '<div style="font-family:' . $ff . ';font-size:16px;line-height:30px;color:#4a3f2c;padding-top:14px;">' . $lead . '</div>'
		. '</td></tr>'
		. '<tr><td align="center" class="tg-pad" style="padding:22px 40px 8px;">' . $mid . '</td></tr>'
		. '<tr><td class="tg-pad" style="padding:18px 40px 30px;font-family:' . $ff . ';font-size:14px;line-height:27px;color:#6b5f4b;">' . $after . '</td></tr>'
		// footer on ink
		. '<tr><td class="tg-pad" style="background:#16110b;padding:20px 40px;font-family:' . $ff . ';">'
		. '<div style="font-size:13px;line-height:26px;padding-bottom:10px;">' . implode( '<span style="color:#5a4a2c;">&nbsp;&nbsp;|&nbsp;&nbsp;</span>', $nav ) . '</div>'
		. '<div style="font-size:12px;line-height:22px;color:#a3957a;">این ایمیل به <span dir="ltr">' . esc_html( $email ) . '</span> فرستاده شد، ' . esc_html( $why ) . '</div>'
		. '</td></tr>'
		. '</table>'
		. '<div style="font-family:' . $ff . ';font-size:12px;color:#a3957a;padding-top:16px;">' . esc_html( $site ) . ' — ' . esc_html( wp_parse_url( $home, PHP_URL_HOST ) ) . '</div>'
		. '</td></tr></table></body></html>';
}

function tg_acc_mail_send( $email, $subject, $html, $text ) {
	list( $from, $name ) = tg_acc_mail_from();
	$alt = function ( $m ) use ( $text ) {
		$m->AltBody = $text;
	};
	add_action( 'phpmailer_init', $alt );
	$GLOBALS['tg_mail_fallback_ok'] = false;
	$ok = wp_mail( $email, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8', 'From: ' . $name . ' <' . $from . '>' ) );
	remove_action( 'phpmailer_init', $alt );
	return $ok || ! empty( $GLOBALS['tg_mail_fallback_ok'] ); // sent by the mail() fallback after an SMTP failure
}

function tg_acc_btn( $url, $label ) {
	return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;"><tr><td style="border-radius:12px;background:#c9a24a;background-image:linear-gradient(180deg,#f1d27a,#c9a24a);box-shadow:0 8px 18px -10px rgba(120,85,20,.8);"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:14px 34px;font-family:Vazirmatn,\'Segoe UI\',Tahoma,sans-serif;font-size:16px;font-weight:800;color:#2a1e08;text-decoration:none;">' . esc_html( $label ) . '</a></td></tr></table>';
}

function tg_acc_mail_code( $email, $code, $known ) {
	$site = get_bloginfo( 'name' );
	$lead = $known ? 'برای ورود به حسابتان در ' . esc_html( $site ) . ' این کد را در صفحهٔ ورود بنویسید:' : 'برای ساختن حساب و ورود به ' . esc_html( $site ) . ' این کد را در صفحهٔ ورود بنویسید:';
	$cells = '';
	foreach ( str_split( $code ) as $dg ) {
		$cells .= '<td style="padding:0 4px;"><div class="tg-dg" style="width:48px;height:60px;line-height:60px;border-radius:12px;background:#fbf4e0;border:1px solid #e3c77a;box-shadow:inset 0 -3px 0 #f0dfb0;text-align:center;font-family:\'Segoe UI\',Arial,sans-serif;font-size:30px;font-weight:700;color:#6e5012;">' . $dg . '</div></td>';
	}
	$mid  = '<table role="presentation" dir="ltr" cellpadding="0" cellspacing="0" style="margin:0 auto;"><tr>' . $cells . '</tr></table>'
		. '<div style="padding-top:20px;">' . tg_acc_btn( tg_acc_url() . '#otp-' . $code, 'کپی کد ورود' ) . '</div>'
		. '<div style="font-family:Vazirmatn,\'Segoe UI\',Tahoma,sans-serif;font-size:12px;line-height:22px;color:#a08f6c;padding-top:10px;">صفحه‌ای از سایت باز می‌شود که کد را کپی می‌کند؛ اگر صفحهٔ ورود در همان مرورگر باز باشد، کد خودش آن‌جا نوشته می‌شود.</div>';
	$aft  = 'این کد تا <b>۱۰ دقیقه</b> معتبر است و فقط یک بار کار می‌کند.<br>اگر شما درخواست ورود نداده‌اید، این ایمیل را نادیده بگیرید؛ بدون این کد کسی وارد حساب شما نمی‌شود.';
	$html = tg_acc_mail_layout( $email, 'کد ورود شما آماده است؛ تا ۱۰ دقیقه معتبر است.', 'کد ورود شما', $lead, $mid, $aft, 'چون در سایت با این نشانی درخواست کد ورود شد.' );
	$text = "کد ورود شما به {$site}: {$code}\n\nاین کد تا ۱۰ دقیقه معتبر است و فقط یک بار کار می‌کند.\nاگر شما درخواست ورود نداده‌اید، این ایمیل را نادیده بگیرید.\n\n" . home_url( '/' );
	return tg_acc_mail_send( $email, 'کد ورود به ' . $site, $html, $text ); // 2026-11-28 (owner): the code is not in the subject
}

// WordPress's own "reset your password" mail in the same frame, with a button (the link is WordPress's own).
add_filter( 'retrieve_password_notification_email', function ( $m, $key, $login, $user ) {
	$url  = network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $login ), 'login' );
	$site = get_bloginfo( 'name' );
	$text = "برای گذاشتن رمز تازه در {$site} این نشانی را باز کنید:\n{$url}\n\nاگر شما درخواست نداده‌اید، این ایمیل را نادیده بگیرید؛ رمز فعلی شما عوض نمی‌شود.";
	$m['message'] = tg_acc_mail_layout( $user->user_email, 'برای گذاشتن رمز تازه روی دکمه بزنید', 'رمز تازه', 'کسی (احتمالاً خودتان) خواسته رمز حساب شما در ' . esc_html( $site ) . ' عوض شود. برای گذاشتن رمز تازه روی دکمه بزنید:', tg_acc_btn( $url, 'گذاشتن رمز تازه' ), 'اگر شما درخواست نداده‌اید، این ایمیل را نادیده بگیرید؛ رمز فعلی شما عوض نمی‌شود.', 'چون برای این حساب درخواست رمز تازه شد.' );
	$m['subject'] = 'رمز تازه برای ' . $site;
	$m['headers'] = array( 'Content-Type: text/html; charset=UTF-8' );
	$once = function ( $pm ) use ( $text, &$once ) {
		$pm->AltBody = $text;
		remove_action( 'phpmailer_init', $once );
	};
	add_action( 'phpmailer_init', $once );
	return $m;
}, 10, 4 );

function tg_acc_mail_welcome( $email, $name ) {
	$site = get_bloginfo( 'name' );
	$hi   = $name ? 'سلام ' . esc_html( $name ) . '، ' : 'سلام، ';
	$lead = $hi . 'حساب شما در ' . esc_html( $site ) . ' ساخته شد. از این به بعد می‌توانید مقاله‌ها را نشان کنید، از همان جایی که خواندن را رها کرده‌اید ادامه دهید و نظر بنویسید.';
	$html = tg_acc_mail_layout( $email, 'حساب شما ساخته شد', 'خوش آمدید', $lead, tg_acc_btn( tg_acc_url(), 'رفتن به حساب من' ), 'اگر این حساب را شما نساخته‌اید، این ایمیل را نادیده بگیرید.', 'چون با این نشانی در سایت حساب ساخته شد.' );
	$text = "سلام {$name}،\n\nحساب شما در {$site} ساخته شد.\nصفحهٔ حساب شما: " . tg_acc_url() . "\n\nاگر این حساب را شما نساخته‌اید، این ایمیل را نادیده بگیرید.";
	return tg_acc_mail_send( $email, 'خوش آمدید به ' . $site, $html, $text );
}

/* ---------- one-time code by e-mail (2026-11-28, owner: sign-in like the 21st.dev «Magic Link and OTP Code Login
   Form» — no password: e-mail → 6-digit code → in; a new address gets an account) ---------- */

function tg_acc_rest_email_send( WP_REST_Request $req ) {
	$email = sanitize_email( (string) $req['email'] );
	if ( ! is_email( $email ) ) {
		return tg_acc_err( 'tg_email', 'ایمیل درست نیست؛ مثل name@example.com.' );
	}
	$u = get_user_by( 'email', $email );
	if ( $u && tg_acc_blocked( $u ) ) {
		return tg_acc_err( 'tg_blocked', 'این حساب از طرف مدیر سایت بسته شده است.', 403 );
	}
	if ( ! $u && ! tg_acc_settings()['register'] ) {
		return tg_acc_err( 'tg_closed', 'ثبت‌نام تازه فعلاً بسته است.', 403 );
	}
	if ( ! tg_acc_limit( 'mail', 8, HOUR_IN_SECONDS ) ) {
		return tg_acc_err( 'tg_slow', 'از این اتصال چند کد پشت سر هم خواسته شد. یک ساعت دیگر دوباره امتحان کنید.', 429 );
	}
	$key  = tg_acc_otp_key( 'mail:' . strtolower( $email ) );
	$prev = get_transient( $key );
	if ( is_array( $prev ) && $prev['sent'] > time() - 30 ) {
		return tg_acc_err( 'tg_wait', 'کد قبلی همین چند لحظه پیش فرستاده شد. کمی صبر کنید.', 429 );
	}
	$code = (string) random_int( 100000, 999999 );
	$pre = apply_filters( 'tg_acc_mail_pre', null, $email, $code ); // tests can answer instead of wp_mail
	$ok  = null !== $pre ? (bool) $pre : tg_acc_mail_code( $email, $code, (bool) $u );
	if ( ! $ok ) {
		return tg_acc_err( 'tg_mailfail', 'فرستادن ایمیل ممکن نشد. کمی بعد دوباره تلاش کنید یا با رمز وارد شوید.', 502 );
	}
	set_transient( $key, array( 'hash' => wp_hash_password( $code ), 'sent' => time(), 'tries' => 0 ), 10 * MINUTE_IN_SECONDS );
	return array( 'ok' => true, 'known' => (bool) $u, 'wait' => 30, 'length' => 6 );
}

function tg_acc_rest_email_verify( WP_REST_Request $req ) {
	$email = sanitize_email( (string) $req['email'] );
	$code  = preg_replace( '/\D/', '', strtr( (string) $req['code'], array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ), str_split( '0123456789' ) ) ) );
	$key   = tg_acc_otp_key( 'mail:' . strtolower( $email ) );
	$otp   = is_email( $email ) ? get_transient( $key ) : false;
	if ( ! is_array( $otp ) ) {
		return tg_acc_err( 'tg_expired', 'کد منقضی شده است. کد تازه بخواهید.', 410 );
	}
	if ( $otp['tries'] >= 5 ) {
		delete_transient( $key );
		if ( function_exists( 'takht_audit' ) ) { takht_audit( 'auth', 'code_tries', 'کد ورود چند بار اشتباه وارد شد (ایمیل)', array( 'level' => 4, 'user_id' => 0, 'security' => true, 'meta' => array( 'برای' => takht_audit_mask_email( $email ) ) ) ); } // «گزارش رویدادها»
		return tg_acc_err( 'tg_tries', 'چند بار کد اشتباه وارد شد. کد تازه بخواهید.', 429 );
	}
	if ( ! wp_check_password( $code, $otp['hash'] ) ) {
		$otp['tries']++;
		set_transient( $key, $otp, 10 * MINUTE_IN_SECONDS );
		if ( function_exists( 'takht_audit' ) ) { takht_audit( 'auth', 'code_wrong', 'کد ورود اشتباه (ایمیل)', array( 'level' => 3, 'user_id' => 0, 'security' => true, 'meta' => array( 'برای' => takht_audit_mask_email( $email ) ) ) ); } // «گزارش رویدادها»
		return tg_acc_err( 'tg_code', 'کد درست نیست. ' . ( 5 - $otp['tries'] > 0 ? tg_fa( 5 - $otp['tries'] ) . ' بار دیگر می‌توانید امتحان کنید.' : '' ), 403 );
	}
	delete_transient( $key );
	$u = get_user_by( 'email', $email );
	if ( $u && tg_acc_blocked( $u ) ) {
		return tg_acc_err( 'tg_blocked', 'این حساب از طرف مدیر سایت بسته شده است.', 403 );
	}
	$created = false;
	if ( ! $u ) {
		$u = tg_acc_create( '', $email );
		if ( is_wp_error( $u ) ) {
			return tg_acc_err( 'tg_fail', 'ساختن حساب ممکن نشد. کمی بعد دوباره تلاش کنید.', 500 );
		}
		update_user_meta( $u->ID, 'tg_joined_via', 'code' );
		$created = true;
	}
	update_user_meta( $u->ID, 'tg_email_ok', 1 ); // the address is proven by the code
	return array_merge( tg_acc_signin( $u ), array( 'created' => $created ) );
}

function tg_acc_rest_logout() {
	wp_logout();
	return array( 'ok' => true );
}

function tg_acc_rest_profile( WP_REST_Request $req ) {
	$u    = wp_get_current_user();
	$name = mb_substr( sanitize_text_field( (string) $req['name'] ), 0, 60 );
	$data = array( 'ID' => $u->ID );
	if ( null !== $req['name'] ) {
		if ( mb_strlen( $name ) < 2 ) {
			return tg_acc_err( 'tg_name', 'نام دست‌کم دو حرف باشد.' );
		}
		$data += array( 'display_name' => $name, 'nickname' => $name, 'first_name' => $name );
	}
	if ( null !== $req['email'] ) {
		$email = sanitize_email( (string) $req['email'] );
		if ( '' !== $email && ! is_email( $email ) ) {
			return tg_acc_err( 'tg_email', 'ایمیل درست نیست.' );
		}
		$owner = $email ? email_exists( $email ) : false;
		if ( $owner && (int) $owner !== $u->ID ) {
			return tg_acc_err( 'tg_taken', 'این ایمیل به حساب دیگری وصل است.', 409 );
		}
		$data['user_email'] = $email;
	}
	$r = wp_update_user( $data );
	if ( is_wp_error( $r ) ) {
		return tg_acc_err( 'tg_fail', 'ذخیره ممکن نشد.', 500 );
	}
	return array( 'ok' => true, 'user' => tg_acc_public( get_user_by( 'id', $u->ID ) ) );
}

/** Joined by SMS and never chose a password: the password form asks no current password. */
function tg_acc_has_password( $uid ) {
	return ! ( in_array( get_user_meta( $uid, 'tg_joined_via', true ), array( 'sms', 'code', 'google' ), true ) && ! get_user_meta( $uid, 'tg_pass_set', true ) );
}

function tg_acc_rest_password( WP_REST_Request $req ) {
	$u   = wp_get_current_user();
	$new = (string) $req['new'];
	$has = tg_acc_has_password( $u->ID );
	if ( $has && ! wp_check_password( (string) $req['current'], $u->user_pass, $u->ID ) ) {
		return tg_acc_err( 'tg_wrong', 'رمز فعلی درست نیست.', 403 );
	}
	if ( strlen( $new ) < 8 || ! preg_match( '/\d/', $new ) || ! preg_match( '/[^\d\s]/u', $new ) ) {
		return tg_acc_err( 'tg_pass', 'رمز تازه باید دست‌کم ۸ نویسه و شامل عدد و حرف باشد.' );
	}
	wp_set_password( $new, $u->ID ); // signs out every session…
	update_user_meta( $u->ID, 'tg_pass_set', 1 );
	return tg_acc_signin( get_user_by( 'id', $u->ID ) ); // …so sign this one back in
}

function tg_acc_rest_delete( WP_REST_Request $req ) {
	$u = wp_get_current_user();
	if ( ! tg_acc_is_member( $u ) ) {
		return tg_acc_err( 'tg_staff', 'حساب مدیران از این‌جا حذف نمی‌شود.', 403 );
	}
	if ( 'حذف' !== trim( (string) $req['confirm'] ) ) {
		return tg_acc_err( 'tg_confirm', 'برای تأیید، کلمهٔ «حذف» را بنویسید.' );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	// the member's comments stay (anonymised by WordPress); orders keep their contact details for the shop
	wp_logout();
	wp_delete_user( $u->ID );
	return array( 'ok' => true );
}

function tg_acc_rest_save( WP_REST_Request $req ) {
	$t  = 'v' === $req['type'] ? 'v' : 'p';
	$id = 'v' === $t ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $req['id'] ) : absint( $req['id'] );
	if ( ! $id || ( 'p' === $t && 'publish' !== get_post_status( $id ) ) ) {
		return tg_acc_err( 'tg_none', 'این مطلب پیدا نشد.', 404 );
	}
	$uid   = get_current_user_id();
	$saves = array_values( array_filter( (array) get_user_meta( $uid, 'tg_saves', true ), fn( $x ) => is_array( $x ) && ! ( ( $x['t'] ?? '' ) === $t && (string) ( $x['id'] ?? '' ) === (string) $id ) ) );
	if ( $req['on'] ) {
		array_unshift( $saves, array( 't' => $t, 'id' => $id, 'at' => time() ) );
	}
	update_user_meta( $uid, 'tg_saves', array_slice( $saves, 0, 500 ) );
	return array( 'ok' => true, 'on' => (bool) $req['on'], 'count' => count( $saves ) );
}

function tg_acc_rest_progress( WP_REST_Request $req ) {
	$id  = absint( $req['id'] );
	$pct = max( 0, min( 100, (int) $req['pct'] ) );
	if ( ! $id || 'post' !== get_post_type( $id ) ) {
		return array( 'ok' => false );
	}
	$uid  = get_current_user_id();
	$hist = array_values( array_filter( (array) get_user_meta( $uid, 'tg_hist', true ), fn( $x ) => is_array( $x ) && (int) ( $x['id'] ?? 0 ) !== $id ) );
	array_unshift( $hist, array( 'id' => $id, 'at' => time(), 'pct' => $pct ) );
	update_user_meta( $uid, 'tg_hist', array_slice( $hist, 0, 80 ) );
	return array( 'ok' => true );
}

function tg_acc_rest_hist_clear() {
	delete_user_meta( get_current_user_id(), 'tg_hist' );
	return array( 'ok' => true );
}

/* 2026-11-28 (owner: «حذف سفارش و لغو فرایند سفارش … صفحهٔ اکانت خیلی پرآپشن‌تر») ---------------------------------- */

function tg_acc_rest_hist_remove( WP_REST_Request $req ) {
	$uid  = get_current_user_id();
	$id   = (int) $req['id'];
	$hist = array_values( array_filter( (array) get_user_meta( $uid, 'tg_hist', true ), fn( $h ) => is_array( $h ) && (int) ( $h['id'] ?? 0 ) !== $id ) );
	update_user_meta( $uid, 'tg_hist', $hist );
	return array( 'ok' => true, 'left' => count( $hist ) );
}

/** States in which the buyer may still call an order off themselves (nothing paid or reported yet). */
function tg_acc_order_cancellable( $state ) {
	return in_array( (string) $state, array( '', 'new', 'await', 'contacted' ), true );
}

/** States after which the buyer may take an order off their own list (it stays in the shop's records). */
function tg_acc_order_hideable( $state ) {
	return in_array( (string) $state, array( 'cancelled', 'sent' ), true );
}

function tg_acc_rest_order_cancel( WP_REST_Request $req ) {
	$id = (int) $req['id'];
	if ( ! tg_acc_owns_order( $id ) ) {
		return tg_acc_err( 'tg_order', 'این سفارش پیدا نشد.', 404 );
	}
	$state = (string) get_post_meta( $id, '_tr_state', true );
	if ( 'cancelled' === $state ) {
		return array( 'ok' => true, 'state' => 'cancelled' );
	}
	if ( ! tg_acc_order_cancellable( $state ) ) {
		return tg_acc_err( 'tg_late', 'reported' === $state ? 'رسید واریز این سفارش فرستاده شده است؛ برای لغو با فروشگاه تماس بگیرید تا مبلغ برگردانده شود.' : 'این سفارش دیگر از این‌جا لغو نمی‌شود؛ با فروشگاه تماس بگیرید.', 409 );
	}
	update_post_meta( $id, '_tr_state', 'cancelled' );
	update_post_meta( $id, '_tr_cancel', array( 'by' => 'buyer', 'at' => time(), 'why' => mb_substr( sanitize_text_field( (string) $req['why'] ), 0, 200 ) ) );
	if ( function_exists( 'tg_shop_hold_drop' ) ) {
		tg_shop_hold_drop( (string) get_post_meta( $id, '_tr_item', true ), $id ); // the item is free for others again
	}
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'order', $id, 'سفارش به دست خریدار لغو شد' );
	}
	do_action( 'takht_order_cancelled', $id, mb_substr( sanitize_text_field( (string) $req['why'] ), 0, 200 ) ); // the staff's bell: mu-plugins/takht-panel/notes.php
	return array( 'ok' => true, 'state' => 'cancelled' );
}

function tg_acc_rest_order_hide( WP_REST_Request $req ) {
	$id = (int) $req['id'];
	if ( ! tg_acc_owns_order( $id ) ) {
		return tg_acc_err( 'tg_order', 'این سفارش پیدا نشد.', 404 );
	}
	if ( ! tg_acc_order_hideable( get_post_meta( $id, '_tr_state', true ) ) ) {
		return tg_acc_err( 'tg_open', 'سفارشی را که هنوز باز است نمی‌شود از فهرست برداشت؛ اول آن را لغو کنید.', 409 );
	}
	add_post_meta( $id, '_tr_hidden_by', get_current_user_id() ); // only off this member's list; the shop keeps the order
	return array( 'ok' => true );
}

function tg_acc_rest_comment_withdraw( WP_REST_Request $req ) {
	$c = get_comment( (int) $req['id'] );
	if ( ! $c || (int) $c->user_id !== get_current_user_id() ) {
		return tg_acc_err( 'tg_cmt', 'این نظر پیدا نشد.', 404 );
	}
	if ( '0' !== (string) $c->comment_approved ) {
		return tg_acc_err( 'tg_cmt', 'فقط نظری که هنوز منتظر تأیید است پس گرفته می‌شود.', 409 );
	}
	wp_trash_comment( $c->comment_ID ); // trash, not erased: WordPress empties it after 30 days
	return array( 'ok' => true );
}

/** Sign out everywhere else (other browsers and phones); this browser stays signed in. */
function tg_acc_rest_sessions() {
	wp_destroy_other_sessions();
	return array( 'ok' => true );
}

/** «دریافت اطلاعات من»: the member's own data as JSON. */
function tg_acc_rest_export() {
	$u   = wp_get_current_user();
	$uid = $u->ID;
	$out = array(
		'site'    => home_url( '/' ),
		'made'    => gmdate( 'c' ),
		'account' => array( 'name' => $u->display_name, 'email' => $u->user_email, 'mobile' => (string) get_user_meta( $uid, 'tg_mobile', true ), 'joined' => $u->user_registered ),
		'saves'   => array(),
		'history' => array(),
		'orders'  => array(),
		'comments' => array(),
	);
	foreach ( array_filter( (array) get_user_meta( $uid, 'tg_saves', true ), 'is_array' ) as $x ) {
		$out['saves'][] = 'v' === ( $x['t'] ?? 'p' ) ? array( 'video' => $x['id'], 'at' => gmdate( 'c', (int) ( $x['at'] ?? 0 ) ) ) : array( 'article' => get_the_title( (int) $x['id'] ), 'url' => get_permalink( (int) $x['id'] ), 'at' => gmdate( 'c', (int) ( $x['at'] ?? 0 ) ) );
	}
	foreach ( array_filter( (array) get_user_meta( $uid, 'tg_hist', true ), 'is_array' ) as $h ) {
		$out['history'][] = array( 'article' => get_the_title( (int) $h['id'] ), 'url' => get_permalink( (int) $h['id'] ), 'read' => (int) $h['pct'], 'at' => gmdate( 'c', (int) $h['at'] ) );
	}
	foreach ( tg_acc_orders( $uid, true ) as $o ) {
		$out['orders'][] = array( 'number' => $o->ID, 'title' => get_the_title( $o ), 'state' => (string) get_post_meta( $o->ID, '_tr_state', true ), 'amount' => (int) get_post_meta( $o->ID, '_tr_amount', true ), 'at' => get_post_time( 'c', true, $o ) );
	}
	foreach ( get_comments( array( 'user_id' => $uid, 'status' => 'all', 'number' => 500 ) ) as $c ) {
		$out['comments'][] = array( 'article' => get_the_title( (int) $c->comment_post_ID ), 'text' => $c->comment_content, 'at' => $c->comment_date_gmt );
	}
	return $out;
}

function tg_acc_rest_comment( WP_REST_Request $req ) {
	$u = wp_get_current_user();
	if ( ! tg_acc_settings()['comments'] && ! user_can( $u, 'edit_posts' ) ) {
		return tg_acc_err( 'tg_off', 'نظر دادن فعلاً بسته است.', 403 );
	}
	$post = get_post( absint( $req['post'] ) );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return tg_acc_err( 'tg_none', 'این مقاله پیدا نشد.', 404 );
	}
	$text = trim( wp_strip_all_tags( (string) $req['text'] ) );
	if ( mb_strlen( $text ) < 3 ) {
		return tg_acc_err( 'tg_short', 'نظر خیلی کوتاه است.' );
	}
	if ( mb_strlen( $text ) > 3000 ) {
		return tg_acc_err( 'tg_long', 'نظر بیش از ۳۰۰۰ نویسه است؛ کوتاه‌ترش کنید.' );
	}
	if ( ! tg_acc_limit( 'cmt', 10, HOUR_IN_SECONDS ) ) {
		return tg_acc_err( 'tg_slow', 'در یک ساعت گذشته چند نظر فرستاده‌اید. کمی بعد دوباره بفرستید.', 429 );
	}
	$parent = absint( $req['parent'] );
	if ( $parent ) {
		$pc = get_comment( $parent );
		if ( ! $pc || (int) $pc->comment_post_ID !== $post->ID || '1' !== (string) $pc->comment_approved ) {
			$parent = 0;
		}
	}
	$id = wp_insert_comment(
		array(
			'comment_post_ID'      => $post->ID,
			'comment_content'      => $text,
			'comment_parent'       => $parent,
			'user_id'              => $u->ID,
			'comment_author'       => $u->display_name,
			'comment_author_email' => $u->user_email,
			'comment_approved'     => user_can( $u, 'moderate_comments' ) ? 1 : 0, // members: always held for the owner
			'comment_type'         => 'comment',
			'comment_agent'        => '',
			'comment_author_IP'    => '',
		)
	);
	if ( ! $id ) {
		return tg_acc_err( 'tg_fail', 'ثبت نظر ممکن نشد.', 500 );
	}
	return array( 'ok' => true, 'held' => ! user_can( $u, 'moderate_comments' ) );
}

/* ------------------------------------------------------------------
   Orders: a signed-in buyer's orders carry their account
   ------------------------------------------------------------------ */

add_action( 'takht_order_received', function ( $id ) {
	$uid = get_current_user_id();
	if ( $uid ) {
		update_post_meta( $id, '_tr_user', $uid );
	}
}, 5 );

/** The member's orders: linked by account, or by the member's own verified mobile written as the contact. */
function tg_acc_orders( $uid, $all = false ) {
	$mobile = (string) get_user_meta( $uid, 'tg_mobile', true );
	$meta   = array( 'relation' => 'OR', array( 'key' => '_tr_user', 'value' => $uid ) );
	if ( $mobile ) {
		$meta[] = array( 'key' => '_tr_contact', 'value' => array( $mobile, tg_fa( $mobile ) ), 'compare' => 'IN' );
	}
	$list = get_posts(
		array(
			'post_type'      => 'takht_report',
			'post_status'    => array( 'pending', 'private', 'publish', 'draft' ),
			'posts_per_page' => 50,
			'meta_query'     => array( 'relation' => 'AND', array( 'key' => '_tr_kind', 'value' => 'order' ), $meta ), // phpcs:ignore
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	return $all ? $list : array_values( array_filter( $list, fn( $o ) => ! in_array( (string) $uid, array_map( 'strval', (array) get_post_meta( $o->ID, '_tr_hidden_by' ) ), true ) ) );
}

/** May the signed-in member open this order's payment step (without the e-mailed token)? */
function tg_acc_owns_order( $order_id ) {
	$uid = get_current_user_id();
	if ( ! $uid ) {
		return false;
	}
	foreach ( tg_acc_orders( $uid, true ) as $o ) {
		if ( (int) $o->ID === (int) $order_id ) {
			return true;
		}
	}
	return false;
}

/* ------------------------------------------------------------------
   /account/ page
   ------------------------------------------------------------------ */

add_action( 'init', function () {
	add_rewrite_rule( '^account/?$', 'index.php?tg_account=1', 'top' );
	if ( get_option( 'tg_account_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'tg_account_rewrite', '1' );
	}
} );
add_filter( 'query_vars', function ( $v ) {
	$v[] = 'tg_account';
	return $v;
} );
function tg_is_account() {
	return '1' === (string) get_query_var( 'tg_account' );
}
add_action( 'pre_get_posts', function ( $q ) {
	if ( $q->is_main_query() && '1' === (string) $q->get( 'tg_account' ) ) {
		$q->is_home = false;
		$q->set( 'posts_per_page', 1 );
		$q->set( 'no_found_rows', true );
	}
} );
add_filter( 'template_include', fn( $t ) => tg_is_account() ? get_template_directory() . '/account.php' : $t );
add_filter( 'body_class', fn( $c ) => tg_is_account() ? array_merge( array_diff( $c, array( 'home', 'blog' ) ), array( 'tg-account-page' ) ) : $c );
add_filter( 'document_title_parts', function ( $p ) {
	if ( tg_is_account() ) {
		$p['title'] = is_user_logged_in() ? 'حساب من' : 'ورود و ثبت‌نام';
	}
	return $p;
} );
add_action( 'wp_head', function () {
	if ( tg_is_account() ) {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";
	}
}, 1 );
add_filter( 'tg_reader_og_enabled', fn( $on ) => tg_is_account() ? false : $on );
add_action( 'template_redirect', function () {
	if ( tg_is_account() ) {
		nocache_headers();
	}
} );

/* ------------------------------------------------------------------
   Sign in with Google (2026-11-28, owner: «دکمهٔ ورود با gmail»). OAuth 2.0 code flow on the server:
   GET account/google?back=URL → Google's consent page → back here with ?code&state → the code is exchanged at
   oauth2.googleapis.com/token (with the secret, server to server) → the id_token from that answer gives the e-mail
   (taken only when Google says it is verified) → that member signs in, or a new member is made. The state is random,
   kept 10 minutes and tied to a cookie of this browser. Staff accounts are refused (they keep wp-login.php).
   ------------------------------------------------------------------ */

function tg_acc_google_msg( $c ) {
	$m = array(
		'off'     => 'ورود با گوگل فعلاً خاموش است.',
		'cancel'  => 'ورود با گوگل نیمه‌کاره ماند. دوباره امتحان کنید یا با ایمیل وارد شوید.',
		'state'   => 'صفحهٔ ورود کهنه شده بود. یک بار دیگر روی «ورود با گوگل» بزنید.',
		'fail'    => 'پاسخ گوگل نرسید. کمی بعد دوباره امتحان کنید یا با ایمیل وارد شوید.',
		'email'   => 'گوگل ایمیل تأییدشده‌ای برای این حساب نداد. با ایمیل یا پیامک وارد شوید.',
		'blocked' => 'این حساب از طرف مدیر سایت بسته شده است.',
		'closed'  => 'ثبت‌نام تازه فعلاً بسته است.',
		'staff'   => 'حساب‌های مدیر سایت از صفحهٔ ورود وردپرس وارد می‌شوند.',
	);
	return $m[ $c ] ?? '';
}

function tg_acc_google_fail( $c ) {
	if ( function_exists( 'takht_audit' ) && ! in_array( $c, array( 'cancel', 'off' ), true ) ) {
		takht_audit( 'auth', 'google_fail', 'ورود با گوگل ناموفق: ' . $c, array( 'level' => 'blocked' === $c ? 3 : 2, 'user_id' => 0, 'security' => true ) );
	}
	wp_safe_redirect( add_query_arg( 'tg_g', $c, home_url( '/account/' ) ) );
	exit;
}

function tg_acc_google_cookie( $v, $ttl ) {
	setcookie( 'tg_gstate', $v, array( 'expires' => time() + $ttl, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
}

function tg_acc_rest_google( WP_REST_Request $req ) {
	$s = tg_acc_settings();
	if ( ! tg_acc_google_on( $s ) ) {
		tg_acc_google_fail( 'off' );
	}
	$code  = (string) $req['code'];
	$state = preg_replace( '/[^A-Za-z0-9]/', '', (string) $req['state'] );
	$gerr  = (string) ( $req['error'] ?? '' ) . ( isset( $_GET['error'] ) ? 'x' : '' ); // phpcs:ignore WordPress.Security.NonceVerification -- Google's answer
	if ( '' === $code && '' === $state && '' === $gerr ) { // start
		if ( ! tg_acc_limit( 'google', 20, HOUR_IN_SECONDS ) ) {
			tg_acc_google_fail( 'fail' );
		}
		$back  = wp_validate_redirect( esc_url_raw( (string) $req['back'] ), home_url( '/account/' ) );
		$state = wp_generate_password( 32, false, false );
		set_transient( 'tg_g_' . $state, $back, 10 * MINUTE_IN_SECONDS );
		tg_acc_google_cookie( $state, 600 );
		$url = add_query_arg(
			array(
				'client_id'     => rawurlencode( trim( $s['google_id'] ) ),
				'redirect_uri'  => rawurlencode( tg_acc_google_back() ),
				'response_type' => 'code',
				'scope'         => rawurlencode( 'openid email profile' ),
				'state'         => $state,
				'prompt'        => 'select_account',
			),
			'https://accounts.google.com/o/oauth2/v2/auth'
		);
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect -- Google's own address
		exit;
	}
	// back from Google
	$back = $state ? get_transient( 'tg_g_' . $state ) : false;
	$mine = $state && isset( $_COOKIE['tg_gstate'] ) && hash_equals( (string) $_COOKIE['tg_gstate'], $state );
	if ( $state ) {
		delete_transient( 'tg_g_' . $state );
	}
	tg_acc_google_cookie( '', -3600 );
	if ( '' !== $gerr || '' === $code ) { // Google answers ?error=… (or no code) when the visitor turns it down
		tg_acc_google_fail( 'cancel' );
	}
	if ( false === $back || ! $mine ) {
		tg_acc_google_fail( 'state' );
	}
	$res = wp_remote_post(
		'https://oauth2.googleapis.com/token',
		array(
			'timeout' => 15,
			'body'    => array(
				'code'          => $code,
				'client_id'     => trim( $s['google_id'] ),
				'client_secret' => trim( $s['google_secret'] ),
				'redirect_uri'  => tg_acc_google_back(),
				'grant_type'    => 'authorization_code',
			),
		)
	);
	$tok = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	$jwt = is_array( $tok ) ? (string) ( $tok['id_token'] ?? '' ) : '';
	$prt = explode( '.', $jwt );
	// the id_token came straight from Google's token endpoint over TLS (OpenID Connect Core 3.1.3.7): its claims are checked, not its signature
	$c = 3 === count( $prt ) ? json_decode( (string) base64_decode( strtr( $prt[1], '-_', '+/' ) ), true ) : null;
	if ( ! is_array( $c ) || ( $c['aud'] ?? '' ) !== trim( $s['google_id'] ) || ! in_array( $c['iss'] ?? '', array( 'https://accounts.google.com', 'accounts.google.com' ), true ) || (int) ( $c['exp'] ?? 0 ) < time() ) {
		tg_acc_google_fail( 'fail' );
	}
	$email = sanitize_email( (string) ( $c['email'] ?? '' ) );
	if ( ! is_email( $email ) || true !== filter_var( $c['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN ) ) {
		tg_acc_google_fail( 'email' );
	}
	$u = get_user_by( 'email', $email );
	if ( $u && user_can( $u, 'edit_posts' ) ) {
		tg_acc_google_fail( 'staff' );
	}
	if ( $u && tg_acc_blocked( $u ) ) {
		tg_acc_google_fail( 'blocked' );
	}
	if ( ! $u ) {
		if ( ! $s['register'] ) {
			tg_acc_google_fail( 'closed' );
		}
		$u = tg_acc_create( sanitize_text_field( (string) ( $c['name'] ?? '' ) ), $email );
		if ( is_wp_error( $u ) ) {
			tg_acc_google_fail( 'fail' );
		}
		update_user_meta( $u->ID, 'tg_joined_via', 'google' );
	}
	update_user_meta( $u->ID, 'tg_email_ok', 1 );
	if ( ! empty( $c['sub'] ) ) {
		update_user_meta( $u->ID, 'tg_google_sub', sanitize_text_field( (string) $c['sub'] ) );
	}
	tg_acc_signin( $u );
	wp_safe_redirect( $back );
	exit;
}

/* ------------------------------------------------------------------
   Assets and the pieces other templates print
   ------------------------------------------------------------------ */

// 2026-11-28: the e-mail's «کپی کد ورود» opens /account/#otp-CODE; hide the page before paint (account.js shows the result screen)
add_action( 'wp_head', function () {
	if ( get_query_var( 'tg_account' ) ) {
		echo "<script>if(/^#otp-\\d{4,8}$/.test(location.hash))document.documentElement.classList.add('tg-otp-mode')</script><style>html.tg-otp-mode body{background:#120d08}html.tg-otp-mode body>*{visibility:hidden}</style>\n";
	}
}, 1 );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'tg-account', $uri . '/assets/css/account.css', array( 'tg-plus' ), TG_VERSION );
	wp_enqueue_script( 'tg-account', $uri . '/assets/js/account.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$s = tg_acc_settings();
	wp_localize_script(
		'tg-account',
		'TG_ACC',
		array(
			'api'      => esc_url_raw( rest_url( 'takht/v1/' ) ),
			'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			'user'     => tg_acc_public(),
			'sms'      => tg_acc_sms_on( $s ),
			'google'   => tg_acc_google_on( $s ) ? tg_acc_google_back() : '',
			'gerr'     => isset( $_GET['tg_g'] ) ? tg_acc_google_msg( sanitize_key( wp_unslash( $_GET['tg_g'] ) ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'register' => (bool) $s['register'],
			'comments' => (bool) $s['comments'],
			'account'  => tg_acc_url(),
			'post'     => is_singular( 'post' ) ? get_the_ID() : 0,
			'resume'   => is_singular( 'post' ) && is_user_logged_in() ? tg_acc_resume( get_the_ID() ) : 0,
		)
	);
}, 20 );

/** Where the member stopped in this article last time (percent), when it is worth offering to continue. */
function tg_acc_resume( $post_id ) {
	foreach ( (array) get_user_meta( get_current_user_id(), 'tg_hist', true ) as $h ) {
		if ( is_array( $h ) && (int) ( $h['id'] ?? 0 ) === (int) $post_id ) {
			$p = (int) ( $h['pct'] ?? 0 );
			return $p >= 8 && $p <= 92 ? $p : 0;
		}
	}
	return 0;
}

function tg_acc_icon( $name, $s = 20 ) {
	// 2026-11-28: the old «gear» was a sun (lines round a dot); now a real cog. New icons for the account page.
	$i = array(
		'user'    => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20a7 7 0 0 1 14 0"/>',
		'account' => '<circle cx="12" cy="12" r="9.2"/><circle cx="12" cy="10" r="3.1"/><path d="M6.4 18.6a6.4 6.4 0 0 1 11.2 0"/>',
		'save'    => '<path d="M7 3.5h10a1 1 0 0 1 1 1V21l-6-4-6 4V4.5a1 1 0 0 1 1-1Z"/>',
		'chat'    => '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/>',
		'clock'   => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'book'    => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/><path d="M8.5 7.5h7"/>',
		'bag'     => '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9 11V7.2a3 3 0 0 1 6 0V11"/>',
		'gear'    => '<path d="M10.3 3.6a1.8 1.8 0 0 1 3.4 0l.3.9a1.8 1.8 0 0 0 2.5 1l.9-.4a1.8 1.8 0 0 1 2.4 2.4l-.4.9a1.8 1.8 0 0 0 1 2.5l.9.3a1.8 1.8 0 0 1 0 3.4l-.9.3a1.8 1.8 0 0 0-1 2.5l.4.9a1.8 1.8 0 0 1-2.4 2.4l-.9-.4a1.8 1.8 0 0 0-2.5 1l-.3.9a1.8 1.8 0 0 1-3.4 0l-.3-.9a1.8 1.8 0 0 0-2.5-1l-.9.4a1.8 1.8 0 0 1-2.4-2.4l.4-.9a1.8 1.8 0 0 0-1-2.5l-.9-.3a1.8 1.8 0 0 1 0-3.4l.9-.3a1.8 1.8 0 0 0 1-2.5l-.4-.9a1.8 1.8 0 0 1 2.4-2.4l.9.4a1.8 1.8 0 0 0 2.5-1l.3-.9Z"/><circle cx="12" cy="12" r="3"/>',
		'idcard'  => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><circle cx="9" cy="11" r="2.2"/><path d="M5.8 16.2a3.4 3.4 0 0 1 6.4 0M14.5 10h4M14.5 13.5h3"/>',
		'shield'  => '<path d="M12 3 5 6v5.5c0 4.4 3 8.2 7 9.5 4-1.3 7-5.1 7-9.5V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
		'home'    => '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1v-8Z"/>',
		'grid'    => '<rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/>',
		'out'     => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4M6 12h10"/>',
		'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
		'phone'   => '<rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
		'lock'    => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
		'devices' => '<rect x="2.5" y="4.5" width="13" height="10" rx="1.8"/><path d="M5.5 18h7"/><rect x="17" y="8" width="4.5" height="11" rx="1.2"/>',
		'download' => '<path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5"/><path d="M4.5 16.5V19a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-2.5"/>',
		'trash'   => '<path d="M4.5 7h15M9.5 7V4.8h5V7M6.5 7l.9 12a1.8 1.8 0 0 0 1.8 1.7h5.6a1.8 1.8 0 0 0 1.8-1.7l.9-12"/>',
		'x'       => '<path d="m6.5 6.5 11 11M17.5 6.5l-11 11"/>',
		'check'   => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'spark'   => '<path d="M12 3.5v4M12 16.5v4M3.5 12h4M16.5 12h4M6 6l2.6 2.6M15.4 15.4 18 18M18 6l-2.6 2.6M8.6 15.4 6 18"/>',
		'shuffle' => '<path d="M3.5 7h3.2a4 4 0 0 1 3.3 1.8l4 6.4a4 4 0 0 0 3.3 1.8h3.2M17.5 4.5 20.5 7l-3 2.5M3.5 17h3.2a4 4 0 0 0 3.3-1.8M14 8.8A4 4 0 0 1 17.3 7M17.5 14.5l3 2.5-3 2.5"/>',
		'card'    => '<rect x="2.5" y="5.5" width="19" height="13" rx="2.2"/><path d="M2.5 9.8h19M6 15h4"/>',
		'truck'   => '<path d="M2.5 6.5h11v9h-11zM13.5 9.5h4l3 3.2v2.8h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'receipt' => '<path d="M6 3.5h12v17l-2-1.4-2 1.4-2-1.4-2 1.4-2-1.4-2 1.4v-17Z"/><path d="M9 8h6M9 11.5h6M9 15h3.5"/>',
		'google'  => '<path d="M20.5 12.2c0-.6-.1-1.2-.2-1.8H12v3.4h4.8a4.1 4.1 0 0 1-1.8 2.7v2.2h2.9c1.7-1.6 2.6-3.9 2.6-6.5Z"/><path d="M12 21c2.4 0 4.5-.8 5.9-2.2L15 16.6c-.8.5-1.8.9-3 .9-2.3 0-4.3-1.6-5-3.7H4v2.3A9 9 0 0 0 12 21Z"/><path d="M7 13.8a5.4 5.4 0 0 1 0-3.5V8H4a9 9 0 0 0 0 8.1l3-2.3Z"/><path d="M12 6.6c1.3 0 2.5.5 3.4 1.3l2.6-2.6A9 9 0 0 0 4 8l3 2.3c.7-2.1 2.7-3.7 5-3.7Z"/>',
		'arrow'   => '<path d="m14 6-6 6 6 6"/>',
		'panel'   => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="M9 4v16M12.5 9h5M12.5 13h5"/>',
	);
	return '<svg viewBox="0 0 24 24" width="' . (int) $s . '" height="' . (int) $s . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $i[ $name ] ?? '' ) . '</svg>';
}

/** The member's first letter in a round gold-ringed badge (header, menu, account page). 2026-11-28, owner: the flat gold
    square with «پ» looked cheap. Ring + dark inner face + gold letter + a small "signed in" dot, after the avatar of the
    21st.dev «User Profile Dropdown Menu» (shadcnspace). */
function tg_acc_avatar( $u, $size = 36, $dot = true ) {
	$ini = mb_substr( trim( (string) $u->display_name ) ?: 'ع', 0, 1 );
	return '<span class="ava" style="--s:' . (int) $size . 'px" aria-hidden="true"><span class="ava-in">' . esc_html( $ini ) . '</span>' . ( $dot ? '<i class="ava-dot"></i>' : '' ) . '</span>';
}

/** Header button: «ورود» for visitors (opens the window); for members their avatar, which opens a small account menu. */
function tg_acc_nav_button() {
	$u = wp_get_current_user();
	if ( ! $u->exists() ) {
		return '<a class="icon-btn acc-nav" href="' . esc_url( tg_acc_url() ) . '" data-acc-open aria-label="ورود یا ثبت‌نام" title="ورود / ثبت‌نام">' . tg_acc_icon( 'account', 22 ) . '</a>';
	}
	$items = array(
		array( 'home', 'خلاصهٔ حساب', '' ),
		array( 'save', 'نشان‌شده‌ها', 'saves' ),
		array( 'book', 'ادامهٔ مطالعه', 'history' ),
		array( 'bag', 'سفارش‌ها', 'orders' ),
		array( 'idcard', 'مشخصات', 'profile' ),
	);
	$h  = '<div class="acc-nav-wrap"><button type="button" class="icon-btn acc-nav is-in" data-acc-menu aria-haspopup="menu" aria-expanded="false" aria-label="حساب من" title="حساب من">' . tg_acc_avatar( $u, 34 ) . '</button>';
	$h .= '<div class="acc-menu" role="menu" hidden><div class="acc-menu-h">' . tg_acc_avatar( $u, 44 ) . '<span><b>' . esc_html( $u->display_name ) . '</b>' . ( $u->user_email ? '<small dir="ltr">' . esc_html( $u->user_email ) . '</small>' : '' ) . '</span></div><div class="acc-menu-l">';
	foreach ( $items as $it ) {
		$h .= '<a role="menuitem" href="' . esc_url( tg_acc_url( $it[2] ) ) . '">' . tg_acc_icon( $it[0], 18 ) . '<span>' . esc_html( $it[1] ) . '</span></a>';
	}
	if ( user_can( $u, 'edit_posts' ) ) {
		$h .= '<a role="menuitem" href="' . esc_url( admin_url( 'admin.php?page=takht-panel' ) ) . '">' . tg_acc_icon( 'panel', 18 ) . '<span>پنل مدیریت</span></a>';
	}
	$h .= '</div><button type="button" role="menuitem" class="acc-menu-out" data-acc-logout>' . tg_acc_icon( 'out', 18 ) . '<span>خروج از حساب</span></button></div></div>';
	return $h;
}

/** «نشان کردن» button for an article (t=p) or a video (t=v). */
function tg_acc_save_button( $type, $id, $label = true ) {
	return '<button type="button" class="acc-save" data-acc-save="' . esc_attr( $type . ':' . $id ) . '" aria-pressed="false">' . tg_acc_icon( 'save', 18 ) . ( $label ? '<span data-on="نشان شد" data-off="نشان کردن">نشان کردن</span>' : '' ) . '</button>';
}

/** Comments under an article: approved ones, threaded one level, and the form (members) or a sign-in prompt. */
function tg_acc_comments( $post_id ) {
	$s    = tg_acc_settings();
	$list = get_comments( array( 'post_id' => $post_id, 'status' => 'approve', 'type' => 'comment', 'orderby' => 'comment_date_gmt', 'order' => 'ASC' ) );
	if ( ! $s['comments'] && ! $list ) {
		return '';
	}
	$kids = array();
	$tops = array();
	foreach ( $list as $c ) {
		if ( $c->comment_parent ) {
			$kids[ (int) $c->comment_parent ][] = $c;
		} else {
			$tops[] = $c;
		}
	}
	$one = function ( $c, $reply = false ) use ( &$kids, $s ) {
		$staff = $c->user_id && user_can( (int) $c->user_id, 'edit_posts' );
		$name  = $c->comment_author ?: 'عضو';
		$out   = '<li class="cm' . ( $staff ? ' is-staff' : '' ) . '" id="cm-' . (int) $c->comment_ID . '">';
		$out  .= '<div class="cm-head"><span class="cm-ava" aria-hidden="true">' . esc_html( mb_substr( $name, 0, 1 ) ) . '</span><b>' . esc_html( $name ) . '</b>' . ( $staff ? '<em class="cm-badge">تخت جمشید</em>' : '' ) . '<time>' . esc_html( tg_acc_when( strtotime( $c->comment_date_gmt . ' UTC' ) ) ) . '</time></div>';
		$out  .= '<div class="cm-text">' . wpautop( esc_html( $c->comment_content ) ) . '</div>';
		if ( ! $reply && $s['comments'] ) {
			$out .= '<button type="button" class="cm-reply" data-cm-reply="' . (int) $c->comment_ID . '" data-cm-name="' . esc_attr( $name ) . '">پاسخ</button>';
		}
		if ( ! empty( $kids[ (int) $c->comment_ID ] ) ) {
			$out .= '<ol class="cm-kids">';
			foreach ( $kids[ (int) $c->comment_ID ] as $k ) {
				$out .= ( $GLOBALS['tg_cm_one'] )( $k, true );
			}
			$out .= '</ol>';
		}
		return $out . '</li>';
	};
	$GLOBALS['tg_cm_one'] = $one;
	ob_start();
	?>
	<section class="cm-box" id="comments" aria-labelledby="cmTitle">
		<header class="cm-top"><h2 id="cmTitle"><?php echo tg_acc_icon( 'chat', 22 ); // phpcs:ignore ?> نظرها <?php if ( $list ) : ?><small><?php echo esc_html( tg_num( count( $list ) ) ); ?></small><?php endif; ?></h2>
			<p>نظرها پس از بررسی مدیر سایت نشان داده می‌شوند.</p></header>
		<?php if ( $tops ) : ?>
			<ol class="cm-list"><?php foreach ( $tops as $c ) { echo $one( $c ); } // phpcs:ignore ?></ol>
		<?php else : ?>
			<p class="cm-empty">هنوز نظری ثبت نشده است. اولین نفر باشید.</p>
		<?php endif; ?>
		<?php if ( $s['comments'] ) : ?>
			<?php if ( is_user_logged_in() ) : ?>
				<form class="cm-form" data-cm-form data-post="<?php echo (int) $post_id; ?>" novalidate>
					<div class="cm-replying" hidden><span></span><button type="button" data-cm-cancel aria-label="لغو پاسخ">×</button></div>
					<label class="cm-field"><span class="sr-only">نظر شما</span><textarea name="text" rows="4" maxlength="3000" placeholder="نظر، خاطره یا اطلاعات تکمیلی خود را بنویسید…" required></textarea></label>
					<div class="cm-actions"><small><?php echo esc_html( 'به نام «' . wp_get_current_user()->display_name . '»' ); ?></small><button type="submit" class="btn btn-gold">فرستادن نظر</button></div>
					<p class="cm-msg" role="status"></p>
				</form>
			<?php else : ?>
				<div class="cm-login"><p>برای نوشتن نظر، وارد حساب خود شوید یا در چند ثانیه حساب بسازید.</p><a class="btn btn-gold" href="<?php echo esc_url( tg_acc_url() ); ?>" data-acc-open>ورود یا ثبت‌نام</a></div>
			<?php endif; ?>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}
