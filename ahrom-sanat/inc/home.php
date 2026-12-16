<?php
/** Optional homepage data, independent of ACF availability. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_home_group( $name, $post_id ) {
	if ( ! function_exists( 'get_field' ) || ! in_array( $name, array( 'home_hero', 'home_metrics', 'home_about', 'home_industries', 'home_departments', 'home_projects', 'home_workflow', 'home_cta' ), true ) || 'page' !== get_post_type( $post_id ) || post_password_required( $post_id ) ) {
		return array();
	}
	$value = get_field( $name, $post_id );
	return is_array( $value ) ? $value : array();
}

/** ACF links must have both a destination and visible label; incomplete services stay unlinked. */
function ahrom_sanat_home_link( $value ) {
	if ( ! is_array( $value ) ) { return array(); }
	$url = esc_url_raw( ahrom_sanat_component_text( $value['url'] ?? '' ) );
	$label = ahrom_sanat_component_text( $value['title'] ?? '' );
	if ( '' === $url || '' === $label ) { return array(); }
	$service_id = ahrom_sanat_service_id_from_url( $url );
	if ( $service_id && ! ahrom_sanat_is_service_ready( $service_id ) ) { return array(); }
	return array( 'label' => $label, 'url' => $url, 'target' => '_blank' === ( $value['target'] ?? '' ) ? '_blank' : '' );
}
