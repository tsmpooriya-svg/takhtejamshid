<?php
/**
 * Shop layer (2026-11-17, owner's request): «فروشگاه جام تخت جمشید» page + home-page section.
 *
 * The old Joomla site sold old sports magazines through ordinary articles: the shop page (Joomla #715, «۰۰ فروشگاه
 * جام تخت جمشید», last edited دی ۱۴۰۱) and six item pages (#556, #558–#562 = آیتم ۲۰۱، ۲۰۳–۲۰۷). Every item below is
 * copied from those articles (title, photo, specs, price, «فروخته شد»); nothing is invented. Prices are the old
 * site's prices; the page says so. There is no cart or payment: as on the old site, a visitor sends a purchase
 * request (stored privately as a visitor report of kind «درخواست خرید», see mu-plugins/takht-reports.php) and the
 * owner confirms stock, price and bank transfer by phone.
 *
 * Design adapted from 21st.dev descriptions (code quota was spent): "Product Card" (deltacomponents: image well,
 * overlaid badge, title/subtitle/price footer), "Shop by Category Grid" (hover zoom, badges, counts), "Elite Plan
 * Card" (dark featured card with highlights and a call to action), "Gallery Grid with Lightbox" (filterable grid
 * with an animated detail view). Plain PHP/CSS/JS in the theme's tokens.
 *
 * 2026-11-17 (later): items and settings are editable from «پنل ← فروشگاه» (options `takht_shop_items`,
 * `takht_shop_settings`); the list below is only the starting point until the owner saves there.
 *
 * Loaded by one `require` line in functions.php. Page: page-templates/shop.php (slug `shop`).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Item kinds, in filter order. */
function tg_shop_kinds() {
	return array(
		'keyhan' => 'کیهان ورزشی',
		'donya'  => 'دنیای ورزش',
		'other'  => 'نشریات دیگر',
		'book'   => 'کتاب',
	);
}

/**
 * All items of the old shop. `jid` = the Joomla article the item came from (linked as «متن کامل در آرشیو»).
 * price: toman as an integer, or null when the old page wrote «قیمت ؟» (price on request).
 */
