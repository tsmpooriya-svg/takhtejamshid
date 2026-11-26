<?php
/**
 * Plugin Name: Takht — گزارش‌های بازدیدکنندگان
 * Description: Visitors can report a mistake in an article, say they own a photo that is missing from the archive, or send a purchase request from the shop page. Reports are stored privately (never shown on the site) and listed under «پنل تخت جمشید ← گزارش‌های بازدیدکنندگان». No file uploads, no IP addresses stored, and a report never changes an article by itself.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAKHT_REPORTS_CAP', 'edit_others_posts' ); // editors and administrators, same as the panel.
define( 'TAKHT_REPORTS_PER_HOUR', 5 );              // per visitor.
define( 'TAKHT_REPORTS_MAX_OPEN', 300 );            // unread reports the site will hold before it stops accepting more.

function takht_reports_kinds() {
	return array( 'error' => 'گزارش اشتباه', 'photo' => 'عکس گمشده', 'order' => 'درخواست خرید' );
}

add_action(
	'init',
	function () {
		register_post_type(
			'takht_report',
			array(
				'label'               => 'گزارش‌های بازدیدکنندگان',
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'editor' ),
				'can_export'          => true,
			)
		);
	}
);

/* ------------------------------------------------------------
   Receiving a report
   ------------------------------------------------------------ */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'takht/v1',
			'/report',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'takht_reports_receive',
			)
		);
	}
);

function takht_reports_open_count() {
	return (int) wp_count_posts( 'takht_report' )->pending;
}

function takht_reports_error( $code, $message, $status ) {
	return new WP_Error( $code, $message, array( 'status' => $status ) );
}

