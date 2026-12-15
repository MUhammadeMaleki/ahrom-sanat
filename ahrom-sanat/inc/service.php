<?php
/** Shared service-link readiness and structured service presentation data. @package AhromSanat */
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

/** Escape title while wrapping the optional accent phrase in a single span. */
function ahrom_sanat_service_title_html( $title, $accent = '' ) {
	$title  = is_scalar( $title ) ? trim( (string) $title ) : '';
	$accent = is_scalar( $accent ) ? trim( (string) $accent ) : '';
	if ( '' === $accent ) {
		return esc_html( $title );
	}
	$pos = function_exists( 'mb_strpos' ) ? mb_strpos( $title, $accent ) : strpos( $title, $accent );
	if ( false === $pos ) {
		return esc_html( $title );
	}
	$len    = function_exists( 'mb_strlen' ) ? mb_strlen( $accent ) : strlen( $accent );
	$before = function_exists( 'mb_substr' ) ? mb_substr( $title, 0, $pos ) : substr( $title, 0, $pos );
	$after  = function_exists( 'mb_substr' ) ? mb_substr( $title, $pos + $len ) : substr( $title, $pos + $len );
	return esc_html( $before ) . '<span>' . esc_html( $accent ) . '</span>' . esc_html( $after );
}

/** Read a row subfield regardless of whether ACF returned named or raw key arrays. */
function ahrom_sanat_service_row_val( $row, $name, $key ) {
	if ( ! is_array( $row ) ) {
		return '';
	}
	if ( array_key_exists( $name, $row ) ) {
		return $row[ $name ];
	}
	if ( array_key_exists( $key, $row ) ) {
		return $row[ $key ];
	}
	return '';
}

