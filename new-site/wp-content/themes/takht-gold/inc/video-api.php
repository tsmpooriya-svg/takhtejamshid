<?php
/**
 * Video layer, part 2 (2026-11-18, owner's request «هر قابلیتی که یوتیوب دارد»): what the YouTube Data API adds when the
 * owner has saved a key in «پنل ← محتوا ← ویدیوها» (the key is typed by the owner; it is never in the code).
 *
 * - The whole channel (not only the 15 newest), with duration, likes, comment count and live / premiere state.
 * - Live channel numbers (subscribers, views, videos), the channel avatar and banner (saved on this server).
 * - The channel's playlists (owner can hide any of them) → tabs on «سینمای تخت جمشید».
 * - A few top comments per video (owner can switch off) → shown on the video's own page and in the player.
 * - Chapters read from timestamps in a video's description → a clickable chapter list that seeks the player.
 * - A page per video, /video/<id>/, with its own title, description, Open Graph tags, schema.org VideoObject and an
 *   entry in the WordPress sitemap, so each video can be shared and found in search.
 *
 * Everything is fetched by the SERVER (YouTube is filtered in Iran) and stored in options:
 * `takht_videos` (videos, shared with inc/video.php), `takht_video_channel`, `takht_video_playlists`, `takht_video_comments`.
 * A whole refresh costs about 40 of the free daily 10,000 API units.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- small helpers ---------- */

/** "PT1H2M7S" → 3727 */
function tg_video_iso_seconds( $iso ) {
	if ( ! preg_match( '/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', (string) $iso, $m ) ) {
		return 0;
	}
	return ( (int) ( $m[1] ?? 0 ) ) * 86400 + ( (int) ( $m[2] ?? 0 ) ) * 3600 + ( (int) ( $m[3] ?? 0 ) ) * 60 + (int) ( $m[4] ?? 0 );
}

/** 1027 → «۱۷:۰۷» */
function tg_video_dur_label( $sec ) {
	$sec = (int) $sec;
	if ( $sec <= 0 ) {
		return '';
	}
	$h = intdiv( $sec, 3600 );
	$m = intdiv( $sec % 3600, 60 );
	$s = $sec % 60;
	return tg_fa( $h ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s ) );
}

/** Timestamps at the start of description lines ("00:00 آغاز", "(12:30) ...") → [[seconds, label], ...]. */
function tg_video_chapters( $desc ) {
	$out = array();
	foreach ( preg_split( '/\R/u', (string) $desc ) as $line ) {
		$line = strtr( trim( $line ), array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ) );
		if ( preg_match( '/^[\(\[]?((?:\d{1,2}:)?\d{1,2}:\d{2})[\)\]]?\s*[-–—:|]?\s*(.+)$/u', $line, $m ) ) {
			$p = array_reverse( array_map( 'intval', explode( ':', $m[1] ) ) );
			$out[] = array( $p[0] + 60 * ( $p[1] ?? 0 ) + 3600 * ( $p[2] ?? 0 ), trim( $m[2] ) );
		}
	}
	// YouTube's own rule: at least three, starting at 0:00
	return ( count( $out ) >= 3 && 0 === $out[0][0] ) ? $out : array();
}

/** Description as safe HTML: links clickable, line breaks kept, timestamps become chapter buttons. */
function tg_video_desc_html( $desc ) {
	$h = esc_html( trim( (string) $desc ) );
	$h = preg_replace( '#(https?://[^\s<]+)#u', '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>', $h );
	return nl2br( $h );
}

function tg_video_channel_info() {
	$c = get_option( 'takht_video_channel', array() );
	return is_array( $c ) ? $c : array();
}

/** Playlists shown on the site: not hidden by the owner, at least two videos. */
function tg_video_playlists( $all = false ) {
	$p = get_option( 'takht_video_playlists', array() );
	$p = is_array( $p ) ? $p : array();
	return $all ? $p : array_values( array_filter( $p, fn( $x ) => empty( $x['hidden'] ) && count( $x['ids'] ?? array() ) > 1 ) );
}

