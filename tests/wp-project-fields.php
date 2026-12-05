<?php
/** Project schema and persistence, only on disposable CI WordPress. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_project_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$schema = json_decode( file_get_contents( get_template_directory() . '/acf-json/group_ahrom_project.json' ), true );
$expected = array( 'project_code', 'project_category_label', 'project_material', 'project_tolerance', 'project_duration', 'project_quantity', 'project_qc_cert', 'project_status', 'project_gallery', 'project_video_poster', 'project_video_url', 'project_input_narrative', 'project_output_narrative', 'project_before_img', 'project_after_img', 'project_outcomes' );
ahrom_project_assert( $expected === array_column( $schema['fields'], 'name' ), 'Project field names/order changed.' );
ahrom_project_assert( 'project' === $schema['location'][0][0]['value'], 'Wrong project group location.' );
ahrom_project_assert( ! empty( $schema['show_in_rest'] ), 'Project REST fields disabled.' );
foreach ( $schema['fields'] as $field ) {
	ahrom_project_assert( 0 === $field['required'], 'Project fields must be optional.' );
}
$gallery = $schema['fields'][8];
$outcomes = $schema['fields'][15];
ahrom_project_assert( 'gallery' === $gallery['type'] && 'id' === $gallery['return_format'], 'Gallery must return ordered attachment IDs.' );
ahrom_project_assert( 'repeater' === $outcomes['type'] && 3 === $outcomes['max'] && array( 'value', 'label' ) === array_column( $outcomes['sub_fields'], 'name' ), 'Outcome structure changed.' );
if ( ! function_exists( 'get_field' ) ) {
	echo 'Project schema passed without ACF; persistence requires ACF.' . PHP_EOL;
	return;
}
ahrom_project_assert( (bool) acf_get_local_field_group( 'group_ahrom_project' ), 'Project JSON not loaded.' );
// Test-only CPT: production registration remains the separate sprint task 10.
register_post_type( 'project', array( 'public' => true, 'show_in_rest' => true, 'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail' ) ) );
$created = array();
$original_user = get_current_user_id();
try {
	$post_id = wp_insert_post( array( 'post_type' => 'project', 'post_status' => 'publish', 'post_title' => 'Project CI fixture' ), true );
	ahrom_project_assert( ! is_wp_error( $post_id ), 'Project creation failed.' );
	$created[] = $post_id;
	ahrom_project_assert( ! get_field( 'project_video_url', $post_id ) && ! get_field( 'project_before_img', $post_id ), 'Optional fields should start empty.' );
	$values = array( 'PRJ-CI-01', 'ساخت قطعه', 'فولاد ST37', '±۰٫۰۵ میلی‌متر', '۳ روز', '۱۲ عدد', 'کنترل ابعادی', 'تکمیل‌شده' );
	foreach ( $values as $index => $value ) {
		update_field( $schema['fields'][ $index ]['key'], $value, $post_id );
		ahrom_project_assert( $value === get_field( $expected[ $index ], $post_id ), 'Project specification did not round-trip: ' . $expected[ $index ] );
	}
	foreach ( array( 'input', 'output' ) as $direction ) {
		$name = 'project_' . $direction . '_narrative';
		update_field( 'field_ahrom_' . $name, '<p>روایت <strong>' . $direction . '</strong></p>', $post_id );
		ahrom_project_assert( false !== strpos( get_field( $name, $post_id ), '<strong>' . $direction . '</strong>' ), 'Rich project narrative lost markup.' );
	}
	$images = array();
	for ( $index = 0; $index < 2; $index++ ) {
		$upload = wp_upload_bits( 'project-ci-' . $index . '.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=' ) );
		ahrom_project_assert( empty( $upload['error'] ), 'Project image fixture failed.' );
		$image_id = wp_insert_attachment( array( 'post_title' => 'CI project image', 'post_mime_type' => 'image/png', 'post_status' => 'inherit', 'guid' => $upload['url'] ), $upload['file'] );
		$images[] = $image_id;
		$created[] = $image_id;
	}
	foreach ( array( 'project_video_poster' => $images[0], 'project_before_img' => $images[0], 'project_after_img' => $images[1] ) as $name => $id ) {
		update_field( 'field_ahrom_' . $name, $id, $post_id );
		ahrom_project_assert( $id === get_field( $name, $post_id ), 'Project image must return ID: ' . $name );
	}
	update_field( 'field_ahrom_project_video_url', 'https://example.com/process.mp4', $post_id );
	ahrom_project_assert( 'https://example.com/process.mp4' === get_field( 'project_video_url', $post_id ), 'Project video URL failed.' );
	if ( acf_get_field_type( 'gallery' ) && acf_get_field_type( 'repeater' ) ) {
		$ordered = array_reverse( $images );
		update_field( 'field_ahrom_project_gallery', $ordered, $post_id );
		ahrom_project_assert( $ordered === get_field( 'project_gallery', $post_id ), 'Gallery IDs/order lost.' );
		$rows = array( array( 'value' => '۳۰٪', 'label' => 'کاهش زمان' ), array( 'value' => '±۰٫۰۵', 'label' => 'دقت' ), array( 'value' => '۱۲', 'label' => 'قطعه' ) );
		update_field( 'field_ahrom_project_outcomes', $rows, $post_id );
		ahrom_project_assert( $rows === get_field( 'project_outcomes', $post_id ), 'Outcome rows/order lost.' );
		update_field( 'field_ahrom_project_gallery', array(), $post_id );
		update_field( 'field_ahrom_project_outcomes', array(), $post_id );
		ahrom_project_assert( ! get_field( 'project_gallery', $post_id ) && ! get_field( 'project_outcomes', $post_id ), 'Gallery/outcomes did not clear.' );
		echo 'ACF Pro gallery and repeater persistence passed.' . PHP_EOL;
	} else {
		echo 'NOT TESTED: ACF Pro gallery/repeater persistence (Pro unavailable in this CI environment).' . PHP_EOL;
	}
	$admin = get_user_by( 'login', 'runner_admin' );
	wp_set_current_user( $admin->ID );
	$response = rest_do_request( '/wp/v2/project/' . $post_id );
	$data = $response->get_data();
	ahrom_project_assert( 200 === $response->get_status() && 'PRJ-CI-01' === ( $data['acf']['project_code'] ?? '' ), 'Project ACF REST read failed.' );
	echo 'Project schema, specifications, narratives, images, video and REST read passed.' . PHP_EOL;
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
	wp_set_current_user( $original_user );
	unregister_post_type( 'project' );
}
