<?php
/**
 * Fixed nav, mobile menu and search overlay — same markup and classes as the static site.
 */
$tg_sec   = tg_section();
$tg_stats = tg_stats();
$tg_shop  = function_exists( 'tg_shop_in_nav' ) && tg_shop_in_nav();
$tg_vid   = function_exists( 'tg_video_in_nav' ) && tg_video_in_nav();
$tg_links = array(
	'home'    => array( 'خانه', '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>' ),
	'archive' => array( 'آرشیو', '<rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v12h14V8"/><path d="M10 12h4"/>' ),
	'seasons' => array( 'فصل‌ها', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 9h18M8 3v4M16 3v4"/>' ),
	'legends' => array( 'چهره‌ها', '<path d="m12 3 2.6 5.6 6 .7-4.4 4.2 1.2 6L12 16.9 6.6 19.5l1.2-6L3.4 9.3l6-.7L12 3Z"/>' ),
	'gallery' => array( 'گالری', '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 17 4.5-4.5 3 3L16 11l4 4"/>' ),
	'about'   => array( 'درباره', '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>' ),
);
$tg_tree  = array_values( array_filter( tg_cat_tree(), fn( $c ) => 'archive' !== $c['slug'] ) );
$tg_rest  = current( array_filter( tg_cat_tree(), fn( $c ) => 'archive' === $c['slug'] ) );
$tg_cup = '<svg viewBox="0 0 32 32" width="%1$d" height="%1$d"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php $tg_img = get_template_directory_uri() . '/assets/img/'; ?>
<div class="lux-curtain" aria-hidden="true">
	<div class="lc-stage">
		<div class="lc-art">
			<div class="lc-tile" style="--lc-bg:url('<?php echo esc_url( $tg_img . 'loader-bg.webp' ); ?>')">
				<span class="lc-bg"></span><span class="lc-glow"></span>
				<svg class="lc-frame" viewBox="0 0 100 100"><defs><linearGradient id="lcGold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fbe7a6"/><stop offset=".45" stop-color="#d8b24a"/><stop offset="1" stop-color="#8a6420"/></linearGradient></defs><rect x="1" y="1" width="98" height="98" rx="16" pathLength="100"/></svg>
			</div>
			<div class="lc-fly"><img class="lc-cup" src="<?php echo esc_url( $tg_img . 'trophy.webp' ); ?>" width="514" height="946" alt="" fetchpriority="high"><span class="lc-shine" style="--lc-cup:url('<?php echo esc_url( $tg_img . 'trophy.webp' ); ?>')"></span></div>
		</div>
		<b class="lc-name"><?php bloginfo( 'name' ); ?></b>
		<i class="lc-line"></i>
		<small class="lc-sub">نخستین رسانهٔ تخصصی تاریخ ورزش ایران · تأسیس ۱۳۹۱</small>
	</div>
</div>
<div class="pitch-bg" aria-hidden="true"></div>
<a class="skip-link" href="#main">پرش به محتوا</a>

<header class="nav" id="nav">
	<div class="nav-inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?> - خانه">
			<span class="brand-mark has-img" aria-hidden="true"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/brand-mark.png' ); ?>" alt="" width="44" height="44" decoding="async"></span>
			<span class="brand-text"><b><?php bloginfo( 'name' ); ?></b><small>رسانهٔ تاریخ ورزش ایران</small></span>
		</a>
		<nav class="nav-links" aria-label="ناوبری اصلی">
			<?php foreach ( $tg_links as $k => $l ) : ?>
				<a href="<?php echo esc_url( tg_url( $k ) ); ?>"<?php echo $tg_sec === $k ? ' class="active" aria-current="page"' : ''; ?>><?php echo esc_html( $l[0] ); ?></a>
				<?php if ( 'home' === $k && $tg_tree ) : ?>
					<a href="<?php echo esc_url( home_url( '/#topics' ) ); ?>" class="nav-cats" id="navCats" role="button" aria-haspopup="true" aria-expanded="false" aria-controls="navMega">دسته‌ها <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></a>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( $tg_shop ) : ?><a href="<?php echo esc_url( tg_shop_url() ); ?>" class="nav-shop<?php echo is_page( 'shop' ) ? ' active' : ''; ?>"<?php echo is_page( 'shop' ) ? ' aria-current="page"' : ''; ?>><?php echo tg_shop_bag( 15 ); // phpcs:ignore ?>فروشگاه<i aria-hidden="true"></i></a><?php endif; ?>
		</nav>
		<div class="nav-actions">
			<?php if ( $tg_vid ) : ?><a class="icon-btn nav-vid<?php echo is_page( 'video' ) ? ' active' : ''; ?>" href="<?php echo esc_url( tg_video_url() ); ?>" aria-label="ویدیوها" title="ویدیوها"><?php echo tg_video_play_icon( 18 ); // phpcs:ignore ?></a><?php endif; ?>
			<?php if ( function_exists( 'tg_random_url' ) ) : ?><a class="icon-btn rd-random" href="<?php echo esc_url( tg_random_url() ); ?>" rel="nofollow" aria-label="یک مقالهٔ تصادفی" title="یک مقالهٔ تصادفی"><?php echo tg_reader_icon( 'shuffle', 20 ); // phpcs:ignore ?></a><?php endif; ?>
			<?php echo function_exists( 'tg_acc_nav_button' ) ? tg_acc_nav_button() : ''; // phpcs:ignore ?>
			<a class="icon-btn" id="searchBtn" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" aria-label="جستجو در آرشیو" role="button"><?php echo tg_icon( 'search', 20 ); // phpcs:ignore ?></a>
			<button class="icon-btn menu-toggle" id="menuToggle" aria-label="منو" aria-expanded="false" aria-controls="mobileMenu"><span></span><span></span><span></span></button>
		</div>
	</div>
	<?php if ( $tg_tree ) : ?>
	<div class="nav-mega" id="navMega" role="region" aria-label="همهٔ دسته‌های آرشیو" inert>
		<div class="nav-mega-inner">
			<?php $tg_topics = function_exists( 'tg_archive_tree_topics' ) ? tg_archive_tree_topics() : array(); ?>
			<?php if ( $tg_topics ) : ?>
			<div class="nm-tabs" role="tablist" aria-label="نمای دسته‌ها"><i class="nm-tabs-pill" aria-hidden="true"></i>
				<button type="button" role="tab" aria-selected="true" data-nm-tab="cats">دسته‌های آرشیو</button>
				<?php foreach ( $tg_topics as $i => $t ) : ?><button type="button" role="tab" aria-selected="false" data-nm-tab="<?php echo (int) $i; ?>"><?php echo esc_html( $t ); ?></button><?php endforeach; ?>
				<span class="nm-tabs-note">فهرست تاریخی</span>
			</div>
			<div class="atree" data-atree hidden></div>
			<?php endif; ?>
			<div class="nav-mega-cols">
				<?php foreach ( $tg_tree as $c ) : ?>
					<div class="nm-group">
						<a class="nm-main" href="<?php echo esc_url( $c['link'] ); ?>"><b><?php echo esc_html( $c['name'] ); ?></b><span><?php echo esc_html( tg_num( $c['total'] ) ); ?></span></a>
						<?php foreach ( $c['kids'] as $kid ) : ?>
							<a class="nm-sub<?php echo empty( $kid['kids'] ) ? '' : ' has-kids'; ?>" href="<?php echo esc_url( $kid['link'] ); ?>"><?php echo esc_html( $kid['name'] ); ?><span><?php echo esc_html( tg_num( $kid['count'] ) ); ?></span></a>
							<?php if ( ! empty( $kid['kids'] ) ) : // second row of sub-categories (2026-11-27) ?>
								<div class="nm-sub2"><?php foreach ( $kid['kids'] as $g ) : ?><a href="<?php echo esc_url( $g['link'] ); ?>"><?php echo esc_html( $g['name'] ); ?><span><?php echo esc_html( tg_num( $g['count'] ) ); ?></span></a><?php endforeach; ?></div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="nav-mega-foot">
				<a href="<?php echo esc_url( tg_url( 'archive' ) ); ?>">همهٔ <?php echo esc_html( tg_num( $tg_stats['articles'] ) ); ?> مقاله در آرشیو کامل <?php echo tg_icon( 'arrow' ); // phpcs:ignore ?></a>
				<?php if ( $tg_rest ) : ?><a href="<?php echo esc_url( $tg_rest['link'] ); ?>"><?php echo esc_html( tg_num( $tg_rest['total'] ) ); ?> مقالهٔ دیگر در «<?php echo esc_html( $tg_rest['name'] ); ?>»</a><?php endif; ?>
			</div>
		</div>
	</div>
	<?php endif; ?>
</header>

<div class="mobile-menu" id="mobileMenu" aria-hidden="true" inert>
	<div class="mm-head">
		<span class="brand-mark gold has-img" aria-hidden="true"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/brand-mark.png' ); ?>" alt="" width="48" height="48" decoding="async"></span>
		<div class="mm-head-text"><b><?php bloginfo( 'name' ); ?></b><small>نخستین رسانهٔ تخصصی تاریخ ورزش ایران · تأسیس ۱۳۹۱</small></div>
	</div>
	<nav class="mobile-links" aria-label="ناوبری موبایل">
		<?php foreach ( $tg_links as $k => $l ) : ?>
			<a href="<?php echo esc_url( tg_url( $k ) ); ?>"<?php echo $tg_sec === $k ? ' class="active"' : ''; ?>>
				<span class="mm-ico"><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><?php echo $l[1]; // phpcs:ignore ?></svg></span>
				<span class="mm-label"><?php echo esc_html( $l[0] ); ?></span>
				<span class="mm-arrow"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m14 6-6 6 6 6"/></svg></span>
			</a>
		<?php endforeach; ?>
		<?php if ( $tg_vid ) : ?>
			<a href="<?php echo esc_url( tg_video_url() ); ?>"<?php echo is_page( 'video' ) ? ' class="active"' : ''; ?>>
				<span class="mm-ico"><?php echo tg_video_play_icon( 20 ); // phpcs:ignore ?></span>
				<span class="mm-label">ویدیوها</span>
				<span class="mm-arrow"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m14 6-6 6 6 6"/></svg></span>
			</a>
		<?php endif; ?>
		<?php if ( function_exists( 'tg_acc_url' ) ) : ?>
			<a href="<?php echo esc_url( tg_acc_url() ); ?>" class="mm-acc<?php echo function_exists( 'tg_is_account' ) && tg_is_account() ? ' active' : ''; ?>"<?php echo is_user_logged_in() ? '' : ' data-acc-open'; ?>>
				<span class="mm-ico"><?php echo is_user_logged_in() ? tg_acc_avatar( wp_get_current_user(), 26, false ) : tg_acc_icon( 'account', 21 ); // phpcs:ignore ?></span>
				<span class="mm-label"><?php echo is_user_logged_in() ? esc_html( 'حساب من (' . wp_get_current_user()->display_name . ')' ) : 'ورود / ثبت‌نام'; ?></span>
				<span class="mm-arrow"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m14 6-6 6 6 6"/></svg></span>
			</a>
		<?php endif; ?>
		<?php if ( $tg_shop ) : ?>
			<a href="<?php echo esc_url( tg_shop_url() ); ?>" class="mm-shop<?php echo is_page( 'shop' ) ? ' active' : ''; ?>">
				<span class="mm-ico"><?php echo tg_shop_bag( 21 ); // phpcs:ignore ?></span>
				<span class="mm-label">فروشگاه <em>تازه</em></span>
				<span class="mm-arrow"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m14 6-6 6 6 6"/></svg></span>
			</a>
		<?php endif; ?>
	</nav>
	<?php if ( ! empty( $tg_topics ) ) : ?>
	<div class="mm-tree">
		<span class="mm-cats-title">فهرست تاریخی</span>
		<div class="mm-tree-tabs" role="tablist" aria-label="فهرست تاریخی"><?php foreach ( $tg_topics as $i => $t ) : ?><button type="button" role="tab" aria-selected="false" data-mm-tab="<?php echo (int) $i; ?>"><?php echo esc_html( $t ); ?></button><?php endforeach; ?></div>
		<div class="atree atree-m" data-atree hidden></div>
	</div>
	<?php endif; ?>
	<?php if ( $tg_tree ) : ?>
	<div class="mm-cats">
		<span class="mm-cats-title">دسته‌های آرشیو</span>
		<?php foreach ( $tg_tree as $c ) : ?>
			<?php if ( $c['kids'] ) : ?>
				<details>
					<summary><b><?php echo esc_html( $c['name'] ); ?></b><span><?php echo esc_html( tg_num( $c['total'] ) ); ?></span></summary>
					<div class="mm-cats-list">
						<a href="<?php echo esc_url( $c['link'] ); ?>">همهٔ «<?php echo esc_html( $c['name'] ); ?>»</a>
						<?php foreach ( $c['kids'] as $kid ) : ?>
							<?php if ( empty( $kid['kids'] ) ) : ?><a href="<?php echo esc_url( $kid['link'] ); ?>"><?php echo esc_html( $kid['name'] ); ?> <span><?php echo esc_html( tg_num( $kid['count'] ) ); ?></span></a>
							<?php else : // second row of sub-categories (2026-11-27) ?>
								<details class="mm-sub2"><summary><?php echo esc_html( $kid['name'] ); ?> <span><?php echo esc_html( tg_num( $kid['count'] ) ); ?></span></summary>
									<div class="mm-sub2-list"><a href="<?php echo esc_url( $kid['link'] ); ?>">همهٔ «<?php echo esc_html( $kid['name'] ); ?>»</a><?php foreach ( $kid['kids'] as $g ) : ?><a href="<?php echo esc_url( $g['link'] ); ?>"><?php echo esc_html( $g['name'] ); ?> <span><?php echo esc_html( tg_num( $g['count'] ) ); ?></span></a><?php endforeach; ?></div>
								</details>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</details>
			<?php else : ?>
				<a class="mm-cats-solo" href="<?php echo esc_url( $c['link'] ); ?>"><b><?php echo esc_html( $c['name'] ); ?></b><span><?php echo esc_html( tg_num( $c['total'] ) ); ?></span></a>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<div class="mm-foot">
		<button class="mm-search" id="mmSearch"><?php echo tg_icon( 'search', 19 ); // phpcs:ignore ?> جستجو در آرشیو</button>
		<?php if ( function_exists( 'tg_random_url' ) ) : ?><a class="mm-random" href="<?php echo esc_url( tg_random_url() ); ?>" rel="nofollow"><?php echo tg_reader_icon( 'shuffle', 19 ); // phpcs:ignore ?> یک مقالهٔ تصادفی</a><?php endif; ?>
		<div class="mm-stats"><span><b><?php echo esc_html( tg_num( $tg_stats['articles'] ) ); ?></b> مقاله</span><span><b><?php echo esc_html( tg_num( $tg_stats['photos'] ) ); ?></b> عکس</span><span><b><?php echo esc_html( tg_num( $tg_stats['seasons'] ) ); ?></b> فصل</span></div>
	</div>
</div>

<div class="search-overlay" id="searchOverlay" aria-hidden="true" role="dialog" aria-label="جستجو" inert>
	<div class="search-panel">
		<form class="search-bar" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
			<?php echo tg_icon( 'search', 22 ); // phpcs:ignore ?>
			<input type="search" name="s" id="searchInput" placeholder="جستجو در مقاله‌ها، صفحه‌ها و دسته‌ها" autocomplete="off" aria-label="عبارت جستجو" role="combobox" aria-expanded="false" aria-controls="searchResults" aria-autocomplete="list">
			<button type="button" class="search-close" id="searchClose" aria-label="بستن"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
		</form>
		<div class="search-meta" id="searchMeta" aria-live="polite">نام بازیکن، تیم یا سال را تایپ کنید</div>
		<div class="search-body">
			<div class="search-results" id="searchResults" role="listbox" aria-label="نتیجه‌ها"></div>
			<div class="search-preview" id="searchPreview" aria-hidden="true"></div>
		</div>
		<div class="search-foot" aria-hidden="true">
			<span><kbd>↑</kbd><kbd>↓</kbd> جابه‌جایی</span><span><kbd>Enter</kbd> باز کردن</span><span><kbd>Esc</kbd> بستن</span><span class="sf-open"><kbd>Ctrl</kbd><kbd>K</kbd> جستجو از هر صفحه</span>
		</div>
	</div>
</div>

<main id="main">
