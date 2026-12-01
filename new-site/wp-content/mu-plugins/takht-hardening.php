<?php
/**
 * Plugin Name: Takht — درخواست‌ها و امنیت
 * Description: 2026-11-19 (owner's go-ahead, from the «لینک‌های شکسته» list): (1) visitors cannot list the admins'
 *   usernames (?author=N, /author/…, REST /wp/v2/users, users sitemap, author names in feeds and oEmbed); (2) article
 *   links that Baidu stored with broken encoding ("Ø¬Ø§Ù-…") are repaired and 301-redirected to the article;
 *   (3) the usual favicon / touch-icon addresses lead to the site's trophy icon; (4) `takht_is_probe()` tells known
 *   vulnerability scans apart, so the 404 log (takht-panel/tools.php) does not list them.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ============================================================
   1. Usernames stay private
   ============================================================ */

// ?author=1 and /author/name/ used to answer with the login name of each admin; for visitors they are now a plain 404.
add_filter(
	'request',
	function ( $vars ) {
		if ( ! is_admin() && ( isset( $vars['author'] ) || isset( $vars['author_name'] ) ) && ! is_user_logged_in() ) {
			return array( 'error' => '404' );
		}
		return $vars;
	}
);
add_filter(
	'redirect_canonical',
	function ( $to, $from ) {
		return ( ! is_user_logged_in() && preg_match( '/[?&]author=\d/i', (string) $from ) ) ? false : $to;
	},
	10,
	2
);

// REST: the users list (and each user) only for people who can write; the block editor and the panel still work.
add_filter(
	'rest_request_before_callbacks',
	function ( $response, $handler, $request ) {
		if ( 0 === strpos( $request->get_route(), '/wp/v2/users' ) && ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error( 'rest_forbidden', 'دسترسی ندارید.', array( 'status' => rest_authorization_required_code() ) );
		}
		return $response;
	},
	10,
	3
);

// The users sitemap listed /author/<login>/ for every admin.
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

// Feeds and embeds name the site instead of the account.
add_filter(
	'the_author',
	function ( $name ) {
		return ( is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST && ! is_user_logged_in() ) ) ? get_bloginfo( 'name' ) : $name;
	}
);
add_filter(
	'oembed_response_data',
	function ( $data ) {
		$data['author_name'] = get_bloginfo( 'name' );
		$data['author_url']  = home_url( '/' );
		return $data;
	}
);

/* ============================================================
   2 + 3. Before a 404: repair Baidu's broken encoding, and send icon requests to the trophy icon
   ============================================================ */

/**
 * "Ø¬Ø§Ù…" is UTF-8 Persian whose bytes were read as Latin-1 / Windows-1252 and then stored as UTF-8 again.
 * Turning each character back into its single byte gives the original text; null when it is not that kind of mix-up.
 */
function takht_fix_mojibake( $s ) {
	if ( ! preg_match( '/[\x{00C0}-\x{00DF}][\x{0080}-\x{00BF}\x{0152}-\x{2122}]/u', $s ) ) {
		return null;
	}
	static $cp1252 = array( 0x20AC => 0x80, 0x201A => 0x82, 0x0192 => 0x83, 0x201E => 0x84, 0x2026 => 0x85, 0x2020 => 0x86, 0x2021 => 0x87, 0x02C6 => 0x88, 0x2030 => 0x89, 0x0160 => 0x8A, 0x2039 => 0x8B, 0x0152 => 0x8C, 0x017D => 0x8E, 0x2018 => 0x91, 0x2019 => 0x92, 0x201C => 0x93, 0x201D => 0x94, 0x2022 => 0x95, 0x2013 => 0x96, 0x2014 => 0x97, 0x02DC => 0x98, 0x2122 => 0x99, 0x0161 => 0x9A, 0x203A => 0x9B, 0x0153 => 0x9C, 0x017E => 0x9E, 0x0178 => 0x9F );
	$bytes = '';
	foreach ( preg_split( '//u', $s, -1, PREG_SPLIT_NO_EMPTY ) as $ch ) {
		$cp = mb_ord( $ch, 'UTF-8' );
		if ( $cp <= 0xFF ) {
			$bytes .= chr( $cp );
		} elseif ( isset( $cp1252[ $cp ] ) ) {
			$bytes .= chr( $cp1252[ $cp ] );
		} else {
			return null;
		}
	}
	return ( mb_check_encoding( $bytes, 'UTF-8' ) && preg_match( '/\p{Arabic}/u', $bytes ) ) ? $bytes : null;
}

