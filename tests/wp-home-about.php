<?php
/** Facility section checks and fixtures; disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_about_assert( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function ahrom_about_capture( $data ) {
	ob_start(); get_template_part( 'template-parts/sections/home-about', null, array( 'data' => $data ) ); return ob_get_clean();
}
foreach ( array( array(), 'bad', array( 'kicker' => 'Only decoration', 'stat_1' => array( 'value' => 'Incomplete' ), 'pillar_1' => array( 'code' => 'Missing title' ), 'image' => 99999999 ) ) as $empty ) {
	ahrom_about_assert( '' === ahrom_about_capture( $empty ), 'Empty/invalid facility section rendered.' );
}
$text_only = ahrom_about_capture( array( 'title_before' => '<b>Title</b>', 'title_highlight' => 'Highlight', 'title_after' => 'After', 'paragraph_1' => '<script>alert(1)</script>', 'pillar_1' => array( 'title' => 'Pillar without code' ) ) );
ahrom_about_assert( false !== strpos( $text_only, '&lt;b&gt;Title&lt;/b&gt;' ) && false !== strpos( $text_only, '&lt;script&gt;' ) && false !== strpos( $text_only, 'about-grid--text-only' ) && false === strpos( $text_only, 'facility-showcase' ) && false === strpos( $text_only, 'pillar-badge' ), 'Escaping or text-only/optional blocks failed.' );
$stats_only = ahrom_about_capture( array( 'stat_1' => array( 'value' => '0', 'label' => 'Zero is valid' ), 'stat_2' => array( 'label' => 'Incomplete' ) ) );
ahrom_about_assert( 1 === substr_count( $stats_only, 'class="f-stat"' ) && false !== strpos( $stats_only, '>0</bdi>' ) && false === strpos( $stats_only, '<figure' ) && false !== strpos( $stats_only, 'home-about-title' ), 'Stats-only state, zero or heading fallback failed.' );
if ( ! function_exists( 'get_field' ) ) {
	ahrom_about_assert( array() === ahrom_sanat_home_group( 'home_about', 1 ), 'About no-ACF read failed.' );
	echo 'About: no ACF, empty/invalid groups, escaping, zero, optional fields and text/stats-only states passed.' . PHP_EOL;
	return;
}
$old_front = get_option( 'page_on_front' ); $old_mode = get_option( 'show_on_front' );
$old_query = $GLOBALS['wp_query']; $old_post = $GLOBALS['post'] ?? null;
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About render CI' ) );
try {
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $page );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) );
	ahrom_about_assert( ! empty( $images ), 'Synthetic component image missing.' );
	// Reference copy and figures are CI-only visual data, never production defaults.
	$about = array(
		'kicker' => 'معرفی مجموعه', 'title_before' => 'یکپارچگی مهندسی، تولید و کنترل کیفیت زیر', 'title_highlight' => 'یک سقف صنعتی', 'title_after' => '', 'image' => $images[0]->ID,
		'paragraph_1' => 'اهرم صنعت با هدف بومی‌سازی و ساخت قطعات حساس مکانیکی و صنعتی بنیان‌گذاری شده است. ما به جای پراکندگی فرآیندها بین کارگاه‌های مختلف، تمامی زنجیره ساخت—از تامین آلیاژهای خاص و مهندسی معکوس گرفته تا ماشین‌کاری سنگین CNC، برش لیزر، عملیات حرارتی و تست‌های غیرمخرب—را در قالب یک ساختار مهندسی منسجم اجرا می‌کنیم.',
		'paragraph_2' => 'تکیه بر تیم طراحی CAD/CAM، اپراتورهای مجرب و آزمایشگاه کنترل کیفیت مجهز به CMM باعث شده است قطعات تحویلی این مجموعه بدون نیاز به اصلاح مجدد، مستقیماً در خطوط تولید حساس نصب شوند.',
		'stat_1' => array( 'value' => '+۲۰ سال', 'label' => 'سابقه تخصصی ساخت' ),
		'stat_2' => array( 'value' => '۱۲,۰۰۰ m²', 'label' => 'فضای سالن‌های تولید' ),
		'stat_3' => array( 'value' => '۳۲ دستگاه', 'label' => 'ماشین‌آلات CNC و لیزر' ),
		'pillar_1' => array( 'code' => '01 // R&D', 'title' => 'واحد مهندسی و مدلسازی پیش از ساخت', 'description' => 'تحلیل تنش، شبیه‌سازی مسیر ابزار و بهینه‌سازی تلرانس‌های ساخت' ),
		'pillar_2' => array( 'code' => '02 // LAB', 'title' => 'آزمایشگاه متالورژی و کنترل ابعادی مستقل', 'description' => 'سختی‌سنجی، آزمون التراسونیک (UT) و صدور گواهی ابعادی برای هر بچ' ),
	);
	update_field( 'field_ahrom_home_about', $about, $page );
	$loaded = ahrom_sanat_home_group( 'home_about', $page );
	ahrom_about_assert( 'یک سقف صنعتی' === $loaded['title_highlight'] && '01 // R&D' === $loaded['pillar_1']['code'], 'About ACF read or nested data failed.' );
	$full = ahrom_about_capture( $loaded );
	ahrom_about_assert( 3 === substr_count( $full, 'class="f-stat"' ) && 2 === substr_count( $full, 'class="pillar-row"' ) && 2 === substr_count( $full, 'class="about-paragraph"' ) && false !== strpos( $full, 'loading="lazy"' ) && false !== strpos( $full, 'srcset=' ), 'Full section fields or native responsive image failed.' );
	$deleted = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ) ); wp_delete_attachment( $deleted, true );
	$missing = ahrom_about_capture( array_merge( $loaded, array( 'image' => $deleted, 'stat_1' => array(), 'stat_2' => array(), 'stat_3' => array() ) ) );
	ahrom_about_assert( false === strpos( $missing, 'facility-showcase' ) && false !== strpos( $missing, 'about-grid--text-only' ), 'Deleted image left an empty facility column.' );
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $page ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $front = ob_get_clean();
	ahrom_about_assert( 1 === substr_count( $front, 'id="about"' ) && 1 === substr_count( $front, '<h1 ' ) && false !== strpos( $front, 'home-about-title' ) && strpos( $front, 'home-hero-title' ) < strpos( $front, 'id="about"' ), 'About missing from actual front-page or wrong order.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$export = static function ( $filename, $data ) {
		$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
		ob_start(); load_template( get_template_directory() . '/header.php', false );
		echo '<main id="main-content" tabindex="-1">'; get_template_part( 'template-parts/sections/home-about', null, array( 'data' => $data ) ); echo '</main>';
		load_template( get_template_directory() . '/footer.php', false ); file_put_contents( ABSPATH . $filename, ob_get_clean() );
	};
	$export( 'about-ci.html', $loaded );
	$export( 'about-text-ci.html', array( 'paragraph_1' => 'معرفی بدون تصویر و آمار' ) );
	$export( 'about-empty-ci.html', array() );
	wp_update_post( array( 'ID' => $page, 'post_password' => 'ci-only-protected' ) );
	ahrom_about_assert( array() === ahrom_sanat_home_group( 'home_about', $page ), 'Protected about content leaked.' );
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $page ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $protected = ob_get_clean();
	ahrom_about_assert( false === strpos( $protected, 'id="about"' ) && false !== strpos( $protected, 'post-password-form' ), 'Protected front-page exposed about.' );
	echo 'About: ACF, actual front-page order, 3 statistics, 2 pillars, native image, deleted image and password guard passed; browser fixtures exported.' . PHP_EOL;
} finally {
	wp_delete_post( $page, true ); update_option( 'page_on_front', $old_front ); update_option( 'show_on_front', $old_mode );
	$GLOBALS['wp_query'] = $old_query; $GLOBALS['post'] = $old_post;
}
