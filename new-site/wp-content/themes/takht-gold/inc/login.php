<?php
/**
 * Login layer (2026-11-17): wp-login.php in the site's own dark-and-gold look.
 *
 * Adapted from the 21st.dev component "Sign In Card" (jatin-yadav05/sign-in-card-2): light beams travelling
 * round the card border, a slow-breathing glow behind it, 3D tilt that follows the pointer, a spinner on submit.
 * Rewritten as plain CSS/JS in the theme's tokens (no React, no framer-motion, no CDN). WordPress's own form,
 * fields and security checks are untouched: this only styles them and adds decoration around them.
 *
 * Loaded by one `require` line in functions.php; dropping that line returns the stock WordPress login screen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'login_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'tg-fonts', $uri . '/assets/css/fonts.css', array(), TG_VERSION );
	wp_enqueue_style( 'tg-type', $uri . '/assets/css/type.css', array( 'tg-fonts' ), TG_VERSION );
	wp_enqueue_style( 'tg-login', $uri . '/assets/css/login.css', array( 'login', 'tg-type' ), TG_VERSION );
	wp_enqueue_script( 'tg-login', $uri . '/assets/js/login.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'tg-login', 'TGLogin', array(
		'title' => 'ورود به پنل',
		'sub'   => get_bloginfo( 'name' ) . ' — رسانهٔ تاریخ ورزش ایران',
	) );
} );

add_action( 'login_head', function () {
	echo '<meta name="theme-color" content="#14100b">' . "\n";
	foreach ( array( 'f0', 'f4' ) as $f ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . "/assets/fonts/$f.woff2" ) );
	}
} );

add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', fn() => get_bloginfo( 'name' ) );

/** Background layers behind the card: glows, grain, pitch lines. Purely decorative. */
add_action( 'login_header', function () {
	echo '<div class="lg-bg" aria-hidden="true"><i class="lg-glow lg-glow-top"></i><i class="lg-glow lg-glow-pulse"></i><i class="lg-glow lg-glow-bottom"></i><i class="lg-spot lg-spot-a"></i><i class="lg-spot lg-spot-b"></i><i class="lg-pitch"></i><i class="lg-grain"></i></div>' . "\n";
} );
