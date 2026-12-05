<?php
/** Hero/metrics rendering and exported browser fixtures, disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_home_render_assert( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function ahrom_home_render_capture( $name, $args = array() ) {
	ob_start(); get_template_part( $name, null, $args ); return ob_get_clean();
}
$hero_part = 'template-parts/sections/home-hero';
$metrics_part = 'template-parts/sections/home-metrics';
ahrom_home_render_assert( '' === ahrom_home_render_capture( $hero_part ) && '' === ahrom_home_render_capture( $metrics_part ), 'Empty home sections rendered.' );
$minimal = ahrom_home_render_capture( $hero_part, array( 'data' => array( 'image' => 99999999, 'badge_title' => 'No orphan badge', 'dimension' => 'No orphan dimension', 'primary_link' => array( 'url' => 'javascript:alert(1)', 'title' => 'Bad' ) ), 'fallback_title' => '<b>Fallback</b>' ) );
ahrom_home_render_assert( false !== strpos( $minimal, '&lt;b&gt;Fallback&lt;/b&gt;' ) && false !== strpos( $minimal, 'hero-grid--text-only' ), 'Fallback title escaping or one-column mode failed.' );
foreach ( array( 'cnmg-hero-stage', 'cnmg-spec-badge', 'cnmg-dim-bar', 'hero-actions', 'hero-cert-strip', 'javascript:' ) as $absent ) {
	ahrom_home_render_assert( false === strpos( $minimal, $absent ), 'Empty/unsafe hero element: ' . $absent );
}
$metric = ahrom_home_render_capture( $metrics_part, array( 'data' => array( 'metric_1' => array( 'value' => '0', 'label' => '<em>Zero</em>' ), 'metric_2' => array( 'value' => 'Missing label' ), 'metric_3' => 'bad' ) ) );
ahrom_home_render_assert( 1 === substr_count( $metric, 'class="metric-tile"' ) && false !== strpos( $metric, '>0</bdi>' ) && false !== strpos( $metric, '&lt;em&gt;Zero&lt;/em&gt;' ) && false === strpos( $metric, 'm-desc' ), 'Metric incomplete rows, zero or escaping failed.' );
ahrom_home_render_assert( array() === ahrom_sanat_home_link( 'bad' ) && array() === ahrom_sanat_home_link( array( 'url' => 'https://example.com' ) ), 'Incomplete home link rendered.' );
if ( ! function_exists( 'get_field' ) ) {
	ahrom_home_render_assert( array() === ahrom_sanat_home_group( 'home_hero', 1 ), 'No-ACF fallback failed.' );
	echo 'Home primitives: no ACF, empty sections, safe links, missing image/title, zero metric and escaping passed.' . PHP_EOL;
	return;
}
$old_front = get_option( 'page_on_front' );
$old_mode = get_option( 'show_on_front' );
$old_query = $GLOBALS['wp_query'];
$old_post = $GLOBALS['post'] ?? null;
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home render CI', 'post_content' => '<p>Native editor content retained.</p>' ) );
$service = wp_insert_post( array( 'post_type' => 'service', 'post_status' => 'publish', 'post_title' => 'Unapproved service CI' ) );
try {
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $page );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) );
	ahrom_home_render_assert( ! empty( $images ), 'Synthetic media from component tests missing.' );
	$image = $images[0]->ID;
	$hero = array(
		'kicker' => 'INDUSTRIAL MANUFACTURING HOLDING // EST. 1384',
		'title_before' => 'تولید قطعات دقیق صنعتی و', 'title_highlight' => 'ماشین‌کاری سنگین', 'title_after' => 'با استاندارد نیروگاهی',
		'description' => 'از مهندسی معکوس و تحلیل تلرانس‌های GD&T تا تراشکاری CNC قطعات طویل، برش لیزر فایبر و کنترل ابعادی CMM؛ همراه خطوط تولید، پالایشگاه‌ها و صنایع سنگین کشور در ساخت قطعات حساس و سفارشی.',
		'image' => $image, 'dimension' => 'DIM: 6000 × 2000 MM // CNMG-80°', 'badge_title' => 'استاندارد مهندسی CNMG-80°', 'badge_description' => 'PRECISION ±0.05MM • FIBER 6000W',
		'primary_link' => array( 'title' => 'ارسال نقشه و استعلام فنی', 'url' => 'https://example.com/contact/', 'target' => '_blank' ),
		'secondary_link' => array( 'title' => 'مشاهده خدمات', 'url' => '#services', 'target' => '' ),
		'benefit_1' => array( 'value' => '', 'label' => 'دقت ابعادی تا ±0.01 mm' ),
		'benefit_2' => array( 'value' => '', 'label' => 'گزارش کنترل کیفیت CMM و UT' ),
		'benefit_3' => array( 'value' => '', 'label' => 'تحویل زمان‌بندی‌شده اورهال' ),
	);
	$metrics = array(
		'metric_1' => array( 'value' => '±0.01 mm', 'label' => 'دقت ماشین‌کاری و سنگ‌زنی', 'description' => 'کنترل هم‌محوری و صافی سطح تا Ra 0.4 μm' ),
		'metric_2' => array( 'value' => '+480', 'label' => 'پرونده صنعتی تحویل‌شده', 'description' => 'در صنایع نیروگاهی، نفت و گاز، فولاد و سیمان' ),
		'metric_3' => array( 'value' => '24/7', 'label' => 'پشتیبانی پروژه‌های اورهال', 'description' => 'تولید سریع قطعات اضطراری برای کاهش خواب خط' ),
		'metric_4' => array( 'value' => '100%', 'label' => 'تضمین انطباق با نقشه', 'description' => 'ارائه شناسنامه متریال و برگه بازرسی نهایی' ),
	);
	update_field( 'field_ahrom_home_hero', $hero, $page ); update_field( 'field_ahrom_home_metrics', $metrics, $page );
	ahrom_home_render_assert( 'ماشین‌کاری سنگین' === ahrom_sanat_home_group( 'home_hero', $page )['title_highlight'], 'Hero ACF read failed.' );
	ahrom_home_render_assert( array() === ahrom_sanat_home_group( 'invalid', $page ), 'Unexpected group allowed.' );
	ahrom_home_render_assert( array() === ahrom_sanat_home_link( array( 'url' => get_permalink( $service ), 'title' => 'Hidden' ) ), 'Incomplete service link leaked.' );
	$deleted = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ) ); wp_delete_attachment( $deleted, true );
	$no_media = ahrom_home_render_capture( $hero_part, array( 'data' => array_merge( $hero, array( 'image' => $deleted ) ) ) );
	ahrom_home_render_assert( false === strpos( $no_media, 'cnmg-hero-stage' ) && false !== strpos( $no_media, 'hero-grid--text-only' ), 'Deleted hero image left an empty stage.' );
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $page ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $front = ob_get_clean();
	ahrom_home_render_assert( 1 === substr_count( $front, '<main ' ) && 1 === substr_count( $front, '<h1 ' ) && 4 === substr_count( $front, 'class="metric-tile"' ) && false !== strpos( $front, 'Native editor content retained.' ), 'Front-page wiring, headings, metrics or editor content failed.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$export = static function ( $filename, $hero_data, $metrics_data ) use ( $hero_part, $metrics_part ) {
		$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
		ob_start(); load_template( get_template_directory() . '/header.php', false );
		echo '<main id="main-content" tabindex="-1">';
		get_template_part( $hero_part, null, array( 'data' => $hero_data, 'fallback_title' => 'صفحه اصلی' ) );
		get_template_part( $metrics_part, null, array( 'data' => $metrics_data ) );
		echo '</main>'; load_template( get_template_directory() . '/footer.php', false );
		file_put_contents( ABSPATH . $filename, ob_get_clean() );
	};
	$export( 'home-ci.html', ahrom_sanat_home_group( 'home_hero', $page ), ahrom_sanat_home_group( 'home_metrics', $page ) );
	$export( 'home-empty-ci.html', array(), array() );
	wp_update_post( array( 'ID' => $page, 'post_password' => 'ci-only-protected' ) );
	ahrom_home_render_assert( array() === ahrom_sanat_home_group( 'home_hero', $page ), 'Protected page ACF content leaked.' );
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $page ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $protected = ob_get_clean();
	ahrom_home_render_assert( false !== strpos( $protected, 'post-password-form' ) && false === strpos( $protected, 'cnmg-hero-stage' ) && false === strpos( $protected, 'Native editor content retained.' ), 'Protected homepage bypassed password form.' );
	update_option( 'show_on_front', 'posts' );
	$GLOBALS['wp_query'] = new WP_Query( array( 'post_type' => 'post' ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $posts = ob_get_clean();
	ahrom_home_render_assert( false === strpos( $posts, 'home-hero-title' ) && false !== strpos( $posts, 'id="main-content"' ), 'Posts-mode fallback failed.' );
	echo 'Homepage: actual front template, ACF hero/metrics, links, deleted image, native editor, password and posts fallback passed; browser fixtures exported.' . PHP_EOL;
} finally {
	wp_delete_post( $page, true ); wp_delete_post( $service, true );
	update_option( 'page_on_front', $old_front ); update_option( 'show_on_front', $old_mode );
	$GLOBALS['wp_query'] = $old_query; $GLOBALS['post'] = $old_post;
}
