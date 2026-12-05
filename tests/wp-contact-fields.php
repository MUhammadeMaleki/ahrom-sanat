<?php
/** Contact schema, locations and storage on disposable CI WordPress. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_contact_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$schema = json_decode( file_get_contents( get_template_directory() . '/acf-json/group_ahrom_contact.json' ), true );
ahrom_contact_assert( array( 'contact_hero', 'contact_form', 'contact_partners', 'contact_location', 'contact_faq' ) === array_column( $schema['fields'], 'name' ), 'Contact sections changed.' );
ahrom_contact_assert( 'page-contact.php' === $schema['location'][0][0]['value'] && ! empty( $schema['show_in_rest'] ), 'Wrong contact location or REST setting.' );
// Catch duplicate keys across every versioned field group, including nested groups/repeaters.
$keys = array();
$walk = static function ( $fields ) use ( &$walk, &$keys ) {
	foreach ( $fields as $field ) {
		ahrom_contact_assert( ! isset( $keys[ $field['key'] ] ), 'Duplicate ACF key: ' . $field['key'] );
		$keys[ $field['key'] ] = true;
		if ( isset( $field['sub_fields'] ) ) {
			$walk( $field['sub_fields'] );
		}
	}
};
foreach ( glob( get_template_directory() . '/acf-json/group_*.json' ) as $file ) {
	$group = json_decode( file_get_contents( $file ), true );
	ahrom_contact_assert( is_array( $group ), 'Invalid field-group JSON.' );
	$walk( $group['fields'] );
}
ahrom_contact_assert( 8 === $schema['fields'][2]['sub_fields'][2]['max'] && 3 === $schema['fields'][4]['sub_fields'][2]['max'], 'Partner/FAQ limits differ from PRD.' );
if ( ! function_exists( 'get_field' ) ) {
	echo 'Contact schema and cross-group key uniqueness passed without ACF.' . PHP_EOL;
	return;
}
$created = array();
$previous_user = get_current_user_id();
try {
	foreach ( array( 'contact', 'custom-contact', 'unrelated' ) as $slug ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'CI ' . $slug, 'post_name' => $slug ), true );
		ahrom_contact_assert( ! is_wp_error( $id ), 'Contact fixture creation failed.' );
		$created[] = $id;
	}
	update_post_meta( $created[1], '_wp_page_template', 'page-contact.php' );
	foreach ( $created as $index => $id ) {
		$groups = array_column( acf_get_field_groups( array( 'post_id' => $id ) ), 'key' );
		ahrom_contact_assert( ( $index < 2 ) === in_array( 'group_ahrom_contact', $groups, true ), 'Contact field-group location mismatch.' );
	}
	$page = $created[0];
	$hero = get_field( 'contact_hero', $page );
	ahrom_contact_assert( empty( $hero['image'] ), 'New contact page must not invent images.' );
	$upload = wp_upload_bits( 'contact-ci-image.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=' ) );
	ahrom_contact_assert( empty( $upload['error'] ), 'Image fixture upload failed.' );
	$image = wp_insert_attachment( array( 'post_title' => 'CI contact image', 'post_mime_type' => 'image/png', 'post_status' => 'inherit', 'guid' => $upload['url'] ), $upload['file'] );
	$created[] = $image;
	update_field( 'field_ahrom_contact_hero', array( 'title' => 'ارتباط مستقیم', 'highlight' => 'اهرم صنعت', 'image' => $image, 'collage_1' => array( 'image' => $image, 'caption' => 'ماشین‌کاری' ) ), $page );
	$hero = get_field( 'contact_hero', $page );
	ahrom_contact_assert( 'ارتباط مستقیم' === $hero['title'] && $image === $hero['image'] && $image === $hero['collage_1']['image'] && empty( $hero['collage_2']['image'] ), 'Hero/collage round-trip or optional image failed.' );
	update_field( 'field_ahrom_contact_form', array( 'title' => 'ارسال درخواست', 'image' => $image, 'submit_label' => 'ارسال پیام' ), $page );
	$form = get_field( 'contact_form', $page );
	ahrom_contact_assert( $image === $form['image'] && 'ارسال پیام' === $form['submit_label'], 'Form presentation fields failed.' );
	update_field( 'field_ahrom_contact_location', array( 'title' => 'نشانی دفتر مرکزی', 'map_embed_url' => 'https://www.google.com/maps/embed?pb=CI', 'directions_link' => array( 'url' => 'https://maps.google.com/?q=CI', 'title' => 'مسیریابی', 'target' => '_blank' ), 'workshop_2' => array( 'image' => $image, 'caption' => 'برش لیزر' ) ), $page );
	$location = get_field( 'contact_location', $page );
	ahrom_contact_assert( 'https://www.google.com/maps/embed?pb=CI' === $location['map_embed_url'] && 'مسیریابی' === $location['directions_link']['title'] && $image === $location['workshop_2']['image'], 'Map/link/workshop fields failed.' );
	ahrom_contact_assert( '' !== ahrom_sanat_get_setting( 'site_phone' ) && '' !== ahrom_sanat_get_setting( 'site_address' ), 'Shared contact settings missing.' );
	if ( acf_get_field_type( 'repeater' ) ) {
		$partners = array();
		for ( $index = 1; $index <= 8; $index++ ) {
			$partners[] = array( 'logo' => $image, 'name' => 'همکار ' . $index, 'name_en' => 'Partner ' . $index );
		}
		$questions = array( array( 'question' => 'فرمت نقشه؟', 'answer' => 'پاسخ تأییدشده اول' ), array( 'question' => 'نمونه اولیه؟', 'answer' => 'پاسخ تأییدشده دوم' ), array( 'question' => 'بازدید حضوری؟', 'answer' => 'پاسخ تأییدشده سوم' ) );
		update_field( 'field_ahrom_contact_partners', array( 'items' => $partners ), $page );
		update_field( 'field_ahrom_contact_faq', array( 'items' => $questions ), $page );
		ahrom_contact_assert( $partners === get_field( 'contact_partners', $page )['items'] && $questions === get_field( 'contact_faq', $page )['items'], 'Partner/FAQ row order or content lost.' );
		update_field( 'field_ahrom_contact_partners', array( 'items' => array() ), $page );
		update_field( 'field_ahrom_contact_faq', array( 'items' => array() ), $page );
		ahrom_contact_assert( empty( get_field( 'contact_partners', $page )['items'] ) && empty( get_field( 'contact_faq', $page )['items'] ), 'Repeaters did not clear.' );
		echo 'ACF Pro contact partner/FAQ persistence passed.' . PHP_EOL;
	} else {
		echo 'NOT TESTED: contact partner/FAQ persistence (ACF Pro unavailable in CI).' . PHP_EOL;
	}
	$admin = get_user_by( 'login', 'runner_admin' );
	wp_set_current_user( $admin->ID );
	$response = rest_do_request( '/wp/v2/pages/' . $page );
	ahrom_contact_assert( 200 === $response->get_status() && 'ارتباط مستقیم' === ( $response->get_data()['acf']['contact_hero']['title'] ?? '' ), 'Contact REST read failed.' );
	echo 'Contact sections, media IDs, template/slug locations, shared settings and REST passed.' . PHP_EOL;
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
	wp_set_current_user( $previous_user );
}
