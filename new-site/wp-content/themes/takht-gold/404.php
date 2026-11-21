<?php
get_header();
?>
<div class="view">
	<div class="empty"><?php echo tg_icon( 'cup', 60 ); // phpcs:ignore ?><h3>صفحه یافت نشد</h3><p>ممکن است آدرس تغییر کرده باشد. در آرشیو جستجو کنید.</p>
		<a class="btn btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>" style="margin-top:16px">بازگشت به خانه</a>
		<?php if ( function_exists( 'tg_random_url' ) ) : ?><a class="btn btn-gold" href="<?php echo esc_url( tg_random_url() ); ?>" rel="nofollow" style="margin-top:16px">یک مقالهٔ تصادفی</a><?php endif; ?></div>
</div>
<?php
get_footer();
