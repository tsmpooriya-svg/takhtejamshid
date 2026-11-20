<?php
/**
 * Backups (2026-11-20, owner's go-ahead): the site's own automatic backups, independent of the host.
 *
 *  - every day: the WordPress database (only this site's tables, prefix $wpdb->prefix) as db-YYYY-MM-DD-HHMM.sql.gz
 *  - every week: wp-content (theme, mu-plugins, uploads; no cache) as files-YYYY-MM-DD-HHMM.zip
 *  - kept: the newest 14 database files and 6 file archives; older ones are removed automatically
 *  - where: OUTSIDE the public folder (/home/<account>/takht-backups) when the account's home is writable, otherwise in
 *    wp-content/uploads/takht-backups-<random> closed with "Deny from all" + an empty index.php
 *  - panel «فنی ← پشتیبان‌ها» (developers): list, back up now, download (streamed through admin-post with a nonce)
 *
 * Restore: import the .sql.gz file in phpMyAdmin (or `gunzip < file | mysql …`); unzip the files archive over wp-content.
 * The photos in /images (~1 GB, shared with the old site) are not part of these archives.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TAKHT_BK_KEEP_DB    = 14;
const TAKHT_BK_KEEP_FILES = 6;

function takht_bk_dir() {
	static $dir = null;
	if ( null !== $dir ) {
		return $dir;
	}
	$home = dirname( rtrim( ABSPATH, '/' ), 2 ); // /home/<account> when WordPress lives in public_html/<folder>
	if ( $home && '/' !== $home && @is_writable( $home ) && false === strpos( $home, 'public_html' ) ) { // phpcs:ignore
		$dir = $home . '/takht-backups';
	} else {
		$key = get_option( 'takht_bk_key' );
		if ( ! $key ) {
			$key = wp_generate_password( 16, false );
			update_option( 'takht_bk_key', $key, false );
		}
		$dir = WP_CONTENT_DIR . '/uploads/takht-backups-' . $key;
	}
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		@file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
		@file_put_contents( $dir . '/index.php', "<?php // silence\n" ); // phpcs:ignore
	}
	return $dir;
}

/** The database, table by table, row chunks of 300, straight into a gzip stream (memory stays small). */
function takht_bk_db() {
	global $wpdb;
	@set_time_limit( 600 ); // phpcs:ignore
	$file = takht_bk_dir() . '/db-' . wp_date( 'Y-m-d-Hi' ) . '.sql.gz';
	$gz   = gzopen( $file . '.part', 'wb6' );
	if ( ! $gz ) {
		return new WP_Error( 'takht_bk', 'پوشهٔ پشتیبان قابل نوشتن نیست.' );
	}
	gzwrite( $gz, "-- takhtejamshidcup.com database backup\n-- " . wp_date( 'Y-m-d H:i:s' ) . " · WordPress " . get_bloginfo( 'version' ) . " · prefix {$wpdb->prefix}\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n" );
	$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
	$rows   = 0;
	foreach ( $tables as $t ) {
		$create = $wpdb->get_row( "SHOW CREATE TABLE `$t`", ARRAY_N ); // phpcs:ignore
		gzwrite( $gz, "DROP TABLE IF EXISTS `$t`;\n" . $create[1] . ";\n\n" );
		$offset = 0;
		do {
			$data = $wpdb->get_results( "SELECT * FROM `$t` LIMIT $offset, 300", ARRAY_A ); // phpcs:ignore
			if ( $data ) {
				$cols = '`' . implode( '`,`', array_keys( $data[0] ) ) . '`';
				$vals = array();
				foreach ( $data as $r ) {
					// esc_sql() hides every "%" behind a random placeholder: put the real "%" back for the file
					$vals[] = '(' . implode( ',', array_map( fn( $v ) => null === $v ? 'NULL' : "'" . $wpdb->remove_placeholder_escape( esc_sql( $v ) ) . "'", $r ) ) . ')';
				}
				gzwrite( $gz, "INSERT INTO `$t` ($cols) VALUES\n" . implode( ",\n", $vals ) . ";\n" );
				$rows += count( $data );
			}
			$offset += 300;
		} while ( count( $data ) === 300 );
		gzwrite( $gz, "\n" );
	}
	gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n-- end (" . count( $tables ) . " tables, $rows rows)\n" );
	gzclose( $gz );
	rename( $file . '.part', $file );
	takht_bk_prune( 'db-', TAKHT_BK_KEEP_DB );
	update_option( 'takht_bk_last_db', array( 'time' => time(), 'file' => basename( $file ), 'tables' => count( $tables ), 'rows' => $rows ), false );
	return basename( $file );
}

