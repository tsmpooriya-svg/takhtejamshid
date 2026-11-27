<?php
/**
 * Template Name: سینمای تخت جمشید
 *
 * The YouTube channel on the site (inc/video.php + inc/video-api.php).
 * /video/            the cinema: channel banner and numbers, live notice, featured screen, «ادامهٔ تماشا»,
 *                    playlist tabs (21st.dev "Animated Tabs" pattern), sort, search, every video.
 * /video/<id>/       one video: player, numbers, chapters, description, linked articles, viewers' comments, related.
 */
get_header();
$s       = tg_video_settings();
$videos  = tg_videos();
$ch      = function_exists( 'tg_video_channel_info' ) ? tg_video_channel_info() : array();
$current = function_exists( 'tg_video_current' ) ? tg_video_current() : null;
$sub     = tg_video_channel_url( $s ) . '?sub_confirmation=1';
$play16  = tg_video_play_icon( 16 );

if ( $current ) :
	/* ==================== one video ==================== */
	$v        = $current;
	$chapters = function_exists( 'tg_video_chapters' ) ? tg_video_chapters( $v['desc'] ) : array();
	$comments = $s['comments'] && function_exists( 'tg_video_comments' ) ? tg_video_comments( $v['id'] ) : array();
	$related  = array();
	foreach ( $videos as $x ) {
		if ( $x['id'] !== $v['id'] && ( array_intersect( $x['playlists'], $v['playlists'] ) || tg_video_norm( tg_video_series( $x['title'] ) ) === tg_video_norm( tg_video_series( $v['title'] ) ) ) ) {
			$related[] = $x;
		}
	}
	if ( count( $related ) < 6 ) {
		foreach ( $videos as $x ) {
			if ( $x['id'] !== $v['id'] && ! in_array( $x, $related, true ) ) {
				$related[] = $x;
			}
		}
	}
	$related = array_slice( $related, 0, 8 );
	$share   = rawurlencode( tg_video_link( $v ) );
	?>
