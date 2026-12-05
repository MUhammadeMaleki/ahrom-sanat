<?php
/** Public project selection and card data; never falls back to unrelated recent posts. */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_public_project( $post_id ) {
	if ( ! is_int( $post_id ) && ! ( is_string( $post_id ) && ctype_digit( $post_id ) ) ) { return null; }
	$post = (int) $post_id > 0 ? get_post( (int) $post_id ) : null;
	return $post && 'project' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password && '' !== trim( wp_strip_all_tags( $post->post_title ) ) ? $post : null;
}

function ahrom_sanat_selected_projects( $selected ) {
	$ids = array();
	foreach ( is_array( $selected ) ? $selected : array() as $id ) {
		$post = ahrom_sanat_public_project( $id );
		if ( $post && ! in_array( $post->ID, $ids, true ) ) { $ids[] = $post->ID; }
		if ( 3 === count( $ids ) ) { break; }
	}
	return $ids;
}

function ahrom_sanat_project_card_data( $post_id ) {
	$post = ahrom_sanat_public_project( $post_id );
	if ( ! $post ) { return array(); }
	$data = array( 'id' => $post->ID, 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'image_id' => get_post_thumbnail_id( $post ), 'meta' => array() );
	foreach ( array( 'code', 'category_label', 'material', 'tolerance', 'quantity', 'qc_cert', 'card_metric_label', 'card_metric_value' ) as $key ) {
		$data[ $key ] = function_exists( 'get_field' ) ? ahrom_sanat_component_text( get_field( 'project_' . $key, $post->ID ) ) : '';
	}
	if ( '' !== $data['material'] ) { $data['meta'][] = array( 'label' => __( 'متریال', 'ahrom-sanat' ), 'value' => $data['material'] ); }
	if ( '' !== $data['card_metric_label'] && '' !== $data['card_metric_value'] ) {
		$data['meta'][] = array( 'label' => $data['card_metric_label'], 'value' => $data['card_metric_value'] );
	} else {
		foreach ( array( 'tolerance' => __( 'تلرانس ثبت‌شده', 'ahrom-sanat' ), 'quantity' => __( 'تیراژ تحویلی', 'ahrom-sanat' ), 'qc_cert' => __( 'کنترل کیفیت', 'ahrom-sanat' ) ) as $key => $label ) {
			if ( '' !== $data[ $key ] ) { $data['meta'][] = array( 'label' => $label, 'value' => $data[ $key ] ); break; }
		}
	}
	return $data;
}
