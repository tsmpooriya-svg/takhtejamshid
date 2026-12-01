<?php
/**
 * «پنل ← کاربران سایت» and «پنل ← رسیدگی ← نظرها» (2026-11-27). Server side of panel-members.js.
 * Members (visitor accounts) are made by the theme's inc/account.php; their settings live in option `takht_account`
 * (registration on/off, comments on/off, SMS provider + key + template). The SMS key is typed by the OWNER in the panel
 * and never sent back to the browser (only «••••» + its last 4).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', function () {
	$can   = fn() => current_user_can( TAKHT_PANEL_CAP );
	$admin = fn() => current_user_can( 'manage_options' );
	$r     = fn( $path, $method, $cb, $perm ) => register_rest_route( 'takht-panel/v1', $path, array( 'methods' => $method, 'callback' => $cb, 'permission_callback' => $perm ) );
	$r( '/members', 'GET', 'takht_members_list', $can );
	$r( '/members/(?P<id>\d+)', 'POST', 'takht_members_do', $can );
	$r( '/members/(?P<id>\d+)', 'DELETE', 'takht_members_delete', $admin ); // 2026-11-29: permanent delete (site admins only)
	$r( '/members/settings', 'POST', 'takht_members_settings', $admin );
	$r( '/members/sms-test', 'POST', 'takht_members_sms_test', $admin );
	$r( '/members/mail', 'POST', 'takht_members_mail_save', $admin );
	$r( '/members/mail-test', 'POST', 'takht_members_mail_test', $admin );
	$r( '/comments', 'GET', 'takht_comments_list', $can );
	$r( '/comments/(?P<id>\d+)', 'POST', 'takht_comments_do', $can );
} );

function takht_members_settings_out() {
	$s = function_exists( 'tg_acc_settings' ) ? tg_acc_settings() : array();
	if ( ! $s ) {
		return null;
	}
	$k = (string) $s['sms_key'];
	$s['sms_key']  = '' !== $k ? '••••' . substr( $k, -4 ) : '';
	$g = (string) ( $s['google_secret'] ?? '' );
	$s['google_secret'] = '' !== $g ? '••••' . substr( $g, -4 ) : '';
	$s['google_ready']  = function_exists( 'tg_acc_google_on' ) && tg_acc_google_on();
	$s['google_back']   = function_exists( 'tg_acc_google_back' ) ? tg_acc_google_back() : '';
	$s['google_origin'] = home_url();
	$s['sms_ready'] = function_exists( 'tg_acc_sms_on' ) && tg_acc_sms_on();
	if ( function_exists( 'tg_sms_tpls' ) ) { // 2026-12-01: «قالب‌های پیامک»
		$s['sms_tpl']     = tg_sms_tpls();
		$s['sms_events']  = tg_sms_events();
		$s['sms_sources'] = tg_sms_sources();
		$s['sms_states']  = function_exists( 'takht_shop_states' ) ? takht_shop_states() : array();
	}
	$s['mail']      = takht_members_mail_out();
	return $s;
}

/* Outgoing mail (theme: tg_mail_settings()). The mailbox password is typed by the owner here and only «••••» goes back. */
function takht_members_mail_out() {
	if ( ! function_exists( 'tg_mail_settings' ) ) {
		return null;
	}
	$m = tg_mail_settings();
	$m['pass']  = '' !== (string) $m['pass'] ? '••••••••' : '';
	$m['smtp']  = ! empty( $m['smtp'] );
	$m['ready'] = tg_mail_smtp_on();
	$me = wp_get_current_user();
	$m['me'] = $me && $me->exists() ? $me->user_email : '';
	return $m;
}

