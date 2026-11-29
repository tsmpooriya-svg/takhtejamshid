<?php
$tg_stats = tg_stats();
$tg_rows  = array(
	array( $tg_stats['articles'], 'مقاله و گزارش', '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 16h6"/>' ),
	array( $tg_stats['photos'], 'عکس تاریخی', '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 17 4.5-4.5 3 3L16 11l4 4"/>' ),
	array( $tg_stats['seasons'], 'فصل لیگ', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 9h18M8 3v4M16 3v4"/>' ),
	array( $tg_stats['captions'], 'توضیح عکس', '<path d="M4 6h16M4 12h10M4 18h7"/>' ),
);
?>
</main>

<footer class="footer">
	<div class="footer-motif" aria-hidden="true"></div>
	<div class="footer-shell">
		<div class="footer-card">
			<div class="footer-brand">
				<span class="brand-mark gold has-img" aria-hidden="true"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/brand-mark.png' ); ?>" alt="" width="54" height="54" decoding="async"></span>
				<b><?php bloginfo( 'name' ); ?></b>
				<p>آرشیو تاریخ ورزش ایران: گزارش مسابقه‌ها، عکس‌های قدیمی و زندگی‌نامهٔ ورزشکاران.</p>
			</div>
			<nav class="footer-col fc-explore" aria-label="بخش‌های آرشیو">
				<span class="footer-col-title">آرشیو</span>
				<a href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">آرشیو کامل</a>
				<a href="<?php echo esc_url( tg_url( 'seasons' ) ); ?>">فصل‌ها</a>
				<a href="<?php echo esc_url( tg_url( 'legends' ) ); ?>">چهره‌ها</a>
				<?php if ( function_exists( 'tg_club_url' ) ) : ?><a href="<?php echo esc_url( tg_club_url() ); ?>">باشگاه‌ها</a><?php endif; ?>
				<?php if ( function_exists( 'tg_player_url' ) ) : ?><a href="<?php echo esc_url( tg_player_url() ); ?>">گلزنان جام</a><?php endif; ?>
				<?php if ( function_exists( 'tg_timeline_url' ) ) : ?><a href="<?php echo esc_url( tg_timeline_url() ); ?>">خط زمانی ۱۳۵۲–۱۳۵۷</a><?php endif; ?>
				<?php if ( function_exists( 'tg_random_url' ) ) : ?><a href="<?php echo esc_url( tg_random_url() ); ?>" rel="nofollow">یک مقالهٔ تصادفی</a><?php endif; ?>
			</nav>
			<nav class="footer-col fc-treasure" aria-label="بیشتر">
				<span class="footer-col-title">بیشتر</span>
				<a href="<?php echo esc_url( tg_url( 'gallery' ) ); ?>">گالری تصاویر</a>
				<?php if ( function_exists( 'tg_video_in_nav' ) && tg_video_in_nav() ) : ?><a href="<?php echo esc_url( tg_video_url() ); ?>">ویدیوها</a><a href="<?php echo esc_url( tg_video_channel_url() ); ?>" target="_blank" rel="noopener">کانال یوتیوب ↗</a><?php endif; ?>
				<?php if ( function_exists( 'tg_shop_in_nav' ) && tg_shop_in_nav() ) : ?><a href="<?php echo esc_url( tg_shop_url() ); ?>">فروشگاه</a><?php endif; ?>
				<a href="<?php echo esc_url( tg_url( 'about' ) ); ?>">دربارهٔ جام</a>
				<a href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" data-open-search>جستجو در آرشیو</a>
			</nav>
			<div class="footer-col fc-numbers">
				<span class="footer-col-title">آمار آرشیو</span>
				<?php foreach ( $tg_rows as $r ) : ?>
					<span class="frow"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?php echo $r[2]; // phpcs:ignore ?></svg><span class="frow-t"><b><?php echo esc_html( tg_num( $r[0] ) ); ?></b> <?php echo esc_html( $r[1] ); ?></span></span>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="footer-bar">
			<span class="fb-copy">© <?php bloginfo( 'name' ); ?> · نخستین رسانهٔ تخصصی تاریخ ورزش ایران · تأسیس ۱۳۹۱</span>
			<?php // 2026-11-30: eNamad trust seal — the owner's code from enamad.ir, unchanged (keep referrerpolicy='origin') ?>
			<span class="fb-trust" title="نماد اعتماد الکترونیکی"><a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=8988119&Code=Dy53RYZL690FdahetDkv8LkEpqMX5K5f'><img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=8988119&Code=Dy53RYZL690FdahetDkv8LkEpqMX5K5f' alt='' style='cursor:pointer' code='Dy53RYZL690FdahetDkv8LkEpqMX5K5f'></a><?php
				// our own box while eNamad's image is not served yet (new seals can take a day); hidden once the real seal loads ?>
				<a class="fbt-card" referrerpolicy="origin" target="_blank" href="https://trustseal.enamad.ir/?id=8988119&amp;Code=Dy53RYZL690FdahetDkv8LkEpqMX5K5f" aria-label="نماد اعتماد الکترونیکی جام تخت جمشید در اینماد">
					<span class="fbt-seal" aria-hidden="true"><svg viewBox="0 0 48 48" width="40" height="40" fill="none"><defs><linearGradient id="fbtG" x1="8" y1="4" x2="40" y2="44" gradientUnits="userSpaceOnUse"><stop stop-color="#f6e3a1"/><stop offset=".55" stop-color="#d8b24a"/><stop offset="1" stop-color="#9a7428"/></linearGradient></defs><path d="M24 4 9 10v11.5c0 9.6 6.3 18.2 15 21 8.7-2.8 15-11.4 15-21V10L24 4Z" fill="url(#fbtG)" opacity=".16" stroke="url(#fbtG)" stroke-width="2" stroke-linejoin="round"/><path d="m17 24.5 5 5 9.5-10" stroke="url(#fbtG)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
					<span class="fbt-txt"><b>نماد اعتماد الکترونیکی</b><small>ثبت‌شده در اینماد · شماره ۸۹۸۸۱۱۹</small><i dir="ltr">enamad.ir</i></span>
				</a></span>
			<script>(function(){var t=document.querySelector('.fb-trust'),i=t&&t.querySelector('img');if(!i)return;function on(){if(i.naturalWidth>1)t.classList.add('is-on')}if(i.complete)on();i.addEventListener('load',on)})();</script>
		</div>
	</div>
	<div class="lux-wordmark" aria-hidden="true"><?php bloginfo( 'name' ); ?></div>
</footer>

<div class="lightbox" id="lightbox" aria-hidden="true" role="dialog" aria-label="نمایش عکس" inert>
	<button class="lb-close" id="lbClose" aria-label="بستن"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
	<button class="lb-nav lb-prev" id="lbPrev" aria-label="قبلی"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="m14 6-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
	<figure class="lb-stage"><img id="lbImg" alt=""><figcaption id="lbCap"></figcaption></figure>
	<button class="lb-nav lb-next" id="lbNext" aria-label="بعدی"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="m10 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
	<div class="lb-count" id="lbCount"></div>
</div>

<button class="to-top" id="toTop" aria-label="بازگشت به بالا"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php wp_footer(); ?>
</body>
</html>
