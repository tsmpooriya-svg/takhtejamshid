<?php
/**
 * Monitoring for «گزارش رویدادها», round 2 (2026-11-29, owner: more log options, errors and bugs listed apart, a live log
 * and uptime on a chart, every important figure with its own chart).
 *
 * 1. Pulse — `{prefix}takht_pulse`, one row per minute: page requests, 5xx answers, 404s, slow requests (> 2 s), total
 *    and longest response time. Written at the end of each request (one INSERT … ON DUPLICATE KEY UPDATE); the panel's
 *    own polling, WP-Cron and the heartbeat are not counted. Kept 30 days.
 * 2. Uptime — `{prefix}takht_uptime`: every 5 minutes (WP-Cron) the site asks itself `/?tg_ping=…` (answered right after
 *    WordPress loads, so PHP + database are tested) and records ok / time / status. WP-Cron only runs when someone visits
 *    and a dead host runs nothing, so gaps are shown as «بدون داده», not as up. Kept 120 days.
 * 3. More error sources into the event log: PHP warnings (grouped: one row per place per 10 minutes, with a count),
 *    database errors, slow requests, failed outgoing HTTP calls (YouTube, SMS, Google… host only), and JavaScript
 *    errors from visitors' browsers and the panel (public endpoint, deduplicated, at most 60 rows an hour).
 * 4. Issues — level ≥ warning grouped by kind + title, with first / last seen, count, a 14-day line and a state the
 *    developer sets (باز / حل‌شده / نادیده; a resolved issue that happens again opens again). Option takht_audit_issues.
 * 5. REST for the panel: /audit/kpi (figures + their own series), /audit/issues, /audit/live (newest rows + the last
 *    60 minutes + the last check), /audit/uptime (90 days).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_OPS_DB', '1' );

function takht_ops_table( $n ) {
	global $wpdb;
	return $wpdb->prefix . 'takht_' . $n;
}

add_action(
	'init',
	function () {
		if ( get_option( 'takht_ops_db' ) === TAKHT_OPS_DB ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . takht_ops_table( 'pulse' ) . " (
			m int(10) unsigned NOT NULL,
			reqs int(10) unsigned NOT NULL DEFAULT 0,
			errs int(10) unsigned NOT NULL DEFAULT 0,
			n404 int(10) unsigned NOT NULL DEFAULT 0,
			slow int(10) unsigned NOT NULL DEFAULT 0,
			ms_sum bigint(20) unsigned NOT NULL DEFAULT 0,
			ms_max int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (m)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . takht_ops_table( 'uptime' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ts int(10) unsigned NOT NULL,
			ok tinyint(1) unsigned NOT NULL DEFAULT 0,
			ms int(10) unsigned NOT NULL DEFAULT 0,
			code smallint(5) unsigned NOT NULL DEFAULT 0,
			err varchar(190) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY ts (ts)
		) $c;" );
		update_option( 'takht_ops_db', TAKHT_OPS_DB );
	},
	8
);

/* ---------- 1. pulse ---------- */

