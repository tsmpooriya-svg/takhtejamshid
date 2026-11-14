<?php
/**
 * Edition bar, masthead with "ears", sticky navigation and (front/search) the search strip.
 */
$takht_total  = (int) wp_count_posts()->publish;
$takht_photos = takht_photo_count();
$takht_tag    = is_front_page() ? 'h1' : 'p';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1e1915">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main">رفتن به محتوا</a>
<?php if ( is_singular( 'post' ) ) : ?><div class="progress" aria-hidden="true"></div><?php endif; ?>

<div class="edition">
	<div class="wrap">
		<span class="no">شماره <?php echo esc_html( takht_num( $takht_total ) ); ?></span>
		<?php
		// Headline ticker (pattern from 21st.dev "Marquee"): the second track is a decorative copy for the seamless loop.
		$takht_ticker = get_posts( array( 'numberposts' => 8 ) );
		if ( $takht_ticker ) :
			?>
			<div class="ticker" role="marquee" aria-label="تازه‌ترین مطالب">
				<?php foreach ( array( false, true ) as $takht_copy ) : ?>
					<div class="ticker-track"<?php echo $takht_copy ? ' aria-hidden="true"' : ''; ?>>
						<?php foreach ( $takht_ticker as $takht_p ) : ?>
							<a href="<?php echo esc_url( get_permalink( $takht_p ) ); ?>"<?php echo $takht_copy ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( get_the_title( $takht_p ) ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<span class="mid">آرشیو فوتبال و ورزش ایران · از جام تخت جمشید تا امروز</span>
		<?php endif; ?>
		<span><?php echo esc_html( takht_date( time() ) ); ?></span>
	</div>
</div>

<header class="site-header wrap">
	<div class="mast">
		<div class="ear rise d1"><b><?php echo esc_html( takht_num( $takht_total ) ); ?></b>مقاله از تاریخ ورزش ایران</div>
		<<?php echo $takht_tag; // phpcs:ignore ?> class="site-title-wrap"><a class="site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></<?php echo $takht_tag; // phpcs:ignore ?>>
		<div class="ear l rise d2"><b><?php echo esc_html( takht_num( $takht_photos ) ); ?></b>عکس آرشیوی، از زمین خاکی تا جام جهانی</div>
	</div>
	<?php if ( get_bloginfo( 'description' ) ) : ?>
		<p class="tagline rise d2"><?php bloginfo( 'description' ); ?></p>
	<?php endif; ?>
	<hr class="masthead-rule">
</header>

<nav class="mainnav" aria-label="منوی اصلی">
	<div class="wrap">
		<a class="mini" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-hidden="true" tabindex="-1"><?php bloginfo( 'name' ); ?></a>
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'depth'          => 1,
				'fallback_cb'    => 'takht_menu_fallback',
			)
		);
		?>
		<a class="navsearch" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" aria-label="جست‌وجو">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.5-4.5"/></svg>
		</a>
	</div>
</nav>

<main id="main" class="wrap">
<?php if ( is_front_page() || is_search() ) : ?>
	<div class="searchstrip rise d3">
		<p class="lbl">دنبال کدام <em>بازیکن</em>، کدام <em>بازی</em> هستید؟</p>
		<?php get_search_form(); ?>
		<?php
		$takht_chips = get_tags( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 8 ) );
		if ( $takht_chips ) :
			?>
			<div class="chips">
				<?php foreach ( $takht_chips as $t ) : ?>
					<a class="chip" href="<?php echo esc_url( get_tag_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>