function takht_reports_receive( WP_REST_Request $req ) {
	$kinds   = takht_reports_kinds();
	$kind    = sanitize_key( (string) $req['kind'] );
	$post    = get_post( absint( $req['post'] ) );
	$message = trim( sanitize_textarea_field( (string) $req['message'] ) );
	$name    = mb_substr( sanitize_text_field( (string) $req['name'] ), 0, 80 );
	$contact = mb_substr( sanitize_text_field( (string) $req['contact'] ), 0, 120 );
	$image   = mb_substr( sanitize_text_field( (string) $req['image'] ), 0, 300 );
	$item    = 'order' === $kind ? preg_replace( '/[^0-9A-Za-z\-]/', '', (string) $req['item'] ) : '';

	// Bots fill the hidden field or submit within a moment of the page loading: answer as if it worked, store nothing.
	if ( '' !== trim( (string) $req['website'] ) || (int) $req['elapsed'] < 3000 ) {
		return array( 'ok' => true );
	}
	// A purchase request («order») comes from the shop page; the other kinds from an article.
	$type_ok = 'order' === $kind
		? ( $post && 'page' === $post->post_type && 'shop' === $post->post_name )
		: ( $post && 'post' === $post->post_type );
	if ( ! isset( $kinds[ $kind ] ) || ! $post || ! $type_ok || 'publish' !== $post->post_status ) {
		return takht_reports_error( 'takht_bad_request', 'این گزارش ناقص است. صفحه را تازه کنید و دوباره بفرستید.', 400 );
	}
	if ( mb_strlen( $message ) < 10 ) {
		return takht_reports_error( 'takht_short', 'لطفاً کمی بیشتر توضیح دهید (دست‌کم ۱۰ حرف).', 400 );
	}
	if ( mb_strlen( $message ) > 2000 ) {
		return takht_reports_error( 'takht_long', 'متن گزارش بیش از ۲۰۰۰ حرف است؛ کوتاه‌ترش کنید.', 400 );
	}
	if ( preg_match_all( '#https?://#i', $message ) > 2 ) {
		return takht_reports_error( 'takht_links', 'گزارش نمی‌تواند بیش از دو پیوند داشته باشد.', 400 );
	}
	if ( 'order' === $kind && '' === $contact ) {
		return takht_reports_error( 'takht_contact', 'برای پاسخ به درخواست خرید، شمارهٔ تماس یا ایمیل لازم است.', 400 );
	}
	// a photo report may carry the photo itself (2026-11-27); it waits, closed to the public, for the owner's approval
	$files = 'photo' === $kind ? $req->get_file_params() : array();
	$file  = ( isset( $files['photo'] ) && UPLOAD_ERR_NO_FILE !== (int) $files['photo']['error'] ) ? $files['photo'] : null;
	if ( 'photo' === $kind && '' === $contact && ! $file ) {
		return takht_reports_error( 'takht_contact', 'یا خود عکس را بفرستید، یا راهی برای تماس با شما بنویسید تا عکس را بگیریم.', 400 );
	}
	// A photo report may only name an image that really is in that article.
	if ( '' !== $image && false === strpos( $post->post_content, $image ) ) {
		$image = '';
	}

	// The limit is counted per visitor without keeping the address: only a salted hash, for one hour.
	$key  = 'takht_rep_' . md5( wp_salt() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore
	$sent = (int) get_transient( $key );
	if ( $sent >= TAKHT_REPORTS_PER_HOUR ) {
		return takht_reports_error( 'takht_slow_down', 'در یک ساعت گذشته چند گزارش فرستاده‌اید. کمی بعد دوباره تلاش کنید.', 429 );
	}
	if ( takht_reports_open_count() >= TAKHT_REPORTS_MAX_OPEN ) {
		return takht_reports_error( 'takht_full', 'در حال حاضر گزارش تازه نمی‌پذیریم. بعداً دوباره تلاش کنید.', 429 );
	}

	$stored = '';
	if ( $file ) {
		$stored = takht_reports_store_photo( $file );
		if ( is_wp_error( $stored ) ) {
			return $stored;
		}
	}

	$id = wp_insert_post(
		array(
			'post_type'    => 'takht_report',
			'post_status'  => 'pending',
			'post_parent'  => $post->ID,
			'post_title'   => $kinds[ $kind ] . ': ' . $post->post_title,
			'post_content' => $message,
			'meta_input'   => array(
				'_tr_kind'    => $kind,
				'_tr_name'    => $name,
				'_tr_contact' => $contact,
				'_tr_image'   => $image,
				'_tr_item'    => $item,
				'_tr_state'   => 'order' === $kind ? 'new' : '',
				'_tr_file'    => $stored,
			),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return takht_reports_error( 'takht_failed', 'ثبت گزارش ممکن نشد. کمی بعد دوباره تلاش کنید.', 500 );
	}
	set_transient( $key, $sent + 1, HOUR_IN_SECONDS );
	if ( 'order' === $kind ) {
		do_action( 'takht_order_received', $id ); // e-mail to the owner: mu-plugins/takht-panel/shop.php
		// card-to-card (theme inc/shop-pay.php): an available item with one price gets the payment step at once
		$pay = function_exists( 'tg_shop_pay_start' ) ? tg_shop_pay_start( $id, $item ) : null;
		if ( $pay ) {
			return array( 'ok' => true, 'pay' => $pay );
		}
	}
	return array( 'ok' => true );
}

/* ------------------------------------------------------------
   A visitor's photo (2026-11-27)
   Kept in uploads/takht-visitor/ (closed to the web by .htaccess), rebuilt from its pixels (no hidden payload or
   metadata survives), at most 2400 px, as JPEG, under a random name. It reaches the site only when the owner presses
   «جای عکس گم‌شده بگذار» in «پنل ← گزارش‌های خوانندگان» (takht-panel/tools.php: takht_tools_report_place()).
   ------------------------------------------------------------ */

function takht_reports_photo_dir() {
	$up  = wp_upload_dir( null, false );
	$dir = $up['basedir'] . '/takht-visitor';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! is_file( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
	}
	return $dir;
}

/** Check and store an uploaded photo. Returns the stored file name or a WP_Error for the visitor. */
function takht_reports_store_photo( $f ) {
	$fail = fn( $m ) => takht_reports_error( 'takht_photo', $m, 400 );
	if ( UPLOAD_ERR_OK !== (int) $f['error'] || empty( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
		return $fail( 'فایل عکس کامل نرسید. دوباره انتخاب کنید و بفرستید.' );
	}
	if ( (int) $f['size'] > 8 * MB_IN_BYTES ) {
		return $fail( 'عکس بزرگ‌تر از ۸ مگابایت است. نسخهٔ کوچک‌تری بفرستید.' );
	}
	$ok = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) );
	$sz = @getimagesize( $f['tmp_name'] ); // phpcs:ignore
	if ( empty( $ok['type'] ) || ! $sz || ! in_array( $sz['mime'] ?? '', array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return $fail( 'فقط عکس JPG، PNG یا WebP پذیرفته می‌شود.' );
	}
	if ( $sz[0] < 150 || $sz[1] < 150 ) {
		return $fail( 'این عکس خیلی کوچک است (کمتر از ۱۵۰ پیکسل).' );
	}
	$ed = wp_get_image_editor( $f['tmp_name'] );
	if ( is_wp_error( $ed ) ) {
		return $fail( 'این عکس خوانده نشد. با فرمت دیگری (JPG) بفرستید.' );
	}
	$ed->resize( 2400, 2400, false ); // only shrinks
	$ed->set_quality( 90 );
	$name  = wp_generate_password( 24, false, false ) . '.jpg';
	$saved = $ed->save( takht_reports_photo_dir() . '/' . $name, 'image/jpeg' );
	if ( is_wp_error( $saved ) ) {
		return takht_reports_error( 'takht_photo_save', 'نگه‌داشتن عکس ممکن نشد. کمی بعد دوباره تلاش کنید.', 500 );
	}
	return basename( $saved['path'] );
}

/** The stored photo for the panel (owner only): admin-post.php?action=takht_report_photo&id=N&_wpnonce=… */
add_action( 'admin_post_takht_report_photo', function () {
	$id = absint( $_GET['id'] ?? 0 ); // phpcs:ignore
	if ( ! current_user_can( TAKHT_REPORTS_CAP ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'takht_report_photo_' . $id ) ) { // phpcs:ignore
		wp_die( 'اجازه ندارید.', '', array( 'response' => 403 ) );
	}
	$name = basename( (string) get_post_meta( $id, '_tr_file', true ) );
	$path = takht_reports_photo_dir() . '/' . $name;
	if ( '' === $name || ! is_file( $path ) ) {
		wp_die( 'عکس پیدا نشد.', '', array( 'response' => 404 ) );
	}
	header( 'Content-Type: image/jpeg' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Cache-Control: private, max-age=86400' );
	readfile( $path ); // phpcs:ignore
	exit;
} );

/* ------------------------------------------------------------
   Reading the reports (wp-admin)
   ------------------------------------------------------------ */

add_action(
	'admin_menu',
	function () {
		$n     = takht_reports_open_count();
		$label = 'گزارش‌های بازدیدکنندگان' . ( $n ? ' <span class="awaiting-mod">' . number_format_i18n( $n ) . '</span>' : '' );
		if ( function_exists( 'takht_panel_screen' ) ) {
			$hook = add_submenu_page( 'takht-panel', 'گزارش‌های بازدیدکنندگان', $label, TAKHT_REPORTS_CAP, 'takht-reports', 'takht_reports_screen' );
		} else {
			$hook = add_management_page( 'گزارش‌های بازدیدکنندگان', $label, TAKHT_REPORTS_CAP, 'takht-reports', 'takht_reports_screen' );
		}
		add_action( 'load-' . $hook, 'takht_reports_handle_action' );
	},
	20
);

function takht_reports_url( $args = array() ) {
	$base = function_exists( 'takht_panel_screen' ) ? 'admin.php' : 'tools.php';
	return add_query_arg( array_merge( array( 'page' => 'takht-reports' ), $args ), admin_url( $base ) );
}

/** done / reopen / trash / restore. Nothing here deletes a report for good, and nothing touches an article. */
function takht_reports_handle_action() {
	if ( empty( $_POST['takht_report_do'] ) || empty( $_POST['report'] ) ) {
		return;
	}
	$id = absint( $_POST['report'] );
	$do = sanitize_key( wp_unslash( $_POST['takht_report_do'] ) );
	check_admin_referer( 'takht_report_' . $id );
	$report = get_post( $id );
	if ( ! current_user_can( TAKHT_REPORTS_CAP ) || ! $report || 'takht_report' !== $report->post_type ) {
		wp_die( 'اجازهٔ این کار را ندارید.' );
	}
	if ( 'done' === $do ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'private' ) );
	} elseif ( 'reopen' === $do ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
	} elseif ( 'trash' === $do ) {
		wp_trash_post( $id );
	} elseif ( 'restore' === $do ) {
		wp_untrash_post( $id );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
	}
	$view = isset( $_POST['view'] ) ? sanitize_key( wp_unslash( $_POST['view'] ) ) : 'pending';
	wp_safe_redirect( takht_reports_url( array( 'view' => $view, 'did' => $do ) ) );
	exit;
}

function takht_reports_button( $id, $do, $label, $view, $class = '' ) {
	ob_start();
	?>
	<form method="post" style="display:inline">
		<?php wp_nonce_field( 'takht_report_' . $id ); ?>
		<input type="hidden" name="report" value="<?php echo (int) $id; ?>">
		<input type="hidden" name="view" value="<?php echo esc_attr( $view ); ?>">
		<button class="button <?php echo esc_attr( $class ); ?>" name="takht_report_do" value="<?php echo esc_attr( $do ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
	return ob_get_clean();
}

function takht_reports_screen() {
	if ( ! current_user_can( TAKHT_REPORTS_CAP ) ) {
		return;
	}
	$views  = array( 'pending' => 'تازه', 'private' => 'رسیدگی‌شده', 'trash' => 'زباله‌دان' );
	$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'pending'; // phpcs:ignore
	$view   = isset( $views[ $view ] ) ? $view : 'pending';
	$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore
	$counts = wp_count_posts( 'takht_report' );
	$kinds  = takht_reports_kinds();
	$query  = new WP_Query(
		array(
			'post_type'      => 'takht_report',
			'post_status'    => $view,
			'posts_per_page' => 30,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	$did    = array( 'done' => 'گزارش به «رسیدگی‌شده» رفت.', 'reopen' => 'گزارش به «تازه» برگشت.', 'trash' => 'گزارش به زباله‌دان رفت.', 'restore' => 'گزارش بازگردانده شد.' );
	?>
	<div class="wrap" dir="rtl">
		<h1>گزارش‌های بازدیدکنندگان</h1>
		<p>خوانندگان از پایین هر مقاله می‌توانند اشتباهی را گزارش کنند یا بگویند عکس گمشده‌ای را دارند. گزارش‌ها روی سایت نمایش داده نمی‌شوند و هیچ مقاله‌ای را خودبه‌خود تغییر نمی‌دهند؛ تصمیم با شماست.</p>
		<?php if ( isset( $_GET['did'], $did[ $_GET['did'] ] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $did[ sanitize_key( wp_unslash( $_GET['did'] ) ) ] ); // phpcs:ignore ?></p></div>
		<?php endif; ?>
		<ul class="subsubsub">
			<?php
			$i = 0;
			foreach ( $views as $k => $l ) :
				$i++;
				?>
				<li><a href="<?php echo esc_url( takht_reports_url( array( 'view' => $k ) ) ); ?>"<?php echo $k === $view ? ' class="current"' : ''; ?>><?php echo esc_html( $l ); ?> <span class="count">(<?php echo esc_html( number_format_i18n( (int) ( $counts->$k ?? 0 ) ) ); ?>)</span></a><?php echo $i < count( $views ) ? ' |' : ''; ?></li>
			<?php endforeach; ?>
		</ul>
		<table class="wp-list-table widefat striped" style="margin-top:12px">
			<thead><tr><th style="width:110px">تاریخ</th><th style="width:110px">نوع</th><th style="width:22%">مقاله</th><th>متن گزارش</th><th style="width:16%">فرستنده</th><th style="width:210px">کار</th></tr></thead>
			<tbody>
			<?php if ( ! $query->posts ) : ?>
				<tr><td colspan="6">گزارشی در این بخش نیست.</td></tr>
			<?php endif; ?>
			<?php
			foreach ( $query->posts as $r ) :
				$article = get_post( $r->post_parent );
				$kind    = (string) get_post_meta( $r->ID, '_tr_kind', true );
				$image   = (string) get_post_meta( $r->ID, '_tr_image', true );
				$name    = (string) get_post_meta( $r->ID, '_tr_name', true );
				$contact = (string) get_post_meta( $r->ID, '_tr_contact', true );
				?>
				<tr>
					<td><?php echo esc_html( function_exists( 'tg_date' ) ? tg_date( $r ) : get_the_date( '', $r ) ); ?><br><small><?php echo esc_html( get_the_time( 'H:i', $r ) ); ?></small></td>
					<td><strong><?php echo esc_html( $kinds[ $kind ] ?? $kind ); ?></strong></td>
					<td>
						<?php if ( $article ) : ?>
							<a href="<?php echo esc_url( get_permalink( $article ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $article ) ); ?></a>
							<div class="row-actions visible"><a href="<?php echo esc_url( get_edit_post_link( $article ) ); ?>">ویرایش مقاله</a></div>
						<?php else : ?>
							—
						<?php endif; ?>
					</td>
					<td>
						<?php echo nl2br( esc_html( $r->post_content ) ); ?>
						<?php if ( $image ) : ?><p><small>عکس: <code dir="ltr"><?php echo esc_html( $image ); ?></code></small></p><?php endif; ?>
					</td>
					<td><?php echo esc_html( $name ?: '—' ); ?><?php if ( $contact ) : ?><br><span dir="auto"><?php echo esc_html( $contact ); ?></span><?php endif; ?></td>
					<td>
						<?php
						// phpcs:disable
						if ( 'pending' === $view ) {
							echo takht_reports_button( $r->ID, 'done', 'رسیدگی شد', $view, 'button-primary' ) . ' ' . takht_reports_button( $r->ID, 'trash', 'زباله‌دان', $view );
						} elseif ( 'private' === $view ) {
							echo takht_reports_button( $r->ID, 'reopen', 'برگرداندن به تازه‌ها', $view );
						} else {
							echo takht_reports_button( $r->ID, 'restore', 'بازگردانی', $view );
						}
						// phpcs:enable
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		$links = paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'total' => $query->max_num_pages, 'current' => $paged ) );
		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . $links . '</div></div>'; // phpcs:ignore
		}
		?>
		<p class="description">گزارش‌های زباله‌دان را وردپرس پس از ۳۰ روز خودش پاک می‌کند. نشانی اینترنتی (IP) فرستنده ذخیره نمی‌شود.</p>
	</div>
	<?php
}
