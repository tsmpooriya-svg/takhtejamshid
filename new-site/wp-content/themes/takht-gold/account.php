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
/* 2026-11-28 (owner: «صفحهٔ اکانت خیلی بهتر … پرآپشن‌تر»): profile banner + stat tiles + grouped side menu (after the
   21st.dev «Settings Sidebar Layout»), order steps (after «Order History»), cancel / remove orders, one-by-one history,
   withdraw a pending comment, completeness meter, suggestions, sign-out elsewhere, download my data. */
$mobile  = (string) get_user_meta( $uid, 'tg_mobile', true );
$via     = (string) get_user_meta( $uid, 'tg_joined_via', true );
$google  = '' !== (string) get_user_meta( $uid, 'tg_google_sub', true );
$has_pw  = tg_acc_has_password( $uid );
$saves   = array_values( array_filter( (array) get_user_meta( $uid, 'tg_saves', true ), 'is_array' ) );
$hist    = array_values( array_filter( (array) get_user_meta( $uid, 'tg_hist', true ), fn( $h ) => is_array( $h ) && 'publish' === get_post_status( (int) ( $h['id'] ?? 0 ) ) ) );
$orders  = function_exists( 'tg_acc_orders' ) ? tg_acc_orders( $uid ) : array();
$cmts    = get_comments( array( 'user_id' => $uid, 'status' => 'all', 'number' => 50, 'type' => 'comment' ) );
$videos  = array();
foreach ( function_exists( 'tg_videos' ) ? tg_videos() : array() as $v ) {
	$videos[ $v['id'] ] = $v;
}
$s_posts = array_values( array_filter( $saves, fn( $x ) => 'p' === ( $x['t'] ?? 'p' ) && 'publish' === get_post_status( (int) $x['id'] ) ) );
$s_vids  = array_values( array_filter( $saves, fn( $x ) => 'v' === ( $x['t'] ?? '' ) && isset( $videos[ $x['id'] ] ) ) );
$going   = array_values( array_filter( $hist, fn( $h ) => (int) $h['pct'] >= 5 && (int) $h['pct'] < 92 ) );
$done_n  = count( array_filter( $hist, fn( $h ) => (int) $h['pct'] >= 92 ) );
$states  = array( 'new' => array( 'ثبت شد', 'gold' ), 'await' => array( 'در انتظار واریز', 'warn' ), 'reported' => array( 'رسید فرستاده شد', 'gold' ), 'contacted' => array( 'فروشگاه با شما تماس گرفت', 'dim' ), 'paid' => array( 'واریز تأیید شد', 'ok' ), 'sent' => array( 'ارسال شد', 'ok' ), 'cancelled' => array( 'لغو شد', 'bad' ) );
$o_open  = count( array_filter( $orders, fn( $o ) => ! in_array( (string) get_post_meta( $o->ID, '_tr_state', true ), array( 'sent', 'cancelled' ), true ) ) );
$c_wait  = count( array_filter( $cmts, fn( $c ) => '0' === (string) $c->comment_approved ) );
$joined  = tg_acc_when( strtotime( $u->user_registered . ' UTC' ) );
$via_l   = array( 'google' => 'ورود با گوگل', 'sms' => 'ورود با پیامک', 'code' => 'ورود با کد ایمیل', 'email' => 'ورود با ایمیل و رمز' );

// how complete the account is (each step makes signing in or ordering easier)
$steps = array(
	array( 'نام نمایشی', '' !== trim( $u->display_name ) && 'عضو تخت جمشید' !== $u->display_name, 'profile' ),
	array( 'ایمیل', (bool) $u->user_email, 'profile' ),
	array( 'شمارهٔ موبایل', '' !== $mobile, 'security' ),
	array( 'رمز یا ورود با گوگل', $has_pw || $google, 'security' ),
);
$score = (int) round( 100 * count( array_filter( $steps, fn( $x ) => $x[1] ) ) / count( $steps ) );

