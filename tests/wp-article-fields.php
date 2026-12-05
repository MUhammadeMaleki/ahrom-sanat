<?php
/** Article fields and optional media on disposable CI WordPress. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_article_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
foreach ( array( '', 'javascript:alert(1)', 'data:text/html,test', '/relative.mp4', array( 'invalid' ) ) as $bad ) {
	ahrom_article_assert( '' === ahrom_sanat_article_media_url( $bad ), 'Invalid media URL accepted.' );
}
if ( ! function_exists( 'get_field' ) ) {
	ahrom_article_assert( array() === ahrom_sanat_get_article_media( 1 ), 'ACF-inactive media must be empty.' );
	echo 'Article media helper passed with ACF inactive.' . PHP_EOL;
	return;
}
$schema = json_decode( file_get_contents( get_template_directory() . '/acf-json/group_ahrom_article.json' ), true );
ahrom_article_assert( 8 === count( $schema['fields'] ), 'Wrong article field count.' );
ahrom_article_assert( 'post' === $schema['location'][0][0]['value'], 'Article group must target posts.' );
ahrom_article_assert( (bool) acf_get_local_field_group( 'group_ahrom_article' ), 'Article JSON not loaded.' );
foreach ( $schema['fields'] as $field ) {
	ahrom_article_assert( (bool) acf_get_field_type( $field['type'] ), 'Article field requires unavailable type.' );
	ahrom_article_assert( 0 === $field['required'], 'Optional article field is required.' );
}
$created = array();
$original_user = get_current_user_id();
try {
	$post_id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Article CI fixture' ), true );
	ahrom_article_assert( ! is_wp_error( $post_id ), 'Post creation failed.' );
	$created[] = $post_id;
	ahrom_article_assert( array() === ahrom_sanat_get_article_media( $post_id ), 'New article should have no media.' );
	$poster_upload = wp_upload_bits( 'article-ci-poster.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=' ) );
	ahrom_article_assert( empty( $poster_upload['error'] ), 'Poster upload fixture failed.' );
	$poster_id = wp_insert_attachment( array( 'post_title' => 'CI poster', 'post_status' => 'inherit', 'post_mime_type' => 'image/png', 'guid' => $poster_upload['url'] ), $poster_upload['file'] );
	$file_id = wp_insert_attachment( array( 'post_title' => 'CI technical file', 'post_status' => 'inherit', 'post_mime_type' => 'application/pdf', 'guid' => 'https://example.com/ci-technical.pdf' ) );
	$created[] = $poster_id;
	$created[] = $file_id;
	update_field( 'field_ahrom_article_video_poster', $poster_id, $post_id );
	update_field( 'field_ahrom_article_attachment_label', 'دریافت نقشه', $post_id );
	for ( $mask = 0; $mask < 8; $mask++ ) {
		update_field( 'field_ahrom_article_video_url', $mask & 1 ? 'https://example.com/process.mp4' : '', $post_id );
		update_field( 'field_ahrom_article_audio_url', $mask & 2 ? 'https://example.com/note.mp3' : '', $post_id );
		update_field( 'field_ahrom_article_attachment_file', $mask & 4 ? $file_id : '', $post_id );
		$media = ahrom_sanat_get_article_media( $post_id );
		foreach ( array( 'video' => 1, 'audio' => 2, 'attachment' => 4 ) as $name => $bit ) {
			ahrom_article_assert( (bool) ( $mask & $bit ) === isset( $media[ $name ] ), 'Wrong media presence: ' . $mask . '/' . $name );
		}
		if ( isset( $media['video'] ) ) {
			ahrom_article_assert( $poster_id === $media['video']['poster_id'], 'Poster ID changed.' );
		}
		if ( isset( $media['attachment'] ) ) {
			ahrom_article_assert( 'دریافت نقشه' === $media['attachment']['label'], 'Attachment label changed.' );
		}
	}
	update_field( 'field_ahrom_article_video_poster', '', $post_id );
	$media = ahrom_sanat_get_article_media( $post_id );
	ahrom_article_assert( isset( $media['video'] ) && 0 === $media['video']['poster_id'], 'Video without poster should remain usable.' );
	update_field( 'field_ahrom_article_attachment_label', '', $post_id );
	$media = ahrom_sanat_get_article_media( $post_id );
	ahrom_article_assert( '' !== $media['attachment']['label'], 'Download label fallback missing.' );
	update_field( 'field_ahrom_article_attachment_file', $post_id, $post_id );
	ahrom_article_assert( ! isset( ahrom_sanat_get_article_media( $post_id )['attachment'] ), 'Non-attachment post accepted as file.' );
	update_field( 'field_ahrom_article_attachment_file', $file_id, $post_id );
	wp_delete_attachment( $file_id, true );
	ahrom_article_assert( ! isset( ahrom_sanat_get_article_media( $post_id )['attachment'] ), 'Deleted attachment produced a block.' );
	update_field( 'field_ahrom_article_code', 'ART-01', $post_id );
	update_field( 'field_ahrom_reading_time', '۶ دقیقه', $post_id );
	update_field( 'field_ahrom_article_summary', 'خلاصه یادداشت فنی', $post_id );
	ahrom_article_assert( 'ART-01' === get_field( 'article_code', $post_id ), 'Article code did not round-trip.' );
	ahrom_article_assert( '۶ دقیقه' === get_field( 'reading_time', $post_id ), 'Reading time did not round-trip.' );
	ahrom_article_assert( 'خلاصه یادداشت فنی' === get_field( 'article_summary', $post_id ), 'Summary did not round-trip.' );
	$admin = get_user_by( 'login', 'runner_admin' );
	wp_set_current_user( $admin->ID );
	$response = rest_do_request( '/wp/v2/posts/' . $post_id );
	$data = $response->get_data();
	ahrom_article_assert( 200 === $response->get_status() && 'ART-01' === ( $data['acf']['article_code'] ?? '' ), 'Article ACF REST read failed.' );
	echo 'Article schema, metadata, 8 optional-media combinations, missing/deleted files and REST read passed.' . PHP_EOL;
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
	wp_set_current_user( $original_user );
}
