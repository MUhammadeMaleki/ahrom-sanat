<?php
/** Validate homepage schema and storage on disposable WordPress with ACF Free. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_home_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$schema = json_decode( file_get_contents( get_template_directory() . '/acf-json/group_ahrom_home.json' ), true );
ahrom_home_assert( is_array( $schema ) && 7 === count( $schema['fields'] ), 'Missing homepage sections.' );
$keys = array();
$types = array();
$walk = static function ( $fields ) use ( &$walk, &$keys, &$types ) {
	foreach ( $fields as $field ) {
		ahrom_home_assert( ! isset( $keys[ $field['key'] ] ), 'Duplicate field key: ' . $field['key'] );
		$keys[ $field['key'] ] = true;
		$types[ $field['type'] ] = true;
		if ( isset( $field['sub_fields'] ) ) {
			$walk( $field['sub_fields'] );
		}
	}
};
$walk( $schema['fields'] );
foreach ( array_keys( $types ) as $type ) {
	ahrom_home_assert( (bool) acf_get_field_type( $type ), 'Field type unavailable in ACF Free: ' . $type );
}
ahrom_home_assert( 'front_page' === $schema['location'][0][0]['value'], 'Wrong field group location.' );
$group = acf_get_local_field_group( 'group_ahrom_home' );
ahrom_home_assert( is_array( $group ), 'Homepage group not loaded from JSON.' );
$relation = acf_get_field( 'field_ahrom_home_projects_selected' );
ahrom_home_assert( 3 === $relation['max'] && array( 'project' ) === $relation['post_type'], 'Wrong project relationship limits.' );
ahrom_home_assert( 4 === count( $schema['fields'][1]['sub_fields'] ), 'Homepage needs four metric slots.' );
ahrom_home_assert( 5 === count( $schema['fields'][5]['sub_fields'] ), 'Workflow needs a heading and four steps.' );

$created = array();
$previous_front = get_option( 'page_on_front' );
$previous_mode = get_option( 'show_on_front' );
$previous_user = get_current_user_id();
try {
	ahrom_home_assert( post_type_exists( 'project' ) && post_type_exists( 'service' ), 'Production content types missing.' );
	foreach ( array( 'page', 'project', 'project', 'project', 'service' ) as $type ) {
		$id = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Home schema fixture' ), true );
		ahrom_home_assert( ! is_wp_error( $id ), 'Fixture post creation failed.' );
		$created[] = $id;
	}
	$page = $created[0];
	$project_groups = array_column( acf_get_field_groups( array( 'post_id' => $created[1] ) ), 'key' );
	ahrom_home_assert( in_array( 'group_ahrom_project', $project_groups, true ) && ! in_array( 'group_ahrom_article', $project_groups, true ), 'Project field-group location does not match the production CPT.' );
	$service_groups = array_column( acf_get_field_groups( array( 'post_id' => $created[4] ) ), 'key' );
	ahrom_home_assert( ! in_array( 'group_ahrom_project', $service_groups, true ), 'Project fields leaked into services.' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page );
	$empty = get_field( 'home_hero', $page );
	ahrom_home_assert( empty( $empty['image'] ), 'Empty image should remain empty.' );
	update_field( 'field_ahrom_home_hero', array(
		'kicker' => 'معرفی مجموعه', 'title_before' => 'تولید قطعات', 'title_highlight' => 'ماشین‌کاری سنگین',
		'description' => 'توضیح آزمایشی', 'dimension' => 'CNMG-80',
		'primary_link' => array( 'url' => 'https://example.com/contact/', 'title' => 'ارسال نقشه', 'target' => '' ),
		'benefit_1' => array( 'value' => 'QC', 'label' => 'کنترل کیفیت' ),
	), $page );
	$hero = get_field( 'home_hero', $page );
	ahrom_home_assert( 'ماشین‌کاری سنگین' === $hero['title_highlight'], 'Hero text did not round-trip.' );
	ahrom_home_assert( 'QC' === $hero['benefit_1']['value'], 'Nested benefit did not round-trip.' );
	ahrom_home_assert( 'ارسال نقشه' === $hero['primary_link']['title'], 'CTA link did not round-trip.' );
	update_field( 'field_ahrom_home_metrics', array( 'metric_1' => array( 'value' => '±0.01 mm', 'label' => 'دقت' ) ), $page );
	$metrics = get_field( 'home_metrics', $page );
	ahrom_home_assert( '±0.01 mm' === $metrics['metric_1']['value'], 'Metric unit was not preserved.' );
	update_field( 'field_ahrom_home_departments', array( 'department_1' => array(
		'title' => 'برش لیزر', 'service' => $created[4], 'service_ready' => false,
		'spec_1' => array( 'value' => 'CNC', 'label' => 'فرآیند' ),
	) ), $page );
	$departments = get_field( 'home_departments', $page );
	ahrom_home_assert( $created[4] === (int) $departments['department_1']['service'], 'Service ID did not round-trip.' );
	ahrom_home_assert( ! $departments['department_1']['service_ready'], 'Incomplete service became ready.' );
	$selection = array( $created[3], $created[1], $created[2] );
	update_field( 'field_ahrom_home_projects', array( 'selected' => $selection ), $page );
	$projects = get_field( 'home_projects', $page );
	ahrom_home_assert( $selection === array_map( 'intval', $projects['selected'] ), 'Project order or IDs changed.' );
	update_field( 'field_ahrom_home_workflow', array( 'step_4' => array( 'title' => 'تولید تیراژ', 'description' => 'مرحله چهارم' ) ), $page );
	$workflow = get_field( 'home_workflow', $page );
	ahrom_home_assert( 'تولید تیراژ' === $workflow['step_4']['title'], 'Workflow did not round-trip.' );
	update_field( 'field_ahrom_home_about', array( 'paragraph_1' => 'روایت اول', 'paragraph_2' => 'روایت دوم' ), $page );
	$about = get_field( 'home_about', $page );
	ahrom_home_assert( 'روایت دوم' === $about['paragraph_2'], 'About section did not round-trip.' );
	update_field( 'field_ahrom_home_cta', array( 'title' => 'تماس با مجموعه' ), $page );
	$cta = get_field( 'home_cta', $page );
	ahrom_home_assert( 'تماس با مجموعه' === $cta['title'] && empty( $cta['image'] ), 'Optional CTA image was not preserved.' );
	$admin = get_user_by( 'login', 'runner_admin' );
	wp_set_current_user( $admin->ID );
	$response = rest_do_request( '/wp/v2/pages/' . $page );
	ahrom_home_assert( 200 === $response->get_status(), 'REST page read failed.' );
	$rest_data = $response->get_data();
	ahrom_home_assert( isset( $rest_data['acf']['home_hero'] ), 'Homepage fields not exposed in ACF REST.' );
	echo 'Homepage schema, ACF Free types, nested storage, project order and REST read passed.' . PHP_EOL;
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'page_on_front', $previous_front );
	update_option( 'show_on_front', $previous_mode );
	wp_set_current_user( $previous_user );
}
