<?php
/**
 * «امروز در تاریخ ورزش ایران» (2026-11-27): on the home page, the archive's articles whose own date falls on today's
 * Jalali day and month (any year). Data: inc/today.json, made by migration/scripts/today_dates.py — one full Jalali date
 * per article: a birth / death date only right after «تولد» / «وفات», an event date only when the title carries the same
 * year. Days with nothing show the next days that have something (up to 10 days ahead). Styles: plus.css «Today».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Today's Jalali [ y, m, d ] in the site's time zone (+ $plus days). */
function tg_today_jalali( $plus = 0 ) {
	$t = current_time( 'timestamp' ) + $plus * DAY_IN_SECONDS; // phpcs:ignore -- site-local date wanted
	return tg_g2j( (int) gmdate( 'Y', $t ), (int) gmdate( 'n', $t ), (int) gmdate( 'j', $t ) );
}

/** Old Joomla id → published WordPress post id, for every id the file names (one query, cached a day). */
function tg_today_posts_map( $jids ) {
	$key = 'tg_today_map_v2_' . md5( implode( ',', $jids ) );
	$map = get_transient( $key );
	if ( false === $map ) {
		global $wpdb;
		$map = array();
		if ( $jids ) {
			$in   = implode( ',', array_map( 'intval', $jids ) );
			$rows = $wpdb->get_results( "SELECT m.meta_value AS jid, p.ID FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_joomla_id' AND m.meta_value IN ($in) AND p.post_type = 'post' AND p.post_status = 'publish'" ); // phpcs:ignore -- integers only
			foreach ( $rows as $r ) {
				$map[ (int) $r->jid ] = (int) $r->ID;
			}
		}
		set_transient( $key, $map, DAY_IN_SECONDS );
	}
	return $map;
}

/**
 * array( 'label' => 'امروز ۶ آذر' | 'در روزهای پیش رو', 'items' => [ { post, y, kind, day, month } ] ) or null.
 */
function tg_today() {
	static $out = false;
	if ( false !== $out ) {
		return $out;
	}
	$out  = null;
	$data = json_decode( (string) @file_get_contents( __DIR__ . '/today.json' ), true ); // phpcs:ignore
	if ( ! is_array( $data ) ) {
		return $out;
	}
	$jids = array();
	foreach ( $data as $k => $list ) {
		if ( '_' !== $k[0] ) {
			foreach ( $list as $x ) {
				$jids[] = (int) $x['jid'];
			}
		}
	}
	$map = tg_today_posts_map( array_values( array_unique( $jids ) ) );
	for ( $plus = 0; $plus <= 10; $plus++ ) {
		list( , $m, $d ) = tg_today_jalali( $plus );
		$key   = sprintf( '%02d-%02d', $m, $d );
		$items = array();
		foreach ( $data[ $key ] ?? array() as $x ) {
			if ( isset( $map[ (int) $x['jid'] ] ) ) {
				$items[] = array( 'post' => $map[ (int) $x['jid'] ], 'y' => (int) $x['y'], 'kind' => $x['kind'] ?? 'event', 'd' => $d, 'm' => $m );
			}
		}
		if ( $items ) {
			list( , $tm, $td ) = tg_today_jalali( 0 );
			$out = array(
				'today' => 0 === $plus,
				'label' => 0 === $plus ? 'امروز، ' . tg_fa( $td ) . ' ' . tg_month( $tm ) : 'در روزهای پیش رو',
				'items' => 0 === $plus ? $items : array_slice( $items, 0, 6 ), // today: every event of the day, shown one at a time
			);
			if ( ! $out['today'] ) { // gather a few more of the coming days
				for ( $more = $plus + 1; $more <= 10 && count( $out['items'] ) < 6; $more++ ) {
					list( , $m2, $d2 ) = tg_today_jalali( $more );
					foreach ( $data[ sprintf( '%02d-%02d', $m2, $d2 ) ] ?? array() as $x ) {
						if ( isset( $map[ (int) $x['jid'] ] ) && count( $out['items'] ) < 6 ) {
							$out['items'][] = array( 'post' => $map[ (int) $x['jid'] ], 'y' => (int) $x['y'], 'kind' => $x['kind'] ?? 'event', 'd' => $d2, 'm' => $m2 );
						}
					}
				}
			}
			return $out;
		}
	}
	return $out;
}

