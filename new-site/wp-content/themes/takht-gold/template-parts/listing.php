<?php
/**
 * Card list with toolbar (static site's renderArchive), rendered server-side.
 *
 * $args: title, desc, query (WP_Query), cat (WP_Term|null — the category being browsed),
 *        chips (bool), crumb (array of [label, url]).
 */
$q     = $args['query'];
$cat   = $args['cat'] ?? null;
$s     = get_search_query();
$sort  = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'newest'; // phpcs:ignore
$crumb = $args['crumb'] ?? array();
$top   = $cat;
while ( $top && $top->parent ) {
	$top = get_term( $top->parent, 'category' );
}
?>
<div class="view">
	<div class="view-head">
		<div class="breadcrumb">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a>
			<?php foreach ( $crumb as $c ) : ?>
				<span class="sep">/</span><?php echo $c[1] ? '<a href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . '</a>' : '<span>' . esc_html( $c[0] ) . '</span>'; // phpcs:ignore ?>
			<?php endforeach; ?>
		</div>
		<h1 class="view-title"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( ! empty( $args['desc'] ) ) : ?><p class="view-desc"><?php echo esc_html( $args['desc'] ); ?></p><?php endif; ?>
	</div>

	<?php
	/* The season's champion (2026-11-23, owner's photo): an iris that opens from the trophy with a gold ring on its edge
	   (idea: 21st.dev "Aperture Reveal Image Carousel"), a light beam on the cup and a pointer light (21st.dev "Spotlight"),
	   the name rising out of a mask. Data: "photo" in inc/seasons.json. */
	$champ = ( $cat && ! $s && 'newest' === $sort && function_exists( 'tg_season_table' ) ) ? tg_season_table( $cat ) : null;
	if ( $champ && ! empty( $champ['photo']['src'] ) && ! $champ['unfinished'] ) :
		$ph   = $champ['photo'];
		$win  = $champ['rows'][0];
		$img  = get_template_directory_uri() . '/assets/img/';
		$go   = ! empty( $ph['post'] ) && 'publish' === get_post_status( (int) $ph['post'] ) ? get_permalink( (int) $ph['post'] ) : ( $win['post'] ? get_permalink( $win['post'] ) : '' );
		$yr   = tg_fa( $champ['year'] );
		?>
	<section class="champ" data-champ style="--fx:<?php echo (float) $ph['x']; ?>%;--fy:<?php echo (float) $ph['y']; ?>%" aria-label="<?php echo esc_attr( 'قهرمان جام تخت جمشید ' . $yr . ': ' . $win['team'] ); ?>">
		<div class="champ-stage" style="--ar:<?php echo (int) ( $ph['w'] ?? 16 ); ?>/<?php echo (int) ( $ph['h'] ?? 9 ); ?>">
			<div class="champ-shot" data-champ-shot>
				<img src="<?php echo esc_url( $img . ( $ph['sm'] ?? $ph['src'] ) ); ?>" srcset="<?php echo esc_url( $img . ( $ph['sm'] ?? $ph['src'] ) ); ?> 1000w, <?php echo esc_url( $img . $ph['src'] ); ?> <?php echo (int) ( $ph['w'] ?? 1800 ); ?>w" sizes="(max-width: 1200px) 100vw, 1200px" width="<?php echo (int) ( $ph['w'] ?? 1800 ); ?>" height="<?php echo (int) ( $ph['h'] ?? 1013 ); ?>" alt="<?php echo esc_attr( $ph['alt'] ?? '' ); ?>" decoding="async" fetchpriority="high">
			</div>
			<i class="champ-beam" aria-hidden="true"></i>
			<i class="champ-light" aria-hidden="true"></i>
			<i class="champ-ring" aria-hidden="true"></i>
			<i class="champ-seed" aria-hidden="true"></i>
			<span class="champ-year" aria-hidden="true"><?php echo esc_html( $yr ); ?></span>
		</div>
		<div class="champ-copy">
				<span class="champ-line champ-kicker"><span><i></i>قهرمان جام تخت جمشید <?php echo esc_html( $yr ); ?></span></span>
				<span class="champ-line champ-name"><span><?php echo esc_html( $win['team'] ); ?></span></span>
				<span class="champ-line champ-stats"><span>
					<b><?php echo esc_html( tg_num( $win['pts'] ) ); ?></b> امتیاز
					<i></i><b><?php echo esc_html( tg_num( $win['w'] ) ); ?></b> برد
					<i></i><b><?php echo esc_html( tg_num( $win['d'] ) ); ?></b> مساوی
					<i></i><b><?php echo esc_html( tg_num( $win['l'] ) ); ?></b> باخت
					<i></i><b><?php echo esc_html( tg_num( $win['gf'] ) ); ?></b> گل زده
				</span></span>
				<?php if ( $go ) : ?><span class="champ-line"><span><a class="champ-go" href="<?php echo esc_url( $go ); ?>">گزارش قهرمانی <?php echo esc_html( $win['team'] ); ?> <?php echo tg_icon( 'arrow', 16 ); // phpcs:ignore ?></a></span></span><?php endif; ?>
			</div>
	</section>
	<script>
	(function () {
		var root = document.currentScript.previousElementSibling, stage = root.querySelector('.champ-stage'), shot = root.querySelector('[data-champ-shot]'), ring = root.querySelector('.champ-ring');
		var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		// where the trophy really is inside the cropped photo (object-fit: cover + object-position), in px
		var img = shot.firstElementChild;
		var focus = function () {
			var cs = getComputedStyle(root), ip = getComputedStyle(img).objectPosition.split(' ');
			var W = shot.clientWidth, H = shot.clientHeight, iw = img.naturalWidth || <?php echo (int) ( $ph['w'] ?? 1800 ); ?>, ih = img.naturalHeight || <?php echo (int) ( $ph['h'] ?? 1013 ); ?>;
			var k = Math.max(W / iw, H / ih), dw = iw * k, dh = ih * k;
			var ox = parseFloat(ip[0]) / 100, oy = parseFloat(ip[1] || '50') / 100;
			var x = parseFloat(cs.getPropertyValue('--fx')) / 100 * dw - (dw - W) * ox, y = parseFloat(cs.getPropertyValue('--fy')) / 100 * dh - (dh - H) * oy;
			root.style.setProperty('--sx', x + 'px'); root.style.setProperty('--sy', y + 'px');
			return { x: x, y: y, w: W, h: H };
		};
		focus(); if (!img.complete) img.addEventListener('load', focus); window.addEventListener('resize', focus);
		if (reduce || !('IntersectionObserver' in window) || !shot.animate) { root.classList.add('is-done'); return; }
		root.classList.add('is-armed'); // closed iris until it is seen
		var opened = false;
		var finish = function () { if (root.classList.contains('is-done')) return; root.classList.remove('is-armed'); root.classList.add('is-open', 'is-done'); shot.style.clipPath = 'none'; };
		var open = function () {
			if (opened) return; opened = true;
			setTimeout(finish, 2400); // safety net: never leave the photo closed (background tab, paused animations)
			var f = focus(), w = f.w, h = f.h, x = f.x, y = f.y;
			var R = Math.hypot(Math.max(x, w - x), Math.max(y, h - y)), at = ' at ' + x + 'px ' + y + 'px)', ease = 'cubic-bezier(.7,0,.2,1)', dur = 1500;
			root.classList.add('is-open');
			var a = shot.animate([{ clipPath: 'circle(0px' + at }, { clipPath: 'circle(' + R + 'px' + at }], { duration: dur, easing: ease, fill: 'both' });
			var z = shot.firstElementChild.animate([{ transform: 'scale(1.18)' }, { transform: 'scale(1)' }], { duration: dur * 1.3, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'both' });
			z.onfinish = function () { z.cancel(); }; // hand the photo back to the slow CSS drift
			ring.style.width = ring.style.height = R * 2 + 'px';
			ring.animate([{ transform: 'translate(' + (x - R) + 'px,' + (y - R) + 'px) scale(0)', opacity: 1 }, { opacity: 1, offset: .72 }, { transform: 'translate(' + (x - R) + 'px,' + (y - R) + 'px) scale(1)', opacity: 0 }], { duration: dur, easing: ease, fill: 'both' });
			a.onfinish = function () { a.cancel(); finish(); };
		};
		// open once a third of the photo is on screen: an observer, plus a plain scroll check and a first look on load
		var seen = function () { var r = stage.getBoundingClientRect(), vh = window.innerHeight || 800; return r.top < vh - r.height * .35 && r.bottom > r.height * .35; };
		var check = function () { if (!opened && seen()) { setTimeout(open, 300); window.removeEventListener('scroll', check); } };
		new IntersectionObserver(function (es, io) { if (es[0].isIntersecting) { io.disconnect(); check(); } }, { threshold: .35 }).observe(stage);
		window.addEventListener('scroll', check, { passive: true });
		window.addEventListener('load', check);
		setTimeout(check, 900);
		// a soft light that follows the pointer over the photo
		if (window.matchMedia('(hover:hover) and (pointer:fine)').matches) {
			stage.addEventListener('pointermove', function (e) { var r = stage.getBoundingClientRect(); stage.style.setProperty('--lx', (e.clientX - r.left) + 'px'); stage.style.setProperty('--ly', (e.clientY - r.top) + 'px'); });
		}
	})();
	</script>
	<?php endif; ?>

	<?php ob_start(); // the toolbar; on a season page with standings it moves under the tables (owner: photo, then the table) ?>
	<div class="toolbar">
		<form action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
			<label class="search-field"><?php echo tg_icon( 'search', 18 ); // phpcs:ignore ?><input type="search" name="s" placeholder="<?php echo $cat ? esc_attr( 'جستجو در «' . $cat->name . '»' ) : 'جستجو در عنوان و متن'; ?>" value="<?php echo esc_attr( $s ); ?>" autocomplete="off" aria-label="جستجو"><button type="submit">جستجو</button></label>
			<?php if ( $cat ) : ?><input type="hidden" name="cat" value="<?php echo (int) $cat->term_id; ?>"><?php endif; ?>
			<?php if ( ! empty( $args['chips'] ) ) : ?>
				<div class="filter-chips">
					<a class="chip<?php echo $top ? '' : ' active'; ?>" href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">همه</a>
					<?php foreach ( tg_filter_cats() as $c ) : ?>
						<a class="chip<?php echo ( $top && $top->term_id === $c->term_id ) ? ' active' : ''; ?>" href="<?php echo esc_url( get_category_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="select-wrap"><select name="sort" aria-label="مرتب‌سازی" data-autosubmit>
				<option value="newest"<?php selected( $sort, 'newest' ); ?>>جدیدترین</option>
				<option value="hits"<?php selected( $sort, 'hits' ); ?>>پربازدیدترین</option>
				<option value="title"<?php selected( $sort, 'title' ); ?>>الفبایی</option>
			</select></div>
		</form>
	</div>

	<?php
	if ( $cat ) {
		// children of this category; a child's number includes its own sub-categories (second row, 2026-11-27)
		$kids = array();
		foreach ( get_categories( array( 'parent' => $cat->term_id, 'hide_empty' => false ) ) as $k ) {
			$n = (int) $k->count;
			foreach ( get_categories( array( 'child_of' => $k->term_id, 'hide_empty' => false ) ) as $g ) { // every level below (2026-11-29)
				$n += (int) $g->count;
			}
			if ( $n ) {
				$kids[] = array( $k, $n, (bool) get_term_children( $k->term_id, 'category' ) );
			}
		}
		if ( $kids ) :
			?>
			<div class="filter-chips" style="margin:-8px 0 20px">
				<?php foreach ( $kids as list( $k, $n, $deep ) ) : ?>
					<a class="chip<?php echo $deep ? ' has-kids' : ''; ?>" href="<?php echo esc_url( get_category_link( $k ) ); ?>"><?php echo esc_html( $k->name ); ?> · <?php echo esc_html( tg_num( $n ) ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php
		endif;
	}
	$toolbar = ob_get_clean();
	// season page with the owner's standings (2026-11-23): table, then the teams in rank order, then everything else
	$season = ( $cat && ! $s && 'newest' === $sort && function_exists( 'tg_season_table' ) ) ? tg_season_table( $cat ) : null;
	if ( ! $season ) {
		echo $toolbar; // phpcs:ignore -- built above
	}
	?>

	<?php
	if ( $season ) :
		$by_post = array();
		foreach ( $season['rows'] as $r ) {
			if ( $r['post'] ) {
				$by_post[ $r['post'] ] = $r;
			}
		}
		$fa = fn( $n ) => ( $n > 0 ? '+' : '' ) . tg_num( $n );
		?>
		<?php $st_bg = ( ! empty( $season['photo']['src'] ) && ! $season['unfinished'] ) ? get_template_directory_uri() . '/assets/img/' . ( $season['photo']['sm'] ?? $season['photo']['src'] ) : ''; ?>
		<section class="season-standings reveal<?php echo $st_bg ? ' has-photo' : ''; ?>" aria-labelledby="stTitle"<?php echo $st_bg ? ' style="--st-bg:url(' . esc_url( $st_bg ) . ')"' : ''; ?>>
			<div class="tg-table-wrap">
				<table class="tg-table st-table">
					<caption id="stTitle">جدول رده‌بندی جام تخت جمشید <?php echo esc_html( tg_fa( $season['year'] ) ); ?><?php echo $season['unfinished'] ? ' <small>(فصل ناتمام)</small>' : ''; // phpcs:ignore ?></caption>
					<thead><tr><th class="num">رده</th><th>تیم</th><th class="num">بازی</th><th class="num">برد</th><th class="num">مساوی</th><th class="num">باخت</th><th class="num">گل زده</th><th class="num">گل خورده</th><th class="num">تفاضل</th><th class="num">امتیاز</th></tr></thead>
					<tbody>
						<?php foreach ( $season['rows'] as $r ) : ?>
						<tr class="<?php echo esc_attr( $r['zone'] ? 'st-' . $r['zone'] : '' ); ?>">
							<td class="num st-rank"><?php echo esc_html( tg_num( $r['rank'] ) ); ?></td>
							<td class="st-team"><?php echo $r['post'] ? '<a href="' . esc_url( get_permalink( $r['post'] ) ) . '">' . esc_html( $r['team'] ) . '</a>' : esc_html( $r['team'] ); // phpcs:ignore ?><?php if ( $r['alias'] ) : ?> <small class="st-alias">(<?php echo esc_html( $r['alias'] ); ?>)</small><?php endif; ?><?php if ( 'champion' === $r['zone'] ) : ?> <span class="st-flag">قهرمان</span><?php endif; ?><?php $cs = function_exists( 'tg_club_of' ) ? tg_club_of( $r['team'] ) : ''; if ( $cs ) : ?><a class="st-club" href="<?php echo esc_url( tg_club_url( $cs ) ); ?>" title="<?php echo esc_attr( 'پروندهٔ باشگاه ' . $r['team'] ); ?>" aria-label="<?php echo esc_attr( 'پروندهٔ باشگاه ' . $r['team'] ); ?>">↗</a><?php endif; ?></td>
							<td class="num"><?php echo esc_html( tg_num( $r['p'] ) ); ?></td>
							<td class="num"><?php echo esc_html( tg_num( $r['w'] ) ); ?></td>
							<td class="num"><?php echo esc_html( tg_num( $r['d'] ) ); ?></td>
							<td class="num"><?php echo esc_html( tg_num( $r['l'] ) ); ?></td>
							<td class="num"><?php echo esc_html( tg_num( $r['gf'] ) ); ?></td>
							<td class="num"><?php echo esc_html( tg_num( $r['ga'] ) ); ?></td>
							<td class="num" dir="ltr"><?php echo esc_html( $fa( $r['gd'] ) ); ?></td>
							<td class="num st-pts"><?php echo esc_html( tg_num( $r['pts'] ) ); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="tbl-swipe" aria-hidden="true">جدول را به چپ بکشید تا همهٔ ستون‌ها دیده شود</p>
			<p class="st-legend"><span class="st-key st-key-champion"></span>قهرمان <span class="st-key st-key-relegated"></span>سقوط</p>
			<?php if ( $season['scorers'] ) : ?>
			<div class="tg-table-wrap st-scorers">
				<table class="tg-table">
					<caption>گلزنان برتر<?php echo $season['partial'] ? ' <small>(در حال تکمیل)</small>' : ''; // phpcs:ignore ?></caption>
					<thead><tr><th class="num">رتبه</th><th>نام</th><th class="num">گل</th><th>باشگاه</th></tr></thead>
					<tbody><?php foreach ( $season['scorers'] as $g ) : ?><?php $pu = function_exists( 'tg_player_url' ) ? tg_player_url( $g[1] ) : ''; $cu = function_exists( 'tg_club_of' ) && tg_club_of( $g[3] ) ? tg_club_url( tg_club_of( $g[3] ) ) : ''; ?><tr><td class="num"><?php echo esc_html( tg_num( $g[0] ) ); ?></td><td><?php echo $pu ? '<a href="' . esc_url( $pu ) . '">' . esc_html( $g[1] ) . '</a>' : esc_html( $g[1] ); // phpcs:ignore ?></td><td class="num"><?php echo esc_html( tg_num( $g[2] ) ); ?></td><td><?php echo $cu ? '<a href="' . esc_url( $cu ) . '">' . esc_html( $g[3] ) . '</a>' : esc_html( $g[3] ); // phpcs:ignore ?></td></tr><?php endforeach; ?></tbody>
				</table>
			</div>
			<?php endif; ?>
		</section>

		<?php echo $toolbar; // phpcs:ignore -- search, filters and sort, under the tables on season pages ?>

		<div class="section-head season-sub"><div><h2 class="section-title">تیم‌های فصل</h2><p class="section-sub">به ترتیب رده در جدول پایانی</p></div></div>
		<div class="cards-grid">
			<?php foreach ( $season['rows'] as $r ) { if ( $r['post'] ) { echo tg_card( $r['post'], ( $r['rank'] <= 3 && ! $season['unfinished'] ? '<b>' . esc_html( tg_rank_label( $r['rank'] ) ) . '</b>' : 'رده ' . esc_html( tg_num( $r['rank'] ) ) ) ); } } // phpcs:ignore ?>
		</div>
		<?php
		$rest = array_filter( $q->posts, fn( $p ) => ! isset( $by_post[ $p->ID ] ) );
		if ( $rest ) :
			?>
		<div class="section-head season-sub"><div><h2 class="section-title">گزارش‌ها و مطالب فصل</h2></div></div>
		<div class="cards-grid"><?php foreach ( $rest as $p ) { echo tg_card( $p ); } // phpcs:ignore ?></div>
		<?php endif; ?>
</div>
		<?php
		return;
	endif;
	?>

	<div class="result-bar"><span><b><?php echo esc_html( tg_num( $q->found_posts ) ); ?></b> مورد یافت شد</span><span><?php echo $s ? esc_html( 'جستجو: «' . $s . '»' ) : ''; ?></span></div>
	<div class="cards-grid">
		<?php
		if ( $q->have_posts() ) {
			foreach ( $q->posts as $p ) {
				echo tg_card( $p ); // phpcs:ignore
			}
		} else {
			echo tg_empty( 'چیزی یافت نشد', 'عبارت دیگری را امتحان کنید یا فیلترها را بردارید.' ); // phpcs:ignore
		}
		?>
	</div>
	<?php tg_pagination( $q ); ?>
</div>
