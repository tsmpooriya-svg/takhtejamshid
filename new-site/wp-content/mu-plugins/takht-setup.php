<?php
/**
 * Plugin Name: Takht — one-time site setup
 * Description: Adds «ابزارها ← راه‌اندازی تخت جمشید». One button applies, on a real host, the same settings the local Playground blueprint applies (new-site/playground/blueprint-gold.json keeps the same page list). Safe to run twice; delete this file afterwards.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Import from a file already on the server (wp-content/takht-import/takht-wordpress-v2.xml), so the 14 MB
 * export does not have to pass through the browser's upload limit. Needs the «WordPress Importer» plugin to be
 * active: its classes load only when WP_LOAD_IMPORTERS is defined, and mu-plugins run before it.
 */
if ( is_admin() && isset( $_GET['page'] ) && 'takht-setup' === $_GET['page'] && ! defined( 'WP_LOAD_IMPORTERS' ) ) {
	define( 'WP_LOAD_IMPORTERS', true );
}

function takht_setup_import_file() {
	return WP_CONTENT_DIR . '/takht-import/takht-wordpress-v2.xml';
}

/** Imports the server-side file. Posts already present (same title and date) are skipped by the importer itself. */
function takht_setup_import() {
	$file = takht_setup_import_file();
	if ( ! file_exists( $file ) ) {
		return array( 'فایل ' . $file . ' روی سرور نیست.' );
	}
	if ( ! class_exists( 'WP_Import' ) ) {
		return array( 'افزونهٔ «WordPress Importer» (درون‌ریز وردپرس) نصب یا فعال نیست. اول آن را نصب و فعال کنید.' );
	}
	@set_time_limit( 0 );
	$before   = (int) wp_count_posts()->publish + (int) wp_count_posts()->draft;
	$importer = new WP_Import();
	$importer->fetch_attachments = false;
	ob_start();
	$importer->import( $file );
	ob_end_clean();
	wp_cache_flush();
	$after = (int) wp_count_posts()->publish + (int) wp_count_posts()->draft;
	return array( 'درون‌ریزی تمام شد: ' . ( $after - $before ) . ' نوشتهٔ تازه اضافه شد (روی هم ' . $after . ' نوشته). حالا دکمهٔ «اجرای راه‌اندازی» را بزنید.' );
}

add_action(
	'admin_menu',
	function () {
		add_management_page( 'راه‌اندازی تخت جمشید', 'راه‌اندازی تخت جمشید', 'manage_options', 'takht-setup', 'takht_setup_screen' );
	}
);

function takht_setup_pages() {
	return array(
		array( 'archive', 'آرشیو کامل', 'page-templates/archive.php', '' ),
		array( 'seasons', 'فصل‌ها', 'page-templates/seasons.php', '' ),
		array( 'legends', 'افسانه‌ها', 'page-templates/legends.php', '' ),
		array( 'gallery', 'گالری تصاویر', 'page-templates/gallery.php', '' ),
		array( 'shop', 'فروشگاه', 'page-templates/shop.php', '' ),
		array( 'video', 'سینمای تخت جمشید', 'page-templates/video.php', '' ),
		array( 'about', 'دربارهٔ جام تخت جمشید', '', '<h2>این رسانه</h2><p>«جام تخت جمشید» <b>نخستین رسانهٔ تخصصی تاریخ ورزش ایران</b> است و از سال ۱۳۹۱ کار خود را آغاز کرده است. نامش را از لیگ سراسری فوتبال ایران در دههٔ ۱۳۵۰ گرفته، اما دامنه‌اش از آن فراتر است: تیم ملی، جام‌ها و مسابقات، باشگاه‌ها، چهره‌های ماندگار، و رشته‌هایی چون والیبال، کشتی، بسکتبال، دو و میدانی، مشتزنی، وزنه‌برداری و ورزش بانوان.</p><hr><h2>جام تخت جمشید</h2><p><b>جام تخت جمشید</b> نام لیگ برتر فوتبال ایران در سال‌های ۱۳۵۲ تا ۱۳۵۷ (۱۹۷۳–۱۹۷۸ میلادی) بود؛ نخستین لیگ سراسری و منظم فوتبال کشور که نامش را از تخت جمشید، پایتخت آیینی هخامنشیان، گرفته بود. این جام پیش از انقلاب و پیش از شکل‌گیری لیگ آزادگان، مهم‌ترین آوردگاه فوتبال ایران به شمار می‌رفت.</p><p>در این شش فصل، باشگاه‌هایی چون <b>تاج (استقلال)</b>، <b>پرسپولیس</b>، شاهین، عقاب، راه‌آهن، ملوان، پاس، آرارات، هما، ابومسلم، تراکتورسازی، ذوب‌آهن، بانک ملی و دارایی به رقابت می‌پرداختند و ورزشگاه‌های امجدیه و آزادی میزبان دیدارهای ماندگار بودند.</p><p>ستارگانی مانند حسن روشن، غفور جهانی، علی پروین، پرویز دهداری، همایون بهزادی، صفر ایرانپاک، ناصر حجازی، جعفر کاشانی و حسین کلانی در این دوران درخشیدند و نسل طلایی فوتبال ایران را رقم زدند.</p><hr><h2>این آرشیو</h2><p>امروز بیش از هزار مقاله و گزارش و هزاران عکس تاریخی در این مجموعه گرد آمده است. همهٔ مطالب دسته‌بندی شده‌اند تا مرور آن‌ها آسان باشد و این گنجینه برای علاقه‌مندان و پژوهشگران تاریخ ورزش ایران در دسترس بماند.</p>' ),
	);
}

