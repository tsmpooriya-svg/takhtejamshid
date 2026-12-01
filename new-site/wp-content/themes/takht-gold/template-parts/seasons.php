<?php
/** Season cards (static site's seasonHTML). */
foreach ( tg_seasons() as $s ) : ?>
	<a class="season-card reveal<?php echo empty( $s['own'] ) ? '' : ' has-own'; ?>" href="<?php echo esc_url( $s['link'] ); ?>"<?php echo empty( $s['own'] ) ? '' : ' style="--sc-x:' . esc_attr( $s['own'][1] ) . ';--sc-xh:' . esc_attr( $s['own'][2] ) . '"'; ?>>
		<?php if ( $s['thumb'] ) : ?><img <?php echo function_exists( 'tg_img_attrs' ) ? tg_img_attrs( $s['thumb'], '(max-width:700px) 60vw, 520px', array( 480, 800 ) ) : 'src="' . esc_url( $s['thumb'] ) . '"'; // phpcs:ignore ?> alt="فصل <?php echo esc_attr( tg_fa( $s['year'] ) ); ?>" loading="lazy" decoding="async"><?php endif; ?>
		<span class="corner">فصل</span>
		<span class="season-body"><span class="season-year"><?php echo esc_html( tg_fa( $s['year'] ) ); ?></span><span class="season-label">جام تخت جمشید</span><span class="season-count"><?php echo esc_html( tg_num( $s['count'] ) ); ?> گزارش</span></span>
	</a>
<?php endforeach;
