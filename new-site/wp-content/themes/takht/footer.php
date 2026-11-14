</main>
<button type="button" class="totop" aria-label="بازگشت به بالای صفحه">↑</button>
<footer class="site-footer">
	<div class="wrap cols3">
		<div>
			<h2><?php bloginfo( 'name' ); ?></h2>
			<p><?php echo esc_html( get_bloginfo( 'description' ) ); ?>. <?php echo esc_html( takht_num( wp_count_posts()->publish ) ); ?> مقاله و <?php echo esc_html( takht_num( takht_photo_count() ) ); ?> عکس آرشیوی از بازیکنان، تیم‌ها و مسابقه‌هایی که تاریخ ورزش ایران را ساختند.</p>
			<?php get_search_form(); ?>
		</div>
		<div>
			<h2>فصل‌ها</h2>
			<ul>
				<?php foreach ( takht_seasons() as $takht_s ) : ?>
					<li><a href="<?php echo esc_url( $takht_s['link'] ); ?>">جام تخت جمشید <?php echo esc_html( $takht_s['year'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div>
			<h2>آرشیو</h2>
			<ul>
				<?php
				foreach ( get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 6, 'exclude' => wp_list_pluck( takht_seasons(), 'id' ) ) ) as $takht_c ) {
					printf( '<li><a href="%s">%s</a></li>', esc_url( get_category_link( $takht_c ) ), esc_html( $takht_c->name ) );
				}
				?>
			</ul>
		</div>
	</div>
	<div class="big" aria-hidden="true"><?php bloginfo( 'name' ); ?></div>
	<div class="wrap">
		<span><?php bloginfo( 'name' ); ?> · آرشیو فوتبال و ورزش ایران</span>
		<?php
		if ( has_nav_menu( 'footer' ) ) {
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => 'nav',
					'depth'          => 1,
				)
			);
		}
		?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