function tg_shop_default_items() {
	return array(
		array( 'code' => '9673', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/009486.jpg', 'title' => '۴۲ شماره هفته‌نامهٔ کیهان ورزشی سال ۱۳۵۴', 'price' => 3000000, 'status' => 'avail', 'featured' => true,
			'specs' => array( array( 'تعداد', '۴۲ شماره' ), array( 'سال', '۱۳۵۴' ), array( 'کیفیت', 'خوب' ) ),
			'note'  => 'تک‌فروشی هم دارد: هر شماره ۱۰۰٬۰۰۰ تومان.',
			'points' => array( 'سالی که سومین دورهٔ جام تخت جمشید برگزار شد', 'خرید یکجا یا تک‌شماره' ) ),
		array( 'code' => '207', 'jid' => 562, 'kind' => 'other', 'img' => '/images/100004527.jpg', 'title' => 'یک جلد صحافی تاج ورزشی (۱۳۵۵ تا ۱۳۵۷)', 'price' => 750000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۱۷ شماره' ), array( 'تاریخ', '۱۵ مهر ۱۳۵۵ تا ۱۳ مرداد ۱۳۵۷' ), array( 'صحافی', 'گالینگور' ), array( 'شرایط', 'خوب، کمیاب' ) ),
			'note'  => 'در صفحهٔ قدیمی قیمت با عدد ۷۵۰ هزار و با حروف ۸۵۰ هزار تومان نوشته شده بود.',
			'points' => array( 'گزارش‌های اختصاصی جام جهانی آرژانتین', 'قهرمانی تاج در سومین جام پاسارگاد', 'مصاحبه با خانوادهٔ غلامحسین مظلومی', 'گزارش مسابقات جام تخت جمشید' ) ),
		array( 'code' => '201', 'jid' => 558, 'kind' => 'donya', 'img' => '/images/100004539.jpg', 'title' => 'دنیای ورزش شمارهٔ ۸۱، ویژهٔ دربی نهم', 'price' => null, 'status' => 'avail',
			'specs' => array( array( 'تاریخ', '۱۲ فروردین ۱۳۵۱' ), array( 'شرایط', 'عالی، خوب و متوسط (هر سه موجود)' ), array( 'چاپ', 'هلیوگراف' ), array( 'تهیه', 'بسیار کمیاب' ) ),
			'points' => array( 'پوستر دوصفحه‌ای رنگی پرسپولیس؛ تنها عکس تیمی با حضور حمید شیرزادگان', 'شرح دربی نهم و گل حسین کلانی', 'مصاحبه با اصغر ادیبی', 'بیوگرافی علی جباری' ) ),
		array( 'code' => '203', 'jid' => 556, 'kind' => 'donya', 'img' => '/images/100004542.jpg', 'title' => 'یک جلد صحافی دنیای ورزش ۱۳۵۴ (شماره‌های ۲۳۷ تا ۲۵۴)', 'price' => null, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۱۷ شماره' ), array( 'تاریخ', '۳۰ فروردین تا ۲۵ مرداد ۱۳۵۴' ), array( 'صحافی', 'نیم‌چرم و نفیس' ), array( 'شرایط', 'خوب' ) ),
			'points' => array( 'دربی شانزدهم تاج و پرسپولیس، با پوستر تاج', 'سومین دورهٔ جام تخت جمشید', 'قهرمانی تیم ملی جوانان در آسیا ۱۹۷۵', 'پوسترهای رنگی صفر ایرانپاک و غلامحسین مظلومی' ) ),
		array( 'code' => '9642', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/004533.jpg', 'title' => 'یک جلد صحافی کیهان ورزشی سال ۱۳۴۷', 'price' => 1600000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۳۰ شماره (۷۰۱ تا ۷۴۳)' ), array( 'تاریخ', '۱۹ مرداد تا ۱۷ اسفند ۱۳۴۷' ) ) ),
		array( 'code' => '9644', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/004535.jpg', 'title' => 'دو جلد صحافی کیهان ورزشی سال ۱۳۴۵', 'price' => 2950000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۶۰ شماره (۲۶ + ۳۴)' ), array( 'سال', '۱۳۴۵' ) ),
			'note'  => 'پنج صفحه ناقص دارد.' ),
		array( 'code' => '206', 'jid' => 559, 'kind' => 'other', 'img' => '/images/100004537.jpg', 'title' => 'یک جلد صحافی تربیت بدنی و پیش‌آهنگی (۱۳۲۹ تا ۱۳۳۰)', 'price' => null, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۲۲ شماره (۵۵ تا ۷۹)' ), array( 'تاریخ', '۲۷ تیر ۱۳۲۹ تا ۹ تیر ۱۳۳۰' ), array( 'صحافی', 'گالینگور' ), array( 'شرایط', 'عالی' ) ),
			'points' => array( 'ارگان رسمی سازمان تربیت بدنی، با عکس‌های قاسم فارسی', 'نخستین بازی‌های آسیایی ۱۹۵۱', 'رکورد جهانی وزنه‌برداری محمود نامجو' ) ),
		array( 'code' => '204', 'jid' => 560, 'kind' => 'book', 'img' => '/images/100004536.jpg', 'title' => 'کتاب تجزیه و تحلیل فنون وزنه‌برداری، اثر هنریک تمرز', 'price' => null, 'status' => 'avail',
			'specs' => array( array( 'تاریخ', 'تیر ۱۳۵۳' ), array( 'صفحه', '۱۶۰ برگ' ), array( 'شرایط', 'خوب، کمیاب' ) ),
			'points' => array( 'آموزش روش‌های وزنه‌برداری دهه‌های ۶۰ و ۷۰ میلادی با عکس و نمودار' ) ),
		array( 'code' => '9667', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/005375.jpg', 'title' => '۳۶ شماره هفته‌نامهٔ کیهان ورزشی سال ۱۳۸۱', 'price' => 600000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۳۶ شماره' ), array( 'سال', '۱۳۸۱' ) ) ),
		array( 'code' => '9656', 'jid' => 715, 'kind' => 'other', 'img' => '/images/005279.jpg', 'title' => '۱۶ شماره مجلهٔ دانش ورزش (۱۳۶۷ تا ۱۳۷۰)', 'price' => 800000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۱۶ شماره' ), array( 'شرایط', 'خوب' ) ) ),
		array( 'code' => '9655', 'jid' => 715, 'kind' => 'other', 'img' => '/images/005278.jpg', 'title' => '۱۸ شماره مجلهٔ دانش ورزش (۱۳۷۰ تا ۱۳۷۲)', 'price' => 650000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۱۸ شماره' ), array( 'شرایط', 'خوب' ) ) ),
		array( 'code' => '9758', 'jid' => 715, 'kind' => 'other', 'img' => '/images/005099.jpg', 'title' => '۳ شماره ماهنامهٔ ادبی بنیاد (سال اول، ۱۳۵۶)', 'price' => 300000, 'status' => 'avail',
			'specs' => array( array( 'شماره‌ها', '۲، ۴ و ۷' ), array( 'کیفیت', 'متوسط' ) ) ),
		array( 'code' => '9651', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/005100.jpg', 'title' => '۹ شماره کیهان ورزشی سال ۱۳۶۸', 'price' => 270000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۹ شماره' ), array( 'کیفیت', 'خوب' ) ) ),
		array( 'code' => '9757', 'jid' => 715, 'kind' => 'other', 'img' => '/images/005097.jpg', 'title' => '۳ شماره ماهنامهٔ کیهان فرهنگی (۱۳۸۴ تا ۱۳۸۸)', 'price' => 180000, 'status' => 'avail',
			'specs' => array( array( 'شماره‌ها', '۲۲۷–۲۲۸، ۲۶۰ و ۲۷۴–۲۷۵' ) ) ),
		array( 'code' => '9650', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/005098.jpg', 'title' => '۵ شماره کیهان ورزشی سال ۱۳۶۸', 'price' => 175000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۵ شماره' ), array( 'کیفیت', 'خوب' ) ) ),
		array( 'code' => '9760', 'jid' => 715, 'kind' => 'other', 'img' => '/images/009907.jpg', 'title' => '۴ شماره سالنامهٔ پیام اسلام (۱۳۵۲ تا ۱۳۵۵)', 'price' => 140000, 'status' => 'avail',
			'specs' => array( array( 'تعداد', '۴ سالنامه' ), array( 'کیفیت', 'خوب و متوسط' ) ) ),
		array( 'code' => '97500', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/009908.jpg', 'title' => 'دورهٔ کیهان ورزشی ۱۳۳۸ تا ۱۳۵۷، بسیار نفیس', 'price' => 30000000, 'status' => 'sold',
			'specs' => array( array( 'شماره‌ها', '۱۷۰ تا ۱۲۷۲' ), array( 'صحافی', 'چرم طبیعی و نیم‌چرم' ) ),
			'points' => array( 'همهٔ ویژه‌نامه‌ها و ضمیمه‌ها' ) ),
		array( 'code' => '205', 'jid' => 561, 'kind' => 'keyhan', 'img' => '/images/100004535.jpg', 'title' => 'دو جلد صحافی کیهان ورزشی ۱۳۵۱ (همهٔ شماره‌های سال)', 'price' => 1800000, 'status' => 'sold',
			'specs' => array( array( 'تعداد', '۵۲ شماره در دو جلد' ), array( 'صحافی', 'چرم مصنوعی' ), array( 'شرایط', 'بسیار خوب' ) ),
			'points' => array( 'دربی‌های نهم و دهم', 'المپیک مونیخ ۱۹۷۲', 'جام ملت‌های آسیا ۱۹۷۲', 'سفر بایرن مونیخ به تهران' ) ),
		array( 'code' => '9643', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/004534.jpg', 'title' => 'دورهٔ کامل کیهان ورزشی سال ۱۳۴۶', 'price' => 2600000, 'status' => 'sold',
			'specs' => array( array( 'تعداد', '۵۱ شمارهٔ پیاپی (۶۲۴ تا ۶۷۴)' ) ) ),
		array( 'code' => '9759', 'jid' => 715, 'kind' => 'other', 'img' => '/images/009948.jpg', 'title' => '۵ شماره هفته‌نامهٔ اجتماعی بدیع (۱۳۲۶)', 'price' => 400000, 'status' => 'sold',
			'specs' => array( array( 'تعداد', '۵ شماره' ), array( 'کیفیت', 'خوب' ) ) ),
		array( 'code' => '9653', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/005276.jpg', 'title' => '۵ شماره هفته‌نامهٔ کیهان ورزشی سال ۱۳۵۶', 'price' => 330000, 'status' => 'sold',
			'specs' => array( array( 'تعداد', '۵ شماره' ), array( 'شرایط', 'متوسط و خوب' ) ) ),
		array( 'code' => '9654', 'jid' => 715, 'kind' => 'keyhan', 'img' => '/images/005277.jpg', 'title' => '۵ شماره دیگر از کیهان ورزشی سال ۱۳۵۶', 'price' => 330000, 'status' => 'sold',
			'specs' => array( array( 'تعداد', '۵ شماره' ), array( 'شرایط', 'متوسط و خوب' ) ) ),
		array( 'code' => '9672', 'jid' => 715, 'kind' => 'donya', 'img' => '/images/009487.jpg', 'title' => 'مجلهٔ دنیای ورزش سال ۱۳۵۵', 'price' => 100000, 'per' => 'هر شماره', 'status' => 'sold',
			'specs' => array( array( 'سال', '۱۳۵۵' ), array( 'کیفیت', 'خوب' ) ) ),
	);
}

