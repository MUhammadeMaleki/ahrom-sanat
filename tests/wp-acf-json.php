<?php
/** Local JSON integration check, only for the disposable CI installation. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_acf_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$directory = get_template_directory() . '/acf-json';
ahrom_acf_assert( is_dir( $directory ) && is_writable( $directory ), 'JSON directory is not writable.' );
ahrom_acf_assert( $directory === apply_filters( 'acf/settings/save_json', '/other/path' ), 'Wrong save path.' );
$paths = apply_filters( 'acf/settings/load_json', array( '/plugin/path', $directory, $directory ) );
ahrom_acf_assert( in_array( '/plugin/path', $paths, true ), 'Other load path was removed.' );
ahrom_acf_assert( 1 === count( array_keys( $paths, $directory, true ) ), 'Duplicate theme path.' );

if ( ! function_exists( 'acf_update_field_group' ) ) {
	echo 'Local JSON filters passed with ACF inactive.' . PHP_EOL;
	return;
}

$group = null;
$json_path = $directory . '/group_ahrom_ci_json.json';
ahrom_acf_assert( ! file_exists( $json_path ), 'Unexpected existing test group.' );
try {
	$group = acf_update_field_group( array(
		'key' => 'group_ahrom_ci_json',
		'title' => 'CI Local JSON check',
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
	) );
	ahrom_acf_assert( ! empty( $group['ID'] ), 'Group creation failed.' );
	acf_update_field( array(
		'key' => 'field_ahrom_ci_json_text',
		'parent' => $group['ID'],
		'name' => 'ci_text',
		'label' => 'CI text',
		'type' => 'text',
	) );
	// Saving the group again exercises ACF's own JSON write hook with its field.
	acf_update_field_group( $group );
	ahrom_acf_assert( file_exists( $json_path ), 'ACF did not write the JSON file.' );
	$data = json_decode( file_get_contents( $json_path ), true );
	ahrom_acf_assert( is_array( $data ) && 'group_ahrom_ci_json' === $data['key'], 'Invalid saved JSON.' );
	ahrom_acf_assert( 'field_ahrom_ci_json_text' === ( $data['fields'][0]['key'] ?? '' ), 'Field missing in JSON.' );
	ahrom_acf_assert( ! empty( $data['modified'] ), 'Missing sync timestamp.' );

	$local_json = acf_get_instance( 'ACF_Local_JSON' );
	acf_remove_local_field_group( 'group_ahrom_ci_json' );
	$local_json->include_fields();
	$loaded = acf_get_local_field_group( 'group_ahrom_ci_json' );
	ahrom_acf_assert( is_array( $loaded ) && 'json' === $loaded['local'], 'ACF did not load the group from JSON.' );
	echo 'ACF ' . acf_get_setting( 'version' ) . ': JSON save, field serialization, timestamp and load passed.' . PHP_EOL;
} finally {
	if ( ! empty( $group['ID'] ) ) {
		acf_delete_field_group( $group['ID'] );
	}
	if ( file_exists( $json_path ) ) {
		unlink( $json_path );
	}
}
