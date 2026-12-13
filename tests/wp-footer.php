<?php
/** Footer integration and isolated browser fixtures, on disposable CI WordPress only. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_footer_assert( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function ahrom_footer_capture() {
	ob_start();
	get_template_part( 'template-parts/global/site-footer' );
	return ob_get_clean();
}
function ahrom_footer_fixture( $name ) {
	$GLOBALS['wp_styles'] = new WP_Styles();
	$GLOBALS['wp_scripts'] = new WP_Scripts();
	ahrom_sanat_enqueue_assets();
	ob_start();
	load_template( get_template_directory() . '/header.php', false );
	echo '<main id="main-content" tabindex="-1" style="min-height:180px;padding:40px 32px"><h1>محیط تست فوتر</h1></main>';
	load_template( get_template_directory() . '/footer.php', false );
	file_put_contents( ABSPATH . $name . '.html', ob_get_clean() );
}
$locations = get_theme_mod( 'nav_menu_locations', array() );
$backups = array();
foreach ( ahrom_sanat_setting_fields() as $name => $field ) {
	$backups[ $name ] = get_option( 'options_' . $name, null );
}
$menu = null;
$blocked = 0;
try {
	foreach ( $backups as $name => $value ) { delete_option( 'options_' . $name ); }
	$without_footer = $locations;
	unset( $without_footer['footer'] );
	set_theme_mod( 'nav_menu_locations', $without_footer );
	$html = ahrom_footer_capture();
	$dom = new DOMDocument();
	@$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
	$xpath = new DOMXPath( $dom );
	ahrom_footer_assert( 3 === $xpath->query( '//*[contains(@class,"footer-grid")]/*' )->length, 'Footer needs three columns.' );
	ahrom_footer_assert( 4 === $xpath->query( '//nav/ul/li' )->length, 'Footer fallback needs four links.' );
	ahrom_footer_assert( 3 === $xpath->query( '//a[starts-with(@href,"tel:")]' )->length && 1 === $xpath->query( '//a[@href="mailto:info@ahromsanat.ir"]' )->length, 'Contact actions missing.' );
	ahrom_footer_assert( 1 === $xpath->query( '//a[@href="tel:09123044518"]' )->length && false === strpos( $html, 'tel:+989123044518' ), 'Domestic-format footer mobile missing or old number remains.' );
	ahrom_footer_assert( false !== strpos( $html, 'tel:02166140927' ) && false !== strpos( $html, 'tel:09122262187' ) && false !== strpos( $html, 'تهران، بازار آهن شاد آباد' ), 'Footer does not use PRD contact data.' );
	ahrom_footer_assert( false === strpos( $html, 'footer-hours' ) && false === strpos( $html, 'کارخانه' ) && false === strpos( $html, 'HOME // V2' ), 'Footer exposes empty hours, wrong address label or preview metadata.' );
	ahrom_footer_assert( 'tel:+982166140927' === ahrom_sanat_phone_uri( '+98 (21) 6614-0927' ) && '' === ahrom_sanat_phone_uri( 'invalid' ), 'Telephone URI formatting failed.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	ahrom_footer_fixture( 'footer-fallback-ci' );
	update_option( 'options_site_name', 'مجموعه آزمایشی' );
	update_option( 'options_site_footer_intro', '<b>متن معرفی ویرایش‌شده</b>' );
	update_option( 'options_site_hours', 'شنبه تا چهارشنبه، ۹ تا ۱۷' );
	update_option( 'options_site_address', 'نشانی دفتر مرکزی آزمایشی' );
	$changed = ahrom_footer_capture();
	ahrom_footer_assert( false !== strpos( $changed, 'مجموعه آزمایشی' ) && false !== strpos( $changed, 'متن معرفی ویرایش‌شده' ) && false !== strpos( $changed, 'footer-hours' ) && false === strpos( $changed, '<b>' ), 'Dynamic footer settings/sanitization failed.' );
	// Restore defaults before visual QA; assigned-menu fixture differs only in its quick links.
	foreach ( $backups as $name => $value ) { delete_option( 'options_' . $name ); }
	$menu = wp_create_nav_menu( 'Footer CI' );
	ahrom_footer_assert( ! is_wp_error( $menu ), 'Footer menu creation failed.' );
	foreach ( array( 'معرفی مجموعه' => home_url( '/#about' ), 'خدمات' => home_url( '/#services' ), 'یادداشت' => ahrom_sanat_notes_url(), 'تماس با ما' => ahrom_sanat_contact_url(), 'آرشیو نامجاز' => get_post_type_archive_link( 'project' ), 'آرشیو پرس‌وجو' => add_query_arg( 'post_type', 'project', home_url( '/' ) ) ) as $label => $url ) {
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => $label, 'menu-item-url' => $url, 'menu-item-status' => 'publish' ) );
	}
	$blocked = wp_insert_post( array( 'post_type' => 'service', 'post_status' => 'publish', 'post_title' => 'خدمت ناقص فوتر', 'post_content' => 'متن تأییدنشده' ) );
	wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $blocked, 'menu-item-object' => 'service', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
	set_theme_mod( 'nav_menu_locations', array_merge( $without_footer, array( 'footer' => $menu ) ) );
	$assigned = ahrom_footer_capture();
	ahrom_footer_assert( false !== strpos( $assigned, 'id="footer-menu"' ) && false === strpos( $assigned, 'آرشیو نامجاز' ) && false === strpos( $assigned, 'آرشیو پرس‌وجو' ) && false === strpos( $assigned, 'خدمت ناقص فوتر' ), 'Assigned footer archive/readiness filter failed.' );
	ahrom_footer_fixture( 'footer-assigned-ci' );
	echo 'Footer columns, fallback/assigned menu, archive/service guards, dynamic settings, contact actions, empty hours and escaping passed.' . PHP_EOL;
} finally {
	if ( $menu && ! is_wp_error( $menu ) ) { wp_delete_nav_menu( $menu ); }
	if ( $blocked ) { wp_delete_post( $blocked, true ); }
	set_theme_mod( 'nav_menu_locations', $locations );
	foreach ( $backups as $name => $value ) {
		if ( null === $value ) { delete_option( 'options_' . $name ); }
		else { update_option( 'options_' . $name, $value ); }
	}
}
