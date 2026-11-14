<?php
/**
 * Article: oversized headline, ink-printed hero, reading column and a match-ticket facts box.
 */
get_header();

while ( have_posts() ) :
	the_post();
	$cats    = get_the_category();
	$rows    = takht_infobox_rows();
	$rel     = takht_related( null, 5 );
	$hero    = takht_image_url( null, 'takht-lead' );
	$content = apply_filters( 'the_content', get_the_content() );
	// Avoid showing the hero twice when it is also the first image of the body.
	if ( $hero ) {
		$content = preg_replace( '/^\s*(<p>\s*)?<img[^>]+src=["\']' . preg_quote( $hero, '/' ) . '["\'][^>]*>(\s*<\/p>)?/i', '', $content, 1 );
	}
	?>
	<nav class="crumb" aria-label="مسیر">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a>
		<?php if ( $cats ) : ?> / <a href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a><?php endif; ?>
	</nav>

	<header class="art-head">
		<div class="rise d1"><span class="kick"><?php echo esc_html( $cats ? $cats[0]->name : 'آرشیو' ); ?></span></div>
		<h1 class="rise d2"><?php the_title(); ?></h1>
		<div class="byline rise d3">
			<span><?php echo esc_html( takht_date() ); ?></span>
			<span><?php echo esc_html( takht_fa( takht_reading_minutes() ) ); ?> دقیقه مطالعه</span>
			<?php if ( takht_views() ) : ?><span><?php echo esc_html( takht_num( takht_views() ) ); ?> بازدید</span><?php endif; ?>
		</div>
		<?php
		$tags = get_the_tags();
		if ( $tags ) :
			?>
			<div class="tags">
				<?php foreach ( $tags as $t ) : ?>
					<a class="tag" href="<?php echo esc_url( get_tag_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</header>

	<?php if ( $hero ) : ?>
		<figure class="art-hero rise d4"><span class="ink"><img src="<?php echo esc_url( $hero ); ?>" alt="<?php the_title_attribute(); ?>" fetchpriority="high"></span></figure>
	<?php endif; ?>

	<div class="article-grid">
		<article <?php post_class( 'article' ); ?>>
			<div class="entry">
				<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- filtered post content ?>
				<span class="endmark" aria-hidden="true"></span>
			</div>
			<div class="sharebar">
				<span>این مطلب را برای دوستانتان بفرستید:</span>
				<a href="<?php echo esc_url( 'https://t.me/share/url?url=' . rawurlencode( get_permalink() ) . '&text=' . rawurlencode( get_the_title() ) ); ?>" target="_blank" rel="noopener noreferrer">تلگرام</a>
				<a href="<?php echo esc_url( 'https://wa.me/?text=' . rawurlencode( get_the_title() . ' ' . get_permalink() ) ); ?>" target="_blank" rel="noopener noreferrer">واتس‌اپ</a>
				<button type="button" data-copy-link>کپی پیوند</button>
			</div>
			<nav class="postnav" aria-label="مطالب قبلی و بعدی">
				<span class="prev"><?php previous_post_link( '<small>مطلب قبلی</small>%link', '%title' ); ?></span>
				<span class="next"><?php next_post_link( '<small>مطلب بعدی</small>%link', '%title' ); ?></span>
			</nav>
		</article>

		<?php if ( $rows || $rel ) : ?>
		<aside class="ticket reveal" aria-label="جعبه اطلاعات">
			<div class="ticket-top"><span>جام تخت جمشید</span><b>آرشیو</b></div>
			<?php if ( $rows ) : ?>
				<?php echo takht_thumb( null, 'takht-card', false ); // phpcs:ignore ?>
				<h2><?php the_title(); ?></h2>
				<dl>
					<?php foreach ( $rows as $r ) : ?>
						<dt><?php echo esc_html( $r[0] ); ?></dt><dd><?php echo esc_html( takht_fa( $r[1] ) ); ?></dd>
					<?php endforeach; ?>
				</dl>
				<div class="perf" aria-hidden="true"></div>
			<?php endif; ?>
			<?php if ( $rel ) : ?>
				<div class="related">
					<h3>مطالب مرتبط</h3>
					<?php foreach ( $rel as $p ) : ?>
						<a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><span class="hl"><?php echo esc_html( get_the_title( $p ) ); ?></span></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</aside>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