function takht_ops_skip_request() {
	if ( ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) || isset( $_GET['tg_ping'] ) ) { // phpcs:ignore
		return true;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore
	if ( preg_match( '#/wp-json/takht-panel/v1/(notes|audit)|rest_route=/takht-panel/v1/(notes|audit)|admin-ajax\.php|wp-cron\.php|/favicon#', $uri ) ) {
		return true; // the panel's own polling and background calls are not visits
	}
	return false;
}
add_action(
	'shutdown',
	function () {
		global $wpdb;
		if ( get_option( 'takht_ops_db' ) !== TAKHT_OPS_DB || takht_ops_skip_request() || empty( $_SERVER['REQUEST_TIME_FLOAT'] ) ) {
			return;
		}
		$ms   = (int) round( ( microtime( true ) - (float) $_SERVER['REQUEST_TIME_FLOAT'] ) * 1000 );
		$code = (int) http_response_code();
		$e    = error_get_last();
		$fail = $code >= 500 || ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) );
		$t    = takht_ops_table( 'pulse' );
		$wpdb->query( $wpdb->prepare( "INSERT INTO $t (m, reqs, errs, n404, slow, ms_sum, ms_max) VALUES (%d, 1, %d, %d, %d, %d, %d) ON DUPLICATE KEY UPDATE reqs = reqs + 1, errs = errs + VALUES(errs), n404 = n404 + VALUES(n404), slow = slow + VALUES(slow), ms_sum = ms_sum + VALUES(ms_sum), ms_max = GREATEST(ms_max, VALUES(ms_max))", (int) floor( time() / 60 ), $fail ? 1 : 0, 404 === $code ? 1 : 0, $ms > 2000 ? 1 : 0, $ms, $ms ) ); // phpcs:ignore
		// slow request: one warning per address per 10 minutes
		if ( $ms > 3000 && function_exists( 'takht_audit' ) ) {
			$path = strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '?' ); // phpcs:ignore
			$k    = 'tko_slow_' . md5( $path );
			if ( ! get_transient( $k ) ) {
				set_transient( $k, 1, 10 * MINUTE_IN_SECONDS );
				takht_audit( 'perf', 'slow', 'پاسخ کند (' . strtr( number_format( $ms / 1000, 1 ), array( '.' => '٫', '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) ) . ' ثانیه): ' . mb_substr( $path, 0, 120 ), array( 'level' => 3, 'meta' => array( 'زمان (میلی‌ثانیه)' => $ms ) ) );
			}
		}
		// a database error in this request
		if ( ! empty( $wpdb->last_error ) && function_exists( 'takht_audit' ) ) {
			takht_ops_grouped( 'db', 'error', 'خطای پایگاه داده: ' . mb_substr( $wpdb->last_error, 0, 140 ), 4, array( 'پرس‌وجو' => mb_substr( (string) $wpdb->last_query, 0, 300 ) ) );
		}
	},
	99
);

/** Write a repeating error at most once per 10 minutes, carrying how many times it happened meanwhile. */
function takht_ops_grouped( $channel, $action, $title, $level, $meta = array() ) {
	$k = 'tko_g_' . md5( $channel . '|' . $action . '|' . $title );
	$n = (int) get_transient( $k );
	if ( $n ) {
		set_transient( $k, $n + 1, 10 * MINUTE_IN_SECONDS );
		return;
	}
	set_transient( $k, 1, 10 * MINUTE_IN_SECONDS );
	takht_audit( $channel, $action, $title, array( 'level' => $level, 'meta' => $meta ) );
}

/* ---------- 2. uptime ---------- */

add_action(
	'init',
	function () {
		if ( isset( $_GET['tg_ping'] ) ) { // phpcs:ignore
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			global $wpdb;
			echo $wpdb->get_var( 'SELECT 1' ) ? 'ok' : 'db'; // the database answers too
			exit;
		}
	},
	0
);
add_filter(
	'cron_schedules',
	function ( $s ) {
		$s['takht_five'] = array( 'interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Every 5 minutes (takht uptime)' );
		return $s;
	}
);
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'takht_uptime_check' ) ) {
			wp_schedule_event( time() + 60, 'takht_five', 'takht_uptime_check' );
		}
	}
);
function takht_uptime_check() {
	global $wpdb;
	$t0  = microtime( true );
	$res = wp_remote_get( add_query_arg( 'tg_ping', time(), home_url( '/' ) ), array( 'timeout' => 15, 'redirection' => 2, 'sslverify' => false, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
	$ms  = (int) round( ( microtime( true ) - $t0 ) * 1000 );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	$ok   = ! is_wp_error( $res ) && 200 === $code && 'ok' === trim( wp_remote_retrieve_body( $res ) );
	$err  = is_wp_error( $res ) ? $res->get_error_message() : ( $ok ? '' : 'HTTP ' . $code );
	$wpdb->insert( takht_ops_table( 'uptime' ), array( 'ts' => time(), 'ok' => $ok ? 1 : 0, 'ms' => $ms, 'code' => $code, 'err' => mb_substr( $err, 0, 190 ) ) ); // phpcs:ignore
	$was = get_option( 'takht_uptime_state', 'up' );
	if ( ! $ok && 'up' === $was && function_exists( 'takht_audit' ) ) {
		update_option( 'takht_uptime_state', 'down', false );
		takht_audit( 'uptime', 'down', 'سایت به بررسی خودکار جواب نداد', array( 'level' => 5, 'user_id' => 0, 'meta' => array( 'خطا' => $err, 'زمان (میلی‌ثانیه)' => $ms ) ) );
	} elseif ( $ok && 'down' === $was && function_exists( 'takht_audit' ) ) {
		update_option( 'takht_uptime_state', 'up', false );
		takht_audit( 'uptime', 'up', 'سایت دوباره جواب داد', array( 'level' => 2, 'user_id' => 0 ) );
	}
}
add_action( 'takht_uptime_check', 'takht_uptime_check' );
add_action(
	'takht_audit_trim',
	function () {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . takht_ops_table( 'pulse' ) . ' WHERE m < %d', (int) floor( ( time() - 30 * DAY_IN_SECONDS ) / 60 ) ) ); // phpcs:ignore
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . takht_ops_table( 'uptime' ) . ' WHERE ts < %d', time() - 120 * DAY_IN_SECONDS ) ); // phpcs:ignore
	},
	20
);