function takht_members_mail_save( WP_REST_Request $req ) {
	if ( ! function_exists( 'tg_mail_settings' ) ) {
		return new WP_Error( 'takht_mail', 'پوستهٔ سایت این بخش را ندارد.', array( 'status' => 500 ) );
	}
	$in   = (array) $req['mail'];
	$old  = tg_mail_settings();
	$from = sanitize_email( (string) ( $in['from'] ?? '' ) );
	if ( ! is_email( $from ) ) {
		return new WP_Error( 'takht_mail', 'نشانی فرستنده درست نیست.', array( 'status' => 400 ) );
	}
	$pass = (string) ( $in['pass'] ?? '' );
	$sec  = in_array( $in['secure'] ?? '', array( 'ssl', 'tls', '' ), true ) ? $in['secure'] : 'ssl';
	$new  = array(
		'from'   => $from,
		'name'   => sanitize_text_field( (string) ( $in['name'] ?? '' ) ) ?: get_bloginfo( 'name' ),
		'smtp'   => ! empty( $in['smtp'] ),
		'host'   => preg_replace( '/[^A-Za-z0-9.\-]/', '', (string) ( $in['host'] ?? '' ) ),
		'port'   => max( 1, min( 65535, (int) ( $in['port'] ?? 465 ) ) ),
		'secure' => $sec,
		'user'   => sanitize_text_field( (string) ( $in['user'] ?? '' ) ),
		'pass'   => str_starts_with( $pass, '••••' ) ? (string) $old['pass'] : $pass, // a mailbox password may hold any character
	);
	update_option( 'takht_mail', $new, false );
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'member', 0, 'تنظیمات ایمیل خروجی ذخیره شد' );
	}
	return array( 'ok' => true, 'mail' => takht_members_mail_out() );
}

// A test mail through SMTP only (no fallback), so the answer says whether the mailbox login really works.
function takht_members_mail_test( WP_REST_Request $req ) {
	$to = sanitize_email( (string) $req['to'] );
	if ( ! is_email( $to ) ) {
		return new WP_Error( 'takht_mail', 'نشانی گیرنده درست نیست.', array( 'status' => 400 ) );
	}
	$smtp = tg_mail_smtp_on();
	$err  = '';
	$grab = function ( $e ) use ( &$err ) {
		$err = $e->get_error_message();
	};
	add_action( 'wp_mail_failed', $grab, 1 );
	$GLOBALS['tg_mail_no_fallback'] = true;
	$site = get_bloginfo( 'name' );
	$how  = $smtp ? 'با ورود به صندوق ایمیل (SMTP)' : 'با روش عادی سرور (SMTP خاموش است)';
	$html = tg_acc_mail_layout( $to, 'ایمیل آزمایشی', 'ایمیل آزمایشی', 'این ایمیل ' . esc_html( $how ) . ' از ' . esc_html( $site ) . ' فرستاده شد. اگر آن را در صندوق اصلی (نه هرزنامه) می‌بینید، تنظیمات ایمیل خروجی درست است.', '', 'زمان فرستادن: ' . esc_html( wp_date( 'Y/m/d H:i' ) ), 'چون در پنل سایت «فرستادن ایمیل آزمایشی» زده شد.' );
	$ok   = tg_acc_mail_send( $to, 'ایمیل آزمایشی از ' . $site, $html, "ایمیل آزمایشی از {$site} ({$how})." );
	$GLOBALS['tg_mail_no_fallback'] = false;
	remove_action( 'wp_mail_failed', $grab, 1 );
	if ( ! $ok ) {
		return new WP_Error( 'takht_mailfail', 'ایمیل فرستاده نشد' . ( $err ? ': ' . $err : '.' ), array( 'status' => 502 ) );
	}
	return array( 'ok' => true, 'smtp' => $smtp );
}

