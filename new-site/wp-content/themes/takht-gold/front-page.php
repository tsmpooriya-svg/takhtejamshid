<?php
/**
 * Home — hero, newest-article spotlight + latest articles (moved up 2026-11-23, the employer: new articles first, the shop
 * has few items yet), shop band, seasons, categories, legends, video strip, photo wall, about teaser (static site's #home).
 */
get_header();
$stats   = tg_stats();
$seasons = tg_seasons();
$legends = array_slice( tg_legends(), 0, 6 );
$fresh   = tg_fresh_post(); // the newest article, shown big right under the hero
$sc_n    = function_exists( 'tg_showcase_opts' ) ? tg_showcase_opts()['count'] : 9; // 5 | 9 | 13, set in the showcase
$latest  = array_slice( array_values( array_filter( tg_home_latest( $sc_n + 1 ), fn( $p ) => ! $fresh || $p->ID !== $fresh->ID ) ), 0, $sc_n ); // 9 = one featured card (2x2) + 8, see ui21.css; order set in «پنل ← ویترین صفحهٔ اول»
$fresh_new = $fresh && ( time() - get_post_timestamp( $fresh ) ) < 30 * DAY_IN_SECONDS; // «تازه» ribbon and badge only for a really new one
// shop band right under the hero (inc/shop.php; on/off and count in «پنل ← فروشگاه ← تنظیمات»)
$shop_s     = function_exists( 'tg_shop_settings' ) ? tg_shop_settings() : null;
$shop_all   = $shop_s ? tg_shop_items() : array();
$shop_avail = array_values( array_filter( $shop_all, fn( $i ) => ! $i['sold'] ) );
$shop_items = $shop_s ? array_slice( array_values( array_filter( $shop_avail, fn( $i ) => $i['home'] ) ), 0, $shop_s['home_count'] ) : array();
$shop_on    = $shop_s && $shop_s['enabled'] && $shop_s['home_show'] && $shop_items;
$photos  = array_slice( array_values( array_filter( tg_gallery_index(), fn( $x ) => '' !== $x[1] ) ), 0, 18 );

