<?php
/** Selected projects and card rendering, disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function ahrom_featured_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function ahrom_featured_capture( $data ) { ob_start(); get_template_part( 'template-parts/sections/home-projects', null, array( 'data' => $data ) ); return ob_get_clean(); }
ahrom_featured_assert( '' === ahrom_featured_capture( array( 'title' => 'No cards' ) ) && array() === ahrom_sanat_selected_projects( 'bad' ), 'Empty projects section or invalid selection rendered.' );
$created = array(); $old_front = get_option( 'page_on_front' ); $old_mode = get_option( 'show_on_front' ); $old_query = $GLOBALS['wp_query']; $old_post = $GLOBALS['post'] ?? null;
try {
	foreach ( array( 'one', 'two', 'three', 'four' ) as $label ) { $id = wp_insert_post( array( 'post_type' => 'project', 'post_status' => 'publish', 'post_title' => 'پروژه آزمایشی ' . $label ) ); $created[] = $id; $ids[] = $id; }
	$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Featured CI' ) ); $created[] = $page;
	$draft = wp_insert_post( array( 'post_type' => 'project', 'post_status' => 'draft', 'post_title' => 'Draft CI' ) ); $created[] = $draft;
	$private = wp_insert_post( array( 'post_type' => 'project', 'post_status' => 'private', 'post_title' => 'Private CI' ) ); $created[] = $private;
	$protected = wp_insert_post( array( 'post_type' => 'project', 'post_status' => 'publish', 'post_password' => 'ci-only', 'post_title' => 'Protected CI' ) ); $created[] = $protected;
	$blank = wp_insert_post( array( 'post_type' => 'project', 'post_status' => 'publish', 'post_title' => ' ', 'post_content' => 'native' ) ); $created[] = $blank;
	$selection = array( $draft, $private, $protected, $blank, $page, 99999999, array(), 1.5, $ids[2], (string) $ids[0], $ids[2], $ids[3], $ids[1] );
	ahrom_featured_assert( array( $ids[2], $ids[0], $ids[3] ) === ahrom_sanat_selected_projects( $selection ), 'Public filtering, deduplication, order or three-project limit failed.' );
	$native = ahrom_featured_capture( array( 'selected' => array( $ids[0] ) ) );
	ahrom_featured_assert( 1 === substr_count( $native, 'class="project-card"' ) && false === strpos( $native, 'prj-media' ) && false === strpos( $native, 'prj-meta-mini' ) && false !== strpos( $native, esc_url( get_permalink( $ids[0] ) ) ), 'Native/no-media minimal card failed.' );
	if ( ! function_exists( 'get_field' ) ) { echo "Featured projects without ACF, public filters, order, deduplication, cap, native card and empty states passed.\n"; return; }
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); ahrom_featured_assert( ! empty( $images ), 'Synthetic image missing.' );
	foreach ( array_slice( $ids, 0, 3 ) as $index => $id ) {
		set_post_thumbnail( $id, $images[0]->ID );
		foreach ( array( 'code' => 'PRJ-CI-0' . ( $index + 1 ), 'category_label' => 'تراشکاری و ماشین‌کاری CNC', 'material' => 'فولاد نمونه CI' ) as $name => $value ) { update_field( 'field_ahrom_project_' . $name, $value, $id ); }
	}
	update_field( 'field_ahrom_project_tolerance', '±0.008 mm', $ids[0] );
	update_field( 'field_ahrom_project_quantity', '۲۴۰ مجموعه', $ids[1] );
	update_field( 'field_ahrom_project_card_metric_label', 'سختی سطح', $ids[2] ); update_field( 'field_ahrom_project_card_metric_value', '58–60 HRC', $ids[2] );
	ahrom_featured_assert( 'تلرانس ثبت‌شده' === ahrom_sanat_project_card_data( $ids[0] )['meta'][1]['label'] && 'تیراژ تحویلی' === ahrom_sanat_project_card_data( $ids[1] )['meta'][1]['label'] && 'سختی سطح' === ahrom_sanat_project_card_data( $ids[2] )['meta'][1]['label'], 'Metric fallbacks or custom pair failed.' );
	update_field( 'field_ahrom_project_card_metric_label', 'عدد معتبر', $ids[3] ); update_field( 'field_ahrom_project_card_metric_value', '0', $ids[3] );
	ahrom_featured_assert( '0' === ahrom_sanat_project_card_data( $ids[3] )['meta'][0]['value'], 'Zero metric lost.' );
	update_field( 'field_ahrom_project_code', '<b>CI</b>', $ids[3] );
	$escaped = ahrom_featured_capture( array( 'selected' => array( $ids[3] ) ) );
	ahrom_featured_assert( false === strpos( $escaped, '<b>' ) && false !== strpos( $escaped, 'prj-code-fallback' ), 'Code escaping or missing-image code fallback failed.' );
	$deleted = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ) ); wp_delete_attachment( $deleted, true ); update_post_meta( $ids[3], '_thumbnail_id', $deleted );
	ahrom_featured_assert( false === strpos( ahrom_featured_capture( array( 'selected' => array( $ids[3] ) ) ), 'prj-media' ), 'Deleted thumbnail created empty frame.' );
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $page );
	$data = array( 'title' => 'نمونه پروژه‌های ساخت و تحویل‌شده', 'kicker' => 'پرونده‌های منتخب اجرایی', 'selected' => array( $ids[2], $ids[0], $ids[1] ) );
	update_field( 'field_ahrom_home_projects', $data, $page ); $loaded = ahrom_sanat_home_group( 'home_projects', $page );
	ahrom_featured_assert( $data['selected'] === array_map( 'intval', $loaded['selected'] ) && $data['kicker'] === $loaded['kicker'], 'Homepage relationship order/kicker did not round-trip.' );
	$render = ahrom_featured_capture( $loaded );
	ahrom_featured_assert( 3 === substr_count( $render, 'class="project-card"' ) && 3 === substr_count( $render, 'class="prj-link-bar"' ) && false === strpos( $render, esc_url( get_post_type_archive_link( 'project' ) ) . '"' ), 'Card count, links or archive link failed.' );
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $page ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $front = ob_get_clean();
	ahrom_featured_assert( 1 === substr_count( $front, 'id="projects"' ) && 1 === substr_count( $front, '<h1 ' ), 'Actual homepage projects wiring failed.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$export = static function ( $filename, $data ) {
		$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
		ob_start(); load_template( get_template_directory() . '/header.php', false ); echo '<main id="main-content" tabindex="-1">'; get_template_part( 'template-parts/sections/home-projects', null, array( 'data' => $data ) ); echo '</main>'; load_template( get_template_directory() . '/footer.php', false ); file_put_contents( ABSPATH . $filename, ob_get_clean() );
	};
	$export( 'projects-ci.html', $loaded ); $export( 'projects-empty-ci.html', array( 'selected' => array( $draft, $protected ) ) ); $export( 'projects-minimal-ci.html', array( 'selected' => array( $ids[3] ) ) );
	wp_update_post( array( 'ID' => $ids[0], 'post_status' => 'draft' ) );
	ahrom_featured_assert( 2 === count( ahrom_sanat_selected_projects( $data['selected'] ) ), 'Changed publication status remained selected.' );
	wp_update_post( array( 'ID' => $page, 'post_password' => 'ci-only' ) );
	ahrom_featured_assert( array() === ahrom_sanat_home_group( 'home_projects', $page ), 'Protected homepage leaked selection.' );
	echo "Featured projects: ACF order/kicker/custom metrics, filtered selection, image guards, metadata, actual homepage and empty states passed; fixtures exported.\n";
} finally {
	foreach ( $created as $id ) { if ( $id ) { wp_delete_post( $id, true ); } }
	update_option( 'page_on_front', $old_front ); update_option( 'show_on_front', $old_mode ); $GLOBALS['wp_query'] = $old_query; $GLOBALS['post'] = $old_post;
}
