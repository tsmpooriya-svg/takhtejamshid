<?php
/**
 * Plugin Name: Takht — پنل مدیریت
 * Description: A single management screen for the archive (dashboard, statistics, articles with bulk actions, category review, content quality, missing photos, visitor reports, broken links and redirects, home showcase, search and replace, categories, pages, settings) inside wp-admin. It uses WordPress's own REST API and permissions. "Delete" only moves to WordPress's trash (restorable; the owner asked for it on 2026-11-17); nothing is erased for good from the panel.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_PANEL_VERSION', '1.21.0' );
define( 'TAKHT_PANEL_CAP', 'edit_others_posts' ); // editors and administrators.

// 2026-11-17: broken links, missing photos, reports, quality, showcase, search & replace, statistics. See the file header.
require __DIR__ . '/takht-panel/tools.php';
require __DIR__ . '/takht-panel/shop.php'; // «پنل ← فروشگاه»: products, orders, shop settings
require __DIR__ . '/takht-panel/video.php'; // «پنل ← محتوا ← ویدیوها»: the YouTube channel on the site
require __DIR__ . '/takht-panel/members.php'; // 2026-11-27: «کاربران سایت» + «نظرها» (visitor accounts: theme inc/account.php)
require __DIR__ . '/takht-panel/backup.php'; // 2026-11-20: daily database / weekly files backups, «فنی ← پشتیبان‌ها»
require __DIR__ . '/takht-panel/audit.php'; require __DIR__ . '/takht-panel/audit-ops.php'; // 2026-11-29: pulse, uptime, more error sources, issues // 2026-11-29: «فنی ← گزارش رویدادها» (full event log)
require __DIR__ . '/takht-panel/notes.php'; // 2026-11-28: the bell in the top bar: new orders, receipts, comments, members, reports
require __DIR__ . '/takht-panel/shell.php';
require __DIR__ . '/takht-panel/staff.php'; // 2026-12-01: «اعضا و نقش‌ها» — add, five levels, block, delete // 2026-11-19: one sidebar for all of wp-admin, editor/developer modes, Ctrl+K

/* ------------------------------------------------------------
   Screen
   ------------------------------------------------------------ */

add_action(
	'admin_menu',
	function () {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="none" stroke="black" stroke-width="2" stroke-linejoin="round"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/></svg>' );
		add_menu_page( 'پنل تخت جمشید', 'پنل تخت جمشید', TAKHT_PANEL_CAP, 'takht-panel', 'takht_panel_screen', $icon, 2 );
	}
);

// "New article" anywhere in wp-admin (toolbar «+ تازه», «نوشته‌ها ← افزودن») opens the panel's writing page.
// WordPress's own editor stays reachable with ?wp=1 (the writing page links to it).
add_action(
	'load-post-new.php',
	function () {
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post'; // phpcs:ignore
		if ( 'post' === $type && empty( $_GET['wp'] ) && current_user_can( TAKHT_PANEL_CAP ) ) { // phpcs:ignore
			wp_safe_redirect( admin_url( 'admin.php?page=takht-panel#write' ) );
			exit;
		}
	}
);