/* ------------------------------------------------------------
   Store: items and settings live in two options, edited from «پنل ← فروشگاه» (mu-plugins/takht-panel/shop.php).
   Until the owner saves anything there, the defaults above are used, so nothing changes by itself.
   ------------------------------------------------------------ */

/** Every item, in the owner's order, normalised. Includes hidden items (status «hidden»); not trashed ones. */
function tg_shop_all_items( $with_trash = false ) {
	$saved = get_option( 'takht_shop_items', null );
	$list  = is_array( $saved ) ? $saved : tg_shop_default_items();
	$out   = array();
	foreach ( $list as $it ) {
		$it = tg_shop_normalize( $it );
		if ( '' === $it['code'] || ( ! $with_trash && 'trash' === $it['status'] ) ) {
			continue;
		}
		$out[] = $it;
	}
	return $out;
}

/** One item with every field present and typed. */
function tg_shop_normalize( $it ) {
	$it     = is_array( $it ) ? $it : array();
	$status = $it['status'] ?? ( ! empty( $it['sold'] ) ? 'sold' : 'avail' );
	$pairs  = array();
	foreach ( (array) ( $it['specs'] ?? array() ) as $s ) {
		if ( is_array( $s ) && isset( $s[0], $s[1] ) && '' !== trim( (string) $s[0] ) && '' !== trim( (string) $s[1] ) ) {
			$pairs[] = array( (string) $s[0], (string) $s[1] );
		}
	}
	return array(
		'code'     => preg_replace( '/[^0-9A-Za-z\-]/', '', (string) ( $it['code'] ?? '' ) ),
		'kind'     => isset( tg_shop_kinds()[ $it['kind'] ?? '' ] ) ? $it['kind'] : 'other',
		'title'    => (string) ( $it['title'] ?? '' ),
		'img'      => (string) ( $it['img'] ?? '' ),
		'price'    => isset( $it['price'] ) && '' !== $it['price'] && null !== $it['price'] ? max( 0, (int) $it['price'] ) : null,
		'per'      => (string) ( $it['per'] ?? '' ),
		'ask'      => ! empty( $it['ask'] ), // 2026-12-01: price kept in the panel but shown as «قیمت با استعلام»
		'status'   => in_array( $status, array( 'avail', 'sold', 'hidden', 'trash' ), true ) ? $status : 'avail',
		'featured' => ! empty( $it['featured'] ),
		'home'     => array_key_exists( 'home', $it ) ? ! empty( $it['home'] ) : true,
		'specs'    => $pairs,
		'points'   => array_values( array_filter( array_map( 'strval', (array) ( $it['points'] ?? array() ) ), fn( $p ) => '' !== trim( $p ) ) ),
		'note'     => (string) ( $it['note'] ?? '' ),
		'jid'      => (int) ( $it['jid'] ?? 0 ),
		'link'     => (string) ( $it['link'] ?? '' ),
		'sold'     => 'sold' === $status,
	);
}

