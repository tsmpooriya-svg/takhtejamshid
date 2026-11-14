<?php
/**
 * Plugin Name: Takht — Joomla redirects
 * Description: 301-redirects old Joomla 2.5 URLs (index.php?option=com_content&...) to the new WordPress posts and categories. Kept as a must-use plugin so it survives theme changes.
 * Version: 1.0.0
 *
 * Imported posts carry post meta `_joomla_id`; imported categories carry term meta `_joomla_cat_id`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'takht_joomla_redirect', 1 );

function takht_joomla_redirect() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only GET routing.
	$option = isset( $_GET['option'] ) ? sanitize_key( wp_unslash( $_GET['option'] ) ) : '';
	$itemid = isset( $_GET['Itemid'] ) ? absint( $_GET['Itemid'] ) : 0;
	if ( '' === $option && ! $itemid ) {
		return;
	}
	$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
	// Joomla ids may look like "123:some-alias".
	$id = isset( $_GET['id'] ) ? absint( strtok( (string) wp_unslash( $_GET['id'] ), ':' ) ) : 0;
	// phpcs:enable

	$target = '';

	if ( 'com_content' === $option && 'article' === $view && $id ) {
		$target = takht_joomla_post_url( $id );
	} elseif ( 'com_content' === $option && in_array( $view, array( 'category', 'section' ), true ) && $id ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => 1,
				'meta_key'   => '_joomla_cat_id',
				'meta_value' => $id,
			)
		);
		if ( $terms && ! is_wp_error( $terms ) ) {
			$target = get_category_link( $terms[0] );
		}
	} elseif ( 'com_k2' === $option ) {
		// K2 only ever held template demo text and injected spam: tell search engines it is gone.
		status_header( 410 );
		nocache_headers();
		echo '<!doctype html><meta charset="utf-8"><title>410</title><p>این صفحه برای همیشه حذف شده است.</p>';
		exit;
	} elseif ( 'com_search' === $option || 'com_finder' === $option ) {
		$q      = isset( $_GET['searchword'] ) ? sanitize_text_field( wp_unslash( $_GET['searchword'] ) ) : ( isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '' ); // phpcs:ignore
		$target = add_query_arg( 's', rawurlencode( $q ), home_url( '/' ) );
	}

	if ( ! $target && ( $option || $itemid ) ) {
		$target = home_url( '/' ); // unknown component / menu item: send to the front page rather than a 404.
	}

	if ( $target ) {
		wp_safe_redirect( $target, 301, 'Takht Joomla redirects' );
		exit;
	}
}

function takht_joomla_post_url( $joomla_id ) {
	$cache = wp_cache_get( 'j' . $joomla_id, 'takht_redirects' );
	if ( false !== $cache ) {
		return $cache;
	}
	$posts = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_key'    => '_joomla_id',
			'meta_value'  => (string) $joomla_id,
		)
	);
	$url = $posts ? get_permalink( $posts[0] ) : '';
	wp_cache_set( 'j' . $joomla_id, $url, 'takht_redirects', HOUR_IN_SECONDS );
	return $url;
}
