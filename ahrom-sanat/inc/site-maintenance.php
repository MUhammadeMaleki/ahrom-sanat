<?php
/** Administrator-only, explicit permalink setup; never changes the site's domain. */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_canonicalize_stored_url( $value ) {
	if ( is_array( $value ) ) { return array_map( 'ahrom_sanat_canonicalize_stored_url', $value ); }
	if ( ! is_string( $value ) || ! preg_match( '~^https?://~i', $value ) || wp_parse_url( $value, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { return $value; }
	$query = array();
	parse_str( (string) wp_parse_url( $value, PHP_URL_QUERY ), $query );
	$id = absint( $query['page_id'] ?? $query['p'] ?? 0 );
	if ( ! $id && isset( $query['service'] ) && is_string( $query['service'] ) ) {
		$post = get_page_by_path( $query['service'], OBJECT, 'service' );
		$id = $post ? $post->ID : 0;
	}
	if ( ! $id || array_diff( array_keys( $query ), array( 'page_id', 'p', 'service' ) ) || 'publish' !== get_post_status( $id ) ) { return $value; }
	$url = get_permalink( $id );
	$fragment = wp_parse_url( $value, PHP_URL_FRAGMENT );
	return $url ? $url . ( $fragment ? '#' . $fragment : '' ) : $value;
}

function ahrom_sanat_site_setup( $request ) {
	if ( 'POST' === $request->get_method() ) {
		if ( true !== $request->get_param( 'apply' ) && true !== $request->get_param( 'rollback' ) ) { return new WP_Error( 'explicit_action_required', 'Specify apply or rollback.', array( 'status' => 400 ) ); }
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		global $wp_rewrite;
		if ( true === $request->get_param( 'rollback' ) ) {
			$before = get_option( 'ahrom_sanat_permalink_setup_before' );
			if ( ! is_array( $before ) ) { return new WP_Error( 'no_backup', 'No previous configuration.', array( 'status' => 409 ) ); }
			$wp_rewrite->set_permalink_structure( $before['structure'] );
			foreach ( get_option( 'ahrom_sanat_permalink_meta_before', array() ) as $meta ) { update_post_meta( $meta['id'], $meta['key'], $meta['value'] ); }
			flush_rewrite_rules( true );
		} else {
			$icon = ahrom_sanat_seed_import_image( '/assets/images/site-icon.png', 'نشان اهرم صنعت', 'نشان اهرم صنعت', 'ahrom-site-icon-v1' );
			if ( ! $icon ) { return new WP_Error( 'missing_icon', 'Site icon import failed.', array( 'status' => 500 ) ); }
			add_option( 'ahrom_sanat_permalink_setup_before', array( 'structure' => get_option( 'permalink_structure' ), 'site_icon' => get_option( 'site_icon' ) ), '', false );
			$htaccess = get_home_path() . '.htaccess';
			if ( is_readable( $htaccess ) ) { add_option( 'ahrom_sanat_htaccess_before_pretty_links', file_get_contents( $htaccess ), '', false ); }
			update_option( 'site_icon', $icon );
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
			flush_rewrite_rules( true );
			$backup = get_option( 'ahrom_sanat_permalink_meta_before', array() );
			$updates = array();
			$posts = get_posts( array( 'post_type' => array( 'page', 'post', 'service', 'project', 'nav_menu_item' ), 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1, 'fields' => 'ids' ) );
			foreach ( $posts as $id ) {
				foreach ( get_post_meta( $id ) as $key => $unused ) {
					if ( '_menu_item_url' !== $key && ! preg_match( '/^(home_|service_|contact_)/', $key ) ) { continue; }
					$value = get_post_meta( $id, $key, true );
					$new = ahrom_sanat_canonicalize_stored_url( $value );
					if ( $new !== $value ) {
						$backup[] = array( 'id' => $id, 'key' => $key, 'value' => $value );
						$updates[] = array( 'id' => $id, 'key' => $key, 'value' => $new );
					}
				}
			}
			update_option( 'ahrom_sanat_permalink_meta_before', $backup, false );
			foreach ( $updates as $update ) { update_post_meta( $update['id'], $update['key'], $update['value'] ); }
		}
	}
	$pages = get_posts( array( 'post_type' => array( 'page', 'service', 'project', 'post' ), 'post_status' => 'publish', 'numberposts' => -1 ) );
	return array( 'structure' => get_option( 'permalink_structure' ), 'domain' => home_url(), 'site_icon' => get_site_icon_url(), 'urls' => array_map( static function( $post ) { return array( 'id' => $post->ID, 'type' => $post->post_type, 'slug' => $post->post_name, 'url' => get_permalink( $post ) ); }, $pages ) );
}

add_action( 'rest_api_init', static function() {
	register_rest_route( 'ahrom-sanat/v1', '/site-setup', array(
		'methods' => array( 'GET', 'POST' ),
		'permission_callback' => static function() { return current_user_can( 'manage_options' ); },
		'callback' => 'ahrom_sanat_site_setup',
	) );
} );
