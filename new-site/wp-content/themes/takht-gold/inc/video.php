<?php
/**
 * Video layer (2026-11-18, owner's request): the YouTube channel @takhtejamshidcup on the site.
 *
 * - «سینمای تخت جمشید» page (page-templates/video.php, slug `video`), a film-strip section on the home page, a
 *   «این داستان را ببینید» card under articles that have a confirmed video, and links in the menus and footer.
 * - Videos are read by the SERVER from the channel's public feed (latest 15; with an optional YouTube Data API key in
 *   the panel, the whole channel), once a day by WP-Cron and on demand from «پنل ← محتوا ← ویدیوها». Thumbnails are
 *   saved into uploads/takht-videos/ so they show in Iran, where YouTube (and i.ytimg.com) is filtered. The player is
 *   loaded only when a visitor presses play (youtube-nocookie), or from Aparat when the owner adds an Aparat link.
 * - Video ↔ article links: the site SUGGESTS articles whose title (a person's name) appears in the video title; only
 *   links the owner confirms in the panel are shown (the owner's rule: nothing on a guess).
 *
 * Design: play button with a halo and a centre-spring player after the 21st.dev component "Hero Video Dialog"
 * (dillionverma / magicui, code retrieved 2026-11-18); the home strip after the "Hero Carousel" filmstrip idea. Plain
 * PHP/CSS/JS in the theme's tokens. Loaded by one `require` line in functions.php.
 *
 * Store: option `takht_videos` (list), option `takht_video_settings`, option `takht_video_state` (last refresh).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TG_VIDEO_CHANNEL', 'UCac4w0CT68ke8IXxYYlm9cg' );

function tg_video_settings() {
	$d = array(
		'channel_id'    => TG_VIDEO_CHANNEL,
		'handle'        => 'takhtejamshidcup',
		'subs'          => '۱٫۷ هزار',
		'api_key'       => '',
		'home_show'     => true,
		'home_count'    => 8,
		'nav_item'      => true,
		'article_cards' => true,
		'comments'      => true,
		'show_likes'    => true,
		'note'          => 'یوتیوب در ایران فیلتر است؛ برای تماشا ممکن است به فیلترشکن نیاز داشته باشید.',
		'intro'         => 'ویدیوهای کانال یوتیوب جام تخت جمشید: گفت‌وگو با بازیکنان قدیمی، تاریخچهٔ باشگاه‌ها و رویدادهای ورزش ایران.',
	);
	$s = get_option( 'takht_video_settings', array() );
	$s = is_array( $s ) ? array_merge( $d, array_intersect_key( $s, $d ) ) : $d;
	foreach ( array( 'home_show', 'nav_item', 'article_cards', 'comments', 'show_likes' ) as $b ) {
		$s[ $b ] = (bool) $s[ $b ];
	}
	$s['home_count'] = min( 12, max( 3, (int) $s['home_count'] ) );
	if ( str_starts_with( (string) $s['intro'], 'روایت‌های تصویری جام تخت جمشید' ) ) { // the 2026-11-18 default, replaced by plain wording 2026-11-28
		$s['intro'] = $d['intro'];
	}
	return $s;
}

/** «۱٬۷۱۰» from the API when known, else the owner's text. */
function tg_video_subs_label( $s = null ) {
	$s = $s ?: tg_video_settings();
	$c = function_exists( 'tg_video_channel_info' ) ? tg_video_channel_info() : array();
	return ! empty( $c['subs'] ) ? tg_num( $c['subs'] ) : $s['subs'];
}

function tg_video_channel_url( $s = null ) {
	$s = $s ?: tg_video_settings();
	return 'https://www.youtube.com/@' . rawurlencode( ltrim( $s['handle'], '@' ) );
}

/* ---------- normalising text (titles from YouTube and from the archive) ---------- */
function tg_video_norm( $t ) {
	$t = strtr( (string) $t, array( 'ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه', 'أ' => 'ا', 'إ' => 'ا', "\u{200c}" => ' ', '‌' => ' ' ) );
	$t = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $t );
	return trim( preg_replace( '/\s+/u', ' ', mb_strtolower( $t ) ) );
}