/** Items shown on the site: available and sold, in order (hidden and trashed ones are left out). */
function tg_shop_items() {
	return array_values( array_map( 'tg_shop_site_price', array_filter( tg_shop_all_items(), fn( $i ) => in_array( $i['status'], array( 'avail', 'sold' ), true ) ) ) );
}

/** On the site an item marked «استعلام» (or every item, with the store-wide switch) has no price: «قیمت با استعلام»,
 *  no card-to-card step. The panel still keeps and shows the stored price. */
function tg_shop_site_price( $it ) {
	if ( ! empty( $it['ask'] ) || tg_shop_settings()['ask_all'] ) {
		$it['price'] = null;
	}
	return $it;
}

/** The featured item: the one marked featured, else the first available one. */
function tg_shop_featured( $items ) {
	foreach ( $items as $it ) {
		if ( $it['featured'] && 'avail' === $it['status'] ) {
			return $it;
		}
	}
	foreach ( $items as $it ) {
		if ( 'avail' === $it['status'] ) {
			return $it;
		}
	}
	return null;
}

/** The old shop's terms, condensed from Joomla #715 «* توجه». */
function tg_shop_default_terms() {
	return array(
		'خرید تنها وقتی قطعی می‌شود که مبلغ به حساب مجموعه واریز شود؛ تماس یا ثبت درخواست، پیش‌خرید نیست.',
		'پیش از واریز، با ما تماس بگیرید تا از موجود بودن آیتم و قیمت امروزش مطمئن شوید.',
		'پس از واریز، آیتم طی ۴۸ تا ۷۲ ساعت با پست سفارشی فرستاده می‌شود؛ در تهران اغلب کمتر از ۲۴ ساعت می‌رسد.',
		'هزینهٔ ارسال با خریدار است. تحویل حضوری ممکن نیست و هنگام تحویل رسید گرفته می‌شود.',
		'ارسال به خارج از کشور با پست، تنها برای نشریات پس از سال ۱۳۵۸ ممکن است.',
		'به سبب قدمت اقلام، پس از خرید امکان برگشت وجه، برگشت یا تعویض آیتم نیست؛ لطفاً با دقت انتخاب کنید.',
		'مجله‌ها و روزنامه‌ها اغلب چهل تا پنجاه سال قدمت دارند و به نرمی نشریات امروز نیستند؛ برای استفادهٔ مداوم، صحافی عمرشان را بیشتر می‌کند.',
	);
}

