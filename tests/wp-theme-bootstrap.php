<?php
/** Run only via wp eval-file against the disposable CI installation. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}

function ahrom_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

foreach ( array( 'title-tag', 'post-thumbnails', 'html5', 'responsive-embeds', 'automatic-feed-links' ) as $feature ) {
	ahrom_test_assert( current_theme_supports( $feature ), 'Missing theme support: ' . $feature );
}
$menus = get_registered_nav_menus();
ahrom_test_assert( isset( $menus['primary'], $menus['footer'] ), 'Missing navigation locations.' );
$sizes = wp_get_registered_image_subsizes();
ahrom_test_assert( isset( $sizes['ahrom-card'], $sizes['ahrom-feature'], $sizes['ahrom-banner'] ), 'Missing image sizes.' );
ahrom_test_assert( false !== has_action( 'wp_enqueue_scripts', 'ahrom_sanat_enqueue_assets' ), 'Asset hook not registered.' );

$created_files = array();
$created_posts = array();
$original_front = get_option( 'show_on_front' );
$original_page = get_option( 'page_on_front' );
$original_posts = get_option( 'page_for_posts' );

try {
	// These assets exist only in the temporary installation, never in the deployed source.
	foreach ( array( 'home', 'archive-blog', 'single-blog', 'single-project', 'single-service', 'contact', 'header-footer' ) as $name ) {
		$path = get_template_directory() . '/assets/css/' . $name . '.css';
		if ( ! file_exists( $path ) ) {
			file_put_contents( $path, '/* CI fixture */' );
			$created_files[] = $path;
		}
	}
	foreach ( array( 'blog-filter', 'single-project', 'contact-page', 'navigation' ) as $name ) {
		$path = get_template_directory() . '/assets/js/' . $name . '.js';
		if ( ! file_exists( $path ) ) {
			file_put_contents( $path, '/* CI fixture */' );
			$created_files[] = $path;
		}
	}
	// Task 10 will register these in production. Here they exercise asset routing only.
	register_post_type( 'project', array( 'public' => true, 'has_archive' => true ) );
	register_post_type( 'service', array( 'public' => true ) );
	$ids = array();
	foreach ( array( 'front' => 'page', 'notes' => 'page', 'contact' => 'page', 'custom-contact' => 'page', 'plain' => 'page', 'post' => 'post', 'project' => 'project', 'service' => 'service' ) as $name => $type ) {
		$id = wp_insert_post( array( 'post_title' => $name, 'post_name' => $name, 'post_type' => $type, 'post_status' => 'publish' ), true );
		ahrom_test_assert( ! is_wp_error( $id ), 'Fixture post creation failed.' );
		$created_posts[] = $id;
		$ids[ $name ] = $id;
	}
	update_post_meta( $ids['custom-contact'], '_wp_page_template', 'page-contact.php' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['front'] );
	update_option( 'page_for_posts', $ids['notes'] );
	$cases = array(
		array( array( 'page_id' => $ids['front'] ), 'home', '' ),
		array( array( 'page_id' => $ids['notes'] ), 'archive-blog', 'blog-filter' ),
		array( array( 'page_id' => $ids['contact'] ), 'contact', 'contact-page' ),
		array( array( 'page_id' => $ids['custom-contact'] ), 'contact', 'contact-page' ),
		array( array( 'p' => $ids['post'] ), 'single-blog', '' ),
		array( array( 'p' => $ids['project'], 'post_type' => 'project' ), 'single-project', 'single-project' ),
		array( array( 'p' => $ids['service'], 'post_type' => 'service' ), 'single-service', '' ),
		array( array( 'page_id' => $ids['plain'] ), '', '' ),
		array( array( 'post_type' => 'project' ), '', '' ),
		array( array( 's' => 'test', 'post_type' => 'post' ), 'archive-blog', 'blog-filter' ),
	);
	foreach ( $cases as $case ) {
		$GLOBALS['wp_query'] = new WP_Query( $case[0] );
		$GLOBALS['wp_styles'] = new WP_Styles();
		$GLOBALS['wp_scripts'] = new WP_Scripts();
		ahrom_test_assert( $case[1] === ahrom_sanat_asset_context(), 'Wrong context: ' . wp_json_encode( $case[0] ) );
		ahrom_sanat_enqueue_assets();
		foreach ( array( 'tailwind', 'fonts', 'base', 'header-footer' ) as $name ) {
			ahrom_test_assert( wp_style_is( 'ahrom-sanat-' . $name, 'enqueued' ), 'Missing global CSS: ' . $name );
		}
		foreach ( array( 'home', 'archive-blog', 'single-blog', 'single-project', 'single-service', 'contact' ) as $name ) {
			ahrom_test_assert( ( $case[1] === $name ) === wp_style_is( 'ahrom-sanat-' . $name, 'enqueued' ), 'CSS leaked or missing: ' . $name );
		}
		foreach ( array( 'blog-filter', 'single-project', 'contact-page' ) as $name ) {
			ahrom_test_assert( ( $case[2] === $name ) === wp_script_is( 'ahrom-sanat-' . $name, 'enqueued' ), 'JS leaked or missing: ' . $name );
			if ( $case[2] === $name ) {
				ahrom_test_assert( 1 === wp_scripts()->get_data( 'ahrom-sanat-' . $name, 'group' ), 'JS must load in footer.' );
			}
		}
		$base = wp_styles()->registered['ahrom-sanat-base'];
		ahrom_test_assert( (string) filemtime( get_template_directory() . '/assets/css/base.css' ) === $base->ver, 'Missing cache version.' );
	}
	ahrom_test_assert( false === ahrom_sanat_enqueue_asset( 'missing-file', '/assets/css/not-created.css' ), 'Missing asset not skipped.' );
	ahrom_test_assert( ! wp_style_is( 'missing-file', 'enqueued' ), 'Missing file queued.' );
	echo 'Bootstrap capabilities, menus, images and 10 asset-routing cases passed.' . PHP_EOL;
} finally {
	foreach ( $created_files as $path ) {
		unlink( $path );
	}
	foreach ( $created_posts as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'show_on_front', $original_front );
	update_option( 'page_on_front', $original_page );
	update_option( 'page_for_posts', $original_posts );
}
