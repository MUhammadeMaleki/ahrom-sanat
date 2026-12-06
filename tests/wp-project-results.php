<?php
/** Comparison/results/CTA rendering on disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function project_results_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function project_results_query( $id ) { $q = new WP_Query( array( 'post_type' => 'project', 'p' => $id ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; return $q; }
function project_results_capture( $id ) { $q = project_results_query( $id ); $q->the_post(); ob_start(); get_template_part( 'template-parts/project/results' ); return ob_get_clean(); }
function project_results_export( $id, $name ) {
	project_results_query( $id ); $GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
	ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/project/single' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
	project_results_assert( 1 === substr_count( $html, '<h1>' ) && 1 === substr_count( $html, '<main ' ), 'Results shell headings failed.' );
	file_put_contents( ABSPATH . 'project-results-' . $name . '-ci.html', $html ); return $html;
}
$saved = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null ); $created = array(); $keep = array(); $statuses = array();
try {
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $page ) {
		if ( 'contact' === $page->post_name || 'page-contact.php' === get_post_meta( $page->ID, '_wp_page_template', true ) ) { $statuses[$page->ID] = $page->post_status; wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'draft' ) ); }
	}
	$make = static function ( $type = 'project' ) use ( &$created ) { $id = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'مقایسه و نتایج نمونه آزمون — محیط موقت' ), true ); project_results_assert( ! is_wp_error( $id ), 'Results insert failed.' ); $created[] = $id; return $id; };
	$id = $make(); $html = project_results_export( $id, 'empty' ); project_results_assert( '' === trim( project_results_capture( $id ) ), 'Empty results wrappers emitted.' );
	$wrong = $make( 'post' ); project_results_assert( array() === ahrom_sanat_project_results_data( $wrong ), 'Wrong post type accepted.' );
	$contact = $make( 'page' ); update_post_meta( $contact, '_wp_page_template', 'page-contact.php' );
	project_results_assert( get_permalink( $contact ) === ahrom_sanat_project_results_data( $id )['contact_url'], 'Public template contact destination failed.' );
	project_results_export( $id, function_exists( 'get_field' ) ? 'cta-only' : 'no-acf' );
	foreach ( array( array( 'post_status' => 'draft' ), array( 'post_status' => 'publish', 'post_password' => 'ci-contact' ) ) as $args ) {
		wp_update_post( array_merge( array( 'ID' => $contact ), $args ) ); project_results_assert( '' === ahrom_sanat_project_results_data( $id )['contact_url'], 'Unavailable/locked contact linked.' );
	}
	wp_update_post( array( 'ID' => $contact, 'post_status' => 'publish', 'post_password' => '' ) );
	if ( function_exists( 'update_field' ) ) {
		$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); project_results_assert( ! empty( $images ), 'Synthetic image missing.' );
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$upload = wp_upload_bits( 'project-comparison-after-ci.png', null, file_get_contents( get_attached_file( $images[0]->ID ) ) ); project_results_assert( empty( $upload['error'] ), 'Comparison fixture copy failed.' );
		$after = wp_insert_attachment( array( 'post_title' => 'Synthetic comparison after', 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ), $upload['file'] ); wp_update_attachment_metadata( $after, wp_generate_attachment_metadata( $after, $upload['file'] ) ); update_post_meta( $after, '_wp_attachment_image_alt', 'تصویر مصنوعی پس از عملیات — فقط آزمون' );
		$set = static function ( $key, $value ) use ( $id ) { update_field( 'field_ahrom_project_' . $key, $value, $id ); };
		$set( 'before_img', $images[0]->ID ); $html = project_results_export( $id, 'before' ); project_results_assert( false !== strpos( $html, 'is-single-image' ) && false === strpos( $html, 'data-project-comparison' ) && false === strpos( $html, 'class="ba-range"' ), 'Before-only fallback failed.' );
		$set( 'before_img', '' ); $set( 'after_img', $after ); project_results_export( $id, 'after' );
		$set( 'before_img', $wrong ); project_results_assert( 0 === ahrom_sanat_project_results_data( $id )['before'], 'Non-image comparison accepted.' );
		$dead = wp_insert_attachment( array( 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) ); wp_delete_attachment( $dead, true ); $set( 'before_img', $dead ); project_results_assert( 0 === ahrom_sanat_project_results_data( $id )['before'], 'Deleted comparison image accepted.' );
		$set( 'before_img', $images[0]->ID );
		$rows = array( array( 'value' => '', 'label' => 'ردیف ناقص' ), array( 'value' => '0', 'label' => 'مقدار صفر — آزمون' ), array( 'value' => '<b>±۰٫۰۵ mm</b>', 'label' => 'تلرانس نمونه آزمون' ), array( 'value' => '-۳۵٪', 'label' => 'شاخص نمونه آزمون، نه دستاورد واقعی' ), array( 'value' => '999', 'label' => 'بیش از سه ردیف' ) );
		// Free ACF only exercises generic array storage and the formatted-row rendering contract.
		$set( 'outcomes', $rows ); $data = ahrom_sanat_project_results_data( $id ); project_results_assert( 3 === count( $data['outcomes'] ) && '0' === $data['outcomes'][0]['value'] && '±۰٫۰۵ mm' === $data['outcomes'][1]['value'], 'Outcome zero/filter/order/cap/plain-text failed.' );
		$html = project_results_export( $id, 'rich' ); project_results_assert( 2 === substr_count( $html, 'class="ba-figure ' ) && 3 === substr_count( $html, 'class="outcome-box"' ) && false !== strpos( $html, 'type="range"' ) && false !== strpos( $html, 'srcset=' ) && false !== strpos( $html, esc_url( get_permalink( $contact ) ) ), 'Rich comparison/results/CTA markup failed.' );
		$set( 'outcomes', array( array( 'value' => '0', 'label' => 'تنها شاخص نمونه' ) ) ); project_results_export( $id, 'one' ); project_results_assert( 1 === count( ahrom_sanat_project_results_data( $id )['outcomes'] ), 'One outcome should not invent other results.' );
		if ( ! acf_get_field_type( 'repeater' ) ) { $set( 'outcomes', '3' ); project_results_assert( array() === ahrom_sanat_project_results_data( $id )['outcomes'], 'Raw repeater count accepted as rows.' ); }
		$set( 'outcomes', $rows ); wp_update_post( array( 'ID' => $contact, 'post_status' => 'draft' ) ); project_results_export( $id, 'no-contact' ); project_results_assert( false === strpos( project_results_capture( $id ), 'project-cta-banner' ), 'CTA links to unpublished contact.' ); wp_update_post( array( 'ID' => $contact, 'post_status' => 'publish' ) );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); project_results_assert( 2 === count( array_filter( array( ahrom_sanat_project_results_data( $id )['before'], ahrom_sanat_project_results_data( $id )['after'] ) ) ), 'Native preview results missing.' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_password' => 'ci-project' ) ); $html = project_results_export( $id, 'locked' ); project_results_assert( array() === ahrom_sanat_project_results_data( $id ) && false === strpos( $html, 'project-compare-band' ) && false === strpos( $html, 'project-results-end' ), 'Protected results leaked.' );
		// Keep only the route fixture, not a contact page that changes later tests' empty-state assumptions.
		wp_update_post( array( 'ID' => $id, 'post_password' => '' ) ); $keep = array( $id ); file_put_contents( ABSPATH . 'project-results-route-ci.json', wp_json_encode( array( 'url' => add_query_arg( array( 'post_type' => 'project', 'p' => $id ), home_url( '/' ) ) ) ) );
		echo acf_get_field_type( 'repeater' ) ? "Pro formatted Repeater rows rendered.\n" : "Formatted outcome array rendering checked with Free ACF; NOT TESTED: Pro Repeater UI/validation/persistence in this CI.\n";
	}
	echo "Project results: optional validated image pair/single/empty/deleted guards, formatted outcome rows/zero/three-cap, public contact fallback, draft/locked/no-ACF states passed.\n";
} finally {
	foreach ( $created as $id ) { if ( ! in_array( $id, $keep, true ) ) { wp_delete_post( $id, true ); } }
	foreach ( $statuses as $id => $status ) { wp_update_post( array( 'ID' => $id, 'post_status' => $status ) ); }
	list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $saved;
}