// After login, people who can use the panel land on it.
add_filter(
	'login_redirect',
	function ( $to, $requested, $user ) {
		if ( $user instanceof WP_User && $user->has_cap( TAKHT_PANEL_CAP ) && ( ! $requested || admin_url() === $requested ) ) {
			return admin_url( 'admin.php?page=takht-panel' );
		}
		return $to;
	},
	10,
	3
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_takht-panel' !== $hook ) {
			return;
		}
		$base  = plugins_url( 'takht-panel/', __FILE__ );
		$fonts = get_theme_file_path( 'assets/css/fonts.css' );
		if ( file_exists( $fonts ) ) {
			wp_enqueue_style( 'takht-panel-fonts', get_theme_file_uri( 'assets/css/fonts.css' ), array(), TAKHT_PANEL_VERSION );
		}
		wp_enqueue_style( 'takht-panel', $base . 'panel.css', array(), TAKHT_PANEL_VERSION );
		wp_enqueue_script( 'takht-panel-shop', $base . 'panel-shop.js', array(), TAKHT_PANEL_VERSION, true );
		wp_enqueue_script( 'takht-panel-video', $base . 'panel-video.js', array(), TAKHT_PANEL_VERSION, true );
		wp_enqueue_script( 'takht-panel-tree', $base . 'panel-tree.js', array(), TAKHT_PANEL_VERSION, true ); // «فهرست تاریخی» (2026-11-20)
		wp_enqueue_script( 'takht-panel-backup', $base . 'panel-backup.js', array(), TAKHT_PANEL_VERSION, true );
		wp_enqueue_script( 'takht-panel-logs', $base . 'panel-logs.js', array(), TAKHT_PANEL_VERSION, true ); // «گزارش رویدادها» (2026-11-29) // «پشتیبان‌ها» (2026-11-20)
		wp_enqueue_script( 'takht-panel-staff', $base . 'panel-staff.js', array(), TAKHT_PANEL_VERSION, true ); // «اعضا و نقش‌ها» (2026-12-01)
		wp_enqueue_script( 'takht-panel-showcase', $base . 'panel-showcase.js', array(), TAKHT_PANEL_VERSION, true ); // «ویترین صفحهٔ اول» (2026-12-01)
		wp_enqueue_script( 'takht-panel-members', $base . 'panel-members.js', array(), TAKHT_PANEL_VERSION, true ); // «کاربران سایت» + «نظرها» (2026-11-27)
		wp_enqueue_script( 'takht-panel', $base . 'panel.js', array( 'wp-api-fetch', 'takht-panel-shop', 'takht-panel-video', 'takht-panel-tree', 'takht-panel-backup', 'takht-panel-members', 'takht-panel-logs', 'takht-panel-showcase', 'takht-panel-staff' ), TAKHT_PANEL_VERSION, true );
		wp_localize_script(
			'takht-panel',
			'TAKHT_PANEL',
			array(
				'admin'    => admin_url(),
				'home'     => home_url( '/' ),
				'user'     => wp_get_current_user()->display_name,
				'isAdmin'  => current_user_can( 'manage_options' ),
				'canTerms' => current_user_can( 'manage_categories' ),
				'canUpload' => current_user_can( 'upload_files' ),
				'mode'      => function_exists( 'takht_mode' ) ? takht_mode() : 'dev',
			)
		);
	}
);

function takht_panel_screen() {
	echo '<div id="takht-panel" dir="rtl" lang="fa"><noscript>این صفحه به جاوااسکریپت نیاز دارد.</noscript></div>';
}

/* ------------------------------------------------------------
   Data the panel needs beyond WordPress's own REST API
   ------------------------------------------------------------ */

add_action(
	'rest_api_init',
	function () {
		// Extra read-only facts on each post, plus one writable flag: "the owner chose this category".
		register_rest_field(
			'post',
			'takht',
			array(
				'get_callback'    => function ( $post ) {
					return array(
						'hits'      => (int) get_post_meta( $post['id'], '_takht_hits', true ),
						'joomla_id' => (int) get_post_meta( $post['id'], '_joomla_id', true ),
						'reviewed'  => (string) get_post_meta( $post['id'], '_takht_reviewed', true ),
						'home'      => (int) get_post_meta( $post['id'], '_tg_home_cat', true ), // 2026-11-29: the article's own category when it sits in several
					);
				},
				'update_callback' => function ( $value, $post ) {
					if ( is_array( $value ) && ! empty( $value['reviewed'] ) ) {
						update_post_meta( $post->ID, '_takht_reviewed', gmdate( 'Y-m-d' ) );
					}
					if ( is_array( $value ) && isset( $value['home'] ) ) {
						$h = (int) $value['home'];
						if ( $h > 0 ) {
							update_post_meta( $post->ID, '_tg_home_cat', $h );
						} else {
							delete_post_meta( $post->ID, '_tg_home_cat' );
						}
					}
					return true;
				},
				'schema'          => array( 'type' => 'object', 'context' => array( 'edit' ) ),
			)
		);

		$can = function () {
			return current_user_can( TAKHT_PANEL_CAP );
		};
		register_rest_route( 'takht-panel/v1', '/overview', array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => 'takht_panel_overview' ) );
		register_rest_route( 'takht-panel/v1', '/reviewed', array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => 'takht_panel_reviewed' ) );
		register_rest_route(
			'takht-panel/v1',
			'/redirect',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => 'takht_panel_redirect',
				'args'                => array( 'url' => array( 'type' => 'string', 'required' => true ) ),
			)
		);
	}
);

