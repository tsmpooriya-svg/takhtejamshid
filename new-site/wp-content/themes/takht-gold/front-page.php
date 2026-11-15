<?php
/**
 * Home — hero, seasons, legends, latest articles, photo wall, about teaser (static site's #home).
 */
get_header();
$stats   = tg_stats();
$seasons = tg_seasons();
$legends = array_slice( tg_legends(), 0, 6 );
$latest  = get_posts( array( 'numberposts' => 9 ) ); // 9 = one featured card (2x2) + 8, see ui21.css
$photos  = array_slice( array_values( array_filter( tg_gallery_index(), fn( $x ) => '' !== $x[1] ) ), 0, 18 );

// hero plates: photos from the cup seasons first, like the static site
$plates = array();
foreach ( $seasons as $s ) {
	if ( $s['thumb'] && count( $plates ) < 3 ) {
		$plates[] = $s['thumb'];
	}
}
foreach ( $latest as $p ) {
	$img = tg_image( $p );
	if ( $img && count( $plates ) < 3 && ! in_array( $img, $plates, true ) ) {
		$plates[] = $img;
	}
}
?>
<div id="home">
	<section class="hero" id="hero">
		<div class="hero-layers" aria-hidden="true">
			<svg class="hero-pitch" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice">
				<g fill="none" stroke="currentColor" stroke-width="2">
					<rect x="40" y="40" width="1120" height="620"/><line x1="600" y1="40" x2="600" y2="660"/><circle cx="600" cy="350" r="92"/>
					<rect x="40" y="180" width="160" height="340"/><rect x="40" y="250" width="60" height="200"/><path d="M200 288 A 92 92 0 0 1 200 412"/>
					<rect x="1000" y="180" width="160" height="340"/><rect x="1100" y="250" width="60" height="200"/><path d="M1000 288 A 92 92 0 0 0 1000 412"/>
					<path d="M40 56 A 16 16 0 0 0 56 40"/><path d="M1144 40 A 16 16 0 0 0 1160 56"/><path d="M1160 644 A 16 16 0 0 0 1144 660"/><path d="M56 660 A 16 16 0 0 0 40 644"/>
				</g>
				<g fill="currentColor" stroke="none"><circle cx="600" cy="350" r="3.5"/><circle cx="150" cy="350" r="3"/><circle cx="1050" cy="350" r="3"/></g>
			</svg>
		</div>
		<div class="hero-inner">
			<div class="hero-copy">
				<div class="eyebrow reveal">نخستین رسانهٔ تخصصی تاریخ ورزش ایران <span class="eyebrow-years">تأسیس ۱۳۹۲</span></div>
				<h1 class="hero-title"><span class="line reveal">جام</span><span class="line reveal gold">تخت جمشید</span></h1>
				<p class="hero-lead reveal">از جام تخت جمشید و تیم ملی تا والیبال، کشتی، بسکتبال و ورزش بانوان؛ گزارش‌ها، گفت‌وگوها و عکس‌های کمیاب تاریخ ورزش ایران</p>
				<div class="hero-cta reveal">
					<a class="btn btn-gold" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">کاوش در آرشیو <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
					<a class="btn btn-ghost" href="<?php echo esc_url( tg_url( 'gallery' ) ); ?>">گالری تصاویر</a>
				</div>
				<div class="hero-stats reveal">
					<div class="stat"><b data-count="<?php echo (int) $stats['articles']; ?>"><?php echo esc_html( tg_num( $stats['articles'] ) ); ?></b><span>مقاله و گزارش</span></div>
					<div class="stat"><b data-count="<?php echo (int) $stats['photos']; ?>"><?php echo esc_html( tg_num( $stats['photos'] ) ); ?></b><span>عکس تاریخی</span></div>
					<div class="stat"><b data-count="<?php echo (int) $stats['seasons']; ?>"><?php echo esc_html( tg_num( $stats['seasons'] ) ); ?></b><span>فصل لیگ</span></div>
					<div class="stat"><b data-count="<?php echo (int) $stats['captions']; ?>"><?php echo esc_html( tg_num( $stats['captions'] ) ); ?></b><span>توضیح عکس</span></div>
				</div>
			</div>
			<div class="hero-art reveal" aria-hidden="true">
				<div class="seal">
					<svg viewBox="0 0 120 120" width="118" height="118">
						<defs><path id="sealpath" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0"/></defs>
						<circle cx="60" cy="60" r="56" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="60" cy="60" r="47" fill="none" stroke="currentColor" stroke-width="0.8"/>
						<text font-size="9.5" letter-spacing="1.5"><textPath href="#sealpath" startOffset="0%">جام تخت جمشید · فوتبال ایران · ۱۳۵۲ ·</textPath></text>
						<path d="M48 44h24v6a12 12 0 0 1-24 0v-6Z" fill="none" stroke="currentColor" stroke-width="2"/>
						<path d="M48 46h-6v4a6 6 0 0 0 6 6M72 46h6v4a6 6 0 0 1-6 6M60 62v8M52 78h16l-2-6H54l-2 6Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
					</svg>
				</div>
				<?php foreach ( $plates as $i => $src ) : ?>
					<figure class="plate plate-<?php echo (int) $i + 1; ?>"><img src="<?php echo esc_url( $src ); ?>" alt="" fetchpriority="<?php echo 0 === $i ? 'high' : 'auto'; ?>"></figure>
				<?php endforeach; ?>
			</div>
		</div>
		<a class="scroll-cue" href="#seasons" aria-label="اسکرول به پایین"><span></span></a>
	</section>

	<?php $clubs = tg_clubs(); if ( count( $clubs ) > 5 ) : ?>
	<div class="lux-marquee" aria-label="باشگاه‌های آرشیو">
		<?php foreach ( array( false, true ) as $dup ) : ?>
		<div class="lux-marquee-track"<?php echo $dup ? ' aria-hidden="true"' : ''; ?>>
			<?php foreach ( $clubs as $c ) : ?><a href="<?php echo esc_url( $c[1] ); ?>"<?php echo $dup ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $c[0] ); ?></a><?php endforeach; ?>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<div class="divider-motif" aria-hidden="true"></div>

	<?php $topics = array_values( array_filter( tg_cat_tree(), fn( $c ) => 'archive' !== $c['slug'] ) ); if ( $topics ) : ?>
	<section class="section" id="topics">
		<div class="section-head reveal">
			<div><span class="kicker">فقط فوتبال نیست</span><h2 class="section-title">همهٔ دسته‌های آرشیو</h2></div>
			<p class="section-sub">از جام تخت جمشید و تیم ملی تا والیبال، کشتی، بسکتبال و ورزش بانوان.</p>
		</div>
		<div class="topics-grid">
			<?php foreach ( $topics as $c ) : ?>
				<div class="topic reveal">
					<a class="topic-main" href="<?php echo esc_url( $c['link'] ); ?>"><b><?php echo esc_html( $c['name'] ); ?></b><span><?php echo esc_html( tg_num( $c['total'] ) ); ?> مقاله</span></a>
					<?php if ( $c['kids'] ) : ?>
						<div class="topic-subs"><?php foreach ( $c['kids'] as $kid ) : ?><a href="<?php echo esc_url( $kid['link'] ); ?>"><?php echo esc_html( $kid['name'] ); ?></a><?php endforeach; ?></div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $seasons ) : ?>
	<section class="section" id="seasons">
		<div class="section-head reveal">
			<div><span class="kicker">۱۳۵۲ تا ۱۳۵۷</span><h2 class="section-title">فصل‌های مسابقات</h2></div>
			<p class="section-sub">شش فصل از لیگ سراسری فوتبال ایران؛ از امجدیه تا آزادی.</p>
		</div>
		<div class="seasons-grid"><?php get_template_part( 'template-parts/seasons' ); ?></div>
	</section>
	<?php endif; ?>

	<?php if ( $legends ) : ?>
	<section class="section section-alt" id="legends">
		<div class="section-head reveal">
			<div><span class="kicker">چهره‌های ماندگار</span><h2 class="section-title">افسانه‌ها</h2></div>
			<a class="link-more" href="<?php echo esc_url( tg_url( 'legends' ) ); ?>">همهٔ چهره‌ها <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="legends-row"><?php foreach ( $legends as $l ) { echo tg_legend_card( $l ); } // phpcs:ignore ?></div>
	</section>
	<?php endif; ?>

	<section class="section" id="archive-preview">
		<div class="section-head reveal">
			<div><span class="kicker">مقاله‌ها و گزارش‌ها</span><h2 class="section-title">تازه‌های آرشیو</h2></div>
			<a class="link-more" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">ورود به آرشیو کامل <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="cards-grid cards-featured"><?php foreach ( $latest as $p ) { echo tg_card( $p ); } // phpcs:ignore ?></div>
	</section>

	<?php
	// two sections from the ui21 layer; they need its CSS, so they go when the layer goes
	if ( wp_style_is( 'tg-ui21', 'enqueued' ) ) {
		get_template_part( 'template-parts/timeline' );
		get_template_part( 'template-parts/orbit' );
	}
	?>

	<?php if ( $photos ) : ?>
	<section class="section section-alt" id="gallery-preview">
		<div class="section-head reveal">
			<div><span class="kicker">عکس‌های تاریخی</span><h2 class="section-title">دیوار عکس</h2></div>
			<a class="link-more" href="<?php echo esc_url( tg_url( 'gallery' ) ); ?>">گالری کامل <?php echo esc_html( tg_num( $stats['photos'] ) ); ?> عکس <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="photo-wall" id="homeWall" data-lightbox-wall><?php foreach ( $photos as $i => $ph ) { echo tg_photo_figure( $ph, $i ); } // phpcs:ignore ?></div>
	</section>
	<?php endif; ?>

	<section class="section about-teaser" id="about-teaser">
		<div class="about-grid">
			<div class="about-copy reveal">
				<span class="kicker">دربارهٔ جام</span>
				<h2 class="section-title">نامی از تخت جمشید، میدانی از خاطره</h2>
				<p>جام تخت جمشید نام لیگ برتر فوتبال ایران در سال‌های ۱۳۵۲ تا ۱۳۵۷ بود؛ دورانی که باشگاه‌های تاج، پرسپولیس، شاهین، عقاب، ملوان، پاس و آرارات و ستارگانی چون حسن روشن، غفور جهانی، علی پروین و پرویز دهداری، فصل‌های ماندگار فوتبال ایران را رقم زدند.</p>
				<a class="btn btn-ghost" href="<?php echo esc_url( tg_url( 'about' ) ); ?>">روایت کامل جام <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
			</div>
			<div class="about-badge reveal">
				<div class="era-card">
					<div class="era-node"><div class="era-text"><b>۱۳۵۲</b><small>آغاز جام</small></div></div>
					<div class="era-line" aria-hidden="true"><span class="era-cup"><?php echo tg_icon( 'cup', 22 ); // phpcs:ignore ?></span></div>
					<div class="era-node"><div class="era-text"><b>۱۳۵۷</b><small>پایان جام</small></div></div>
					<div class="era-cap">شش فصل · لیگ سراسری ایران</div>
				</div>
			</div>
		</div>
	</section>
</div>
<?php
get_footer();