/* ---------- 3. more error sources ---------- */

// PHP warnings (the normal handler still runs afterwards)
$takht_prev_handler = set_error_handler( // phpcs:ignore
	function ( $no, $str, $file, $line ) use ( &$takht_prev_handler ) {
		if ( in_array( $no, array( E_WARNING, E_USER_WARNING, E_USER_ERROR, E_RECOVERABLE_ERROR ), true ) && function_exists( 'takht_audit' ) && function_exists( 'wp_normalize_path' ) && did_action( 'init' ) ) {
			$f = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( (string) $file ) );
			takht_ops_grouped( 'php', 'warning', 'هشدار PHP در ' . $f . ':' . $line, E_USER_ERROR === $no || E_RECOVERABLE_ERROR === $no ? 4 : 3, array( 'پیام' => mb_substr( (string) $str, 0, 400 ) ) );
		}
		return $takht_prev_handler ? call_user_func( $takht_prev_handler, $no, $str, $file, $line ) : false;
	}
);

// failed outgoing calls (host only: addresses can carry keys)
add_action(
	'http_api_debug',
	function ( $res, $ctx, $class, $args, $url ) {
		if ( 'response' !== $ctx || false !== strpos( (string) $url, 'tg_ping=' ) ) {
			return;
		}
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		if ( is_wp_error( $res ) || $code >= 500 || 429 === $code ) {
			$host = (string) wp_parse_url( $url, PHP_URL_HOST );
			takht_ops_grouped( 'http', 'fail', 'درخواست بیرونی ناموفق به ' . $host . ( $code ? ' (' . $code . ')' : '' ), 3, array( 'خطا' => is_wp_error( $res ) ? mb_substr( $res->get_error_message(), 0, 200 ) : 'HTTP ' . $code ) );
		}
	},
	10,
	5
);