/** "حسن روشن - بخش پنجم ( Bicycle kick )" → "حسن روشن" (series name), used for the series chips. */
function tg_video_series( $title ) {
	$t = preg_replace( '/[\(\[].*$/u', '', (string) $title );
	$t = preg_replace( '/\s*[-–—:|]?\s*(بخش|قسمت)\s+.*$/u', '', $t );
	return trim( $t, " \t-–—:|" );
}

/** One video with every field present. */
function tg_video_normalize( $v ) {
	$v = is_array( $v ) ? $v : array();
	return array(
		'id'        => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $v['id'] ?? '' ) ),
		'title'     => (string) ( $v['title'] ?? '' ),
		'desc'      => (string) ( $v['desc'] ?? '' ),
		'published' => (string) ( $v['published'] ?? '' ),
		'views'     => max( 0, (int) ( $v['views'] ?? 0 ) ),
		'thumb'     => (string) ( $v['thumb'] ?? '' ),
		'hidden'    => ! empty( $v['hidden'] ),
		'featured'  => ! empty( $v['featured'] ),
		'aparat'    => preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $v['aparat'] ?? '' ) ),
		'posts'     => array_values( array_unique( array_map( 'intval', (array) ( $v['posts'] ?? array() ) ) ) ),
		'rejected'  => array_values( array_unique( array_map( 'intval', (array) ( $v['rejected'] ?? array() ) ) ) ),
		'suggest'   => array_values( array_unique( array_map( 'intval', (array) ( $v['suggest'] ?? array() ) ) ) ),
		'likes'     => (int) ( $v['likes'] ?? -1 ),
		'ncomments' => max( 0, (int) ( $v['ncomments'] ?? 0 ) ),
		'duration'  => max( 0, (int) ( $v['duration'] ?? 0 ) ),
		'live'      => in_array( $v['live'] ?? 'none', array( 'live', 'upcoming' ), true ) ? $v['live'] : 'none',
		'live_at'   => (string) ( $v['live_at'] ?? '' ),
		'playlists' => array_values( array_map( 'strval', (array) ( $v['playlists'] ?? array() ) ) ),
		'gone'      => ! empty( $v['gone'] ),
	);
}

/** All stored videos, newest first. */
function tg_videos_all() {
	$list = get_option( 'takht_videos', array() );
	$out  = array();
	foreach ( is_array( $list ) ? $list : array() as $v ) {
		$v = tg_video_normalize( $v );
		if ( '' !== $v['id'] ) {
			$out[] = $v;
		}
	}
	usort( $out, fn( $a, $b ) => strcmp( $b['published'], $a['published'] ) );
	return $out;
}

/** Videos shown on the site (not hidden); the featured one first if any. */
function tg_videos() {
	$v = array_values( array_filter( tg_videos_all(), fn( $x ) => ! $x['hidden'] && ! $x['gone'] ) );
	usort( $v, fn( $a, $b ) => ( $b['featured'] <=> $a['featured'] ) ?: strcmp( $b['published'], $a['published'] ) );
	return $v;
}

function tg_video_thumb( $v ) {
	return '' !== $v['thumb'] ? $v['thumb'] : 'https://i.ytimg.com/vi/' . rawurlencode( $v['id'] ) . '/hqdefault.jpg';
}

function tg_video_url() {
	$p = get_page_by_path( 'video' );
	return $p ? get_permalink( $p ) : home_url( '/video/' );
}

/** Jalali date from an ISO timestamp, e.g. «۱۸ تیر ۱۴۰۵». */
function tg_video_date( $iso ) {
	$ts = strtotime( $iso );
	if ( ! $ts ) {
		return '';
	}
	if ( function_exists( 'tg_jdate' ) ) {
		return tg_jdate( $ts );
	}
	$g = explode( '-', gmdate( 'Y-n-j', $ts ) );
	if ( function_exists( 'tg_g2j' ) ) {
		$j      = tg_g2j( (int) $g[0], (int) $g[1], (int) $g[2] );
		$months = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
		return tg_fa( $j[2] . ' ' . $months[ $j[1] - 1 ] . ' ' . $j[0] );
	}
	return gmdate( 'Y-m-d', $ts );
}

