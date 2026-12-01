<?php
/**
 * Template Name: فروشگاه
 *
 * «فروشگاه جام تخت جمشید»: items and settings from inc/shop.php (edited in «پنل ← فروشگاه»), a featured piece,
 * filters, a detail view and a purchase-request form. Nothing is sold online; requests reach «پنل ← فروشگاه ← سفارش‌ها».
 */
get_header();
$s        = tg_shop_settings();
$items    = tg_shop_items();
$kinds    = tg_shop_kinds();
$featured = tg_shop_featured( $items );
$avail    = count( array_filter( $items, fn( $i ) => ! $i['sold'] ) );
$sold     = count( $items ) - $avail;
$counts   = array_count_values( array_column( $items, 'kind' ) );
$contacts = tg_shop_contacts( $s );
?>
<div class="view shop-view">
	<div class="view-head shop-head">
		<div class="breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span>فروشگاه</span></div>
		<span class="shop-eyebrow">Takhte Jamshid Cup · Online Store</span>
		<h1 class="view-title">فروشگاه جام تخت جمشید</h1>
		<p class="view-desc"><?php echo esc_html( $s['intro'] ); ?></p>
		<div class="shop-stats">
			<div><b><?php echo esc_html( tg_num( $avail ) ); ?></b><span>آیتم موجود</span></div>
			<div><b><?php echo esc_html( tg_num( $sold ) ); ?></b><span>فروخته‌شده</span></div>
			<div><b><?php echo esc_html( tg_num( count( $kinds ) ) ); ?></b><span>گونه: نشریه و کتاب</span></div>
		</div>
	</div>

	<?php if ( ! $s['enabled'] ) : ?>
		<div class="shop-closed" role="status"><?php echo tg_shop_bag( 22 ); // phpcs:ignore ?><p><?php echo esc_html( $s['closed_msg'] ); ?></p></div>
	<?php endif; ?>

	<?php if ( $featured ) :
		// 2026-12-01 (owner: the banner was too big and looked empty): a compact «ویترین» — the piece in a lit frame, its
		// specs as chips (the full list stays in «جزئیات»), and three more available pieces beside it.
		$f_specs  = array_slice( $featured['specs'], 0, 4 );
		$f_points = array_slice( $featured['points'], 0, 2 );
		$f_more   = count( $featured['specs'] ) + count( $featured['points'] ) - count( $f_specs ) - count( $f_points );
		$f_others = array_slice( array_values( array_filter( $items, fn( $x ) => ! $x['sold'] && $x['code'] !== $featured['code'] ) ), 0, 3 );
		?>
	<section class="shop-featured is-v2 reveal" data-code="<?php echo esc_attr( $featured['code'] ); ?>" aria-label="آیتم ویژه">
		<button type="button" class="shop-featured-art" data-shop-open aria-label="<?php echo esc_attr( 'جزئیات ' . $featured['title'] ); ?>">
			<span class="sf-beam" aria-hidden="true"></span>
			<span class="sf-frame"><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $featured['img'], 800 ) : $featured['img'] ); ?>" alt="<?php echo esc_attr( $featured['title'] ); ?>" decoding="async"></span>
			<span class="sf-zoom" aria-hidden="true"><?php echo tg_icon( 'maximize', 16 ); // phpcs:ignore ?></span>
		</button>
		<div class="shop-featured-copy">
			<span class="shop-flag">ویترین این هفته · آیتم <?php echo esc_html( tg_fa( $featured['code'] ) ); ?></span>
			<h2><?php echo esc_html( $featured['title'] ); ?></h2>
			<?php if ( $f_specs ) : ?><ul class="sf-chips"><?php foreach ( $f_specs as $x ) : ?><li><span><?php echo esc_html( $x[0] ); ?></span><?php echo esc_html( $x[1] ); ?></li><?php endforeach; ?></ul><?php endif; ?>
			<?php if ( $f_points ) : ?><ul class="shop-points"><?php foreach ( $f_points as $pt ) : ?><li><?php echo esc_html( $pt ); ?></li><?php endforeach; ?></ul><?php endif; ?>
			<?php if ( $f_more > 0 ) : ?><button type="button" class="sf-more" data-shop-open>و <?php echo esc_html( tg_num( $f_more ) ); ?> ویژگی دیگر در جزئیات ←</button><?php endif; ?>
			<div class="shop-featured-foot">
				<?php if ( null === $featured['price'] ) : ?>
					<b class="shop-price is-ask">قیمت با استعلام</b>
				<?php else : ?>
					<b class="shop-price"><?php echo esc_html( tg_shop_money( $featured['price'] ) ); ?> <small>تومان</small></b>
				<?php endif; ?>
				<?php if ( $s['enabled'] ) : ?>
					<?php
					$f_sold = 'sold' === ( $featured['status'] ?? '' );
					$f_held = ! $f_sold && function_exists( 'tg_shop_hold_of' ) && tg_shop_hold_of( $featured['code'] );
					$now    = ! $f_sold && ! $f_held && tg_shop_instant( $featured );
					?>
					<button type="button" class="shop-buy is-lg<?php echo $f_sold || $f_held ? ' is-alt' : ''; ?><?php echo $now ? ' is-now' : ''; ?>" data-shop-order><span class="shop-buy-ico"><?php echo tg_shop_bag( 18, $now ); // phpcs:ignore ?></span><span class="shop-buy-t"><?php echo $f_sold ? 'سراغ مشابهش' : ( $f_held ? 'خبرم کنید' : ( $now ? 'خرید آنی' : 'درخواست خرید' ) ); ?></span></button>
				<?php endif; ?>
				<button type="button" class="btn btn-ghost" data-shop-open>جزئیات</button>
			</div>
		</div>
		<?php if ( $f_others ) : ?>
		<aside class="sf-side" aria-label="در ویترین هم ببینید">
			<b class="sf-side-t">در ویترین هم ببینید</b>
			<?php foreach ( $f_others as $o ) : ?>
				<button type="button" class="sf-mini" data-code="<?php echo esc_attr( $o['code'] ); ?>" data-shop-open>
					<span class="sf-mini-img"><img src="<?php echo esc_url( function_exists( 'tg_img' ) ? tg_img( $o['img'], 240 ) : $o['img'] ); ?>" alt="" loading="lazy" decoding="async"></span>
					<span class="sf-mini-t"><b><?php echo esc_html( $o['title'] ); ?></b><small><?php echo null === $o['price'] ? 'قیمت با استعلام' : esc_html( tg_shop_money( $o['price'] ) ) . ' تومان'; ?></small></span>
				</button>
			<?php endforeach; ?>
		</aside>
		<?php endif; ?>
	</section>
	<?php endif; ?>

	<div class="shop-tools" role="toolbar" aria-label="پالایش آیتم‌ها">
		<div class="filter-chips" id="shopFilters">
			<button type="button" class="chip active" data-f="all" aria-pressed="true">همه <i><?php echo esc_html( tg_num( count( $items ) ) ); ?></i></button>
			<button type="button" class="chip" data-f="avail" aria-pressed="false">موجود <i><?php echo esc_html( tg_num( $avail ) ); ?></i></button>
			<?php foreach ( $kinds as $k => $label ) : if ( empty( $counts[ $k ] ) ) { continue; } ?>
				<button type="button" class="chip" data-f="<?php echo esc_attr( $k ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?> <i><?php echo esc_html( tg_num( $counts[ $k ] ) ); ?></i></button>
			<?php endforeach; ?>
			<?php if ( $sold ) : ?><button type="button" class="chip" data-f="sold" aria-pressed="false">فروخته‌شده <i><?php echo esc_html( tg_num( $sold ) ); ?></i></button><?php endif; ?>
		</div>
	</div>

	<div class="shop-grid" id="shopGrid">
		<?php foreach ( $items as $i => $it ) { echo tg_shop_card( $it, $i < 4 ); } // phpcs:ignore ?>
	</div>
	<p class="shop-empty" id="shopEmpty"<?php echo $items ? ' hidden' : ''; ?>>در این دسته آیتمی نیست.</p>

	<section class="shop-info">
		<div class="shop-how">
			<span class="kicker">خرید چطور انجام می‌شود؟</span>
			<ol>
				<li><b>درخواست بفرستید.</b> روی «درخواست خرید» بزنید و راه تماستان را بنویسید.</li>
				<li><b>با شما تماس می‌گیریم.</b> موجودی و قیمت امروز آیتم را تأیید می‌کنیم.</li>
				<li><b>واریز و ارسال.</b> پس از واریز، آیتم طی ۴۸ تا ۷۲ ساعت با پست سفارشی فرستاده می‌شود.</li>
			</ol>
			<?php if ( $contacts ) : ?>
				<div class="shop-contacts">
					<span>یا مستقیم بپرسید<?php echo '' !== trim( $s['hours'] ) ? ' · ' . esc_html( $s['hours'] ) : ''; ?></span>
					<?php foreach ( $contacts as $c ) : ?><a class="shop-contact is-<?php echo esc_attr( $c[0] ); ?>" href="<?php echo esc_url( $c[3] ); ?>"<?php echo 'phone' === $c[0] || 'email' === $c[0] ? '' : ' target="_blank" rel="noopener"'; ?>><small><?php echo esc_html( $c[1] ); ?></small><bdi><?php echo esc_html( $c[2] ); ?></bdi></a><?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( '' !== trim( $s['price_note'] ) ) : ?><p class="shop-fine"><?php echo esc_html( $s['price_note'] ); ?></p><?php endif; ?>
		</div>
		<?php if ( $s['terms'] ) : ?>
		<div class="shop-terms">
			<span class="kicker">شرایط فروشگاه</span>
			<ul><?php foreach ( $s['terms'] as $t ) : ?><li><?php echo esc_html( $t ); ?></li><?php endforeach; ?></ul>
		</div>
		<?php endif; ?>
	</section>

	<script type="application/json" id="shopData"><?php echo wp_json_encode( tg_shop_payload( $items ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
</div>
<?php
get_footer();
