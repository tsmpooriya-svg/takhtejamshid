<?php
/**
 * Template Name: افسانه‌ها
 */
get_header();
$people = get_term_by( 'slug', 'people', 'category' );
?>
<div class="view">
	<div class="view-head">
		<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span>افسانه‌ها</span></div>
		<h1 class="view-title">افسانه‌ها و چهره‌ها</h1>
		<p class="view-desc">بازیکنان، مربیان و ستارگانی که تاریخ فوتبال ایران را ساختند. روی هر چهره بزنید تا روایتش را بخوانید</p>
	</div>
	<div class="legends-row" style="grid-template-columns:repeat(5,1fr)"><?php foreach ( tg_legends() as $l ) { echo tg_legend_card( $l ); } // phpcs:ignore ?></div>
	<?php if ( $people ) : ?>
		<div class="section-head" style="margin-top:56px"><div><span class="kicker">همهٔ چهره‌ها</span><h2 class="section-title"><?php echo esc_html( $people->name ); ?></h2></div>
			<a class="link-more" href="<?php echo esc_url( get_category_link( $people ) ); ?>">فهرست کامل <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a></div>
		<div class="cards-grid"><?php foreach ( get_posts( array( 'category' => $people->term_id, 'numberposts' => 8, 'meta_key' => '_takht_hits', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ) as $p ) { echo tg_card( $p ); } // phpcs:ignore ?></div>
	<?php endif; ?>
</div>
<?php
get_footer();