/* ------------------------------------------------------------
   Fetching from YouTube (server side)
   ------------------------------------------------------------ */

/** Latest 15 from the public feed. Returns list of partial videos, or WP_Error. `$xml` lets the panel hand one in. */
function tg_video_from_feed( $channel, $xml = '' ) {
	if ( '' === $xml ) {
		$r = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $channel ), array( 'timeout' => 15 ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
			return new WP_Error( 'takht_video', 'یوتیوب پاسخ نداد (کد ' . wp_remote_retrieve_response_code( $r ) . ').' );
		}
		$xml = wp_remote_retrieve_body( $r );
	}
	if ( ! function_exists( 'simplexml_load_string' ) ) {
		return new WP_Error( 'takht_video', 'افزونهٔ SimpleXML روی این سرور نیست.' );
	}
	$prev = libxml_use_internal_errors( true );
	$doc  = simplexml_load_string( $xml );
	libxml_use_internal_errors( $prev );
	if ( ! $doc ) {
		return new WP_Error( 'takht_video', 'خوراک یوتیوب خوانده نشد.' );
	}
	$out = array();
	foreach ( $doc->entry as $e ) {
		$yt    = $e->children( 'http://www.youtube.com/xml/schemas/2015' );
		$media = $e->children( 'http://search.yahoo.com/mrss/' );
		$id    = (string) $yt->videoId;
		if ( '' === $id ) {
			continue;
		}
		$views = 0;
		$desc  = '';
		if ( isset( $media->group ) ) {
			$desc = (string) $media->group->description;
			if ( isset( $media->group->community->statistics ) ) {
				$views = (int) $media->group->community->statistics->attributes()->views;
			}
		}
		$out[] = array( 'id' => $id, 'title' => (string) $e->title, 'published' => (string) $e->published, 'views' => $views, 'desc' => $desc );
	}
	return $out;
}

/** The whole channel through the YouTube Data API (only when the owner saved a key). */
function tg_video_from_api( $channel, $key ) {
	$list  = array();
	$token = '';
	$pl    = 'UU' . substr( $channel, 2 );
	for ( $i = 0; $i < 20; $i++ ) {
		$u = add_query_arg( array( 'part' => 'snippet', 'maxResults' => 50, 'playlistId' => $pl, 'key' => $key, 'pageToken' => $token ), 'https://www.googleapis.com/youtube/v3/playlistItems' );
		$r = wp_remote_get( $u, array( 'timeout' => 20 ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! empty( $j['error'] ) ) {
			return new WP_Error( 'takht_video', 'کلید YouTube API پذیرفته نشد: ' . sanitize_text_field( $j['error']['message'] ?? '' ) );
		}
		foreach ( (array) ( $j['items'] ?? array() ) as $it ) {
			$sn = $it['snippet'] ?? array();
			$id = $sn['resourceId']['videoId'] ?? '';
			if ( $id && 'Private video' !== ( $sn['title'] ?? '' ) && 'Deleted video' !== ( $sn['title'] ?? '' ) ) {
				$list[ $id ] = array( 'id' => $id, 'title' => (string) $sn['title'], 'published' => (string) ( $sn['publishedAt'] ?? '' ), 'desc' => (string) ( $sn['description'] ?? '' ), 'views' => 0 );
			}
		}
		$token = $j['nextPageToken'] ?? '';
		if ( ! $token ) {
			break;
		}
	}
	// view counts, 50 at a time
	foreach ( array_chunk( array_keys( $list ), 50 ) as $ids ) {
		$r = wp_remote_get( add_query_arg( array( 'part' => 'statistics', 'id' => implode( ',', $ids ), 'key' => $key ), 'https://www.googleapis.com/youtube/v3/videos' ), array( 'timeout' => 20 ) );
		$j = is_wp_error( $r ) ? array() : json_decode( wp_remote_retrieve_body( $r ), true );
		foreach ( (array) ( $j['items'] ?? array() ) as $it ) {
			if ( isset( $list[ $it['id'] ] ) ) {
				$list[ $it['id'] ]['views'] = (int) ( $it['statistics']['viewCount'] ?? 0 );
			}
		}
	}
	return array_values( $list );
}

/** Save a thumbnail on this server (so it shows in Iran). Returns the local URL or ''. */
function tg_video_save_thumb( $id ) {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'takht-videos';
	$url = trailingslashit( $up['baseurl'] ) . 'takht-videos/' . $id . '.jpg';
	if ( file_exists( "$dir/$id.jpg" ) ) {
		return $url;
	}
	wp_mkdir_p( $dir );
	foreach ( array( 'maxresdefault', 'sddefault', 'hqdefault' ) as $size ) {
		$r = wp_remote_get( 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/' . $size . '.jpg', array( 'timeout' => 15 ) );
		if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) && strlen( wp_remote_retrieve_body( $r ) ) > 2000 ) {
			if ( false !== file_put_contents( "$dir/$id.jpg", wp_remote_retrieve_body( $r ) ) ) { // phpcs:ignore
				return $url;
			}
		}
	}
	return '';
}

