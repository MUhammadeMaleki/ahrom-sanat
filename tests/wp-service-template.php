<?php
/** Service template tests (base + Phase 2 Day-Petrol sections) on disposable WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function service_template_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function service_template_export( $id, $name ) {
	$q = new WP_Query( array( 'post_type' => 'service', 'p' => $id ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; $GLOBALS['post'] = get_post( $id ); setup_postdata( $GLOBALS['post'] );
	service_template_assert( 'single-service.php' === basename( get_single_template() ), 'Native service hierarchy failed.' );
	$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
	ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/service/single' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
	service_template_assert( 1 === substr_count( $html, '<h1' ) && 1 === substr_count( $html, '<main ' ) && false !== strpos( $html, '/single-service.css' ) && false !== strpos( $html, '/article-prose.css' ), 'Service shell/assets failed.' );
	file_put_contents( ABSPATH . 'service-template-' . $name . '-ci.html', $html ); return $html;
}
$saved = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null ); $ids = array(); $keep = array(); $shortcodes = 0;
try {
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$make = static function ( $type, $args = array() ) use ( &$ids ) { $id = wp_insert_post( array_merge( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'برش لیزر فلزات نمونه آزمون' ), $args ) ); $ids[] = $id; return $id; };
	$id = $make( 'service', array( 'post_name' => 'service-template-ci', 'post_excerpt' => 'خلاصه بومی آزمون', 'post_content' => '<p>NATIVE-SERVICE-CONTENT</p>' ) );
	$html = service_template_export( $id, function_exists( 'get_field' ) ? 'pending' : 'no-acf' );
	service_template_assert( false !== strpos( $html, 'service-pending' ) && false !== strpos( $html, 'NATIVE-SERVICE-CONTENT' ) && 'خلاصه بومی آزمون' === ahrom_sanat_service_data( $id )['intro'] && false === strpos( $html, 'service-hero-media' ), 'Unapproved content became approved/hidden or empty image appeared.' );
	$wrong = $make( 'post' ); service_template_assert( array() === ahrom_sanat_service_data( $wrong ), 'Service presentation leaked to another type.' );
	$empty = $make( 'service' ); $html = service_template_export( $empty, 'empty' );
	foreach ( array( 'service-native-body', 'class="service-section', 'class="service-projects"', 'class="service-highlights"', 'class="service-industries"', 'class="service-machinery"', 'class="service-matrix"', 'class="service-facility"', 'class="service-faq-cta"' ) as $absent ) {
		service_template_assert( false === strpos( $html, $absent ), 'Empty service produced wrapper: ' . $absent );
	}
	service_template_assert( false !== strpos( $html, 'اطلاعات در حال تکمیل' ), 'Empty service missing pending notice.' );

	if ( function_exists( 'update_field' ) ) {
		$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); service_template_assert( ! empty( $images ), 'Service CI image missing.' ); $image = $images[0]->ID; set_post_thumbnail( $id, $image );
		$set = static function ( $key, $value ) use ( $id ) { update_field( 'field_ahrom_service_' . $key, $value, $id ); };
		$set( 'content_ready', true );
		$set( 'intro', 'برش لیزر فلزات برای قطعات صنعتی، راهسازی، کشاورزی و صنعت مبل از ضخامت ۰.۰۵ تا ۲۰ میلی‌متر.' );
		$set( 'eyebrow', 'خدمات تخصصی ساخت فلزات // SRV-LASER-01' );
		$set( 'title_accent', 'لیزر فلزات' );
		$set( 'hero_badge_title', '۲ دستگاه برش لیزر فایبر' );
		$set( 'hero_badge_meta', 'برش ۰.۰۵ تا ۲۰ میلی‌متر • خم برک ۳ متری' );
		$set( 'cta', array( 'url' => 'https://example.test/contact/', 'title' => 'بررسی درخواست آزمون', 'target' => '_blank' ) );
		$set( 'highlights', array(
			array( 'value' => '۰.۰۵ تا ۲۰ میل', 'label' => 'بازه ضخامت برش‌کاری' ),
			array( 'value' => '۲ دستگاه لیزر', 'label' => 'دقت و سرعت بالا' ),
			array( 'value' => 'خم برک ۳ متری', 'label' => 'فرم‌دهی ورق فلزی' ),
			array( 'value' => 'ساخت صفر تا صد', 'label' => 'برش، خم، جوش و مونتاژ' ),
		) );
		$set( 'industries_eyebrow', '۰۱ — صنایع مشتری' );
		$set( 'industries_title', 'کدام صنایع از برش لیزر استفاده می‌کنند؟' );
		$set( 'industries_title_accent', 'برش لیزر' );
		$set( 'industries_badge', 'تک‌قطعه تا تیراژ بالا' );
		$set( 'industries', array(
			array( 'code' => 'IND-01', 'title' => 'قطعات صنعتی', 'description' => 'برش فلنج و شاسی.', 'tags' => 'فلنج، شاسی', 'image' => $image ),
			array( 'code' => 'IND-02', 'title' => 'راهسازی', 'description' => 'ورق تا ۲۰ میل.', 'tags' => 'راهسازی، براکت', 'image' => $image ),
			array( 'code' => 'IND-03', 'title' => 'کشاورزی', 'description' => 'ادوات کشاورزی.', 'tags' => 'کشاورزی', 'image' => $image ),
			array( 'code' => 'IND-04', 'title' => 'صنعت مبل', 'description' => 'قطعات ظریف از ۰.۰۵ میل.', 'tags' => 'مبل، ظریف', 'image' => $image ),
		) );
		$set( 'industries_cta_title', 'سفارش خاص دارید؟' );
		$set( 'industries_cta_text', 'مطابق نقشه یا نمونه اجرا می‌کنیم.' );
		$set( 'industries_cta_label', 'استعلام فنی' );
		$set( 'machinery_eyebrow', '۰۲ — ماشین‌آلات خط برش' );
		$set( 'machinery_title', 'تجهیزات برش لیزر و خم برک' );
		$set( 'machinery', array(
			array( 'code' => 'UNIT-01 // LASER', 'title' => '۲ دستگاه برش لیزر فایبر', 'description' => 'سرعت و دقت بالا در تحویل قطعات.', 'bullets' => "برش از ۰.۰۵ تا ۲۰ میل\nدقت طبق نقشه و نمونه", 'image' => $image, 'spec_1_label' => 'تعداد', 'spec_1_value' => '۲ دستگاه', 'spec_2_label' => 'ضخامت', 'spec_2_value' => '۰.۰۵ تا ۲۰ میل', 'spec_3_label' => 'دقت', 'spec_3_value' => 'طبق نقشه' ),
			array( 'code' => 'UNIT-02 // BRAKE', 'title' => 'دستگاه خم برک ۳ متری', 'description' => 'خم‌کاری، جوشکاری و مونتاژ کامل.', 'bullets' => "طول خم ۳ متر\nتحویل صفر تا صد", 'image' => $image, 'spec_1_label' => 'طول خم', 'spec_1_value' => '۳ متر', 'spec_2_label' => 'تکمیلی', 'spec_2_value' => 'جوش و مونتاژ', 'spec_3_label' => 'سفارش', 'spec_3_value' => 'صفر تا صد' ),
		) );
		$set( 'matrix_eyebrow', '۰۲ — جدول مشخصات' );
		$set( 'matrix_title', 'جدول متریال، ظرفیت و دقت' );
		$set( 'matrix_rows', array(
			array( 'material' => 'قطعات صنعتی', 'industries' => 'ماشین‌سازی', 'thickness' => '۰.۰۵ تا ۲۰ میل', 'precision' => 'طبق نقشه و نمونه', 'secondary_ops' => 'خم و مونتاژ' ),
			array( 'material' => 'قطعات راهسازی و کشاورزی', 'industries' => 'راهسازی و کشاورزی', 'thickness' => 'تا ۲۰ میل', 'precision' => 'طبق نقشه و نمونه', 'secondary_ops' => 'برش، خم و جوش' ),
		) );
		$set( 'pillars', array(
			array( 'title' => 'روند فعالیت', 'description' => 'از برش و خم تا جوش و مونتاژ کامل.', 'tags' => 'برش لیزر، خم ۳ متری، مونتاژ' ),
			array( 'title' => 'دقت قطعات', 'description' => 'طبق تلرانس‌های نقشه و نمونه.', 'tags' => 'تلرانس نقشه، انطباق نمونه' ),
			array( 'title' => 'صنایع مشتری', 'description' => 'صنعتی، راهسازی، کشاورزی و مبل.', 'tags' => 'صنعتی، راهسازی، کشاورزی، مبل' ),
		) );
		$set( 'facility_eyebrow', '۰۳ — تصاویر تجهیزات' );
		$set( 'facility_title', 'تصاویر دستگاه‌های برش لیزر' );
		$set( 'facility_gallery', array( $image ) );
		$set( 'facility_caption_title', 'واحد برش لیزر اهرم صنعت' );
		$set( 'facility_caption_text', 'دو دستگاه برش لیزر و خم برک ۳ متری' );
		$set( 'faq_eyebrow', '۰۵ — سوالات متداول' );
		$set( 'faq_title', 'پرسش‌های فنی برش لیزر' );
		$set( 'faqs', array(
			array( 'question' => 'بازه ضخامت برش چقدر است؟', 'answer' => 'از ۵ صدم تا ۲۰ میلی‌متر.' ),
			array( 'question' => 'آیا خم‌کاری و مونتاژ هم انجام می‌شود؟', 'answer' => 'بله، از صفر تا صد انجام می‌شود.' ),
		) );
		$set( 'cta_eyebrow', 'واحد فنی اهرم صنعت' );
		$set( 'cta_title', 'نقشه یا نمونه قطعه دارید؟' );
		$set( 'cta_text', 'برای استعلام برش لیزر و ساخت کامل با ما تماس بگیرید.' );
		$set( 'cta_button_label', 'ثبت درخواست و ارسال نقشه' );

		$projects = array(); for ( $i = 1; $i <= 4; $i++ ) { $projects[] = $make( 'project', array( 'post_title' => 'پرونده نمونه آزمون ' . $i ) ); }
		$draft = $make( 'project', array( 'post_status' => 'draft' ) ); $locked = $make( 'project', array( 'post_password' => 'ci-secret' ) );
		$set( 'related_projects', array( $wrong, $draft, $locked, $projects[2], $projects[0], $projects[2], $projects[1], $projects[3] ) );
		$rows = array( array(), array( 'title' => 'شرح فرآیند نمونه آزمون', 'body' => '<p>متن بخش آزمایشی اول</p>', 'image' => $image ), array( 'title' => 'الزامات نمونه آزمون', 'body' => '<p>متن بخش آزمایشی دوم</p>', 'image' => $image ), array( 'title' => 'بخش متنی بدون تصویر', 'body' => '<ul><li>آیتم آزمایشی</li></ul>', 'image' => 0 ) );
		$set( 'sections', $rows );

		$data = ahrom_sanat_service_data( $id );
		service_template_assert( $data['ready'] && 4 === count( $data['highlights'] ) && 4 === count( $data['industries'] ) && 2 === count( $data['machinery'] ) && 2 === count( $data['matrix_rows'] ) && 3 === count( $data['pillars'] ) && 1 === count( $data['facility_gallery'] ) && 2 === count( $data['faqs'] ) && 3 === count( $data['sections'] ) && array( $projects[2], $projects[0], $projects[1] ) === $data['projects'], 'Service Phase 2 data parsing or guards failed.' );

		$html = service_template_export( $id, 'rich' );
		service_template_assert( false === strpos( $html, 'class="service-pending"' ) && 4 === substr_count( $html, 'class="service-tool-chip"' ) && 4 === preg_match_all( '/<article class="service-ind-card(?: |")/', $html ) && false !== strpos( $html, 'class="service-ind-strip"' ) && 2 === preg_match_all( '/<article class="service-machine-chapter(?: |")/', $html ) && 3 === substr_count( $html, 'class="service-pillar-box"' ) && 2 === substr_count( $html, 'class="service-faq-item"' ) && false !== strpos( $html, 'class="service-cta-panel"' ) && 3 === substr_count( $html, 'class="project-card"' ) && 3 === preg_match_all( '/<section class="service-section(?: |")/', $html ) && false !== strpos( $html, '<span>لیزر فلزات</span>' ) && false !== strpos( $html, 'srcset=' ), 'Ready Phase 2 service presentation failed.' );

		// Keep the service route as draft, so isolated menu/readiness tests remain unchanged.
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); $keep = array_merge( array( $id ), array_slice( $projects, 0, 3 ) ); file_put_contents( ABSPATH . 'service-template-route-ci.json', wp_json_encode( array( 'id' => $id ) ) );

		// Destructive state tests on a separate service.
		$test = $make( 'service', array( 'post_content' => '<p>Native service</p>' ) );
		add_shortcode( 'service_ci_probe', static function () use ( &$shortcodes ) { $shortcodes++; return 'SHORTCODE-EXECUTED'; } );
		update_field( 'field_ahrom_service_sections', array( array( 'field_ahrom_service_section_title' => 'عنوان با کلید خام', 'field_ahrom_service_section_body' => '<p>RAW-KEY-BODY</p>', 'field_ahrom_service_section_image' => $image ), array( 'title' => '<script>alert(1)</script><b>عنوان امن</b>', 'body' => '<script>alert(1)</script><p onclick="alert(1)">متن امن [service_ci_probe]</p>', 'image' => $wrong ), array( 'title' => '', 'body' => '<p> </p>', 'image' => 0 ) ), $test );
		$data = ahrom_sanat_service_data( $test ); service_template_assert( 2 === count( $data['sections'] ) && false !== strpos( $data['sections'][0]['html'], 'RAW-KEY-BODY' ) && 0 === $shortcodes && false === strpos( $data['sections'][1]['html'], '<script' ) && false === strpos( $data['sections'][1]['html'], 'onclick' ) && ! $data['sections'][1]['image'], 'Raw keys/escaping/shortcode boundary failed.' );
		update_field( 'field_ahrom_service_cta', array( 'url' => 'javascript:alert(1)', 'title' => 'bad', 'target' => '_blank' ), $test ); service_template_assert( ! ahrom_sanat_service_data( $test )['cta'], 'Unsafe CTA accepted.' );
		wp_update_post( array( 'ID' => $test, 'post_password' => 'ci-secret', 'post_excerpt' => 'SECRET-EXCERPT' ) ); set_post_thumbnail( $test, $image ); $html = service_template_export( $test, 'locked' ); service_template_assert( false !== strpos( $html, 'post-password-form' ) && false === strpos( $html, 'SECRET-EXCERPT' ) && false === strpos( $html, 'RAW-KEY-BODY' ) && false === strpos( $html, 'service-hero-media' ) && false === strpos( $html, 'class="service-pending"' ), 'Locked service leaked presentation data.' );
		remove_shortcode( 'service_ci_probe' ); echo "Service Phase 2 raw-array contract tested with Free ACF; Pro persistence is a separate host check.\n";
	}
	echo "Service template: readiness/native content, Phase 2 Day-Petrol bands, optional rows/CTA, selected public projects, escaping and empty/locked/no-ACF states passed.\n";
} finally {
	foreach ( $ids as $id ) { if ( ! in_array( $id, $keep, true ) ) { wp_delete_post( $id, true ); } }
	list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $saved;
}
