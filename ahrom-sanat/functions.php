<?php
/**
 * Theme bootstrap. Setup and asset registration follow in task 09.
 *
 * @package AhromSanat
 */

defined( 'ABSPATH' ) || exit;

/** Load the local Persian webfont independently of the future layout styles. */
function ahrom_sanat_enqueue_fonts() {
	$relative_path = '/assets/css/fonts.css';
	$asset_path    = get_theme_file_path( $relative_path );
	wp_enqueue_style(
		'ahrom-sanat-fonts',
		get_theme_file_uri( $relative_path ),
		array(),
		(string) filemtime( $asset_path )
	);
}
add_action( 'wp_enqueue_scripts', 'ahrom_sanat_enqueue_fonts' );
