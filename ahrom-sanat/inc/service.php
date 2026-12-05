<?php
/** Shared service-link readiness; this is not an access-control mechanism. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_is_service_ready( $post_id ) {
	if ( ! is_numeric( $post_id ) || (int) $post_id <= 0 || ! function_exists( 'get_field' ) ) {
		return false;
	}
	$post = get_post( (int) $post_id );
	if ( ! $post || 'service' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password || '' === trim( wp_strip_all_tags( $post->post_title ) ) ) {
		return false;
	}
	if ( ! in_array( get_field( 'service_content_ready', $post->ID ), array( true, 1, '1' ), true ) ) {
		return false;
	}
	// An approval toggle alone must not enable an otherwise empty destination.
	$intro = get_field( 'service_intro', $post->ID );
	return '' !== trim( wp_strip_all_tags( $post->post_content ) ) || ( is_string( $intro ) && '' !== trim( wp_strip_all_tags( $intro ) ) );
}
