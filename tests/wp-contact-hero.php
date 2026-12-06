<?php
/** Contact hero/dock fixtures on disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function contact_hero_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function contact_hero_query( $id ) { $q = new WP_Query( array( 'page_id' => $id ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; $GLOBALS['post'] = get_post( $id ); setup_postdata( $GLOBALS['post'] ); return $q; }
function contact_hero_export( $id, $name ) {
	contact_hero_query( $id ); contact_hero_assert( 'page-contact.php' === basename( get_page_template() ), 'Native contact template hierarchy failed: ' . basename( get_page_template() ) );
	$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
	ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/contact/page' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
	contact_hero_assert( 1 === substr_count( $html, '<h1' ) && 1 === substr_count( $html, '<main ' ) && false !== strpos( $html, '/assets/css/contact.css' ), 'Contact shell/headings/assets failed.' );
	file_put_contents( ABSPATH . 'contact-hero-' . $name . '-ci.html', $html ); return $html;
}
$saved = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null ); $created = array(); $keep = 0;
$options = array(); foreach ( array( 'site_phone', 'site_mobile', 'site_hours', 'site_address' ) as $key ) { $options[$key] = get_option( 'options_' . $key, null ); }
try {
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$make = static function ( $slug, $template = true, $type = 'page' ) use ( &$created ) { $id = wp_insert_post( array( 'post_type' => $type, 'post_name' => $slug, 'post_title' => 'تماس نمونه آزمون', 'post_status' => 'publish' ), true ); contact_hero_assert( ! is_wp_error( $id ), 'Contact insert failed.' ); $created[] = $id; if ( $template ) { update_post_meta( $id, '_wp_page_template', 'page-contact.php' ); } return $id; };
	$id = $make( 'contact-hero-ci' ); $slug = $make( 'contact', false );
	contact_hero_assert( ! empty( ahrom_sanat_contact_hero_data( $slug ) ), 'Slug contact route unavailable.' );
	foreach ( array( $make( 'plain-contact-ci', false ), $make( 'wrong-contact-ci', true, 'post' ) ) as $wrong ) { contact_hero_assert( array() === ahrom_sanat_contact_hero_data( $wrong ), 'Contact group leaked to unrelated type/template.' ); }
	foreach ( array( 'site_phone' => '+۹۸ (۲۱) ۶۶۱۴۰۹۲۷', 'site_mobile' => '۰۹۱۲۲۲۶۲۱۸۷', 'site_hours' => 'ساعات نمونه آزمون؛ نه برنامه تأییدشده مجموعه', 'site_address' => 'نشانی دفتر مرکزی — فقط داده آزمون' ) as $key => $value ) { update_option( 'options_' . $key, $value ); }
	$data = ahrom_sanat_contact_hero_data( $id ); contact_hero_assert( 4 === count( $data['dock'] ) && 'tel:+982166140927' === $data['dock'][0]['url'] && ! $data['image'] && ! $data['collage'], 'Shared settings/phone normalization/empty images failed.' );
	$html = contact_hero_export( $id, function_exists( 'get_field' ) ? 'empty' : 'no-acf' ); contact_hero_assert( false !== strpos( $html, 'is-text-only' ) && false === strpos( $html, 'class="hero-banner-img"' ) && false === strpos( $html, 'hero-mini-collage' ), 'Empty media emitted frames.' );
	if ( function_exists( 'update_field' ) ) {
		$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); contact_hero_assert( ! empty( $images ), 'Synthetic media missing.' ); $image = $images[0]->ID;
		$hero = array( 'eyebrow' => 'DIRECT CONNECTION // CI ONLY', 'title' => 'ارتباط مستقیم با', 'highlight' => 'مجموعه نمونه آزمون', 'description' => 'این متن و تصاویر مصنوعی فقط برای آزمون رابط تماس هستند و ادعای واقعی درباره مجموعه نیستند.', 'image' => $image, 'collage_1' => array( 'image' => $image, 'caption' => 'نمای اول — فقط آزمون' ), 'collage_2' => array( 'image' => $image, 'caption' => 'نمای دوم — فقط آزمون' ) );
		$set = static function ( $value ) use ( $id ) { update_field( 'field_ahrom_contact_hero', $value, $id ); };
		$set( $hero ); $data = ahrom_sanat_contact_hero_data( $id ); contact_hero_assert( 2 === count( $data['collage'] ) && $image === $data['image'] && 'ارتباط مستقیم با' === $data['title'], 'ACF hero/collage mapping failed.' );
		$html = contact_hero_export( $id, 'rich' ); contact_hero_assert( 2 === substr_count( $html, 'class="collage-tile"' ) && false !== strpos( $html, 'srcset=' ) && false !== strpos( $html, 'fetchpriority="high"' ) && false !== strpos( $html, 'aria-hidden="true"' ), 'Responsive hero/collage markup failed.' );
		// ACF Group updates preserve omitted children; clearing an image must be explicit.
		$partial = $hero; $partial['image'] = ''; $partial['collage_2'] = array( 'image' => 0, 'caption' => 'ORPHAN-CAPTION-MUST-NOT-RENDER' ); $set( $partial ); $html = contact_hero_export( $id, 'one-image' ); contact_hero_assert( false !== strpos( $html, 'is-single-image' ) && false === strpos( $html, 'ORPHAN-CAPTION' ), 'Single image/orphan caption failed.' );
		$partial['collage_1'] = array( 'image' => 0, 'caption' => '' ); $set( $partial ); contact_hero_export( $id, 'text-only' );
		$bad = $hero; $bad['eyebrow'] = '<img src=x onerror=alert(1)>SAFE & TEXT'; $bad['description'] = '<script>alert(1)</script><b>شرح امن</b>'; $bad['collage_1']['caption'] = '<b>کپشن امن</b>'; $set( $bad ); $html = contact_hero_export( $id, 'escaped' ); contact_hero_assert( false === strpos( $html, '<img src=x' ) && false !== strpos( $html, 'SAFE &amp; TEXT' ) && false === strpos( $html, '<script>alert(1)' ), 'Hero metadata escaping failed.' );
		$dead = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ) ); wp_delete_attachment( $dead, true ); foreach ( array( $dead, $id, -1, 'bad', array( 'ID' => $image ) ) as $invalid ) { contact_hero_assert( 0 === ahrom_sanat_contact_image_id( $invalid ), 'Invalid contact image accepted.' ); }
		$partial = $hero; $partial['image'] = $dead; $partial['collage_1']['image'] = $dead; $partial['collage_2']['image'] = $dead; $set( $partial ); $html = contact_hero_export( $id, 'deleted' ); contact_hero_assert( false !== strpos( $html, 'is-text-only' ), 'Deleted media emitted frames.' );
		$partial = $hero; $partial['title'] = ''; $set( $partial ); contact_hero_assert( '' === ahrom_sanat_contact_hero_data( $id )['title'] && $hero['highlight'] === ahrom_sanat_contact_hero_data( $id )['highlight'], 'Highlight-only title should not repeat fallback.' );
		$set( $hero ); update_option( 'options_site_hours', '' ); $html = contact_hero_export( $id, 'no-hours' ); contact_hero_assert( 3 === count( ahrom_sanat_contact_hero_data( $id )['dock'] ) && false === strpos( $html, 'dock-hours' ), 'Missing hours invented a schedule/cell.' ); update_option( 'options_site_hours', 'ساعات نمونه آزمون؛ نه برنامه تأییدشده مجموعه' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); contact_hero_assert( 2 === count( ahrom_sanat_contact_hero_data( $id )['collage'] ), 'Authorized draft data unavailable.' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_password' => 'ci-contact', 'post_content' => '<p>SECRET-CONTACT-BODY</p>' ) ); $html = contact_hero_export( $id, 'locked' ); contact_hero_assert( false === strpos( $html, 'hero-mini-collage' ) && false === strpos( $html, 'floating-contact-dock' ) && false === strpos( $html, 'SECRET-CONTACT-BODY' ) && false !== strpos( $html, 'post-password-form' ), 'Protected contact leaked.' );
		wp_update_post( array( 'ID' => $id, 'post_password' => '', 'post_content' => '<p>NATIVE-CONTACT-EDITOR</p>' ) ); contact_hero_export( $id, 'native' );
		// Keep the route fixture as draft so later tests' missing-contact guards stay isolated.
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); $keep = $id; file_put_contents( ABSPATH . 'contact-hero-route-ci.json', wp_json_encode( array( 'id' => $id ) ) );
	}
	echo "Contact hero: native slug/assigned templates, shared settings and normalized phone links, optional/ordered/captioned responsive images, escaping/invalid/deleted media, missing hours, draft/locked/native/no-ACF states passed.\n";
} finally {
	foreach ( $created as $id ) { if ( $id !== $keep ) { wp_delete_post( $id, true ); } }
	foreach ( $options as $key => $value ) { if ( null === $value ) { delete_option( 'options_' . $key ); } else { update_option( 'options_' . $key, $value ); } }
	list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $saved;
}
