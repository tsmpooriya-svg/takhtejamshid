<?php
/**
 * Admin skin (2026-11-17): wp-admin and the toolbar in the site's dark-and-gold identity and its Vazirmatn font.
 *
 * Colours follow the dark token set of the 21st.dev theme "Black Forest Gold" (dobotox; sidebar / card / border /
 * ring / shadow / radius roles), re-tinted to the site's own ink and gold. Pure CSS on WordPress's own markup:
 * nothing in the admin's behaviour changes. The «پنل تخت جمشید» screen keeps its own design, and the block editor
 * keeps WordPress's, so the content-area rules only apply where `tg-skin` is on <body>.
 *
 * Loaded by one `require` line in functions.php; dropping it returns WordPress's default admin look.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tg_admin_font_assets() {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'tg-fonts', $uri . '/assets/css/fonts.css', array(), TG_VERSION );
	wp_enqueue_style( 'tg-admin', $uri . '/assets/css/admin.css', array( 'tg-fonts' ), TG_VERSION . '.2' );
}

add_action( 'admin_enqueue_scripts', 'tg_admin_font_assets', 20 );

// The toolbar on the public site, for logged-in admins.
add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin_bar_showing() ) {
		tg_admin_font_assets();
	}
}, 20 );

add_filter( 'admin_body_class', function ( $classes ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$editor = $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();
	$panel  = $screen && 'toplevel_page_takht-panel' === $screen->id;
	return ( $editor || $panel ) ? $classes : $classes . ' tg-skin';
} );

// Keep the browser chrome dark on mobile while in the admin.
add_action( 'admin_head', function () {
	echo '<meta name="theme-color" content="#0f0c08">' . "\n";
} );
