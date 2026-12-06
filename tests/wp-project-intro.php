<?php
/** Project intro/gallery data and real WordPress rendering; disposable CI only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function project_intro_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function project_intro_query( $id ) { $q = new WP_Query( array( 'post_type' => 'project', 'p' => $id ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; return $q; }
function project_intro_capture( $id ) { $q = project_intro_query( $id ); $q->the_post(); ob_start(); get_template_part( 'template-parts/project/intro' ); return ob_get_clean(); }
function project_intro_export( $id, $name ) {
	project_intro_query( $id ); project_intro_assert( 'single-project.php' === basename( get_single_template() ), 'Native project template hierarchy failed.' );
	$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
	ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/project/single' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
	project_intro_assert( 1 === substr_count( $html, '<main ' ) && 1 === substr_count( $html, '<h1>' ) && false !== strpos( $html, '/assets/css/single-project.css' ) && false !== strpos( $html, '/assets/js/single-project.js' ), 'Project shell/assets/headings failed.' );
	file_put_contents( ABSPATH . 'project-intro-' . $name . '-ci.html', $html );
}
$saved = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null ); $created = array(); $keep = 0;
try {
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$make = static function ( $args = array() ) use ( &$created ) { $id = wp_insert_post( array_merge( array( 'post_type' => 'project', 'post_status' => 'publish', 'post_title' => 'ساخت قطعات دوار و بررسی کیفیت فرآیند ماشین‌کاری — نمونه آزمون' ), $args ), true ); project_intro_assert( ! is_wp_error( $id ), 'Project insert failed.' ); $created[] = $id; return $id; };
	$rich = $make( array( 'post_excerpt' => 'این پرونده و تصاویر مصنوعی فقط برای آزمون چیدمان پروژه هستند و هیچ ادعای فنی یا تجاری نهایی محسوب نمی‌شوند.' ) );
	$minimal = $make( array( 'post_title' => '', 'post_content' => '<p></p>' ) ); $plain = project_intro_capture( $minimal ); project_intro_assert( false !== strpos( $plain, 'is-intro-only' ) && false !== strpos( $plain, 'پرونده بدون عنوان' ) && false === strpos( $plain, 'right-gallery-col' ) && false === strpos( $plain, 'video-dock' ) && false === strpos( $plain, 'case-badge' ) && false === strpos( $plain, 'lead-copy' ), 'Minimal project emitted empty wrappers or fake data.' ); project_intro_export( $minimal, 'minimal' );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); project_intro_assert( ! empty( $images ), 'Synthetic media missing.' );
	$image_ids = array( $images[0]->ID );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	for ( $i = 1; function_exists( 'get_field' ) && $i < 4; $i++ ) {
		$upload = wp_upload_bits( 'project-gallery-ci-' . $i . '.png', null, file_get_contents( get_attached_file( $images[0]->ID ) ) ); project_intro_assert( empty( $upload['error'] ), 'Synthetic gallery copy failed.' );
		$image_id = wp_insert_attachment( array( 'post_title' => 'Project synthetic view ' . $i, 'post_status' => 'inherit', 'post_mime_type' => 'image/png', 'post_excerpt' => 'نمای مصنوعی شماره ' . $i . ' — فقط محیط آزمون' ), $upload['file'] );
		wp_update_attachment_metadata( $image_id, wp_generate_attachment_metadata( $image_id, $upload['file'] ) ); update_post_meta( $image_id, '_wp_attachment_image_alt', 'نمای مصنوعی ' . $i ); $image_ids[] = $image_id;
	}
	set_post_thumbnail( $rich, $images[0]->ID ); $fallback = project_intro_capture( $rich ); project_intro_assert( 1 === substr_count( $fallback, 'class="project-gallery-slide"' ) && false === strpos( $fallback, 'thumbs-strip' ) && false !== strpos( $fallback, 'fetchpriority="high"' ), 'Featured-image/single-image fallback failed.' ); project_intro_export( $rich, 'featured' );
	$wrong = $make( array( 'post_type' => 'post' ) ); project_intro_assert( array() === ahrom_sanat_project_intro_data( $wrong ), 'Wrong post type accepted.' );
	$draft = $make( array( 'post_status' => 'draft', 'post_excerpt' => 'Editorial preview' ) ); project_intro_assert( 'Editorial preview' === ahrom_sanat_project_intro_data( $draft )['summary'], 'Native draft preview data unavailable.' );
	foreach ( array( -1, 0, 'bad', array( 'ID' => $image_ids[0] ), $wrong ) as $bad ) { project_intro_assert( 0 === ahrom_sanat_project_image_id( $bad ), 'Invalid gallery item accepted.' ); }
	if ( function_exists( 'update_field' ) ) {
		foreach ( array( 'code' => 'PRJ-CI-32', 'category_label' => 'ماشین‌کاری و کنترل کیفیت — نمونه آزمون', 'material' => 'متریال آزمایشی', 'tolerance' => '±۰٫۰۵ mm — داده تست', 'duration' => '۳ روز — داده تست', 'quantity' => '0', 'qc_cert' => 'گزارش نمونه کنترل کیفیت', 'status' => 'وضعیت نمونه آزمون' ) as $key => $value ) { update_field( 'field_ahrom_project_' . $key, $value, $rich ); }
		update_field( 'field_ahrom_project_video_url', home_url( '/article-ci.webm' ), $rich ); update_field( 'field_ahrom_project_video_poster', $images[0]->ID, $rich );
		$ordered = array( $image_ids[2], $image_ids[0], $image_ids[3], $image_ids[1] );
		// With Free ACF this tests generic raw ordered-ID storage/rendering, not Pro's field UI/validation.
		update_field( 'field_ahrom_project_gallery', array_merge( $ordered, array( $ordered[0], 'bad', -1, $wrong ) ), $rich );
		$data = ahrom_sanat_project_intro_data( $rich ); project_intro_assert( $ordered === $data['gallery'] && 6 === count( $data['specs'] ) && '0' === $data['specs'][3]['value'], 'Gallery order/dedup/validation or six specs/zero failed.' );
		$html = project_intro_capture( $rich ); project_intro_assert( 4 === substr_count( $html, 'data-gallery-target=' ) && 6 === substr_count( $html, 'class="m-cell"' ) && false !== strpos( $html, '<video ' ) && false !== strpos( $html, ' poster=' ) && false !== strpos( $html, 'srcset=' ), 'Rich project native media/specs markup failed.' );
		update_field( 'field_ahrom_project_code', '<img src=x onerror=alert(1)>CODE & test', $rich ); $safe = project_intro_capture( $rich ); project_intro_assert( false === strpos( $safe, '<img src=x' ) && false !== strpos( $safe, 'CODE &amp; test' ), 'Project metadata escaping failed.' ); update_field( 'field_ahrom_project_code', 'PRJ-CI-32', $rich );
		project_intro_export( $rich, 'rich' );
		update_field( 'field_ahrom_project_video_poster', '', $rich ); $html = project_intro_capture( $rich ); project_intro_assert( false !== strpos( $html, '<video ' ) && false === strpos( $html, ' poster=' ), 'Video without poster disappeared.' ); project_intro_export( $rich, 'no-poster' );
		update_field( 'field_ahrom_project_video_url', '', $rich ); update_field( 'field_ahrom_project_video_poster', $image_ids[0], $rich ); project_intro_assert( false === strpos( project_intro_capture( $rich ), 'video-dock' ), 'Orphan poster emitted player.' ); project_intro_export( $rich, 'no-video' );
		update_field( 'field_ahrom_project_video_url', 'javascript:alert(1)', $rich ); project_intro_assert( false === strpos( project_intro_capture( $rich ), '<video ' ), 'Unsafe video URL rendered.' ); update_field( 'field_ahrom_project_video_url', home_url( '/article-ci.webm' ), $rich );
		$dead = wp_insert_attachment( array( 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) ); wp_delete_attachment( $dead, true ); update_field( 'field_ahrom_project_gallery', array( $dead ), $rich ); project_intro_assert( array( $image_ids[0] ) === ahrom_sanat_project_intro_data( $rich )['gallery'], 'Deleted gallery image did not fall back to featured image.' );
		$spec_only = $make(); update_field( 'field_ahrom_project_quantity', '0', $spec_only ); project_intro_export( $spec_only, 'specs' ); $html = project_intro_capture( $spec_only ); project_intro_assert( false !== strpos( $html, 'is-specs-only' ) && false === strpos( $html, 'project-gallery-stage' ) && false !== strpos( $html, '>0</bdi>' ), 'Specs-only frame/zero failed.' );
		$video_only = $make(); update_field( 'field_ahrom_project_video_url', home_url( '/article-ci.webm' ), $video_only ); project_intro_export( $video_only, 'video-only' );
		update_field( 'field_ahrom_project_gallery', $ordered, $rich );
		wp_update_post( array( 'ID' => $rich, 'post_password' => 'ci-project-lock', 'post_content' => '<p>SECRET-PROJECT-BODY</p>' ) ); $data = ahrom_sanat_project_intro_data( $rich ); project_intro_assert( ! $data['gallery'] && ! $data['video_url'] && ! $data['specs'] && '' === $data['summary'] && '' === $data['code'], 'Protected project data leaked.' ); project_intro_export( $rich, 'locked' );
		wp_update_post( array( 'ID' => $rich, 'post_password' => '', 'post_content' => '' ) );
		$keep = $rich; file_put_contents( ABSPATH . 'project-intro-route-ci.json', wp_json_encode( array( 'url' => add_query_arg( array( 'post_type' => 'project', 'p' => $rich ), home_url( '/' ) ), 'id' => $rich ) ) );
		echo acf_get_field_type( 'gallery' ) ? "Pro gallery storage/render contract available.\n" : "Gallery raw ordered-ID contract rendered with Free ACF; NOT TESTED: Pro Gallery UI/validation in CI.\n";
	}
	echo "Project intro: native template hierarchy/assets, ordered responsive gallery and featured fallback, six optional specs/zero, video/poster guards, escaping, invalid/deleted/wrong-type data, draft/locked/minimal/specs/video-only states passed.\n";
} finally {
	foreach ( $created as $id ) { if ( $id !== $keep ) { wp_delete_post( $id, true ); } }
	list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $saved;
}