/** Full service presentation data, including legitimate previews. Approval is not access control. */
function ahrom_sanat_service_data( $post_id = 0 ) {
	$post = get_post( $post_id ? absint( $post_id ) : get_the_ID() );
	if ( ! $post || 'service' !== $post->post_type ) {
		return array();
	}
	$text = static function ( $value ) {
		return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : '';
	};
	$data = array(
		'id'               => $post->ID,
		'title'            => $text( $post->post_title ),
		'title_accent'     => '',
		'locked'           => post_password_required( $post ),
		'ready'            => false,
		'eyebrow'          => '',
		'intro'            => '',
		'image'            => 0,
		'hero_badge'       => array(),
		'highlights'       => array(),
		'industries_head'  => array(),
		'industries'       => array(),
		'industries_cta'   => array(),
		'machinery_head'   => array(),
		'machinery'        => array(),
		'matrix_head'      => array(),
		'matrix_rows'      => array(),
		'pillars'          => array(),
		'facility_head'    => array(),
		'facility_gallery' => array(),
		'facility_caption' => array(),
		'sections'         => array(),
		'projects'         => array(),
		'faq_head'         => array(),
		'faqs'             => array(),
		'cta_panel'        => array(),
		'cta'              => array(),
		'contact_url'      => '',
	);
	if ( '' === $data['title'] ) {
		$data['title'] = __( 'خدمت', 'ahrom-sanat' );
	}
	if ( $data['locked'] ) {
		return $data;
	}
	$data['ready']       = ahrom_sanat_is_service_ready( $post->ID );
	$data['contact_url'] = ahrom_sanat_contact_url();
	$data['intro']       = $text( $post->post_excerpt );
	$data['image']       = ahrom_sanat_project_image_id( get_post_thumbnail_id( $post ) );

	if ( ! function_exists( 'get_field' ) ) {
		return $data;
	}

	$data['eyebrow']      = $text( get_field( 'service_eyebrow', $post->ID ) );
	$data['title_accent'] = $text( get_field( 'service_title_accent', $post->ID ) );
	$intro                = $text( get_field( 'service_intro', $post->ID ) );
	if ( '' !== $intro ) {
		$data['intro'] = $intro;
	}

	$badge_title = $text( get_field( 'service_hero_badge_title', $post->ID ) );
	$badge_meta  = $text( get_field( 'service_hero_badge_meta', $post->ID ) );
	if ( '' !== $badge_title || '' !== $badge_meta ) {
		$data['hero_badge'] = array( 'title' => $badge_title, 'meta' => $badge_meta );
	}

	$data['projects'] = ahrom_sanat_selected_projects( get_field( 'service_related_projects', $post->ID ) );

	$link  = ahrom_sanat_home_link( get_field( 'service_cta', $post->ID ) );
	$url   = $link ? ahrom_sanat_article_media_url( $link['url'] ) : '';
	$parts = $url ? wp_parse_url( $url ) : array();
	if ( $url && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) ) {
		$data['cta'] = array_merge( $link, array( 'url' => $url, 'label' => $text( $link['label'] ) ) );
	}

	// Highlights strip (max 4).
	$highlights = get_field( 'service_highlights', $post->ID, false );
	foreach ( is_array( $highlights ) ? $highlights : array() as $row ) {
		if ( count( $data['highlights'] ) >= 4 || ! is_array( $row ) ) {
			continue;
		}
		$val = $text( ahrom_sanat_service_row_val( $row, 'value', 'field_ahrom_service_highlight_value' ) );
		$lbl = $text( ahrom_sanat_service_row_val( $row, 'label', 'field_ahrom_service_highlight_label' ) );
		if ( '' !== $val && '' !== $lbl ) {
			$data['highlights'][] = array( 'value' => $val, 'label' => $lbl );
		}
	}

	// Target industries photo showcase.
	$data['industries_head'] = array(
		'eyebrow' => $text( get_field( 'service_industries_eyebrow', $post->ID ) ),
		'title'   => $text( get_field( 'service_industries_title', $post->ID ) ),
		'accent'  => $text( get_field( 'service_industries_title_accent', $post->ID ) ),
		'intro'   => $text( get_field( 'service_industries_intro', $post->ID ) ),
		'badge'   => $text( get_field( 'service_industries_badge', $post->ID ) ),
	);
	$industries = get_field( 'service_industries', $post->ID, false );
	foreach ( is_array( $industries ) ? $industries : array() as $row ) {
		if ( count( $data['industries'] ) >= 8 || ! is_array( $row ) ) {
			continue;
		}
		$i_title = $text( ahrom_sanat_service_row_val( $row, 'title', 'field_ahrom_service_industry_title' ) );
		$i_desc  = $text( ahrom_sanat_service_row_val( $row, 'description', 'field_ahrom_service_industry_description' ) );
		$i_code  = $text( ahrom_sanat_service_row_val( $row, 'code', 'field_ahrom_service_industry_code' ) );
		$i_img   = ahrom_sanat_project_image_id( ahrom_sanat_service_row_val( $row, 'image', 'field_ahrom_service_industry_image' ) );
		$raw_t   = $text( ahrom_sanat_service_row_val( $row, 'tags', 'field_ahrom_service_industry_tags' ) );
		$i_tags  = array();
		if ( '' !== $raw_t ) {
			foreach ( preg_split( '/[,،]+/u', $raw_t ) as $tag ) {
				$tag = trim( $tag );
				if ( '' !== $tag ) {
					$i_tags[] = $tag;
				}
			}
		}
		if ( '' !== $i_title || $i_img ) {
			$data['industries'][] = array(
				'code'        => $i_code,
				'title'       => $i_title,
				'description' => $i_desc,
				'tags'        => $i_tags,
				'image'       => $i_img,
			);
		}
	}
	$ind_cta_title = $text( get_field( 'service_industries_cta_title', $post->ID ) );
	$ind_cta_text  = $text( get_field( 'service_industries_cta_text', $post->ID ) );
	if ( '' !== $ind_cta_title || '' !== $ind_cta_text ) {
		$data['industries_cta'] = array(
			'title' => $ind_cta_title,
			'text'  => $ind_cta_text,
			'label' => $text( get_field( 'service_industries_cta_label', $post->ID ) ),
		);
	}

	// Machinery chapters.
	$data['machinery_head'] = array(
		'eyebrow' => $text( get_field( 'service_machinery_eyebrow', $post->ID ) ),
		'title'   => $text( get_field( 'service_machinery_title', $post->ID ) ),
		'intro'   => $text( get_field( 'service_machinery_intro', $post->ID ) ),
	);
	$machines = get_field( 'service_machinery', $post->ID, false );
	foreach ( is_array( $machines ) ? $machines : array() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$m_title = $text( ahrom_sanat_service_row_val( $row, 'title', 'field_ahrom_service_machine_title' ) );
		$m_desc  = $text( ahrom_sanat_service_row_val( $row, 'description', 'field_ahrom_service_machine_description' ) );
		$m_code  = $text( ahrom_sanat_service_row_val( $row, 'code', 'field_ahrom_service_machine_code' ) );
		$m_img   = ahrom_sanat_project_image_id( ahrom_sanat_service_row_val( $row, 'image', 'field_ahrom_service_machine_image' ) );
		$raw_b   = ahrom_sanat_service_row_val( $row, 'bullets', 'field_ahrom_service_machine_bullets' );
		$bullets = array();
		if ( is_string( $raw_b ) && '' !== trim( $raw_b ) ) {
			foreach ( preg_split( '/\r\n|\r|\n/', $raw_b ) as $line ) {
				$clean = $text( $line );
				if ( '' !== $clean ) {
					$bullets[] = $clean;
				}
			}
		}
		$specs = array();
		for ( $i = 1; $i <= 3; $i++ ) {
			$sl = $text( ahrom_sanat_service_row_val( $row, 'spec_' . $i . '_label', 'field_ahrom_service_machine_spec_' . $i . '_label' ) );
			$sv = $text( ahrom_sanat_service_row_val( $row, 'spec_' . $i . '_value', 'field_ahrom_service_machine_spec_' . $i . '_value' ) );
			if ( '' !== $sl && '' !== $sv ) {
				$specs[] = array( 'label' => $sl, 'value' => $sv );
			}
		}
		if ( '' !== $m_title || '' !== $m_desc || $m_img ) {
			$data['machinery'][] = array(
				'code'        => $m_code,
				'title'       => $m_title,
				'description' => $m_desc,
				'bullets'     => $bullets,
				'image'       => $m_img,
				'specs'       => $specs,
			);
		}
	}

	// Materials matrix & engineering pillars.
	$data['matrix_head'] = array(
		'eyebrow' => $text( get_field( 'service_matrix_eyebrow', $post->ID ) ),
		'title'   => $text( get_field( 'service_matrix_title', $post->ID ) ),
	);
	$matrix_rows = get_field( 'service_matrix_rows', $post->ID, false );
	foreach ( is_array( $matrix_rows ) ? $matrix_rows : array() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$item = array(
			'material'      => $text( ahrom_sanat_service_row_val( $row, 'material', 'field_ahrom_service_matrix_material' ) ),
			'industries'    => $text( ahrom_sanat_service_row_val( $row, 'industries', 'field_ahrom_service_matrix_industries' ) ),
			'thickness'     => $text( ahrom_sanat_service_row_val( $row, 'thickness', 'field_ahrom_service_matrix_thickness' ) ),
			'precision'     => $text( ahrom_sanat_service_row_val( $row, 'precision', 'field_ahrom_service_matrix_precision' ) ),
			'secondary_ops' => $text( ahrom_sanat_service_row_val( $row, 'secondary_ops', 'field_ahrom_service_matrix_secondary' ) ),
		);
		if ( '' !== $item['material'] ) {
			$data['matrix_rows'][] = $item;
		}
	}
	$pillars = get_field( 'service_pillars', $post->ID, false );
	foreach ( is_array( $pillars ) ? $pillars : array() as $row ) {
		if ( count( $data['pillars'] ) >= 3 || ! is_array( $row ) ) {
			continue;
		}
		$pt = $text( ahrom_sanat_service_row_val( $row, 'title', 'field_ahrom_service_pillar_title' ) );
		$pd = $text( ahrom_sanat_service_row_val( $row, 'description', 'field_ahrom_service_pillar_description' ) );
		$rt = $text( ahrom_sanat_service_row_val( $row, 'tags', 'field_ahrom_service_pillar_tags' ) );
		$tags = array();
		if ( '' !== $rt ) {
			foreach ( preg_split( '/[,،]+/u', $rt ) as $tag ) {
				$tag = trim( $tag );
				if ( '' !== $tag ) {
					$tags[] = $tag;
				}
			}
		}
		if ( '' !== $pt || '' !== $pd ) {
			$data['pillars'][] = array( 'title' => $pt, 'description' => $pd, 'tags' => $tags );
		}
	}

	// Facility & equipment gallery (up to 3 real attachment IDs).
	$data['facility_head']    = array(
		'eyebrow' => $text( get_field( 'service_facility_eyebrow', $post->ID ) ),
		'title'   => $text( get_field( 'service_facility_title', $post->ID ) ),
	);
	$data['facility_caption'] = array(
		'title' => $text( get_field( 'service_facility_caption_title', $post->ID ) ),
		'text'  => $text( get_field( 'service_facility_caption_text', $post->ID ) ),
	);
	$gallery_raw = get_field( 'service_facility_gallery', $post->ID, false );
	if ( is_array( $gallery_raw ) ) {
		foreach ( $gallery_raw as $img_item ) {
			if ( count( $data['facility_gallery'] ) >= 3 ) {
				break;
			}
			$img_id = ahrom_sanat_project_image_id( is_array( $img_item ) ? ( $img_item['ID'] ?? 0 ) : $img_item );
			if ( $img_id && ! in_array( $img_id, $data['facility_gallery'], true ) ) {
				$data['facility_gallery'][] = $img_id;
			}
		}
	}

	// Flexible base sections (backward compatible with raw Pro keys & KSES boundary).
	$rows = get_field( 'service_sections', $post->ID, false );
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$title = $text( ahrom_sanat_service_row_val( $row, 'title', 'field_ahrom_service_section_title' ) );
		$body  = ahrom_sanat_service_row_val( $row, 'body', 'field_ahrom_service_section_body' );
		$html  = is_string( $body ) ? wp_kses_post( wpautop( wp_kses_post( $body ) ) ) : '';
		if ( ! ahrom_sanat_article_has_body( $html ) ) {
			$html = '';
		}
		$image = ahrom_sanat_project_image_id( ahrom_sanat_service_row_val( $row, 'image', 'field_ahrom_service_section_image' ) );
		if ( '' !== $title || '' !== $html || $image ) {
			$data['sections'][] = array( 'title' => $title, 'html' => $html, 'image' => $image );
		}
	}

	// Technical FAQ & closing CTA panel.
	$data['faq_head'] = array(
		'eyebrow' => $text( get_field( 'service_faq_eyebrow', $post->ID ) ),
		'title'   => $text( get_field( 'service_faq_title', $post->ID ) ),
	);
	$faqs = get_field( 'service_faqs', $post->ID, false );
	foreach ( is_array( $faqs ) ? $faqs : array() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$q = $text( ahrom_sanat_service_row_val( $row, 'question', 'field_ahrom_service_faq_question' ) );
		$a = $text( ahrom_sanat_service_row_val( $row, 'answer', 'field_ahrom_service_faq_answer' ) );
		if ( '' !== $q && '' !== $a ) {
			$data['faqs'][] = array( 'question' => $q, 'answer' => $a );
		}
	}
	$cta_title = $text( get_field( 'service_cta_title', $post->ID ) );
	$cta_text  = $text( get_field( 'service_cta_text', $post->ID ) );
	if ( '' !== $cta_title || '' !== $cta_text ) {
		$data['cta_panel'] = array(
			'eyebrow' => $text( get_field( 'service_cta_eyebrow', $post->ID ) ),
			'title'   => $cta_title,
			'text'    => $cta_text,
			'button'  => $text( get_field( 'service_cta_button_label', $post->ID ) ),
		);
	}

	return $data;
}