function tg_video_comments( $id ) {
	$c = get_option( 'takht_video_comments', array() );
	return is_array( $c ) && isset( $c[ $id ] ) ? $c[ $id ] : array();
}

/** Save a remote image on this server (uploads/takht-videos/<name>.jpg). Returns local URL or ''. */
function tg_video_save_image( $url, $name ) {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'takht-videos';
	wp_mkdir_p( $dir );
	$r = wp_remote_get( $url, array( 'timeout' => 20 ) );
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) || strlen( wp_remote_retrieve_body( $r ) ) < 1500 ) {
		return '';
	}
	$file = sanitize_file_name( $name ) . '.jpg';
	return false === file_put_contents( "$dir/$file", wp_remote_retrieve_body( $r ) ) ? '' : trailingslashit( $up['baseurl'] ) . 'takht-videos/' . $file . '?v=' . time(); // phpcs:ignore
}

/* ---------- reading from the API ---------- */

function tg_video_api( $path, $args, $key ) {
	$args['key'] = $key;
	$r = wp_remote_get( add_query_arg( $args, 'https://www.googleapis.com/youtube/v3/' . $path ), array( 'timeout' => 20 ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $j ) ) {
		return new WP_Error( 'takht_video', 'پاسخ YouTube API خوانده نشد.' );
	}
	if ( ! empty( $j['error'] ) ) {
		return new WP_Error( 'takht_video', 'YouTube API: ' . sanitize_text_field( $j['error']['message'] ?? 'خطا' ), array( 'reason' => $j['error']['errors'][0]['reason'] ?? '' ) );
	}
	return $j;
}

/** Every id in a playlist (50 per page, up to 1000). */
function tg_video_api_playlist_ids( $playlist, $key ) {
	$ids   = array();
	$token = '';
	for ( $i = 0; $i < 20; $i++ ) {
		$j = tg_video_api( 'playlistItems', array( 'part' => 'contentDetails', 'maxResults' => 50, 'playlistId' => $playlist, 'pageToken' => $token ), $key );
		if ( is_wp_error( $j ) ) {
			return $j;
		}
		foreach ( (array) ( $j['items'] ?? array() ) as $it ) {
			if ( ! empty( $it['contentDetails']['videoId'] ) ) {
				$ids[] = $it['contentDetails']['videoId'];
			}
		}
		$token = $j['nextPageToken'] ?? '';
		if ( ! $token ) {
			break;
		}
	}
	return $ids;
}

/**
 * Everything the site uses, in one plain array ("bundle"):
 * channel (API item), videos (API items), playlists [{id,title,ids}], comments {videoId: [API thread items]}.
 */
function tg_video_api_bundle( $channel, $key, $with_comments ) {
	$ch = tg_video_api( 'channels', array( 'part' => 'snippet,statistics,brandingSettings,contentDetails', 'id' => $channel ), $key );
	if ( is_wp_error( $ch ) ) {
		return $ch;
	}
	if ( empty( $ch['items'][0] ) ) {
		return new WP_Error( 'takht_video', 'کانال با این شماره پیدا نشد.' );
	}
	$ch      = $ch['items'][0];
	$uploads = $ch['contentDetails']['relatedPlaylists']['uploads'] ?? ( 'UU' . substr( $channel, 2 ) );
	$ids     = tg_video_api_playlist_ids( $uploads, $key );
	if ( is_wp_error( $ids ) ) {
		return $ids;
	}
	$videos = array();
	foreach ( array_chunk( $ids, 50 ) as $chunk ) {
		$j = tg_video_api( 'videos', array( 'part' => 'snippet,contentDetails,statistics,liveStreamingDetails', 'id' => implode( ',', $chunk ) ), $key );
		if ( is_wp_error( $j ) ) {
			return $j;
		}
		$videos = array_merge( $videos, (array) ( $j['items'] ?? array() ) );
	}
	$playlists = array();
	$pl        = tg_video_api( 'playlists', array( 'part' => 'snippet,contentDetails', 'channelId' => $channel, 'maxResults' => 50 ), $key );
	foreach ( is_wp_error( $pl ) ? array() : (array) ( $pl['items'] ?? array() ) as $p ) {
		$pids        = tg_video_api_playlist_ids( $p['id'], $key );
		$playlists[] = array( 'id' => $p['id'], 'title' => (string) ( $p['snippet']['title'] ?? '' ), 'ids' => is_wp_error( $pids ) ? array() : $pids );
	}
	$comments = array();
	if ( $with_comments ) {
		foreach ( $videos as $v ) {
			if ( (int) ( $v['statistics']['commentCount'] ?? 0 ) < 1 ) {
				continue;
			}
			$j = tg_video_api( 'commentThreads', array( 'part' => 'snippet', 'videoId' => $v['id'], 'order' => 'relevance', 'maxResults' => 8, 'textFormat' => 'plainText' ), $key );
			if ( ! is_wp_error( $j ) ) {
				$comments[ $v['id'] ] = (array) ( $j['items'] ?? array() );
			}
		}
	}
	return array( 'channel' => $ch, 'videos' => $videos, 'playlists' => $playlists, 'comments' => $comments );
}