function takht_members_list( WP_REST_Request $req ) {
	$page   = max( 1, (int) $req['page'] );
	$search = trim( (string) $req['search'] );
	$args   = array( 'role' => 'subscriber', 'number' => 30, 'paged' => $page, 'orderby' => 'registered', 'order' => 'DESC', 'count_total' => true );
	if ( '' !== $search ) {
		$m = function_exists( 'tg_acc_mobile' ) ? tg_acc_mobile( $search ) : '';
		if ( $m ) {
			$args['meta_key']   = 'tg_mobile'; // phpcs:ignore
			$args['meta_value'] = $m; // phpcs:ignore
		} else {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_email', 'display_name', 'user_login' );
		}
	}
	if ( 'blocked' === $req['filter'] ) {
		$args['meta_key']   = 'tg_blocked'; // phpcs:ignore
		$args['meta_value'] = '1'; // phpcs:ignore
	}
	$q     = new WP_User_Query( $args );
	$items = array();
	foreach ( $q->get_results() as $u ) {
		$orders  = function_exists( 'tg_acc_orders' ) ? count( tg_acc_orders( $u->ID ) ) : 0;
		$items[] = array(
			'id'         => $u->ID,
			'name'       => $u->display_name,
			'email'      => $u->user_email,
			'mobile'     => (string) get_user_meta( $u->ID, 'tg_mobile', true ),
			'registered' => gmdate( 'c', strtotime( $u->user_registered . ' UTC' ) ),
			'last'       => ( $t = (int) get_user_meta( $u->ID, 'tg_last_login', true ) ) ? gmdate( 'c', $t ) : '', // phpcs:ignore
			'via'        => (string) get_user_meta( $u->ID, 'tg_joined_via', true ),
			'saves'      => count( (array) get_user_meta( $u->ID, 'tg_saves', true ) ) - ( get_user_meta( $u->ID, 'tg_saves', true ) ? 0 : 1 ),
			'read'       => count( (array) get_user_meta( $u->ID, 'tg_hist', true ) ) - ( get_user_meta( $u->ID, 'tg_hist', true ) ? 0 : 1 ),
			'orders'     => $orders,
			'comments'   => (int) get_comments( array( 'user_id' => $u->ID, 'count' => true, 'status' => 'all' ) ),
			'blocked'    => '1' === (string) get_user_meta( $u->ID, 'tg_blocked', true ),
		);
	}
	$all = count_users();
	return array(
		'items'    => $items,
		'total'    => (int) $q->get_total(),
		'pages'    => max( 1, (int) ceil( $q->get_total() / 30 ) ),
		'members'  => (int) ( $all['avail_roles']['subscriber'] ?? 0 ),
		'canDelete' => current_user_can( 'manage_options' ),
		'week'     => count( get_users( array( 'role' => 'subscriber', 'fields' => 'ID', 'date_query' => array( array( 'after' => '7 days ago' ) ) ) ) ),
		'settings' => current_user_can( 'manage_options' ) ? takht_members_settings_out() : null,
		'account'  => function_exists( 'tg_acc_url' ) ? tg_acc_url() : home_url( '/account/' ),
	);
}

function takht_members_do( WP_REST_Request $req ) {
	$u = get_user_by( 'id', (int) $req['id'] );
	if ( ! $u || user_can( $u, 'edit_posts' ) ) {
		return new WP_Error( 'takht_member', 'این کاربر عضو عادی سایت نیست؛ نقش مدیران را در «اعضا و نقش‌ها» عوض کنید.', array( 'status' => 400 ) );
	}
	if ( null !== $req['blocked'] ) {
		if ( $req['blocked'] ) {
			update_user_meta( $u->ID, 'tg_blocked', '1' );
			WP_Session_Tokens::get_instance( $u->ID )->destroy_all(); // signed out everywhere
		} else {
			delete_user_meta( $u->ID, 'tg_blocked' );
		}
		if ( function_exists( 'takht_log' ) ) {
			takht_log( 'member', 0, ( $req['blocked'] ? 'عضو مسدود شد: ' : 'عضو باز شد: ' ) . $u->display_name );
		}
	}
	return array( 'ok' => true, 'blocked' => '1' === (string) get_user_meta( $u->ID, 'tg_blocked', true ) );
}

/**
 * Delete a member for good (2026-11-29, owner: «یه گزینه هم برای حذف کامل همین کاربرا بزار», after a bot account).
 * Only ordinary members (never staff), only site admins. WordPress removes the account and its meta (saves, history,
 * mobile); their comments stay on the articles without the account link; shop orders keep their own contact copy.
 * Logged by audit.php (delete_user). Cannot be undone.
 */
function takht_members_delete( WP_REST_Request $req ) {
	$u = get_user_by( 'id', (int) $req['id'] );
	if ( ! $u || user_can( $u, 'edit_posts' ) || (int) $u->ID === get_current_user_id() ) {
		return new WP_Error( 'takht_member', 'فقط عضو عادی سایت را می‌شود از این‌جا حذف کرد.', array( 'status' => 400 ) );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$name = $u->display_name;
	WP_Session_Tokens::get_instance( $u->ID )->destroy_all();
	if ( ! wp_delete_user( $u->ID ) ) {
		return new WP_Error( 'takht_member', 'حذف انجام نشد.', array( 'status' => 500 ) );
	}
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'member', 0, 'عضو برای همیشه حذف شد: ' . $name );
	}
	return array( 'ok' => true );
}