<div class="view vid-view vid-watch" data-vid="<?php echo esc_attr( $v['id'] ); ?>">
	<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><a href="<?php echo esc_url( tg_video_url() ); ?>">سینمای تخت جمشید</a><span class="sep">/</span><span><?php echo esc_html( wp_trim_words( $v['title'], 6, '…' ) ); ?></span></div>
	<div class="vid-watch-grid">
		<div class="vid-watch-main">
			<div class="vid-screen vid-inline" data-inline-player>
				<button type="button" class="vid-thumb vid-inline-poster" data-inline-play aria-label="<?php echo esc_attr( 'پخش ویدیو: ' . $v['title'] ); ?>">
					<img src="<?php echo esc_url( tg_video_thumb( $v ) ); ?>" alt="" fetchpriority="high">
					<span class="vid-halo" aria-hidden="true"><span><?php echo tg_video_play_icon( 30 ); // phpcs:ignore ?></span></span>
					<?php if ( $v['duration'] ) : ?><span class="vid-dur"><?php echo esc_html( tg_video_dur_label( $v['duration'] ) ); ?></span><?php endif; ?>
				</button>
				<div class="vid-frame"></div>
			</div>
			<h1 class="vid-watch-title"><?php echo esc_html( $v['title'] ); ?></h1>
			<div class="vid-facts">
				<span><?php echo esc_html( tg_video_date( $v['published'] ) ); ?></span>
				<?php if ( $v['views'] ) : ?><span><b><?php echo esc_html( tg_num( $v['views'] ) ); ?></b> بازدید</span><?php endif; ?>
				<?php if ( $v['likes'] > 0 && $s['show_likes'] ) : ?><span><b><?php echo esc_html( tg_num( $v['likes'] ) ); ?></b> پسند</span><?php endif; ?>
				<?php if ( $v['ncomments'] ) : ?><span><b><?php echo esc_html( tg_num( $v['ncomments'] ) ); ?></b> نظر</span><?php endif; ?>
				<?php if ( $v['duration'] ) : ?><span><b><?php echo esc_html( tg_video_dur_label( $v['duration'] ) ); ?></b> دقیقه</span><?php endif; ?>
			</div>
			<div class="vid-actions">
				<?php echo function_exists( 'tg_acc_save_button' ) ? tg_acc_save_button( 'v', $v['id'] ) : ''; // phpcs:ignore ?>
				<a class="vid-yt" href="https://www.youtube.com/watch?v=<?php echo esc_attr( $v['id'] ); ?>" target="_blank" rel="noopener"><?php echo $play16; // phpcs:ignore ?>تماشا در یوتیوب</a>
				<?php if ( $v['aparat'] ) : ?><button type="button" class="vid-chip" data-inline-play data-src="aparat">پخش از آپارات (بدون فیلترشکن)</button><?php endif; ?>
				<a class="vid-chip" href="https://t.me/share/url?url=<?php echo $share; // phpcs:ignore ?>" target="_blank" rel="noopener">تلگرام</a>
				<a class="vid-chip" href="https://wa.me/?text=<?php echo $share; // phpcs:ignore ?>" target="_blank" rel="noopener">واتس‌اپ</a>
				<button type="button" class="vid-chip" data-copy="<?php echo esc_url( tg_video_link( $v ) ); ?>">کپی پیوند</button>
				<a class="vid-sub" href="<?php echo esc_url( $sub ); ?>" target="_blank" rel="noopener"><?php echo $play16; // phpcs:ignore ?>عضویت · <?php echo esc_html( tg_video_subs_label( $s ) ); ?></a>
			</div>
			<p class="vid-note"><?php echo esc_html( $s['note'] ); ?></p>

			<?php if ( $chapters ) : ?>
			<section class="vid-box vid-chapters" aria-label="فصل‌های ویدیو">
				<h2>فصل‌های این ویدیو</h2>
				<ol><?php foreach ( $chapters as $c ) : ?><li><button type="button" data-seek="<?php echo (int) $c[0]; ?>"><b><?php echo esc_html( tg_fa( $c[0] >= 3600 ? sprintf( '%d:%02d:%02d', intdiv( $c[0], 3600 ), intdiv( $c[0] % 3600, 60 ), $c[0] % 60 ) : sprintf( '%d:%02d', intdiv( $c[0], 60 ), $c[0] % 60 ) ) ); ?></b><span><?php echo esc_html( $c[1] ); ?></span></button></li><?php endforeach; ?></ol>
			</section>
			<?php endif; ?>

			<?php if ( '' !== trim( $v['desc'] ) ) : $long = mb_strlen( $v['desc'] ) > 420 || substr_count( $v['desc'], "\n" ) > 7; ?>
			<section class="vid-box vid-about<?php echo $long ? ' is-long' : ''; ?>" aria-label="دربارهٔ این ویدیو">
				<header class="vid-about-head">
					<span class="vid-about-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M7 9h10M7 13h10M7 17h6"/></svg></span>
					<div><h2>دربارهٔ این ویدیو</h2><small><?php echo esc_html( tg_video_date( $v['published'] ) ); ?><?php echo $v['duration'] ? ' · ' . esc_html( tg_video_dur_label( $v['duration'] ) ) : ''; ?><?php echo $v['views'] ? ' · ' . esc_html( tg_num( $v['views'] ) ) . ' بازدید' : ''; ?></small></div>
				</header>
				<div class="vid-about-text" id="vidAbout"><?php echo tg_video_desc_html( $v['desc'] ); // phpcs:ignore ?></div>
				<?php if ( $long ) : ?><button type="button" class="vid-about-more" data-about-toggle aria-controls="vidAbout" aria-expanded="false"><span>ادامهٔ توضیح</span><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button><?php endif; ?>
			</section>
			<?php endif; ?>
			<?php if ( $v['posts'] ) : ?>
			<section class="vid-box vid-posts" aria-label="مقاله‌های مرتبط">
				<h2>در آرشیو بخوانید</h2>
				<div class="cards-grid"><?php foreach ( $v['posts'] as $pid ) { $p = get_post( $pid ); if ( $p && 'publish' === $p->post_status ) { echo tg_card( $p ); } } // phpcs:ignore ?></div>
			</section>
			<?php endif; ?>

			<?php if ( $comments ) : ?>
			<section class="vid-box vid-comments" aria-label="نظر بینندگان در یوتیوب">
				<h2>نظر بینندگان <small>از یوتیوب · <?php echo esc_html( tg_num( $v['ncomments'] ) ); ?> نظر</small></h2>
				<ul>
					<?php foreach ( $comments as $c ) : ?>
					<li><span class="vid-av" aria-hidden="true"><?php echo esc_html( mb_substr( ltrim( $c['author'], '@' ), 0, 1 ) ); ?></span>
						<div class="vid-c-body"><div class="vid-c-head"><b><bdi><?php echo esc_html( $c['author'] ); ?></bdi></b><small><?php echo esc_html( tg_video_date( $c['date'] ) ); ?><?php echo $c['likes'] ? ' · ' . esc_html( tg_num( $c['likes'] ) ) . ' پسند' : ''; ?><?php echo $c['replies'] ? ' · ' . esc_html( tg_num( $c['replies'] ) ) . ' پاسخ' : ''; ?></small></div><p dir="<?php echo ( preg_match( '/[A-Za-z]/', $c['text'] ) && ! preg_match( '/\p{Arabic}/u', $c['text'] ) ) ? 'ltr' : 'rtl'; ?>"><?php echo esc_html( $c['text'] ); ?></p></div></li>
					<?php endforeach; ?>
				</ul>
				<a class="vid-more" href="https://www.youtube.com/watch?v=<?php echo esc_attr( $v['id'] ); ?>" target="_blank" rel="noopener">همهٔ نظرها و نوشتن نظر در یوتیوب ↗</a>
			</section>
			<?php endif; ?>
		</div>

		<aside class="vid-watch-side" aria-label="ویدیوهای دیگر">
			<h2>ویدیوهای دیگر</h2>
			<div class="vid-side-list"><?php foreach ( $related as $x ) { echo tg_video_tile( $x, 'is-side' ); } // phpcs:ignore ?></div>
			<a class="btn btn-ghost" href="<?php echo esc_url( tg_video_url() ); ?>">همهٔ ویدیوها</a>
		</aside>
	</div>
	<script type="application/json" class="vid-data"><?php echo wp_json_encode( tg_video_payload( array_merge( array( $v ), $related ) ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
</div>
	<?php
else :
	/* ==================== the cinema ==================== */
	$feat      = $videos ? $videos[0] : null;
	$lives     = array_values( array_filter( $videos, fn( $x ) => 'none' !== $x['live'] ) );
	$playlists = function_exists( 'tg_video_playlists' ) ? tg_video_playlists() : array();
	$series    = array();
	if ( ! $playlists ) { // without the API: group by the series name in the title
		foreach ( $videos as $x ) {
			$k = tg_video_series( $x['title'] );
			if ( '' !== $k ) {
				$n            = tg_video_norm( $k );
				$series[ $n ] = $series[ $n ] ?? array( $k, 0 );
				$series[ $n ][1]++;
			}
		}
		$series = array_filter( $series, fn( $x ) => $x[1] > 1 );
	}
	$views = ! empty( $ch['views'] ) ? $ch['views'] : array_sum( array_column( $videos, 'views' ) );
	$count = ! empty( $ch['count'] ) ? $ch['count'] : count( $videos );
	?>
<div class="view vid-view">
	<div class="vid-marquee" aria-hidden="true"><?php echo str_repeat( '<i></i>', 28 ); // phpcs:ignore ?></div>
	<div class="view-head vid-head<?php echo ! empty( $ch['banner'] ) ? ' has-banner' : ''; ?>"<?php echo ! empty( $ch['banner'] ) ? ' style="--vid-banner:url(\'' . esc_url( $ch['banner'] ) . '\')"' : ''; ?>>
		<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span>سینمای تخت جمشید</span></div>
		<span class="vid-eyebrow">Takhte Jamshid Cup · YouTube</span>
		<h1 class="view-title">سینمای تخت جمشید</h1>
		<p class="view-desc"><?php echo esc_html( $s['intro'] ); ?></p>
		<div class="vid-channel">
			<span class="vid-channel-mark"><?php if ( ! empty( $ch['avatar'] ) ) : ?><img src="<?php echo esc_url( $ch['avatar'] ); ?>" alt=""><?php else : echo tg_icon( 'cup', 26 ); endif; // phpcs:ignore ?></span>
			<div><b><?php echo esc_html( ! empty( $ch['title'] ) ? $ch['title'] : 'کانال یوتیوب جام تخت جمشید' ); ?></b><small><bdi dir="ltr">@<?php echo esc_html( ltrim( $s['handle'], '@' ) ); ?></bdi></small></div>
			<a class="vid-sub" href="<?php echo esc_url( $sub ); ?>" target="_blank" rel="noopener"><?php echo $play16; // phpcs:ignore ?>عضویت در کانال</a>
		</div>
		<div class="vid-numbers">
			<div><b data-count-to="<?php echo (int) ( $ch['subs'] ?? 0 ); ?>"><?php echo esc_html( tg_video_subs_label( $s ) ); ?></b><span>مشترک</span></div>
			<div><b><?php echo esc_html( tg_num( $views ) ); ?></b><span>بازدید</span></div>
			<div><b><?php echo esc_html( tg_num( $count ) ); ?></b><span>ویدیو</span></div>
			<?php if ( $playlists ) : ?><div><b><?php echo esc_html( tg_num( count( $playlists ) ) ); ?></b><span>فهرست پخش</span></div><?php endif; ?>
		</div>
	</div>

	<?php if ( ! $videos ) : ?>
		<p class="vid-empty">ویدیوها به‌زودی اینجا نمایش داده می‌شوند.</p>
	<?php else : ?>

	<?php foreach ( $lives as $l ) : ?>
	<a class="vid-livebar" href="<?php echo esc_url( tg_video_link( $l ) ); ?>"><i></i><b><?php echo 'live' === $l['live'] ? 'هم‌اکنون پخش زنده' : 'پخش به‌زودی'; ?></b><span><?php echo esc_html( $l['title'] ); ?></span><?php if ( 'upcoming' === $l['live'] && $l['live_at'] ) : ?><small><?php echo esc_html( tg_video_date( $l['live_at'] ) ); ?></small><?php endif; ?></a>
	<?php endforeach; ?>

	<section class="vid-stage reveal" aria-label="ویدیوی ویژه">
		<?php echo tg_video_tile( $feat, 'is-feature' ); // phpcs:ignore ?>
		<div class="vid-stage-copy">
			<span class="vid-now"><i></i> <?php echo $feat['featured'] ? 'ویدیوی ویژه' : 'تازه‌ترین ویدیو'; ?></span>
			<h2><?php echo esc_html( $feat['title'] ); ?></h2>
			<p><?php echo esc_html( tg_video_date( $feat['published'] ) ); ?><?php echo $feat['views'] ? ' · ' . esc_html( tg_num( $feat['views'] ) ) . ' بازدید' : ''; ?><?php echo $feat['duration'] ? ' · ' . esc_html( tg_video_dur_label( $feat['duration'] ) ) : ''; ?></p>
			<?php if ( $feat['posts'] ) : $p = get_post( $feat['posts'][0] ); if ( $p ) : ?>
				<a class="vid-read" href="<?php echo esc_url( get_permalink( $p ) ); ?>">بخوانید: <?php echo esc_html( get_the_title( $p ) ); ?> در آرشیو ←</a>
			<?php endif; endif; ?>
			<div class="vid-stage-acts">
				<a class="btn btn-gold" href="<?php echo esc_url( tg_video_link( $feat ) . '#play' ); ?>"><?php echo $play16; // phpcs:ignore ?> پخش ویدیو</a>
			</div>
		</div>
	</section>

	<section class="vid-continue" id="vidContinue" hidden aria-label="ادامهٔ تماشا">
		<h2 class="vid-row-title">ادامهٔ تماشا</h2>
		<div class="vid-track"></div>
	</section>

	<div class="vid-tools">
		<div class="vid-tabs" id="vidTabs" data-overflow="false">
			<button type="button" class="vid-tabs-arrow is-prev" data-tabs-dir="-1" aria-label="فهرست‌های قبلی" hidden>›</button>
			<div class="vid-tabs-view" role="tablist" aria-label="فهرست‌های پخش">
				<i class="vid-tabs-pill" aria-hidden="true"></i>
				<button type="button" role="tab" class="on" aria-selected="true" data-tab="">همه <em><?php echo esc_html( tg_num( count( $videos ) ) ); ?></em></button>
				<?php foreach ( $playlists as $pl ) : $n = count( array_filter( $videos, fn( $x ) => in_array( $pl['id'], $x['playlists'], true ) ) ); if ( $n < 2 ) { continue; } ?>
					<button type="button" role="tab" aria-selected="false" data-tab="pl:<?php echo esc_attr( $pl['id'] ); ?>"><?php echo esc_html( $pl['title'] ); ?> <em><?php echo esc_html( tg_num( $n ) ); ?></em></button>
				<?php endforeach; ?>
				<?php foreach ( array_slice( $series, 0, 10, true ) as $k => $x ) : ?>
					<button type="button" role="tab" aria-selected="false" data-tab="se:<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $x[0] ); ?> <em><?php echo esc_html( tg_num( $x[1] ) ); ?></em></button>
				<?php endforeach; ?>
				<?php if ( array_filter( $videos, fn( $x ) => $x['posts'] ) ) : ?><button type="button" role="tab" aria-selected="false" data-tab="posts">با مقاله در آرشیو</button><?php endif; ?>
			</div>
			<button type="button" class="vid-tabs-arrow is-next" data-tabs-dir="1" aria-label="فهرست‌های بعدی" hidden>‹</button>
		</div>
		<label class="vid-sort"><span>ترتیب</span><select id="vidSort"><option value="new">تازه‌ترین</option><option value="views">پربازدیدترین</option><?php if ( $s['show_likes'] && array_filter( $videos, fn( $x ) => $x['likes'] > 0 ) ) : ?><option value="likes">محبوب‌ترین</option><?php endif; ?><?php if ( array_filter( $videos, fn( $x ) => $x['duration'] ) ) : ?><option value="short">کوتاه‌ترین</option><option value="long">بلندترین</option><?php endif; ?><option value="old">قدیمی‌ترین</option></select></label>
		<label class="vid-find"><span class="vid-find-ico"><?php echo tg_icon( 'search', 17 ); // phpcs:ignore ?></span><input type="search" id="vidQ" placeholder="نام بازیکن، تیم یا برنامه…" autocomplete="off" enterkeyhint="search" aria-label="جست‌وجو در ویدیوها"><output class="vid-find-n" id="vidN" aria-live="polite"></output><button type="button" class="vid-find-x" id="vidQx" aria-label="پاک کردن جست‌وجو" hidden>×</button><kbd class="vid-find-k" aria-hidden="true">/</kbd></label>
	</div>

	<div class="vid-grid" id="vidGrid">
		<?php foreach ( $videos as $v ) { echo tg_video_tile( $v ); } // phpcs:ignore ?>
	</div>
	<div class="vid-none" id="vidNone" hidden><span class="vid-none-ico"><?php echo tg_icon( 'search', 26 ); // phpcs:ignore ?></span><b>ویدیویی با این جست‌وجو پیدا نشد</b><span>املای دیگری را امتحان کنید (مثلاً فقط نام خانوادگی) یا</span><button type="button" class="btn btn-ghost" data-vid-reset>همهٔ ویدیوها را نشان بده</button></div>
	<p class="vid-note"><?php echo esc_html( $s['note'] ); ?></p>
	<?php endif; ?>

	<script type="application/json" class="vid-data"><?php echo wp_json_encode( tg_video_payload( $videos ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
</div>
	<?php
endif;
get_footer();
