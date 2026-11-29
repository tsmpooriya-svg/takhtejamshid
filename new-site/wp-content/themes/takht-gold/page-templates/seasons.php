<?php
/**
 * Template Name: فصل‌ها
 */
get_header();
$top = get_term_by( 'slug', 'top-scorers', 'category' );
$scorers = $top ? get_posts( array( 'category' => $top->term_id, 'numberposts' => 60, 'orderby' => 'date', 'order' => 'ASC' ) ) : array();

/*
 * 2026-11-29 (owner): the top scorers by season, first year to last. The articles carry no year (titles are
 * «نام (N گل)»), so each one is matched to its season through inc/seasons.json: same goals and the same name (spaces /
 * half-spaces / Arabic letters ignored; a near spelling counts when nothing matches exactly). Inside a season: most
 * goals first. An article that matches no season stays at the end under «فصل‌های دیگر».
 */
$tg_by_year = array();
if ( $scorers ) {
	$norm  = fn( $s ) => preg_replace( '/[\s\x{200c}]+/u', '', str_replace( array( 'ي', 'ك' ), array( 'ی', 'ک' ), (string) $s ) );
	$table = json_decode( (string) @file_get_contents( get_template_directory() . '/inc/seasons.json' ), true ); // phpcs:ignore
	$table = is_array( $table ) ? $table : array();
	// the owner's own placements, by article title (spaces ignored) → season: «عزیز اسپندار (10 گل)» scored 10 in both
	// 1352 and 1353; this article is the 1353 one (owner, 2026-11-29)
	$tg_own  = array( $norm( 'عزیز اسپندار (10 گل)' ) => '1353' );
	foreach ( $scorers as $p ) {
		$t     = get_the_title( $p );
		$goals = preg_match( '/\(\s*([0-9۰-۹]+)\s*گل\s*\)/u', $t, $m ) ? (int) strtr( $m[1], array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ) ) : 0;
		$name  = $norm( trim( preg_replace( '/\(.*$/u', '', $t ) ) );
		$cands = array(); // year => how sure: 2 = same name, 1 = nearly the same spelling («نظام آزادی» / «نظام‌آبادی»)
		foreach ( $table as $y => $s ) {
			if ( ! is_array( $s ) || empty( $s['scorers'] ) ) {
				continue;
			}
			foreach ( $s['scorers'] as $row ) {
				if ( (int) $row[2] !== $goals ) {
					continue;
				}
				$n = $norm( $row[1] );
				similar_text( $n, $name, $pct );
				$sure = $n === $name ? 2 : ( $pct >= 85 ? 1 : 0 );
				if ( $sure ) {
					$cands[ $y ] = max( $cands[ $y ] ?? 0, $sure );
				}
			}
		}
		if ( ! $cands ) { // goals differ from the table (حبیب شریفی: 8 in the article, 7 in the table): the same name in one season only
			foreach ( $table as $y => $s ) {
				foreach ( ( is_array( $s ) ? ( $s['scorers'] ?? array() ) : array() ) as $row ) {
					if ( $norm( $row[1] ) === $name ) {
						$cands[ $y ] = 1;
					}
				}
			}
			if ( count( $cands ) > 1 ) {
				$cands = array();
			}
		}
		if ( $cands ) {
			$best  = max( $cands );
			$cands = array_keys( array_filter( $cands, fn( $v ) => $v === $best ) );
		}
		$year = $tg_own[ $norm( $t ) ] ?? ( 1 === count( $cands ) ? (string) $cands[0] : 'x' );
		// place inside the season = the row in the owner's table (ties keep the table's order)
		$pos = 99;
		foreach ( ( 'x' !== $year && isset( $table[ $year ]['scorers'] ) ? $table[ $year ]['scorers'] : array() ) as $i => $row ) {
			similar_text( $norm( $row[1] ), $name, $pct );
			if ( $pct >= 85 ) {
				$pos = $i;
				break;
			}
		}
		$tg_by_year[ $year ][] = array( $p, $goals, $pos );
	}
	ksort( $tg_by_year, SORT_STRING ); // 1352 … 1357, then 'x'
	foreach ( $tg_by_year as &$tg_list ) {
		usort( $tg_list, fn( $a, $b ) => ( $b[1] <=> $a[1] ) ?: ( $a[2] <=> $b[2] ) );
	}
	unset( $tg_list );
}
?>
<div class="view">
	<div class="view-head">
		<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span>فصل‌ها</span></div>
		<h1 class="view-title">فصل‌های جام تخت جمشید</h1>
		<p class="view-desc">شش فصل لیگ سراسری فوتبال ایران، از ۱۳۵۲ تا ۱۳۵۷. هر فصل شامل گزارش بازی‌ها و جدول آقای گل‌هاست</p>
	</div>
	<div class="seasons-grid" style="grid-template-columns:repeat(3,1fr)"><?php get_template_part( 'template-parts/seasons' ); ?></div>
	<?php if ( $tg_by_year ) : ?>
		<div class="section-head" style="margin-top:56px"><div><span class="kicker">گلزنان برتر</span><h2 class="section-title">آقای گل‌های هر فصل</h2></div>
			<a class="link-more" href="<?php echo esc_url( get_category_link( $top ) ); ?>">همهٔ آقای گل‌ها <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a></div>
		<?php foreach ( $tg_by_year as $y => $list ) : ?>
			<section class="scorer-year">
				<h3 class="scorer-year-h"><?php echo 'x' === (string) $y ? 'فصل‌های دیگر' : 'جام ' . esc_html( tg_fa( (string) $y ) ); ?><small><?php echo esc_html( tg_num( count( $list ) ) ); ?> گلزن</small></h3>
				<div class="cards-grid"><?php foreach ( $list as $row ) { echo tg_card( $row[0], 'x' !== (string) $y && $row[1] && $row[1] === $list[0][1] ? '<b>آقای گل</b>' : '' ); } // phpcs:ignore -- fixed words ?></div>
			</section>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
<?php
get_footer();