/** Archive articles whose title (before any bracket / dash) appears in the video title: only suggestions. */
function tg_video_suggest( $title ) {
	$map = get_transient( 'tg_video_names_v1' );
	if ( ! is_array( $map ) ) {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish'" ); // phpcs:ignore
		$map  = array();
		$skip = array( 'جام تخت جمشید', 'تیم ملی', 'فوتبال ایران' );
		foreach ( $rows as $r ) {
			$core = tg_video_norm( preg_replace( '/[\(\[].*$/u', '', preg_replace( '/\s[-–—]\s.*$/u', '', $r->post_title ) ) );
			if ( mb_strlen( $core ) < 6 || substr_count( $core, ' ' ) < 1 || substr_count( $core, ' ' ) > 3 || in_array( $core, array_map( 'tg_video_norm', $skip ), true ) ) {
				continue;
			}
			$map[ $core ][] = (int) $r->ID;
		}
		set_transient( 'tg_video_names_v1', $map, DAY_IN_SECONDS );
	}
	$t   = ' ' . tg_video_norm( $title ) . ' ';
	$out = array();
	foreach ( $map as $core => $ids ) {
		if ( false !== mb_strpos( $t, ' ' . $core . ' ' ) ) {
			$out = array_merge( $out, $ids );
		}
	}
	return array_slice( array_values( array_unique( $out ) ), 0, 4 );
}

/**
 * Read the channel and merge into the store: new videos are added (with suggestions and a saved thumbnail),
 * existing ones get their title and view count refreshed; the owner's choices (hidden, featured, Aparat, links) stay.
 */
function tg_video_refresh( $xml = '', $bundle = null ) {
	$s = tg_video_settings();
	if ( is_array( $bundle ) ) {
		return tg_video_apply_bundle( $bundle, false );
	}
	if ( '' === $xml && '' !== trim( $s['api_key'] ) && function_exists( 'tg_video_api_bundle' ) ) {
		$b = tg_video_api_bundle( $s['channel_id'], trim( $s['api_key'] ), $s['comments'] );
		if ( is_wp_error( $b ) ) {
			update_option( 'takht_video_state', array( 'time' => time(), 'error' => $b->get_error_message() ), false );
			return $b;
		}
		return tg_video_apply_bundle( $b, true );
	}
	$fresh = tg_video_from_feed( $s['channel_id'], $xml );
	if ( is_wp_error( $fresh ) ) {
		update_option( 'takht_video_state', array( 'time' => time(), 'error' => $fresh->get_error_message() ), false );
		return $fresh;
	}
	$byid = array();
	foreach ( tg_videos_all() as $v ) {
		$byid[ $v['id'] ] = $v;
	}
	$added  = 0;
	$thumbs = 0;
	foreach ( $fresh as $f ) {
		if ( isset( $byid[ $f['id'] ] ) ) {
			$v          = $byid[ $f['id'] ];
			$v['title'] = $f['title'];
			$v['views'] = $f['views'] ?: $v['views'];
			$v['desc']  = $f['desc'] ?: $v['desc'];
		} else {
			$v = tg_video_normalize( $f );
			$added++;
		}
		$v['suggest'] = array_values( array_diff( tg_video_suggest( $v['title'] ), $v['posts'], $v['rejected'] ) );
		if ( '' === $v['thumb'] && $thumbs < 30 && '' === $xml ) {
			$v['thumb'] = tg_video_save_thumb( $v['id'] );
			$thumbs++;
		}
		$byid[ $v['id'] ] = $v;
	}
	update_option( 'takht_videos', array_values( $byid ), false );
	update_option( 'takht_video_state', array( 'time' => time(), 'error' => '', 'added' => $added, 'seen' => count( $fresh ) ), false );
	return array( 'added' => $added, 'seen' => count( $fresh ), 'total' => count( $byid ) );
}