/** Merge a bundle into the store. Keeps the owner's choices (hidden, featured, Aparat, article links, hidden playlists). */
function tg_video_apply_bundle( $b, $download = true ) {
	$s  = tg_video_settings();
	$ch = (array) ( $b['channel'] ?? array() );
	$old_ch = tg_video_channel_info();
	if ( $ch ) {
		$info = array(
			'title'  => (string) ( $ch['snippet']['title'] ?? '' ),
			'handle' => ltrim( (string) ( $ch['snippet']['customUrl'] ?? '' ), '@' ),
			'subs'   => (int) ( $ch['statistics']['subscriberCount'] ?? 0 ),
			'views'  => (int) ( $ch['statistics']['viewCount'] ?? 0 ),
			'count'  => (int) ( $ch['statistics']['videoCount'] ?? 0 ),
			'avatar' => $old_ch['avatar'] ?? '',
			'banner' => $old_ch['banner'] ?? '',
			'time'   => time(),
		);
		if ( $download ) {
			$a = $ch['snippet']['thumbnails']['high']['url'] ?? ( $ch['snippet']['thumbnails']['default']['url'] ?? '' );
			if ( $a && ( $u = tg_video_save_image( $a, 'channel-avatar' ) ) ) {
				$info['avatar'] = $u;
			}
			$bn = $ch['brandingSettings']['image']['bannerExternalUrl'] ?? '';
			if ( $bn && ( $u = tg_video_save_image( $bn . '=w2120-fcrop64=1,00005a57ffffa5a8-k-c0xffffffff-no-nd-rj', 'channel-banner' ) ) ) {
				$info['banner'] = $u;
			}
		}
		update_option( 'takht_video_channel', $info, false );
	}

	// playlists (owner's «hidden» kept)
	$old_pl = array();
	foreach ( tg_video_playlists( true ) as $p ) {
		$old_pl[ $p['id'] ] = $p;
	}
	$pls    = array();
	$member = array();
	foreach ( (array) ( $b['playlists'] ?? array() ) as $p ) {
		$pls[] = array( 'id' => $p['id'], 'title' => $p['title'], 'ids' => array_values( $p['ids'] ), 'hidden' => ! empty( $old_pl[ $p['id'] ]['hidden'] ) || ( ! isset( $old_pl[ $p['id'] ] ) && count( $p['ids'] ) < 2 ) );
		foreach ( $p['ids'] as $vid ) {
			$member[ $vid ][] = $p['id'];
		}
	}
	if ( isset( $b['playlists'] ) ) {
		update_option( 'takht_video_playlists', $pls, false );
	}

	// videos
	$byid = array();
	foreach ( tg_videos_all() as $v ) {
		$byid[ $v['id'] ] = $v;
	}
	$seen   = array();
	$added  = 0;
	$thumbs = 0;
	foreach ( (array) ( $b['videos'] ?? array() ) as $it ) {
		$id = $it['id'] ?? '';
		if ( ! $id ) {
			continue;
		}
		$sn  = $it['snippet'] ?? array();
		$st  = $it['statistics'] ?? array();
		$new = ! isset( $byid[ $id ] );
		$v   = $new ? tg_video_normalize( array( 'id' => $id ) ) : $byid[ $id ];
		$added += $new ? 1 : 0;
		$v['title']     = (string) ( $sn['title'] ?? $v['title'] );
		$v['desc']      = (string) ( $sn['description'] ?? $v['desc'] );
		$v['published'] = (string) ( $sn['publishedAt'] ?? $v['published'] );
		$v['views']     = (int) ( $st['viewCount'] ?? $v['views'] );
		$v['likes']     = isset( $st['likeCount'] ) ? (int) $st['likeCount'] : -1;
		$v['ncomments'] = (int) ( $st['commentCount'] ?? 0 );
		$v['duration']  = tg_video_iso_seconds( $it['contentDetails']['duration'] ?? '' );
		$v['live']      = in_array( $sn['liveBroadcastContent'] ?? 'none', array( 'live', 'upcoming' ), true ) ? $sn['liveBroadcastContent'] : 'none';
		$v['live_at']   = (string) ( $it['liveStreamingDetails']['scheduledStartTime'] ?? '' );
		$v['playlists'] = $member[ $id ] ?? array();
		$v['suggest']   = array_values( array_diff( tg_video_suggest( $v['title'] ), $v['posts'], $v['rejected'] ) );
		if ( $download && '' === $v['thumb'] && $thumbs < 40 ) {
			$v['thumb'] = tg_video_save_thumb( $id );
			$thumbs++;
		}
		$byid[ $id ] = $v;
		$seen[ $id ] = true;
	}
	// a video removed from the channel: kept, but hidden (nothing is deleted)
	foreach ( $byid as $id => $v ) {
		if ( ! isset( $seen[ $id ] ) && ! empty( $b['videos'] ) ) {
			$byid[ $id ]['gone'] = true;
		}
	}
	update_option( 'takht_videos', array_values( $byid ), false );

	// comments: author, text, likes, date only
	if ( ! empty( $b['comments'] ) ) {
		$cm = array();
		foreach ( $b['comments'] as $vid => $threads ) {
			foreach ( (array) $threads as $t ) {
				$c = $t['snippet']['topLevelComment']['snippet'] ?? array();
				if ( empty( $c['textDisplay'] ) ) {
					continue;
				}
				$cm[ $vid ][] = array(
					'author' => mb_substr( (string) ( $c['authorDisplayName'] ?? '' ), 0, 60 ),
					'text'   => mb_substr( wp_strip_all_tags( (string) $c['textDisplay'] ), 0, 600 ),
					'likes'  => (int) ( $c['likeCount'] ?? 0 ),
					'date'   => (string) ( $c['publishedAt'] ?? '' ),
					'replies' => (int) ( $t['snippet']['totalReplyCount'] ?? 0 ),
				);
			}
		}
		update_option( 'takht_video_comments', $cm, false );
	}
	update_option( 'takht_video_state', array( 'time' => time(), 'error' => '', 'added' => $added, 'seen' => count( $seen ), 'api' => true ), false );
	return array( 'added' => $added, 'seen' => count( $seen ), 'total' => count( $byid ) );
}

