<?php
/**
 * «فنی ← گزارش رویدادها» (2026-11-29, owner: «یک سیستم لاگ کامل و خفن … همه چیز تمام»).
 *
 * One table, `{prefix}takht_audit`, for everything worth knowing later: sign-ins and failed sign-ins, users and roles,
 * articles, pages, categories and media, comments, shop orders and payments, settings, plugins / themes / updates,
 * e-mails sent or failed, PHP fatal errors, server errors from the REST API, and everything the panel already wrote
 * with takht_log() (mirrored here). Levels 1 info · 2 notice · 3 warning · 4 error · 5 critical.
 *
 * Privacy (owner's choice 2026-11-29: «فقط رویدادهای امنیتی»): the IP address and browser are stored ONLY for security
 * events (sign-ins, failed sign-ins, password resets, login codes, blocked members) and for actions done by staff.
 * Visitors' and members' ordinary events have no IP. E-mail recipients are stored masked (p***@gmail.com). Secret
 * settings (API keys, card number, client secrets) are never stored, only the names of the fields that changed.
 *
 * Retention: info / notice rows are kept 180 days, warnings and worse 2 years (daily WP-Cron `takht_audit_trim`).
 * Nothing can be deleted from the panel.
 *
 * Panel view: panel-logs.js (`#logs`), developers only (manage_options + mode dev). REST: takht-panel/v1/audit*.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_AUDIT_DB', '1' );

function takht_audit_table() {
	global $wpdb;
	return $wpdb->prefix . 'takht_audit';
}

add_action(
	'init',
	function () {
		if ( get_option( 'takht_audit_db' ) === TAKHT_AUDIT_DB ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . takht_audit_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL,
			level tinyint(1) unsigned NOT NULL DEFAULT 1,
			channel varchar(20) NOT NULL DEFAULT '',
			action varchar(40) NOT NULL DEFAULT '',
			object_type varchar(20) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			ip varchar(45) NOT NULL DEFAULT '',
			ua varchar(190) NOT NULL DEFAULT '',
			url varchar(255) NOT NULL DEFAULT '',
			title varchar(255) NOT NULL DEFAULT '',
			meta text NULL,
			PRIMARY KEY  (id),
			KEY created (created),
			KEY channel (channel),
			KEY level (level),
			KEY user_id (user_id)
		) " . $wpdb->get_charset_collate() . ';' );
		update_option( 'takht_audit_db', TAKHT_AUDIT_DB );
		// bring in what the panel's old activity log already holds, once
		if ( ! get_option( 'takht_audit_seeded' ) && function_exists( 'takht_tools_table' ) ) {
			$old = $wpdb->get_results( 'SELECT * FROM ' . takht_tools_table( 'log' ) . ' ORDER BY id ASC LIMIT 5000', ARRAY_A ); // phpcs:ignore
			foreach ( (array) $old as $r ) {
				$wpdb->insert( takht_audit_table(), array( 'created' => get_gmt_from_date( $r['created'] ), 'level' => 1, 'channel' => takht_audit_channel_of( $r['action'] ), 'action' => $r['action'], 'object_id' => (int) $r['object_id'], 'user_id' => (int) $r['user_id'], 'title' => takht_audit_label( $r['action'] ) . ( '' !== $r['detail'] ? ': ' . $r['detail'] : '' ), 'meta' => wp_json_encode( array( 'from' => 'takht_log' ) ) ) ); // phpcs:ignore
			}
			update_option( 'takht_audit_seeded', 1, false );
		}
	},
	7
);

/* ---------- writing ---------- */

function takht_audit_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

function takht_audit_mask_email( $e ) {
	$e = (string) $e;
	if ( ! strpos( $e, '@' ) ) {
		return '';
	}
	list( $u, $d ) = explode( '@', $e, 2 );
	return mb_substr( $u, 0, 1 ) . '***@' . $d;
}

/**
 * Record one event.
 * $a: level (1–5), object_type, object_id, meta (array), user_id (default: the current user), security (bool: keep IP).
 */