function takht_members_settings( WP_REST_Request $req ) {
	$in  = (array) $req['settings'];
	$old = function_exists( 'tg_acc_settings' ) ? tg_acc_settings() : array();
	$key = trim( (string) ( $in['sms_key'] ?? '' ) );
	$gs  = trim( (string) ( $in['google_secret'] ?? '' ) );
	$new = array(
		'register'     => ! empty( $in['register'] ),
		'comments'     => ! empty( $in['comments'] ),
		'sms_provider' => in_array( $in['sms_provider'] ?? '', array( '', 'kavenegar', 'smsir' ), true ) ? $in['sms_provider'] : '',
		'sms_key'      => str_starts_with( $key, '••••' ) ? (string) ( $old['sms_key'] ?? '' ) : preg_replace( '/\s+/', '', $key ),
		'sms_template' => sanitize_text_field( (string) ( $in['sms_template'] ?? '' ) ),
		'sms_param'    => preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) ( $in['sms_param'] ?? 'CODE' ) ) ?: 'CODE',
		'google_id'     => preg_replace( '/[^A-Za-z0-9_.\-]/', '', (string) ( $in['google_id'] ?? '' ) ),
		'google_secret' => str_starts_with( $gs, '••••' ) ? (string) ( $old['google_secret'] ?? '' ) : preg_replace( '/\s+/', '', $gs ),
	);
	update_option( 'takht_account', $new, false );
	if ( function_exists( 'tg_sms_events' ) && is_array( $req['sms_tpl'] ) ) {
		$in  = (array) $req['sms_tpl'];
		$tpl = array( '_admin' => sanitize_text_field( (string) ( $in['_admin'] ?? '' ) ) );
		foreach ( array_keys( tg_sms_events() ) as $k ) {
			$e         = is_array( $in[ $k ] ?? null ) ? $in[ $k ] : array();
			$tpl[ $k ] = array(
				'on'     => ! empty( $e['on'] ),
				'tpl'    => sanitize_text_field( (string) ( $e['tpl'] ?? '' ) ),
				'vars'   => array_map( fn( $v ) => array_map( 'strval', array_slice( (array) $v, 0, 3 ) ), array_slice( (array) ( $e['vars'] ?? array() ), 0, 10 ) ),
				'states' => array_map( 'sanitize_key', (array) ( $e['states'] ?? array() ) ),
			);
		}
		update_option( 'takht_sms_tpl', $tpl, false ); // checked again when read (tg_sms_tpls)
	}
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'member', 0, 'تنظیمات حساب‌های کاربری ذخیره شد' );
	}
	return array( 'ok' => true, 'settings' => takht_members_settings_out() );
}

function takht_members_sms_test( WP_REST_Request $req ) {
	$m = function_exists( 'tg_acc_mobile' ) ? tg_acc_mobile( (string) $req['mobile'] ) : '';
	if ( ! $m ) {
		return new WP_Error( 'takht_mobile', 'شمارهٔ موبایل درست نیست.', array( 'status' => 400 ) );
	}
	if ( ! tg_acc_sms_on() ) {
		return new WP_Error( 'takht_nosms', 'اول سرویس پیامک، کلید و قالب را ذخیره کنید.', array( 'status' => 400 ) );
	}
	$GLOBALS['tg_sms_err'] = '';
	$ev = sanitize_key( (string) $req['event'] );
	if ( $ev && 'login' !== $ev && function_exists( 'tg_sms_send' ) ) { // a sample message for one template
		$sample = array( 'name' => 'علی رضایی', 'mobile' => $m, 'orderid' => tg_fa( '1104' ), 'title' => 'یک جلد صحافی کیهان ورزشی سال ۱۳۴۷', 'price' => '۱٬۶۰۰٬۰۰۰', 'status' => 'فرستاده شد', 'link' => home_url( '/shop/' ) );
		return tg_sms_send( $ev, $m, $sample ) ? array( 'ok' => true ) : new WP_Error( 'takht_smsfail', ( $GLOBALS['tg_sms_err'] ?: 'این قالب روشن نیست یا شمارهٔ قالب ندارد.' ) . ' — شمارهٔ قالب، نام متغیرها و اعتبار حساب پیامک را بررسی کنید.', array( 'status' => 502 ) );
	}
	return tg_acc_sms_send( $m, '12345' ) ? array( 'ok' => true ) : new WP_Error( 'takht_smsfail', ( $GLOBALS['tg_sms_err'] ?: 'سرویس پیامک پیام را نپذیرفت.' ) . ' — کلید، شمارهٔ قالب، نام متغیر قالب و اعتبار حساب پیامک را بررسی کنید.', array( 'status' => 502 ) );
}

