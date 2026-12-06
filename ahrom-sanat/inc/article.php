<?php
/** Optional article media data, independent of presentation. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

/** Editorial header values, including legitimate previews; never expose locked content. */
function ahrom_sanat_article_header_data( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'post' !== $post->post_type ) {
		return array();
	}
	$data = array( 'code' => '', 'reading_time' => '', 'summary' => '', 'image_id' => 0, 'category' => null, 'caption' => '' );
	if ( post_password_required( $post ) ) {
		return $data;
	}
	if ( function_exists( 'get_field' ) ) {
		foreach ( array( 'code' => 'article_code', 'reading_time' => 'reading_time', 'summary' => 'article_summary' ) as $key => $field ) {
			$value = get_field( $field, $post->ID );
			$data[ $key ] = is_string( $value ) ? trim( wp_strip_all_tags( $value ) ) : '';
		}
	}
	// Only an explicitly authored excerpt is a fallback; do not duplicate the body.
	if ( '' === $data['summary'] ) {
		$data['summary'] = trim( wp_strip_all_tags( $post->post_excerpt ) );
	}
	$image_id = get_post_thumbnail_id( $post );
	if ( $image_id && wp_attachment_is_image( $image_id ) && 'trash' !== get_post_status( $image_id ) && wp_get_attachment_image_src( $image_id, 'ahrom-feature' ) ) {
		$data['image_id'] = $image_id;
		$data['caption'] = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $image_id ) ) );
	}
	$categories = get_the_category( $post->ID );
	if ( $categories ) {
		$data['category'] = $categories[0];
	}
	return $data;
}

/** Only accept absolute HTTP(S) sources for browser media controls. */
function ahrom_sanat_article_media_url( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$url = esc_url_raw( trim( $value ), array( 'http', 'https' ) );
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) ) {
		return '';
	}
	return $url;
}

/** Return only usable blocks. No HTML is emitted; templates escape at output time. */
function ahrom_sanat_get_article_media( $post_id = 0 ) {
	$post_id = $post_id ? absint( $post_id ) : (int) get_the_ID();
	if ( ! function_exists( 'get_field' ) || ! $post_id || 'post' !== get_post_type( $post_id ) ) {
		return array();
	}
	$media = array();
	$video = ahrom_sanat_article_media_url( get_field( 'article_video_url', $post_id ) );
	if ( $video ) {
		$poster = get_field( 'article_video_poster', $post_id );
		$poster_id = is_numeric( $poster ) ? absint( $poster ) : 0;
		$media['video'] = array(
			'url' => $video,
			'poster_id' => $poster_id && wp_attachment_is_image( $poster_id ) && 'trash' !== get_post_status( $poster_id ) ? $poster_id : 0,
		);
	}
	$audio = ahrom_sanat_article_media_url( get_field( 'article_audio_url', $post_id ) );
	if ( $audio ) {
		$media['audio'] = array( 'url' => $audio );
	}
	$attachment = get_field( 'article_attachment_file', $post_id );
	$attachment_id = is_numeric( $attachment ) ? absint( $attachment ) : 0;
	if ( $attachment_id && 'attachment' === get_post_type( $attachment_id ) && 'trash' !== get_post_status( $attachment_id ) ) {
		$url = ahrom_sanat_article_media_url( wp_get_attachment_url( $attachment_id ) );
		if ( $url ) {
			$label = get_field( 'article_attachment_label', $post_id );
			$label = is_string( $label ) ? sanitize_text_field( $label ) : '';
			$media['attachment'] = array(
				'id' => $attachment_id,
				'url' => $url,
				'label' => '' !== $label ? $label : __( 'دریافت فایل ضمیمه', 'ahrom-sanat' ),
			);
		}
	}
	return $media;
}
