<?php
/** Optional contact-page presentation data; no form handling here. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_contact_image_id( $value ) {
	if ( ! is_int( $value ) && ! ( is_string( $value ) && ctype_digit( $value ) ) ) { return 0; }
	$id = (int) $value;
	if ( $id <= 0 || ! wp_attachment_is_image( $id ) || 'trash' === get_post_status( $id ) ) { return 0; }
	$url = wp_get_attachment_image_url( $id, 'ahrom-banner' );
	return $url && ahrom_sanat_article_media_url( $url ) ? $id : 0;
}

function ahrom_sanat_contact_hero_data( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'page' !== $post->post_type || ( 'contact' !== $post->post_name && 'page-contact.php' !== get_page_template_slug( $post ) ) ) { return array(); }
	$text = static function ( $value ) { return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : ''; };
	$title = $text( $post->post_title );
	$data = array( 'page_title' => '' !== $title ? $title : __( 'تماس با ما', 'ahrom-sanat' ), 'eyebrow' => '', 'title' => '', 'highlight' => '', 'description' => '', 'image' => 0, 'collage' => array(), 'dock' => array(), 'locked' => post_password_required( $post ) );
	if ( $data['locked'] ) { $data['title'] = $data['page_title']; return $data; }
	$hero = function_exists( 'get_field' ) ? get_field( 'contact_hero', $post->ID ) : array();
	$hero = is_array( $hero ) ? $hero : array();
	foreach ( array( 'eyebrow', 'title', 'highlight', 'description' ) as $key ) { $data[$key] = $text( $hero[$key] ?? '' ); }
	if ( '' === $data['title'] . $data['highlight'] ) { $data['title'] = $data['page_title']; }
	$data['image'] = ahrom_sanat_contact_image_id( $hero['image'] ?? 0 );
	foreach ( array( 'collage_1', 'collage_2' ) as $key ) {
		$row = is_array( $hero[$key] ?? null ) ? $hero[$key] : array(); $image = ahrom_sanat_contact_image_id( $row['image'] ?? 0 );
		if ( $image ) { $data['collage'][] = array( 'image' => $image, 'caption' => $text( $row['caption'] ?? '' ) ); }
	}
	foreach ( array( 'phone' => 'تلفن تماس مستقیم', 'mobile' => 'شماره تماس موبایل', 'hours' => 'ساعات پاسخگویی', 'address' => 'نشانی دفتر مرکزی' ) as $key => $label ) {
		$value = ahrom_sanat_get_setting( 'site_' . $key );
		if ( '' !== $value ) { $data['dock'][] = array( 'key' => $key, 'label' => $label, 'value' => $value, 'url' => in_array( $key, array( 'phone', 'mobile' ), true ) ? ahrom_sanat_phone_uri( $value ) : '' ); }
	}
	return $data;
}
