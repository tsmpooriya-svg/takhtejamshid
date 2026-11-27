<?php
/**
 * /account/ — «حساب من» (2026-11-27). Visitors get the sign-in / sign-up card (built by account.js into
 * [data-acc-inline]); members get their page: summary, saves, reading history, orders, comments, settings.
 * Data and REST: inc/account.php. Styles: assets/css/account.css.
 */
get_header();
$u = wp_get_current_user();

if ( ! $u->exists() ) :
	?>
	<div class="view acc-view acc-guest">
		<div class="acc-guest-in">
			<div class="acc-guest-copy">
				<span class="kicker">حساب کاربری</span>
				<h1 class="view-title">ورود یا عضویت</h1>
				<ul class="acc-perks">
					<li><?php echo tg_acc_icon( 'save', 20 ); // phpcs:ignore ?><span><b>نشان کردن مقاله‌ها و ویدیوها</b>برای خواندن و دیدن دوباره، روی هر دستگاهی</span></li>
					<li><?php echo tg_acc_icon( 'clock', 20 ); // phpcs:ignore ?><span><b>ادامهٔ مطالعه</b>هر مقاله از همان‌جایی که ماندید</span></li>
					<li><?php echo tg_acc_icon( 'bag', 20 ); // phpcs:ignore ?><span><b>سفارش‌های فروشگاه</b>وضعیت هر سفارش و فرستادن رسید، یک‌جا</span></li>
					<li><?php echo tg_acc_icon( 'chat', 20 ); // phpcs:ignore ?><span><b>نظر زیر مقاله‌ها</b>خاطره یا اطلاعات تکمیلی خود را بنویسید</span></li>
				</ul>
			</div>
			<div class="acc-guest-card" data-acc-inline></div>
		</div>
	</div>
	<?php
	get_footer();
	return;
endif;