function takht_setup_privacy_text() {
	return '<p><b>این متن پیش‌نویس است و تا وقتی صاحب سایت آن را نخوانده و تأیید نکرده، منتشر نمی‌شود.</b></p>'
		. '<h2>چه اطلاعاتی جمع می‌کنیم</h2><p>این سایت یک آرشیو خواندنی است. برای خواندن مطالب نیازی به ثبت‌نام نیست، بخش نظرات بسته است و فرم عضویت یا خبرنامه نداریم. تنها فرم سایت «گزارش اشتباه / این عکس را دارید؟» در صفحهٔ مقاله‌هاست: متنی که می‌نویسید و اگر خودتان بخواهید نام و راه تماس‌تان، فقط برای مدیر آرشیو ذخیره می‌شود، روی سایت نمایش داده نمی‌شود و نشانی اینترنتی (IP) شما همراه آن نگه داشته نمی‌شود. ابزار آمارگیر یا تبلیغاتیِ شرکت‌های دیگر روی سایت نیست و قلم‌ها و فایل‌های سایت از سرور خود ما بارگذاری می‌شوند.</p>'
		. '<h2>گزارش‌های سرور</h2><p>مثل هر سایت دیگری، سرور میزبان نشانی اینترنتی (IP)، نوع مرورگر و زمان هر بازدید را برای مدت محدودی در گزارش‌های فنی خود ثبت می‌کند. این گزارش‌ها فقط برای امنیت و رفع اشکال استفاده می‌شوند.</p>'
		. '<h2>کوکی‌ها</h2><p>برای بازدیدکنندگان کوکی ردیابی نمی‌گذاریم. فقط مدیران سایت هنگام ورود به بخش مدیریت کوکی ورود دریافت می‌کنند.</p>'
		. '<h2>حساب‌های کاربری سایت قدیم</h2><p>حساب‌های کاربری و فهرست خبرنامهٔ نسخهٔ قدیمی سایت به این نسخه منتقل نشده‌اند.</p>'
		. '<h2>تماس</h2><p>برای هر پرسش دربارهٔ این صفحه یا درخواست اصلاح یا حذف یک مطلب یا عکس با ما تماس بگیرید: [نشانی تماس را اینجا بنویسید]</p>';
}

