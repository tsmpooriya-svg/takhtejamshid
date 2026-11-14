<?php
/**
 * Template Name: آرشیو کامل
 *
 * All articles, newest first, with filter chips and sorting.
 */
get_header();
$sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'newest'; // phpcs:ignore
$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 24, 'paged' => max( 1, (int) get_query_var( 'paged' ) ) );
if ( 'hits' === $sort ) {
	$args += array( 'meta_key' => '_takht_hits', 'orderby' => 'meta_value_num', 'order' => 'DESC' );
} elseif ( 'title' === $sort ) {
	$args += array( 'orderby' => 'title', 'order' => 'ASC' );
}
$q = new WP_Query( $args );
get_template_part( 'template-parts/listing', null, array(
	'title' => 'آرشیو کامل',
	'desc'  => 'همهٔ مقاله‌ها، گزارش‌ها و مصاحبه‌های جام تخت جمشید؛ با جستجو، فیلتر و مرتب‌سازی',
	'query' => $q,
	'cat'   => null,
	'chips' => true,
	'crumb' => array( array( 'آرشیو کامل', '' ) ),
) );
get_footer();