/* once a day, and right away the first time a visitor arrives after the layer is installed */
add_action( 'takht_video_cron', 'tg_video_refresh' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'takht_video_cron' ) ) {
		wp_schedule_event( time() + 60, 'daily', 'takht_video_cron' );
	}
} );

/** Videos the owner linked to this article. */
function tg_videos_for_post( $post_id ) {
	return array_values( array_filter( tg_videos(), fn( $v ) => in_array( (int) $post_id, $v['posts'], true ) ) );
}

/** Data the player needs (title, Aparat, linked articles). */
function tg_video_payload( $videos ) {
	$out = array();
	foreach ( $videos as $v ) {
		$out[ $v['id'] ] = array(
			'title'  => $v['title'],
			'date'   => tg_video_date( $v['published'] ),
			'views'  => $v['views'] ? tg_num( $v['views'] ) : '',
			'aparat' => $v['aparat'],
			'dur'    => tg_video_dur_label( $v['duration'] ),
			'likes'  => ( $v['likes'] > 0 && tg_video_settings()['show_likes'] ) ? tg_num( $v['likes'] ) : '',
			'ncom'   => $v['ncomments'] ? tg_num( $v['ncomments'] ) : '',
			'page'   => function_exists( 'tg_video_link' ) ? tg_video_link( $v ) : '',
			'chapters' => function_exists( 'tg_video_chapters' ) ? tg_video_chapters( $v['desc'] ) : array(),
			'comments' => ( tg_video_settings()['comments'] && function_exists( 'tg_video_comments' ) ) ? array_map( fn( $c ) => array( 'a' => $c['author'], 't' => $c['text'], 'l' => $c['likes'] ? tg_num( $c['likes'] ) : '' ), array_slice( tg_video_comments( $v['id'] ), 0, 3 ) ) : array(),
			'posts'  => array_values( array_filter( array_map( function ( $id ) {
				$p = get_post( $id );
				return $p && 'publish' === $p->post_status ? array( 'title' => get_the_title( $p ), 'link' => get_permalink( $p ) ) : null;
			}, $v['posts'] ) ) ),
		);
	}
	return $out;
}

function tg_video_play_icon( $s = 28 ) {
	return '<svg viewBox="0 0 24 24" width="' . (int) $s . '" height="' . (int) $s . '" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.4-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z" fill="currentColor"/></svg>';
}