// JavaScript errors from browsers (visitors and panel)
function takht_ops_js_snippet() {
	if ( is_admin() && ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$u = esc_url_raw( rest_url( 'takht-panel/v1/audit/js' ) );
	echo "<script>(function(){var u=" . wp_json_encode( $u ) . ",n=0,s={};function r(m,src,l,c){try{var k=m+'|'+src+'|'+l;if(s[k]||n>4)return;s[k]=1;n++;var d=JSON.stringify({m:String(m).slice(0,300),s:String(src||'').slice(0,200),l:l|0,c:c|0,p:location.pathname.slice(0,150)});(navigator.sendBeacon&&navigator.sendBeacon(u,new Blob([d],{type:'application/json'})))||fetch(u,{method:'POST',body:d,headers:{'Content-Type':'application/json'},keepalive:true});}catch(e){}}addEventListener('error',function(e){if(e.message)r(e.message,e.filename,e.lineno,e.colno)});addEventListener('unhandledrejection',function(e){var x=e.reason;r((x&&x.message)||String(x),'promise',0,0)});})();</script>\n";
}
add_action( 'wp_head', 'takht_ops_js_snippet', 1 );
add_action( 'admin_head', 'takht_ops_js_snippet', 1 );

/* ---------- 4/5. REST ---------- */

function takht_ops_sig( $r ) {
	return substr( md5( $r['channel'] . '|' . $r['action'] . '|' . $r['title'] ), 0, 16 );
}

add_action(
	'rest_api_init',
	function () {
		$dev = fn() => current_user_can( 'manage_options' ) && ( ! function_exists( 'takht_mode' ) || 'dev' === takht_mode() );

		register_rest_route(
			'takht-panel/v1',
			'/audit/js',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$hour = (int) get_transient( 'tko_js_hour' );
					if ( $hour >= 60 ) {
						return array( 'ok' => false );
					}
					$m   = mb_substr( sanitize_text_field( (string) $r['m'] ), 0, 300 );
					$src = (string) $r['s'];
					// browser add-ons, cross-origin noise, and skipped page-to-page view transitions (harmless; 2026-11-30)
					if ( '' === $m || preg_match( '#^(chrome|moz|safari)-extension:#', $src ) || 'Script error.' === $m || preg_match( '/Transition was aborted|ViewTransition|view transition/i', $m ) ) {
						return array( 'ok' => false ); // browser add-ons and cross-origin noise
					}
					$src = preg_replace( '#^https?://[^/]+#', '', esc_url_raw( $src ) );
					set_transient( 'tko_js_hour', $hour + 1, HOUR_IN_SECONDS );
					takht_ops_grouped( 'js', 'error', 'خطای جاوااسکریپت: ' . mb_substr( $m, 0, 120 ), 3, array( 'فایل' => mb_substr( $src, 0, 160 ) . ':' . (int) $r['l'] . ':' . (int) $r['c'], 'صفحه' => mb_substr( sanitize_text_field( (string) $r['p'] ), 0, 150 ), 'پیام کامل' => $m ) );
					return array( 'ok' => true );
				},
			)
		);

		// figures, each with its own series (24 h by hour or 14 days by day) and the previous period for the change
		register_rest_route(
			'takht-panel/v1',
			'/audit/kpi',
			array(
				'methods'             => 'GET',
				'permission_callback' => $dev,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$days = '14d' === $r['range'];
					$step = $days ? DAY_IN_SECONDS : HOUR_IN_SECONDS;
					$n    = $days ? 14 : 24;
					$off  = (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ); // day buckets follow the site's clock
					$end  = $days ? ( (int) floor( ( time() + $off ) / DAY_IN_SECONDS ) + 1 ) * DAY_IN_SECONDS - $off : ( (int) floor( time() / HOUR_IN_SECONDS ) + 1 ) * HOUR_IN_SECONDS;
					$from = $end - 2 * $n * $step; // this period + the one before it
					$a    = takht_audit_table();
					$defs = array(
						'events'  => '1=1',
						'errors'  => 'level >= 4',
						'warns'   => 'level = 3',
						'failed'  => "action IN ('login_failed','code_wrong','code_tries','google_fail')",
						'logins'  => "action = 'login'",
						'orders'  => "channel = 'shop' AND action = 'order'",
						'comments' => "channel = 'comments' AND action = 'new'",
						'members' => "channel = 'users' AND action = 'register'",
						'mails'   => "channel = 'mail' AND action = 'sent'",
						'mailfail' => "channel = 'mail' AND action = 'failed'",
						'jserr'   => "channel = 'js'",
						'content' => "channel = 'content'",
					);
					$sel = array();
					foreach ( $defs as $k => $w ) {
						$sel[] = "SUM(CASE WHEN $w THEN 1 ELSE 0 END) AS `$k`";
					}
					$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT FLOOR((UNIX_TIMESTAMP(created) - %d) / %d) AS b, ' . implode( ', ', $sel ) . " FROM $a WHERE created >= %s GROUP BY b", $from, $step, gmdate( 'Y-m-d H:i:s', $from ) ), ARRAY_A ); // phpcs:ignore
					$by   = array();
					foreach ( $rows as $x ) {
						$by[ (int) $x['b'] ] = $x;
					}
					$out = array();
					foreach ( array_keys( $defs ) as $k ) {
						$s = array();
						for ( $i = 0; $i < 2 * $n; $i++ ) {
							$s[] = (int) ( $by[ $i ][ $k ] ?? 0 );
						}
						$out[ $k ] = array( 'now' => array_sum( array_slice( $s, $n ) ), 'prev' => array_sum( array_slice( $s, 0, $n ) ), 'series' => array_slice( $s, $n ) );
					}
					// requests, response time, 404s from the pulse table
					$p     = takht_ops_table( 'pulse' );
					$mstep = (int) ( $step / 60 );
					$prow  = $wpdb->get_results( $wpdb->prepare( "SELECT FLOOR((m - %d) / %d) AS b, SUM(reqs) r, SUM(errs) e, SUM(n404) f, SUM(ms_sum) s, SUM(slow) sl FROM $p WHERE m >= %d GROUP BY b", (int) ( $from / 60 ), $mstep, (int) ( $from / 60 ) ), ARRAY_A ); // phpcs:ignore
					$pb    = array();
					foreach ( $prow as $x ) {
						$pb[ (int) $x['b'] ] = $x;
					}
					foreach ( array( 'reqs' => 'r', 'n404' => 'f', 'srv' => 'e', 'slow' => 'sl' ) as $k => $col ) {
						$s = array();
						for ( $i = 0; $i < 2 * $n; $i++ ) {
							$s[] = (int) ( $pb[ $i ][ $col ] ?? 0 );
						}
						$out[ $k ] = array( 'now' => array_sum( array_slice( $s, $n ) ), 'prev' => array_sum( array_slice( $s, 0, $n ) ), 'series' => array_slice( $s, $n ) );
					}
					$avg = function ( $i ) use ( $pb ) {
						return isset( $pb[ $i ] ) && $pb[ $i ]['r'] ? (int) round( $pb[ $i ]['s'] / $pb[ $i ]['r'] ) : 0;
					};
					$ms = array();
					for ( $i = 0; $i < 2 * $n; $i++ ) {
						$ms[] = $avg( $i );
					}
					$mean = function ( $arr ) {
						$arr = array_filter( $arr );
						return $arr ? (int) round( array_sum( $arr ) / count( $arr ) ) : 0;
					};
					$out['ms'] = array( 'now' => $mean( array_slice( $ms, $n ) ), 'prev' => $mean( array_slice( $ms, 0, $n ) ), 'series' => array_slice( $ms, $n ) );
					// uptime per bucket (% of checks that answered)
					$u    = takht_ops_table( 'uptime' );
					$urow = $wpdb->get_results( $wpdb->prepare( "SELECT FLOOR((ts - %d) / %d) AS b, COUNT(*) c, SUM(ok) o FROM $u WHERE ts >= %d GROUP BY b", $from, $step, $from ), ARRAY_A ); // phpcs:ignore
					$ub   = array();
					foreach ( $urow as $x ) {
						$ub[ (int) $x['b'] ] = $x;
					}
					$us = array();
					for ( $i = 0; $i < 2 * $n; $i++ ) {
						$us[] = isset( $ub[ $i ] ) ? round( 100 * $ub[ $i ]['o'] / max( 1, $ub[ $i ]['c'] ), 1 ) : null;
					}
					$upct = function ( $arr ) {
						$arr = array_filter( $arr, fn( $v ) => null !== $v );
						return $arr ? round( array_sum( $arr ) / count( $arr ), 2 ) : null;
					};
					$out['uptime'] = array( 'now' => $upct( array_slice( $us, $n ) ), 'prev' => $upct( array_slice( $us, 0, $n ) ), 'series' => array_slice( $us, $n ) );
					// lists for the overview
					$since = gmdate( 'Y-m-d H:i:s', $end - $n * $step );
					$ips   = $wpdb->get_results( $wpdb->prepare( "SELECT ip, COUNT(*) n, MAX(created) last FROM $a WHERE ip <> '' AND action IN ('login_failed','code_wrong','code_tries','google_fail') AND created >= %s GROUP BY ip ORDER BY n DESC LIMIT 6", $since ), ARRAY_A ); // phpcs:ignore
					return array(
						'range'  => $days ? '14d' : '24h',
						'start'  => $end - $n * $step,
						'step'   => $step,
						'kpi'    => $out,
						'ips'    => array_map( fn( $x ) => array( 'ip' => $x['ip'], 'n' => (int) $x['n'], 'last' => strtotime( $x['last'] . ' UTC' ) ), $ips ),
					);
				},
			)
		);

		// errors, warnings and bugs grouped into issues
		register_rest_route(
			'takht-panel/v1',
			'/audit/issues',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $dev,
					'callback'            => function () {
						global $wpdb;
						$a     = takht_audit_table();
						$since = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
						$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT channel, action, title, MAX(level) level, COUNT(*) n, MIN(created) first, MAX(created) last, MAX(id) last_id, COUNT(DISTINCT NULLIF(ip,'')) ips FROM $a WHERE level >= 3 AND channel IN ('php','rest','db','js','http','perf','uptime','mail') AND created >= %s GROUP BY channel, action, title ORDER BY last DESC LIMIT 200", $since ), ARRAY_A ); // phpcs:ignore
						$state = (array) get_option( 'takht_audit_issues', array() );
						$day0  = (int) floor( ( time() - 13 * DAY_IN_SECONDS ) / DAY_IN_SECONDS );
						$daily = array();
						foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT channel, action, title, FLOOR(UNIX_TIMESTAMP(created) / 86400) d, COUNT(*) n FROM $a WHERE level >= 3 AND channel IN ('php','rest','db','js','http','perf','uptime','mail') AND created >= %s GROUP BY channel, action, title, d", gmdate( 'Y-m-d H:i:s', $day0 * DAY_IN_SECONDS ) ), ARRAY_A ) as $x ) { // phpcs:ignore
							$daily[ takht_ops_sig( $x ) ][ (int) $x['d'] - $day0 ] = (int) $x['n'];
						}
						$out = array();
						foreach ( $rows as $x ) {
							$sig  = takht_ops_sig( $x );
							$last = strtotime( $x['last'] . ' UTC' );
							$st   = $state[ $sig ] ?? array();
							$s    = $st['s'] ?? 'open';
							if ( 'resolved' === $s && $last > (int) ( $st['at'] ?? 0 ) ) {
								$s = 'reopened';
							}
							$line = array();
							for ( $i = 0; $i < 14; $i++ ) {
								$line[] = $daily[ $sig ][ $i ] ?? 0;
							}
							$out[] = array( 'sig' => $sig, 'channel' => $x['channel'], 'action' => $x['action'], 'title' => $x['title'], 'level' => (int) $x['level'], 'n' => (int) $x['n'], 'ips' => (int) $x['ips'], 'first' => strtotime( $x['first'] . ' UTC' ), 'last' => $last, 'state' => $s, 'line' => $line );
						}
						return array( 'issues' => $out );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $dev,
					'callback'            => function ( WP_REST_Request $r ) {
						$sig = preg_replace( '/[^a-f0-9]/', '', (string) $r['sig'] );
						$s   = in_array( $r['state'], array( 'open', 'resolved', 'ignored' ), true ) ? $r['state'] : 'open';
						$all = (array) get_option( 'takht_audit_issues', array() );
						$all[ $sig ] = array( 's' => $s, 'at' => time() );
						update_option( 'takht_audit_issues', array_slice( $all, -500, null, true ), false );
						return array( 'ok' => true );
					},
				),
			)
		);

		// live: newest rows, the last 60 minutes, and the last uptime check
		register_rest_route(
			'takht-panel/v1',
			'/audit/live',
			array(
				'methods'             => 'GET',
				'permission_callback' => $dev,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$a     = takht_audit_table();
					$after = (int) $r['after'];
					$rows  = $after ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $a WHERE id > %d ORDER BY id DESC LIMIT 50", $after ), ARRAY_A ) : $wpdb->get_results( "SELECT * FROM $a ORDER BY id DESC LIMIT 30", ARRAY_A ); // phpcs:ignore
					$m0    = (int) floor( time() / 60 ) - 59;
					$p     = array();
					foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . takht_ops_table( 'pulse' ) . ' WHERE m >= %d', $m0 ), ARRAY_A ) as $x ) { // phpcs:ignore
						$p[ (int) $x['m'] - $m0 ] = $x;
					}
					$min = array();
					for ( $i = 0; $i < 60; $i++ ) {
						$x     = $p[ $i ] ?? null;
						$min[] = array( 'r' => $x ? (int) $x['reqs'] : 0, 'e' => $x ? (int) $x['errs'] : 0, 'ms' => $x && $x['reqs'] ? (int) round( $x['ms_sum'] / $x['reqs'] ) : 0 );
					}
					$last = $wpdb->get_row( 'SELECT * FROM ' . takht_ops_table( 'uptime' ) . ' ORDER BY id DESC LIMIT 1', ARRAY_A ); // phpcs:ignore
					return array(
						'rows'    => array_map( 'takht_audit_row', $rows ),
						'max'     => (int) $wpdb->get_var( "SELECT MAX(id) FROM $a" ), // phpcs:ignore
						'minutes' => $min,
						'm0'      => $m0 * 60,
						'check'   => $last ? array( 'ts' => (int) $last['ts'], 'ok' => (bool) $last['ok'], 'ms' => (int) $last['ms'], 'err' => $last['err'] ) : null,
						'next'    => wp_next_scheduled( 'takht_uptime_check' ),
					);
				},
			)
		);

		// uptime: 90 days (one bar each) + the last 24 hours of checks
		register_rest_route(
			'takht-panel/v1',
			'/audit/uptime',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $dev,
					'callback'            => function () {
						global $wpdb;
						$u    = takht_ops_table( 'uptime' );
						$off  = (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
						$d0   = (int) floor( ( time() + $off ) / DAY_IN_SECONDS ) - 89;
						$by   = array();
						foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT FLOOR((ts + %d) / 86400) d, COUNT(*) c, SUM(ok) o, AVG(ms) ms FROM $u WHERE ts >= %d GROUP BY d", $off, $d0 * DAY_IN_SECONDS - $off ), ARRAY_A ) as $x ) { // phpcs:ignore
							$by[ (int) $x['d'] - $d0 ] = $x;
						}
						$days = array();
						for ( $i = 0; $i < 90; $i++ ) {
							$x      = $by[ $i ] ?? null;
							$days[] = array( 't' => ( $d0 + $i ) * DAY_IN_SECONDS - $off, 'c' => $x ? (int) $x['c'] : 0, 'o' => $x ? (int) $x['o'] : 0, 'ms' => $x ? (int) $x['ms'] : 0 );
						}
						$tot = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) c, SUM(ok) o, AVG(ms) ms FROM $u WHERE ts >= %d", time() - 30 * DAY_IN_SECONDS ), ARRAY_A ); // phpcs:ignore
						$h24 = $wpdb->get_results( $wpdb->prepare( "SELECT ts, ok, ms FROM $u WHERE ts >= %d ORDER BY ts", time() - DAY_IN_SECONDS ), ARRAY_A ); // phpcs:ignore
						return array(
							'days'  => $days,
							'pct30' => $tot && $tot['c'] ? round( 100 * $tot['o'] / $tot['c'], 2 ) : null,
							'ms30'  => $tot && $tot['c'] ? (int) $tot['ms'] : null,
							'checks' => array_map( fn( $x ) => array( (int) $x['ts'], (int) $x['ok'], (int) $x['ms'] ), $h24 ),
							'since' => (int) $wpdb->get_var( "SELECT MIN(ts) FROM $u" ), // phpcs:ignore
						);
					},
				),
				array(
					'methods'             => 'POST', // «بررسی همین حالا»
					'permission_callback' => $dev,
					'callback'            => function () {
						takht_uptime_check();
						global $wpdb;
						$last = $wpdb->get_row( 'SELECT * FROM ' . takht_ops_table( 'uptime' ) . ' ORDER BY id DESC LIMIT 1', ARRAY_A ); // phpcs:ignore
						return array( 'ok' => (bool) $last['ok'], 'ms' => (int) $last['ms'], 'err' => $last['err'] );
					},
				),
			)
		);
	}
);
