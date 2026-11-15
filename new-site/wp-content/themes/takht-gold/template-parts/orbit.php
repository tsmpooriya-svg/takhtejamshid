<?php
/** Rare photos circling a title, spread by scrolling (ui21 layer, adapted from 21st.dev "Cinematic Orbit Hero"). */
$tg_orbit = tg_orbit_photos();
if ( count( $tg_orbit ) < 8 ) {
	return;
}
?>
<section class="orbit" id="orbit" data-orbit aria-label="عکس‌های کمیاب">
	<div class="orbit-stage">
		<div class="orbit-glow" aria-hidden="true"></div>
		<div class="orbit-copy">
			<h2 class="section-title">عکس‌های کمیاب</h2>
			<p class="section-sub"><?php echo esc_html( tg_num( tg_stats()['photos'] ) ); ?> عکس تاریخی در این آرشیو؛ هر عکس به گزارش خودش می‌رسد.</p>
		</div>
		<div class="orbit-cards">
			<?php foreach ( $tg_orbit as $ph ) : ?>
				<a class="orbit-card" href="<?php echo esc_url( get_permalink( $ph[2] ) ); ?>" aria-label="<?php echo esc_attr( $ph[1] ?: get_the_title( $ph[2] ) ); ?>"><img src="<?php echo esc_url( $ph[0] ); ?>" alt="" loading="lazy" decoding="async" draggable="false"></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
