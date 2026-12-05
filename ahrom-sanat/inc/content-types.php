<?php
/** Content registration, independent of ACF. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_register_content_types() {
	$types = array(
		'project' => array( 'پرونده‌های اجرایی', 'پروژه', 'projects', 'dashicons-portfolio', true ),
		'service' => array( 'خدمات', 'خدمت', 'services', 'dashicons-admin-tools', false ),
	);
	foreach ( $types as $type => $settings ) {
		list( $plural, $single, $slug, $icon, $archive ) = $settings;
		register_post_type(
			$type,
			array(
				'labels' => array(
					'name'                  => $plural,
					'singular_name'         => $single,
					'menu_name'             => $plural,
					'name_admin_bar'        => $single,
					'add_new'               => 'افزودن',
					'add_new_item'          => 'افزودن ' . $single,
					'edit_item'             => 'ویرایش ' . $single,
					'new_item'              => $single . ' تازه',
					'view_item'             => 'مشاهده ' . $single,
					'view_items'            => 'مشاهده ' . $plural,
					'search_items'          => 'جستجوی ' . $plural,
					'not_found'             => 'موردی پیدا نشد.',
					'not_found_in_trash'    => 'موردی در زباله‌دان نیست.',
					'all_items'             => 'همه ' . $plural,
					'archives'              => 'آرشیو ' . $plural,
					'featured_image'        => 'تصویر شاخص',
					'set_featured_image'    => 'انتخاب تصویر شاخص',
					'remove_featured_image' => 'حذف تصویر شاخص',
					'use_featured_image'    => 'استفاده به‌عنوان تصویر شاخص',
				),
				'public'          => true,
				'show_ui'         => true,
				'show_in_rest'    => true,
				'rest_base'       => $type,
				'has_archive'     => $archive ? $slug : false,
				'rewrite'         => array( 'slug' => $slug, 'with_front' => false ),
				'hierarchical'    => false,
				'menu_icon'       => $icon,
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			)
		);
	}
}
add_action( 'init', 'ahrom_sanat_register_content_types' );

/** Run once after activation or an FTP update, on an administrator's visit. */
function ahrom_sanat_maybe_upgrade_content_model() {
	$version = '1';
	if ( ! current_user_can( 'manage_options' ) || $version === get_option( 'ahrom_sanat_content_model_version' ) ) {
		return;
	}
	$categories = array(
		'machining-cnc'      => 'ماشین‌کاری و CNC',
		'laser-cutting-forming' => 'برش لیزر و فرم‌دهی',
		'metallurgy-qc'      => 'متالورژی و کنترل کیفیت',
	);
	foreach ( $categories as $slug => $name ) {
		// Preserve existing terms, names and assignments; never replace client content.
		if ( get_term_by( 'slug', $slug, 'category' ) || term_exists( $name, 'category' ) ) {
			continue;
		}
		if ( is_wp_error( wp_insert_term( $name, 'category', array( 'slug' => $slug ) ) ) ) {
			return; // Retry on a subsequent admin visit; do not mark a partial upgrade complete.
		}
	}
	flush_rewrite_rules( false );
	update_option( 'ahrom_sanat_content_model_version', $version, false );
}
add_action( 'admin_init', 'ahrom_sanat_maybe_upgrade_content_model' );

function ahrom_sanat_reset_content_model_version() {
	delete_option( 'ahrom_sanat_content_model_version' );
}
add_action( 'after_switch_theme', 'ahrom_sanat_reset_content_model_version' );
