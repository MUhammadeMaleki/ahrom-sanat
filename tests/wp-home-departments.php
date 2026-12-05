<?php
/** Department rendering/readiness, disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function ahrom_dept_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function ahrom_dept_capture( $data ) { ob_start(); get_template_part( 'template-parts/sections/home-departments', null, array( 'data' => $data ) ); return ob_get_clean(); }
ahrom_dept_assert( '' === ahrom_dept_capture( array( 'title' => 'No cards', 'department_1' => array( 'image' => 99999 ) ) ), 'Empty department section rendered.' );
$minimal = ahrom_dept_capture( array( 'department_2' => array( 'title' => '<b>Title</b>', 'code' => 'D2', 'image' => 999999, 'service_ready' => 'false', 'spec_1' => array( 'label' => 'Zero', 'value' => '0' ), 'spec_2' => array( 'value' => 'Incomplete' ) ), 'consultation_link' => array( 'url' => 'javascript:alert(1)', 'title' => 'Bad' ) ) );
ahrom_dept_assert( false !== strpos( $minimal, '&lt;b&gt;Title&lt;/b&gt;' ) && false !== strpos( $minimal, 'is-reversed dept-card--text-only' ) && false !== strpos( $minimal, 'department-title-2' ) && false !== strpos( $minimal, '>0</bdi>' ) && 1 === substr_count( $minimal, 'class="d-spec-box"' ), 'Escaping, fixed second slot, zero or incomplete spec failed.' );
foreach ( array( 'dept-media', 'dept-action-row', 'javascript:' ) as $absent ) { ahrom_dept_assert( false === strpos( $minimal, $absent ), 'Empty/unsafe department block: ' . $absent ); }
if ( ! function_exists( 'get_field' ) ) { ahrom_dept_assert( array() === ahrom_sanat_home_group( 'home_departments', 1 ), 'No ACF fallback failed.' ); echo "Departments without ACF, empty data, invalid image, strict flag, escaping and zero passed.\n"; return; }
$old_front = get_option( 'page_on_front' ); $old_mode = get_option( 'show_on_front' ); $old_query = $GLOBALS['wp_query']; $old_post = $GLOBALS['post'] ?? null;
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Departments CI' ) );
$service = wp_insert_post( array( 'post_type' => 'service', 'post_status' => 'publish', 'post_title' => 'Approved CI only' ) );
try {
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $page );
	update_field( 'field_ahrom_service_content_ready', true, $service ); update_field( 'field_ahrom_service_intro', 'CI only approved introduction', $service );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) );
	ahrom_dept_assert( ! empty( $images ), 'Synthetic media missing.' );
	$row = array( 'title' => 'دپارتمان ۰۱: برش لیزر فایبر و فرم‌دهی ورق', 'code' => 'DEPARTMENT // 01', 'eyebrow' => 'FIBER LASER CUTTING & CNC FORMING', 'description' => 'این متن فقط داده آزمایشی چیدمان بخش خدمات است. اجرای برش و فرم‌دهی، مهندسی ساخت و کنترل ابعادی مطابق اطلاعات تأییدشده مجموعه.', 'image' => $images[0]->ID, 'service' => $service, 'service_ready' => true, 'link_label' => 'ورود به صفحه تخصصی دپارتمان', 'processes' => 'SHEET METAL • BENDING • WELDING', 'spec_1' => array( 'label' => 'حداکثر ضخامت برش', 'value' => 'تا ۲۵ میلی‌متر' ), 'spec_2' => array( 'label' => 'ابعاد میز کار', 'value' => '۶۰۰۰ × ۲۰۰۰ mm' ), 'spec_3' => array( 'label' => 'دقت تکرارپذیری', 'value' => '±0.05 mm' ) );
	$data = array( 'title' => 'دپارتمان‌های تولید و ماشین‌کاری', 'kicker' => 'خدمات تخصصی ساخت', 'consultation_link' => array( 'url' => '#main-content', 'title' => 'مشاوره انتخاب فرآیند ساخت', 'target' => '' ), 'department_1' => $row, 'department_2' => array_merge( $row, array( 'title' => 'دپارتمان ۰۲: تراشکاری سنگین و ماشین‌کاری CNC', 'code' => 'DEPARTMENT // 02', 'eyebrow' => 'HEAVY CNC TURNING, MILLING & GRINDING', 'processes' => 'CNC TURNING • 5-AXIS • HEAT TREATMENT', 'service_ready' => false ) ) );
	update_field( 'field_ahrom_home_departments', $data, $page ); $loaded = ahrom_sanat_home_group( 'home_departments', $page );
	ahrom_dept_assert( $row['eyebrow'] === $loaded['department_1']['eyebrow'] && $row['processes'] === $loaded['department_1']['processes'], 'New optional fields did not round-trip.' );
	$render = ahrom_dept_capture( $loaded );
	ahrom_dept_assert( 2 === substr_count( $render, '<article ' ) && 6 === substr_count( $render, 'class="d-spec-box"' ) && 1 === substr_count( $render, 'aria-label="ورود به صفحه تخصصی' ), 'Department rows/specs or dual readiness failed.' );
	foreach ( array( array( 'service_ready' => false ), array( 'service_ready' => 'false' ), array( 'service' => $page ), array( 'service' => 99999999 ) ) as $invalid ) {
		$html = ahrom_dept_capture( array( 'department_1' => array_merge( $row, $invalid ) ) );
		ahrom_dept_assert( false === strpos( $html, '<a ' ), 'Invalid flag or service destination was linked.' );
	}
	update_field( 'field_ahrom_service_content_ready', false, $service );
	ahrom_dept_assert( false === strpos( ahrom_dept_capture( array( 'department_1' => $row ) ), '<a ' ), 'Unapproved service linked.' );
	update_field( 'field_ahrom_service_content_ready', true, $service );
	update_field( 'field_ahrom_service_intro', '', $service );
	ahrom_dept_assert( false === strpos( ahrom_dept_capture( array( 'department_1' => $row ) ), '<a ' ), 'Empty service linked.' );
	update_field( 'field_ahrom_service_intro', 'CI introduction', $service );
	foreach ( array( array( 'post_status' => 'draft' ), array( 'post_status' => 'publish', 'post_password' => 'ci-password' ) ) as $patch ) {
		wp_update_post( array_merge( array( 'ID' => $service ), $patch ) );
		ahrom_dept_assert( false === strpos( ahrom_dept_capture( array( 'department_1' => $row ) ), '<a ' ), 'Draft or protected service linked.' );
	}
	wp_update_post( array( 'ID' => $service, 'post_status' => 'publish', 'post_password' => '' ) );
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $page ) );
	ob_start(); load_template( get_template_directory() . '/front-page.php', false ); $front = ob_get_clean();
	ahrom_dept_assert( 1 === substr_count( $front, 'id="services"' ) && 1 === substr_count( $front, '<h1 ' ), 'Actual homepage wiring failed.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$export = static function ( $filename, $data ) {
		$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
		ob_start(); load_template( get_template_directory() . '/header.php', false ); echo '<main id="main-content" tabindex="-1">'; get_template_part( 'template-parts/sections/home-departments', null, array( 'data' => $data ) ); echo '</main>'; load_template( get_template_directory() . '/footer.php', false ); file_put_contents( ABSPATH . $filename, ob_get_clean() );
	};
	$export( 'departments-ci.html', $loaded ); $export( 'departments-empty-ci.html', array() ); $export( 'departments-text-ci.html', array( 'department_2' => array( 'title' => 'دپارتمان متنی' ) ) );
	wp_update_post( array( 'ID' => $page, 'post_password' => 'ci-only' ) );
	ahrom_dept_assert( array() === ahrom_sanat_home_group( 'home_departments', $page ), 'Protected homepage leaked departments.' );
	echo "Departments: ACF, schema additions, actual homepage, fixed slots, dual service readiness and unavailable destinations passed; browser fixtures exported.\n";
} finally {
	wp_delete_post( $page, true ); wp_delete_post( $service, true ); update_option( 'page_on_front', $old_front ); update_option( 'show_on_front', $old_mode ); $GLOBALS['wp_query'] = $old_query; $GLOBALS['post'] = $old_post;
}