/* ---------- comments ---------- */

function takht_comments_list( WP_REST_Request $req ) {
	$state = in_array( $req['state'], array( 'hold', 'approve', 'spam', 'trash', 'all' ), true ) ? $req['state'] : 'hold';
	$page  = max( 1, (int) $req['page'] );
	$args  = array( 'status' => $state, 'type' => 'comment', 'number' => 30, 'offset' => ( $page - 1 ) * 30, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' );
	$list  = get_comments( $args );
	$total = (int) get_comments( array_merge( $args, array( 'count' => true, 'number' => 0, 'offset' => 0 ) ) );
	$items = array();
	foreach ( $list as $c ) {
		$parent  = $c->comment_parent ? get_comment( $c->comment_parent ) : null;
		$items[] = array(
			'id'      => (int) $c->comment_ID,
			'post'    => (int) $c->comment_post_ID,
			'title'   => get_the_title( (int) $c->comment_post_ID ),
			'link'    => get_permalink( (int) $c->comment_post_ID ),
			'author'  => $c->comment_author,
			'email'   => $c->comment_author_email,
			'user'    => (int) $c->user_id,
			'staff'   => $c->user_id && user_can( (int) $c->user_id, 'edit_posts' ),
			'text'    => $c->comment_content,
			'date'    => gmdate( 'c', strtotime( $c->comment_date_gmt . ' UTC' ) ),
			'state'   => '1' === (string) $c->comment_approved ? 'approve' : ( '0' === (string) $c->comment_approved ? 'hold' : (string) $c->comment_approved ),
			'parent'  => $parent ? array( 'author' => $parent->comment_author, 'text' => wp_trim_words( $parent->comment_content, 18, '…' ) ) : null,
		);
	}
	$n = wp_count_comments();
	return array( 'items' => $items, 'total' => $total, 'pages' => max( 1, (int) ceil( $total / 30 ) ), 'counts' => array( 'hold' => (int) $n->moderated, 'approve' => (int) $n->approved, 'spam' => (int) $n->spam, 'trash' => (int) $n->trash ) );
}

function takht_comments_do( WP_REST_Request $req ) {
	$c = get_comment( (int) $req['id'] );
	if ( ! $c ) {
		return new WP_Error( 'takht_none', 'این نظر پیدا نشد.', array( 'status' => 404 ) );
	}
	$do = (string) $req['do'];
	if ( 'reply' === $do ) {
		$text = trim( wp_strip_all_tags( (string) $req['text'] ) );
		if ( mb_strlen( $text ) < 2 ) {
			return new WP_Error( 'takht_short', 'پاسخ خالی است.', array( 'status' => 400 ) );
		}
		$me = wp_get_current_user();
		wp_set_comment_status( $c, 'approve' ); // answering a comment publishes it
		$id = wp_insert_comment( array( 'comment_post_ID' => $c->comment_post_ID, 'comment_parent' => $c->comment_parent ?: $c->comment_ID, 'comment_content' => $text, 'user_id' => $me->ID, 'comment_author' => $me->display_name, 'comment_author_email' => $me->user_email, 'comment_approved' => 1, 'comment_type' => 'comment' ) );
		return array( 'ok' => (bool) $id );
	}
	$map = array( 'approve' => 'approve', 'hold' => 'hold', 'spam' => 'spam', 'trash' => 'trash' );
	if ( 'restore' === $do ) {
		wp_untrash_comment( $c );
		return array( 'ok' => true );
	}
	if ( ! isset( $map[ $do ] ) ) {
		return new WP_Error( 'takht_do', 'کار نامعتبر.', array( 'status' => 400 ) );
	}
	wp_set_comment_status( $c, $map[ $do ] );
	return array( 'ok' => true );
}
