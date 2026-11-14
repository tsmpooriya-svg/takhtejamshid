<?php
/**
 * Category, tag, date archives and search results — all use the archive listing.
 */
get_header();
global $wp_query;

$cat   = null;
$crumb = array( array( 'آرشیو', tg_url( 'archive' ) ) );
$desc  = '';
if ( is_search() ) {
	$cat_id = (int) get_query_var( 'cat' );
	$cat    = $cat_id ? get_term( $cat_id, 'category' ) : null;
	$s      = get_search_query();
	$title  = '' !== $s ? 'جستجو: «' . $s . '»' : ( $cat ? $cat->name : 'آرشیو کامل' );
	$desc   = $cat ? 'در دستهٔ «' . $cat->name . '»' : '';
	$crumb[] = array( 'جستجو', '' );
} elseif ( is_category() ) {
	$cat   = get_queried_object();
	$title = $cat->name;
	$desc  = $cat->description;
	foreach ( array_reverse( get_ancestors( $cat->term_id, 'category' ) ) as $a ) {
		$t       = get_term( $a, 'category' );
		$crumb[] = array( $t->name, get_category_link( $t ) );
	}
	$crumb[] = array( $cat->name, '' );
	if ( preg_match( '/^season-(13\d\d)$/', $cat->slug, $m ) ) {
		$crumb = array( array( 'فصل‌ها', tg_url( 'seasons' ) ), array( $cat->name, '' ) );
		$desc  = 'گزارش بازی‌ها و تیم‌های فصل ' . tg_fa( $m[1] ) . ' جام تخت جمشید';
	}
} elseif ( is_tag() ) {
	$title   = single_tag_title( '', false );
	$desc    = 'همهٔ مطالب دربارهٔ ' . $title;
	$crumb[] = array( $title, '' );
} else {
	$title   = wp_strip_all_tags( get_the_archive_title() );
	$crumb[] = array( $title, '' );
}

get_template_part( 'template-parts/listing', null, array(
	'title' => $title,
	'desc'  => $desc,
	'query' => $wp_query,
	'cat'   => $cat,
	'chips' => true,
	'crumb' => $crumb,
) );
get_footer();
