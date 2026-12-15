<?php
/** Service ACF model (base + Phase 2 structured sections) and fail-closed link readiness on disposable WordPress. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_service_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$schema = json_decode( file_get_contents( get_template_directory() . '/acf-json/group_ahrom_service.json' ), true );
$names  = array_column( $schema['fields'], 'name' );
ahrom_service_assert( array( 'service_content_ready', 'service_eyebrow', 'service_intro', 'service_sections', 'service_related_projects', 'service_cta' ) === array_slice( $names, 0, 6 ), 'Service base model order changed.' );
foreach ( array( 'service_title_accent', 'service_highlights', 'service_industries', 'service_machinery', 'service_matrix_rows', 'service_pillars', 'service_facility_gallery', 'service_faqs', 'service_cta_title' ) as $phase2 ) {
	ahrom_service_assert( in_array( $phase2, $names, true ), 'Missing Phase 2 service field: ' . $phase2 );
}
ahrom_service_assert( 'service' === $schema['location'][0][0]['value'] && ! empty( $schema['show_in_rest'] ), 'Wrong service location/REST.' );
ahrom_service_assert( 0 === $schema['fields'][0]['default_value'], 'Services must not start approved.' );
ahrom_service_assert( 'repeater' === $schema['fields'][3]['type'] && array( 'title', 'body', 'image' ) === array_column( $schema['fields'][3]['sub_fields'], 'name' ), 'Section structure changed.' );
ahrom_service_assert( array( 'project' ) === $schema['fields'][4]['post_type'] && 'id' === $schema['fields'][4]['return_format'] && 3 === $schema['fields'][4]['max'], 'Wrong related-project model.' );
foreach ( $schema['fields'] as $field ) {
	ahrom_service_assert( 0 === $field['required'], 'Service field unexpectedly required: ' . $field['name'] );
}
foreach ( array( 0, -1, null, array(), 'invalid' ) as $bad ) {
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $bad ), 'Invalid service ID became ready.' );
}
if ( ! function_exists( 'get_field' ) ) {
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( 1 ), 'ACF-inactive service must not be ready.' );
	echo 'Service schema and ACF-inactive readiness passed.' . PHP_EOL;
	return;
}
$created = array();
$previous_user = get_current_user_id();
try {
	foreach ( array( 'service', 'project', 'project', 'post' ) as $type ) {
		$id = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'CI ' . $type ), true );
		ahrom_service_assert( ! is_wp_error( $id ), 'Fixture creation failed.' );
		$created[] = $id;
	}
	$service = $created[0];
	foreach ( $created as $index => $id ) {
		$keys = array_column( acf_get_field_groups( array( 'post_id' => $id ) ), 'key' );
		ahrom_service_assert( ( 0 === $index ) === in_array( 'group_ahrom_service', $keys, true ), 'Service fields leaked to another type or did not match service.' );
	}
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $service ), 'New service became ready.' );
	update_field( 'field_ahrom_service_content_ready', true, $service );
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $service ), 'Approval alone made an empty service ready.' );
	update_field( 'field_ahrom_service_intro', '<p> </p>', $service );
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $service ), 'Markup-only intro became ready.' );
	update_field( 'field_ahrom_service_intro', 'معرفی تأییدشده برای تست', $service );
	ahrom_service_assert( ahrom_sanat_is_service_ready( $service ), 'Approved published service with intro did not become ready.' );
	foreach ( array( 'draft', 'pending', 'private', 'trash' ) as $status ) {
		wp_update_post( array( 'ID' => $service, 'post_status' => $status ) );
		ahrom_service_assert( ! ahrom_sanat_is_service_ready( $service ), 'Unpublished service became ready: ' . $status );
	}
	wp_update_post( array( 'ID' => $service, 'post_status' => 'publish', 'post_password' => 'ci-password' ) );
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $service ), 'Password-protected service became ready.' );
	$result = wp_update_post( array( 'ID' => $service, 'post_password' => '', 'post_title' => '', 'post_content' => '<p>متن تست عنوان خالی</p>' ), true );
	ahrom_service_assert( ! is_wp_error( $result ) && '' === get_post( $service )->post_password && '' === get_post( $service )->post_title, 'Untitled fixture did not save independently of password protection.' );
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $service ), 'Untitled service became ready.' );
	wp_update_post( array( 'ID' => $service, 'post_title' => 'CI service', 'post_content' => '<p>متن تأییدشده خدمت</p>' ) );
	update_field( 'field_ahrom_service_intro', '', $service );
	$state = get_post( $service );
	ahrom_service_assert( ahrom_sanat_is_service_ready( $service ), 'Native post content was not accepted: ' . wp_json_encode( array( 'status' => $state->post_status, 'title' => $state->post_title, 'has_password' => '' !== $state->post_password, 'content' => $state->post_content, 'approval' => get_field( 'service_content_ready', $service ) ) ) );
	update_field( 'field_ahrom_service_content_ready', false, $service );
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $service ), 'Unapproved content became ready.' );
	update_field( 'field_ahrom_service_content_ready', true, $created[1] );
	ahrom_service_assert( ! ahrom_sanat_is_service_ready( $created[1] ), 'A project was treated as a service.' );
	update_field( 'field_ahrom_service_eyebrow', 'معرفی دپارتمان', $service );
	update_field( 'field_ahrom_service_title_accent', 'لیزر', $service );
	$selection = array( $created[2], $created[1] );
	update_field( 'field_ahrom_service_related_projects', $selection, $service );
	ahrom_service_assert( $selection === array_map( 'intval', get_field( 'service_related_projects', $service ) ), 'Related project order lost.' );
	update_field( 'field_ahrom_service_cta', array( 'url' => 'https://example.com/contact/', 'title' => 'استعلام فنی', 'target' => '' ), $service );
	ahrom_service_assert( 'استعلام فنی' === get_field( 'service_cta', $service )['title'], 'CTA link failed.' );
	if ( acf_get_field_type( 'repeater' ) ) {
		$rows = array( array( 'title' => 'بخش اول', 'body' => '<p>متن بخش اول</p>', 'image' => '' ), array( 'title' => 'بخش دوم', 'body' => '', 'image' => '' ) );
		update_field( 'field_ahrom_service_sections', $rows, $service );
		$stored = get_field( 'service_sections', $service );
		ahrom_service_assert( array( 'بخش اول', 'بخش دوم' ) === array_column( $stored, 'title' ) && false !== strpos( $stored[0]['body'], 'متن بخش اول' ) && empty( $stored[1]['image'] ), 'Section content/order/optional image failed.' );
		update_field( 'field_ahrom_service_sections', array(), $service );
		ahrom_service_assert( ! get_field( 'service_sections', $service ), 'Sections did not clear.' );
		echo 'ACF Pro service sections persistence passed.' . PHP_EOL;
	} else {
		echo 'NOT TESTED: service sections persistence (ACF Pro unavailable in CI).' . PHP_EOL;
	}
	$admin = get_user_by( 'login', 'runner_admin' );
	wp_set_current_user( $admin->ID );
	$response = rest_do_request( '/wp/v2/service/' . $service );
	ahrom_service_assert( 200 === $response->get_status() && 'معرفی دپارتمان' === ( $response->get_data()['acf']['service_eyebrow'] ?? '' ) && 'لیزر' === ( $response->get_data()['acf']['service_title_accent'] ?? '' ), 'Service ACF REST read failed.' );
	echo 'Service schema, Phase 2 fields, locations, readiness states, related projects, CTA and REST passed.' . PHP_EOL;
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
	wp_set_current_user( $previous_user );
}