function takht_icon_url( $size ) {
	$file = $size >= 180 ? ( $size >= 512 ? 'icon-512.png' : ( 192 === $size ? 'icon-192.png' : 'apple-touch-icon.png' ) ) : 'favicon-32.png';
	return get_theme_file_uri( 'assets/img/' . $file );
}

add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$path = rawurldecode( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH ) ); // phpcs:ignore
		$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		// 2026-11-20: old pages kept by web archives (dejavu.org) ask for photos at the root ("/005023.jpg"); the files
		// live in /images/. Only a bare photo file name is sent there, and only when that photo exists.
		if ( preg_match( '~^/([0-9][0-9_-]{2,20}\.(jpe?g|png|gif))$~i', $path, $m ) && ( ! function_exists( 'tg_local_exists' ) || tg_local_exists( '/images/' . $m[1] ) ) ) {
			wp_safe_redirect( home_url( '/images/' . $m[1] ), 301, 'Takht' );
			exit;
		}
		// Baidu's broken encoding of an article address
		$fixed = takht_fix_mojibake( trim( $path, '/' ) );
		if ( $fixed ) {
			$slug = basename( $fixed );
			$post = get_page_by_path( $slug, OBJECT, array( 'post', 'page' ) );
			if ( ! $post ) {
				$found = get_posts( array( 'name' => sanitize_title( $slug ), 'post_type' => array( 'post', 'page' ), 'numberposts' => 1 ) );
				$post  = $found ? $found[0] : null;
			}
			if ( $post && 'publish' === $post->post_status ) {
				wp_safe_redirect( get_permalink( $post ), 301, 'Takht' );
				exit;
			}
		}
	},
	1
);

// Icons: /favicon.png, /apple-touch-icon(-precomposed).png, /assets|img|static|icon/favicon.ico, the old Joomla template
// icon … Checked before WordPress routes the request: WordPress treats any path ending in favicon.ico as its own.
add_action(
	'parse_request',
	function () {
		$path = rawurldecode( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH ) ); // phpcs:ignore
		if ( ! preg_match( '~/(apple-touch-icon[^/]*\.png|favicon[^/]*\.(ico|png|svg)|android-chrome[^/]*\.png|mstile[^/]*\.png)/?$~i', $path, $m ) || preg_match( '~/(wp-content|wp-includes|zabbix)/~i', $path ) || is_admin() ) {
			return;
		}
		$size = 0 === stripos( $m[1], 'apple' ) ? 180 : ( false !== stripos( $m[1], 'android' ) ? 192 : 32 );
		wp_safe_redirect( preg_match( '/\.ico$/i', $m[1] ) ? get_theme_file_uri( 'assets/img/favicon.ico' ) : takht_icon_url( $size ), 301, 'Takht' );
		exit;
	},
	0
);

// When no site icon is chosen in WordPress, its fallback (the WordPress logo, also used for /favicon.ico) is the trophy.
add_filter(
	'get_site_icon_url',
	function ( $url, $size ) {
		// not has_site_icon(): it runs this same filter and would loop forever
		return get_option( 'site_icon' ) ? $url : takht_icon_url( (int) $size );
	},
	10,
	2
);

/* ============================================================
   4. Known scans (they all got a 404, which is right; they only fill the «لینک‌های شکسته» list)
   ============================================================ */
function takht_is_probe( $path ) {
	$p = strtolower( (string) $path );
	return (bool) preg_match(
		'~^/(administrator|admin|login|signin|wp|wordpress|backup|backups|bk|bc|old|new|main|home|blog|console|graphql|solr|identity|owa|information|info|phpinfo|_profiler|webinterface|aspera|sitecore|cf_scripts|cgi-bin|vendor|telescope|actuator|debug|server-status|joomla|ipfs|elfinder)(/|$|\.|\?)'
		. '|^/wp-content/(plugins|themes)/(?!takht)'
		. '|^/(templates|modules|components|plugins|libraries|cache|cli|includes|installation|layouts|bin|logs|tmp)/'
		. '|^/@(fs|id|vite)/|/proc/self/|^/cdn-cgi/|[<>`{}$\\\\]'
		. '|\.(xml|txt|yml|yaml|json|js|ts|mjs|py|rb|csv|ini|log|sql|bak|old|orig|swp|env|npmrc|jsp|do|cc|axd|cgi|asp|aspx|php\d?)(\?.*)?$'
		. '|^/\?author=~',
		$p
	);
}