// a few unread articles from the categories this member reads or saves
$suggest = array();
$seen    = array_map( fn( $x ) => (int) $x['id'], array_merge( $hist, $s_posts ) );
$cats    = array();
foreach ( array_slice( $seen, 0, 12 ) as $pid ) {
	foreach ( wp_get_post_categories( $pid ) as $cid ) {
		$cats[ $cid ] = ( $cats[ $cid ] ?? 0 ) + 1;
	}
}
arsort( $cats );
$pool = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 24, 'post__not_in' => $seen ?: array( 0 ), 'category__in' => array_slice( array_keys( $cats ), 0, 4 ) ?: null, 'no_found_rows' => true, 'meta_key' => '_thumbnail_id' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
if ( count( $pool ) < 3 ) {
	$pool = array_merge( $pool, get_posts( array( 'post_type' => 'post', 'posts_per_page' => 24, 'post__not_in' => $seen ?: array( 0 ), 'no_found_rows' => true, 'meta_key' => '_thumbnail_id' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}
shuffle( $pool );
$suggest = array_slice( array_values( array_unique( $pool, SORT_REGULAR ) ), 0, 3 );

$groups = array(
	'فعالیت من' => array(
		'home'     => array( 'خلاصه', 'grid', 0 ),
		'saves'    => array( 'نشان‌شده‌ها', 'save', count( $s_posts ) + count( $s_vids ) ),
		'history'  => array( 'ادامهٔ مطالعه', 'book', count( $hist ) ),
		'comments' => array( 'نظرهای من', 'chat', count( $cmts ) ),
	),
	'خرید'     => array(
		'orders' => array( 'سفارش‌ها', 'bag', count( $orders ) ),
	),
	'حساب'     => array(
		'profile'  => array( 'مشخصات', 'idcard', 0 ),
		'security' => array( 'ورود و امنیت', 'shield', 0 ),
	),
);

$hist_row = function ( $h, $tools = false ) {
	$p   = get_post( (int) $h['id'] );
	$img = tg_image( $p );
	$pct = max( 0, min( 100, (int) $h['pct'] ) );
	ob_start();
	?>
	<li class="acc-hrow" data-hist="<?php echo (int) $p->ID; ?>" data-done="<?php echo $pct >= 92 ? '1' : '0'; ?>">
		<a class="acc-hrow-a" href="<?php echo esc_url( get_permalink( $p ) . ( $pct >= 5 && $pct < 92 ? '#resume' : '' ) ); ?>">
			<span class="acc-hrow-img"><?php if ( $img ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $img, 240 ) : $img ); ?>" alt="" loading="lazy"><?php endif; ?></span>
			<span class="acc-hrow-t"><b><?php echo esc_html( get_the_title( $p ) ); ?></b>
				<small><?php echo esc_html( tg_acc_when( (int) $h['at'] ) ); ?>؛ <?php echo $pct >= 92 ? 'تا آخر خوانده شد' : esc_html( tg_fa( $pct ) ) . '٪ خوانده شده'; ?></small>
				<i class="acc-bar" style="--p:<?php echo (int) $pct; ?>%"><i></i></i></span>
			<span class="acc-hrow-go"><?php echo $pct >= 5 && $pct < 92 ? 'ادامه' : 'دوباره'; ?></span>
		</a>
		<?php if ( $tools ) : ?><button type="button" class="acc-x-btn" data-hist-rm="<?php echo (int) $p->ID; ?>" aria-label="برداشتن از تاریخچه" title="برداشتن از تاریخچه"><?php echo tg_acc_icon( 'x', 16 ); // phpcs:ignore ?></button><?php endif; ?>
	</li>
	<?php
	return ob_get_clean();
};

// the order's steps: placed → payment → confirmed → sent
$order_steps = function ( $state ) {
	$done = array( '' => 1, 'new' => 1, 'await' => 1, 'contacted' => 1, 'reported' => 2, 'paid' => 3, 'sent' => 4 )[ $state ] ?? 1;
	$lab  = array( array( 'ثبت سفارش', 'receipt' ), array( 'پرداخت', 'card' ), array( 'تأیید فروشگاه', 'check' ), array( 'ارسال', 'truck' ) );
	$h    = '<ol class="acc-steps" style="--d:' . (int) $done . '">';
	foreach ( $lab as $i => $l ) {
		$cls = $i < $done ? 'is-done' : ( $i === $done ? 'is-now' : '' );
		$h  .= '<li class="' . $cls . '"><i>' . tg_acc_icon( $i < $done ? 'check' : $l[1], 15 ) . '</i><span>' . esc_html( $l[0] ) . '</span></li>';
	}
	return $h . '</ol>';
};
$ico_tile = fn( $n ) => '<span class="acc-tile-ico">' . tg_acc_icon( $n, 20 ) . '</span>';
?>
<div class="view acc-view" data-acc-page>
	<header class="acc-hero">
		<div class="acc-hero-bg" aria-hidden="true"></div>
		<div class="acc-hero-in">
			<?php echo tg_acc_avatar( $u, 96 ); // phpcs:ignore ?>
			<div class="acc-hero-t">
				<span class="kicker">حساب من</span>
				<h1 class="acc-name"><?php echo esc_html( $u->display_name ); ?></h1>
				<div class="acc-chips">
					<span class="acc-chip"><?php echo tg_acc_icon( 'clock', 14 ); // phpcs:ignore ?><?php echo esc_html( 'عضو از ' . $joined ); ?></span>
					<?php if ( $u->user_email ) : ?><span class="acc-chip"><?php echo tg_acc_icon( 'mail', 14 ); // phpcs:ignore ?><bdi dir="ltr"><?php echo esc_html( $u->user_email ); ?></bdi></span><?php endif; ?>
					<?php if ( $mobile ) : ?><span class="acc-chip"><?php echo tg_acc_icon( 'phone', 14 ); // phpcs:ignore ?><bdi dir="ltr"><?php echo esc_html( tg_fa( $mobile ) ); ?></bdi></span><?php endif; ?>
					<?php if ( $google ) : ?><span class="acc-chip is-g"><?php echo tg_acc_icon( 'google', 14 ); // phpcs:ignore ?>گوگل وصل است</span><?php endif; ?>
				</div>
			</div>
			<div class="acc-hero-a">
				<a class="btn btn-ghost" href="#profile"><?php echo tg_acc_icon( 'idcard', 17 ); // phpcs:ignore ?>ویرایش مشخصات</a>
				<?php if ( user_can( $u, 'edit_posts' ) ) : ?><a class="btn btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=takht-panel' ) ); ?>"><?php echo tg_acc_icon( 'panel', 17 ); // phpcs:ignore ?>پنل مدیریت</a><?php endif; ?>
			</div>
		</div>
		<nav class="acc-stats" aria-label="خلاصهٔ حساب">
			<a href="#saves"><?php echo $ico_tile( 'save' ); // phpcs:ignore ?><span><b><?php echo esc_html( tg_num( count( $s_posts ) + count( $s_vids ) ) ); ?></b>نشان‌شده</span></a>
			<a href="#history"><?php echo $ico_tile( 'book' ); // phpcs:ignore ?><span><b><?php echo esc_html( tg_num( count( $hist ) ) ); ?></b>مقالهٔ خوانده‌شده<?php if ( $done_n ) : ?><small><?php echo esc_html( tg_num( $done_n ) ); ?> تا آخر</small><?php endif; ?></span></a>
			<a href="#orders"><?php echo $ico_tile( 'bag' ); // phpcs:ignore ?><span><b><?php echo esc_html( tg_num( count( $orders ) ) ); ?></b>سفارش<?php if ( $o_open ) : ?><small><?php echo esc_html( tg_num( $o_open ) ); ?> باز</small><?php endif; ?></span></a>
			<a href="#comments"><?php echo $ico_tile( 'chat' ); // phpcs:ignore ?><span><b><?php echo esc_html( tg_num( count( $cmts ) ) ); ?></b>نظر<?php if ( $c_wait ) : ?><small><?php echo esc_html( tg_num( $c_wait ) ); ?> منتظر تأیید</small><?php endif; ?></span></a>
		</nav>
	</header>

	<div class="acc-grid">
		<nav class="acc-tabs" role="tablist" aria-label="بخش‌های حساب"><i class="acc-tabs-pill" aria-hidden="true"></i>
			<?php foreach ( $groups as $gl => $tabs ) : ?>
				<span class="acc-tabs-g"><?php echo esc_html( $gl ); ?></span>
				<?php foreach ( $tabs as $k => $t ) : ?>
					<a href="#<?php echo esc_attr( $k ); ?>" role="tab" data-acc-tab="<?php echo esc_attr( $k ); ?>"><?php echo tg_acc_icon( $t[1], 19 ); // phpcs:ignore ?><span><?php echo esc_html( $t[0] ); ?></span><?php if ( $t[2] ) : ?><em><?php echo esc_html( tg_num( $t[2] ) ); ?></em><?php endif; ?></a>
				<?php endforeach; ?>
			<?php endforeach; ?>
			<button type="button" class="acc-out" data-acc-logout><?php echo tg_acc_icon( 'out', 19 ); // phpcs:ignore ?><span>خروج</span></button>
		</nav>

		<div class="acc-panes">
			<!-- خلاصه -->
			<section class="acc-pane" data-acc-pane="home" aria-label="خلاصه">
				<?php if ( $score < 100 ) : ?>
					<div class="acc-card acc-meter" style="--p:<?php echo (int) $score; ?>">
						<div class="acc-ring" aria-hidden="true"><svg viewBox="0 0 44 44"><circle cx="22" cy="22" r="19"/><circle class="v" cx="22" cy="22" r="19" pathLength="100"/></svg><b><?php echo esc_html( tg_fa( $score ) ); ?>٪</b></div>
						<div class="acc-meter-t"><h2>حسابتان را کامل کنید</h2>
							<ul><?php foreach ( $steps as $st ) : ?><li class="<?php echo $st[1] ? 'ok' : ''; ?>"><?php echo tg_acc_icon( $st[1] ? 'check' : 'spark', 14 ); // phpcs:ignore ?><?php if ( $st[1] ) : ?><span><?php echo esc_html( $st[0] ); ?></span><?php else : ?><a href="#<?php echo esc_attr( $st[2] ); ?>"><?php echo esc_html( $st[0] ); ?></a><?php endif; ?></li><?php endforeach; ?></ul>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( $going ) : ?>
					<div class="acc-card"><div class="acc-card-h"><h2>از همان‌جا که ماندید</h2><a href="#history">همه ←</a></div><ol class="acc-hlist"><?php foreach ( array_slice( $going, 0, 3 ) as $h ) { echo $hist_row( $h ); } // phpcs:ignore ?></ol></div>
				<?php endif; ?>
				<?php
				$open = array_values( array_filter( $orders, fn( $o ) => ! in_array( (string) get_post_meta( $o->ID, '_tr_state', true ), array( 'sent', 'cancelled' ), true ) ) );
				if ( $open ) :
					$o  = $open[0];
					$sk = (string) get_post_meta( $o->ID, '_tr_state', true );
					$st = $states[ $sk ] ?? array( 'ثبت شد', 'gold' );
					?>
					<div class="acc-card"><div class="acc-card-h"><h2>سفارش در جریان</h2><a href="#orders">همهٔ سفارش‌ها ←</a></div>
						<p class="acc-line"><b><?php echo esc_html( preg_replace( '/^[^:]+:\s*/u', '', get_the_title( $o ) ) ); ?></b> <em class="acc-pill is-<?php echo esc_attr( $st[1] ); ?>"><?php echo esc_html( $st[0] ); ?></em></p>
						<?php echo $order_steps( $sk ); // phpcs:ignore ?>
					</div>
				<?php endif; ?>
				<?php if ( $s_posts ) : ?>
					<div class="acc-card"><div class="acc-card-h"><h2>تازه‌ترین نشان‌شده‌ها</h2><a href="#saves">همه ←</a></div><div class="cards-grid acc-cards"><?php foreach ( array_slice( $s_posts, 0, 3 ) as $x ) { echo tg_card( get_post( (int) $x['id'] ) ); } // phpcs:ignore ?></div></div>
				<?php endif; ?>
				<?php if ( $suggest ) : ?>
					<div class="acc-card"><div class="acc-card-h"><h2><?php echo $hist || $s_posts ? 'شاید این‌ها را هم دوست داشته باشید' : 'برای شروع'; ?></h2><a href="<?php echo esc_url( home_url( '/?random=1' ) ); ?>" rel="nofollow"><?php echo tg_acc_icon( 'shuffle', 15 ); // phpcs:ignore ?> یک مقالهٔ تصادفی</a></div><div class="cards-grid acc-cards"><?php foreach ( $suggest as $sp ) { echo tg_card( $sp ); } // phpcs:ignore ?></div></div>
				<?php endif; ?>
				<?php if ( ! $going && ! $s_posts && ! $orders ) : ?>
					<div class="acc-card acc-welcome">
						<h2>خوش آمدید، <?php echo esc_html( $u->display_name ); ?></h2>
						<p>روی هر مقاله یا ویدیو دکمهٔ «نشان کردن» را بزنید تا این‌جا جمع شوند. هر مقاله‌ای که بخوانید هم در «ادامهٔ مطالعه» می‌آید تا بعداً از همان‌جا ادامه دهید.</p>
						<div class="acc-welcome-a"><a class="btn btn-gold" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">رفتن به آرشیو</a><?php if ( function_exists( 'tg_shop_url' ) ) : ?><a class="btn btn-ghost" href="<?php echo esc_url( tg_shop_url() ); ?>">فروشگاه</a><?php endif; ?></div>
					</div>
				<?php endif; ?>
			</section>

			<!-- نشان‌شده‌ها -->
			<section class="acc-pane" data-acc-pane="saves" aria-label="نشان‌شده‌ها" hidden>
				<?php if ( $s_posts || $s_vids ) : ?>
					<div class="acc-bar-row">
						<div class="acc-filter" role="group" aria-label="نوع"><button type="button" class="on" data-acc-f="all">همه</button><?php if ( $s_posts ) : ?><button type="button" data-acc-f="p">مقاله‌ها <em><?php echo esc_html( tg_num( count( $s_posts ) ) ); ?></em></button><?php endif; ?><?php if ( $s_vids ) : ?><button type="button" data-acc-f="v">ویدیوها <em><?php echo esc_html( tg_num( count( $s_vids ) ) ); ?></em></button><?php endif; ?></div>
						<label class="acc-find"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/></svg><input type="search" placeholder="جست‌وجو در نشان‌شده‌ها" data-acc-find=".acc-save-it" aria-label="جست‌وجو در نشان‌شده‌ها"></label>
					</div>
					<div class="acc-saves">
						<?php foreach ( $saves as $x ) : ?>
							<?php if ( 'v' === ( $x['t'] ?? '' ) && isset( $videos[ $x['id'] ] ) ) : ?>
								<div class="acc-save-it" data-kind="v"><?php echo function_exists( 'tg_video_tile' ) ? tg_video_tile( $videos[ $x['id'] ] ) : ''; // phpcs:ignore ?><?php echo tg_acc_save_button( 'v', $x['id'], false ); // phpcs:ignore ?></div>
							<?php elseif ( 'p' === ( $x['t'] ?? 'p' ) && 'publish' === get_post_status( (int) $x['id'] ) ) : ?>
								<div class="acc-save-it" data-kind="p"><?php echo tg_card( get_post( (int) $x['id'] ) ); // phpcs:ignore ?><?php echo tg_acc_save_button( 'p', (int) $x['id'], false ); // phpcs:ignore ?></div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
					<p class="acc-none" hidden>چیزی با این نام پیدا نشد.</p>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'save', 34 ); // phpcs:ignore ?><h2>هنوز چیزی نشان نکرده‌اید</h2><p>روی هر مقاله یا ویدیو دکمهٔ «نشان کردن» را بزنید.</p><a class="btn btn-gold" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">رفتن به آرشیو</a></div>
				<?php endif; ?>
			</section>

			<!-- ادامهٔ مطالعه -->
			<section class="acc-pane" data-acc-pane="history" aria-label="ادامهٔ مطالعه" hidden>
				<?php if ( $hist ) : ?>
					<div class="acc-bar-row">
						<div class="acc-filter" role="group" aria-label="وضعیت"><button type="button" class="on" data-acc-hf="all">همه <em><?php echo esc_html( tg_num( count( $hist ) ) ); ?></em></button><?php if ( count( $hist ) > $done_n ) : ?><button type="button" data-acc-hf="0">نیمه‌کاره <em><?php echo esc_html( tg_num( count( $hist ) - $done_n ) ); ?></em></button><?php endif; ?><?php if ( $done_n ) : ?><button type="button" data-acc-hf="1">تمام‌شده <em><?php echo esc_html( tg_num( $done_n ) ); ?></em></button><?php endif; ?></div>
						<button type="button" class="acc-link is-danger" data-acc-clear><?php echo tg_acc_icon( 'trash', 16 ); // phpcs:ignore ?>پاک کردن همهٔ تاریخچه</button>
					</div>
					<ol class="acc-hlist"><?php foreach ( $hist as $h ) { echo $hist_row( $h, true ); } // phpcs:ignore ?></ol>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'book', 34 ); // phpcs:ignore ?><h2>تاریخچه خالی است</h2><p>هر مقاله‌ای که بخوانید این‌جا می‌آید و می‌توانید از همان‌جا که ماندید ادامه دهید.</p></div>
				<?php endif; ?>
			</section>

			<!-- سفارش‌ها -->
			<section class="acc-pane" data-acc-pane="orders" aria-label="سفارش‌ها" hidden>
				<?php if ( $orders ) : ?>
					<ol class="acc-orders">
						<?php
						foreach ( $orders as $o ) :
							$state = (string) get_post_meta( $o->ID, '_tr_state', true );
							$st    = $states[ $state ] ?? array( 'ثبت شد', 'gold' );
							$it    = function_exists( 'tg_shop_item' ) ? tg_shop_item( (string) get_post_meta( $o->ID, '_tr_item', true ) ) : null;
							$amt   = (int) get_post_meta( $o->ID, '_tr_amount', true );
							$cx    = (array) get_post_meta( $o->ID, '_tr_cancel', true );
							?>
							<li class="acc-order<?php echo 'cancelled' === $state ? ' is-off' : ''; ?>" data-order="<?php echo (int) $o->ID; ?>">
								<div class="acc-order-top">
									<span class="acc-order-img"><?php if ( $it && $it['img'] ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $it['img'], 240 ) : $it['img'] ); ?>" alt="" loading="lazy"><?php else : ?><?php echo tg_acc_icon( 'bag', 26 ); // phpcs:ignore ?><?php endif; ?></span>
									<span class="acc-order-t">
										<b><?php echo esc_html( $it ? $it['title'] : preg_replace( '/^[^:]+:\s*/u', '', get_the_title( $o ) ) ); ?></b>
										<small><?php echo esc_html( 'سفارش شمارهٔ ' . tg_fa( (string) $o->ID ) ); ?>؛ <?php echo esc_html( tg_acc_when( get_post_timestamp( $o ) ) ); ?></small>
										<?php if ( $amt ) : ?><span class="acc-order-amt"><?php echo esc_html( tg_num( $amt ) ); ?> <small>تومان</small></span><?php endif; ?>
									</span>
									<em class="acc-pill is-<?php echo esc_attr( $st[1] ); ?>"><?php echo esc_html( $st[0] ); ?></em>
								</div>
								<?php if ( 'cancelled' === $state ) : ?>
									<p class="acc-order-note"><?php echo tg_acc_icon( 'x', 15 ); // phpcs:ignore ?><?php echo 'buyer' === ( $cx['by'] ?? '' ) ? esc_html( 'شما این سفارش را ' . tg_acc_when( (int) ( $cx['at'] ?? 0 ) ) . ' لغو کردید.' ) : 'این سفارش از طرف فروشگاه لغو شد.'; ?></p>
								<?php else : ?>
									<?php echo $order_steps( $state ); // phpcs:ignore ?>
								<?php endif; ?>
								<div class="acc-order-a">
									<?php if ( 'await' === $state && function_exists( 'tg_shop_url' ) ) : ?>
										<a class="btn btn-gold" href="<?php echo esc_url( add_query_arg( 'tg_pay', $o->ID . '.me', tg_shop_url() ) ); ?>"><?php echo tg_acc_icon( 'card', 17 ); // phpcs:ignore ?>پرداخت و فرستادن رسید</a>
									<?php endif; ?>
									<?php if ( tg_acc_order_cancellable( $state ) ) : ?>
										<button type="button" class="acc-link is-danger" data-order-cancel="<?php echo (int) $o->ID; ?>"><?php echo tg_acc_icon( 'x', 16 ); // phpcs:ignore ?>لغو سفارش</button>
									<?php elseif ( 'reported' === $state ) : ?>
										<span class="acc-order-hint">رسید شما رسیده است. برای لغو با فروشگاه تماس بگیرید.</span>
									<?php endif; ?>
									<?php if ( tg_acc_order_hideable( $state ) ) : ?>
										<button type="button" class="acc-link" data-order-hide="<?php echo (int) $o->ID; ?>"><?php echo tg_acc_icon( 'trash', 16 ); // phpcs:ignore ?>برداشتن از فهرست</button>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'bag', 34 ); // phpcs:ignore ?><h2>هنوز سفارشی ندارید</h2><p>سفارش‌هایی که وقتی وارد حساب هستید ثبت کنید این‌جا با وضعیتشان دیده می‌شوند.</p><?php if ( function_exists( 'tg_shop_url' ) ) : ?><a class="btn btn-gold" href="<?php echo esc_url( tg_shop_url() ); ?>">دیدن فروشگاه</a><?php endif; ?></div>
				<?php endif; ?>
			</section>

			<!-- نظرها -->
			<section class="acc-pane" data-acc-pane="comments" aria-label="نظرهای من" hidden>
				<?php if ( $cmts ) : ?>
					<ol class="acc-cmts">
						<?php
						foreach ( $cmts as $c ) :
							$ok   = '1' === (string) $c->comment_approved;
							$gone = in_array( (string) $c->comment_approved, array( 'spam', 'trash' ), true );
							?>
							<li class="acc-cmt">
								<div class="acc-cmt-h"><a href="<?php echo esc_url( get_permalink( (int) $c->comment_post_ID ) . ( $ok ? '#cm-' . (int) $c->comment_ID : '#comments' ) ); ?>"><b><?php echo esc_html( get_the_title( (int) $c->comment_post_ID ) ); ?></b></a>
									<em class="acc-pill is-<?php echo $ok ? 'ok' : ( $gone ? 'bad' : 'dim' ); ?>"><?php echo $ok ? 'منتشر شده' : ( $gone ? 'منتشر نشد' : 'در انتظار تأیید' ); ?></em></div>
								<p><?php echo esc_html( wp_trim_words( $c->comment_content, 40, '…' ) ); ?></p>
								<small><?php echo esc_html( tg_acc_when( strtotime( $c->comment_date_gmt . ' UTC' ) ) ); ?><?php if ( '0' === (string) $c->comment_approved ) : ?><button type="button" class="acc-link is-danger" data-cmt-withdraw="<?php echo (int) $c->comment_ID; ?>">پس گرفتن نظر</button><?php endif; ?></small>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<div class="acc-empty"><?php echo tg_acc_icon( 'chat', 34 ); // phpcs:ignore ?><h2>هنوز نظری ننوشته‌اید</h2><p>زیر هر مقاله می‌توانید نظر، خاطره یا اطلاعات تکمیلی خود را بنویسید.</p></div>
				<?php endif; ?>
			</section>

			<!-- مشخصات -->
			<section class="acc-pane" data-acc-pane="profile" aria-label="مشخصات" hidden>
				<form class="acc-card acc-form" data-acc-profile novalidate>
					<div class="acc-sec-h"><?php echo $ico_tile( 'idcard' ); // phpcs:ignore ?><div><h2>مشخصات</h2><p>نام شما کنار نظرها و سفارش‌ها نشان داده می‌شود.</p></div></div>
					<div class="acc-prof">
						<?php echo tg_acc_avatar( $u, 72, false ); // phpcs:ignore ?>
						<div class="acc-prof-f">
							<label class="acc-field"><span>نام نمایشی</span><input name="name" value="<?php echo esc_attr( $u->display_name ); ?>" maxlength="60" autocomplete="name" required data-acc-livename></label>
							<label class="acc-field"><span>ایمیل</span><input name="email" type="email" dir="ltr" value="<?php echo esc_attr( $u->user_email ); ?>" autocomplete="email" placeholder="name@example.com"></label>
						</div>
					</div>
					<div class="acc-form-a"><button type="submit" class="btn btn-gold">ذخیرهٔ مشخصات</button><p class="acc-msg" role="status"></p></div>
				</form>
				<div class="acc-card acc-mini">
					<div class="acc-sec-h"><?php echo $ico_tile( 'download' ); // phpcs:ignore ?><div><h2>اطلاعات من</h2><p>یک فایل از نشان‌شده‌ها، تاریخچهٔ مطالعه، سفارش‌ها و نظرهایتان.</p></div></div>
					<button type="button" class="btn btn-ghost" data-acc-export><?php echo tg_acc_icon( 'download', 17 ); // phpcs:ignore ?>دریافت فایل</button>
				</div>
			</section>

			<!-- ورود و امنیت -->
			<section class="acc-pane" data-acc-pane="security" aria-label="ورود و امنیت" hidden>
				<div class="acc-card">
					<div class="acc-sec-h"><?php echo $ico_tile( 'shield' ); // phpcs:ignore ?><div><h2>راه‌های ورود</h2><p>با هر کدام از این‌ها می‌توانید وارد حسابتان شوید.<?php echo isset( $via_l[ $via ] ) ? ' حساب شما با «' . esc_html( $via_l[ $via ] ) . '» ساخته شد.' : ''; ?></p></div></div>
					<ul class="acc-ways">
						<li class="<?php echo $u->user_email ? 'on' : ''; ?>"><?php echo tg_acc_icon( 'mail', 19 ); // phpcs:ignore ?><span><b>کد ایمیلی</b><?php echo $u->user_email ? '<bdi dir="ltr">' . esc_html( $u->user_email ) . '</bdi>' : 'ایمیلی ثبت نشده'; ?></span><em><?php echo $u->user_email ? 'فعال' : '<a href="#profile">افزودن</a>'; ?></em></li>
						<li class="<?php echo $mobile ? 'on' : ''; ?>" data-acc-mobile><?php echo tg_acc_icon( 'phone', 19 ); // phpcs:ignore ?><span><b>پیامک</b><?php echo $mobile ? '<bdi dir="ltr">' . esc_html( tg_fa( $mobile ) ) . '</bdi>' : ( tg_acc_sms_on() ? 'شماره‌ای ثبت نشده' : 'هنوز راه‌اندازی نشده' ); ?></span><em><?php if ( tg_acc_sms_on() ) : ?><button type="button" class="acc-link" data-acc-addmobile><?php echo $mobile ? 'عوض کردن' : 'افزودن'; ?></button><?php else : ?><?php echo $mobile ? 'فعال' : '—'; ?><?php endif; ?></em></li>
						<li class="<?php echo $google ? 'on' : ''; ?>"><?php echo tg_acc_icon( 'google', 19 ); // phpcs:ignore ?><span><b>گوگل</b><?php echo $google ? 'به حساب گوگل وصل است' : 'با همین ایمیل در صفحهٔ ورود، دکمهٔ «ورود با گوگل»'; ?></span><em><?php echo $google ? 'فعال' : '—'; ?></em></li>
						<li class="<?php echo $has_pw ? 'on' : ''; ?>"><?php echo tg_acc_icon( 'lock', 19 ); // phpcs:ignore ?><span><b>رمز</b><?php echo $has_pw ? 'رمز گذاشته‌اید' : 'رمزی ندارید (لازم هم نیست)'; ?></span><em><?php echo $has_pw ? 'فعال' : '—'; ?></em></li>
					</ul>
				</div>
				<form class="acc-card acc-form" data-acc-password novalidate>
					<div class="acc-sec-h"><?php echo $ico_tile( 'lock' ); // phpcs:ignore ?><div><h2><?php echo $has_pw ? 'عوض کردن رمز' : 'گذاشتن رمز'; ?></h2><p>با رمز می‌توانید بدون کد هم وارد شوید.</p></div></div>
					<?php if ( $has_pw ) : ?><label class="acc-field"><span>رمز فعلی</span><input name="current" type="password" autocomplete="current-password" dir="ltr"></label><?php endif; ?>
					<label class="acc-field"><span>رمز تازه</span><input name="new" type="password" autocomplete="new-password" dir="ltr" data-acc-rules></label>
					<ul class="acc-rules" aria-live="polite"><li data-r="len">دست‌کم ۸ نویسه</li><li data-r="num">یک عدد</li><li data-r="let">یک حرف</li></ul>
					<div class="acc-form-a"><button type="submit" class="btn btn-gold">ذخیرهٔ رمز</button><p class="acc-msg" role="status"></p></div>
				</form>
				<div class="acc-card acc-mini">
					<div class="acc-sec-h"><?php echo $ico_tile( 'devices' ); // phpcs:ignore ?><div><h2>دستگاه‌های دیگر</h2><p>اگر روی گوشی یا رایانهٔ دیگری وارد شده‌اید و آن را ندارید، از همه‌جا جز همین مرورگر خارج شوید.</p></div></div>
					<button type="button" class="btn btn-ghost" data-acc-sessions><?php echo tg_acc_icon( 'out', 17 ); // phpcs:ignore ?>خروج از دستگاه‌های دیگر</button>
				</div>
				<details class="acc-card acc-danger">
					<summary><span class="acc-sec-h"><span class="acc-tile-ico is-bad"><?php echo tg_acc_icon( 'trash', 20 ); // phpcs:ignore ?></span><span><h2>حذف حساب</h2><p>برای همیشه؛ برگشت ندارد.</p></span></span></summary>
					<p class="acc-note">حساب و نشان‌شده‌ها و تاریخچهٔ شما برای همیشه پاک می‌شود. نظرهای منتشرشده بی‌نام می‌مانند و سفارش‌ها برای پیگیری فروشگاه نگه داشته می‌شوند.</p>
					<form class="acc-form" data-acc-delete novalidate><label class="acc-field"><span>برای تأیید، کلمهٔ «حذف» را بنویسید</span><input name="confirm" autocomplete="off"></label>
						<div class="acc-form-a"><button type="submit" class="btn acc-btn-danger">حذف همیشگی حساب</button><p class="acc-msg" role="status"></p></div></form>
				</details>
			</section>
		</div>
	</div>

	<dialog class="acc-ask" data-acc-ask>
		<form method="dialog" class="acc-ask-in">
			<span class="acc-tile-ico is-bad"><?php echo tg_acc_icon( 'x', 22 ); // phpcs:ignore ?></span>
			<h2 data-ask-t></h2>
			<p data-ask-p></p>
			<label class="acc-field" data-ask-why hidden><span>دلیل (اختیاری؛ به فروشگاه کمک می‌کند)</span><input name="why" maxlength="200" autocomplete="off"></label>
			<div class="acc-ask-a"><button value="ok" class="btn acc-btn-danger" data-ask-ok></button><button value="no" class="btn btn-ghost">انصراف</button></div>
		</form>
	</dialog>
</div>
<?php
get_footer();