function takht_panel_post_row( $id ) {
	return array(
		'id'    => $id,
		'title' => get_the_title( $id ),
		'link'  => get_permalink( $id ),
		'hits'  => (int) get_post_meta( $id, '_takht_hits', true ),
		'date'  => get_post_modified_time( 'Y-m-d', false, $id ),
	);
}

function takht_panel_overview() {
	$counts  = wp_count_posts();
	$archive = get_term_by( 'slug', 'archive', 'category' );
	$top     = get_posts( array( 'numberposts' => 6, 'fields' => 'ids', 'meta_key' => '_takht_hits', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) );
	$recent  = get_posts( array( 'numberposts' => 6, 'fields' => 'ids', 'post_status' => array( 'publish', 'draft' ), 'orderby' => 'modified', 'order' => 'DESC' ) );
	$done    = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'any', 'meta_key' => '_takht_reviewed', 'fields' => 'ids', 'posts_per_page' => 1 ) );
	// Drafts count too: the term's own count only covers published posts.
	$wait    = $archive ? new WP_Query( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft' ), 'cat' => $archive->term_id, 'fields' => 'ids', 'posts_per_page' => 1 ) ) : null;
	$privacy = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );

	$checks = array(
		array( 'قالب «takht-gold» فعال است', 'takht-gold' === get_stylesheet(), 'نمایش ← پوسته‌ها' ),
		array( 'پیوندهای یکتا روی «نام نوشته» است', '/%postname%/' === get_option( 'permalink_structure' ), 'ابزار «راه‌اندازی تخت جمشید» را اجرا کنید' ),
		array( 'ریدایرکت آدرس‌های قدیمی جوملا فعال است', function_exists( 'takht_joomla_redirect' ), 'فایل takht-joomla-redirects.php باید در mu-plugins باشد' ),
		array( 'پوشهٔ عکس‌ها (images/) روی سرور هست', is_dir( ABSPATH . 'images' ) || is_dir( dirname( ABSPATH ) . '/images' ),'پوشهٔ images سایت قدیم را در ریشهٔ سایت کپی کنید' ),
		array( 'سایت با HTTPS باز می‌شود', is_ssl(), 'گواهی SSL را فعال کنید' ),
		array( 'برگهٔ حریم خصوصی منتشر شده است', $privacy && 'publish' === $privacy->post_status, 'متن پیش‌نویس را بخوانید و منتشر کنید' ),
		array( 'ابزار یک‌بارمصرف راه‌اندازی پاک شده است', ! function_exists( 'takht_setup_run' ), 'بعد از راه‌اندازی، فایل takht-setup.php را پاک کنید' ),
	);

	return array(
		'published'  => (int) $counts->publish,
		'drafts'     => (int) $counts->draft,
		'archived'   => (int) $counts->private,
		'trashed'    => (int) $counts->trash,
		'waiting'    => $wait ? (int) $wait->found_posts : 0,
		'reviewed'   => (int) $done->found_posts,
		'archive_id' => $archive ? (int) $archive->term_id : 0,
		'categories' => (int) wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) ),
		'tags'       => (int) wp_count_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => false ) ),
		'pages'      => (int) wp_count_posts( 'page' )->publish,
		'top'        => array_map( 'takht_panel_post_row', $top ),
		'recent'     => array_map( 'takht_panel_post_row', $recent ),
		'checks'     => array_map(
			function ( $c ) {
				return array( 'label' => $c[0], 'ok' => (bool) $c[1], 'hint' => $c[2] );
			},
			$checks
		),
		'versions'   => array( 'wp' => get_bloginfo( 'version' ), 'php' => PHP_VERSION ),
	);
}

