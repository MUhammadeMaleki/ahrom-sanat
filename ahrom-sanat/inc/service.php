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

/** Base service presentation, including legitimate previews. Approval is not access control. */
function ahrom_sanat_service_data( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'service' !== $post->post_type ) { return array(); }
	$text = static function ( $value ) { return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : ''; };
	$data = array( 'id' => $post->ID, 'title' => $text( $post->post_title ), 'locked' => post_password_required( $post ), 'ready' => false, 'eyebrow' => '', 'intro' => '', 'image' => 0, 'sections' => array(), 'projects' => array(), 'cta' => array(), 'contact_url' => '' );
	if ( '' === $data['title'] ) { $data['title'] = __( 'خدمت', 'ahrom-sanat' ); }
	if ( $data['locked'] ) { return $data; }
	$data['ready'] = ahrom_sanat_is_service_ready( $post->ID ); $data['contact_url'] = ahrom_sanat_contact_url();
	$data['intro'] = $text( $post->post_excerpt ); $data['image'] = ahrom_sanat_project_image_id( get_post_thumbnail_id( $post ) );
	if ( function_exists( 'get_field' ) ) {
		$data['eyebrow'] = $text( get_field( 'service_eyebrow', $post->ID ) );
		$intro = $text( get_field( 'service_intro', $post->ID ) ); if ( '' !== $intro ) { $data['intro'] = $intro; }
		$data['projects'] = ahrom_sanat_selected_projects( get_field( 'service_related_projects', $post->ID ) );
		$link = ahrom_sanat_home_link( get_field( 'service_cta', $post->ID ) );
		$url = $link ? ahrom_sanat_article_media_url( $link['url'] ) : ''; $parts = $url ? wp_parse_url( $url ) : array();
		if ( $url && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) ) { $data['cta'] = array_merge( $link, array( 'url' => $url, 'label' => $text( $link['label'] ) ) ); }
		// Raw Pro rows use subfield keys; avoid running WYSIWYG shortcodes or mutating global filters.
		$rows = get_field( 'service_sections', $post->ID, false );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_array( $row ) ) { continue; } $title = $text( $row['title'] ?? $row['field_ahrom_service_section_title'] ?? '' );
			$body = $row['body'] ?? $row['field_ahrom_service_section_body'] ?? '';
			$html = is_string( $body ) ? wp_kses_post( wpautop( wp_kses_post( $body ) ) ) : '';
			if ( ! ahrom_sanat_article_has_body( $html ) ) { $html = ''; }
			$image = ahrom_sanat_project_image_id( $row['image'] ?? $row['field_ahrom_service_section_image'] ?? 0 );
			if ( '' !== $title || '' !== $html || $image ) { $data['sections'][] = array( 'title' => $title, 'html' => $html, 'image' => $image ); }
		}
	}
	return $data;
}