/*
 * 2026-11-30 (owner's go-ahead): sign-in attacks.
 * The event log showed a bot (102.22.171.84, 467 tries in six hours, plus 203.177.99.x) guessing passwords for a user
 * «admin» (there is none) through xmlrpc.php with a fake «Jetpack» name, and 193.37.33.x guessing «جام تخت جمشید» on
 * wp-login.php. The site uses no XML-RPC client (no Jetpack, no app, pingbacks unused).
 *
 * (1) XML-RPC is closed: xmlrpc.php answers 403 before WordPress checks any password; the pingback header and the RSD
 *     link are gone. One «XML-RPC بسته شد» row per address per hour goes to «گزارش رویدادها».
 * (2) Login lockout: 5 wrong passwords from one address within 15 minutes → that address cannot try again for 30
 *     minutes (wp-login.php and the site's «ورود با رمز»; sign-in codes have their own limits). A right password clears
 *     the count. Logged once per lock («قفل ورود», level 4).
 */
function takht_hard_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0';
}

if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	add_action(
		'plugins_loaded',
		function () {
			$k = 'tkh_xr_' . md5( takht_hard_ip() );
			if ( function_exists( 'takht_audit' ) && ! get_transient( $k ) ) {
				set_transient( $k, 1, HOUR_IN_SECONDS );
				takht_audit( 'auth', 'xmlrpc_blocked', 'درخواست XML-RPC رد شد (این درگاه بسته است)', array( 'level' => 2, 'user_id' => 0, 'security' => true ) );
			}
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'XML-RPC is disabled on this site.';
			exit;
		},
		0
	);
}
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', fn() => array() );
add_filter(
	'wp_headers',
	function ( $h ) {
		unset( $h['X-Pingback'] );
		return $h;
	}
);
remove_action( 'wp_head', 'rsd_link' );

define( 'TAKHT_LOCK_TRIES', 5 );
define( 'TAKHT_LOCK_WINDOW', 15 * MINUTE_IN_SECONDS );
define( 'TAKHT_LOCK_FOR', 30 * MINUTE_IN_SECONDS );

add_filter(
	'authenticate',
	function ( $user ) {
		$until = (int) get_transient( 'tkh_lock_' . md5( takht_hard_ip() ) );
		if ( $until > time() ) {
			$min = max( 1, (int) ceil( ( $until - time() ) / 60 ) );
			return new WP_Error( 'takht_locked', 'به‌خاطر چند رمز اشتباه پشت سر هم، ورود از این اتصال تا ' . strtr( (string) $min, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) ) . ' دقیقهٔ دیگر بسته است.' );
		}
		return $user;
	},
	99 // after WordPress's own checks, so a right password cannot slip past a lock
);
add_action(
	'wp_login_failed',
	function ( $username ) {
		$ip = takht_hard_ip();
		$k  = 'tkh_fail_' . md5( $ip );
		$n  = (int) get_transient( $k ) + 1;
		if ( $n >= TAKHT_LOCK_TRIES ) {
			delete_transient( $k );
			if ( (int) get_transient( 'tkh_lock_' . md5( $ip ) ) > time() ) {
				return; // already locked
			}
			set_transient( 'tkh_lock_' . md5( $ip ), time() + TAKHT_LOCK_FOR, TAKHT_LOCK_FOR );
			if ( function_exists( 'takht_audit' ) ) {
				takht_audit( 'auth', 'login_locked', 'قفل ورود: ' . TAKHT_LOCK_TRIES . ' رمز اشتباه پشت سر هم، ۳۰ دقیقه بسته شد', array( 'level' => 4, 'user_id' => 0, 'security' => true, 'meta' => array( 'آخرین نام واردشده' => mb_substr( sanitize_text_field( (string) $username ), 0, 60 ) ) ) );
			}
			return;
		}
		set_transient( $k, $n, TAKHT_LOCK_WINDOW );
	},
	20
);
add_action(
	'wp_login',
	function () {
		delete_transient( 'tkh_fail_' . md5( takht_hard_ip() ) );
	}
);

/*
 * 2026-12-01 (owner: «دوباره دارن سعی میکنن ورود کنن … بخش ادمین رو از طریق این url مخفی کن», then «میخوام کلا این
 * لینک wp-login.php برای هیچکس باز نشه»): hidden staff sign-in.
 * The sign-in form lives ONLY at home_url( TAKHT_LOGIN_SLUG ) (the same wp-login.php code, loaded there on wp_loaded,
 * like the known «hide login» plugins). Every address WordPress builds for wp-login.php (form action, lost password,
 * log out, reset links in mails) is rewritten to that address. wp-login.php itself answers 404 to everyone — signed in
 * or not, any spelling (//, ///, %77p-login, WP-LOGIN.PHP: checked by $pagenow AND the file PHP runs) — except reset
 * links mailed before this change (action rp / resetpass, which need a secret key) and postpass. A real /wp-admin/ file
 * answers 404 to anyone not signed in (admin-ajax.php / admin-post.php stay open), so it never redirects to the form.
 * /login, /admin, /dashboard shortcuts removed; application passwords off. Kill switch: define('TAKHT_LOGIN_GATE',
 * false) in wp-config.php. The address can be changed with option `takht_login_slug`.
 */