/* ------------------------------------------------------------
   A page per video: /video/<id>/
   ------------------------------------------------------------ */

add_action( 'init', function () {
	add_rewrite_rule( '^video/([A-Za-z0-9_-]{11})/?$', 'index.php?pagename=video&tg_vid=$matches[1]', 'top' );
	if ( get_option( 'tg_video_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'tg_video_rewrite', '1' );
	}
} );
add_filter( 'query_vars', function ( $v ) {
	$v[] = 'tg_vid';
	return $v;
} );

/** The video asked for on /video/<id>/ (or ?vid=), if it exists and is shown. */
function tg_video_current() {
	static $cur = false;
	if ( false !== $cur ) {
		return $cur;
	}
	$id  = get_query_var( 'tg_vid' ) ?: ( isset( $_GET['vid'] ) ? sanitize_text_field( wp_unslash( $_GET['vid'] ) ) : '' ); // phpcs:ignore
	$cur = null;
	if ( $id ) {
		foreach ( tg_videos() as $v ) {
			if ( $v['id'] === $id ) {
				$cur = $v;
				break;
			}
		}
	}
	return $cur;
}

function tg_video_link( $v ) {
	return trailingslashit( tg_video_url() ) . rawurlencode( $v['id'] ) . '/';
}

/* title, description, social cards and structured data for a single video */
add_filter( 'document_title_parts', function ( $parts ) {
	$v = tg_video_current();
	if ( $v ) {
		$parts['title'] = $v['title'] . ' — ویدیوهای جام تخت جمشید';
	}
	return $parts;
} );
add_action( 'wp_head', function () {
	$v = tg_video_current();
	if ( ! $v ) {
		return;
	}
	$desc = wp_trim_words( '' !== trim( $v['desc'] ) ? $v['desc'] : tg_video_settings()['intro'], 40, '…' );
	$img  = tg_video_thumb( $v );
	$url  = tg_video_link( $v );
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
	if ( ! defined( 'WPSEO_VERSION' ) && ! class_exists( 'RankMath' ) ) {
		foreach ( array( 'og:type' => 'video.other', 'og:title' => $v['title'], 'og:description' => $desc, 'og:image' => $img, 'og:url' => $url, 'og:video' => 'https://www.youtube.com/embed/' . $v['id'], 'twitter:card' => 'summary_large_image' ) as $k => $val ) {
			printf( '<meta %s="%s" content="%s">' . "\n", 0 === strpos( $k, 'og:' ) ? 'property' : 'name', esc_attr( $k ), esc_attr( $val ) );
		}
	}
	$ld = array(
		'@context'     => 'https://schema.org',
		'@type'        => 'VideoObject',
		'name'         => $v['title'],
		'description'  => $desc,
		'thumbnailUrl' => array( $img ),
		'uploadDate'   => $v['published'],
		'embedUrl'     => 'https://www.youtube.com/embed/' . $v['id'],
		'url'          => $url,
		'publisher'    => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ),
	);
	if ( $v['duration'] ) {
		$ld['duration'] = 'PT' . intdiv( $v['duration'], 60 ) . 'M' . ( $v['duration'] % 60 ) . 'S';
	}
	if ( $v['views'] ) {
		$ld['interactionStatistic'] = array( '@type' => 'InteractionCounter', 'interactionType' => array( '@type' => 'WatchAction' ), 'userInteractionCount' => $v['views'] );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
}, 2 );
// the theme's reader layer prints og: tags for pages; on a video page ours are the right ones
add_filter( 'tg_reader_og_enabled', fn( $on ) => tg_video_current() ? false : $on );

/* every shown video in the WordPress sitemap (wp-sitemap.xml) */
add_action( 'init', function () {
	if ( ! class_exists( 'WP_Sitemaps_Provider' ) || ! function_exists( 'wp_register_sitemap_provider' ) ) {
		return;
	}
	if ( ! class_exists( 'TG_Video_Sitemap' ) ) {
		class TG_Video_Sitemap extends WP_Sitemaps_Provider { // phpcs:ignore
			public function __construct() {
				$this->name        = 'videos';
				$this->object_type = 'videos';
			}
			public function get_url_list( $page_num, $object_subtype = '' ) {
				return array_map( fn( $v ) => array( 'loc' => tg_video_link( $v ), 'lastmod' => $v['published'] ), tg_videos() );
			}
			public function get_max_num_pages( $object_subtype = '' ) {
				return tg_videos() ? 1 : 0;
			}
		}
	}
	wp_register_sitemap_provider( 'videos', new TG_Video_Sitemap() );
}, 20 );
