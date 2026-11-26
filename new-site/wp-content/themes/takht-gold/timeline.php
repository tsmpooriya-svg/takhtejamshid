<?php
/** /timeline/ — the six years of the Takht Jamshid Cup. Data: inc/timeline.php. */
get_header();
$tl = tg_timeline();
?>
<div class="view tl-view">
	<div class="view-head">
		<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><a href="<?php echo esc_url( tg_url( 'seasons' ) ); ?>">فصل‌ها</a><span class="sep">/</span><span>خط زمانی</span></div>
		<h1 class="view-title">خط زمانی جام تخت جمشید</h1>
		<p class="view-desc">از ۱۳۵۲ تا ۱۳۵۷، سال به سال: قهرمان، نایب‌قهرمان، آقای گل، و مسابقه‌ها و رویدادهایی که تاریخشان در آرشیو آمده است. برای دیدن سال‌های دیگر، نوار را بکشید.</p>
	</div>
	<nav class="tl-years" aria-label="سال‌ها">
		<?php foreach ( $tl as $y => $row ) : ?><button type="button" data-tl-go="<?php echo (int) $y; ?>"><?php echo esc_html( tg_fa( (string) $y ) ); ?></button><?php endforeach; ?>
		<span class="tl-arrows"><button type="button" data-tl-step="1" aria-label="سال‌های قبل">→</button><button type="button" data-tl-step="-1" aria-label="سال‌های بعد">←</button></span>
	</nav>
	<div class="tl-track">
		<div class="tl-rail" aria-hidden="true"></div>
		<?php foreach ( $tl as $y => $row ) : $s = $row['season']; $c = $row['champ']; ?>
			<section class="tl-col" id="tl-<?php echo (int) $y; ?>" aria-labelledby="tly<?php echo (int) $y; ?>">
				<header class="tl-year"><span class="tl-dot" aria-hidden="true"></span><h2 id="tly<?php echo (int) $y; ?>"><?php echo esc_html( tg_fa( (string) $y ) ); ?></h2>
					<?php if ( $s ) : ?><a href="<?php echo esc_url( $s['link'] ); ?>">فصل <?php echo esc_html( array( 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم' )[ $y - 1352 ] ); ?> · <?php echo esc_html( tg_num( $s['n'] ) ); ?> تیم<?php echo $s['unfinished'] ? ' · ناتمام' : ''; ?></a><?php endif; ?></header>
				<?php if ( $c ) : $cs = tg_club_of( $c['team'] ); ?>
					<a class="tl-champ<?php echo $s['unfinished'] ? ' is-unfinished' : ''; ?>" href="<?php echo esc_url( $cs ? tg_club_url( $cs ) : $s['link'] ); ?>">
						<?php if ( $row['photo'] ) : ?><img src="<?php echo esc_url( $row['photo'] ); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
						<span><small><?php echo $s['unfinished'] ? 'صدرنشین هنگام توقف' : 'قهرمان'; ?></small><b><?php echo esc_html( $c['alias'] ?: $c['team'] ); ?></b><em><?php echo esc_html( tg_num( $c['pts'] ) ); ?> امتیاز از <?php echo esc_html( tg_num( $c['p'] ) ); ?> بازی</em></span>
					</a>
				<?php endif; ?>
				<dl class="tl-facts">
					<?php if ( $row['second'] && ! $s['unfinished'] ) : $rs = tg_club_of( $row['second']['team'] ); ?><div><dt>نایب‌قهرمان</dt><dd><?php echo $rs ? '<a href="' . esc_url( tg_club_url( $rs ) ) . '">' . esc_html( $row['second']['alias'] ?: $row['second']['team'] ) . '</a>' : esc_html( $row['second']['team'] ); // phpcs:ignore ?></dd></div><?php endif; ?>
					<?php if ( $row['scorer'] ) : $pu = function_exists( 'tg_player_url' ) ? tg_player_url( $row['scorer'][1] ) : ''; ?><div><dt>آقای گل</dt><dd><?php echo $pu ? '<a href="' . esc_url( $pu ) . '">' . esc_html( $row['scorer'][1] ) . '</a>' : esc_html( $row['scorer'][1] ); // phpcs:ignore ?> <small>(<?php echo esc_html( tg_num( $row['scorer'][2] ) ); ?> گل)</small></dd></div><?php endif; ?>
				</dl>
				<?php if ( $row['events'] ) : ?>
					<ol class="tl-events">
						<?php foreach ( $row['events'] as $e ) : ?><li><time><?php echo esc_html( tg_fa( (string) $e['d'] ) . ' ' . tg_month( $e['m'] ) ); ?></time><a href="<?php echo esc_url( get_permalink( $e['post'] ) ); ?>"><?php echo esc_html( get_the_title( $e['post'] ) ); ?></a></li><?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
</div>
<?php
get_footer();