function takht_login_slug() {
	$s = sanitize_title( (string) get_option( 'takht_login_slug', '' ) );
	return '' !== $s ? $s : 'darvazeh-4de688';
}
function takht_gate_404() {
	status_header( 404 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	$home = esc_url( home_url( '/' ) );
	$name = esc_html( get_bloginfo( 'name' ) );
	echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>صفحه پیدا نشد — ' . $name . '</title></head>'
		. '<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#0f0b07;color:#e9dcc0;font-family:Vazirmatn,Tahoma,sans-serif;text-align:center">'
		. '<div><div style="font-size:64px;color:#d8b24a;font-weight:800">۴۰۴</div><p>صفحه‌ای که دنبالش هستید پیدا نشد.</p><p><a href="' . $home . '" style="color:#f0d27a">بازگشت به ' . $name . '</a></p></div></body></html>';
	exit;
}
function takht_gate_path() {
	$path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ); // phpcs:ignore
	$base = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) + 1 );
	}
	return $path;
}

if ( ! defined( 'TAKHT_LOGIN_GATE' ) || TAKHT_LOGIN_GATE ) {
	add_filter( 'wp_is_application_passwords_available', '__return_false' );
	remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );

	// every wp-login.php address WordPress builds → the secret address (query string kept)
	$tkh_swap = function ( $url ) {
		if ( false === strpos( (string) $url, 'wp-login.php' ) ) {
			return $url;
		}
		$q = (string) wp_parse_url( $url, PHP_URL_QUERY );
		return home_url( '/' . takht_login_slug() . '/' ) . ( '' !== $q ? '?' . $q : '' );
	};
	add_filter( 'site_url', $tkh_swap, 100 );
	add_filter( 'network_site_url', $tkh_swap, 100 );
	add_filter( 'wp_redirect', $tkh_swap, 100 );
	add_filter( 'login_url', $tkh_swap, 100 );
	add_filter( 'logout_url', $tkh_swap, 100 );
	add_filter( 'lostpassword_url', $tkh_swap, 100 );
	add_filter( 'register_url', $tkh_swap, 100 );

	add_action(
		'init',
		function () {
			if ( takht_login_slug() === takht_gate_path() ) {
				$GLOBALS['takht_gate_form'] = true;
				return; // the form is loaded on wp_loaded
			}
			$page = $GLOBALS['pagenow'] ?? '';
			if ( 'wp-login.php' === $page || 'wp-login.php' === strtolower( basename( (string) ( $_SERVER['SCRIPT_FILENAME'] ?? '' ) ) ) ) { // phpcs:ignore
				$act = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore
				if ( in_array( $act, array( 'rp', 'resetpass', 'postpass' ), true ) ) {
					return;
				}
				if ( function_exists( 'takht_audit' ) ) {
					$k = 'tkh_gate_' . md5( takht_hard_ip() );
					if ( ! get_transient( $k ) ) {
						set_transient( $k, 1, HOUR_IN_SECONDS );
						takht_audit( 'auth', 'login_hidden', 'درخواست صفحهٔ ورود مدیران بدون نشانی مخفی (۴۰۴ داده شد)', array( 'level' => 2, 'user_id' => 0, 'security' => true ) );
					}
				}
				takht_gate_404();
			}
			// only a real /wp-admin/ page (the file PHP runs), not a script that merely defines WP_ADMIN
			$file = str_replace( '\\', '/', (string) ( $_SERVER['SCRIPT_FILENAME'] ?? '' ) ); // phpcs:ignore
			if ( ! is_user_logged_in() && false !== strpos( $file, '/wp-admin/' ) && ! wp_doing_ajax() && ! in_array( $page, array( 'admin-post.php', 'admin-ajax.php' ), true ) ) {
				takht_gate_404();
			}
		},
		0
	);

	add_action(
		'wp_loaded',
		function () {
			if ( empty( $GLOBALS['takht_gate_form'] ) ) {
				return;
			}
			global $pagenow, $error, $interim_login, $action, $user_login; // wp-login.php expects to run at file scope
			$pagenow = 'wp-login.php'; // phpcs:ignore
			nocache_headers();
			require ABSPATH . 'wp-login.php';
			exit;
		},
		1
	);
}
