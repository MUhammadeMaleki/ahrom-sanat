<?php
/**
 * Theme bootstrap.
 *
 * @package AhromSanat
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/components.php';
require_once __DIR__ . '/inc/content-types.php';
require_once __DIR__ . '/inc/assets.php';
require_once __DIR__ . '/inc/acf.php';
require_once __DIR__ . '/inc/settings.php';
if ( is_readable( __DIR__ . '/inc/site-maintenance.php' ) ) {
	require_once __DIR__ . '/inc/site-maintenance.php';
}
require_once __DIR__ . '/inc/article.php';
require_once __DIR__ . '/inc/service.php';
require_once __DIR__ . '/inc/service-seed.php';
// A previous theme copy remains usable while FTP is still transferring the new setup file.
if ( is_readable( __DIR__ . '/inc/service-machining-seed.php' ) ) {
	require_once __DIR__ . '/inc/service-machining-seed.php';
}
require_once __DIR__ . '/inc/navigation.php';
require_once __DIR__ . '/inc/footer.php';
require_once __DIR__ . '/inc/home.php';
if ( is_readable( __DIR__ . '/inc/home-content-seed.php' ) ) {
	require_once __DIR__ . '/inc/home-content-seed.php';
}
require_once __DIR__ . '/inc/project.php';
require_once __DIR__ . '/inc/journal.php';
require_once __DIR__ . '/inc/contact.php';
