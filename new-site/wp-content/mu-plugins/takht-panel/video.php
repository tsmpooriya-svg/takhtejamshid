<?php
/**
 * «پنل ← محتوا ← ویدیوها» (2026-11-18): server side of panel-video.js.
 * Reads and changes the theme's video store (themes/takht-gold/inc/video.php): refresh from the channel, hide /
 * feature a video, add an Aparat link, confirm or reject suggested articles, settings. Required by takht-panel.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function takht_video_ready() {
	return function_exists( 'tg_videos_all' ) && function_exists( 'tg_video_refresh' );
}

add_action( 'rest_api_init', function () {
	$can   = fn() => current_user_can( TAKHT_PANEL_CAP );
	$route = function ( $path, $methods, $cb ) use ( $can ) {
		register_rest_route( 'takht-panel/v1', $path, array( 'methods' => $methods, 'permission_callback' => $can, 'callback' => $cb ) );
	};
	$route( '/videos', 'GET', 'takht_video_get' );
	$route( '/videos/refresh', 'POST', 'takht_video_refresh_now' );
	$route( '/videos/item', 'POST', 'takht_video_item' );
	$route( '/videos/confirm-all', 'POST', 'takht_video_confirm_all' );
	$route( '/videos/settings', 'POST', 'takht_video_save_settings' );
	$route( '/videos/page', 'POST', 'takht_video_make_page' );
	$route( '/videos/playlist', 'POST', 'takht_video_playlist' );
} );

function takht_video_err( $m, $s = 400 ) {
	return new WP_Error( 'takht_video', $m, array( 'status' => $s ) );
}

function takht_video_post_refs( $ids ) {
	$out = array();
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( $p ) {
			$out[] = array( 'id' => $p->ID, 'title' => get_the_title( $p ), 'link' => get_permalink( $p ), 'status' => $p->post_status );
		}
	}
	return $out;
}

function takht_video_get() {
	if ( ! takht_video_ready() ) {
		return array( 'ready' => false );
	}
	$p = get_page_by_path( 'video' );
	return array(
		'ready'    => true,
		'videos'   => array_map( function ( $v ) {
			$v['thumbUrl']  = tg_video_thumb( $v );
			$v['date']      = tg_video_date( $v['published'] );
			$v['postsRef']  = takht_video_post_refs( $v['posts'] );
			$v['suggestRef'] = takht_video_post_refs( $v['suggest'] );
			return $v;
		}, tg_videos_all() ),
		'settings' => array_merge( tg_video_settings(), array( 'api_key' => '' !== trim( tg_video_settings()['api_key'] ) ? '••••••••' . substr( trim( tg_video_settings()['api_key'] ), -4 ) : '' ) ),
		'state'    => get_option( 'takht_video_state', array() ),
		'page'     => $p ? array( 'id' => $p->ID, 'link' => get_permalink( $p ) ) : null,
		'channel'  => tg_video_channel_url(),
		'info'     => function_exists( 'tg_video_channel_info' ) ? tg_video_channel_info() : array(),
		'playlists' => function_exists( 'tg_video_playlists' ) ? array_map( fn( $p ) => array( 'id' => $p['id'], 'title' => $p['title'], 'n' => count( $p['ids'] ), 'hidden' => ! empty( $p['hidden'] ) ), tg_video_playlists( true ) ) : array(),
		'ncomments' => count( (array) get_option( 'takht_video_comments', array() ) ),
		'hasKey'   => '' !== trim( tg_video_settings()['api_key'] ),
	);
}

function takht_video_refresh_now( WP_REST_Request $req ) {
	if ( ! takht_video_ready() ) {
		return takht_video_err( 'قالب سایت (takht-gold) فعال نیست.' );
	}
	$xml    = (string) $req->get_param( 'xml' );
	$bundle = $req->get_param( 'bundle' );
	$admin  = current_user_can( 'manage_options' );
	$r      = tg_video_refresh( $admin ? $xml : '', $admin && is_array( $bundle ) ? $bundle : null );
	if ( is_wp_error( $r ) ) {
		return takht_video_err( $r->get_error_message() );
	}
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'video', 0, 'به‌روزرسانی ویدیوها از کانال (' . $r['added'] . ' تازه)' );
	}
	return array_merge( array( 'ok' => true ), $r, takht_video_get() );
}

/** Change one video: hidden, featured, aparat, posts (confirmed), rejected. */
function takht_video_item( WP_REST_Request $req ) {
	if ( ! takht_video_ready() ) {
		return takht_video_err( 'قالب سایت (takht-gold) فعال نیست.' );
	}
	$id   = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $req['id'] );
	$list = tg_videos_all();
	$hit  = false;
	foreach ( $list as &$v ) {
		if ( $v['id'] !== $id ) {
			continue;
		}
		$hit = true;
		if ( null !== $req['hidden'] ) {
			$v['hidden'] = (bool) $req['hidden'];
		}
		if ( null !== $req['aparat'] ) {
			$a = trim( (string) $req['aparat'] );
			if ( preg_match( '#aparat\.com/v/([A-Za-z0-9]+)#', $a, $m ) ) {
				$a = $m[1];
			}
			$v['aparat'] = preg_replace( '/[^A-Za-z0-9]/', '', $a );
		}
		if ( null !== $req['posts'] ) {
			$v['posts'] = array_values( array_unique( array_filter( array_map( 'intval', (array) $req['posts'] ) ) ) );
		}
		if ( null !== $req['rejected'] ) {
			$v['rejected'] = array_values( array_unique( array_filter( array_map( 'intval', (array) $req['rejected'] ) ) ) );
		}
		$v['suggest'] = array_values( array_diff( $v['suggest'], $v['posts'], $v['rejected'] ) );
	}
	unset( $v );
	if ( ! $hit ) {
		return takht_video_err( 'ویدیو پیدا نشد.', 404 );
	}
	if ( null !== $req['featured'] ) {
		foreach ( $list as &$v ) {
			$v['featured'] = $req['featured'] && $v['id'] === $id;
		}
		unset( $v );
	}
	update_option( 'takht_videos', $list, false );
	return takht_video_get();
}

