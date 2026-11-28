<?php
/**
 * Admin shell (2026-11-19, owner's request: "the admin is confusing; a slide-out sidebar, the developer's things apart,
 * the content editor must not get lost").
 *
 * One sidebar for the whole wp-admin instead of WordPress's 40-item menu plus the panel's own tabs. Pattern after the
 * 21st.dev component "Rail Panel Sidebar" (dhxwhy; code retrieved): an icon rail of sections and a context panel with
 * the section's items; pin to dock it, unpin to fold it into the rail, and the panel peeks over the page on hover.
 * Rewritten as plain JS/CSS in the site's tokens (takht-panel/shell.js, shell.css). Also: Ctrl+K command palette.
 *
 * Two kinds of admin ("mode", user meta `takht_mode`): `editor` (content editor: content, shop, reports, structure)
 * and `dev` (developer: all of that plus the «فنی» section with WordPress's own technical screens). It only shapes the
 * menu; WordPress permissions are unchanged. Administrators without a saved mode count as `dev`.
 *
 * Escape hatch: add ?tk_classic=1 to any admin URL to get WordPress's own menu back for that page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_SHELL_VERSION', '1.0.12' );

function takht_mode( $user_id = 0 ) {
	$id = $user_id ? $user_id : get_current_user_id();
	$m  = get_user_meta( $id, 'takht_mode', true );
	if ( 'editor' === $m || 'dev' === $m ) {
		return $m;
	}
	return user_can( $id, 'manage_options' ) ? 'dev' : 'editor';
}

function takht_shell_on() {
	return is_admin() && current_user_can( TAKHT_PANEL_CAP ) && empty( $_GET['tk_classic'] ) && ! wp_doing_ajax(); // phpcs:ignore
}

/** The sidebar: sections of [label, url, icon, hint, badge-key]. Only items the user may open are listed. */
function takht_shell_sections() {
	$p   = admin_url( 'admin.php?page=takht-panel' );
	$a   = 'admin_url';
	$can = 'current_user_can';
	$sec = array(
		array(
			'id'    => 'home',
			'label' => 'خانه',
			'icon'  => 'home',
			'hint'  => 'نمای کلی سایت و کارهای امروز',
			'items' => array(
				array( 'پیشخوان', $p . '#dashboard', 'home', 'کارهای امروز، آمار و میان‌برها' ),
				array( 'آمار بازدید', $p . '#stats', 'chart', 'بازدید روزانه، پرخواننده‌ها و تاریخچهٔ تغییرات' ),
			),
		),
		array(
			'id'    => 'content',
			'label' => 'محتوا',
			'icon'  => 'doc',
			'hint'  => 'مقاله، ویدیو، عکس و دیدگاه',
			'cta'   => array( 'مقالهٔ تازه', $p . '#write' ),
			'items' => array(
				array( 'نوشتن مقاله', $p . '#write', 'edit', 'ویرایشگر پنل با عکس، برچسب و زمان‌بندی' ),
				array( 'مقاله‌ها', $p . '#articles', 'doc', 'جست‌وجو، فیلتر و کار گروهی روی مقاله‌ها' ),
				array( 'بازبینی دسته‌ها', $p . '#review', 'sort', 'مقاله‌هایی که هنوز دسته ندارند', 'review' ),
				array( 'ویدیوها', $p . '#videos', 'play', 'کانال یوتیوب و پیوند ویدیو با مقاله' ),
				array( 'ویترین صفحهٔ اول', $p . '#showcase', 'star', 'مقاله‌های برگزیدهٔ صفحهٔ اول' ),
				array( 'کتابخانهٔ رسانه', $a( 'upload.php' ), 'photo', 'همهٔ عکس‌ها و فایل‌های بارگذاری‌شده' ),
				array( 'نظرها', $p . '#comments', 'chat', 'نظرهای عضوها زیر مقاله‌ها؛ تأیید و پاسخ', 'comments' ),
				array( 'جست‌وجو و جایگزینی', $p . '#replace', 'swap', 'یک عبارت را در همهٔ مقاله‌ها عوض کنید' ),
			),
		),
		array(
			'id'    => 'shop',
			'label' => 'فروشگاه',
			'icon'  => 'bag',
			'hint'  => 'سفارش‌ها و محصولات',
			'items' => array(
				array( 'سفارش‌ها', $p . '#orders', 'flag', 'درخواست‌های خرید و پیگیری آن‌ها', 'orders' ),
				array( 'محصولات', $p . '#shop', 'bag', 'افزودن، ویرایش و ترتیب محصولات' ),
				array( 'تنظیمات فروشگاه', $p . '#shopset', 'gear', 'باز و بسته بودن، تماس، متن‌ها' ),
			),
		),
		array(
			'id'    => 'care',
			'label' => 'رسیدگی',
			'icon'  => 'tool',
			'hint'  => 'گزارش‌ها و خرابی‌ها',
			'items' => array(
				array( 'گزارش‌های خوانندگان', $p . '#reports', 'flag', 'غلط‌ها و پیشنهادهایی که خوانندگان فرستاده‌اند', 'reports' ),
				array( 'لینک‌های شکسته', $p . '#links', 'unlink', 'نشانی‌هایی که پیدا نشدند', 'links' ),
				array( 'عکس‌های گم‌شده', $p . '#photos', 'photo', 'عکس‌هایی که فایلشان روی سرور نیست' ),
				array( 'کیفیت محتوا', $p . '#quality', 'check', 'مقاله‌های بی‌عکس، کوتاه یا بی‌برچسب' ),
			),
		),
		array(
			'id'    => 'site',
			'label' => 'ساختار سایت',
			'icon'  => 'layers',
			'hint'  => 'دسته‌ها، برگه‌ها و منو',
			'cta'   => array( 'دستهٔ تازه', $p . '#categories?new=1' ),
			'items' => array(
				array( 'دسته‌ها و برچسب‌ها', $p . '#categories', 'tree', 'ساختن، نام‌گذاری و مرتب کردن دسته‌ها' ),
				array( 'فهرست تاریخی', $p . '#tree', 'tree', 'لینک‌های منوی تیم ملی، مسابقات و ورزش بانوان' ),
				array( 'کاربران سایت', $p . '#members', 'user', 'عضوهای سایت، ورود با پیامک و تنظیمات حساب' ),
				array( 'برگه‌ها', $p . '#pages', 'page', 'برگه‌های ثابت مثل «درباره»' ),
				array( 'منوی سایت', $a( 'nav-menus.php' ), 'menu', 'فهرست پیوندهای بالای سایت' ),
				array( 'نام و شعار سایت', $p . '#settings', 'gear', 'نام سایت، شعار و تعداد مقاله در هر صفحه' ),
			),
		),
	);
	if ( 'dev' === takht_mode() ) {
		$dev = array(
			array( 'اعضا و نقش‌ها', $p . '#team', 'users', 'چه کسی ویرایشگر محتواست و چه کسی توسعه‌دهنده' ),
			array( 'گزارش رویدادها', $p . '#logs', 'pulse', 'همهٔ رویدادهای سایت: ورودها، خطاها، تغییرات، سفارش‌ها' ),
			array( 'پشتیبان‌ها', $p . '#backup', 'archive', 'پشتیبان خودکار روزانه و هفتگی، دانلود' ),
			array( 'سلامت سایت', $a( 'site-health.php' ), 'pulse', 'بررسی خودکار وردپرس' ),
			array( 'به‌روزرسانی‌ها', $a( 'update-core.php' ), 'refresh', 'وردپرس، افزونه‌ها و پوسته‌ها', 'updates' ),
			array( 'افزونه‌ها', $a( 'plugins.php' ), 'plug', 'افزونه‌های نصب‌شده' ),
			array( 'پوسته‌ها', $a( 'themes.php' ), 'brush', 'پوستهٔ فعال و پوسته‌های دیگر' ),
			array( 'کاربران', $a( 'users.php' ), 'user', 'حساب‌ها، رمزها و نقش‌های وردپرس' ),
			array( 'تنظیمات وردپرس', $a( 'options-general.php' ), 'gear', 'عمومی، خواندن، پیوندهای یکتا، رسانه' ),
			array( 'ابزارها', $a( 'tools.php' ), 'tool', 'درون‌ریزی، برون‌بری و ابزارهای دیگر' ),
		);
		if ( function_exists( 'takht_setup_screen' ) ) {
			$dev[] = array( 'راه‌اندازی تخت جمشید', $a( 'tools.php?page=takht-setup' ), 'rocket', 'ساختن برگه‌ها و تنظیمات اولیه' );
		}
		$dev[] = array( 'فهرست کامل نوشته‌ها', $a( 'edit.php' ), 'doc', 'فهرست خود وردپرس، با همهٔ ستون‌ها' );
		$dev[] = array( 'منوی کلاسیک وردپرس', add_query_arg( 'tk_classic', '1' ), 'classic', 'همین صفحه با منوی خود وردپرس' );
		$sec[] = array( 'id' => 'dev', 'label' => 'فنی', 'icon' => 'code', 'hint' => 'فقط برای توسعه‌دهنده', 'dev' => true, 'items' => $dev );
	}
	// drop what this user may not open
	$gate = array( 'upload.php' => 'upload_files', 'edit-comments.php' => 'moderate_comments', 'nav-menus.php' => 'edit_theme_options', 'plugins.php' => 'activate_plugins', 'themes.php' => 'switch_themes', 'users.php' => 'list_users', 'options-general.php' => 'manage_options', 'update-core.php' => 'update_core', 'site-health.php' => 'view_site_health_checks', 'tools.php' => 'manage_options' );
	foreach ( $sec as &$s ) {
		$s['items'] = array_values(
			array_filter(
				$s['items'],
				function ( $it ) use ( $gate, $can ) {
					foreach ( $gate as $file => $cap ) {
						if ( false !== strpos( $it[1], '/wp-admin/' . $file ) && ! $can( $cap ) ) {
							return false;
						}
					}
					return true;
				}
			)
		);
	}
	unset( $s );
	return $sec;
}

