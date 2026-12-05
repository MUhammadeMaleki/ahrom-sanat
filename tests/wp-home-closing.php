<?php
/** Closing homepage sections, disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function ahrom_closing_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function ahrom_closing_capture( $name, $data ) { ob_start(); get_template_part( 'template-parts/sections/' . $name, null, array( 'data' => $data ) ); return ob_get_clean(); }
ahrom_closing_assert( '' === ahrom_closing_capture( 'home-workflow', array( 'title' => 'No steps', 'step_1' => array( 'description' => 'No title' ) ) ) && '' === ahrom_closing_capture( 'home-photo-cta', array( 'image' => 99999, 'description' => 'No title' ) ), 'Empty closing sections rendered.' );
$partial = ahrom_closing_capture( 'home-workflow', array( 'step_2' => array( 'title' => '<b>Second</b>' ), 'step_4' => array( 'title' => 'Fourth', 'description' => '<script>bad</script>' ) ) );
ahrom_closing_assert( 2 === substr_count( $partial, 'class="wf-step-card"' ) && false !== strpos( $partial, 'value="2"' ) && false !== strpos( $partial, 'value="4"' ) && false !== strpos( $partial, '&lt;b&gt;Second&lt;/b&gt;' ) && false === strpos( $partial, '<script>' ), 'Workflow fixed slots, heading or escaping failed.' );
$text = ahrom_closing_capture( 'home-photo-cta', array( 'title' => '<b>Invitation</b>', 'image' => 99999, 'link' => array( 'title' => 'Unsafe', 'url' => 'javascript:alert(1)' ) ) );
ahrom_closing_assert( false !== strpos( $text, '&lt;b&gt;Invitation&lt;/b&gt;' ) && false !== strpos( $text, 'photo-cta-box--text-only' ) && false === strpos( $text, '<img' ) && false === strpos( $text, 'photo-cta-actions' ) && false === strpos( $text, 'photo-cta-pill' ), 'CTA missing image, escaping or optional blocks failed.' );
if ( ! function_exists( 'get_field' ) ) { ahrom_closing_assert( array() === ahrom_sanat_home_group( 'home_cta', 1 ) && array() === ahrom_sanat_home_group( 'home_workflow', 1 ), 'No-ACF fallback failed.' ); echo "Closing sections without ACF, empty states, fixed stage numbers and escaping passed.\n"; return; }
$old_front = get_option( 'page_on_front' ); $old_mode = get_option( 'show_on_front' ); $old_query = $GLOBALS['wp_query']; $old_post = $GLOBALS['post'] ?? null;
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Closing CI' ) );
try {
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $page );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); ahrom_closing_assert( ! empty( $images ), 'Synthetic image missing.' );
	$workflow = array( 'title' => 'روند استاندارد همکاری و اجرای سفارش‌ها', 'step_1' => array( 'title' => 'دریافت نقشه', 'description' => 'بررسی فایل‌های سه‌بعدی یا نقشه‌های ساخت و اعلام زمان‌بندی و برآورد مهندسی.' ), 'step_2' => array( 'title' => 'طراحی ورودی دستگاه', 'description' => 'تدوین برنامه ساخت و بررسی مسیر ابزار پیش از شروع عملیات.' ), 'step_3' => array( 'title' => 'تست نمونه اولیه', 'description' => 'ساخت نمونه نخست و بررسی تلرانس‌های هندسی و ابعادی.' ), 'step_4' => array( 'title' => 'تولید تیراژ', 'description' => 'اجرای سفارش، بررسی کیفیت، بسته‌بندی و تحویل.' ) );
	$cta = array( 'kicker' => 'زیرساخت و سالن‌های تولید — داده آزمایشی', 'title' => 'برای بررسی نقشه و هماهنگی سفارش با ما در ارتباط باشید.', 'description' => 'این متن و تصویر فقط برای آزمون چیدمان بنر پایانی هستند و هیچ ظرفیت فنی تأییدشده‌ای را اعلام نمی‌کنند.', 'image' => $images[0]->ID, 'link' => array( 'title' => 'تماس با ما', 'url' => '#workflow', 'target' => '' ) );
	update_field( 'field_ahrom_home_workflow', $workflow, $page ); update_field( 'field_ahrom_home_cta', $cta, $page );
	$loaded_workflow = ahrom_sanat_home_group( 'home_workflow', $page ); $loaded_cta = ahrom_sanat_home_group( 'home_cta', $page );
	ahrom_closing_assert( $workflow['step_4']['title'] === $loaded_workflow['step_4']['title'] && $cta['title'] === $loaded_cta['title'], 'Closing ACF read failed.' );
	$render = ahrom_closing_capture( 'home-photo-cta', $loaded_cta );
	ahrom_closing_assert( false !== strpos( $render, 'srcset=' ) && false !== strpos( $render, 'loading="lazy"' ) && false !== strpos( $render, 'alt=""' ) && false !== strpos( $render, 'aria-hidden="true"' ), 'Native decorative responsive background failed.' );
	$deleted = wp_insert_attachment( array( 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) ); wp_delete_attachment( $deleted, true );
	ahrom_closing_assert( false !== strpos( ahrom_closing_capture( 'home-photo-cta', array_merge( $cta, array( 'image' => $deleted ) ) ), 'photo-cta-box--text-only' ), 'Deleted CTA image left a frame.' );
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $page ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $front = ob_get_clean();
	ahrom_closing_assert( 1 === substr_count( $front, 'id="workflow"' ) && 1 === substr_count( $front, 'id="cta"' ) && 1 === substr_count( $front, '<h1 ' ) && strpos( $front, 'id="workflow"' ) < strpos( $front, 'id="cta"' ), 'Actual front-page closing order/headings failed.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$export = static function ( $filename, $workflow_data, $cta_data ) {
		$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets(); ob_start(); load_template( get_template_directory() . '/header.php', false ); echo '<main id="main-content" tabindex="-1">'; get_template_part( 'template-parts/sections/home-workflow', null, array( 'data' => $workflow_data ) ); get_template_part( 'template-parts/sections/home-photo-cta', null, array( 'data' => $cta_data ) ); echo '</main>'; load_template( get_template_directory() . '/footer.php', false ); file_put_contents( ABSPATH . $filename, ob_get_clean() );
	};
	$export( 'closing-ci.html', $loaded_workflow, $loaded_cta ); $export( 'closing-empty-ci.html', array(), array() ); $export( 'closing-text-ci.html', array( 'step_2' => array( 'title' => 'مرحله دوم' ) ), array( 'title' => 'دعوت بدون تصویر' ) );
	wp_update_post( array( 'ID' => $page, 'post_password' => 'ci-only' ) );
	ahrom_closing_assert( array() === ahrom_sanat_home_group( 'home_workflow', $page ) && array() === ahrom_sanat_home_group( 'home_cta', $page ), 'Protected homepage leaked closing data.' );
	echo "Closing sections: ACF, 4 stages, native decorative media, deleted image, title-only fallback, actual homepage order and password guard passed.\n";
} finally { wp_delete_post( $page, true ); update_option( 'page_on_front', $old_front ); update_option( 'show_on_front', $old_mode ); $GLOBALS['wp_query'] = $old_query; $GLOBALS['post'] = $old_post; }
