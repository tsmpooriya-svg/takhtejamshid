<?php
/**
 * Template Name: فصل‌ها
 */
get_header();
$top = get_term_by( 'slug', 'top-scorers', 'category' );
$scorers = $top ? get_posts( array( 'category' => $top->term_id, 'numberposts' => 24, 'orderby' => 'date', 'order' => 'ASC' ) ) : array();
?>
<div class="view">
	<div class="view-head">
		<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span>فصل‌ها</span></div>
		<h1 class="view-title">فصل‌های جام تخت جمشید</h1>
		<p class="view-desc">شش فصل لیگ سراسری فوتبال ایران، از ۱۳۵۲ تا ۱۳۵۷. هر فصل شامل گزارش بازی‌ها و جدول آقای گل‌هاست</p>
	</div>
	<div class="seasons-grid" style="grid-template-columns:repeat(3,1fr)"><?php get_template_part( 'template-parts/seasons' ); ?></div>
	<?php if ( $scorers ) : ?>
		<div class="section-head" style="margin-top:56px"><div><span class="kicker">گلزنان برتر</span><h2 class="section-title">آقای گل‌های هر فصل</h2></div>
			<a class="link-more" href="<?php echo esc_url( get_category_link( $top ) ); ?>">همهٔ آقای گل‌ها <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a></div>
		<div class="cards-grid"><?php foreach ( $scorers as $p ) { echo tg_card( $p ); } // phpcs:ignore ?></div>
	<?php endif; ?>
</div>
<?php
get_footer();