/* ---------- early: no flash of WordPress's menu ---------- */
add_action(
	'admin_head',
	function () {
		if ( ! takht_shell_on() ) {
			return;
		}
		// tk-pre hides WordPress's menu and reserves the room; shell.js swaps it for tk-ready. If shell.js never runs,
		// WordPress's own menu comes back after 4 s, so the admin can never be left without a menu.
		echo "<script>(function(d){var c=d.documentElement.classList,p;try{p=localStorage.getItem('tkPin')}catch(e){}if(p===null)p=innerWidth>=1280?'1':'0';c.add('tk-pre');if(p==='1')c.add('tk-pinned');try{if(localStorage.getItem('tkTheme')==='ps')c.add('tk-th-ps')}catch(e){}setTimeout(function(){if(!c.contains('tk-ready'))c.remove('tk-pre','tk-pinned')},4000)})(document)</script>\n";
	},
	1
);

add_filter(
	'admin_body_class',
	function ( $c ) {
		return takht_shell_on() ? $c . ' tk-mode-' . takht_mode() : $c;
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! takht_shell_on() ) {
			return;
		}
		$base = plugins_url( '/', __FILE__ );
		$fonts = get_theme_file_path( 'assets/css/fonts.css' );
		if ( file_exists( $fonts ) ) {
			wp_enqueue_style( 'takht-panel-fonts', get_theme_file_uri( 'assets/css/fonts.css' ), array(), TAKHT_SHELL_VERSION );
		}
		wp_enqueue_style( 'takht-shell', $base . 'shell.css', array(), TAKHT_SHELL_VERSION );
		wp_enqueue_script( 'takht-shell', $base . 'shell.js', array(), TAKHT_SHELL_VERSION, true );
		$u = wp_get_current_user();
		$c = wp_count_comments();
		$updates = function_exists( 'wp_get_update_data' ) && current_user_can( 'update_core' ) ? (int) wp_get_update_data()['counts']['total'] : 0;
		wp_localize_script(
			'takht-shell',
			'TK_SHELL',
			array(
				'sections' => takht_shell_sections(),
				'panel'    => admin_url( 'admin.php?page=takht-panel' ),
				'admin'    => admin_url(),
				'home'     => home_url( '/' ),
				'rest'     => esc_url_raw( rest_url() ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'logout'   => wp_logout_url(),
				'profile'  => admin_url( 'profile.php' ),
				'mode'     => takht_mode(),
				'user'     => array( 'name' => $u->display_name, 'avatar' => get_avatar_url( $u->ID, array( 'size' => 64 ) ) ),
				'badges'   => array( 'comments' => (int) $c->moderated, 'updates' => $updates ),
				'devPages' => array( 'plugins.php', 'plugin-install.php', 'plugin-editor.php', 'themes.php', 'theme-editor.php', 'theme-install.php', 'users.php', 'user-new.php', 'options-general.php', 'options-writing.php', 'options-reading.php', 'options-discussion.php', 'options-media.php', 'options-permalink.php', 'options-privacy.php', 'tools.php', 'import.php', 'export.php', 'site-health.php', 'update-core.php', 'customize.php', 'network.php', 'export-personal-data.php', 'erase-personal-data.php' ),
				'canPages' => current_user_can( 'edit_pages' ),
				'canMedia' => current_user_can( 'upload_files' ),
			)
		);
	}
);

