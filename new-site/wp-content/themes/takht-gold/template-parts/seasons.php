<?php
/** Season cards (static site's seasonHTML). */
foreach ( tg_seasons() as $s ) : ?>
	<a class="season-card reveal" href="<?php echo esc_url( $s['link'] ); ?>">
		<?php if ( $s['thumb'] ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $s['thumb'], 480 ) : $s['thumb'] ); ?>" alt="فصل <?php echo esc_attr( tg_fa( $s['year'] ) ); ?>" loading="lazy" decoding="async"><?php endif; ?>
		<span class="corner">فصل</span>
		<span class="season-body"><span class="season-year"><?php echo esc_html( tg_fa( $s['year'] ) ); ?></span><span class="season-label">جام تخت جمشید</span><span class="season-count"><?php echo esc_html( tg_num( $s['count'] ) ); ?> گزارش</span></span>
	</a>
<?php endforeach;