$uid    = $u->ID;
$mobile = (string) get_user_meta( $uid, 'tg_mobile', true );
$saves  = array_values( array_filter( (array) get_user_meta( $uid, 'tg_saves', true ), 'is_array' ) );
$hist   = array_values( array_filter( (array) get_user_meta( $uid, 'tg_hist', true ), fn( $h ) => is_array( $h ) && 'publish' === get_post_status( (int) ( $h['id'] ?? 0 ) ) ) );
$orders = function_exists( 'tg_acc_orders' ) ? tg_acc_orders( $uid ) : array();
$cmts   = get_comments( array( 'user_id' => $uid, 'status' => 'all', 'number' => 50, 'type' => 'comment' ) );
$videos = array();
foreach ( function_exists( 'tg_videos' ) ? tg_videos() : array() as $v ) {
	$videos[ $v['id'] ] = $v;
}
$s_posts = array_values( array_filter( $saves, fn( $x ) => 'p' === ( $x['t'] ?? 'p' ) && 'publish' === get_post_status( (int) $x['id'] ) ) );
$s_vids  = array_values( array_filter( $saves, fn( $x ) => 'v' === ( $x['t'] ?? '' ) && isset( $videos[ $x['id'] ] ) ) );
$going   = array_values( array_filter( $hist, fn( $h ) => (int) $h['pct'] >= 5 && (int) $h['pct'] < 92 ) );
$states  = array( 'new' => array( 'ثبت شد', 'gold' ), 'await' => array( 'در انتظار واریز', 'warn' ), 'reported' => array( 'رسید فرستاده شد', 'gold' ), 'contacted' => array( 'با شما تماس گرفته شد', 'dim' ), 'paid' => array( 'واریز تأیید شد', 'ok' ), 'sent' => array( 'ارسال شد', 'ok' ), 'cancelled' => array( 'لغو شد', 'bad' ) );
$joined  = tg_acc_when( strtotime( $u->user_registered . ' UTC' ) );
$tabs    = array(
	'home'     => array( 'خلاصه', 'home', 0 ),
	'saves'    => array( 'نشان‌شده‌ها', 'save', count( $s_posts ) + count( $s_vids ) ),
	'history'  => array( 'ادامهٔ مطالعه', 'clock', count( $hist ) ),
	'orders'   => array( 'سفارش‌ها', 'bag', count( $orders ) ),
	'comments' => array( 'نظرهای من', 'chat', count( $cmts ) ),
	'settings' => array( 'تنظیمات حساب', 'gear', 0 ),
);
$hist_row = function ( $h ) {
	$p   = get_post( (int) $h['id'] );
	$img = tg_image( $p );
	$pct = max( 0, min( 100, (int) $h['pct'] ) );
	ob_start();
	?>
	<li class="acc-hrow">
		<a class="acc-hrow-a" href="<?php echo esc_url( get_permalink( $p ) . ( $pct >= 5 && $pct < 92 ? '#resume' : '' ) ); ?>">
			<span class="acc-hrow-img"><?php if ( $img ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $img, 240 ) : $img ); ?>" alt="" loading="lazy"><?php endif; ?></span>
			<span class="acc-hrow-t"><b><?php echo esc_html( get_the_title( $p ) ); ?></b>
				<small><?php echo esc_html( tg_acc_when( (int) $h['at'] ) ); ?>؛ <?php echo $pct >= 92 ? 'تا آخر خوانده شد' : esc_html( tg_fa( $pct ) ) . '٪ خوانده شده'; ?></small>
				<i class="acc-bar" style="--p:<?php echo (int) $pct; ?>%"><i></i></i></span>
			<span class="acc-hrow-go"><?php echo $pct >= 5 && $pct < 92 ? 'ادامه' : 'دوباره'; ?></span>
		</a>
	</li>
	<?php
	return ob_get_clean();
};
?>
<div class="view acc-view" data-acc-page>
	<header class="acc-head">
		<span class="acc-ava" aria-hidden="true"><?php echo esc_html( mb_substr( trim( $u->display_name ) ?: 'ع', 0, 1 ) ); ?></span>
		<div class="acc-head-t">
			<span class="kicker">حساب من</span>
			<h1 class="acc-name"><?php echo esc_html( $u->display_name ); ?></h1>
			<p class="acc-sub"><?php echo esc_html( 'عضو از ' . $joined ); ?><?php echo $u->user_email ? '<bdi dir="ltr">' . esc_html( $u->user_email ) . '</bdi>' : ''; ?><?php echo $mobile ? '<bdi dir="ltr">' . esc_html( tg_fa( $mobile ) ) . '</bdi>' : ''; ?></p>
		</div>
		<div class="acc-head-n">
			<span><b><?php echo esc_html( tg_num( count( $s_posts ) + count( $s_vids ) ) ); ?></b>نشان‌شده</span>
			<span><b><?php echo esc_html( tg_num( count( $hist ) ) ); ?></b>خوانده‌شده</span>
			<span><b><?php echo esc_html( tg_num( count( $orders ) ) ); ?></b>سفارش</span>
		</div>
		<?php if ( user_can( $u, 'edit_posts' ) ) : ?><a class="btn btn-ghost acc-panel" href="<?php echo esc_url( admin_url( 'admin.php?page=takht-panel' ) ); ?>">پنل مدیریت</a><?php endif; ?>
	</header>

	<div class="acc-grid">
		<nav class="acc-tabs" role="tablist" aria-label="بخش‌های حساب"><i class="acc-tabs-pill" aria-hidden="true"></i>
			<?php foreach ( $tabs as $k => $t ) : ?>
				<a href="#<?php echo esc_attr( $k ); ?>" role="tab" data-acc-tab="<?php echo esc_attr( $k ); ?>"><?php echo tg_acc_icon( $t[1], 19 ); // phpcs:ignore ?><span><?php echo esc_html( $t[0] ); ?></span><?php if ( $t[2] ) : ?><em><?php echo esc_html( tg_num( $t[2] ) ); ?></em><?php endif; ?></a>
			<?php endforeach; ?>
			<button type="button" class="acc-out" data-acc-logout><?php echo tg_acc_icon( 'out', 19 ); // phpcs:ignore ?><span>خروج</span></button>
		</nav>

		<div class="acc-panes">
			<section class="acc-pane" data-acc-pane="home" aria-label="خلاصه">
				<?php if ( $going ) : ?>
					<div class="acc-card"><h2>از همان‌جا که ماندید</h2><ol class="acc-hlist"><?php foreach ( array_slice( $going, 0, 3 ) as $h ) { echo $hist_row( $h ); } // phpcs:ignore ?></ol></div>
				<?php endif; ?>
				<?php if ( $s_posts ) : ?>
					<div class="acc-card"><div class="acc-card-h"><h2>تازه‌ترین نشان‌شده‌ها</h2><a href="#saves">همه ←</a></div><div class="cards-grid acc-cards"><?php foreach ( array_slice( $s_posts, 0, 3 ) as $x ) { echo tg_card( get_post( (int) $x['id'] ) ); } // phpcs:ignore ?></div></div>
				<?php endif; ?>
				<?php if ( $orders ) : $o = $orders[0]; $st = $states[ (string) get_post_meta( $o->ID, '_tr_state', true ) ] ?? array( 'ثبت شد', 'gold' ); ?>
					<div class="acc-card"><div class="acc-card-h"><h2>آخرین سفارش</h2><a href="#orders">همهٔ سفارش‌ها ←</a></div><p class="acc-line"><?php echo esc_html( preg_replace( '/^[^:]+:\s*/u', '', get_the_title( $o ) ) ); ?> <em class="acc-pill is-<?php echo esc_attr( $st[1] ); ?>"><?php echo esc_html( $st[0] ); ?></em></p></div>
				<?php endif; ?>
				<?php if ( ! $going && ! $s_posts && ! $orders ) : ?>
					<div class="acc-card acc-welcome">
						<h2>خوش آمدید، <?php echo esc_html( $u->display_name ); ?></h2>
						<p>روی هر مقاله یا ویدیو دکمهٔ «نشان کردن» را بزنید تا این‌جا جمع شوند. هر مقاله‌ای که بخوانید هم در «ادامهٔ مطالعه» می‌آید تا بعداً از همان‌جا ادامه دهید.</p>
						<div class="acc-welcome-a"><a class="btn btn-gold" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">رفتن به آرشیو</a><a class="btn btn-ghost" href="<?php echo esc_url( home_url( '/?random=1' ) ); ?>" rel="nofollow">یک مقالهٔ تصادفی</a></div>
					</div>
				<?php endif; ?>
			</section>

			<section class="acc-pane" data-acc-pane="saves" aria-label="نشان‌شده‌ها" hidden>
				<?php if ( $s_posts || $s_vids ) : ?>
					<div class="acc-filter" role="group" aria-label="نوع"><button type="button" class="on" data-acc-f="all">همه</button><?php if ( $s_posts ) : ?><button type="button" data-acc-f="p">مقاله‌ها <em><?php echo esc_html( tg_num( count( $s_posts ) ) ); ?></em></button><?php endif; ?><?php if ( $s_vids ) : ?><button type="button" data-acc-f="v">ویدیوها <em><?php echo esc_html( tg_num( count( $s_vids ) ) ); ?></em></button><?php endif; ?></div>
					<div class="acc-saves">
						<?php foreach ( $saves as $x ) : ?>
							<?php if ( 'v' === ( $x['t'] ?? '' ) && isset( $videos[ $x['id'] ] ) ) : ?>
								<div class="acc-save-it" data-kind="v"><?php echo function_exists( 'tg_video_tile' ) ? tg_video_tile( $videos[ $x['id'] ] ) : ''; // phpcs:ignore ?><?php echo tg_acc_save_button( 'v', $x['id'], false ); // phpcs:ignore ?></div>
							<?php elseif ( 'p' === ( $x['t'] ?? 'p' ) && 'publish' === get_post_status( (int) $x['id'] ) ) : ?>
								<div class="acc-save-it" data-kind="p"><?php echo tg_card( get_post( (int) $x['id'] ) ); // phpcs:ignore ?><?php echo tg_acc_save_button( 'p', (int) $x['id'], false ); // phpcs:ignore ?></div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'save', 34 ); // phpcs:ignore ?><h2>هنوز چیزی نشان نکرده‌اید</h2><p>روی هر مقاله یا ویدیو دکمهٔ «نشان کردن» را بزنید.</p></div>
				<?php endif; ?>
			</section>

			<section class="acc-pane" data-acc-pane="history" aria-label="ادامهٔ مطالعه" hidden>
				<?php if ( $hist ) : ?>
					<div class="acc-card"><div class="acc-card-h"><h2>مقاله‌هایی که خوانده‌اید</h2><button type="button" class="acc-link" data-acc-clear>پاک کردن تاریخچه</button></div>
						<ol class="acc-hlist"><?php foreach ( $hist as $h ) { echo $hist_row( $h ); } // phpcs:ignore ?></ol></div>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'clock', 34 ); // phpcs:ignore ?><h2>تاریخچه خالی است</h2><p>هر مقاله‌ای که بخوانید این‌جا می‌آید و می‌توانید از همان‌جا که ماندید ادامه دهید.</p></div>
				<?php endif; ?>
			</section>

			<section class="acc-pane" data-acc-pane="orders" aria-label="سفارش‌ها" hidden>
				<?php if ( $orders ) : ?>
					<ol class="acc-orders">
						<?php
						foreach ( $orders as $o ) :
							$state = (string) get_post_meta( $o->ID, '_tr_state', true );
							$st    = $states[ $state ] ?? array( 'ثبت شد', 'gold' );
							$it    = function_exists( 'tg_shop_item' ) ? tg_shop_item( (string) get_post_meta( $o->ID, '_tr_item', true ) ) : null;
							$amt   = (int) get_post_meta( $o->ID, '_tr_amount', true );
							?>
							<li class="acc-order">
								<span class="acc-order-img"><?php if ( $it && $it['img'] ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $it['img'], 240 ) : $it['img'] ); ?>" alt="" loading="lazy"><?php else : ?><?php echo tg_acc_icon( 'bag', 26 ); // phpcs:ignore ?><?php endif; ?></span>
								<span class="acc-order-t">
									<b><?php echo esc_html( $it ? $it['title'] : preg_replace( '/^[^:]+:\s*/u', '', get_the_title( $o ) ) ); ?></b>
									<small><?php echo esc_html( 'سفارش شمارهٔ ' . tg_fa( (string) $o->ID ) ); ?>؛ <?php echo esc_html( tg_acc_when( get_post_timestamp( $o ) ) ); ?><?php echo $amt ? '؛ ' . esc_html( tg_num( $amt ) ) . ' تومان' : ''; ?></small>
								</span>
								<em class="acc-pill is-<?php echo esc_attr( $st[1] ); ?>"><?php echo esc_html( $st[0] ); ?></em>
								<?php if ( 'await' === $state && function_exists( 'tg_shop_url' ) ) : ?>
									<a class="btn btn-gold acc-order-go" href="<?php echo esc_url( add_query_arg( 'tg_pay', $o->ID . '.me', tg_shop_url() ) ); ?>">پرداخت و فرستادن رسید</a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'bag', 34 ); // phpcs:ignore ?><h2>هنوز سفارشی ندارید</h2><p>سفارش‌هایی که وقتی وارد حساب هستید ثبت کنید این‌جا با وضعیتشان دیده می‌شوند.</p><?php if ( function_exists( 'tg_shop_url' ) ) : ?><a class="btn btn-gold" href="<?php echo esc_url( tg_shop_url() ); ?>">دیدن فروشگاه</a><?php endif; ?></div>
				<?php endif; ?>
			</section>

			<section class="acc-pane" data-acc-pane="comments" aria-label="نظرهای من" hidden>
				<?php if ( $cmts ) : ?>
					<ol class="acc-cmts">
						<?php foreach ( $cmts as $c ) : $ok = '1' === (string) $c->comment_approved; ?>
							<li class="acc-cmt">
								<a href="<?php echo esc_url( get_permalink( (int) $c->comment_post_ID ) . ( $ok ? '#cm-' . (int) $c->comment_ID : '#comments' ) ); ?>"><b><?php echo esc_html( get_the_title( (int) $c->comment_post_ID ) ); ?></b></a>
								<p><?php echo esc_html( wp_trim_words( $c->comment_content, 40, '…' ) ); ?></p>
								<small><?php echo esc_html( tg_acc_when( strtotime( $c->comment_date_gmt . ' UTC' ) ) ); ?> <em class="acc-pill is-<?php echo $ok ? 'ok' : ( 'spam' === $c->comment_approved || 'trash' === $c->comment_approved ? 'bad' : 'dim' ); ?>"><?php echo $ok ? 'منتشر شده' : ( 'spam' === $c->comment_approved || 'trash' === $c->comment_approved ? 'منتشر نشد' : 'در انتظار تأیید' ); ?></em></small>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'chat', 34 ); // phpcs:ignore ?><h2>هنوز نظری ننوشته‌اید</h2><p>زیر هر مقاله می‌توانید نظر، خاطره یا اطلاعات تکمیلی خود را بنویسید.</p></div>
				<?php endif; ?>
			</section>

			<section class="acc-pane" data-acc-pane="settings" aria-label="تنظیمات حساب" hidden>
				<form class="acc-card acc-form" data-acc-profile novalidate>
					<h2>مشخصات</h2>
					<label class="acc-field"><span>نام نمایشی</span><input name="name" value="<?php echo esc_attr( $u->display_name ); ?>" maxlength="60" autocomplete="name" required></label>
					<label class="acc-field"><span>ایمیل</span><input name="email" type="email" dir="ltr" value="<?php echo esc_attr( $u->user_email ); ?>" autocomplete="email" placeholder="name@example.com"></label>
					<div class="acc-form-a"><button type="submit" class="btn btn-gold">ذخیرهٔ مشخصات</button><p class="acc-msg" role="status"></p></div>
				</form>
				<div class="acc-card" data-acc-mobile>
					<h2>شمارهٔ موبایل</h2>
					<?php if ( $mobile ) : ?><p class="acc-line"><bdi dir="ltr"><?php echo esc_html( tg_fa( $mobile ) ); ?></bdi> <em class="acc-pill is-ok">تأییدشده</em></p><?php endif; ?>
					<?php if ( tg_acc_sms_on() ) : ?>
						<p class="acc-note"><?php echo $mobile ? 'برای عوض کردن شماره، شمارهٔ تازه را تأیید کنید.' : 'با افزودن شماره می‌توانید با کد پیامکی هم وارد شوید و سفارش‌هایی که با این شماره ثبت کرده‌اید در حسابتان دیده می‌شوند.'; ?></p>
						<button type="button" class="btn btn-ghost" data-acc-addmobile><?php echo $mobile ? 'عوض کردن شماره' : 'افزودن شمارهٔ موبایل'; ?></button>
					<?php elseif ( ! $mobile ) : ?>
						<p class="acc-note">ورود با پیامک هنوز راه‌اندازی نشده است.</p>
					<?php endif; ?>
				</div>
				<form class="acc-card acc-form" data-acc-password novalidate>
					<h2><?php echo tg_acc_has_password( $uid ) ? 'عوض کردن رمز' : 'ساختن رمز برای ورود با ایمیل'; ?></h2>
					<?php if ( tg_acc_has_password( $uid ) ) : ?><label class="acc-field"><span>رمز فعلی</span><input name="current" type="password" autocomplete="current-password" dir="ltr"></label><?php endif; ?>
					<label class="acc-field"><span>رمز تازه</span><input name="new" type="password" autocomplete="new-password" dir="ltr" data-acc-rules></label>
					<ul class="acc-rules" aria-live="polite"><li data-r="len">دست‌کم ۸ نویسه</li><li data-r="num">یک عدد</li><li data-r="let">یک حرف</li></ul>
					<div class="acc-form-a"><button type="submit" class="btn btn-gold">ذخیرهٔ رمز</button><p class="acc-msg" role="status"></p></div>
				</form>
				<details class="acc-card acc-danger">
					<summary><h2>حذف حساب</h2></summary>
					<p class="acc-note">حساب و نشان‌شده‌ها و تاریخچهٔ شما برای همیشه پاک می‌شود. نظرهای منتشرشده بی‌نام می‌مانند و سفارش‌ها برای پیگیری فروشگاه نگه داشته می‌شوند. این کار برگشت ندارد.</p>
					<form class="acc-form" data-acc-delete novalidate><label class="acc-field"><span>برای تأیید، کلمهٔ «حذف» را بنویسید</span><input name="confirm" autocomplete="off"></label>
						<div class="acc-form-a"><button type="submit" class="btn acc-btn-danger">حذف همیشگی حساب</button><p class="acc-msg" role="status"></p></div></form>
				</details>
			</section>
		</div>
	</div>
</div>
<?php
get_footer();