/** Shop settings (option `takht_shop_settings`) over these defaults. */
function tg_shop_settings() {
	$d = array(
		'enabled'      => true,
		'closed_msg'   => 'فروشگاه موقتاً بسته است و درخواست تازه نمی‌پذیرد. به‌زودی برمی‌گردیم.',
		'intro'        => 'نشریه‌ها و کتاب‌های ورزشی قدیمی ایران، از دههٔ ۱۳۲۰ تا ۱۳۸۰؛ صحافی‌شده یا تک‌شماره، برای آرشیوداران و دوستداران تاریخ ورزش. ارسال با پست سفارشی به سراسر ایران.',
		'price_note'   => 'قیمت‌ها همان قیمت‌های آخرین به‌روزرسانی فروشگاه قدیمی سایت است و ممکن است تغییر کرده باشد.',
		'phone'        => '',
		'whatsapp'     => '',
		'telegram'     => '',
		'email'        => '',
		'hours'        => '',
		'success'      => 'به‌زودی برای تأیید موجودی و قیمت با شما تماس می‌گیریم. سپاس از همراهی‌تان با جام تخت جمشید.',
		'terms'        => tg_shop_default_terms(),
		'home_show'    => true,
		'ask_all'      => false, // 2026-12-01: every price shown as «قیمت با استعلام» (stored prices kept)
		'home_count'   => 4,
		'hero_badge'   => true,
		'nav_item'     => true,
		'notify'       => true,
		'notify_to'    => '',
		// card-to-card (inc/shop-pay.php); the owner types the card in the panel. Empty card = plain requests as before.
		'pay_card'     => '',
		'pay_holder'   => '',
		'pay_bank'     => '',
		'pay_sheba'    => '',
		'pay_hold'     => 24,
		'pay_ship'     => 0,
		'pay_note'     => 'پس از واریز، عکس رسید را همین‌جا بفرستید. پس از بررسی حساب، سفارش تأیید و با پست سفارشی فرستاده می‌شود.',
	);
	$s = get_option( 'takht_shop_settings', array() );
	$s = is_array( $s ) ? array_merge( $d, array_intersect_key( $s, $d ) ) : $d;
	$s['terms']      = array_values( array_filter( array_map( 'strval', (array) $s['terms'] ), fn( $t ) => '' !== trim( $t ) ) );
	$s['home_count'] = min( 8, max( 2, (int) $s['home_count'] ) );
	$s['pay_hold']   = min( 72, max( 1, (int) $s['pay_hold'] ) );
	$s['pay_ship']   = max( 0, (int) $s['pay_ship'] );
	foreach ( array( 'enabled', 'home_show', 'hero_badge', 'nav_item', 'notify', 'ask_all' ) as $b ) {
		$s[ $b ] = (bool) $s[ $b ];
	}
	return $s;
}

