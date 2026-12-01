<?php
/**
 * «فنی ← اعضا و نقش‌ها» round 2 (2026-12-01, owner: add members, more access levels, block or delete them; «پر آپشن‌تر»).
 * Five levels, each a real WordPress role (so WordPress itself enforces what the person can do) plus the panel's menu mode
 * (`takht_mode`, shell.php):
 *   dev         administrator + menu «فنی»          everything
 *   admin       administrator, no «فنی» menu        everything in the panel
 *   editor      editor                              all articles, categories, comments, shop, reports (no settings/users)
 *   author      author                              writes and publishes own articles (WordPress's editor; no panel)
 *   contributor contributor                         sends drafts only; an editor publishes them
 * New members get WordPress's own e-mail with a link to set their password (nobody types a password for them). Block =
 * user meta `tg_blocked` (the theme's `authenticate` filter refuses the sign-in) + all sessions ended. Delete = their
 * articles go to another member first (articles are never deleted). Rules: never yourself, always one developer left.
 * Screen: panel-staff.js (EXT.team). Developers only (manage_options + dev mode), like the old /team route.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function takht_staff_levels() {
	return array(
		'dev'         => array( 'label' => 'توسعه‌دهنده', 'role' => 'administrator', 'desc' => 'همه‌چیز، به‌اضافهٔ بخش «فنی»: افزونه‌ها، پوسته، کاربران، گزارش رویدادها و پشتیبان‌ها.' ),
		'admin'       => array( 'label' => 'مدیر سایت', 'role' => 'administrator', 'desc' => 'همهٔ بخش‌های پنل؛ بخش «فنی» در منویش نیست.' ),
		'editor'      => array( 'label' => 'ویرایشگر محتوا', 'role' => 'editor', 'desc' => 'همهٔ مقاله‌ها، دسته‌ها، نظرها، فروشگاه و گزارش‌ها. تنظیمات و کاربران را نمی‌بیند.' ),
		'author'      => array( 'label' => 'نویسنده', 'role' => 'author', 'desc' => 'مقاله‌های خودش را می‌نویسد و منتشر می‌کند؛ پنل را نمی‌بیند (ویرایشگر وردپرس).' ),
		'contributor' => array( 'label' => 'همکار', 'role' => 'contributor', 'desc' => 'فقط پیش‌نویس می‌فرستد؛ انتشار با ویرایشگر یا مدیر است.' ),
	);
}

function takht_staff_level_of( $u ) {
	$u = $u instanceof WP_User ? $u : get_userdata( (int) $u );
	if ( ! $u ) {
		return '';
	}
	if ( in_array( 'administrator', $u->roles, true ) ) {
		return 'dev' === takht_mode( $u->ID ) ? 'dev' : 'admin';
	}
	foreach ( array( 'editor', 'author', 'contributor' ) as $r ) {
		if ( in_array( $r, $u->roles, true ) ) {
			return $r;
		}
	}
	return '';
}

function takht_staff_devs( $except = 0 ) {
	return array_values( array_filter( get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ), fn( $id ) => (int) $id !== (int) $except && 'dev' === takht_mode( (int) $id ) && '1' !== (string) get_user_meta( (int) $id, 'tg_blocked', true ) ) );
}

function takht_staff_row( $u ) {
	$last = (int) get_user_meta( $u->ID, 'tg_last_login', true );
	return array(
		'id'      => $u->ID,
		'name'    => $u->display_name,
		'login'   => $u->user_login,
		'email'   => $u->user_email,
		'avatar'  => get_avatar_url( $u->ID, array( 'size' => 80 ) ),
		'level'   => takht_staff_level_of( $u ),
		'blocked' => '1' === (string) get_user_meta( $u->ID, 'tg_blocked', true ),
		'me'      => get_current_user_id() === $u->ID,
		'posts'   => (int) count_user_posts( $u->ID, 'post' ),
		'joined'  => mysql2date( 'c', $u->user_registered, false ),
		'last'    => $last ? gmdate( 'c', $last ) : '',
	);
}

function takht_staff_err( $msg, $code = 400 ) {
	return new WP_Error( 'takht_staff', $msg, array( 'status' => $code ) );
}

/** Put a user on a level (role + menu mode). */
function takht_staff_set_level( $id, $level ) {
	$lv = takht_staff_levels();
	if ( ! isset( $lv[ $level ] ) ) {
		return takht_staff_err( 'سطح دسترسی نامعتبر است.' );
	}
	$u = new WP_User( $id );
	$u->set_role( $lv[ $level ]['role'] );
	if ( 'administrator' === $lv[ $level ]['role'] || in_array( $level, array( 'editor' ), true ) ) {
		update_user_meta( $id, 'takht_mode', 'dev' === $level ? 'dev' : 'editor' );
	}
	return true;
}