function takht_audit( $channel, $action, $title, $a = array() ) {
	global $wpdb;
	if ( get_option( 'takht_audit_db' ) !== TAKHT_AUDIT_DB ) {
		return 0;
	}
	static $depth = 0; // a hook fired while writing must not write again
	if ( $depth ) {
		return 0;
	}
	$depth++;
	$uid   = array_key_exists( 'user_id', $a ) ? (int) $a['user_id'] : get_current_user_id();
	$staff = $uid && user_can( $uid, 'edit_posts' );
	$keep  = ! empty( $a['security'] ) || $staff;
	$uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
	$uri   = preg_replace( '/([?&](?:key|token|code|tg_pay|_wpnonce|nonce|password|pass|pwd)=)[^&#]*/i', '$1…', $uri ); // never keep secrets that travel in addresses
	$wpdb->insert(
		takht_audit_table(),
		array(
			'created'     => current_time( 'mysql', true ),
			'level'       => max( 1, min( 5, (int) ( $a['level'] ?? 1 ) ) ),
			'channel'     => substr( (string) $channel, 0, 20 ),
			'action'      => substr( (string) $action, 0, 40 ),
			'object_type' => substr( (string) ( $a['object_type'] ?? '' ), 0, 20 ),
			'object_id'   => (int) ( $a['object_id'] ?? 0 ),
			'user_id'     => $uid,
			'ip'          => $keep ? takht_audit_ip() : '',
			'ua'          => $keep && isset( $_SERVER['HTTP_USER_AGENT'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 190 ) : '', // phpcs:ignore
			'url'         => mb_substr( $uri, 0, 255 ),
			'title'       => mb_substr( wp_strip_all_tags( (string) $title ), 0, 255 ),
			'meta'        => ! empty( $a['meta'] ) ? wp_json_encode( $a['meta'], JSON_UNESCAPED_UNICODE ) : null,
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$depth--;
	return (int) $wpdb->insert_id;
}

/* the panel's own activity log (tools.php takht_log) also lands here */
function takht_audit_channel_of( $action ) {
	$map = array( 'publish' => 'content', 'unpublish' => 'content', 'archive' => 'content', 'trash' => 'content', 'restore' => 'content', 'edit' => 'content', 'category' => 'content', 'showcase' => 'content', 'replace' => 'content', 'tree' => 'content', 'photo' => 'media', 'shop' => 'shop', 'order' => 'shop', 'member' => 'users', 'team' => 'users', 'video' => 'content', 'backup' => 'system', 'redirect' => 'system', 'redirect-off' => 'system' );
	if ( isset( $map[ $action ] ) ) {
		return $map[ $action ];
	}
	return 0 === strpos( (string) $action, 'report-' ) ? 'content' : 'panel';
}
function takht_audit_label( $action ) {
	$l = array( 'publish' => 'انتشار', 'unpublish' => 'برگشت به پیش‌نویس', 'archive' => 'بایگانی', 'trash' => 'انتقال به زباله‌دان', 'restore' => 'بازگرداندن', 'edit' => 'ویرایش', 'category' => 'دسته', 'showcase' => 'ویترین صفحهٔ اول', 'replace' => 'جست‌وجو و جایگزینی', 'tree' => 'فهرست تاریخی', 'photo' => 'عکس', 'shop' => 'فروشگاه', 'order' => 'سفارش', 'member' => 'کاربران سایت', 'team' => 'اعضا و نقش‌ها', 'video' => 'ویدیوها', 'backup' => 'پشتیبان', 'redirect' => 'تغییر مسیر', 'redirect-off' => 'تغییر مسیر' );
	return $l[ $action ] ?? ( 0 === strpos( (string) $action, 'report-' ) ? 'گزارش خواننده' : $action );
}
add_action(
	'takht_log_written',
	function ( $action, $object_id, $detail ) {
		if ( in_array( $action, array( 'member', 'order' ), true ) ) {
			return; // new members and buyer cancellations have their own, richer entries below (user_register, takht_order_cancelled)
		}
		takht_audit( takht_audit_channel_of( $action ), $action, takht_audit_label( $action ) . ( '' !== (string) $detail ? ': ' . $detail : '' ), array( 'object_id' => $object_id, 'level' => in_array( $action, array( 'trash' ), true ) ? 2 : 1 ) );
	},
	10,
	3
);

/* ---------- sign-ins and accounts ---------- */

add_action(
	'wp_login',
	function ( $login, $u ) {
		$staff = user_can( $u, 'edit_posts' );
		takht_audit( 'auth', 'login', ( $staff ? 'ورود مدیر: ' : 'ورود عضو: ' ) . $u->display_name, array( 'level' => $staff ? 2 : 1, 'user_id' => $u->ID, 'object_type' => 'user', 'object_id' => $u->ID, 'security' => true ) );
	},
	10,
	2
);
add_action(
	'wp_login_failed',
	function ( $username, $error = null ) {
		if ( $error instanceof WP_Error && $error->get_error_code() === 'takht_locked' ) {
			return; // a locked address knocking again: the lock itself is logged once (takht-hardening.php)
		}
		$u = get_user_by( 'login', $username ) ?: get_user_by( 'email', $username );
		takht_audit( 'auth', 'login_failed', 'ورود ناموفق' . ( $u ? ' برای ' . $u->display_name : ' با نام کاربری ناشناخته' ), array( 'level' => 3, 'user_id' => 0, 'object_type' => 'user', 'object_id' => $u ? $u->ID : 0, 'security' => true, 'meta' => array( 'نام واردشده' => mb_substr( sanitize_text_field( $username ), 0, 60 ) ) ) );
	},
	10,
	2
);
add_action(
	'wp_logout',
	function ( $uid = 0 ) {
		$u = get_userdata( $uid ?: get_current_user_id() );
		if ( $u ) {
			takht_audit( 'auth', 'logout', 'خروج: ' . $u->display_name, array( 'user_id' => $u->ID, 'security' => true ) );
		}
	}
);
add_action(
	'retrieve_password',
	function ( $login ) {
		$u = get_user_by( 'login', $login );
		takht_audit( 'auth', 'lost_password', 'درخواست رمز تازه' . ( $u ? ': ' . $u->display_name : '' ), array( 'level' => 2, 'user_id' => 0, 'object_type' => 'user', 'object_id' => $u ? $u->ID : 0, 'security' => true ) );
	}
);
add_action(
	'after_password_reset',
	function ( $u ) {
		takht_audit( 'auth', 'password_reset', 'رمز تازه گذاشته شد: ' . $u->display_name, array( 'level' => 2, 'user_id' => $u->ID, 'security' => true ) );
	}
);
add_action(
	'user_register',
	function ( $uid ) {
		$u = get_userdata( $uid );
		if ( $u ) {
			$via = (string) get_user_meta( $uid, 'tg_joined_via', true );
			takht_audit( 'users', 'register', 'عضو تازه: ' . $u->display_name, array( 'object_type' => 'user', 'object_id' => $uid, 'meta' => array( 'ایمیل' => takht_audit_mask_email( $u->user_email ), 'نقش' => implode( '، ', $u->roles ) ) ) );
		}
	},
	40
);
add_action(
	'set_user_role',
	function ( $uid, $role, $old ) {
		if ( ! $old || array( $role ) === array_values( (array) $old ) ) {
			return;
		}
		$u = get_userdata( $uid );
		takht_audit( 'users', 'role', 'تغییر نقش ' . ( $u ? $u->display_name : '#' . $uid ) . ': ' . implode( '، ', (array) $old ) . ' ← ' . $role, array( 'level' => 3, 'object_type' => 'user', 'object_id' => $uid, 'security' => true ) );
	},
	10,
	3
);
add_action(
	'delete_user',
	function ( $uid ) {
		$u = get_userdata( $uid );
		takht_audit( 'users', 'delete', 'حذف حساب: ' . ( $u ? $u->display_name : '#' . $uid ), array( 'level' => 3, 'object_type' => 'user', 'object_id' => $uid, 'security' => true ) );
	}
);
add_action(
	'profile_update',
	function ( $uid, $old ) {
		$u = get_userdata( $uid );
		if ( ! $u || ! user_can( $u, 'edit_posts' ) ) {
			return;
		}
		$changed = array();
		if ( $old->user_email !== $u->user_email ) {
			$changed[] = 'ایمیل';
		}
		if ( $old->user_pass !== $u->user_pass ) {
			$changed[] = 'رمز';
		}
		if ( $changed ) {
			takht_audit( 'users', 'staff_profile', 'تغییر ' . implode( ' و ', $changed ) . ' حساب مدیر: ' . $u->display_name, array( 'level' => 3, 'object_type' => 'user', 'object_id' => $uid, 'security' => true ) );
		}
	},
	10,
	2
);

/* ---------- content, categories, media ---------- */

add_action(
	'post_updated',
	function ( $id, $after, $before ) {
		if ( ! in_array( $after->post_type, array( 'post', 'page' ), true ) || 'publish' !== $after->post_status || 'publish' !== $before->post_status || wp_is_post_revision( $id ) || ! get_current_user_id() ) {
			return;
		}
		$m = array();
		if ( $after->post_title !== $before->post_title ) {
			$m['عنوان قبلی'] = $before->post_title;
		}
		$d = mb_strlen( wp_strip_all_tags( $after->post_content ) ) - mb_strlen( wp_strip_all_tags( $before->post_content ) );
		if ( $d ) {
			$m['تغییر متن'] = ( $d > 0 ? '+' : '' ) . $d . ' نویسه';
		}
		if ( ! $m && $after->post_content === $before->post_content && $after->post_title === $before->post_title ) {
			return;
		}
		takht_audit( 'content', 'update', ( 'page' === $after->post_type ? 'ویرایش برگه: ' : 'ویرایش مقاله: ' ) . $after->post_title, array( 'object_type' => $after->post_type, 'object_id' => $id, 'meta' => $m ) );
	},
	20,
	3
);
add_action(
	'before_delete_post',
	function ( $id ) {
		$p = get_post( $id );
		if ( $p && in_array( $p->post_type, array( 'post', 'page' ), true ) ) {
			takht_audit( 'content', 'delete', 'پاک شدن همیشگی: ' . $p->post_title, array( 'level' => 4, 'object_type' => $p->post_type, 'object_id' => $id ) );
		}
	}
);
foreach ( array( 'created_term' => array( 'ساختن', 1 ), 'edited_term' => array( 'ویرایش', 1 ), 'delete_term' => array( 'حذف', 3 ) ) as $hook => $what ) {
	add_action(
		$hook,
		function ( $term_id, $tt_id, $tax ) use ( $what ) {
			if ( ! in_array( $tax, array( 'category', 'post_tag' ), true ) ) {
				return;
			}
			$t = get_term( $term_id, $tax );
			takht_audit( 'content', 'term', $what[0] . ( 'category' === $tax ? ' دسته: ' : ' برچسب: ' ) . ( $t && ! is_wp_error( $t ) ? $t->name : '#' . $term_id ), array( 'level' => $what[1], 'object_type' => $tax, 'object_id' => $term_id ) );
		},
		10,
		3
	);
}
add_action(
	'add_attachment',
	function ( $id ) {
		takht_audit( 'media', 'upload', 'بارگذاری فایل: ' . get_the_title( $id ), array( 'object_type' => 'attachment', 'object_id' => $id, 'meta' => array( 'نوع' => get_post_mime_type( $id ) ) ) );
	}
);
add_action(
	'delete_attachment',
	function ( $id ) {
		takht_audit( 'media', 'delete', 'حذف فایل: ' . get_the_title( $id ), array( 'level' => 3, 'object_type' => 'attachment', 'object_id' => $id ) );
	}
);

/* ---------- comments ---------- */

add_action(
	'wp_insert_comment',
	function ( $cid, $c ) {
		if ( $c->comment_type && 'comment' !== $c->comment_type ) {
			return;
		}
		$staff = (int) $c->user_id && user_can( (int) $c->user_id, 'edit_posts' );
		takht_audit( 'comments', $staff ? 'reply' : 'new', ( $staff ? 'پاسخ مدیر زیر «' : 'نظر تازه زیر «' ) . get_the_title( (int) $c->comment_post_ID ) . '»', array( 'object_type' => 'comment', 'object_id' => $cid, 'user_id' => (int) $c->user_id, 'meta' => array( 'نویسنده' => $c->comment_author, 'متن' => wp_trim_words( $c->comment_content, 24, '…' ) ) ) );
	},
	30,
	2
);
add_action(
	'transition_comment_status',
	function ( $new, $old, $c ) {
		$l = array( 'approved' => 'تأیید نظر', 'unapproved' => 'برگشت نظر به صف تأیید', 'spam' => 'اسپم شدن نظر', 'trash' => 'نظر به زباله‌دان رفت' );
		if ( $new === $old || ! isset( $l[ $new ] ) ) {
			return;
		}
		takht_audit( 'comments', 'status', $l[ $new ] . ' زیر «' . get_the_title( (int) $c->comment_post_ID ) . '»', array( 'level' => 'spam' === $new || 'trash' === $new ? 2 : 1, 'object_type' => 'comment', 'object_id' => (int) $c->comment_ID, 'meta' => array( 'نویسنده' => $c->comment_author ) ) );
	},
	10,
	3
);

/* ---------- shop ---------- */

add_action(
	'takht_order_received',
	function ( $id ) {
		takht_audit( 'shop', 'order', 'سفارش تازه: ' . preg_replace( '/^[^:]+:\s*/u', '', get_the_title( $id ) ), array( 'level' => 2, 'object_type' => 'order', 'object_id' => $id ) );
	},
	30
);
add_action(
	'takht_pay_reported',
	function ( $id ) {
		takht_audit( 'shop', 'pay', 'رسید واریز فرستاده شد: سفارش ' . $id, array( 'level' => 2, 'object_type' => 'order', 'object_id' => $id ) );
	},
	30
);
add_action(
	'takht_order_cancelled',
	function ( $id, $why = '' ) {
		takht_audit( 'shop', 'cancel', 'لغو سفارش به دست خریدار: سفارش ' . $id, array( 'level' => 2, 'object_type' => 'order', 'object_id' => $id, 'meta' => $why ? array( 'دلیل' => $why ) : array() ) );
	},
	30,
	2
);

/* ---------- settings, plugins, themes, updates ---------- */

function takht_audit_option_label( $name ) {
	$l = array( 'blogname' => 'نام سایت', 'blogdescription' => 'شعار سایت', 'siteurl' => 'نشانی وردپرس', 'home' => 'نشانی سایت', 'admin_email' => 'ایمیل مدیر', 'users_can_register' => 'ثبت‌نام وردپرس', 'default_role' => 'نقش پیش‌فرض', 'permalink_structure' => 'پیوندهای یکتا', 'posts_per_page' => 'تعداد مقاله در صفحه', 'show_on_front' => 'صفحهٔ اول', 'page_on_front' => 'برگهٔ صفحهٔ اول',
		'takht_account' => 'تنظیمات حساب‌های کاربری', 'takht_shop_settings' => 'تنظیمات فروشگاه', 'takht_shop_items' => 'محصولات فروشگاه', 'takht_video_settings' => 'تنظیمات ویدیو', 'takht_showcase' => 'ویترین صفحهٔ اول', 'takht_redirects' => 'تغییر مسیرها', 'takht_tree_links' => 'پیوندهای فهرست تاریخی' );
	return $l[ $name ] ?? null;
}
add_action(
	'updated_option',
	function ( $name, $old, $new ) {
		$label = takht_audit_option_label( $name );
		if ( ! $label ) {
			return;
		}
		$m = array();
		if ( is_array( $old ) && is_array( $new ) ) { // only the names of the fields that changed; secrets never stored
			$keys = array_keys( array_diff_assoc( array_map( 'maybe_serialize', $new ), array_map( 'maybe_serialize', $old ) ) + array_diff_assoc( array_map( 'maybe_serialize', $old ), array_map( 'maybe_serialize', $new ) ) );
			if ( ! $keys ) {
				return;
			}
			$m['فیلدهای تغییرکرده'] = implode( '، ', array_slice( $keys, 0, 20 ) );
		} elseif ( is_scalar( $old ) && is_scalar( $new ) && ! preg_match( '/key|secret|pass|card|token/i', $name ) ) {
			$m['قبلی']  = mb_substr( (string) $old, 0, 120 );
			$m['تازه'] = mb_substr( (string) $new, 0, 120 );
		}
		takht_audit( 'settings', 'option', 'تغییر «' . $label . '»', array( 'level' => in_array( $name, array( 'siteurl', 'home', 'admin_email', 'users_can_register', 'default_role' ), true ) ? 3 : 2, 'object_type' => 'option', 'meta' => $m ) );
	},
	10,
	3
);
add_action( 'activated_plugin', fn( $p ) => takht_audit( 'system', 'plugin_on', 'فعال شدن افزونه: ' . $p, array( 'level' => 3 ) ) );
add_action( 'deactivated_plugin', fn( $p ) => takht_audit( 'system', 'plugin_off', 'غیرفعال شدن افزونه: ' . $p, array( 'level' => 3 ) ) );
add_action( 'deleted_plugin', fn( $p ) => takht_audit( 'system', 'plugin_delete', 'حذف افزونه: ' . $p, array( 'level' => 3 ) ) );
add_action( 'switch_theme', fn( $n ) => takht_audit( 'system', 'theme', 'عوض شدن پوسته: ' . $n, array( 'level' => 4 ) ) );
add_action(
	'upgrader_process_complete',
	function ( $up, $o ) {
		$what = array( 'core' => 'وردپرس', 'plugin' => 'افزونه', 'theme' => 'پوسته', 'translation' => 'ترجمه' );
		$names = array_merge( (array) ( $o['plugins'] ?? array() ), (array) ( $o['themes'] ?? array() ) );
		takht_audit( 'system', 'update', 'به‌روزرسانی ' . ( $what[ $o['type'] ?? '' ] ?? '' ) . ( $names ? ': ' . implode( '، ', array_slice( $names, 0, 6 ) ) : '' ), array( 'level' => 2 ) );
	},
	10,
	2
);

/* ---------- e-mail ---------- */

add_action(
	'wp_mail_succeeded',
	function ( $d ) {
		takht_audit( 'mail', 'sent', 'ایمیل فرستاده شد: ' . mb_substr( (string) ( $d['subject'] ?? '' ), 0, 80 ), array( 'user_id' => get_current_user_id(), 'meta' => array( 'گیرنده' => implode( '، ', array_map( 'takht_audit_mask_email', (array) ( $d['to'] ?? array() ) ) ) ) ) );
	}
);
add_action(
	'wp_mail_failed',
	function ( $err ) {
		$d = (array) $err->get_error_data();
		takht_audit( 'mail', 'failed', 'ایمیل فرستاده نشد: ' . mb_substr( (string) ( $d['subject'] ?? '' ), 0, 80 ), array( 'level' => 4, 'meta' => array( 'خطا' => mb_substr( $err->get_error_message(), 0, 200 ), 'گیرنده' => implode( '، ', array_map( 'takht_audit_mask_email', (array) ( $d['to'] ?? array() ) ) ) ) ) );
	}
);

/* ---------- errors ---------- */

register_shutdown_function(
	function () {
		$e = error_get_last();
		if ( ! $e || ! in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ), true ) || ! function_exists( 'takht_audit' ) ) {
			return;
		}
		$file = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $e['file'] ) );
		takht_audit( 'php', 'fatal', 'خطای جدی PHP در ' . $file . ':' . $e['line'], array( 'level' => 5, 'user_id' => function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0, 'meta' => array( 'پیام' => mb_substr( $e['message'], 0, 500 ) ) ) );
	}
);
add_filter(
	'rest_post_dispatch',
	function ( $res, $server, $req ) {
		if ( $res instanceof WP_REST_Response && $res->get_status() >= 500 ) {
			$d = $res->get_data();
			takht_audit( 'rest', 'error', 'خطای سرور در ' . $req->get_method() . ' ' . $req->get_route(), array( 'level' => 4, 'meta' => array( 'کد' => $res->get_status(), 'پیام' => is_array( $d ) ? mb_substr( (string) ( $d['message'] ?? '' ), 0, 200 ) : '' ) ) );
		}
		return $res;
	},
	10,
	3
);

