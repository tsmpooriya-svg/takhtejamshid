<?php
/**
 * Template Name: گالری تصاویر
 *
 * First 60 photos are server-rendered; search, «captions only» and «show more» use the REST endpoint.
 */
get_header();
$all = tg_gallery_index();
?>
<div class="view">
	<div class="view-head">
		<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span>گالری</span></div>
		<h1 class="view-title">گالری تصاویر</h1>
		<p class="view-desc"><?php echo esc_html( tg_num( count( $all ) ) ); ?> عکس کمیاب از فوتبال ایران؛ روی هر عکس بزنید تا بزرگ‌نمایی شود</p>
	</div>
	<div class="gallery-tools">
		<label class="search-field"><?php echo tg_icon( 'search', 18 ); // phpcs:ignore ?><input type="search" id="galQ" placeholder="جستجو در توضیح عکس‌ها" autocomplete="off" aria-label="جستجو در توضیح عکس‌ها"></label>
		<button class="chip" id="galCap" aria-pressed="false">فقط عکس‌های دارای توضیح</button>
	</div>
	<div class="result-bar"><span id="galCount"><b><?php echo esc_html( tg_num( count( $all ) ) ); ?></b> عکس</span></div>
	<div class="photo-wall" id="galWall" data-lightbox-wall><?php foreach ( array_slice( $all, 0, 60 ) as $i => $ph ) { echo tg_photo_figure( $ph, $i ); } // phpcs:ignore ?></div>
	<div class="load-more" id="galMore"><?php if ( count( $all ) > 60 ) : ?><button class="btn btn-ghost" id="galLoad">نمایش بیشتر</button><?php endif; ?></div>
</div>
<?php
get_footer();
