<?php
/** Contact presentation and private inquiry intake. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_contact_image_id( $value ) {
	if ( ! is_int( $value ) && ! ( is_string( $value ) && ctype_digit( $value ) ) ) { return 0; }
	$id = (int) $value;
	if ( $id <= 0 || ! wp_attachment_is_image( $id ) || 'trash' === get_post_status( $id ) ) { return 0; }
	$url = wp_get_attachment_image_url( $id, 'ahrom-banner' );
	return $url && ahrom_sanat_article_media_url( $url ) ? $id : 0;
}

function ahrom_sanat_contact_hero_data( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'page' !== $post->post_type || ( 'contact' !== $post->post_name && 'page-contact.php' !== get_page_template_slug( $post ) ) ) { return array(); }
	$text = static function ( $value ) { return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : ''; };
	$title = $text( $post->post_title );
	$data = array( 'page_title' => '' !== $title ? $title : __( 'تماس با ما', 'ahrom-sanat' ), 'eyebrow' => '', 'title' => '', 'highlight' => '', 'description' => '', 'image' => 0, 'collage' => array(), 'dock' => array(), 'locked' => post_password_required( $post ) );
	if ( $data['locked'] ) { $data['title'] = $data['page_title']; return $data; }
	$hero = function_exists( 'get_field' ) ? get_field( 'contact_hero', $post->ID ) : array();
	$hero = is_array( $hero ) ? $hero : array();
	foreach ( array( 'eyebrow', 'title', 'highlight', 'description' ) as $key ) { $data[$key] = $text( $hero[$key] ?? '' ); }
	if ( '' === $data['title'] . $data['highlight'] ) { $data['title'] = $data['page_title']; }
	$data['image'] = ahrom_sanat_contact_image_id( $hero['image'] ?? 0 );
	foreach ( array( 'collage_1', 'collage_2' ) as $key ) {
		$row = is_array( $hero[$key] ?? null ) ? $hero[$key] : array(); $image = ahrom_sanat_contact_image_id( $row['image'] ?? 0 );
		if ( $image ) { $data['collage'][] = array( 'image' => $image, 'caption' => $text( $row['caption'] ?? '' ) ); }
	}
	foreach ( array( 'phone' => 'تلفن تماس مستقیم', 'mobile' => 'شماره تماس موبایل', 'hours' => 'ساعات پاسخگویی', 'address' => 'نشانی دفتر مرکزی' ) as $key => $label ) {
		$value = ahrom_sanat_get_setting( 'site_' . $key );
		if ( 'hours' === $key && '' === $value ) { $value = $text( $hero['hours_note'] ?? '' ); }
		if ( '' !== $value ) { $data['dock'][] = array( 'key' => $key, 'label' => $label, 'value' => $value, 'url' => in_array( $key, array( 'phone', 'mobile' ), true ) ? ahrom_sanat_phone_uri( $value ) : '' ); }
	}
	return $data;
}

/** Recipient is private configuration, never the public company email or a source-code default. */
function ahrom_sanat_inquiry_recipient() {
	$value = get_option( 'ahrom_sanat_inquiry_recipient', '' );
	return is_string( $value ) && is_email( $value ) ? $value : '';
}
function ahrom_sanat_inquiry_limit() { return min( 5 * MB_IN_BYTES, wp_max_upload_size() ); }
function ahrom_sanat_inquiry_extensions() { return class_exists( 'ZipArchive' ) ? 'PDF / STEP / STP / DXF / ZIP' : 'PDF / STEP / STP / DXF'; }
function ahrom_sanat_inquiry_page( $id ) {
	if ( ! is_int( $id ) && ! ( is_string( $id ) && ctype_digit( $id ) ) ) { return null; }
	$post = get_post( absint( $id ) );
	return $post && 'page' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password && ( 'contact' === $post->post_name || 'page-contact.php' === get_page_template_slug( $post ) ) ? $post : null;
}
function ahrom_sanat_inquiry_register() {
	register_post_type( 'ahrom_inquiry', array( 'labels' => array( 'name' => 'درخواست‌های تماس', 'singular_name' => 'درخواست تماس', 'edit_item' => 'جزئیات درخواست', 'all_items' => 'همه درخواست‌ها' ), 'public' => false, 'publicly_queryable' => false, 'exclude_from_search' => true, 'show_in_rest' => false, 'can_export' => false, 'delete_with_user' => false, 'show_ui' => true, 'rewrite' => false, 'query_var' => false, 'supports' => false, 'menu_icon' => 'dashicons-email-alt', 'map_meta_cap' => false, 'capabilities' => array( 'edit_post' => 'manage_options', 'read_post' => 'manage_options', 'delete_post' => 'manage_options', 'edit_posts' => 'manage_options', 'edit_others_posts' => 'manage_options', 'publish_posts' => 'manage_options', 'read_private_posts' => 'manage_options', 'delete_posts' => 'manage_options', 'delete_private_posts' => 'manage_options', 'delete_published_posts' => 'manage_options', 'delete_others_posts' => 'manage_options', 'edit_private_posts' => 'manage_options', 'edit_published_posts' => 'manage_options', 'create_posts' => 'do_not_allow' ) ) );
}
add_action( 'init', 'ahrom_sanat_inquiry_register' );
// Listing many requests must not preload every multi-megabyte attachment into memory.
add_action( 'pre_get_posts', static function ( $query ) { if ( 'ahrom_inquiry' === $query->get( 'post_type' ) ) { $query->set( 'update_post_meta_cache', false ); } } );
add_filter( 'wp_insert_post_data', static function ( $data ) { if ( 'ahrom_inquiry' === $data['post_type'] && 'trash' !== $data['post_status'] ) { $data['post_status'] = 'private'; } return $data; } );
function ahrom_sanat_inquiry_settings() {
	register_setting( 'ahrom_inquiry', 'ahrom_sanat_inquiry_recipient', array( 'type' => 'string', 'show_in_rest' => false, 'sanitize_callback' => static function ( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value || ( is_email( $value ) && ! preg_match( '/[\r\n]/', $value ) ) ) { return $value; }
		add_settings_error( 'ahrom_inquiry', 'recipient', 'نشانی ایمیل معتبر وارد کنید.' ); return ahrom_sanat_inquiry_recipient();
	} ) );
}
add_action( 'admin_init', 'ahrom_sanat_inquiry_settings' );
add_action( 'admin_menu', static function () { add_submenu_page( 'edit.php?post_type=ahrom_inquiry', 'تنظیمات ارسال', 'تنظیمات ارسال', 'manage_options', 'ahrom-inquiry-settings', 'ahrom_sanat_inquiry_settings_page' ); } );
function ahrom_sanat_inquiry_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	echo '<div class="wrap"><h1>تنظیمات ارسال درخواست‌ها</h1>'; settings_errors();
	echo '<p>درخواست‌ها در بخش خصوصی مدیریت ذخیره می‌شوند. اعلان شامل متن درخواست و لینک مدیریت است؛ فایل پیوست لینک عمومی ندارد. خالی‌کردن مقصد، دریافت فرم را غیرفعال می‌کند.</p><form method="post" action="options.php">'; settings_fields( 'ahrom_inquiry' );
	echo '<label for="ahrom-recipient">ایمیل دریافت اعلان درخواست‌ها</label> <input id="ahrom-recipient" type="email" dir="ltr" class="regular-text" name="ahrom_sanat_inquiry_recipient" value="' . esc_attr( ahrom_sanat_inquiry_recipient() ) . '">'; submit_button(); echo '</form></div>';
}
/** Host-only HttpOnly visitor cookie binds anonymous nonces and idempotency keys. */
function ahrom_sanat_inquiry_visitor( $create = false ) {
	$value = $_COOKIE['ahrom_inquiry_visitor'] ?? '';
	if ( is_string( $value ) && preg_match( '/\A[a-f0-9]{64}\z/', $value ) ) { return $value; }
	if ( ! $create || headers_sent() ) { return ''; }
	$value = bin2hex( random_bytes( 32 ) );
	setcookie( 'ahrom_inquiry_visitor', $value, array( 'expires' => time() + DAY_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) ); $_COOKIE['ahrom_inquiry_visitor'] = $value;
	return $value;
}
add_action( 'template_redirect', static function () {
	if ( is_page_template( 'page-contact.php' ) || is_page( 'contact' ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); } nocache_headers(); ahrom_sanat_inquiry_visitor( true );
	}
} );
function ahrom_sanat_inquiry_hash( $value ) { return hash_hmac( 'sha256', $value, wp_salt( 'nonce' ) ); }
function ahrom_sanat_inquiry_length( $value ) { return preg_match_all( '/./us', $value ); }
function ahrom_sanat_inquiry_values( $input ) {
	$values = array(); $errors = array();
	foreach ( array( 'full_name' => 100, 'company' => 150, 'phone' => 40, 'email' => 254, 'message' => 5000 ) as $key => $max ) {
		$raw = $input[$key] ?? ''; if ( ! is_string( $raw ) ) { $errors[$key] = 'مقدار فیلد معتبر نیست.'; $raw = ''; }
		if ( strlen( $raw ) > 4 * $max ) { $errors[$key] = 'متن واردشده بیش از حد طولانی است.'; $raw = ''; }
		$values[$key] = 'message' === $key ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		if ( ahrom_sanat_inquiry_length( $values[$key] ) > $max ) { $errors[$key] = 'متن واردشده بیش از حد طولانی است.'; }
	}
	if ( ahrom_sanat_inquiry_length( $values['full_name'] ) < 2 ) { $errors['full_name'] = 'نام و نام خانوادگی را وارد کنید.'; }
	$phone = strtr( $values['phone'], array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
	$normalized = preg_replace( '/[\s().-]/', '', $phone );
	if ( ! preg_match( '/\A\+?[0-9]{7,15}\z/', $normalized ) ) { $errors['phone'] = 'شماره تماس معتبر با ۷ تا ۱۵ رقم وارد کنید.'; } else { $values['phone'] = $normalized; }
	if ( '' !== $values['email'] && ( ! is_email( $values['email'] ) || preg_match( '/[\r\n]/', is_string( $input['email'] ?? null ) ? $input['email'] : '' ) ) ) { $errors['email'] = 'ایمیل معتبر وارد کنید یا این فیلد را خالی بگذارید.'; }
	if ( ! preg_match( '/[^\s\p{Z}\x{200B}\x{FEFF}]/u', $values['message'] ) ) { $errors['message'] = 'شرح درخواست یا پیام را وارد کنید.'; }
	return array( $values, $errors );
}
/** Signature/extension checks; files are never executed, extracted or added to public media. */
function ahrom_sanat_inquiry_file_data( $bytes, $filename, $path = '' ) {
	$name = sanitize_file_name( wp_basename( str_replace( '\\', '/', $filename ) ) ); $ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$error = new WP_Error( 'attachment', 'نوع یا محتوای فایل معتبر نیست. PDF، STEP، STP، DXF یا ZIP مجاز ارسال کنید.' );
	if ( ! is_string( $bytes ) || ! strlen( $bytes ) || strlen( $bytes ) > ahrom_sanat_inquiry_limit() || strlen( $name ) > 200 ) { return new WP_Error( 'attachment', 'فایل خالی یا بزرگ‌تر از حد مجاز است.' ); }
	$mime = '';
	if ( 'pdf' === $ext && 0 === strpos( $bytes, '%PDF-' ) && false !== strpos( substr( $bytes, -2048 ), '%%EOF' ) ) { $mime = 'application/pdf'; }
	if ( in_array( $ext, array( 'step', 'stp' ), true ) && preg_match( '/\A(?:\xEF\xBB\xBF)?\s*ISO-10303-21;/i', $bytes ) && false !== stripos( substr( $bytes, -2048 ), 'END-ISO-10303-21;' ) && ! preg_match( '/<\?(?:php|=)|<script\b/i', $bytes ) ) { $mime = 'application/step'; }
	if ( 'dxf' === $ext && ( 0 === strpos( $bytes, "AutoCAD Binary DXF\r\n\x1a\0" ) || preg_match( '/\A(?:\xEF\xBB\xBF)?\s*0\s*[\r\n]+\s*SECTION\b/i', $bytes ) ) && false !== strpos( substr( $bytes, -2048 ), 'EOF' ) && ! preg_match( '/<\?(?:php|=)|<script\b/i', $bytes ) ) { $mime = 'application/dxf'; }
	if ( 'zip' === $ext && class_exists( 'ZipArchive' ) && $path && 0 === strpos( $bytes, "PK\x03\x04" ) ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path, ZipArchive::CHECKCONS ) ) { return $error; }
		try {
			if ( $zip->numFiles < 1 || $zip->numFiles > 100 ) { return $error; } $total = 0;
			for ( $i = 0; $i < $zip->numFiles; $i++ ) {
				$stat = $zip->statIndex( $i ); $entry = $stat['name'] ?? ''; $total += $stat['size'] ?? 0;
				$opsys = 0; $attrs = 0; if ( $zip->getExternalAttributesIndex( $i, $opsys, $attrs ) && 0120000 === ( ( $attrs >> 16 ) & 0170000 ) ) { return $error; }
				if ( ! $entry || preg_match( '#(^|/)\.{1,2}(/|$)|^/|^[a-z]:|\\\\#i', $entry ) || ! empty( $stat['encryption_method'] ) || $total > 50 * MB_IN_BYTES || ( $stat['size'] ?? 0 ) > max( 1, $stat['comp_size'] ?? 0 ) * 200 ) { return $error; }
				if ( '/' !== substr( $entry, -1 ) && ! in_array( strtolower( pathinfo( $entry, PATHINFO_EXTENSION ) ), array( 'pdf', 'step', 'stp', 'dxf', 'txt' ), true ) ) { return $error; }
			}
			$mime = 'application/zip';
		} finally { $zip->close(); }
	}
	if ( ! $mime ) { return $error; }
	return array( 'name' => $name, 'mime' => $mime, 'size' => strlen( $bytes ), 'sha256' => hash( 'sha256', $bytes ), 'data' => base64_encode( $bytes ) );
}
function ahrom_sanat_inquiry_uploaded_file( $file ) {
	if ( ! is_array( $file ) ) { return new WP_Error( 'attachment', 'ساختار پیوست معتبر نیست.' ); }
	if ( ! $file || UPLOAD_ERR_NO_FILE === ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) { return array(); }
	if ( ! is_array( $file ) || ! is_int( $file['error'] ?? null ) || UPLOAD_ERR_OK !== $file['error'] || ! is_string( $file['tmp_name'] ?? null ) || ! is_uploaded_file( $file['tmp_name'] ) || ! is_string( $file['name'] ?? null ) ) { return new WP_Error( 'attachment', 'بارگذاری پیوست کامل نشد. اندازه و نوع فایل را بررسی کنید.' ); }
	$bytes = file_get_contents( $file['tmp_name'], false, null, 0, ahrom_sanat_inquiry_limit() + 1 );
	return false === $bytes ? new WP_Error( 'attachment', 'خواندن پیوست ممکن نشد.' ) : ahrom_sanat_inquiry_file_data( $bytes, $file['name'], $file['tmp_name'] );
}
function ahrom_sanat_inquiry_lock( $key ) {
	$name = 'ahrom_inq_lock_' . $key;
	if ( add_option( $name, time(), '', false ) ) { return $name; }
	if ( (int) get_option( $name ) < time() - 120 ) { delete_option( $name ); if ( add_option( $name, time(), '', false ) ) { return $name; } }
	return '';
}
function ahrom_sanat_inquiry_notify( $id ) {
	$to = ahrom_sanat_inquiry_recipient(); $values = get_post_meta( $id, '_ahrom_values', true );
	if ( ! $to || ! is_array( $values ) ) { update_post_meta( $id, '_ahrom_mail_status', 'failed' ); return false; }
	$body = 'درخواست تماس جدید — ' . get_post_meta( $id, '_ahrom_reference', true ) . "\n\n";
	foreach ( array( 'full_name' => 'نام', 'company' => 'شرکت', 'phone' => 'تلفن', 'email' => 'ایمیل', 'message' => 'شرح درخواست' ) as $key => $label ) { $body .= $label . ': ' . ( $values[$key] ?? '' ) . "\n"; }
	$file = get_post_meta( $id, '_ahrom_file', true ); if ( $file ) { $body .= "\nپیوست: " . $file['name'] . ' (' . size_format( $file['size'] ) . ")\nپیوست فقط پس از ورود مدیر به سایت قابل دریافت است.\n"; }
	$body .= "\nمشاهده در مدیریت:\n" . admin_url( 'post.php?post=' . absint( $id ) . '&action=edit' );
	// Do not spoof the visitor's From address or interpolate untrusted headers.
	try { $sent = wp_mail( $to, '[اهرم صنعت] درخواست تماس ' . get_post_meta( $id, '_ahrom_reference', true ), $body, array( 'Content-Type: text/plain; charset=UTF-8' ) ); }
	catch ( Throwable $error ) { $sent = false; } // A transport/plugin exception must not lose the saved request or expose internals.
	update_post_meta( $id, '_ahrom_mail_status', $sent ? 'accepted' : 'failed' ); return (bool) $sent;
}
function ahrom_sanat_inquiry_saved_result( $id ) {
	$status = get_post_meta( $id, '_ahrom_mail_status', true );
	return array( 'ok' => true, 'message' => 'درخواست شما در مدیریت سایت ثبت شد.', 'reference' => get_post_meta( $id, '_ahrom_reference', true ), 'email_sent' => 'accepted' === $status, 'notification_status' => $status );
}
/** Common processor for REST and native POST. Caller supplies unslashed field strings. */
function ahrom_sanat_inquiry_submit( $input, $files = array() ) {
	$fail = static function ( $message, $status = 400, $errors = array() ) { return array( array( 'ok' => false, 'message' => $message, 'errors' => $errors ), $status ); };
	if ( (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > ahrom_sanat_inquiry_limit() + 131072 ) { return $fail( 'حجم درخواست بیش از حد مجاز است. پیوست کوچک‌تری انتخاب کنید.', 413 ); }
	$visitor = ahrom_sanat_inquiry_visitor(); $nonce = $input['inquiry_nonce'] ?? '';
	if ( ! $visitor || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'ahrom_inquiry_' . $visitor ) ) { return $fail( 'اعتبار فرم تمام شده است. صفحه را تازه‌سازی و دوباره تلاش کنید.', 403 ); }
	if ( ! ahrom_sanat_inquiry_page( $input['page_id'] ?? 0 ) || ! ahrom_sanat_inquiry_recipient() ) { return $fail( 'دریافت درخواست از طریق فرم فعلاً فعال نیست. از شماره‌های تماس استفاده کنید.', 503 ); }
	if ( ! empty( $input['website'] ) ) { return $fail( 'ارسال درخواست ممکن نشد.' ); }
	$key = $input['request_key'] ?? ''; if ( ! is_string( $key ) || ! preg_match( '/\A[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\z/i', $key ) ) { return $fail( 'شناسه فرم معتبر نیست. صفحه را تازه‌سازی کنید.' ); }
	list( $values, $errors ) = ahrom_sanat_inquiry_values( $input ); if ( $errors ) { return $fail( 'فیلدهای مشخص‌شده را اصلاح کنید.', 400, $errors ); }
	$hash = ahrom_sanat_inquiry_hash( $visitor . ':' . $key ); $lock = ahrom_sanat_inquiry_lock( $hash ); if ( ! $lock ) { return $fail( 'درخواست قبلی در حال پردازش است. کمی بعد دوباره تلاش کنید.', 409 ); }
	$ip_lock = '';
	try {
		global $wpdb;
		$old = $wpdb->get_var( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE p.post_type='ahrom_inquiry' AND p.post_status='private' AND m.meta_key='_ahrom_request_key' AND m.meta_value=%s LIMIT 1", $hash ) );
		if ( $old ) { return array( ahrom_sanat_inquiry_saved_result( $old ), 200 ); }
		$ip = ahrom_sanat_inquiry_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) ); $ip_lock = ahrom_sanat_inquiry_lock( $ip );
		if ( ! $ip_lock ) { return $fail( 'ارسال دیگری در حال پردازش است. کمی بعد دوباره تلاش کنید.', 429 ); }
		foreach ( array( $ip => 20, ahrom_sanat_inquiry_hash( $visitor ) => 5 ) as $bucket => $max ) {
			$name = 'ahrom_inq_rate_' . $bucket; $rate = get_transient( $name ); $rate = is_array( $rate ) && ( $rate['until'] ?? 0 ) > time() ? $rate : array( 'count' => 0, 'until' => time() + HOUR_IN_SECONDS );
			if ( $rate['count'] >= $max ) { return $fail( 'تعداد ارسال‌ها بیش از حد مجاز است. بعداً تلاش کنید یا تلفنی تماس بگیرید.', 429 ); }
			$rate['count']++; set_transient( $name, $rate, max( 1, $rate['until'] - time() ) );
		}
		$file = ahrom_sanat_inquiry_uploaded_file( $files['attachment'] ?? array() ); if ( is_wp_error( $file ) ) { return $fail( 'پیوست را بررسی کنید.', 400, array( 'attachment' => $file->get_error_message() ) ); }
		$reference = strtoupper( substr( str_replace( '-', '', $key ), 0, 12 ) );
		$id = wp_insert_post( array( 'post_type' => 'ahrom_inquiry', 'post_status' => 'private', 'post_title' => 'درخواست ' . $reference ), true );
		if ( is_wp_error( $id ) ) { return $fail( 'ثبت درخواست ممکن نشد. اطلاعات شما ارسال نشده است؛ دوباره تلاش کنید.', 500 ); }
		$meta = array( '_ahrom_values' => $values, '_ahrom_request_key' => $hash, '_ahrom_reference' => $reference, '_ahrom_mail_status' => 'pending' ); if ( $file ) { $meta['_ahrom_file'] = $file; }
		foreach ( $meta as $name => $value ) { if ( ! add_post_meta( $id, $name, wp_slash( $value ), true ) ) { wp_delete_post( $id, true ); return $fail( 'ذخیره کامل درخواست ممکن نشد. دوباره تلاش کنید.', 500 ); } }
		ahrom_sanat_inquiry_notify( $id );
		return array( ahrom_sanat_inquiry_saved_result( $id ), 201 );
	} finally { if ( $ip_lock ) { delete_option( $ip_lock ); } delete_option( $lock ); }
}
add_action( 'rest_api_init', static function () {
	register_rest_route( 'ahrom-sanat/v1', '/inquiry-record', array( 'methods' => 'GET', 'permission_callback' => static function () { return current_user_can( 'manage_options' ); }, 'callback' => static function ( $request ) {
		$reference = $request->get_param( 'reference' );
		if ( ! is_string( $reference ) || ! preg_match( '/\A[A-F0-9]{12}\z/', $reference ) ) { return new WP_Error( 'reference', 'کد پیگیری معتبر نیست.', array( 'status' => 400 ) ); }
		$posts = get_posts( array( 'post_type' => 'ahrom_inquiry', 'post_status' => 'private', 'numberposts' => 1, 'meta_key' => '_ahrom_reference', 'meta_value' => $reference ) );
		if ( ! $posts ) { return new WP_Error( 'missing', 'درخواست موجود نیست.', array( 'status' => 404 ) ); }
		$id = $posts[0]->ID; $file = get_post_meta( $id, '_ahrom_file', true ); if ( is_array( $file ) ) { unset( $file['data'] ); }
		return new WP_REST_Response( array( 'id' => $id, 'reference' => $reference, 'values' => get_post_meta( $id, '_ahrom_values', true ), 'file' => $file ?: null, 'notification_status' => get_post_meta( $id, '_ahrom_mail_status', true ) ), 200, array( 'Cache-Control' => 'no-store, private' ) );
	} ) );
	register_rest_route( 'ahrom-sanat/v1', '/inquiry-token', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => static function () { nocache_headers(); $visitor = ahrom_sanat_inquiry_visitor( true ); if ( ! $visitor ) { return new WP_Error( 'token', 'آماده‌سازی فرم ممکن نشد.', array( 'status' => 503 ) ); } return new WP_REST_Response( array( 'nonce' => wp_create_nonce( 'ahrom_inquiry_' . $visitor ) ), 200, array( 'Cache-Control' => 'no-store, private' ) ); } ) );
	register_rest_route( 'ahrom-sanat/v1', '/inquiries', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => static function ( $request ) { list( $body, $status ) = ahrom_sanat_inquiry_submit( $request->get_params(), $request->get_file_params() ); return new WP_REST_Response( $body, $status, array( 'Cache-Control' => 'no-store, private' ) ); } ) );
	register_rest_route( 'ahrom-sanat/v1', '/inquiry-settings', array( 'methods' => array( 'GET', 'POST' ), 'permission_callback' => static function () { return current_user_can( 'manage_options' ); }, 'callback' => static function ( $request ) { if ( 'POST' === $request->get_method() ) { $email = $request->get_param( 'recipient' ); if ( ! is_string( $email ) || ( '' !== $email && ( ! is_email( $email ) || preg_match( '/[\r\n]/', $email ) ) ) ) { return new WP_Error( 'recipient', 'ایمیل معتبر وارد کنید.', array( 'status' => 400 ) ); } update_option( 'ahrom_sanat_inquiry_recipient', $email, false ); } return new WP_REST_Response( array( 'recipient' => ahrom_sanat_inquiry_recipient() ), 200, array( 'Cache-Control' => 'no-store, private' ) ); } ) );
} );
/** Native POST uses a visitor-bound opaque flash token, never PII in query strings. */
function ahrom_sanat_inquiry_native_submit() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( 'روش درخواست معتبر نیست.', '', array( 'response' => 405 ) ); }
	$input = wp_unslash( $_POST ); $input['page_id'] = $input['page_id'] ?? ( $_GET['page_id'] ?? 0 ); $page = ahrom_sanat_inquiry_page( $input['page_id'] );
	if ( ! $page ) { wp_die( 'صفحه فرم معتبر نیست.', '', array( 'response' => 400 ) ); }
	list( $body, $status ) = ahrom_sanat_inquiry_submit( $input, $_FILES ); $flash = array( 'visitor' => ahrom_sanat_inquiry_hash( ahrom_sanat_inquiry_visitor() ), 'result' => $body );
	if ( empty( $body['ok'] ) ) { list( $flash['values'] ) = ahrom_sanat_inquiry_values( $input ); }
	$key = bin2hex( random_bytes( 24 ) ); set_transient( 'ahrom_inq_flash_' . $key, $flash, 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( add_query_arg( 'inquiry_notice', $key, get_permalink( $page ) ) . '#contact-form', 303 ); exit;
}
add_action( 'admin_post_nopriv_ahrom_inquiry_submit', 'ahrom_sanat_inquiry_native_submit' );
add_action( 'admin_post_ahrom_inquiry_submit', 'ahrom_sanat_inquiry_native_submit' );
function ahrom_sanat_inquiry_flash() {
	$key = $_GET['inquiry_notice'] ?? ''; if ( ! is_string( $key ) || ! preg_match( '/\A[a-f0-9]{48}\z/', $key ) ) { return array(); }
	$value = get_transient( 'ahrom_inq_flash_' . $key );
	if ( ! is_array( $value ) || ! hash_equals( $value['visitor'] ?? '', ahrom_sanat_inquiry_hash( ahrom_sanat_inquiry_visitor() ) ) ) { return array(); }
	delete_transient( 'ahrom_inq_flash_' . $key ); return $value;
}
function ahrom_sanat_inquiry_file( $id ) {
	$file = get_post_meta( $id, '_ahrom_file', true ); if ( ! is_array( $file ) ) { return array(); }
	$bytes = base64_decode( $file['data'] ?? '', true );
	return false !== $bytes && hash_equals( $file['sha256'] ?? '', hash( 'sha256', $bytes ) ) ? array_merge( $file, array( 'bytes' => $bytes ) ) : array();
}
add_action( 'add_meta_boxes_ahrom_inquiry', static function () { add_meta_box( 'ahrom-inquiry-details', 'جزئیات درخواست خصوصی', 'ahrom_sanat_inquiry_admin_details', 'ahrom_inquiry', 'normal', 'high' ); } );
function ahrom_sanat_inquiry_admin_details( $post ) {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$values = get_post_meta( $post->ID, '_ahrom_values', true );
	foreach ( array( 'full_name' => 'نام', 'company' => 'شرکت', 'phone' => 'شماره تماس', 'email' => 'ایمیل', 'message' => 'شرح درخواست' ) as $key => $label ) { echo '<p><strong>' . esc_html( $label ) . ':</strong><br>' . nl2br( esc_html( $values[$key] ?? '' ) ) . '</p>'; }
	$status = get_post_meta( $post->ID, '_ahrom_mail_status', true ); echo '<p>وضعیت اعلان ایمیل: <strong>' . esc_html( 'accepted' === $status ? 'پذیرفته‌شده توسط سامانه ارسال؛ تضمین تحویل Inbox نیست' : ( 'failed' === $status ? 'ناموفق' : 'در انتظار بررسی' ) ) . '</strong></p>';
	$file = get_post_meta( $post->ID, '_ahrom_file', true ); if ( $file ) { $url = wp_nonce_url( admin_url( 'admin-post.php?action=ahrom_inquiry_download&id=' . $post->ID ), 'ahrom_inquiry_download_' . $post->ID ); echo '<p><a href="' . esc_url( $url ) . '">دریافت پیوست: ' . esc_html( $file['name'] ) . '</a></p><p>پیوست‌ها اسکن ضدبدافزار نشده‌اند؛ پیش از بازکردن بررسی کنید.</p>'; }
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=ahrom_inquiry_retry&id=' . $post->ID ), 'ahrom_inquiry_retry_' . $post->ID ); echo '<p><a class="button" href="' . esc_url( $url ) . '">ارسال دوباره اعلان به مقصد فعلی</a></p>';
}
add_action( 'admin_post_ahrom_inquiry_download', static function () {
	$id = absint( $_GET['id'] ?? 0 ); if ( ! current_user_can( 'manage_options' ) || 'ahrom_inquiry' !== get_post_type( $id ) ) { wp_die( 'دسترسی مجاز نیست.', '', array( 'response' => 403 ) ); } check_admin_referer( 'ahrom_inquiry_download_' . $id ); $file = ahrom_sanat_inquiry_file( $id );
	if ( ! $file ) { wp_die( 'فایل موجود نیست.', '', array( 'response' => 404 ) ); }
	nocache_headers(); header( 'Content-Type: application/octet-stream' ); header( 'X-Content-Type-Options: nosniff' ); header( 'Content-Security-Policy: sandbox' ); header( 'Content-Length: ' . strlen( $file['bytes'] ) ); header( 'Content-Disposition: attachment; filename="drawing.' . strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) . '"; filename*=UTF-8\'\'' . rawurlencode( $file['name'] ) ); echo $file['bytes']; exit;
} );
add_action( 'admin_post_ahrom_inquiry_retry', static function () { $id = absint( $_GET['id'] ?? 0 ); if ( ! current_user_can( 'manage_options' ) || 'ahrom_inquiry' !== get_post_type( $id ) ) { wp_die( 'دسترسی مجاز نیست.', '', array( 'response' => 403 ) ); } check_admin_referer( 'ahrom_inquiry_retry_' . $id ); ahrom_sanat_inquiry_notify( $id ); wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit' ) ); exit; } );

/** Only explicit HTTPS embed endpoints; no HTML, arbitrary hosts, credentials or ports. */
function ahrom_sanat_contact_map_url( $value ) {
	if ( ! is_string( $value ) || preg_match( '/[\x00-\x20<>"\x27]/', $value ) ) { return ''; }
	$url = wp_parse_url( $value );
	if ( ! is_array( $url ) || 'https' !== ( $url['scheme'] ?? '' ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['port'] ) || isset( $url['fragment'] ) ) { return ''; }
	$host = strtolower( $url['host'] ?? '' ); $path = $url['path'] ?? '';
	$google = in_array( $host, array( 'www.google.com', 'google.com' ), true ) && '/maps/embed' === $path;
	$osm = in_array( $host, array( 'www.openstreetmap.org', 'openstreetmap.org' ), true ) && '/export/embed.html' === $path;
	return ( $google || $osm ) && ! empty( $url['query'] ) ? esc_url_raw( $value, array( 'https' ) ) : '';
}
/** Normalize optional groups independently of ACF Pro availability. No invented partner/FAQ/pin data. */
function ahrom_sanat_contact_details_normalize( $groups ) {
	$groups = is_array( $groups ) ? $groups : array();
	$text = static function ( $value ) { return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : ''; };
	$data = array( 'partners' => array(), 'faq' => array(), 'photos' => array(), 'map' => '', 'map_image' => 0, 'directions' => array() );
	foreach ( array( 'partners', 'location', 'faq' ) as $section ) {
		$group = is_array( $groups[$section] ?? null ) ? $groups[$section] : array();
		$groups[$section] = $group;
		foreach ( array( 'title', 'description', 'eyebrow' ) as $key ) { $data[$section . '_' . $key] = $text( $group[$key] ?? '' ); }
	}
	$partners = $groups['partners']['items'] ?? array();
	foreach ( is_array( $partners ) ? $partners : array() as $row ) {
		if ( ! is_array( $row ) ) { continue; } $logo = ahrom_sanat_contact_image_id( $row['logo'] ?? 0 ); $name = $text( $row['name'] ?? '' ); $en = $text( $row['name_en'] ?? '' );
		if ( '' === $name . $en && $logo ) { $name = $text( get_post_meta( $logo, '_wp_attachment_image_alt', true ) ); }
		if ( '' === $name . $en ) { continue; } $data['partners'][] = array( 'logo' => $logo, 'name' => $name, 'name_en' => $en ); if ( 8 === count( $data['partners'] ) ) { break; }
	}
	$faq = $groups['faq']['items'] ?? array();
	foreach ( is_array( $faq ) ? $faq : array() as $row ) {
		if ( ! is_array( $row ) ) { continue; } $question = $text( $row['question'] ?? '' ); $answer = $text( $row['answer'] ?? '' );
		if ( '' !== $question && '' !== $answer ) { $data['faq'][] = array( 'question' => $question, 'answer' => $answer ); } if ( 3 === count( $data['faq'] ) ) { break; }
	}
	$location = is_array( $groups['location'] ?? null ) ? $groups['location'] : array(); $data['map'] = ahrom_sanat_contact_map_url( $location['map_embed_url'] ?? '' );
	$data['map_image'] = ahrom_sanat_contact_image_id( $location['map_image'] ?? 0 );
	$link = $location['directions_link'] ?? array(); $url = is_array( $link ) && is_string( $link['url'] ?? null ) ? ahrom_sanat_article_media_url( $link['url'] ) : '';
	$parts = $url ? wp_parse_url( $url ) : array();
	if ( $url && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) ) { $data['directions'] = array( 'url' => $url, 'title' => $text( $link['title'] ?? '' ), 'target' => '_blank' === ( $link['target'] ?? '' ) ? '_blank' : '' ); }
	foreach ( array( 'workshop_1', 'workshop_2' ) as $key ) { $row = is_array( $location[$key] ?? null ) ? $location[$key] : array(); $image = ahrom_sanat_contact_image_id( $row['image'] ?? 0 ); if ( $image ) { $data['photos'][] = array( 'image' => $image, 'caption' => $text( $row['caption'] ?? '' ) ); } }
	$data['address'] = ahrom_sanat_get_setting( 'site_address' ); $data['brand'] = ahrom_sanat_get_setting( 'site_name' );
	return $data;
}
function ahrom_sanat_contact_details_data( $id = 0 ) {
	$hero = ahrom_sanat_contact_hero_data( $id ); if ( ! $hero || $hero['locked'] ) { return array(); }
	$id = $id ? absint( $id ) : get_the_ID(); $groups = array();
	foreach ( array( 'partners', 'location', 'faq' ) as $key ) { $groups[$key] = function_exists( 'get_field' ) ? get_field( 'contact_' . $key, $id ) : array(); }
	return ahrom_sanat_contact_details_normalize( $groups );
}
