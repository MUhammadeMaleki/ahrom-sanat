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
