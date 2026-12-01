<?php
/**
 * Article (static site's renderArticle): centred head, hero photo, body, prev/next, related.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$hero  = tg_image();
	$count = tg_image_count();
	list( $mname, , $mclass ) = tg_main_cat();
	$cats  = get_the_category();
	$body  = apply_filters( 'the_content', get_the_content() );
	// The lead photo is shown once as the hero; drop it from the top of the body if it is repeated there (any wrapper).
	if ( $hero ) {
		$body = tg_drop_lead_dupe( $body, $hero );
	}
	// data tables (class tg-table) get a framed box that scrolls sideways on phones (2026-11-23)
	// a table of 3+ columns is wider than a phone: a small hint under it says it slides sideways (shown on phones only)
	$body = preg_replace_callback(
		'/<table\b[^>]*\btg-table\b.*?<\/table>/is',
		function ( $m ) {
			$wide = preg_match( '/<tr\b[^>]*>(.*?)<\/tr>/is', $m[0], $tr ) && preg_match_all( '/<t[hd]\b/i', $tr[1] ) >= 3;
			return '<div class="tg-table-wrap">' . $m[0] . '</div>' . ( $wide ? '<p class="tbl-swipe" aria-hidden="true">جدول را به چپ بکشید تا همهٔ ستون‌ها دیده شود</p>' : '' );
		},
		$body
	);
	if ( function_exists( 'tg_lost_photos' ) ) {
		$body = tg_lost_photos( $body );
	}
	$trail    = function_exists( 'tg_trail_html' ) ? tg_trail_html() : '';
	$rel_args = array( 'numberposts' => 4, 'post__not_in' => array( get_the_ID() ), 'orderby' => 'rand' );
	$tags     = wp_get_post_tags( get_the_ID(), array( 'fields' => 'ids' ) );
	if ( $tags ) {
		$rel_args['tag__in'] = $tags;
	} elseif ( $cats ) {
		$rel_args['category__in'] = array( $cats[0]->term_id );
	}
	$related = get_posts( $rel_args );
	$prev    = get_previous_post();
	$next    = get_next_post();
	?>
	<div class="view">
		<article class="article">
			<div class="article-head">
				<div class="breadcrumb" style="justify-content:center">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span>
					<a href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">آرشیو</a>
					<?php if ( $cats ) : ?><span class="sep">/</span><a href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a><?php endif; ?>
				</div>
				<h1 class="article-title"><?php the_title(); ?></h1>
				<div class="article-meta">
					<span><?php echo tg_icon( 'calendar' ); // phpcs:ignore ?> <?php echo esc_html( tg_date() ); ?></span>
					<span><?php echo tg_icon( 'eye' ); // phpcs:ignore ?> <?php echo esc_html( tg_num( tg_views() ) ); ?> بازدید</span>
					<?php if ( $count ) : ?><span><?php echo tg_icon( 'image' ); // phpcs:ignore ?> <?php echo esc_html( tg_num( $count ) ); ?> عکس</span><?php endif; ?>
					<span class="tag <?php echo esc_attr( $mclass ); ?>"><?php echo esc_html( $mname ); ?></span>
					<?php echo function_exists( 'tg_acc_save_button' ) ? tg_acc_save_button( 'p', get_the_ID() ) : ''; // phpcs:ignore ?>
				</div>
				<?php
				$ptags = get_the_tags();
				if ( $ptags ) :
					?>
					<div class="article-tags"><?php foreach ( $ptags as $t ) : ?><a class="tag" href="<?php echo esc_url( get_tag_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a><?php endforeach; ?></div>
				<?php endif; ?>
			</div>
			<?php if ( $hero ) : ?>
				<figure class="article-hero" data-hero><img src="<?php echo esc_url( $hero ); ?>" alt="<?php the_title_attribute(); ?>" fetchpriority="high"></figure>
			<?php endif; ?>
			<div class="article-body" id="artBody"><?php echo $body ?: '<p>متنی موجود نیست.</p>'; // phpcs:ignore ?></div>
			<?php echo function_exists( 'tg_video_article_card' ) ? tg_video_article_card( get_the_ID() ) : ''; // phpcs:ignore ?>
			<div class="article-foot">
				<?php
				// 2026-12-01 (owner): the comments come right after the article, then share / reading path / related
				echo function_exists( 'tg_acc_comments' ) ? tg_acc_comments( get_the_ID() ) : ''; // phpcs:ignore
				if ( function_exists( 'tg_reader_actions' ) ) {
					echo tg_reader_actions(); // phpcs:ignore
				}
				// The reading path (previous / next inside the article's own category) replaces the site-wide previous / next.
				if ( $trail ) :
					echo $trail; // phpcs:ignore
				else :
					?>
				<div class="article-nav">
					<?php if ( $prev ) : ?><a href="<?php echo esc_url( get_permalink( $prev ) ); ?>" class="prev"><small>→ مقالهٔ پیشین</small><b><?php echo esc_html( get_the_title( $prev ) ); ?></b></a><?php else : ?><span></span><?php endif; ?>
					<?php if ( $next ) : ?><a href="<?php echo esc_url( get_permalink( $next ) ); ?>" class="next"><small>مقالهٔ بعدی ←</small><b><?php echo esc_html( get_the_title( $next ) ); ?></b></a><?php else : ?><span></span><?php endif; ?>
				</div>
				<?php endif; ?>
				<?php if ( $related ) : ?>
					<h3 class="related-title">مرتبط</h3>
					<div class="cards-grid"><?php foreach ( $related as $r ) { echo tg_card( $r ); } // phpcs:ignore ?></div>
				<?php endif; ?>
			</div>
		</article>
	</div>
	<?php
endwhile;
get_footer();
