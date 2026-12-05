<?php
/** Small input helpers for presentation-only template parts. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_component_text( $value ) {
	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

function ahrom_sanat_component_classes( $value ) {
	$value = ahrom_sanat_component_text( $value );
	return implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $value ) ) ) );
}
