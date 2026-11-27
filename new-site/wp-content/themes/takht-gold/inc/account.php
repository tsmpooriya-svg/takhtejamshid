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
		)
	);
}

function tg_acc_sms_on( $s = null ) {
	$s = $s ?: tg_acc_settings();
	return in_array( $s['sms_provider'], array( 'kavenegar', 'smsir' ), true ) && '' !== trim( $s['sms_key'] ) && '' !== trim( $s['sms_template'] );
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
	$s = tg_acc_settings();
	if ( 'kavenegar' === $s['sms_provider'] ) {
		$url = 'https://api.kavenegar.com/v1/' . rawurlencode( trim( $s['sms_key'] ) ) . '/verify/lookup.json?' . http_build_query( array( 'receptor' => $mobile, 'token' => $code, 'template' => trim( $s['sms_template'] ) ) );
		$r   = wp_remote_get( $url, array( 'timeout' => 15 ) );
		$j   = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		return isset( $j['return']['status'] ) && 200 === (int) $j['return']['status'];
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
		$j = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		return isset( $j['status'] ) && 1 === (int) $j['status'];
	}
	return false;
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
	$r( '/account/logout', 'tg_acc_rest_logout', $mine );
	$r( '/account/profile', 'tg_acc_rest_profile', $mine );
	$r( '/account/password', 'tg_acc_rest_password', $mine );
	$r( '/account/delete', 'tg_acc_rest_delete', $mine );
	$r( '/account/save', 'tg_acc_rest_save', $mine );
	$r( '/account/progress', 'tg_acc_rest_progress', $mine );
	$r( '/account/history/clear', 'tg_acc_rest_hist_clear', $mine );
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
	wp_mail( $email, 'خوش آمدید به ' . get_bloginfo( 'name' ), "سلام {$name}،\n\nحساب شما در " . get_bloginfo( 'name' ) . " ساخته شد.\nصفحهٔ حساب شما: " . tg_acc_url() . "\n\nاگر این حساب را شما نساخته‌اید، این پیام را نادیده بگیرید." );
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
		return tg_acc_err( 'tg_tries', 'چند بار کد اشتباه وارد شد. کد تازه بخواهید.', 429 );
	}
	if ( ! wp_check_password( $code, $otp['hash'] ) ) {
		$otp['tries']++;
		set_transient( $key, $otp, 5 * MINUTE_IN_SECONDS );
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
	$site = get_bloginfo( 'name' );
	$body = "کد ورود شما به {$site}:\n\n    " . $code . "\n\nاین کد تا ۱۰ دقیقه معتبر است. آن را در صفحهٔ ورود بنویسید.\nاگر شما درخواست ورود نداده‌اید، این پیام را نادیده بگیرید؛ کسی بدون این کد وارد حساب شما نمی‌شود.";
	$pre  = apply_filters( 'tg_acc_mail_pre', null, $email, $code ); // tests can answer instead of wp_mail
	$ok   = null !== $pre ? (bool) $pre : wp_mail( $email, 'کد ورود: ' . $code . ' — ' . $site, $body );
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
		return tg_acc_err( 'tg_tries', 'چند بار کد اشتباه وارد شد. کد تازه بخواهید.', 429 );
	}
	if ( ! wp_check_password( $code, $otp['hash'] ) ) {
		$otp['tries']++;
		set_transient( $key, $otp, 10 * MINUTE_IN_SECONDS );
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
	return ! ( in_array( get_user_meta( $uid, 'tg_joined_via', true ), array( 'sms', 'code' ), true ) && ! get_user_meta( $uid, 'tg_pass_set', true ) );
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
function tg_acc_orders( $uid ) {
	$mobile = (string) get_user_meta( $uid, 'tg_mobile', true );
	$meta   = array( 'relation' => 'OR', array( 'key' => '_tr_user', 'value' => $uid ) );
	if ( $mobile ) {
		$meta[] = array( 'key' => '_tr_contact', 'value' => array( $mobile, tg_fa( $mobile ) ), 'compare' => 'IN' );
	}
	return get_posts(
		array(
			'post_type'      => 'takht_report',
			'post_status'    => array( 'pending', 'private', 'publish', 'draft' ),
			'posts_per_page' => 50,
			'meta_query'     => array( 'relation' => 'AND', array( 'key' => '_tr_kind', 'value' => 'order' ), $meta ), // phpcs:ignore
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

/** May the signed-in member open this order's payment step (without the e-mailed token)? */
function tg_acc_owns_order( $order_id ) {
	$uid = get_current_user_id();
	if ( ! $uid ) {
		return false;
	}
	foreach ( tg_acc_orders( $uid ) as $o ) {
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
   Assets and the pieces other templates print
   ------------------------------------------------------------------ */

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
	$i = array(
		'user'  => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20a7 7 0 0 1 14 0"/>',
		'save'  => '<path d="M7 3.5h10a1 1 0 0 1 1 1V21l-6-4-6 4V4.5a1 1 0 0 1 1-1Z"/>',
		'chat'  => '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/>',
		'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'bag'   => '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9 11V7.2a3 3 0 0 1 6 0V11"/>',
		'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M18.7 5.3l-2.1 2.1M7.4 16.6l-2.1 2.1"/>',
		'home'  => '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1v-8Z"/>',
		'out'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4M6 12h10"/>',
	);
	return '<svg viewBox="0 0 24 24" width="' . (int) $s . '" height="' . (int) $s . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $i[ $name ] ?? '' ) . '</svg>';
}

/** Header button: «ورود» for visitors (opens the window), the member's initial + link to /account/ for members. */
function tg_acc_nav_button() {
	$u = wp_get_current_user();
	if ( $u->exists() ) {
		$ini = mb_substr( trim( $u->display_name ) ?: 'ع', 0, 1 );
		return '<a class="icon-btn acc-nav is-in" href="' . esc_url( user_can( $u, 'edit_posts' ) ? tg_acc_url() : tg_acc_url() ) . '" aria-label="حساب من" title="حساب من"><span class="acc-ini">' . esc_html( $ini ) . '</span></a>';
	}
	return '<a class="icon-btn acc-nav" href="' . esc_url( tg_acc_url() ) . '" data-acc-open aria-label="ورود یا ثبت‌نام" title="ورود / ثبت‌نام">' . tg_acc_icon( 'user', 20 ) . '</a>';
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
