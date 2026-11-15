<?php
/** «سال به سال»: year selector + the most-read report of each cup season (ui21 layer, adapted from 21st.dev "Interactive Timeline"). */
$tg_years = tg_timeline();
if ( count( $tg_years ) < 2 ) {
	return;
}
$tg_on = (int) floor( ( count( $tg_years ) - 1 ) / 2 );
?>
<section class="section" id="years">
	<div class="section-head reveal">
		<div><span class="kicker">مرور جام</span><h2 class="section-title">سال به سال</h2></div>
		<p class="section-sub">پربازدیدترین گزارش هر فصل جام تخت جمشید.</p>
	</div>
	<div class="tl reveal" data-tl>
		<div class="tl-rail">
			<div class="tl-years" role="tablist" aria-label="فصل‌ها" aria-orientation="vertical">
				<?php foreach ( $tg_years as $i => $y ) : ?>
					<button type="button" role="tab" id="tl-tab-<?php echo (int) $y['year']; ?>" aria-controls="tl-panel-<?php echo (int) $y['year']; ?>" aria-selected="<?php echo $i === $tg_on ? 'true' : 'false'; ?>" tabindex="<?php echo $i === $tg_on ? '0' : '-1'; ?>"><?php echo esc_html( tg_fa( $y['year'] ) ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="tl-stage">
			<?php foreach ( $tg_years as $i => $y ) : $p = get_post( $y['id'] ); ?>
				<article class="tl-panel<?php echo $i === $tg_on ? ' on' : ''; ?>" role="tabpanel" id="tl-panel-<?php echo (int) $y['year']; ?>" aria-labelledby="tl-tab-<?php echo (int) $y['year']; ?>">
					<div class="tl-copy">
						<span class="tl-badge">فصل <?php echo esc_html( tg_fa( $y['year'] ) ); ?> · <?php echo esc_html( tg_num( $y['count'] ) ); ?> گزارش</span>
						<b class="tl-year" aria-hidden="true"><?php echo esc_html( tg_fa( $y['year'] ) ); ?></b>
						<h3 class="tl-title"><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></h3>
						<p class="tl-text"><?php echo esc_html( tg_excerpt( $p, 34 ) ); ?></p>
						<a class="link-more" href="<?php echo esc_url( $y['link'] ); ?>">همهٔ گزارش‌های فصل <?php echo esc_html( tg_fa( $y['year'] ) ); ?> <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
					</div>
					<a class="tl-photo" href="<?php echo esc_url( get_permalink( $p ) ); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url( $y['img'] ); ?>" alt="" loading="lazy" decoding="async"></a>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