// A sidebar button at the very start of the toolbar (it also opens the drawer on phones).
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( ! takht_shell_on() ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'tk-toggle',
				'title' => '<span class="tk-ab-burger" aria-hidden="true"><i></i><i></i><i></i></span><span class="screen-reader-text">باز و بسته کردن منو</span>',
				'href'  => '#',
				'meta'  => array( 'class' => 'tk-ab-toggle', 'title' => 'منو ( [ )' ),
			)
		);
	},
	0
);

/* ---------- REST: team and modes ---------- */
add_action(
	'rest_api_init',
	function () {
		$dev = function () {
			return current_user_can( 'manage_options' ) && 'dev' === takht_mode();
		};
		register_rest_route(
			'takht-panel/v1',
			'/team',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $dev,
					'callback'            => function () {
						$users = get_users( array( 'capability' => TAKHT_PANEL_CAP, 'orderby' => 'display_name' ) );
						return array_map(
							function ( $u ) {
								$roles = wp_roles()->roles;
								return array(
									'id'     => $u->ID,
									'name'   => $u->display_name,
									'login'  => $u->user_login,
									'avatar' => get_avatar_url( $u->ID, array( 'size' => 80 ) ),
									'role'   => implode( '، ', array_map( fn( $r ) => isset( $roles[ $r ] ) ? translate_user_role( $roles[ $r ]['name'] ) : $r, $u->roles ) ),
									'mode'   => takht_mode( $u->ID ),
									'me'     => get_current_user_id() === $u->ID,
									'posts'  => (int) count_user_posts( $u->ID, 'post' ),
								);
							},
							$users
						);
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $dev,
					'callback'            => function ( WP_REST_Request $r ) {
						$id   = absint( $r['id'] );
						$mode = 'editor' === $r['mode'] ? 'editor' : 'dev';
						if ( ! $id || ! user_can( $id, TAKHT_PANEL_CAP ) ) {
							return new WP_Error( 'takht_team', 'این کاربر به پنل دسترسی ندارد.', array( 'status' => 400 ) );
						}
						if ( 'editor' === $mode ) {
							$devs = array_filter( get_users( array( 'capability' => 'manage_options', 'fields' => 'ID' ) ), fn( $u ) => (int) $u !== $id && 'dev' === takht_mode( (int) $u ) );
							if ( ! $devs ) {
								return new WP_Error( 'takht_team', 'دست‌کم یک توسعه‌دهنده باید بماند.', array( 'status' => 400 ) );
							}
						}
						update_user_meta( $id, 'takht_mode', $mode );
						if ( function_exists( 'takht_log' ) ) {
							takht_log( 'team', 0, get_userdata( $id )->display_name . ' ← ' . ( 'dev' === $mode ? 'توسعه‌دهنده' : 'ویرایشگر محتوا' ) );
						}
						return array( 'ok' => true, 'mode' => $mode );
					},
				),
			)
		);
	}
);
