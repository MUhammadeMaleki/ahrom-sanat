<?php
/** Version-controlled ACF field definitions. Safe when ACF is inactive. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

/** Use this theme as the canonical source of its JSON definitions. */
function ahrom_sanat_acf_json_save_path( $path ) {
	return get_template_directory() . '/acf-json';
}
add_filter( 'acf/settings/save_json', 'ahrom_sanat_acf_json_save_path' );

/** Keep plugin/child-theme load points and append the canonical path only once. */
function ahrom_sanat_acf_json_load_paths( $paths ) {
	$paths[] = get_template_directory() . '/acf-json';
	return array_values( array_unique( $paths ) );
}
add_filter( 'acf/settings/load_json', 'ahrom_sanat_acf_json_load_paths' );

/** Match the automatic page-contact.php slug route as well as an assigned template. */
function ahrom_sanat_acf_contact_location( $match, $rule, $screen, $field_group ) {
	if ( 'group_ahrom_contact' !== ( $field_group['key'] ?? '' ) || 'page-contact.php' !== ( $rule['value'] ?? '' ) || '==' !== ( $rule['operator'] ?? '' ) || $match ) {
		return $match;
	}
	$post = ! empty( $screen['post_id'] ) && is_numeric( $screen['post_id'] ) ? get_post( (int) $screen['post_id'] ) : null;
	return $post && 'page' === $post->post_type && 'contact' === $post->post_name;
}
add_filter( 'acf/location/rule_match/page_template', 'ahrom_sanat_acf_contact_location', 10, 4 );

/** ACF Free cannot REST-format an unknown Repeater nested inside a Group. */
function ahrom_sanat_acf_contact_available_fields( $field ) {
	if ( ! in_array( $field['key'] ?? '', array( 'field_ahrom_contact_partners', 'field_ahrom_contact_faq' ), true ) || ! function_exists( 'acf_get_field_type' ) || acf_get_field_type( 'repeater' ) ) {
		return $field;
	}
	$field['sub_fields'] = array_values( array_filter(
		$field['sub_fields'] ?? array(),
		static function ( $child ) { return 'repeater' !== $child['type']; }
	) );
	// This only changes the runtime definition, never stored rows or the canonical JSON.
	return $field;
}
add_filter( 'acf/load_field', 'ahrom_sanat_acf_contact_available_fields', 20 );
