<?php
/**
 * Guard layer (2026-11-17, owner's request): makes copying text and saving photos harder for visitors.
 *
 * No selection of page text, copy / cut blocked, no right-click menu, no image drag, no long-press "save image"
 * on phones, Ctrl+S / Ctrl+U / Ctrl+P blocked and a print stylesheet that prints a notice instead of the page.
 * Form fields (search, report form, comments) keep normal copy / paste. This is a deterrent only: anyone who
 * opens the browser's developer tools or takes a screenshot can still get the content.
 *
 * Logged-in editors are exempt, so the owner can still copy from the site. `?tg_guard=1` forces it on for testing.
 * Loaded by one `require` line in functions.php; dropping that line unloads it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tg_guard_on() {
	if ( is_admin() ) {
		return false;
	}
	if ( isset( $_GET['tg_guard'] ) && '1' === $_GET['tg_guard'] ) {
		return true;
	}
	return ! current_user_can( 'edit_posts' );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! tg_guard_on() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'tg-guard', $uri . '/assets/css/guard.css', array( 'tg-wp' ), '1.1' );
	wp_enqueue_script( 'tg-guard', $uri . '/assets/js/guard.js', array(), '1.1', array( 'strategy' => 'defer', 'in_footer' => true ) );
}, 30 );

add_filter( 'body_class', function ( $c ) {
	if ( tg_guard_on() ) {
		$c[] = 'tg-guard';
	}
	return $c;
} );
