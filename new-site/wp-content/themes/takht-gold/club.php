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
			<span class="kicker">پروندهٔ باشگاه · جام تخت جمشید</span>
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

		<section class="club-sec reveal">
			<h2 class="related-title">رتبه در فصل‌ها</h2>
			<div class="club-chart-wrap"><?php echo tg_club_chart( $c ); // phpcs:ignore -- built from numbers and fixed words ?></div>
		</section>

		<section class="club-sec reveal">
			<h2 class="related-title">فصل به فصل</h2>
			<div class="tg-table-wrap"><table class="tg-table club-table">
				<thead><tr><th>فصل</th><th>رتبه</th><th>بازی</th><th>برد</th><th>مساوی</th><th>باخت</th><th>زده</th><th>خورده</th><th>امتیاز</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $c['seasons'] as $y => $s ) : ?>
					<tr class="<?php echo 1 === (int) $s['rank'] && ! $s['unfinished'] ? 'is-champ' : ( 'relegated' === $s['zone'] ? 'is-down' : '' ); ?>">
						<th scope="row"><a href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( tg_fa( (string) $y ) ); ?></a><?php if ( $s['alias'] ) : ?> <small>(<?php echo esc_html( $s['alias'] ); ?>)</small><?php endif; ?></th>
						<td><b><?php echo esc_html( tg_fa( (string) $s['rank'] ) ); ?></b><small> از <?php echo esc_html( tg_fa( (string) $s['of'] ) ); ?></small><?php if ( 1 === (int) $s['rank'] && ! $s['unfinished'] ) : ?> <span class="st-flag">قهرمان</span><?php endif; ?><?php if ( $s['unfinished'] ) : ?> <small>(ناتمام)</small><?php endif; ?></td>
						<?php foreach ( array( 'p', 'w', 'd', 'l', 'gf', 'ga', 'pts' ) as $k ) : ?><td><?php echo esc_html( tg_fa( (string) $s[ $k ] ) ); ?></td><?php endforeach; ?>
						<td><?php if ( $s['post'] ) : ?><a class="club-go" href="<?php echo esc_url( get_permalink( $s['post'] ) ); ?>">گزارش فصل</a><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
			<p class="tbl-swipe" aria-hidden="true">جدول را به چپ بکشید تا همهٔ ستون‌ها دیده شود</p>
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