function tg_shop_terms() {
	return tg_shop_settings()['terms'];
}

/** «۱٬۶۰۰٬۰۰۰» */
function tg_shop_money( $n ) {
	return tg_num( $n );
}

/** Link to the archive article an item came from (via the migration's `_joomla_id` meta), cached per request. */
function tg_shop_article_url( $jid ) {
	static $cache = array();
	if ( ! $jid ) {
		return '';
	}
	if ( ! isset( $cache[ $jid ] ) ) {
		$ids           = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'meta_key' => '_joomla_id', 'meta_value' => (string) $jid, 'fields' => 'ids', 'posts_per_page' => 1, 'no_found_rows' => true ) );
		$cache[ $jid ] = $ids ? get_permalink( $ids[0] ) : '';
	}
	return $cache[ $jid ];
}

function tg_shop_url() {
	$page = get_page_by_path( 'shop' );
	return $page ? get_permalink( $page ) : home_url( '/shop/' );
}

/** Contact routes the owner filled in (for the page and the order confirmation). */
function tg_shop_contacts( $s = null ) {
	$s   = $s ?: tg_shop_settings();
	$out = array();
	$dig = fn( $v ) => preg_replace( '/[^0-9+]/', '', strtr( $v, array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ) ) );
	if ( '' !== trim( $s['phone'] ) ) {
		$out[] = array( 'phone', 'تلفن', tg_fa( $s['phone'] ), 'tel:' . $dig( $s['phone'] ) );
	}
	if ( '' !== trim( $s['whatsapp'] ) ) {
		$w     = ltrim( $dig( $s['whatsapp'] ), '+' );
		$w     = 0 === strpos( $w, '0' ) ? '98' . substr( $w, 1 ) : $w;
		$out[] = array( 'whatsapp', 'واتس‌اپ', tg_fa( $s['whatsapp'] ), 'https://wa.me/' . $w );
	}
	if ( '' !== trim( $s['telegram'] ) ) {
		$t     = ltrim( trim( $s['telegram'] ), '@' );
		$t     = preg_replace( '#^https?://t\.me/#', '', $t );
		$out[] = array( 'telegram', 'تلگرام', '@' . $t, 'https://t.me/' . rawurlencode( $t ) );
	}
	if ( '' !== trim( $s['email'] ) && is_email( trim( $s['email'] ) ) ) {
		$out[] = array( 'email', 'ایمیل', trim( $s['email'] ), 'mailto:' . trim( $s['email'] ) );
	}
	return $out;
}

