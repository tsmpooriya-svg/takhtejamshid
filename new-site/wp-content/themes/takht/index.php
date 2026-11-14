<?php
/**
 * Lists: category, tag, date archives, search results and the blog index.
 */
get_header();

if ( is_search() ) {
	$title = 'نتیجه جست‌وجو برای «' . get_search_query() . '»';
} elseif ( is_archive() ) {
	$title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$title = 'همه مطالب';
}
global $wp_query;
?>
<header class="pagehead">
	<div>
		<p><?php echo is_search() ? 'جست‌وجو' : 'آرشیو'; ?></p>
		<h1 class="rise d1"><?php echo esc_html( $title ); ?></h1>
	</div>
	<div class="rise d2" style="text-align:left"><span class="count"><?php echo esc_html( takht_num( $wp_query->found_posts ) ); ?></span><p>مطلب</p></div>
</header>

<div class="list">
	<div>
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				$thumb = takht_thumb();
				?>
				<article <?php post_class( 'row' . ( $thumb ? '' : ' noimg' ) ); ?>>
					<?php echo $thumb; // phpcs:ignore ?>
					<div>
						<span class="meta"><?php echo esc_html( takht_date() ); ?></span>
						<h2><a href="<?php the_permalink(); ?>"><span class="hl"><?php the_title(); ?></span></a></h2>
						<p><?php echo esc_html( takht_excerpt( null, 30 ) ); ?></p>
					</div>
				</article>
			<?php endwhile; ?>
			<?php takht_pagination(); ?>
		<?php else : ?>
			<p style="padding:24px 0">مطلبی پیدا نشد. واژه دیگری را امتحان کنید.</p>
			<?php get_search_form(); ?>
		<?php endif; ?>
	</div>

	<aside>
		<?php if ( ! is_search() ) : ?>
			<div class="box"><h2>جست‌وجو</h2><?php get_search_form(); ?></div>
		<?php endif; ?>
		<?php $pop = takht_popular( 6 ); if ( $pop ) : ?>
			<div class="box"><h2>پربازدیدترین</h2><ol>
				<?php foreach ( $pop as $p ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></li>
				<?php endforeach; ?>
			</ol></div>
		<?php endif; ?>
		<div class="box"><h2>دسته‌ها</h2><ol>
			<?php
			foreach ( get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 10 ) ) as $c ) {
				printf( '<li><a href="%s">%s</a></li>', esc_url( get_category_link( $c ) ), esc_html( $c->name ) );
			}
			?>
		</ol></div>
	</aside>
</div>
<?php
get_footer();
