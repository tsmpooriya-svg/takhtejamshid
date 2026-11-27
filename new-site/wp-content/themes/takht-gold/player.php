<?php
/**
 * /players/ (scorers of the six seasons + legends) and /player/<name>/. Data: inc/players.php. Styles: plus.css.
 */
get_header();
$req = tg_player_request();

if ( 'all' === $req ) :
	$all     = tg_players();
	$scorers = array_filter( $all, fn( $p ) => $p['goals'] > 0 );
	uasort( $scorers, fn( $a, $b ) => $b['goals'] <=> $a['goals'] ?: $b['crowns'] <=> $a['crowns'] );
	$others  = array_filter( $all, fn( $p ) => ! $p['goals'] );
	?>
	<div class="view players-view">
		<div class="view-head">
			<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><a href="<?php echo esc_url( tg_club_url() ); ?>">باشگاه‌ها</a><span class="sep">/</span><span>بازیکنان</span></div>
			<h1 class="view-title">گلزنان و چهره‌ها</h1>
			<p class="view-desc">گلزنان برتر شش فصل جام تخت جمشید و چهره‌های آرشیو؛ صفحهٔ هر نفر با گل‌ها، باشگاه‌ها و گزارش‌هایش.</p>
		</div>
		<section class="club-sec">
			<h2 class="related-title">جدول همیشگی گلزنان جام</h2>
			<ol class="players-board">
				<?php $i = 0; foreach ( $scorers as $p ) : $i++; ?>
					<li class="reveal<?php echo $p['crowns'] ? ' has-crown' : ''; ?>">
						<span class="pb-rank"><?php echo esc_html( tg_fa( (string) $i ) ); ?></span>
						<a class="pb-name" href="<?php echo esc_url( tg_player_url( $p['name'] ) ); ?>"><?php echo esc_html( $p['name'] ); ?></a>
						<span class="pb-clubs"><?php echo esc_html( implode( '، ', array_unique( array_map( fn( $s ) => $s['club'] ? tg_clubs_list()[ $s['club'] ][0] : $s['team'], $p['seasons'] ) ) ) ); ?></span>
						<span class="pb-bar" style="--w:<?php echo esc_attr( round( 100 * $p['goals'] / max( 1, reset( $scorers )['goals'] ) ) ); ?>%"><i></i></span>
						<span class="pb-goals"><b><?php echo esc_html( tg_num( $p['goals'] ) ); ?></b> گل<?php if ( $p['crowns'] ) : ?> <em><?php echo esc_html( tg_num( $p['crowns'] ) ); ?> بار آقای گل</em><?php endif; ?></span>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="view-note">فقط گلزنانی که نامشان در جدول گلزنان هر فصل آمده؛ جدول گلزنان ۱۳۵۲ هنوز کامل نیست.</p>
		</section>
		<?php if ( $others ) : ?>
		<section class="club-sec">
			<h2 class="related-title">چهره‌های آرشیو</h2>
			<nav class="club-others"><?php foreach ( $others as $p ) : ?><a href="<?php echo esc_url( tg_player_url( $p['name'] ) ); ?>"><?php echo esc_html( $p['name'] ); ?></a><?php endforeach; ?></nav>
		</section>
		<?php endif; ?>
	</div>
	<?php
else :
	$p     = tg_players()[ $req ];
	$posts = tg_player_posts( $p, 12 );
	$photo = tg_player_photo( $p, $posts );
	$clubs = array();
	foreach ( $p['seasons'] as $s ) {
		$clubs[ $s['club'] ?: $s['team'] ] = $s['club'];
	}
	?>
	<div class="view club-view player-view">
		<div class="view-head club-head">
			<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><a href="<?php echo esc_url( tg_player_url() ); ?>">بازیکنان</a><span class="sep">/</span><span><?php echo esc_html( $p['name'] ); ?></span></div>
			<?php if ( $photo ) : ?><div class="club-hero" style="--bg:url(<?php echo esc_url( tg_img( $photo, 1200 ) ); ?>)" aria-hidden="true"></div><?php endif; ?>
			<span class="kicker"><?php echo $p['goals'] ? 'گلزن جام تخت جمشید' : 'از چهره‌های آرشیو'; ?></span>
			<h1 class="view-title"><?php echo esc_html( $p['name'] ); ?></h1>
			<?php if ( $clubs ) : ?>
				<p class="view-desc player-clubs"><?php foreach ( $clubs as $label => $slug ) : ?><?php echo $slug ? '<a href="' . esc_url( tg_club_url( $slug ) ) . '">' . esc_html( tg_clubs_list()[ $slug ][0] ) . '</a>' : '<span>' . esc_html( $label ) . '</span>'; // phpcs:ignore ?><?php endforeach; ?></p>
			<?php endif; ?>
			<?php if ( $p['goals'] ) : ?>
			<div class="club-facts">
				<div class="is-gold"><b><?php echo esc_html( tg_num( $p['goals'] ) ); ?></b><span>گل در جدول‌های گلزنان</span></div>
				<div><b><?php echo esc_html( tg_num( count( $p['seasons'] ) ) ); ?></b><span>فصل در جمع گلزنان</span></div>
				<div><b><?php echo esc_html( tg_num( $p['crowns'] ) ); ?></b><span>آقای گلی</span></div>
			</div>
			<?php endif; ?>
		</div>

		<?php if ( $p['seasons'] ) : ?>
		<section class="club-sec reveal">
			<h2 class="related-title">گل‌ها فصل به فصل</h2>
			<ol class="player-seasons">
				<?php $max = max( array_column( $p['seasons'], 'goals' ) ); foreach ( $p['seasons'] as $s ) : $cat = get_term_by( 'slug', 'season-' . $s['year'], 'category' ); ?>
					<li class="<?php echo 1 === $s['rank'] ? 'is-crown' : ''; ?>">
						<a class="ps-year" href="<?php echo esc_url( $cat ? get_category_link( $cat ) : '#' ); ?>"><?php echo esc_html( tg_fa( (string) $s['year'] ) ); ?></a>
						<span class="ps-bar" style="--w:<?php echo esc_attr( round( 100 * $s['goals'] / max( 1, $max ) ) ); ?>%"><i></i><b><?php echo esc_html( tg_num( $s['goals'] ) ); ?> گل</b></span>
						<span class="ps-club"><?php echo $s['club'] ? '<a href="' . esc_url( tg_club_url( $s['club'] ) ) . '">' . esc_html( $s['team'] ) . '</a>' : esc_html( $s['team'] ); // phpcs:ignore ?> · <?php echo 1 === $s['rank'] ? 'آقای گل فصل' : 'رتبهٔ ' . esc_html( tg_fa( (string) $s['rank'] ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php endif; ?>

		<?php if ( $posts ) : ?>
		<section class="club-sec">
			<h2 class="related-title">در آرشیو</h2>
			<div class="cards-grid"><?php foreach ( $posts as $id ) { echo tg_card( $id ); } // phpcs:ignore ?></div>
		</section>
		<?php else : ?>
			<p class="view-note">هنوز مقاله‌ای با نام <?php echo esc_html( $p['name'] ); ?> در عنوانش در آرشیو نیست.</p>
		<?php endif; ?>
	</div>
	<?php
endif;
get_footer();
