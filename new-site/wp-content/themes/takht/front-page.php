<?php
/**
 * Front page — a 1350s sports paper: lead story, numbered side column,
 * "on this day" scoreboard, photo columns and a most-read list.
 * A sticky (pinned) post takes the lead slot.
 */
get_header();

$sticky   = get_option( 'sticky_posts' );
$pinned   = $sticky ? get_posts( array( 'post__in' => $sticky, 'numberposts' => 1 ) ) : array();
$rest     = get_posts( array( 'numberposts' => 15, 'post__not_in' => wp_list_pluck( $pinned, 'ID' ) ) );
$latest   = array_slice( array_merge( $pinned, $rest ), 0, 15 );
$main_cat = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 1 ) );
$all_link = $main_cat ? get_category_link( $main_cat[0] ) : home_url( '/' );

$lead = $latest[0] ?? null;
$side = array_slice( $latest, 1, 3 );
$cols = array_slice( $latest, 4, 4 );
$more = array_slice( $latest, 8, 4 );
$otd  = takht_on_this_day();
$now  = new DateTimeImmutable( 'now', wp_timezone() );
list( , $jm, $jd ) = takht_g2j( (int) $now->format( 'Y' ), (int) $now->format( 'n' ), (int) $now->format( 'j' ) );
?>

<?php if ( $lead ) : ?>
<section class="front" aria-label="تیتر اول">
	<article class="lead rise d3">
		<div><span class="kick"><?php echo is_sticky( $lead->ID ) ? 'ویژه' : 'تیتر اول'; ?></span></div>
		<h2><a href="<?php echo esc_url( get_permalink( $lead ) ); ?>"><span class="hl"><?php echo esc_html( get_the_title( $lead ) ); ?></span></a></h2>
		<?php echo takht_thumb( $lead, 'takht-lead', true, true ); // phpcs:ignore ?>
		<p class="standfirst"><?php echo esc_html( takht_excerpt( $lead, 55 ) ); ?></p>
		<div class="foot">
			<span class="meta"><?php echo esc_html( takht_date( $lead ) ); ?> · <?php echo esc_html( takht_fa( takht_reading_minutes( $lead ) ) ); ?> دقیقه مطالعه</span>
			<a class="more" href="<?php echo esc_url( get_permalink( $lead ) ); ?>">ادامه مطلب ←</a>
		</div>
	</article>
	<div class="side">
		<?php foreach ( $side as $i => $p ) : ?>
			<article class="rise d<?php echo (int) $i + 3; ?>">
				<?php if ( 0 === $i ) { echo takht_thumb( $p ); } // phpcs:ignore ?>
				<span class="meta"><?php echo esc_html( takht_date( $p ) ); ?></span>
				<h3><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><span class="hl"><?php echo esc_html( get_the_title( $p ) ); ?></span></a></h3>
				<p><?php echo esc_html( takht_excerpt( $p, 24 ) ); ?></p>
			</article>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $otd ) : ?>
<section class="board reveal" aria-label="در چنین روزی">
	<div>
		<span class="lbl">در چنین روزی</span>
		<div class="digits">
			<span class="digits" dir="ltr" aria-label="<?php echo esc_attr( takht_fa( $jd ) ); ?>">
			<?php foreach ( preg_split( '//u', takht_fa( str_pad( (string) $jd, 2, '0', STR_PAD_LEFT ) ), -1, PREG_SPLIT_NO_EMPTY ) as $d ) : ?>
				<span class="digit" aria-hidden="true"><?php echo esc_html( $d ); ?></span>
			<?php endforeach; ?>
			</span>
			<span class="month"><?php echo esc_html( takht_month_name( $jm ) ); ?></span>
		</div>
	</div>
	<div>
		<h3><a href="<?php echo esc_url( get_permalink( $otd ) ); ?>"><?php echo esc_html( get_the_title( $otd ) ); ?></a></h3>
		<p><?php echo esc_html( takht_excerpt( $otd, 32 ) ); ?></p>
	</div>
	<?php echo takht_thumb( $otd ); // phpcs:ignore ?>
</section>
<?php endif; ?>

<?php
$seasons = takht_seasons();
if ( $seasons ) :
	?>
<section class="reveal" aria-labelledby="h-seasons">
	<div class="sechead"><h2 id="h-seasons">شش فصل جام تخت جمشید</h2></div>
	<nav class="seasons" aria-label="فصل‌های جام تخت جمشید">
		<?php foreach ( $seasons as $s ) : ?>
			<a href="<?php echo esc_url( $s['link'] ); ?>">
				<span class="yr" aria-hidden="true"><?php echo esc_html( $s['short'] ); ?></span>
				<span class="nm">جام <?php echo esc_html( $s['year'] ); ?></span>
				<span class="ct"><?php echo esc_html( takht_num( $s['count'] ) ); ?> مطلب</span>
			</a>
		<?php endforeach; ?>
	</nav>
</section>
<?php endif; ?>

<?php if ( $cols ) : ?>
<section class="reveal" aria-labelledby="h-faces">
	<div class="sechead"><h2 id="h-faces">چهره‌ها و بازی‌ها</h2><a href="<?php echo esc_url( $all_link ); ?>">همه مطالب ←</a></div>
	<div class="cols">
		<?php foreach ( $cols as $p ) : ?>
			<article>
				<?php echo takht_thumb( $p ); // phpcs:ignore ?>
				<span class="meta"><?php echo esc_html( takht_date( $p ) ); ?></span>
				<h3><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><span class="hl"><?php echo esc_html( get_the_title( $p ) ); ?></span></a></h3>
			</article>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php
$popular = takht_popular( 6 );
if ( $popular ) :
	?>
<section class="reveal" aria-labelledby="h-pop">
	<div class="sechead"><h2 id="h-pop">پرخواننده‌ترین‌ها</h2></div>
	<div class="ranked">
		<?php foreach ( $popular as $p ) : ?>
			<a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><div><h3><span class="hl"><?php echo esc_html( get_the_title( $p ) ); ?></span></h3><span class="meta"><?php echo esc_html( takht_num( takht_views( $p ) ) ); ?> بازدید</span></div></a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $more ) : ?>
<section class="reveal" aria-labelledby="h-more">
	<div class="sechead"><h2 id="h-more">تازه‌های دیگر</h2><a href="<?php echo esc_url( $all_link ); ?>">آرشیو کامل ←</a></div>
	<div class="cols">
		<?php foreach ( $more as $p ) : ?>
			<article>
				<span class="meta"><?php echo esc_html( takht_date( $p ) ); ?></span>
				<h3><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><span class="hl"><?php echo esc_html( get_the_title( $p ) ); ?></span></a></h3>
				<p><?php echo esc_html( takht_excerpt( $p, 18 ) ); ?></p>
			</article>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php
get_footer();