/** wp-content without caches and without older backups. */
function takht_bk_files() {
	@set_time_limit( 900 ); // phpcs:ignore
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'takht_bk', 'افزونهٔ zip در PHP سرور فعال نیست.' );
	}
	$file = takht_bk_dir() . '/files-' . wp_date( 'Y-m-d-Hi' ) . '.zip';
	$zip  = new ZipArchive();
	if ( true !== $zip->open( $file . '.part', ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
		return new WP_Error( 'takht_bk', 'ساختن فایل zip ممکن نشد.' );
	}
	$base  = WP_CONTENT_DIR;
	$skip  = '~/(cache|upgrade|takht-backups[^/]*|backup[^/]*|node_modules)(/|$)~i';
	$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ) );
	$count = 0;
	foreach ( $it as $f ) {
		$rel = substr( $f->getPathname(), strlen( $base ) + 1 );
		$rel = str_replace( '\\', '/', $rel );
		if ( preg_match( $skip, '/' . $rel ) || ! $f->isFile() || ! $f->isReadable() ) {
			continue;
		}
		$zip->addFile( $f->getPathname(), 'wp-content/' . $rel );
		$count++;
	}
	$zip->close();
	rename( $file . '.part', $file );
	takht_bk_prune( 'files-', TAKHT_BK_KEEP_FILES );
	update_option( 'takht_bk_last_files', array( 'time' => time(), 'file' => basename( $file ), 'count' => $count ), false );
	return basename( $file );
}

function takht_bk_prune( $prefix, $keep ) {
	$all = glob( takht_bk_dir() . '/' . $prefix . '*' );
	rsort( $all );
	foreach ( array_slice( $all, $keep ) as $old ) {
		@unlink( $old ); // phpcs:ignore -- only this plugin's own backup files, by name pattern
	}
	foreach ( glob( takht_bk_dir() . '/*.part' ) as $stale ) { // a run that died half-way
		if ( filemtime( $stale ) < time() - DAY_IN_SECONDS ) {
			@unlink( $stale ); // phpcs:ignore
		}
	}
}

function takht_bk_list() {
	$out = array();
	// two plain globs: GLOB_BRACE does not exist on every system
	foreach ( array_merge( (array) glob( takht_bk_dir() . '/db-*.sql.gz' ), (array) glob( takht_bk_dir() . '/files-*.zip' ) ) as $f ) {
		$out[] = array( 'name' => basename( $f ), 'size' => filesize( $f ), 'time' => filemtime( $f ), 'kind' => 0 === strpos( basename( $f ), 'db-' ) ? 'db' : 'files' );
	}
	usort( $out, fn( $a, $b ) => $b['time'] <=> $a['time'] );
	return $out;
}

/* ---------- schedule: database daily ~03:30, files weekly ---------- */
add_action( 'takht_bk_daily', 'takht_bk_db' );
add_action( 'takht_bk_weekly', 'takht_bk_files' );
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'takht_bk_daily' ) ) {
			$t = strtotime( 'tomorrow 03:30', current_time( 'timestamp' ) ) - ( (int) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ); // phpcs:ignore
			wp_schedule_event( $t, 'daily', 'takht_bk_daily' );
		}
		if ( ! wp_next_scheduled( 'takht_bk_weekly' ) ) {
			wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'weekly', 'takht_bk_weekly' );
		}
	}
);

/* ---------- panel API (developers only) ---------- */
add_action(
	'rest_api_init',
	function () {
		$dev = fn() => current_user_can( 'manage_options' ) && ( ! function_exists( 'takht_mode' ) || 'dev' === takht_mode() );
		register_rest_route(
			'takht-panel/v1',
			'/backups',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $dev,
					'callback'            => fn() => array(
						'list'      => takht_bk_list(),
						'outside'   => false === strpos( takht_bk_dir(), WP_CONTENT_DIR ),
						'last_db'   => get_option( 'takht_bk_last_db' ),
						'last_file' => get_option( 'takht_bk_last_files' ),
						'next_db'   => wp_next_scheduled( 'takht_bk_daily' ),
						'next_file' => wp_next_scheduled( 'takht_bk_weekly' ),
						'keep'      => array( TAKHT_BK_KEEP_DB, TAKHT_BK_KEEP_FILES ),
						'zip'       => class_exists( 'ZipArchive' ),
						'download'  => admin_url( 'admin-post.php?action=takht_bk_get&_wpnonce=' . wp_create_nonce( 'takht_bk_get' ) . '&f=' ),
					),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $dev,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = 'files' === $r['kind'] ? takht_bk_files() : takht_bk_db();
						if ( is_wp_error( $res ) ) {
							return $res;
						}
						if ( function_exists( 'takht_log' ) ) {
							takht_log( 'backup', 0, 'پشتیبان دستی: ' . $res );
						}
						return array( 'ok' => true, 'file' => $res, 'list' => takht_bk_list() );
					},
				),
			)
		);
	}
);

// download: streamed, only for administrators, only files of this plugin's own pattern
add_action(
	'admin_post_takht_bk_get',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'takht_bk_get' ) ) { // phpcs:ignore
			wp_die( 'دسترسی ندارید.', 403 );
		}
		$name = basename( (string) wp_unslash( $_GET['f'] ?? '' ) ); // phpcs:ignore
		$path = takht_bk_dir() . '/' . $name;
		if ( ! preg_match( '/^(db|files)-[0-9-]+\.(sql\.gz|zip)$/', $name ) || ! is_file( $path ) ) {
			wp_die( 'فایل پیدا نشد.', 404 );
		}
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="takhtejamshidcup-' . $name . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		readfile( $path ); // phpcs:ignore
		exit;
	}
);
