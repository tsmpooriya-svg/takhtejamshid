<?php
/** Ordinary pages (e.g. «درباره»): view head + page content in the article body style. */
get_header();
while ( have_posts() ) :
	the_post();
	$stats = tg_stats();
	?>
	<div class="view">
		<div class="view-head">
			<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span><?php the_title(); ?></span></div>
			<h1 class="view-title"><?php the_title(); ?></h1>
		</div>
		<div class="article page-body">
			<div class="article-body"><?php the_content(); ?></div>
			<?php if ( 'about' === get_post_field( 'post_name' ) ) : ?>
				<div class="hero-stats" style="margin-top:36px">
					<div class="stat"><b><?php echo esc_html( tg_num( $stats['articles'] ) ); ?></b><span>مقاله</span></div>
					<div class="stat"><b><?php echo esc_html( tg_num( $stats['photos'] ) ); ?></b><span>عکس</span></div>
					<div class="stat"><b><?php echo esc_html( tg_num( $stats['seasons'] ) ); ?></b><span>فصل</span></div>
					<div class="stat"><b><?php echo esc_html( tg_num( $stats['captions'] ) ); ?></b><span>توضیح عکس</span></div>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