/** Item data for the browser (detail view + order form). */
function tg_shop_payload( $items ) {
	$kinds = tg_shop_kinds();
	$out   = array();
	foreach ( $items as $it ) {
		$out[ $it['code'] ] = array(
			'code'   => tg_fa( $it['code'] ),
			'raw'    => $it['code'],
			'title'  => $it['title'],
			'kind'   => $kinds[ $it['kind'] ],
			'img'    => $it['img'],
			'price'  => null === $it['price'] ? '' : ( '' !== $it['per'] ? $it['per'] . ' ' : '' ) . tg_shop_money( $it['price'] ) . ' تومان',
			'sold'   => $it['sold'],
			'specs'  => $it['specs'],
			'points' => $it['points'],
			'note'   => $it['note'],
			'link'   => '' !== $it['link'] ? $it['link'] : tg_shop_article_url( $it['jid'] ),
			// card-to-card: «held» = another buyer's transfer is awaited; «pay» = ordering opens the payment step
			'held'   => ! $it['sold'] && function_exists( 'tg_shop_hold_of' ) && tg_shop_hold_of( $it['code'] ),
			'pay'    => ! $it['sold'] && null !== $it['price'] && '' === $it['per'] && function_exists( 'tg_shop_pay_on' ) && tg_shop_pay_on(),
		);
	}
	return $out;
}

/** Small bag icon used by the buy buttons. */
function tg_shop_bag( $s = 18, $bolt = false ) {
	// 2026-11-27 (owner: «آیکون باید قشنگ‌تر بشه»): a rounded bag; with a lightning bolt for «خرید آنی»
	$d = $bolt ? '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9.2 8.5V7.2a2.8 2.8 0 0 1 5.6 0v1.3"/><path d="m12.9 11.2-2.6 3.9h2.2l-.9 3 2.8-4.1h-2.2l.7-2.8Z" fill="currentColor" stroke-width="1.1"/>' : '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9 11V7.2a3 3 0 0 1 6 0V11"/>';
	return '<svg viewBox="0 0 24 24" width="' . (int) $s . '" height="' . (int) $s . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/** Can this item be bought at once by card-to-card (one fixed price, available, payment set up)? */
function tg_shop_instant( $it ) {
	return function_exists( 'tg_shop_pay_on' ) && tg_shop_pay_on() && null !== $it['price'] && '' === ( $it['per'] ?? '' )
		&& 'sold' !== ( $it['status'] ?? '' ) && ! ( function_exists( 'tg_shop_hold_of' ) && tg_shop_hold_of( $it['code'] ?? '' ) );
}

/** One product card. */
function tg_shop_card( $it, $eager = false ) {
	$kinds = tg_shop_kinds();
	$sold  = $it['sold'];
	$open  = tg_shop_settings()['enabled'];
	$held  = ! $sold && function_exists( 'tg_shop_hold_of' ) && tg_shop_hold_of( $it['code'] );
	$specs = array_slice( $it['specs'], 0, 2 );
	ob_start();
	?>
	<article class="shop-card<?php echo $sold ? ' is-sold' : ''; ?><?php echo $held ? ' is-held' : ''; ?>" data-code="<?php echo esc_attr( $it['code'] ); ?>" data-kind="<?php echo esc_attr( $it['kind'] ); ?>" data-sold="<?php echo $sold ? '1' : '0'; ?>">
		<button type="button" class="shop-thumb" data-shop-open aria-label="<?php echo esc_attr( 'جزئیات ' . $it['title'] ); ?>">
			<img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $it['img'], 480 ) : $it['img'] ); ?>" alt="<?php echo esc_attr( $it['title'] ); ?>" <?php echo $eager ? '' : 'loading="lazy" '; ?>decoding="async">
			<span class="shop-badge"><?php echo $sold ? 'فروخته شد' : ( $held ? 'رزرو شده' : 'موجود' ); ?></span>
			<span class="shop-code">آیتم <?php echo esc_html( tg_fa( $it['code'] ) ); ?></span>
			<span class="shop-peek" aria-hidden="true">مشاهدهٔ جزئیات</span>
		</button>
		<div class="shop-body">
			<span class="shop-kind"><?php echo esc_html( $kinds[ $it['kind'] ] ); ?></span>
			<h3 class="shop-title"><?php echo esc_html( $it['title'] ); ?></h3>
			<ul class="shop-meta">
				<?php foreach ( $specs as $s ) : ?><li><span><?php echo esc_html( $s[0] ); ?></span><?php echo esc_html( $s[1] ); ?></li><?php endforeach; ?>
			</ul>
			<div class="shop-foot">
				<?php if ( null === $it['price'] ) : ?>
					<b class="shop-price is-ask">قیمت با استعلام</b>
				<?php else : ?>
					<b class="shop-price"><?php echo '' !== $it['per'] ? '<small>' . esc_html( $it['per'] ) . '</small> ' : ''; ?><?php echo esc_html( tg_shop_money( $it['price'] ) ); ?> <small>تومان</small></b>
				<?php endif; ?>
				<?php if ( $open ) : ?>
					<?php $now = ! $sold && ! $held && tg_shop_instant( $it ); ?><button type="button" class="shop-buy<?php echo $sold || $held ? ' is-alt' : ''; ?><?php echo $now ? ' is-now' : ''; ?>" data-shop-order><span class="shop-buy-ico"><?php echo tg_shop_bag( 16, $now ); // phpcs:ignore ?></span><span class="shop-buy-t"><?php echo $sold ? 'سراغ مشابهش' : ( $held ? 'خبرم کنید' : ( $now ? 'خرید آنی' : 'درخواست خرید' ) ); ?></span></button>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/** Assets: on the shop page and the front page (home section + hero badge). */