/** Runs every step; returns one line per step saying what happened. */
function takht_setup_run() {
	global $wp_rewrite;
	$log = array();

	if ( 'takht-gold' !== get_stylesheet() ) {
		$log[] = 'هشدار: قالب فعال «takht-gold» نیست. اول قالب را فعال کنید.';
	}

	if ( '/%postname%/' !== get_option( 'permalink_structure' ) ) {
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$log[] = 'پیوندهای یکتا روی «نام نوشته» تنظیم شد.';
	} else {
		$log[] = 'پیوندهای یکتا از قبل درست بود.';
	}

	// The sample post and sample page of a fresh install, and only those.
	$sample = get_post( 1 );
	if ( $sample && 'post' === $sample->post_type && ! get_post_meta( 1, '_joomla_id', true ) && in_array( $sample->post_name, array( 'hello-world', 'سلام-دنیا' ), true ) ) {
		wp_delete_post( 1, true );
		$log[] = 'نوشتهٔ نمونهٔ وردپرس حذف شد.';
	}
	$sample = get_post( 2 );
	if ( $sample && 'page' === $sample->post_type && in_array( $sample->post_name, array( 'sample-page', 'برگه-نمونه' ), true ) ) {
		wp_delete_post( 2, true );
		$log[] = 'برگهٔ نمونهٔ وردپرس حذف شد.';
	}

	$archive = get_term_by( 'slug', 'archive', 'category' );
	if ( ! $archive ) {
		$log[] = 'هشدار: دستهٔ «آرشیو» پیدا نشد. اول فایل درون‌ریزی را وارد کنید و بعد دوباره این دکمه را بزنید.';
	} else {
		if ( (int) get_option( 'default_category' ) !== (int) $archive->term_id ) {
			update_option( 'default_category', $archive->term_id );
			$log[] = '«آرشیو» دستهٔ پیش‌فرض شد.';
		}
		$unc = get_term( 1, 'category' );
		if ( $unc && ! is_wp_error( $unc ) && 1 !== (int) $archive->term_id && 0 === (int) $unc->count && in_array( $unc->slug, array( 'uncategorized', 'دسته‌بندی-نشده' ), true ) ) {
			wp_delete_term( 1, 'category' );
			$log[] = 'دستهٔ خالی «دسته‌بندی نشده» حذف شد.';
		}
	}

	foreach ( takht_setup_pages() as $p ) {
		if ( get_page_by_path( $p[0] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $p[0],
				'post_title'   => $p[1],
				'post_content' => $p[3],
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			if ( $p[2] ) {
				update_post_meta( $id, '_wp_page_template', $p[2] );
			}
			$log[] = 'برگهٔ «' . $p[1] . '» ساخته شد.';
		}
	}

	// Privacy page: fill WordPress's untouched English draft with a Persian draft. Never publishes it.
	$privacy = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( $privacy && 'draft' === $privacy->post_status && 'Privacy Policy' === $privacy->post_title ) {
		wp_update_post(
			array(
				'ID'           => $privacy->ID,
				'post_title'   => 'حریم خصوصی',
				'post_name'    => 'privacy',
				'post_content' => takht_setup_privacy_text(),
			)
		);
		$log[] = 'متن فارسی پیش‌نویس در برگهٔ «حریم خصوصی» گذاشته شد (هنوز پیش‌نویس است).';
	}

	foreach ( array( 'default_comment_status', 'default_ping_status' ) as $opt ) {
		if ( 'closed' !== get_option( $opt ) ) {
			update_option( $opt, 'closed' );
			$log[] = 'default_comment_status' === $opt ? 'نظرات برای نوشته‌های تازه بسته شد.' : 'بازتاب‌ها برای نوشته‌های تازه بسته شد.';
		}
	}
	if ( 'Asia/Tehran' !== get_option( 'timezone_string' ) ) {
		update_option( 'timezone_string', 'Asia/Tehran' );
		$log[] = 'منطقهٔ زمانی روی تهران تنظیم شد.';
	}

	$wp_rewrite->flush_rules( true );
	$log[] = 'نوشته‌های منتشرشده: ' . (int) wp_count_posts()->publish . ' (باید ۱۰۷۵ باشد) — پیش‌نویس: ' . (int) wp_count_posts()->draft . ' (باید ۱۸ باشد).';
	return $log;
}

function takht_setup_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>راه‌اندازی تخت جمشید</h1>';
	if ( isset( $_POST['takht_import'] ) && check_admin_referer( 'takht_import' ) ) {
		echo '<div class="notice notice-success"><ul id="takht-import-log">';
		foreach ( takht_setup_import() as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul></div>';
	}
	if ( file_exists( takht_setup_import_file() ) ) {
		echo '<h2>۱. درون‌ریزی مقاله‌ها از فایل روی سرور</h2>';
		echo '<p>فایل <code>' . esc_html( takht_setup_import_file() ) . '</code> پیدا شد. دوباره زدن این دکمه مقاله‌ها را تکراری نمی‌کند. بعد از پایان کار، پوشهٔ <code>takht-import</code> را می‌شود پاک کرد.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'takht_import' );
		submit_button( 'درون‌ریزی مقاله‌ها', 'secondary', 'takht_import' );
		echo '</form><h2>۲. راه‌اندازی</h2>';
	}
	if ( isset( $_POST['takht_setup'] ) && check_admin_referer( 'takht_setup' ) ) {
		echo '<div class="notice notice-success"><ul id="takht-setup-log">';
		foreach ( takht_setup_run() as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul></div>';
	}
	echo '<p>این دکمه را <b>بعد از</b> فعال کردن قالب و درون‌ریزی فایل مقاله‌ها بزنید. دوباره زدنش ضرری ندارد. هیچ مقاله‌ای حذف یا جابه‌جا نمی‌شود.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'takht_setup' );
	submit_button( 'اجرای راه‌اندازی', 'primary', 'takht_setup' );
	echo '</form></div>';
}