/** Every article whose category the owner set in the panel: the record to copy back into CATEGORY-MAPPING.csv. */
function takht_panel_reviewed() {
	$ids  = get_posts( array( 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any', 'meta_key' => '_takht_reviewed', 'orderby' => 'ID', 'order' => 'ASC' ) );
	$rows = array();
	foreach ( $ids as $id ) {
		$cats = get_the_category( $id );
		$cat  = $cats ? $cats[0] : null;
		$main = $cat && $cat->parent ? get_term( $cat->parent, 'category' ) : $cat;
		$rows[] = array(
			'joomla_id' => (int) get_post_meta( $id, '_joomla_id', true ),
			'title'     => get_the_title( $id ),
			'main_slug' => $main ? $main->slug : '',
			'sub_slug'  => $cat && $cat->parent ? $cat->slug : '',
			'reviewed'  => (string) get_post_meta( $id, '_takht_reviewed', true ),
		);
	}
	return $rows;
}

/** Where would an old address go? Answers from the same lookups the redirect plugin uses; sends nothing. */
function takht_panel_redirect( WP_REST_Request $req ) {
	$raw = trim( (string) $req['url'] );
	if ( ctype_digit( $raw ) ) {
		$raw = 'index.php?option=com_content&view=article&id=' . $raw;
	}
	parse_str( (string) wp_parse_url( html_entity_decode( $raw ), PHP_URL_QUERY ), $q );
	$option = isset( $q['option'] ) ? sanitize_key( $q['option'] ) : '';
	$view   = isset( $q['view'] ) ? sanitize_key( $q['view'] ) : '';
	$id     = isset( $q['id'] ) ? absint( strtok( (string) $q['id'], ':' ) ) : 0;

	if ( ! function_exists( 'takht_joomla_post_url' ) ) {
		return array( 'status' => 0, 'note' => 'افزونهٔ ریدایرکت نصب نیست.' );
	}
	if ( 'com_k2' === $option ) {
		return array( 'status' => 410, 'note' => 'نشانی K2 (اسپم قدیمی): پیام «برای همیشه حذف شده» می‌گیرد.' );
	}
	if ( 'com_content' === $option && 'article' === $view && $id ) {
		$url = takht_joomla_post_url( $id );
		return $url
			? array( 'status' => 301, 'target' => $url, 'note' => 'به مقالهٔ جدید می‌رود.' )
			: array( 'status' => 301, 'target' => home_url( '/' ), 'note' => 'مقاله‌ای منتشرشده با این شماره نیست (پیش‌نویس یا منتقل‌نشده)؛ به صفحهٔ اول می‌رود.' );
	}
	if ( 'com_content' === $option && in_array( $view, array( 'category', 'section' ), true ) && $id ) {
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'number' => 1, 'meta_key' => '_joomla_cat_id', 'meta_value' => $id ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			return array( 'status' => 301, 'target' => get_category_link( $terms[0] ), 'note' => 'به دستهٔ «' . $terms[0]->name . '» می‌رود.' );
		}
	}
	if ( $option || ! empty( $q['Itemid'] ) ) {
		return array( 'status' => 301, 'target' => home_url( '/' ), 'note' => 'نشانی قدیمیِ ناشناخته: به صفحهٔ اول می‌رود.' );
	}
	return array( 'status' => 0, 'note' => 'این نشانی قدیمی جوملا نیست؛ ریدایرکتی انجام نمی‌شود.' );
}