function takht_video_confirm_all() {
	if ( ! takht_video_ready() ) {
		return takht_video_err( 'قالب سایت (takht-gold) فعال نیست.' );
	}
	$list = tg_videos_all();
	$n    = 0;
	foreach ( $list as &$v ) {
		$n          += count( $v['suggest'] );
		$v['posts']   = array_values( array_unique( array_merge( $v['posts'], $v['suggest'] ) ) );
		$v['suggest'] = array();
	}
	unset( $v );
	update_option( 'takht_videos', $list, false );
	if ( function_exists( 'takht_log' ) ) {
		takht_log( 'video', 0, 'تأیید ' . $n . ' پیوند ویدیو و مقاله' );
	}
	return array_merge( array( 'confirmed' => $n ), takht_video_get() );
}

function takht_video_save_settings( WP_REST_Request $req ) {
	if ( ! takht_video_ready() ) {
		return takht_video_err( 'قالب سایت (takht-gold) فعال نیست.' );
	}
	$in  = (array) $req->get_param( 'settings' );
	$cur = tg_video_settings();
	$new = $cur;
	foreach ( $cur as $k => $v ) {
		if ( ! array_key_exists( $k, $in ) ) {
			continue;
		}
		$x = wp_unslash( $in[ $k ] );
		if ( is_bool( $v ) ) {
			$new[ $k ] = (bool) $x;
		} elseif ( 'home_count' === $k ) {
			$new[ $k ] = min( 12, max( 3, (int) $x ) );
		} elseif ( 'api_key' === $k ) {
			$x = trim( (string) $x );
			if ( 0 === strpos( $x, '••' ) ) {
				continue; // masked: unchanged
			}
			$new[ $k ] = preg_replace( '/[^A-Za-z0-9_-]/', '', $x );
		} elseif ( 'channel_id' === $k ) {
			$x         = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $x );
			$new[ $k ] = 0 === strpos( $x, 'UC' ) && 24 === strlen( $x ) ? $x : $cur[ $k ];
		} elseif ( in_array( $k, array( 'note', 'intro' ), true ) ) {
			$new[ $k ] = sanitize_textarea_field( (string) $x );
		} else {
			$new[ $k ] = sanitize_text_field( (string) $x );
		}
	}
	update_option( 'takht_video_settings', $new, false );
	$out = tg_video_settings();
	$out['api_key'] = '' !== trim( $out['api_key'] ) ? '••••••••' . substr( trim( $out['api_key'] ), -4 ) : ''; // the key never goes back to the browser
	return array( 'ok' => true, 'settings' => $out );
}

/** Show or hide one playlist tab on the cinema page. */
function takht_video_playlist( WP_REST_Request $req ) {
	$id  = sanitize_text_field( (string) $req['id'] );
	$all = function_exists( 'tg_video_playlists' ) ? tg_video_playlists( true ) : array();
	foreach ( $all as &$p ) {
		if ( $p['id'] === $id ) {
			$p['hidden'] = (bool) $req['hidden'];
		}
	}
	unset( $p );
	update_option( 'takht_video_playlists', $all, false );
	return takht_video_get();
}

function takht_video_make_page() {
	$p = get_page_by_path( 'video' );
	if ( ! $p ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'video', 'post_title' => 'سینمای تخت جمشید' ), true );
		if ( is_wp_error( $id ) ) {
			return takht_video_err( 'ساختن برگه ممکن نشد.' );
		}
		update_post_meta( $id, '_wp_page_template', 'page-templates/video.php' );
	} elseif ( 'publish' !== $p->post_status ) {
		wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish' ) );
	}
	return takht_video_get();
}
