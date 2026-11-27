<?php
/**
 * /clubs/ (every club) and /club/<slug>/ (one club). Data: inc/clubs.php. Styles: assets/css/plus.css («Clubs»).
 */
get_header();
$req = tg_club_request();

if ( 'all' === $req ) :
	$clubs = array_map( 'tg_club', array_keys( tg_clubs_list() ) );
	// most titles first, then most seasons, then best finish
	usort( $clubs, fn( $a, $b ) => $b['titles'] <=> $a['titles'] ?: count( $b['seasons'] ) <=> count( $a['seasons'] ) ?: $a['best'] <=> $b['best'] );
	?>
	<div class="view clubs-view">
		<div class="view-head">
			<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><a href="<?php echo esc_url( tg_url( 'seasons' ) ); ?>">فصل‌ها</a><span class="sep">/</span><span>باشگاه‌ها</span></div>
			<h1 class="view-title">باشگاه‌های جام تخت جمشید</h1>
			<p class="view-desc"><?php echo esc_html( tg_num( count( $clubs ) ) ); ?> باشگاه در شش فصل لیگ سراسری (۱۳۵۲ تا ۱۳۵۷)؛ پروندهٔ هر باشگاه با رتبه‌ها، آمار، گلزنان و گزارش‌هایش.</p>
		</div>
		<div class="clubs-grid">
			<?php foreach ( $clubs as $i => $c ) : ?>
				<a class="club-tile reveal" href="<?php echo esc_url( tg_club_url( $c['slug'] ) ); ?>" style="--i:<?php echo (int) $i; ?>">
					<span class="club-tile-img"><?php if ( $c['photo'] ) : ?><img src="<?php echo esc_url( tg_img( $c['photo'], 480 ) ); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
					<span class="club-tile-body">
						<b><?php echo esc_html( $c['name'] ); ?></b>
						<span class="club-tile-stats">
							<span><?php echo esc_html( tg_num( count( $c['seasons'] ) ) ); ?> فصل</span>
							<span>بهترین رتبه <?php echo esc_html( tg_num( $c['best'] ) ); ?></span>
							<?php if ( $c['titles'] ) : ?><span class="is-gold"><?php echo esc_html( tg_num( $c['titles'] ) ); ?> قهرمانی</span><?php endif; ?>
						</span>
						<span class="club-tile-strip" aria-hidden="true"><?php for ( $y = 1352; $y <= 1357; $y++ ) : $s = $c['seasons'][ $y ] ?? null; ?><i class="<?php echo $s ? ( 1 === (int) $s['rank'] && ! $s['unfinished'] ? 'is-champ' : 'is-in' ) : ''; ?>" title="<?php echo esc_attr( tg_fa( (string) $y ) . ( $s ? ' · رتبهٔ ' . tg_fa( (string) $s['rank'] ) : ' · در لیگ نبود' ) ); ?>"><?php echo $s ? esc_html( tg_fa( (string) $s['rank'] ) ) : ''; ?></i><?php endfor; ?></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
