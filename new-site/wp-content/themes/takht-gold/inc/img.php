<?php
/**
 * Fast photos (2026-11-27): the archive's photos (~1 GB of original JPGs in /images/) are sent at the size each place
 * needs, as WebP. A card 160 px wide on a phone no longer downloads a 1,500 px JPG.
 *
 * tg_img( $src, $w ) gives the address of a copy $w px wide (240 / 480 / 800 / 1200): the cached file
 * uploads/tg-img/<w>/<path>.webp when it exists, otherwise /?tg_img=<path>&w=<w>, which makes that copy once (WordPress's
 * image editor: Imagick or GD), stores it, and sends it. Later pages point straight at the stored file. Never larger than
 * the original; originals are never changed; external addresses are returned unchanged. Article bodies and the
 * lightbox keep the originals.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tg_img_widths() {
	return array( 240, 480, 800, 1200 );
}

/** The local file of an archive / upload photo address ('' when not one of ours). Returns array( rel, path ). */
function tg_img_local( $src ) {
	if ( ! is_string( $src ) || '' === $src ) {
		return null;
	}
	$home = untrailingslashit( home_url() );
	if ( 0 === strpos( $src, $home . '/' ) ) {
		$src = substr( $src, strlen( $home ) );
	}
	if ( '/' !== $src[0] || ( isset( $src[1] ) && '/' === $src[1] ) ) {
		return null;
	}
	$rel = ltrim( rawurldecode( strtok( $src, '?#' ) ), '/' );
	if ( false !== strpos( $rel, '..' ) || ! preg_match( '#^(images|wp-content/uploads|wp-content/themes/[a-z0-9_-]+/assets/img)/[^\0]+\.(jpe?g|png|gif|webp)$#i', $rel ) || 0 === strpos( $rel, 'wp-content/uploads/tg-img/' ) ) {
		return null;
	}
	foreach ( array( ABSPATH . $rel, dirname( ABSPATH ) . '/' . $rel ) as $path ) {
		if ( is_file( $path ) ) {
			return array( $rel, $path );
		}
	}
	return null;
}

function tg_img_cache( $rel, $w ) {
	static $up = null;
	$up = $up ?: wp_upload_dir( null, false );
	$name = 'tg-img/' . (int) $w . '/' . preg_replace( '/\.[a-z]+$/i', '', $rel ) . '.webp';
	return array( $up['basedir'] . '/' . $name, $up['baseurl'] . '/' . str_replace( '%2F', '/', rawurlencode( $name ) ) );
}

/** Address of the photo at about $w px wide. */
function tg_img( $src, $w = 480 ) {
	$loc = tg_img_local( $src );
	if ( ! $loc || ! in_array( (int) $w, tg_img_widths(), true ) ) {
		return $src;
	}
	list( $file, $url ) = tg_img_cache( $loc[0], $w );
	return is_file( $file ) ? $url : add_query_arg( array( 'tg_img' => rawurlencode( $loc[0] ), 'w' => (int) $w ), home_url( '/' ) );
}

/** srcset for the given widths (empty for photos that are not ours). */
function tg_img_srcset( $src, $widths = array( 240, 480, 800 ) ) {
	if ( ! tg_img_local( $src ) ) {
		return '';
	}
	return implode( ', ', array_map( fn( $w ) => tg_img( $src, $w ) . ' ' . $w . 'w', $widths ) );
}

/** <img> attributes: src (middle size) + srcset + sizes. */
function tg_img_attrs( $src, $sizes = '(max-width:700px) 50vw, (max-width:1100px) 33vw, 360px', $widths = array( 240, 480, 800 ) ) {
	$set = tg_img_srcset( $src, $widths );
	if ( '' === $set ) {
		return 'src="' . esc_url( $src ) . '"';
	}
	return 'src="' . esc_url( tg_img( $src, $widths[ (int) floor( count( $widths ) / 2 ) ] ) ) . '" srcset="' . esc_attr( $set ) . '" sizes="' . esc_attr( $sizes ) . '"';
}

/* Making a copy: /?tg_img=<path>&w=<width> */
add_action( 'init', function () {
	if ( ! isset( $_GET['tg_img'], $_GET['w'] ) ) { // phpcs:ignore
		return;
	}
	$w   = (int) $_GET['w']; // phpcs:ignore
	$loc = tg_img_local( '/' . ltrim( rawurldecode( (string) wp_unslash( $_GET['tg_img'] ) ), '/' ) ); // phpcs:ignore
	if ( ! $loc || ! in_array( $w, tg_img_widths(), true ) ) {
		status_header( 404 );
		exit;
	}
	list( $file, $url ) = tg_img_cache( $loc[0], $w );
	if ( ! is_file( $file ) ) {
		wp_mkdir_p( dirname( $file ) );
		$ed = wp_get_image_editor( $loc[1] );
		if ( is_wp_error( $ed ) ) {
			wp_safe_redirect( home_url( '/' . $loc[0] ), 302 ); // no image library: the original
			exit;
		}
		$size = $ed->get_size();
		if ( ! empty( $size['width'] ) && $size['width'] > $w ) {
			$ed->resize( $w, null, false );
		}
		$ed->set_quality( 76 );
		$saved = $ed->save( $file, 'image/webp' );
		if ( is_wp_error( $saved ) || ! is_file( $file ) ) {
			wp_safe_redirect( home_url( '/' . $loc[0] ), 302 ); // WebP not supported here: the original
			exit;
		}
		if ( ! empty( $saved['path'] ) && $saved['path'] !== $file && is_file( $saved['path'] ) ) {
			rename( $saved['path'], $file );
		}
	}
	nocache_headers();
	header_remove( 'Cache-Control' );
	header_remove( 'Expires' );
	header_remove( 'Pragma' );
	status_header( 200 );
	header( 'Content-Type: image/webp' );
	header( 'Content-Length: ' . filesize( $file ) );
	header( 'Cache-Control: public, max-age=31536000, immutable' );
	readfile( $file ); // phpcs:ignore
	exit;
}, 1 );