// hero plates: the big one is the first cup-season team photo; the two small ones are match / stadium scenes
// (owner, 2026-11-19: three team photos looked repetitive). Each is used only if the file exists on the host.
$plates = array();
foreach ( $seasons as $s ) {
	if ( $s['thumb'] ) {
		$plates[] = $s['thumb'];
		break;
	}
}
foreach ( array( '/images/1000451.jpg', '/images/100008133.jpg' ) as $scene ) { // goal by Hassan Roshan v Pas, 1354 · Azadi stadium at night
	if ( count( $plates ) < 3 && tg_local_exists( $scene ) ) {
		$plates[] = $scene;
	}
}
foreach ( $seasons as $s ) {
	if ( $s['thumb'] && count( $plates ) < 3 && ! in_array( $s['thumb'], $plates, true ) ) {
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
				<?php if ( $fresh_new ) : ?>
				<a class="shop-ribbon fresh-ribbon reveal" href="<?php echo esc_url( get_permalink( $fresh ) ); ?>"><em>تازه</em><span class="sr-long">مطلب تازه: <?php echo esc_html( get_the_title( $fresh ) ); ?></span><span class="sr-short"><?php echo esc_html( wp_trim_words( get_the_title( $fresh ), 5, '…' ) ); ?></span><?php echo tg_icon( 'arrow', 16 ); // phpcs:ignore ?></a>
				<?php elseif ( $shop_s && $shop_s['enabled'] && $shop_s['hero_badge'] && $shop_avail ) : ?>
				<a class="shop-ribbon reveal" href="<?php echo esc_url( tg_shop_url() ); ?>"><em>تازه</em><span class="sr-long">فروشگاه جام تخت جمشید: <?php echo esc_html( tg_num( count( $shop_avail ) ) ); ?> نشریه و کتاب ورزشی کمیاب</span><span class="sr-short">فروشگاه · <?php echo esc_html( tg_num( count( $shop_avail ) ) ); ?> آیتم کمیاب</span><?php echo tg_icon( 'arrow', 16 ); // phpcs:ignore ?></a>
				<?php endif; ?>
				<div class="eyebrow reveal">نخستین رسانهٔ تخصصی تاریخ ورزش ایران <span class="eyebrow-years">تأسیس ۱۳۹۱</span></div>
				<h1 class="hero-title"><span class="line reveal">جام</span><span class="line reveal gold">تخت جمشید</span></h1>
				<p class="hero-lead reveal">از جام تخت جمشید و تیم ملی تا والیبال، کشتی، بسکتبال و ورزش بانوان؛ گزارش‌ها، گفت‌وگوها و عکس‌های کمیاب تاریخ ورزش ایران</p>
				<div class="hero-cta reveal">
					<a class="btn btn-gold" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">ورق‌زدن آرشیو <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
					<a class="btn btn-ghost" href="<?php echo esc_url( tg_url( 'gallery' ) ); ?>">گالری تصاویر</a>
					<?php if ( $shop_on ) : ?><a class="btn btn-shop" href="<?php echo esc_url( tg_shop_url() ); ?>"><?php echo tg_shop_bag( 18 ); // phpcs:ignore ?>فروشگاه</a><?php endif; ?>
				</div>
				<div class="hero-stats reveal">
					<div class="stat"><b data-count="<?php echo (int) $stats['articles']; ?>"><?php echo esc_html( tg_num( $stats['articles'] ) ); ?></b><span>مقاله و گزارش</span></div>
					<div class="stat"><b data-count="<?php echo (int) $stats['photos']; ?>"><?php echo esc_html( tg_num( $stats['photos'] ) ); ?></b><span>عکس تاریخی</span></div>
					<div class="stat"><b data-count="<?php echo (int) $stats['seasons']; ?>"><?php echo esc_html( tg_num( $stats['seasons'] ) ); ?></b><span>فصل لیگ</span></div>
					<div class="stat"><b data-count="<?php echo (int) $stats['captions']; ?>"><?php echo esc_html( tg_num( $stats['captions'] ) ); ?></b><span>توضیح عکس</span></div>
				</div>
			</div>
			<div class="hero-art reveal" aria-hidden="true">
				<div class="hero-cup">
					<span class="hero-cup-glow"></span>
					<img class="hero-cup-img" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/trophy-sm.webp' ); ?>" width="239" height="440" alt="" decoding="async">
					<span class="hero-cup-floor"></span>
				</div>
				<?php foreach ( $plates as $i => $src ) : ?>
					<figure class="plate plate-<?php echo (int) $i + 1; ?>"><img <?php echo function_exists( 'tg_img_attrs' ) ? tg_img_attrs( $src, 0 === $i ? '(max-width:700px) 34vw, 340px' : '(max-width:700px) 28vw, 220px', array( 240, 480, 800 ) ) : 'src="' . esc_url( $src ) . '"'; // phpcs:ignore ?> alt="" fetchpriority="<?php echo 0 === $i ? 'high' : 'auto'; ?>"<?php echo 0 === $i ? '' : ' loading="lazy"'; ?> decoding="async"></figure>
				<?php endforeach; ?>
			</div>
		</div>
		<a class="scroll-cue" href="<?php echo $fresh ? '#fresh' : '#seasons'; ?>" aria-label="اسکرول به پایین"><span></span></a>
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

	<?php if ( $fresh ) :
		$f_img = tg_image( $fresh, 'large' );
		list( $f_cat, , $f_cls ) = tg_main_cat( $fresh );
		$f_ex  = tg_excerpt( $fresh, 46 );
		$f_n   = tg_image_count( $fresh );
		?>
	<section class="section fresh" id="fresh" aria-labelledby="freshTitle">
		<a class="fresh-card reveal" href="<?php echo esc_url( get_permalink( $fresh ) ); ?>">
			<div class="fresh-photo<?php echo $f_img ? '' : ' is-empty'; ?>">
				<?php if ( $f_img ) : ?><img <?php echo function_exists( 'tg_img_attrs' ) ? tg_img_attrs( $f_img, '(max-width:900px) 100vw, 640px', array( 480, 800, 1200 ) ) : 'src="' . esc_url( $f_img ) . '"'; // phpcs:ignore ?> alt="<?php echo esc_attr( get_the_title( $fresh ) ); ?>" decoding="async" fetchpriority="high"><?php else : ?><?php echo tg_icon( 'cup', 64 ); // phpcs:ignore ?><?php endif; ?>
				<?php if ( $fresh_new ) : ?><span class="fresh-badge"><i></i>تازه</span><?php endif; ?>
				<?php if ( $f_n > 1 ) : ?><span class="imgcount"><?php echo tg_icon( 'image' ); // phpcs:ignore ?> <?php echo esc_html( tg_num( $f_n ) ); ?></span><?php endif; ?>
			</div>
			<div class="fresh-copy">
				<span class="fresh-kicker">تازه‌ترین مطلب آرشیو<span class="fresh-when"><?php echo esc_html( tg_ago( $fresh ) ); ?></span></span>
				<span class="tag <?php echo esc_attr( $f_cls ); ?>"><?php echo esc_html( $f_cat ); ?></span>
				<h2 class="fresh-title" id="freshTitle"><?php echo esc_html( get_the_title( $fresh ) ); ?></h2>
				<?php if ( $f_ex ) : ?><p class="fresh-lead"><?php echo esc_html( $f_ex ); ?></p><?php endif; ?>
				<span class="fresh-go"><span class="btn btn-gold">خواندن مطلب <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></span><span class="fresh-meta"><?php echo esc_html( tg_date( $fresh ) ); ?></span></span>
			</div>
		</a>
	</section>
	<?php endif; ?>

	<?php echo function_exists( 'tg_today_section' ) ? tg_today_section() : ''; // phpcs:ignore -- «امروز در تاریخ ورزش ایران», inc/today.php ?>

	<section class="section" id="archive-preview">
		<div class="section-head reveal">
			<div><span class="kicker">مقاله‌ها و گزارش‌ها</span><h2 class="section-title">تازه‌های آرشیو</h2></div>
			<a class="link-more" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">ورود به آرشیو کامل <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="cards-grid cards-featured"><?php foreach ( $latest as $p ) { echo tg_card( $p ); } // phpcs:ignore ?></div>
	</section>

	<?php if ( $shop_on ) : $shop_f = tg_shop_featured( $shop_avail ); $shop_fan = array_slice( $shop_avail, 0, 3 ); ?>
	<section class="section shop-home" id="shop-preview" aria-labelledby="shopHomeTitle">
		<div class="shop-band reveal">
			<div class="shop-band-copy">
				<span class="shop-band-flag"><?php echo tg_shop_bag( 16 ); // phpcs:ignore ?> فروشگاه جام تخت جمشید</span>
				<h2 class="section-title" id="shopHomeTitle">نشریه‌ها و کتاب‌های ورزشی قدیمی</h2>
				<p>کیهان ورزشی، دنیای ورزش، تاج و کتاب‌های کمیاب ورزشی؛ صحافی‌شده یا تک‌شماره، با ارسال پستی به سراسر ایران.</p>
				<div class="shop-band-stats">
					<div><b><?php echo esc_html( tg_num( count( $shop_avail ) ) ); ?></b><span>آیتم موجود</span></div>
					<?php if ( $shop_f && null !== $shop_f['price'] ) : ?><div><b><?php echo esc_html( tg_shop_money( $shop_f['price'] ) ); ?></b><span>آیتم ویژه · تومان</span></div><?php endif; ?>
				</div>
				<div class="shop-band-cta">
					<a class="btn btn-gold" href="<?php echo esc_url( tg_shop_url() ); ?>">ورود به فروشگاه <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
					<?php if ( $shop_f ) : ?><button type="button" class="btn btn-ghost" data-shop-open data-code="<?php echo esc_attr( $shop_f['code'] ); ?>">دیدن آیتم ویژه</button><?php endif; ?>
				</div>
			</div>
			<a class="shop-fan" href="<?php echo esc_url( tg_shop_url() ); ?>" tabindex="-1" aria-hidden="true">
				<?php foreach ( $shop_fan as $k => $it ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $it['img'], 480 ) : $it['img'] ); ?>" alt="" loading="lazy" decoding="async" style="--k:<?php echo (int) $k; ?>"><?php endforeach; ?>
				<span class="shop-fan-tag">فروشگاه</span>
			</a>
		</div>
		<div class="shop-grid shop-grid-home"><?php foreach ( $shop_items as $it ) { echo tg_shop_card( $it ); } // phpcs:ignore ?></div>
		<script type="application/json" id="shopData"><?php echo wp_json_encode( tg_shop_payload( array_merge( $shop_items, $shop_f ? array( $shop_f ) : array() ) ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
	</section>
	<?php endif; ?>

	<div class="divider-motif" aria-hidden="true"></div>

	<?php if ( $seasons ) : ?>
	<section class="section" id="seasons">
		<div class="section-head reveal">
			<div><span class="kicker">۱۳۵۲ تا ۱۳۵۷</span><h2 class="section-title">فصل‌های مسابقات</h2></div>
			<?php if ( function_exists( 'tg_club_url' ) ) : ?><span class="link-pair"><a class="link-more" href="<?php echo esc_url( tg_club_url() ); ?>">باشگاه‌ها <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a><?php if ( function_exists( 'tg_timeline_url' ) ) : ?><a class="link-more" href="<?php echo esc_url( tg_timeline_url() ); ?>">خط زمانی <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a><?php endif; ?></span><?php endif; ?>
			<p class="section-sub">شش فصل لیگ سراسری فوتبال ایران، از ۱۳۵۲ تا ۱۳۵۷.</p>
		</div>
		<div class="seasons-grid"><?php get_template_part( 'template-parts/seasons' ); ?></div>
	</section>
	<?php endif; ?>

	<?php
	$topics = array_values( array_filter( tg_cat_tree(), fn( $c ) => 'archive' !== $c['slug'] ) );
	if ( $topics ) :
		$tx_lead = array_slice( $topics, 0, 3 );
		$tx_rest = array_slice( $topics, 3 );
		$tx_all  = array_sum( array_column( $topics, 'total' ) );
		?>
	<section class="section tx" id="topics">
		<div class="section-head reveal">
			<div><span class="kicker">همهٔ رشته‌ها</span><h2 class="section-title">همهٔ دسته‌های آرشیو</h2></div>
			<p class="section-sub"><?php echo esc_html( tg_num( count( $topics ) ) ); ?> دسته و <?php echo esc_html( tg_num( $tx_all ) ); ?> مقاله؛ از جام تخت جمشید و تیم ملی تا والیبال، کشتی، بسکتبال و ورزش بانوان.</p>
		</div>
		<div class="tx-lead">
			<?php foreach ( $tx_lead as $i => $c ) : $cover = function_exists( 'tg_topic_cover' ) ? tg_topic_cover( $c['slug'] ) : ''; ?>
			<article class="tx-card reveal<?php echo 0 === $i ? ' is-main' : ''; ?>">
				<?php if ( $cover ) : ?><img <?php echo function_exists( 'tg_img_attrs' ) ? tg_img_attrs( $cover, '(max-width:700px) 80vw, 560px', array( 480, 800 ) ) : 'src="' . esc_url( $cover ) . '"'; // phpcs:ignore ?> alt="" loading="lazy" decoding="async"><?php endif; ?>
				<a class="tx-cover-link" href="<?php echo esc_url( $c['link'] ); ?>" aria-label="<?php echo esc_attr( $c['name'] ); ?>"></a>
				<div class="tx-card-body">
					<span class="tx-index"><?php echo esc_html( tg_fa( sprintf( '%02d', $i + 1 ) ) ); ?></span>
					<h3><a href="<?php echo esc_url( $c['link'] ); ?>"><?php echo esc_html( $c['name'] ); ?></a></h3>
					<p class="tx-count"><b><?php echo esc_html( tg_num( $c['total'] ) ); ?></b> مقاله<?php echo $c['kids'] ? ' · ' . esc_html( tg_num( count( $c['kids'] ) ) ) . ' زیرشاخه' : ''; ?></p>
					<?php if ( $c['kids'] ) : ?>
						<div class="tx-kids"><?php foreach ( array_slice( $c['kids'], 0, 0 === $i ? 8 : 4 ) as $k ) : ?><a href="<?php echo esc_url( $k['link'] ); ?>"><?php echo esc_html( $k['name'] ); ?></a><?php endforeach; ?><?php if ( count( $c['kids'] ) > ( 0 === $i ? 8 : 4 ) ) : ?><a class="tx-more" href="<?php echo esc_url( $c['link'] ); ?>">+<?php echo esc_html( tg_num( count( $c['kids'] ) - ( 0 === $i ? 8 : 4 ) ) ); ?></a><?php endif; ?></div>
					<?php endif; ?>
				</div>
			</article>
			<?php endforeach; ?>
		</div>
		<?php if ( $tx_rest ) : ?>
		<ol class="tx-index-list" start="4">
			<?php foreach ( $tx_rest as $i => $c ) : $cover = function_exists( 'tg_topic_cover' ) ? tg_topic_cover( $c['slug'] ) : ''; ?>
			<li class="tx-row reveal">
				<a class="tx-row-main" href="<?php echo esc_url( $c['link'] ); ?>">
					<span class="tx-n"><?php echo esc_html( tg_fa( sprintf( '%02d', $i + 4 ) ) ); ?></span>
					<span class="tx-thumb"><?php if ( $cover ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $cover, 240 ) : $cover ); ?>" alt="" loading="lazy" decoding="async"><?php else : ?><?php echo tg_icon( 'cup', 20 ); // phpcs:ignore ?><?php endif; ?></span>
					<span class="tx-row-text"><b><?php echo esc_html( $c['name'] ); ?></b><small><?php echo esc_html( tg_num( $c['total'] ) ); ?> مقاله<?php echo $c['kids'] ? ' · ' . esc_html( tg_num( count( $c['kids'] ) ) ) . ' زیرشاخه' : ''; ?></small></span>
					<span class="tx-share" aria-hidden="true"><i style="--w:<?php echo esc_attr( round( 100 * $c['total'] / max( 1, $tx_lead[0]['total'] ) ) ); ?>%"></i></span>
					<span class="tx-arrow" aria-hidden="true"><?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></span>
				</a>
				<?php if ( $c['kids'] ) : ?>
					<div class="tx-row-kids"><?php foreach ( array_slice( $c['kids'], 0, 5 ) as $k ) : ?><a href="<?php echo esc_url( $k['link'] ); ?>"><?php echo esc_html( $k['name'] ); ?></a><?php endforeach; ?></div>
				<?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ol>
		<?php endif; ?>
	</section>
	<?php endif; ?>


	<?php if ( $legends ) : ?>
	<section class="section section-alt" id="legends">
		<div class="section-head reveal">
			<div><span class="kicker">بازیکنان و مربیان</span><h2 class="section-title">چهره‌ها</h2></div>
			<a class="link-more" href="<?php echo esc_url( tg_url( 'legends' ) ); ?>">همهٔ چهره‌ها <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="legends-row"><?php foreach ( $legends as $l ) { echo tg_legend_card( $l ); } // phpcs:ignore ?></div>
	</section>
	<?php endif; ?>

	<?php echo function_exists( 'tg_quiz_section' ) ? tg_quiz_section() : ''; // phpcs:ignore -- «این کیست؟», inc/quiz.php ?>



	<?php
	$vid_s = function_exists( 'tg_video_settings' ) ? tg_video_settings() : null;
	$vids  = $vid_s && $vid_s['home_show'] ? array_slice( tg_videos(), 0, $vid_s['home_count'] ) : array();
	if ( $vids ) :
		?>
	<section class="section vid-home" id="video-preview">
		<div class="section-head reveal">
			<div><span class="kicker">کانال یوتیوب جام تخت جمشید</span><h2 class="section-title">سینمای تخت جمشید</h2></div>
			<div class="vid-arrows"><button type="button" data-dir="prev" aria-label="ویدیوهای قبلی" style="transform:scaleX(-1)"><?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></button><button type="button" data-dir="next" aria-label="ویدیوهای بعدی"><?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></button></div>
		</div>
		<?php foreach ( array_filter( tg_videos(), fn( $x ) => 'none' !== $x['live'] ) as $l ) : ?>
		<a class="vid-livebar" href="<?php echo esc_url( function_exists( 'tg_video_link' ) ? tg_video_link( $l ) : tg_video_url() ); ?>"><i></i><b><?php echo 'live' === $l['live'] ? 'هم‌اکنون پخش زنده' : 'پخش به‌زودی'; ?></b><span><?php echo esc_html( $l['title'] ); ?></span></a>
		<?php endforeach; ?>
		<div class="vid-strip">
			<div class="vid-track"><?php foreach ( $vids as $v ) { echo tg_video_tile( $v ); } // phpcs:ignore ?></div>
		</div>
		<div class="vid-home-foot reveal">
			<a class="btn btn-gold" href="<?php echo esc_url( tg_video_url() ); ?>">همهٔ ویدیوها <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
			<a class="vid-sub" href="<?php echo esc_url( tg_video_channel_url( $vid_s ) . '?sub_confirmation=1' ); ?>" target="_blank" rel="noopener"><?php echo tg_video_play_icon( 16 ); // phpcs:ignore ?>عضویت در کانال · <?php echo esc_html( tg_video_subs_label( $vid_s ) ); ?> مشترک</a>
		</div>
		<script type="application/json" class="vid-data"><?php echo wp_json_encode( tg_video_payload( $vids ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
	</section>
	<?php endif; ?>

	<?php if ( $photos ) : ?>
	<section class="section section-alt" id="gallery-preview">
		<div class="section-head reveal">
			<div><span class="kicker">عکس‌های تاریخی</span><h2 class="section-title">گالری عکس</h2></div>
			<a class="link-more" href="<?php echo esc_url( tg_url( 'gallery' ) ); ?>">گالری کامل <?php echo esc_html( tg_num( $stats['photos'] ) ); ?> عکس <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="photo-wall" id="homeWall" data-lightbox-wall><?php foreach ( $photos as $i => $ph ) { echo tg_photo_figure( $ph, $i ); } // phpcs:ignore ?></div>
	</section>
	<?php endif; ?>

	<section class="section about-teaser" id="about-teaser">
		<div class="about-grid">
			<div class="about-copy reveal">
				<span class="kicker">دربارهٔ جام</span>
				<h2 class="section-title">دربارهٔ جام تخت جمشید</h2>
				<p>جام تخت جمشید نام لیگ برتر فوتبال ایران در سال‌های ۱۳۵۲ تا ۱۳۵۷ بود؛ دورانی که باشگاه‌های تاج، پرسپولیس، شاهین، عقاب، ملوان، پاس و آرارات در آن بازی می‌کردند و بازیکنانی مثل حسن روشن، غفور جهانی، علی پروین و پرویز دهداری در همین لیگ به شهرت رسیدند.</p>
				<a class="btn btn-ghost" href="<?php echo esc_url( tg_url( 'about' ) ); ?>">دربارهٔ جام <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
			</div>
			<div class="about-badge reveal">
				<div class="era-card">
					<div class="era-node"><div class="era-text"><b>۱۳۵۲</b><small>آغاز جام</small></div></div>
					<div class="era-line" aria-hidden="true"><span class="era-cup has-img"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/trophy-sm.webp' ); ?>" alt="" width="239" height="440" loading="lazy" decoding="async"></span></div>
					<div class="era-node"><div class="era-text"><b>۱۳۵۷</b><small>پایان جام</small></div></div>
					<div class="era-cap">شش فصل · لیگ سراسری ایران</div>
				</div>
			</div>
		</div>
	</section>
</div>
<?php
get_footer();
