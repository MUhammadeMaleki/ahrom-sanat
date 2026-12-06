<?php
/** Public project selection and card data; never falls back to unrelated recent posts. */
defined( 'ABSPATH' ) || exit;

/** A gallery item must be an existing image attachment with a usable HTTP(S) source. */
function ahrom_sanat_project_image_id( $value ) {
	if ( ! is_int( $value ) && ! ( is_string( $value ) && ctype_digit( $value ) ) ) { return 0; }
	$id = (int) $value;
	if ( $id <= 0 || ! wp_attachment_is_image( $id ) || 'trash' === get_post_status( $id ) ) { return 0; }
	$source = wp_get_attachment_image_src( $id, 'ahrom-feature' );
	return $source && ahrom_sanat_article_media_url( $source[0] ) ? $id : 0;
}

/** Single-project data permits native previews but never exposes password-locked fields. */
function ahrom_sanat_project_intro_data( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'project' !== $post->post_type ) { return array(); }
	$data = array( 'id' => $post->ID, 'code' => '', 'category' => '', 'summary' => '', 'video_url' => '', 'poster_id' => 0, 'gallery' => array(), 'specs' => array() );
	if ( post_password_required( $post ) ) { return $data; }
	$data['summary'] = trim( wp_strip_all_tags( $post->post_excerpt ) );
	if ( function_exists( 'get_field' ) ) {
		$text = static function ( $field ) use ( $post ) { $value = get_field( $field, $post->ID ); return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : ''; };
		$data['code'] = $text( 'project_code' ); $data['category'] = $text( 'project_category_label' );
		foreach ( array( 'material' => 'متریال قطعه', 'tolerance' => 'تلرانس ابعادی', 'duration' => 'مدت اجرا', 'quantity' => 'تیراژ ساخت', 'qc_cert' => 'گواهی کیفیت', 'status' => 'وضعیت پرونده' ) as $key => $label ) {
			$value = $text( 'project_' . $key );
			if ( '' !== $value ) { $data['specs'][] = array( 'key' => $key, 'label' => $label, 'value' => $value ); }
		}
		$data['video_url'] = ahrom_sanat_article_media_url( get_field( 'project_video_url', $post->ID ) );
		if ( $data['video_url'] ) { $data['poster_id'] = ahrom_sanat_project_image_id( get_field( 'project_video_poster', $post->ID ) ); }
		// The model stores ordered IDs; raw ACF values avoid any image-array format coercion.
		$gallery = get_field( 'project_gallery', $post->ID, false );
		foreach ( is_array( $gallery ) ? $gallery : array() as $value ) {
			$id = ahrom_sanat_project_image_id( $value );
			if ( $id && ! in_array( $id, $data['gallery'], true ) ) { $data['gallery'][] = $id; }
		}
	}
	if ( ! $data['gallery'] ) {
		$featured = ahrom_sanat_project_image_id( get_post_thumbnail_id( $post ) );
		if ( $featured ) { $data['gallery'][] = $featured; }
	}
	return $data;
}

/** Optional rich engineering narratives, sanitized before empty-state detection. */
function ahrom_sanat_project_narratives( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'project' !== $post->post_type || post_password_required( $post ) || ! function_exists( 'get_field' ) ) { return array(); }
	$items = array();
	foreach ( array( 'input' => array( 'ورودی و صورت‌مسئله فنی', 'ورودی پروژه و الزامات مهندسی', 'PROJECT INPUT' ), 'output' => array( 'خروجی و نتیجه نهایی', 'خروجی نهایی و دستاورد کیفی پروژه', 'PROJECT OUTPUT' ) ) as $key => $labels ) {
		// Raw WYSIWYG avoids executing arbitrary shortcodes while preserving editor HTML.
		$value = get_field( 'project_' . $key . '_narrative', $post->ID, false );
		$html = is_string( $value ) ? wp_kses_post( wpautop( wp_kses_post( $value ) ) ) : '';
		if ( ! ahrom_sanat_article_has_body( $html ) ) { continue; }
		$items[] = array( 'key' => $key, 'tag' => $labels[0], 'title' => $labels[1], 'code' => $labels[2], 'html' => $html );
	}
	return $items;
}

/** Optional comparison/results; formatted ACF Repeater rows, not its raw row count. */
function ahrom_sanat_project_results_data( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'project' !== $post->post_type || post_password_required( $post ) ) { return array(); }
	$data = array( 'before' => 0, 'after' => 0, 'outcomes' => array(), 'contact_url' => '' );
	if ( function_exists( 'get_field' ) ) {
		foreach ( array( 'before', 'after' ) as $key ) { $data[ $key ] = ahrom_sanat_project_image_id( get_field( 'project_' . $key . '_img', $post->ID ) ); }
		$rows = get_field( 'project_outcomes', $post->ID );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$value = is_scalar( $row['value'] ?? null ) ? trim( wp_strip_all_tags( (string) $row['value'] ) ) : '';
			$label = is_scalar( $row['label'] ?? null ) ? trim( wp_strip_all_tags( (string) $row['label'] ) ) : '';
			if ( '' === $value || '' === $label ) { continue; }
			$data['outcomes'][] = array( 'value' => $value, 'label' => $label );
			if ( 3 === count( $data['outcomes'] ) ) { break; }
		}
	}
	$url = ahrom_sanat_contact_url(); $contact = get_post( url_to_postid( $url ) );
	if ( $contact && 'page' === $contact->post_type && 'publish' === $contact->post_status && '' === $contact->post_password ) { $data['contact_url'] = $url; }
	return $data;
}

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