/** «۴۹ سال پیش، ۱۹ آذر ۱۳۵۵» + what kind of day it is. */
function tg_today_line( $x ) {
	list( $ty ) = tg_today_jalali( 0 );
	$ago  = max( 0, $ty - $x['y'] );
	$word = 'birth' === $x['kind'] ? 'زادروز' : ( 'death' === $x['kind'] ? 'سالروز درگذشت' : 'در چنین روزی' );
	return array( $word, tg_fa( $x['d'] ) . ' ' . tg_month( $x['m'] ) . ' ' . tg_fa( $x['y'] ), $ago ? tg_num( $ago ) . ' سال پیش' : 'امسال' );
}

/** The home section (front-page.php prints it right under «تازه‌ترین مطلب»). */
function tg_today_section() {
	$t = tg_today();
	if ( ! $t ) {
		return '';
	}
	ob_start();
	?>
	<?php $n = count( $t['items'] ); ?>
	<section class="section today" id="today" aria-labelledby="todayTitle">
		<div class="today-box reveal" data-today>
			<header class="today-head">
				<span class="today-cal" aria-hidden="true"><b data-today-d><?php echo esc_html( tg_fa( $t['items'][0]['d'] ) ); ?></b><small data-today-m><?php echo esc_html( tg_month( $t['items'][0]['m'] ) ); ?></small></span>
				<div><span class="kicker"><?php echo esc_html( $t['label'] ); ?></span><h2 class="today-title" id="todayTitle">در تاریخ ورزش ایران</h2>
					<?php if ( $t['today'] ) : ?><p class="today-sub"><?php echo esc_html( 1 === $n ? 'رویداد همین روز در آرشیو' : tg_num( $n ) . ' رویداد در همین روز' ); ?></p>
					<?php else : ?><p class="today-sub">امروز رویدادی در آرشیو ثبت نشده؛ نزدیک‌ترین‌ها:</p><?php endif; ?>
				</div>
			</header>
			<div class="today-stage">
				<ol class="today-list">
					<?php foreach ( $t['items'] as $i => $x ) : list( $word, $date, $ago ) = tg_today_line( $x ); $img = tg_image( $x['post'] ); ?>
						<li class="<?php echo 0 === $i ? 'is-on' : ''; ?>" data-d="<?php echo esc_attr( tg_fa( $x['d'] ) ); ?>" data-m="<?php echo esc_attr( tg_month( $x['m'] ) ); ?>"><a href="<?php echo esc_url( get_permalink( $x['post'] ) ); ?>"><span class="today-year" aria-hidden="true"><?php echo esc_html( tg_fa( $x['y'] ) ); ?></span>
							<span class="today-img"><?php if ( $img ) : ?><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $img, 480 ) : $img ); ?>" alt="" loading="lazy" decoding="async"><?php else : ?><?php echo tg_icon( 'cup', 30 ); // phpcs:ignore ?><?php endif; ?></span>
							<span class="today-txt"><small class="is-<?php echo esc_attr( $x['kind'] ); ?>"><?php echo esc_html( $word ); ?>؛ <?php echo esc_html( $ago ); ?></small><b><?php echo esc_html( get_the_title( $x['post'] ) ); ?></b><em><?php echo esc_html( $date ); ?></em><span class="today-go">خواندن مطلب ←</span></span>
						</a></li>
					<?php endforeach; ?>
				</ol>
				<?php if ( $n > 1 ) : ?>
					<div class="today-nav" hidden>
						<button type="button" class="today-btn" data-today-step="-1" aria-label="رویداد قبلی">→</button>
						<span class="today-count" aria-live="polite"><b data-today-i>۱</b> از <?php echo esc_html( tg_fa( $n ) ); ?></span>
						<button type="button" class="today-btn is-next" data-today-step="1"><span>رویداد بعدی</span> ←</button>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
