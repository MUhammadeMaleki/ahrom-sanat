<?php
/** Header integration and browser fixtures; NEVER run on the production site. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_header_assert( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function ahrom_header_capture() {
	ob_start();
	get_template_part( 'template-parts/global/site-header' );
	return ob_get_clean();
}
function ahrom_header_fixture( $name ) {
	$GLOBALS['wp_styles'] = new WP_Styles();
	$GLOBALS['wp_scripts'] = new WP_Scripts();
	// WP-CLI is not a normal front-end request; enqueue explicitly for the exported HTML.
	ahrom_sanat_enqueue_assets();
	ob_start();
	load_template( get_template_directory() . '/header.php', false );
	echo '<main id="main-content" tabindex="-1" style="min-height:1800px;padding:60px 32px"><h1>محیط تست هدر</h1><p>محتوای نمونه فقط برای بررسی فاصله‌ها و رفتار پیمایش.</p><section id="services" style="margin-top:400px">خدمات</section></main>';
	load_template( get_template_directory() . '/footer.php', false );
	$html = ob_get_clean();
	$inline = strpos( $html, 'id="ahrom-sanat-navigation-inline"' );
	ahrom_header_assert( false !== $inline && $inline < strpos( $html, '<main ' ) && 1 === substr_count( $html, 'id="ahrom-sanat-navigation-inline"' ) && false !== strpos( $html, 'const setMenu =' ) && false === strpos( $html, '/assets/js/navigation.js' ) && false !== strpos( $html, '/assets/css/header-footer.css' ), 'Critical header runtime must precede main content, execute once and replace the late external copy.' );
	file_put_contents( ABSPATH . $name . '.html', $html );
}
// All records below remain ONLY inside the disposable installation for browser checks.
$contact = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'تماس با ما', 'post_name' => 'contact' ) );
$notes = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'یادداشت', 'post_name' => 'notes' ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_for_posts', $notes );
ahrom_header_assert( get_permalink( $contact ) === ahrom_sanat_contact_url() && get_permalink( $notes ) === ahrom_sanat_notes_url(), 'Header routes do not resolve published pages.' );
$ready = wp_insert_post( array( 'post_type' => 'service', 'post_status' => 'publish', 'post_title' => 'ماشین‌کاری تأییدشده', 'post_content' => 'متن تأییدشده تست' ) );
$blocked = wp_insert_post( array( 'post_type' => 'service', 'post_status' => 'publish', 'post_title' => 'خدمت تأییدنشده', 'post_content' => 'متن ناقص تست' ) );
update_field( 'field_ahrom_service_content_ready', true, $ready );
update_field( 'field_ahrom_service_content_ready', false, $blocked );
set_theme_mod( 'nav_menu_locations', array() );
$fallback = ahrom_header_capture();
ahrom_header_assert( false !== strpos( $fallback, 'ماشین‌کاری تأییدشده' ) && false === strpos( $fallback, 'خدمت تأییدنشده' ), 'Fallback service readiness failed.' );
$dom = new DOMDocument();
@$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $fallback );
$xpath = new DOMXPath( $dom );
ahrom_header_assert( 3 === $xpath->query( '//ul[@id="header-menu"]/li' )->length, 'Fallback must have three root items; contact remains the separate CTA.' );
ahrom_header_assert( 1 === $xpath->query( '//nav[@aria-label]' )->length && 1 === $xpath->query( '//a[@href="#main-content"]' )->length, 'Header landmarks/skip link missing.' );
// Persian direction for visual QA, without modifying production language behavior.
add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
ahrom_header_fixture( 'header-fallback-ci' );
$menu = wp_create_nav_menu( 'Header CI' );
ahrom_header_assert( ! is_wp_error( $menu ), 'CI menu creation failed.' );
wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'صفحه اصلی', 'menu-item-url' => home_url( '/' ), 'menu-item-status' => 'publish' ) );
$parent = wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'خدمات', 'menu-item-url' => home_url( '/#services' ), 'menu-item-status' => 'publish' ) );
foreach ( array( $ready, $blocked ) as $id ) {
	wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $id, 'menu-item-object' => 'service', 'menu-item-type' => 'post_type', 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish' ) );
}
$hidden_parent = wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'رابط ناقص', 'menu-item-url' => get_permalink( $blocked ), 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish' ) );
wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'زیرشاخه پنهان', 'menu-item-url' => home_url( '/' ), 'menu-item-parent-id' => $hidden_parent, 'menu-item-status' => 'publish' ) );
wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'یادداشت', 'menu-item-url' => get_permalink( $notes ), 'menu-item-status' => 'publish' ) );
wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'تماس با ما', 'menu-item-url' => get_permalink( $contact ), 'menu-item-status' => 'publish' ) );
set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu ) );
$assigned = ahrom_header_capture();
ahrom_header_assert( 0 === substr_count( substr( $assigned, strpos( $assigned, '<nav ' ), strpos( $assigned, '</nav>' ) - strpos( $assigned, '<nav ' ) ), 'تماس با ما' ) && 1 === substr_count( $assigned, 'header-cta' ), 'Contact must be absent from primary navigation but retain its header CTA.' );
ahrom_header_assert( false !== strpos( $assigned, 'ماشین‌کاری تأییدشده' ) && false === strpos( $assigned, 'خدمت تأییدنشده' ) && false === strpos( $assigned, 'رابط ناقص' ) && false === strpos( $assigned, 'زیرشاخه پنهان' ), 'Assigned menu service guard failed: ' . wp_json_encode( array( 'ready_present' => false !== strpos( $assigned, 'ماشین‌کاری تأییدشده' ), 'blocked_present' => false !== strpos( $assigned, 'خدمت تأییدنشده' ), 'custom_present' => false !== strpos( $assigned, 'رابط ناقص' ), 'descendant_present' => false !== strpos( $assigned, 'زیرشاخه پنهان' ), 'resolved_blocked' => url_to_postid( get_permalink( $blocked ) ), 'blocked_id' => $blocked ) ) );
ahrom_header_assert( false !== strpos( $assigned, 'aria-controls="header-submenu-' . $parent . '"' ) && false !== strpos( $assigned, 'id="header-submenu-' . $parent . '"' ), 'Disclosure IDs do not match.' );
ahrom_header_fixture( 'header-assigned-ci' );
echo 'Header fallback, actual WP menu, service filtering, descendants, contact/notes routes and disclosure markup passed. CI-only fixtures generated.' . PHP_EOL;
