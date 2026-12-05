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