// last sign-in for staff too (members get it from the theme's own sign-in)
add_action( 'wp_login', function ( $login, $u ) {
	if ( $u instanceof WP_User && user_can( $u, 'edit_posts' ) ) {
		update_user_meta( $u->ID, 'tg_last_login', time() );
	}
}, 10, 2 );

add_action( 'rest_api_init', function () {
	$dev = function () {
		return current_user_can( 'manage_options' ) && 'dev' === takht_mode();
	};
	$route = function ( $path, $methods, $cb ) use ( $dev ) {
		register_rest_route( 'takht-panel/v1', $path, array( 'methods' => $methods, 'permission_callback' => $dev, 'callback' => $cb ) );
	};

	$route( '/staff', 'GET', function () {
		$users = get_users( array( 'role__in' => array( 'administrator', 'editor', 'author', 'contributor' ), 'orderby' => 'registered', 'order' => 'ASC' ) );
		$lv    = takht_staff_levels();
		return array(
			'rows'   => array_map( 'takht_staff_row', $users ),
			'levels' => array_map( fn( $k ) => array( 'key' => $k, 'label' => $lv[ $k ]['label'], 'desc' => $lv[ $k ]['desc'] ), array_keys( $lv ) ),
			'me'     => get_current_user_id(),
		);
	} );

	$route( '/staff', 'POST', function ( WP_REST_Request $r ) {
		$email = sanitize_email( (string) $r['email'] );
		$name  = sanitize_text_field( (string) $r['name'] );
		$level = sanitize_key( (string) $r['level'] );
		if ( ! is_email( $email ) ) {
			return takht_staff_err( 'نشانی ایمیل درست نیست.' );
		}
		if ( email_exists( $email ) ) {
			return takht_staff_err( 'با این ایمیل حسابی هست. اگر عضو سایت است، از فهرست «کاربران سایت» پیدایش کنید.' );
		}
		if ( ! isset( takht_staff_levels()[ $level ] ) ) {
			return takht_staff_err( 'سطح دسترسی را انتخاب کنید.' );
		}
		$base  = sanitize_user( strtolower( strstr( $email, '@', true ) ), true ) ?: 'staff';
		$login = $base;
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}
		$id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'display_name' => '' !== $name ? $name : $login,
				'first_name'   => $name,
				'user_pass'    => wp_generate_password( 32, true, true ), // never shown: the person sets their own
				'role'         => takht_staff_levels()[ $level ]['role'],
			)
		);
		if ( is_wp_error( $id ) ) {
			return takht_staff_err( $id->get_error_message() );
		}
		takht_staff_set_level( $id, $level );
		$sent = true;
		if ( false !== $r['send'] ) {
			try {
				wp_new_user_notification( $id, null, 'user' ); // WordPress's own mail: a link to set the password
			} catch ( Throwable $e ) {
				$sent = false;
			}
		}
		if ( function_exists( 'takht_log' ) ) {
			takht_log( 'team', 0, 'عضو تازهٔ پنل: ' . ( '' !== $name ? $name : $login ) . ' (' . takht_staff_levels()[ $level ]['label'] . ')' );
		}
		return array( 'ok' => true, 'row' => takht_staff_row( get_userdata( $id ) ), 'sent' => $sent );
	} );

	$route( '/staff/(?P<id>\d+)', 'POST', function ( WP_REST_Request $r ) {
		$id = absint( $r['id'] );
		$u  = get_userdata( $id );
		if ( ! $u || ! takht_staff_level_of( $u ) ) {
			return takht_staff_err( 'این عضو پیدا نشد.', 404 );
		}
		$me  = get_current_user_id() === $id;
		$was = takht_staff_level_of( $u );
		if ( null !== $r['level'] ) {
			$level = sanitize_key( (string) $r['level'] );
			if ( 'dev' === $was && 'dev' !== $level && ! takht_staff_devs( $id ) ) {
				return takht_staff_err( 'دست‌کم یک توسعه‌دهنده باید بماند.' );
			}
			$ok = takht_staff_set_level( $id, $level );
			if ( is_wp_error( $ok ) ) {
				return $ok;
			}
			if ( function_exists( 'takht_log' ) ) {
				takht_log( 'team', 0, $u->display_name . ' ← ' . takht_staff_levels()[ $level ]['label'] );
			}
		}
		if ( null !== $r['name'] && '' !== trim( (string) $r['name'] ) ) {
			wp_update_user( array( 'ID' => $id, 'display_name' => sanitize_text_field( (string) $r['name'] ) ) );
		}
		if ( null !== $r['block'] ) {
			if ( $me ) {
				return takht_staff_err( 'حساب خودتان را نمی‌توانید ببندید.' );
			}
			if ( $r['block'] ) {
				if ( 'dev' === $was && ! takht_staff_devs( $id ) ) {
					return takht_staff_err( 'دست‌کم یک توسعه‌دهندهٔ فعال باید بماند.' );
				}
				update_user_meta( $id, 'tg_blocked', '1' );
				WP_Session_Tokens::get_instance( $id )->destroy_all(); // signed out everywhere at once
			} else {
				delete_user_meta( $id, 'tg_blocked' );
			}
			if ( function_exists( 'takht_log' ) ) {
				takht_log( 'team', 0, $u->display_name . ( $r['block'] ? ' مسدود شد' : ' از مسدودی درآمد' ) );
			}
		}
		if ( $r['reset'] ) {
			$sent = retrieve_password( $u->user_login ); // WordPress's own «set a new password» mail
			if ( is_wp_error( $sent ) ) {
				return takht_staff_err( 'ایمیل فرستاده نشد: ' . $sent->get_error_message(), 502 );
			}
		}
		return array( 'ok' => true, 'row' => takht_staff_row( get_userdata( $id ) ) );
	} );

	$route( '/staff/(?P<id>\d+)', 'DELETE', function ( WP_REST_Request $r ) {
		$id = absint( $r['id'] );
		$u  = get_userdata( $id );
		$to = absint( $r['reassign'] );
		if ( ! $u || ! takht_staff_level_of( $u ) ) {
			return takht_staff_err( 'این عضو پیدا نشد.', 404 );
		}
		if ( get_current_user_id() === $id ) {
			return takht_staff_err( 'حساب خودتان را نمی‌توانید پاک کنید.' );
		}
		if ( 'dev' === takht_staff_level_of( $u ) && ! takht_staff_devs( $id ) ) {
			return takht_staff_err( 'دست‌کم یک توسعه‌دهنده باید بماند.' );
		}
		if ( ! $to || $to === $id || ! user_can( $to, 'edit_posts' ) ) {
			return takht_staff_err( 'مقاله‌های این عضو باید به عضو دیگری سپرده شوند؛ یکی را انتخاب کنید.' );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$name = $u->display_name;
		if ( ! wp_delete_user( $id, $to ) ) { // their articles and pages move to $to; nothing is deleted with them
			return takht_staff_err( 'حذف انجام نشد.', 500 );
		}
		if ( function_exists( 'takht_log' ) ) {
			takht_log( 'team', 0, 'عضو پنل حذف شد: ' . $name . ' (مقاله‌ها به ' . get_userdata( $to )->display_name . ')' );
		}
		return array( 'ok' => true );
	} );
} );