add_action( 'wp_enqueue_scripts', function () {
	$shop = is_page_template( 'page-templates/shop.php' );
	if ( ! $shop && ! is_front_page() ) {
		return;
	}
	$uri = get_template_directory_uri();
	$s   = tg_shop_settings();
	wp_enqueue_style( 'tg-shop', $uri . '/assets/css/shop.css', array( 'tg-wp' ), TG_VERSION );
	wp_enqueue_script( 'tg-shop', $uri . '/assets/js/shop.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$page = get_page_by_path( 'shop' );
	wp_localize_script( 'tg-shop', 'TGShop', array(
		'report'   => function_exists( 'takht_reports_receive' ) && $s['enabled'] ? esc_url_raw( rest_url( 'takht/v1/report' ) ) : '',
		'page'     => $page ? (int) $page->ID : 0,
		'url'      => tg_shop_url(),
		'banks'    => get_template_directory_uri() . '/assets/img/', // bank logos on the card-to-card card (shop.js)
		'success'  => $s['success'],
		'pay'      => function_exists( 'tg_shop_pay_on' ) && tg_shop_pay_on( $s ) ? esc_url_raw( rest_url( 'takht/v1/pay' ) ) : '',
		'payHours' => tg_fa( (string) $s['pay_hold'] ),
		'contacts' => array_map( fn( $c ) => array( 'type' => $c[0], 'label' => $c[1], 'text' => $c[2], 'href' => $c[3] ), tg_shop_contacts( $s ) ),
	) );
}, 20 );

/** «فروشگاه» in the top menu and the mobile menu, while the owner keeps it on (settings → nav_item). */
function tg_shop_in_nav() {
	if ( ! function_exists( 'tg_shop_settings' ) ) {
		return false;
	}
	$s = tg_shop_settings();
	return $s['enabled'] && $s['nav_item'] && get_page_by_path( 'shop' );
}

// card-to-card payment for orders (2026-11-27)
require __DIR__ . '/shop-pay.php';
