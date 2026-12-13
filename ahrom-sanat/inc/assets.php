<?php
/** Local, page-specific asset loading. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

/** Enqueue a local file only when it is present (future sections may not exist yet). */
function ahrom_sanat_enqueue_asset( $handle, $relative_path, $dependencies = array() ) {
	$path = get_theme_file_path( $relative_path );
	if ( ! is_file( $path ) || ! is_readable( $path ) ) {
		return false;
	}
	$version = (string) filemtime( $path );
	$url     = get_theme_file_uri( $relative_path );
	if ( 'css' === pathinfo( $relative_path, PATHINFO_EXTENSION ) ) {
		wp_enqueue_style( $handle, $url, $dependencies, $version );
	} else {
		// Footer loading also works with the declared WordPress 6.0 minimum.
		wp_enqueue_script( $handle, $url, $dependencies, $version, true );
	}
	return true;
}

function ahrom_sanat_asset_context() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_page_template( 'page-contact.php' ) || is_page( 'contact' ) ) {
		return 'contact';
	}
	if ( is_singular( 'project' ) ) {
		return 'single-project';
	}
	if ( is_singular( 'service' ) ) {
		return 'single-service';
	}
	if ( is_singular( 'post' ) ) {
		return 'single-blog';
	}
	if ( is_home() || is_category() || is_tag() || is_date() || is_author() || ( is_search() && 'post' === get_query_var( 'post_type' ) ) ) {
		return 'archive-blog';
	}
	return '';
}

function ahrom_sanat_enqueue_assets() {
	ahrom_sanat_enqueue_asset( 'ahrom-sanat-tailwind', '/assets/css/tailwind.css' );
	ahrom_sanat_enqueue_asset( 'ahrom-sanat-fonts', '/assets/css/fonts.css', array( 'ahrom-sanat-tailwind' ) );
	ahrom_sanat_enqueue_asset( 'ahrom-sanat-base', '/assets/css/base.css', array( 'ahrom-sanat-fonts' ) );
	ahrom_sanat_enqueue_asset( 'ahrom-sanat-components', '/assets/css/components.css', array( 'ahrom-sanat-base' ) );
	ahrom_sanat_enqueue_asset( 'ahrom-sanat-header-footer', '/assets/css/header-footer.css', array( 'ahrom-sanat-components' ) );
	ahrom_sanat_enqueue_asset( 'ahrom-sanat-navigation', '/assets/js/navigation.js' );

	$context = ahrom_sanat_asset_context();
	if ( in_array( $context, array( 'archive-blog', 'single-blog' ), true ) ) {
		ahrom_sanat_enqueue_asset( 'ahrom-sanat-article-cards', '/assets/css/article-cards.css', array( 'ahrom-sanat-components' ) );
	}
	if ( in_array( $context, array( 'single-blog', 'single-service' ), true ) ) {
		ahrom_sanat_enqueue_asset( 'ahrom-sanat-article-prose', '/assets/css/article-prose.css', array( 'ahrom-sanat-components' ) );
	}
	if ( $context ) {
		ahrom_sanat_enqueue_asset( 'ahrom-sanat-' . $context, '/assets/css/' . $context . '.css', array( 'ahrom-sanat-components' ) );
	}
	$scripts = array(
		'archive-blog'   => 'blog-filter',
		'single-project' => 'single-project',
		'contact'        => 'contact-page',
	);
	if ( isset( $scripts[ $context ] ) ) {
		$name = $scripts[ $context ];
		ahrom_sanat_enqueue_asset( 'ahrom-sanat-' . $name, '/assets/js/' . $name . '.js' );
	}
}
add_action( 'wp_enqueue_scripts', 'ahrom_sanat_enqueue_assets' );

/** Discover the single shared font early, without a third-party font request. */
function ahrom_sanat_preload_font() {
	$font = '/assets/fonts/vazirmatn/Vazirmatn-Variable.woff2';
	if ( is_readable( get_theme_file_path( $font ) ) ) {
		echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( $font ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}
add_action( 'wp_head', 'ahrom_sanat_preload_font', 1 );

/** Initialize the small critical header before painting the rest of the page.
 * Keeping its native HTML visible when JS is disabled preserves the no-JS menu.
 * The queued external copy remains a fallback if the trusted local file cannot be read.
 */
function ahrom_sanat_print_navigation() {
	$file = get_theme_file_path( '/assets/js/navigation.js' );
	if ( ! is_readable( $file ) ) { return; }
	$script = file_get_contents( $file );
	if ( false === $script ) { return; }
	wp_print_inline_script_tag( $script, array( 'id' => 'ahrom-sanat-navigation-inline' ) );
	wp_dequeue_script( 'ahrom-sanat-navigation' );
}