/* ---------- retention ---------- */

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'takht_audit_trim' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'takht_audit_trim' );
		}
	}
);
add_action(
	'takht_audit_trim',
	function () {
		global $wpdb;
		$t = takht_audit_table();
		$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE level <= 2 AND created < %s", gmdate( 'Y-m-d H:i:s', time() - 180 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
		$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE created < %s", gmdate( 'Y-m-d H:i:s', time() - 730 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}
);

/* ---------- reading: REST takht-panel/v1/audit ---------- */

function takht_audit_where( WP_REST_Request $r ) {
	global $wpdb;
	$w = array( '1=1' );
	if ( $r['level'] ) {
		$w[] = $wpdb->prepare( 'level >= %d', (int) $r['level'] );
	}
	if ( $r['channel'] ) {
		$w[] = $wpdb->prepare( 'channel = %s', (string) $r['channel'] );
	}
	if ( '' !== (string) $r['user'] ) {
		$w[] = $wpdb->prepare( 'user_id = %d', (int) $r['user'] );
	}
	if ( $r['q'] ) {
		$like = '%' . $wpdb->esc_like( (string) $r['q'] ) . '%';
		$w[]  = $wpdb->prepare( '(title LIKE %s OR meta LIKE %s OR ip LIKE %s OR action LIKE %s)', $like, $like, $like, $like );
	}
	$since = array( 'today' => strtotime( 'today', current_time( 'timestamp' ) ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ), '24h' => time() - DAY_IN_SECONDS, '7d' => time() - 7 * DAY_IN_SECONDS, '30d' => time() - 30 * DAY_IN_SECONDS ); // phpcs:ignore
	if ( isset( $since[ (string) $r['range'] ] ) ) {
		$w[] = $wpdb->prepare( 'created >= %s', gmdate( 'Y-m-d H:i:s', $since[ (string) $r['range'] ] ) );
	}
	if ( $r['after'] ) {
		$w[] = $wpdb->prepare( 'id > %d', (int) $r['after'] );
	}
	if ( $r['before'] ) {
		$w[] = $wpdb->prepare( 'id < %d', (int) $r['before'] );
	}
	return implode( ' AND ', $w );
}

function takht_audit_row( $r ) {
	static $users = array();
	$uid = (int) $r['user_id'];
	if ( $uid && ! isset( $users[ $uid ] ) ) {
		$u             = get_userdata( $uid );
		$users[ $uid ] = $u ? array( 'name' => $u->display_name, 'staff' => user_can( $u, 'edit_posts' ) ) : array( 'name' => '#' . $uid, 'staff' => false );
	}
	$link = '';
	$oid  = (int) $r['object_id'];
	if ( $oid ) {
		$panel = admin_url( 'admin.php?page=takht-panel' );
		switch ( $r['object_type'] ) {
			case 'post':
				$link = $panel . '#write?id=' . $oid;
				break;
			case 'page':
				$link = admin_url( 'post.php?post=' . $oid . '&action=edit' );
				break;
			case 'order':
				$link = $panel . '#orders';
				break;
			case 'comment':
				$link = $panel . '#comments';
				break;
			case 'user':
				$link = $panel . '#members';
				break;
			case 'attachment':
				$link = admin_url( 'post.php?post=' . $oid . '&action=edit' );
				break;
		}
	}
	return array(
		'id'      => (int) $r['id'],
		'ts'      => strtotime( $r['created'] . ' UTC' ),
		'level'   => (int) $r['level'],
		'channel' => $r['channel'],
		'action'  => $r['action'],
		'title'   => $r['title'],
		'user'    => $uid ? array_merge( array( 'id' => $uid ), $users[ $uid ] ) : null,
		'ip'      => $r['ip'],
		'ua'      => $r['ua'],
		'url'     => $r['url'],
		'object'  => $oid ? array( 'type' => $r['object_type'], 'id' => $oid, 'link' => $link ) : null,
		'meta'    => $r['meta'] ? json_decode( $r['meta'], true ) : null,
	);
}

add_action(
	'rest_api_init',
	function () {
		$dev = fn() => current_user_can( 'manage_options' ) && ( ! function_exists( 'takht_mode' ) || 'dev' === takht_mode() );
		register_rest_route(
			'takht-panel/v1',
			'/audit',
			array(
				'methods'             => 'GET',
				'permission_callback' => $dev,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t     = takht_audit_table();
					$where = takht_audit_where( $r );
					$per   = min( 2000, max( 10, (int) ( $r['per'] ?: 60 ) ) );
					$rows  = $wpdb->get_results( "SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT $per", ARRAY_A ); // phpcs:ignore
					$total = $r['after'] ? null : (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $where" ); // phpcs:ignore
					return array( 'rows' => array_map( 'takht_audit_row', $rows ), 'total' => $total, 'last' => (int) $wpdb->get_var( "SELECT MAX(id) FROM $t" ) ); // phpcs:ignore
				},
			)
		);
		register_rest_route(
			'takht-panel/v1',
			'/audit/stats',
			array(
				'methods'             => 'GET',
				'permission_callback' => $dev,
				'callback'            => function () {
					global $wpdb;
					$t     = takht_audit_table();
					$d24   = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
					$d7    = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
					$today = gmdate( 'Y-m-d H:i:s', strtotime( 'today', current_time( 'timestamp' ) ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ); // phpcs:ignore
					$hours = array();
					foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT FLOOR(UNIX_TIMESTAMP(created)/3600) AS h, level, COUNT(*) AS n FROM $t WHERE created >= %s GROUP BY h, level", $d24 ), ARRAY_A ) as $x ) { // phpcs:ignore
						$hours[ (int) $x['h'] ][ (int) $x['level'] ] = (int) $x['n'];
					}
					$now    = (int) floor( time() / 3600 );
					$series = array();
					for ( $h = $now - 23; $h <= $now; $h++ ) {
						$series[] = array( 'h' => $h * 3600, 'n' => $hours[ $h ] ?? new stdClass() );
					}
					$chan = array();
					foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT channel, COUNT(*) AS n FROM $t WHERE created >= %s GROUP BY channel ORDER BY n DESC", $d7 ), ARRAY_A ) as $x ) { // phpcs:ignore
						$chan[ $x['channel'] ] = (int) $x['n'];
					}
					$who = array();
					foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT user_id, COUNT(*) AS n FROM $t WHERE created >= %s AND user_id > 0 GROUP BY user_id ORDER BY n DESC LIMIT 12", $d7 ), ARRAY_A ) as $x ) { // phpcs:ignore
						$u = get_userdata( (int) $x['user_id'] );
						if ( $u ) {
							$who[] = array( 'id' => $u->ID, 'name' => $u->display_name, 'n' => (int) $x['n'], 'staff' => user_can( $u, 'edit_posts' ) );
						}
					}
					return array(
						'today'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE created >= %s", $today ) ), // phpcs:ignore
						'errors'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE level >= 4 AND created >= %s", $d24 ) ), // phpcs:ignore
						'failed'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE action = 'login_failed' AND created >= %s", $d24 ) ), // phpcs:ignore
						'staff'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM $t WHERE created >= %s AND ip <> '' AND user_id > 0", $today ) ), // phpcs:ignore
						'total'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ), // phpcs:ignore
						'first'   => strtotime( (string) $wpdb->get_var( "SELECT MIN(created) FROM $t" ) . ' UTC' ), // phpcs:ignore
						'series'  => $series,
						'channels' => $chan,
						'users'   => $who,
					);
				},
			)
		);
	}
);
