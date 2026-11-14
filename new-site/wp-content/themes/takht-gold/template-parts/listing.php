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
		$kids = get_categories( array( 'parent' => $cat->term_id, 'hide_empty' => true ) );
		if ( $kids ) :
			?>
			<div class="filter-chips" style="margin:-8px 0 20px">
				<?php foreach ( $kids as $k ) : ?>
					<a class="chip" href="<?php echo esc_url( get_category_link( $k ) ); ?>"><?php echo esc_html( $k->name ); ?> · <?php echo esc_html( tg_num( $k->count ) ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php
		endif;
	}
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
