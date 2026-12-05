<?php
/** Production CPTs, REST permissions, taxonomy defaults and rewrite lifecycle. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_content_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
foreach ( array( 'project' => 'projects', 'service' => 'services' ) as $type => $slug ) {
	$object = get_post_type_object( $type );
	ahrom_content_assert( $object && $object->public && $object->show_ui && $object->show_in_rest, 'CPT visibility/REST missing: ' . $type );
	ahrom_content_assert( $slug === $object->rewrite['slug'] && ! $object->rewrite['with_front'] && $type === $object->rest_base, 'Unexpected CPT URLs: ' . $type );
	foreach ( array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ) as $feature ) {
		ahrom_content_assert( post_type_supports( $type, $feature ), 'Missing editor support: ' . $feature );
	}
	ahrom_content_assert( ! is_object_in_taxonomy( $type, 'category' ), 'Blog categories should not leak into CPTs.' );
}
ahrom_content_assert( 'projects' === get_post_type_object( 'project' )->has_archive && false === get_post_type_object( 'service' )->has_archive, 'Unexpected archives.' );
ahrom_content_assert( is_object_in_taxonomy( 'post', 'category' ), 'Standard blog taxonomy missing.' );
$previous_user = get_current_user_id();
$previous_structure = get_option( 'permalink_structure' );
$previous_version = get_option( 'ahrom_sanat_content_model_version', false );
$created = array();
$new_terms = array();
$term_ids_before = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'ids' ) );
try {
	delete_option( 'ahrom_sanat_content_model_version' );
	wp_set_current_user( 0 );
	ahrom_sanat_maybe_upgrade_content_model();
	ahrom_content_assert( false === get_option( 'ahrom_sanat_content_model_version', false ), 'Anonymous visitor ran the upgrade.' );
	$admin = get_user_by( 'login', 'runner_admin' );
	wp_set_current_user( $admin->ID );
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	// Simulate the next request: CPT permastructs were initially registered with plain permalinks.
	ahrom_sanat_register_content_types();
	$flush_count = 0;
	$counter = static function () use ( &$flush_count ) { ++$flush_count; };
	add_action( 'generate_rewrite_rules', $counter );
	ahrom_sanat_maybe_upgrade_content_model();
	ahrom_content_assert( '1' === get_option( 'ahrom_sanat_content_model_version' ), 'Content upgrade did not finish.' );
	$count = wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
	ahrom_sanat_maybe_upgrade_content_model();
	ahrom_content_assert( 1 === $flush_count && $count === wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) ), 'Repeated upgrade flushed or duplicated categories.' );
	remove_action( 'generate_rewrite_rules', $counter );
	foreach ( array( 'machining-cnc', 'laser-cutting-forming', 'metallurgy-qc' ) as $slug ) {
		ahrom_content_assert( (bool) get_term_by( 'slug', $slug, 'category' ), 'Default blog category missing.' );
	}
	$term = get_term_by( 'slug', 'machining-cnc', 'category' );
	wp_update_term( $term->term_id, 'category', array( 'name' => 'Existing client category' ) );
	delete_option( 'ahrom_sanat_content_model_version' );
	ahrom_sanat_maybe_upgrade_content_model();
	ahrom_content_assert( 'Existing client category' === get_term( $term->term_id )->name, 'Upgrade overwrote existing category.' );
	foreach ( array( 'project' => 'projects', 'service' => 'services' ) as $type => $slug ) {
		wp_set_current_user( 0 );
		$request = new WP_REST_Request( 'POST', '/wp/v2/' . $type );
		$request->set_param( 'title', 'Unauthorized fixture' );
		ahrom_content_assert( 401 === rest_do_request( $request )->get_status(), 'Anonymous REST creation accepted.' );
		wp_set_current_user( $admin->ID );
		$request->set_body_params( array( 'title' => 'CI ' . $type, 'slug' => 'ci-' . $type, 'status' => 'publish', 'content' => 'CI content', 'excerpt' => 'CI excerpt' ) );
		$response = rest_do_request( $request );
		$data = $response->get_data();
		ahrom_content_assert( 201 === $response->get_status(), 'REST create failed: ' . $type );
		$id = $data['id'];
		$created[] = $id;
		ahrom_content_assert( home_url( '/' . $slug . '/ci-' . $type . '/' ) === get_permalink( $id ), 'Unexpected single permalink.' );
		ahrom_content_assert( $id === url_to_postid( get_permalink( $id ) ), 'Single rewrite did not resolve.' );
		ahrom_content_assert( 'single-' . $type . '.php' === basename( get_single_template_for_test( $id, $type ) ), 'Single template not resolved.' );
		$update = new WP_REST_Request( 'POST', '/wp/v2/' . $type . '/' . $id );
		$update->set_param( 'title', 'Updated CI title' );
		ahrom_content_assert( 200 === rest_do_request( $update )->get_status(), 'REST update failed.' );
		wp_set_current_user( 0 );
		$read = rest_do_request( '/wp/v2/' . $type . '/' . $id );
		ahrom_content_assert( 200 === $read->get_status() && 'Updated CI title' === $read->get_data()['title']['rendered'], 'Public REST read failed.' );
	}
	echo 'Production CPTs, standard categories, one-time rewrite upgrade, REST permissions/create/update/read and single routes passed.' . PHP_EOL;
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
	$new_terms = array_diff( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'ids' ) ), $term_ids_before );
	foreach ( $new_terms as $id ) {
		wp_delete_term( $id, 'category' );
	}
	$wp_rewrite->set_permalink_structure( $previous_structure );
	flush_rewrite_rules( false );
	if ( false === $previous_version ) {
		delete_option( 'ahrom_sanat_content_model_version' );
	} else {
		update_option( 'ahrom_sanat_content_model_version', $previous_version );
	}
	wp_set_current_user( $previous_user );
}

function get_single_template_for_test( $id, $type ) {
	$previous_query = $GLOBALS['wp_query'];
	$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $id, 'post_type' => $type ) );
	$template = get_single_template();
	$GLOBALS['wp_query'] = $previous_query;
	return $template;
}