else :
	$c     = tg_club( $req );
	$posts = tg_club_posts( $c, 12 );
	$tot   = $c['total'];
	?>
	<div class="view club-view">
		<div class="view-head club-head">
			<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><a href="<?php echo esc_url( tg_club_url() ); ?>">باشگاه‌ها</a><span class="sep">/</span><span><?php echo esc_html( $c['name'] ); ?></span></div>
			<?php if ( $c['photo'] ) : ?><div class="club-hero" style="--bg:url(<?php echo esc_url( tg_img( $c['photo'], 1200 ) ); ?>)" aria-hidden="true"></div><?php endif; ?>
			<span class="kicker">تاریخچهٔ باشگاه در جام تخت جمشید</span>
			<h1 class="view-title"><?php echo esc_html( $c['name'] ); ?></h1>
			<?php if ( $c['note'] ) : ?><p class="view-desc"><?php echo esc_html( $c['note'] ); ?></p><?php endif; ?>
			<div class="club-facts">
				<div><b><?php echo esc_html( tg_num( count( $c['seasons'] ) ) ); ?></b><span>فصل از شش فصل</span></div>
				<div class="<?php echo $c['titles'] ? 'is-gold' : ''; ?>"><b><?php echo esc_html( tg_num( $c['titles'] ) ); ?></b><span>قهرمانی</span></div>
				<div><b><?php echo esc_html( tg_num( $c['best'] ) ); ?></b><span>بهترین رتبه</span></div>
				<div><b class="club-trio"><span><?php echo esc_html( tg_num( $tot['w'] ) ); ?></span><i>/</i><span><?php echo esc_html( tg_num( $tot['d'] ) ); ?></span><i>/</i><span><?php echo esc_html( tg_num( $tot['l'] ) ); ?></span></b><span>برد / مساوی / باخت</span></div>
				<div><b class="club-trio"><span><?php echo esc_html( tg_num( $tot['gf'] ) ); ?></span><i>/</i><span><?php echo esc_html( tg_num( $tot['ga'] ) ); ?></span></b><span>گل زده و خورده</span></div>
				<div><b><?php echo esc_html( tg_num( $tot['pts'] ) ); ?></b><span>امتیاز در همهٔ فصل‌ها</span></div>
			</div>
		</div>

		<section class="club-sec">
			<h2 class="related-title">رتبه در فصل‌ها</h2>
			<div class="rk-stage" data-rk>
				<div class="rk-plot">
					<div class="rk-scroll"><?php echo tg_club_rank_stage( $c ) . tg_club_rank_stage( $c, 'phone' ); // phpcs:ignore -- built from numbers and fixed words ?></div>
					<div class="rk-tip" role="status" aria-live="polite" hidden></div>
					<p class="rk-hint">روی هر فصل بزنید یا نشانگر را ببرید تا جزئیاتش را ببینید.</p>
				</div>
				<dl class="rk-facts">
					<?php foreach ( tg_club_rank_facts( $c ) as $f ) : ?>
						<div class="<?php echo ! empty( $f['gold'] ) ? 'is-gold' : ''; ?>"><dt><?php echo esc_html( $f['l'] ); ?></dt><dd data-count="<?php echo esc_attr( $f['v'] ); ?>"<?php echo ! empty( $f['dec'] ) ? ' data-dec="1"' : ''; ?>><?php echo esc_html( ! empty( $f['dec'] ) ? tg_fa( number_format( $f['v'], 1, '٫', '' ) ) : tg_num( $f['v'] ) ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</div>
		</section>

		<section class="club-sec">
			<h2 class="related-title">فصل به فصل</h2>
			<div class="ss-row">
				<?php
				$ord = array( 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم' );
				foreach ( $c['seasons'] as $y => $s ) :
					$r     = (int) $s['rank'];
					$champ = 1 === $r && ! $s['unfinished'];
					$medal = $r <= 3 && ! $s['unfinished'] ? $r : 0;
					$p     = max( 1, (int) $s['p'] );
					$gmax  = max( 1, (int) $s['gf'], (int) $s['ga'] );
					$gd    = (int) $s['gf'] - (int) $s['ga'];
					?>
					<article class="ss-card reveal<?php echo $champ ? ' is-champ' : ''; ?><?php echo 'relegated' === $s['zone'] ? ' is-down' : ''; ?><?php echo $medal ? ' m' . $medal : ''; ?>" id="ss-<?php echo (int) $y; ?>" data-year="<?php echo (int) $y; ?>">
						<header class="ss-head">
							<div><span class="ss-ord">فصل <?php echo esc_html( $ord[ $y - 1352 ] ); ?><?php echo $s['unfinished'] ? ' · ناتمام' : ''; ?></span><b class="ss-year"><?php echo esc_html( tg_fa( (string) $y ) ); ?></b><?php if ( $s['alias'] ) : ?><span class="ss-alias">با نام <?php echo esc_html( $s['alias'] ); ?></span><?php endif; ?></div>
							<span class="ss-medal" aria-label="<?php echo esc_attr( 'رتبهٔ ' . tg_fa( (string) $r ) . ' از ' . tg_fa( (string) $s['of'] ) ); ?>"><b><?php echo esc_html( tg_fa( (string) $r ) ); ?></b><small>از <?php echo esc_html( tg_fa( (string) $s['of'] ) ); ?></small></span>
						</header>
						<?php if ( $champ ) : ?><span class="ss-ribbon">قهرمان جام</span><?php elseif ( 'relegated' === $s['zone'] ) : ?><span class="ss-ribbon is-down">سقوط</span><?php endif; ?>
						<div class="ss-pts"><b data-count="<?php echo (int) $s['pts']; ?>"><?php echo esc_html( tg_num( $s['pts'] ) ); ?></b><span>امتیاز از <?php echo esc_html( tg_num( $s['p'] ) ); ?> بازی</span></div>
						<div class="ss-wdl" role="img" aria-label="<?php echo esc_attr( tg_num( $s['w'] ) . ' برد، ' . tg_num( $s['d'] ) . ' مساوی، ' . tg_num( $s['l'] ) . ' باخت' ); ?>">
							<i class="w" style="--f:<?php echo esc_attr( round( $s['w'] / $p, 3 ) ); ?>"></i><i class="d" style="--f:<?php echo esc_attr( round( $s['d'] / $p, 3 ) ); ?>"></i><i class="l" style="--f:<?php echo esc_attr( round( $s['l'] / $p, 3 ) ); ?>"></i>
						</div>
						<ul class="ss-wdl-k"><li class="w"><b><?php echo esc_html( tg_num( $s['w'] ) ); ?></b> برد</li><li class="d"><b><?php echo esc_html( tg_num( $s['d'] ) ); ?></b> مساوی</li><li class="l"><b><?php echo esc_html( tg_num( $s['l'] ) ); ?></b> باخت</li></ul>
						<div class="ss-goals">
							<span class="gf"><i style="--f:<?php echo esc_attr( round( $s['gf'] / $gmax, 3 ) ); ?>"></i><b><?php echo esc_html( tg_num( $s['gf'] ) ); ?></b> زده</span>
							<span class="gd<?php echo $gd < 0 ? ' neg' : ''; ?>" dir="ltr"><?php echo esc_html( ( $gd > 0 ? '+' : '' ) . tg_num( $gd ) ); ?></span>
							<span class="ga"><i style="--f:<?php echo esc_attr( round( $s['ga'] / $gmax, 3 ) ); ?>"></i><b><?php echo esc_html( tg_num( $s['ga'] ) ); ?></b> خورده</span>
						</div>
						<footer class="ss-foot">
							<a href="<?php echo esc_url( $s['link'] ); ?>">جدول فصل</a>
							<?php if ( $s['post'] ) : ?><a class="is-gold" href="<?php echo esc_url( get_permalink( $s['post'] ) ); ?>">گزارش فصل ←</a><?php endif; ?>
						</footer>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<?php if ( $c['scorers'] ) : ?>
		<section class="club-sec reveal">
			<h2 class="related-title">گلزنان باشگاه</h2>
			<ol class="club-scorers">
				<?php foreach ( $c['scorers'] as $s ) : $pl = function_exists( 'tg_player_url' ) ? tg_player_url( $s['name'] ) : ''; ?>
					<li><span class="club-goals"><b><?php echo esc_html( tg_num( $s['goals'] ) ); ?></b> گل</span>
						<?php echo $pl ? '<a href="' . esc_url( $pl ) . '">' . esc_html( $s['name'] ) . '</a>' : '<b>' . esc_html( $s['name'] ) . '</b>'; // phpcs:ignore ?>
						<small>فصل <?php echo esc_html( tg_fa( (string) $s['year'] ) ); ?> · <?php echo 1 === $s['rank'] ? 'آقای گل فصل' : 'رتبهٔ ' . esc_html( tg_fa( (string) $s['rank'] ) ) . ' جدول گلزنان'; ?></small></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php endif; ?>

		<?php if ( $posts ) : ?>
		<section class="club-sec">
			<h2 class="related-title">در آرشیو</h2>
			<div class="cards-grid"><?php foreach ( $posts as $p ) { echo tg_card( $p ); } // phpcs:ignore ?></div>
		</section>
		<?php endif; ?>

		<nav class="club-others" aria-label="باشگاه‌های دیگر">
			<span>باشگاه‌های دیگر:</span>
			<?php foreach ( tg_clubs_list() as $slug => $x ) : if ( $slug === $c['slug'] ) { continue; } ?><a href="<?php echo esc_url( tg_club_url( $slug ) ); ?>"><?php echo esc_html( $x[0] ); ?></a><?php endforeach; ?>
		</nav>
	</div>
	<?php
endif;
get_footer();
