<?php
/** Private intake tests, disposable WordPress only; never send real email. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function inquiry_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
$old_recipient = get_option( 'ahrom_sanat_inquiry_recipient', null ); $user = get_current_user_id(); $old_cookie = $_COOKIE; $old_server = $_SERVER; $ids = array(); $mail = array();
$intercept = static function ( $unused, $args ) use ( &$mail ) { $mail[] = $args; return false === strpos( $args['message'], 'CI_MAIL_FAIL' ); };
add_filter( 'pre_wp_mail', $intercept, 10, 2 );
try {
	wp_set_current_user( 0 ); update_option( 'ahrom_sanat_inquiry_recipient', 'intake@example.test', false );
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'CI inquiry', 'post_name' => 'inquiry-unit-ci' ) ); $ids[] = $id; update_post_meta( $id, '_wp_page_template', 'page-contact.php' );
	$_COOKIE['ahrom_inquiry_visitor'] = str_repeat( 'a', 64 ); $_SERVER['REMOTE_ADDR'] = '192.0.2.36'; unset( $_SERVER['CONTENT_LENGTH'] );
	$make = static function ( $message = 'Synthetic inquiry only' ) use ( $id ) { return array( 'page_id' => $id, 'inquiry_nonce' => wp_create_nonce( 'ahrom_inquiry_' . ahrom_sanat_inquiry_visitor() ), 'request_key' => wp_generate_uuid4(), 'full_name' => 'نام آزمون', 'company' => '', 'phone' => '+۹۸ (۲۱) ۶۶۱۴۰۹۲۷', 'email' => '', 'message' => $message ); };
	foreach ( array( ahrom_sanat_inquiry_hash( $_SERVER['REMOTE_ADDR'] ), ahrom_sanat_inquiry_hash( ahrom_sanat_inquiry_visitor() ) ) as $bucket ) { delete_transient( 'ahrom_inq_rate_' . $bucket ); }
	$type = get_post_type_object( 'ahrom_inquiry' ); inquiry_assert( ! $type->public && ! $type->publicly_queryable && ! $type->show_in_rest && ! $type->can_export && 'manage_options' === $type->cap->read_post && 'do_not_allow' === $type->cap->create_posts, 'Private CPT capabilities failed.' );
	inquiry_assert( ! ahrom_sanat_inquiry_page( array( $id ) ) && ! ahrom_sanat_inquiry_page( -1 ), 'Invalid page accepted.' );
	$bad = $make(); $bad['inquiry_nonce'] = 'invalid'; inquiry_assert( 403 === ahrom_sanat_inquiry_submit( $bad )[1], 'Nonce bypass.' );
	$bad = $make(); $bad['website'] = 'spam'; inquiry_assert( 400 === ahrom_sanat_inquiry_submit( $bad )[1], 'Honeypot bypass.' );
	$bad = $make(); $bad['request_key'] = array(); inquiry_assert( 400 === ahrom_sanat_inquiry_submit( $bad )[1], 'Invalid key accepted.' );
	list( $clean, $errors ) = ahrom_sanat_inquiry_values( array( 'full_name' => 'ن', 'phone' => 'bad', 'email' => "x@example.test\r\nBcc: other@example.test", 'message' => ' ' ) ); inquiry_assert( 4 === count( $errors ), 'Required/email validation failed.' );
	list( $clean, $errors ) = ahrom_sanat_inquiry_values( array( 'full_name' => 'نام معتبر', 'phone' => '۰۹۱۲۲۲۶۲۱۸۷', 'message' => '<b>متن</b>', 'company' => array(), 'email' => array() ) ); inquiry_assert( isset( $errors['company'], $errors['email'] ) && '09122262187' === $clean['phone'] && 'متن' === $clean['message'], 'Array validation, digit normalization or sanitization failed.' );
	$input = $make(); list( $result, $status ) = ahrom_sanat_inquiry_submit( $input ); inquiry_assert( 201 === $status && $result['ok'] && $result['email_sent'], 'Intake save failed.' );
	$records = get_posts( array( 'post_type' => 'ahrom_inquiry', 'post_status' => 'private', 'meta_key' => '_ahrom_reference', 'meta_value' => $result['reference'] ) ); inquiry_assert( 1 === count( $records ), 'Private record missing.' ); $record = $records[0]->ID; $ids[] = $record;
	wp_update_post( array( 'ID' => $record, 'post_status' => 'publish' ) ); inquiry_assert( 'private' === get_post_status( $record ), 'Administrator editing accidentally published an inquiry.' );
	$query = new WP_Query( array( 'post_type' => 'ahrom_inquiry', 'post_status' => 'private' ) ); inquiry_assert( false === $query->get( 'update_post_meta_cache' ), 'Private list eagerly loaded attachment blobs.' );
	inquiry_assert( '+982166140927' === get_post_meta( $record, '_ahrom_values', true )['phone'] && 'intake@example.test' === $mail[0]['to'] && false !== strpos( $mail[0]['message'], 'post.php?post=' . $record ) && empty( $mail[0]['attachments'] ), 'Saved values/recipient/private notification failed.' );
	list( $retry, $status ) = ahrom_sanat_inquiry_submit( $input ); inquiry_assert( 200 === $status && $retry['reference'] === $result['reference'] && 1 === count( $mail ), 'Duplicate record or duplicate mail on retry.' );
	$failed = $make( 'CI_MAIL_FAIL' ); list( $result, $status ) = ahrom_sanat_inquiry_submit( $failed ); inquiry_assert( 201 === $status && ! $result['email_sent'] && 'failed' === $result['notification_status'], 'Mail failure lost the saved request.' );
	$records = get_posts( array( 'post_type' => 'ahrom_inquiry', 'post_status' => 'private', 'meta_key' => '_ahrom_reference', 'meta_value' => $result['reference'] ) ); $ids[] = $records[0]->ID;
	update_option( 'ahrom_sanat_inquiry_recipient', 'changed@example.test', false ); inquiry_assert( ahrom_sanat_inquiry_notify( $record ) && 'changed@example.test' === end( $mail )['to'], 'Recipient changes not honored.' );
	$throw_mail = static function ( $unused, $args ) { if ( false !== strpos( $args['message'], 'CI_MAIL_THROW' ) ) { throw new RuntimeException( 'Synthetic transport exception' ); } return $unused; }; add_filter( 'pre_wp_mail', $throw_mail, 5, 2 );
	list( $result, $status ) = ahrom_sanat_inquiry_submit( $make( 'CI_MAIL_THROW' ) ); inquiry_assert( 201 === $status && 'failed' === $result['notification_status'], 'Transport exception exposed internals or lost storage.' ); remove_filter( 'pre_wp_mail', $throw_mail, 5 );
	$records = get_posts( array( 'post_type' => 'ahrom_inquiry', 'post_status' => 'private', 'meta_key' => '_ahrom_reference', 'meta_value' => $result['reference'] ) ); $ids[] = $records[0]->ID;
	$fail_meta = static function ( $check, $object, $key ) { return '_ahrom_values' === $key ? false : $check; }; add_filter( 'add_post_metadata', $fail_meta, 10, 3 );
	$before = count( $mail ); inquiry_assert( 500 === ahrom_sanat_inquiry_submit( $make() )[1] && count( $mail ) === $before, 'Incomplete storage sent a misleading notification.' ); remove_filter( 'add_post_metadata', $fail_meta, 10 );
	set_transient( 'ahrom_inq_rate_' . ahrom_sanat_inquiry_hash( ahrom_sanat_inquiry_visitor() ), array( 'count' => 5, 'until' => time() + 3600 ), 3600 ); inquiry_assert( 429 === ahrom_sanat_inquiry_submit( $make() )[1], 'Rate limit bypass.' );
	$_SERVER['CONTENT_LENGTH'] = ahrom_sanat_inquiry_limit() + 131073; inquiry_assert( 413 === ahrom_sanat_inquiry_submit( $make() )[1], 'Oversized request accepted.' ); unset( $_SERVER['CONTENT_LENGTH'] );
	update_option( 'ahrom_sanat_inquiry_recipient', '' ); inquiry_assert( 503 === ahrom_sanat_inquiry_submit( $make() )[1], 'Unconfigured intake accepted.' );
	foreach ( array( array( '%PDF-1.4\n%%EOF', 'test.pdf' ), array( "ISO-10303-21;\nEND-ISO-10303-21;", 'test.step' ), array( "0\nSECTION\n2\nHEADER\n0\nENDSEC\n0\nEOF\n", 'test.dxf' ) ) as $file ) { $data = ahrom_sanat_inquiry_file_data( $file[0], $file[1] ); inquiry_assert( ! is_wp_error( $data ) && $file[0] === base64_decode( $data['data'], true ), 'Allowed drawing rejected: ' . $file[1] ); }
	foreach ( array( array( '<?php echo 1;', 'evil.pdf' ), array( '%PDF-1.4', 'incomplete.pdf' ), array( 'plain text', 'file.exe' ), array( str_repeat( 'a', ahrom_sanat_inquiry_limit() + 1 ), 'large.pdf' ) ) as $file ) { inquiry_assert( is_wp_error( ahrom_sanat_inquiry_file_data( $file[0], $file[1] ) ), 'Invalid upload accepted.' ); }
	inquiry_assert( is_wp_error( ahrom_sanat_inquiry_uploaded_file( array( 'error' => UPLOAD_ERR_OK, 'tmp_name' => __FILE__, 'name' => 'fake.pdf' ) ) ), 'Local-path upload bypass.' );
	if ( class_exists( 'ZipArchive' ) ) { $path = wp_tempnam( 'inquiry.zip' ); foreach ( array( 'drawing.pdf' => true, '../drawing.pdf' => false, 'evil.php' => false, 'nested.zip' => false ) as $entry => $allowed ) { $zip = new ZipArchive(); $zip->open( $path, ZipArchive::OVERWRITE ); $zip->addFromString( $entry, '%PDF-1.4\n%%EOF' ); $zip->close(); inquiry_assert( $allowed === ! is_wp_error( ahrom_sanat_inquiry_file_data( file_get_contents( $path ), 'drawing.zip', $path ) ), 'ZIP policy failed: ' . $entry ); } unlink( $path ); }
	$server = rest_get_server();
	foreach ( array( '/ahrom-sanat/v1/inquiry-settings', '/ahrom-sanat/v1/inquiry-record?reference=ABCDEF123456', '/wp/v2/ahrom_inquiry' ) as $url ) { $response = $server->dispatch( new WP_REST_Request( 'GET', strtok( $url, '?' ) ) ); inquiry_assert( $response->get_status() >= 400, 'Anonymous private REST access.' ); }
	$admin = get_user_by( 'login', 'runner_admin' ); wp_set_current_user( $admin->ID ); $request = new WP_REST_Request( 'POST', '/ahrom-sanat/v1/inquiry-settings' ); $request->set_param( 'recipient', 'updated@example.test' ); inquiry_assert( 200 === $server->dispatch( $request )->get_status() && 'updated@example.test' === ahrom_sanat_inquiry_recipient(), 'Administrator configuration failed.' );
	$request->set_param( 'recipient', 'invalid' ); inquiry_assert( 400 === $server->dispatch( $request )->get_status() && 'updated@example.test' === ahrom_sanat_inquiry_recipient(), 'Invalid configuration replaced recipient.' );
	echo 'Contact intake: private storage, permissions, nonce, normalization, validation, durable idempotency, rate/size limits, storage/mail failures, changeable destination and drawing/ZIP policy passed (' . ( function_exists( 'get_field' ) ? 'ACF' : 'no ACF' ) . ").\n";
} finally {
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); } remove_filter( 'pre_wp_mail', $intercept, 10 );
	if ( null === $old_recipient ) { delete_option( 'ahrom_sanat_inquiry_recipient' ); } else { update_option( 'ahrom_sanat_inquiry_recipient', $old_recipient, false ); }
	$_COOKIE = $old_cookie; $_SERVER = $old_server; wp_set_current_user( $user );
}
