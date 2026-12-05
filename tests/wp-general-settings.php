<?php
/** Run against the disposable CI installation, before and after ACF activation. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_settings_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$schema = json_decode( file_get_contents( get_template_directory() . '/acf-json/group_ahrom_general_settings.json' ), true );
$fields = ahrom_sanat_setting_fields();
ahrom_settings_assert( 8 === count( $schema['fields'] ) && 8 === count( $fields ), 'Settings schema count mismatch.' );
$backups = array();
foreach ( $fields as $name => $field ) {
	$backups[ $name ] = get_option( 'options_' . $name, null );
}
$original_user = get_current_user_id();
try {
	foreach ( $schema['fields'] as $field ) {
		ahrom_settings_assert( $field['default_value'] === $fields[ $field['name'] ]['default'], 'Default differs between interfaces.' );
		delete_option( 'options_' . $field['name'] );
		ahrom_settings_assert( $field['default_value'] === ahrom_sanat_get_setting( $field['name'] ), 'Missing-value fallback failed.' );
	}
	ahrom_settings_assert( '' === ahrom_sanat_get_setting( 'unknown_setting' ), 'Unknown setting should be empty.' );
	update_option( 'options_site_name', '<b>آزمایش</b>' );
	ahrom_settings_assert( 'آزمایش' === ahrom_sanat_get_setting( 'site_name' ), 'Name sanitization failed.' );
	update_option( 'options_site_phone', '۰۲۱-۶۶۱۴۰۹۲۷' );
	ahrom_settings_assert( '021-66140927' === ahrom_sanat_get_setting( 'site_phone' ), 'Persian phone digits not normalized.' );
	update_option( 'options_site_email', 'invalid-address' );
	ahrom_settings_assert( 'info@ahromsanat.ir' === ahrom_sanat_get_setting( 'site_email' ), 'Invalid email fallback failed.' );
	update_option( 'options_site_name', array( 'invalid' ) );
	ahrom_settings_assert( 'اهرم صنعت' === ahrom_sanat_get_setting( 'site_name' ), 'Malformed value fallback failed.' );
	update_option( 'options_site_name', '' );
	ahrom_settings_assert( 'اهرم صنعت' === ahrom_sanat_get_setting( 'site_name' ), 'Empty-value fallback failed.' );
	ahrom_settings_assert( '' === ahrom_sanat_get_setting( 'site_hours' ), 'Business hours must not be fabricated.' );

	if ( ! function_exists( 'acf_add_options_page' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/template.php';
		ahrom_sanat_register_native_settings();
		$registered = get_registered_settings();
		ahrom_settings_assert( isset( $registered['options_site_name'] ), 'Native settings missing.' );
		wp_set_current_user( 0 );
		ob_start();
		ahrom_sanat_render_native_settings();
		$anonymous = ob_get_clean();
		ahrom_settings_assert( '' === $anonymous, 'Settings form accessible to anonymous user.' );
		$admin = get_user_by( 'login', 'runner_admin' );
		wp_set_current_user( $admin->ID );
		ahrom_sanat_add_native_settings_page();
		ob_start();
		ahrom_sanat_render_native_settings();
		$html = ob_get_clean();
		ahrom_settings_assert( false !== strpos( $html, '_wpnonce' ) && false !== strpos( $html, 'options_site_address' ), 'Admin form or nonce missing.' );
	}
	if ( function_exists( 'acf_get_local_field_group' ) ) {
		$group = acf_get_local_field_group( 'group_ahrom_general_settings' );
		ahrom_settings_assert( is_array( $group ), 'General settings not loaded from Local JSON.' );
		update_field( 'field_ahrom_site_mobile', '۰۹۱۲۲۲۶۲۱۸۷', 'option' );
		ahrom_settings_assert( '09122262187' === ahrom_sanat_get_setting( 'site_mobile' ), 'ACF and native option storage differ.' );
	}
	echo 'General settings defaults, sanitization, permissions and native/ACF storage checks passed.' . PHP_EOL;
} finally {
	foreach ( $backups as $name => $value ) {
		if ( null === $value ) {
			delete_option( 'options_' . $name );
		} else {
			update_option( 'options_' . $name, $value );
		}
	}
	wp_set_current_user( $original_user );
}
