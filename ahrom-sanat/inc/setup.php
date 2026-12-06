<?php
/** Theme capabilities and content defaults. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_setup() {
	load_theme_textdomain( 'ahrom-sanat', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/fonts.css', 'assets/css/article-prose.css' ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus(
		array(
			'primary' => __( 'منوی اصلی', 'ahrom-sanat' ),
			'footer'  => __( 'دسترسی سریع فوتر', 'ahrom-sanat' ),
		)
	);

	// Uncropped images preserve the reference frames and client-provided compositions.
	add_image_size( 'ahrom-card', 800, 600, false );
	add_image_size( 'ahrom-feature', 1600, 1200, false );
	add_image_size( 'ahrom-banner', 1920, 1080, false );

	if ( ! isset( $GLOBALS['content_width'] ) ) {
		$GLOBALS['content_width'] = 1280;
	}
}
add_action( 'after_setup_theme', 'ahrom_sanat_setup' );