/** One video tile (thumbnail with the halo play button, title, date, views). `$big` for the featured screen. */
function tg_video_tile( $v, $class = '' ) {
	$series = tg_video_series( $v['title'] );
	ob_start();
	?>
	<article class="vid-tile <?php echo esc_attr( $class ); ?>" data-vid="<?php echo esc_attr( $v['id'] ); ?>" data-date="<?php echo esc_attr( $v['published'] ); ?>" data-views="<?php echo (int) $v['views']; ?>" data-likes="<?php echo (int) max( 0, $v['likes'] ); ?>" data-dur="<?php echo (int) $v['duration']; ?>" data-pl="<?php echo esc_attr( implode( ' ', $v['playlists'] ) ); ?>" data-series="<?php echo esc_attr( tg_video_norm( $series ) ); ?>" data-q="<?php echo esc_attr( tg_video_norm( $v['title'] ) ); ?>">
		<a class="vid-thumb" data-vid-play href="<?php echo esc_url( ( function_exists( 'tg_video_link' ) ? tg_video_link( $v ) : tg_video_url() ) . '#play' ); ?>" aria-label="<?php echo esc_attr( 'پخش ویدیو: ' . $v['title'] ); ?>">
			<img src="<?php echo esc_url( tg_video_thumb( $v ) ); ?>" alt="" loading="lazy" decoding="async">
			<span class="vid-halo" aria-hidden="true"><span><?php echo tg_video_play_icon( 26 ); // phpcs:ignore ?></span></span>
			<?php if ( $v['posts'] ) : ?><span class="vid-flag">مقاله دارد</span><?php endif; ?>
			<?php if ( 'none' !== $v['live'] ) : ?><span class="vid-live"><?php echo 'live' === $v['live'] ? 'پخش زنده' : 'به‌زودی'; ?></span><?php elseif ( $v['duration'] ) : ?><span class="vid-dur"><?php echo esc_html( tg_video_dur_label( $v['duration'] ) ); ?></span><?php endif; ?>
			<span class="vid-prog" aria-hidden="true"><i></i></span>
		</a>
		<div class="vid-meta">
			<h3><a href="<?php echo esc_url( function_exists( 'tg_video_link' ) ? tg_video_link( $v ) : tg_video_url() ); ?>"><?php echo esc_html( $v['title'] ); ?></a></h3>
			<small><?php echo esc_html( tg_video_date( $v['published'] ) ); ?><?php echo $v['views'] ? ' · ' . esc_html( tg_num( $v['views'] ) ) . ' بازدید' : ''; ?><?php echo ( $v['likes'] > 0 && tg_video_settings()['show_likes'] ) ? ' · ' . esc_html( tg_num( $v['likes'] ) ) . ' پسند' : ''; ?></small>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/** «این داستان را ببینید» under an article (single.php). */
function tg_video_article_card( $post_id ) {
	$s = tg_video_settings();
	if ( ! $s['article_cards'] ) {
		return '';
	}
	$vs = tg_videos_for_post( $post_id );
	if ( ! $vs ) {
		return '';
	}
	ob_start();
	?>
	<section class="vid-article" aria-label="ویدیوی این مطلب">
		<span class="vid-article-kicker"><?php echo tg_video_play_icon( 14 ); // phpcs:ignore ?> ویدیوی این مطلب</span>
		<div class="vid-article-row">
			<?php foreach ( array_slice( $vs, 0, 3 ) as $v ) { echo tg_video_tile( $v, 'is-article' ); } // phpcs:ignore ?>
		</div>
		<a class="vid-article-more" href="<?php echo esc_url( tg_video_url() ); ?>">همهٔ ویدیوها ←</a>
		<script type="application/json" class="vid-data"><?php echo wp_json_encode( tg_video_payload( $vs ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
	</section>
	<?php
	return ob_get_clean();
}

function tg_video_in_nav() {
	$s = tg_video_settings();
	return $s['nav_item'] && get_page_by_path( 'video' ) && tg_videos();
}

/** Assets wherever a video can appear. */
add_action( 'wp_enqueue_scripts', function () {
	$need = is_page_template( 'page-templates/video.php' ) || is_front_page() || ( is_singular( 'post' ) && tg_video_settings()['article_cards'] && tg_videos_for_post( get_queried_object_id() ) );
	if ( ! $need ) {
		return;
	}
	$uri = get_template_directory_uri();
	$s   = tg_video_settings();
	wp_enqueue_style( 'tg-video', $uri . '/assets/css/video.css', array( 'tg-wp' ), TG_VERSION );
	wp_enqueue_script( 'tg-video', $uri . '/assets/js/video.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'tg-video', 'TGVideo', array( 'note' => $s['note'], 'channel' => tg_video_channel_url( $s ) ) );
}, 21 );

require __DIR__ . '/video-api.php';
