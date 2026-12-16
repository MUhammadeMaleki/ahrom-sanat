<?php
/** One-time setup of the user-approved second service. Never overwrite subsequent editor changes. */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_maybe_seed_machining_service() {
	if ( get_option( 'ahrom_sanat_machining_seed_version' ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
	if ( 'muhammademaleki.ir' !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || ! post_type_exists( 'service' ) || ! function_exists( 'update_field' ) || ! function_exists( 'acf_get_field_type' ) || ! acf_get_field_type( 'repeater' ) || ! acf_get_field( 'field_ahrom_service_industries' ) ) { return; }
	$lock = 'ahrom_sanat_machining_seed_lock';
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( (int) get_option( $lock ) < time() - 300 ) { delete_option( $lock ); }
		return;
	}
	try {
		$existing = get_page_by_path( 'heavy-machining', OBJECT, 'service' );
		if ( $existing && ! get_post_meta( $existing->ID, '_ahrom_machining_seed', true ) ) { return; }
		$images = array();
		$assets = array(
			'drum' => array( 'machining-drum.webp', 'تراشکاری درام و قطعات استوانه‌ای' ),
			'diameter' => array( 'machining-large-diameter.webp', 'نمای تراشکاری قطعه با قطر بزرگ' ),
			'roller' => array( 'machining-roller.webp', 'نمای ماشین‌کاری قطعه استوانه‌ای و غلتک' ),
			'lathe' => array( 'machining-lathe.webp', 'نمای دستگاه تراش و قطعه نصب‌شده' ),
		);
		foreach ( $assets as $name => $asset ) {
			$images[$name] = ahrom_sanat_seed_import_image( '/assets/images/services/' . $asset[0], $asset[1], $asset[1] . ' — تصویر ارائه‌شده برای معرفی خدمات', 'machining-' . $name );
			if ( ! $images[$name] ) { return; } // Retry later if the deployment/media import is incomplete.
		}
		$title = 'سنگین‌تراشی، تراشکاری و فرز CNC';
		$intro = 'تراشکاری قطعات صنعتی، راهسازی و کشاورزی؛ ساخت غلتک، وینچ و درام و قطعات صنایع پالایشگاهی، پتروشیمی و ذوب فولاد. سنگین‌تراشی تا قطر ۱۴۰۰ میلی‌متر در طول‌های ۳ و ۴ متر، همراه با تراش منوال، تراش CNC و فرز CNC؛ طراحی و ساخت طبق نقشه یا نمونه و مهندسی معکوس قطعات.';
		$id = $existing ? $existing->ID : wp_insert_post( array( 'post_type' => 'service', 'post_status' => 'draft', 'post_name' => 'heavy-machining', 'post_title' => $title, 'post_excerpt' => $intro, 'post_content' => '' ), true );
		if ( is_wp_error( $id ) || ! $id ) { return; }
		update_post_meta( $id, '_ahrom_machining_seed', '1' );
		$contact = ahrom_sanat_contact_url();
		$fields = array(
			'eyebrow' => 'خدمات تخصصی ماشین‌کاری // SRV-MACHINING-02',
			'title_accent' => 'سنگین‌تراشی',
			'intro' => $intro,
			'cta' => array( 'url' => $contact, 'title' => 'ارسال نقشه و بررسی قطعه', 'target' => '' ),
			'hero_badge_title' => 'سنگین‌تراشی تا قطر ۱۴۰۰ میلی‌متر',
			'hero_badge_meta' => 'طول‌های ۳ و ۴ متر • ساخت طبق نقشه یا نمونه',
			'highlights' => array(
				array( 'value' => 'قطر تا ۱۴۰۰ میلی‌متر', 'label' => 'ظرفیت سنگین‌تراشی' ),
				array( 'value' => 'طول‌های ۳ و ۴ متر', 'label' => 'ابعاد طولی سنگین‌تراشی' ),
				array( 'value' => 'تراش و فرز CNC', 'label' => 'در کنار تراشکاری منوال' ),
				array( 'value' => 'نقشه یا نمونه', 'label' => 'طراحی، ساخت و مهندسی معکوس' ),
			),
			'industries_eyebrow' => '۰۱ — صنایع هدف و کاربرد قطعات',
			'industries_title' => 'خدمات ماشین‌کاری برای صنایع و قطعات مختلف',
			'industries_title_accent' => 'ماشین‌کاری',
			'industries_intro' => 'از قطعات صنعتی و ماشین‌آلات راهسازی و کشاورزی تا قطعات موردنیاز پالایشگاه، پتروشیمی و صنایع ذوب فولاد؛ طراحی و ساخت بر اساس نقشه یا نمونهٔ قطعه.',
			'industries_badge' => 'غلتک، وینچ و درام • ساخت طبق نقشه و نمونه',
			'industries' => array(
				array( 'code' => 'IND-01', 'title' => 'قطعات صنعتی و تجهیزات انتقال', 'description' => 'ساخت غلتک، وینچ، درام و قطعات صنعتی بر اساس نقشه یا نمونهٔ کار.', 'tags' => 'غلتک، وینچ، درام', 'image' => $images['drum'] ),
				array( 'code' => 'IND-02', 'title' => 'ماشین‌آلات راهسازی', 'description' => 'تراشکاری و ساخت قطعات موردنیاز ماشین‌آلات راهسازی با بررسی نقشه و ابعاد قطعه.', 'tags' => 'تراشکاری، ساخت از نمونه', 'image' => $images['diameter'] ),
				array( 'code' => 'IND-03', 'title' => 'ادوات و ماشین‌آلات کشاورزی', 'description' => 'طراحی و ساخت قطعات کشاورزی بر اساس نقشه یا نمونه و مهندسی معکوس قطعات.', 'tags' => 'قطعات کشاورزی، مهندسی معکوس', 'image' => $images['roller'] ),
				array( 'code' => 'IND-04', 'title' => 'پالایشگاه، پتروشیمی و ذوب فولاد', 'description' => 'ساخت قطعات موردنیاز این صنایع بر اساس مشخصات فنی و نقشهٔ سفارش.', 'tags' => 'قطعات صنعتی، ساخت سفارشی', 'image' => $images['lathe'] ),
			),
			'industries_cta_title' => 'قطعه‌ای برای ساخت یا بازطراحی دارید؟',
			'industries_cta_text' => 'نقشه، تصویر و مشخصات نمونه را برای بررسی اولیه ارسال کنید. روش ارسال از طریق اپلیکیشن را با واحد فنی هماهنگ کنید.',
			'industries_cta_label' => 'هماهنگی و ارسال نقشه',
			'machinery_eyebrow' => '۰۲ — فرآیندهای ماشین‌کاری و ظرفیت اجرا',
			'machinery_title' => 'سنگین‌تراشی و ساخت قطعات طبق نقشه و نمونه',
			'machinery_intro' => 'تراشکاری منوال، تراش CNC و فرز CNC در کنار سنگین‌تراشی برای ساخت قطعات صنعتی به کار گرفته می‌شوند. ظرفیت قطر و طول اعلام‌شده مربوط به سنگین‌تراشی است؛ انتخاب فرآیند و امکان اجرای هر قطعه پس از بررسی مشخصات آن تعیین می‌شود.',
			'machinery' => array(
				array( 'code' => 'UNIT-01 // HEAVY TURNING', 'title' => 'سنگین‌تراشی تا قطر ۱۴۰۰ میلی‌متر', 'description' => 'تراشکاری قطعات بزرگ تا قطر ۱۴۰۰ میلی‌متر در طول‌های ۳ و ۴ متر. امکان اجرای ترکیب قطر و طول هر سفارش پس از بررسی هندسه، نقشه و شرایط قطعه مشخص می‌شود.', 'bullets' => "سنگین‌تراشی قطعات صنعتی\nظرفیت قطر تا ۱۴۰۰ میلی‌متر\nطول‌های ۳ و ۴ متر بر اساس شرایط سفارش", 'image' => $images['lathe'], 'spec_1_label' => 'قطر سنگین‌تراشی', 'spec_1_value' => 'تا ۱۴۰۰ میلی‌متر', 'spec_2_label' => 'طول قطعه', 'spec_2_value' => '۳ و ۴ متر', 'spec_3_label' => 'مبنای بررسی', 'spec_3_value' => 'نقشه و مشخصات قطعه' ),
				array( 'code' => 'UNIT-02 // CUSTOM PARTS', 'title' => 'ساخت غلتک، وینچ، درام و قطعات سفارشی', 'description' => 'طراحی و ساخت قطعات طبق نقشه و نمونهٔ کار، همراه با امکان مهندسی معکوس قطعات. تراش منوال، تراش CNC و فرز CNC بر اساس نیاز هر سفارش انتخاب می‌شوند.', 'bullets' => "ساخت غلتک، وینچ و درام\nساخت قطعات صنعتی، راهسازی و کشاورزی\nطراحی و ساخت بر اساس نقشه یا نمونه", 'image' => $images['roller'], 'spec_1_label' => 'انواع ماشین‌کاری', 'spec_1_value' => 'تراش منوال، تراش و فرز CNC', 'spec_2_label' => 'اطلاعات ورودی', 'spec_2_value' => 'نقشه یا قطعهٔ نمونه', 'spec_3_label' => 'خدمت تکمیلی', 'spec_3_value' => 'طراحی و مهندسی معکوس' ),
			),
			'matrix_eyebrow' => '۰۳ — دامنه خدمات و اطلاعات موردنیاز سفارش',
			'matrix_title' => 'ظرفیت سنگین‌تراشی و مبنای بررسی ماشین‌کاری',
			'matrix_rows' => array(
				array( 'material' => 'سنگین‌تراشی قطعات بزرگ', 'industries' => 'صنعتی، راهسازی و کشاورزی', 'thickness' => 'قطر تا ۱۴۰۰ میلی‌متر؛ طول‌های ۳ و ۴ متر', 'precision' => 'نیازمند بررسی نقشه', 'secondary_ops' => 'ساخت طبق نقشه یا نمونه' ),
				array( 'material' => 'تراشکاری منوال', 'industries' => 'قطعات و تجهیزات صنعتی', 'thickness' => 'متناسب با مشخصات قطعه', 'precision' => 'پس از بررسی نیاز سفارش', 'secondary_ops' => 'طراحی و ساخت از نمونه' ),
				array( 'material' => 'تراش CNC و فرز CNC', 'industries' => 'صنایع مختلف و قطعات سفارشی', 'thickness' => 'پس از بررسی نقشه اعلام می‌شود', 'precision' => 'پس از بررسی نیاز سفارش', 'secondary_ops' => 'مهندسی معکوس قطعات' ),
				array( 'material' => 'غلتک، وینچ و درام', 'industries' => 'صنعتی، پالایشگاه، پتروشیمی و ذوب فولاد', 'thickness' => 'طبق ابعاد و نقشهٔ سفارش', 'precision' => 'پس از بررسی نیاز سفارش', 'secondary_ops' => 'طراحی و ساخت قطعه' ),
			),
			'pillars' => array(
				array( 'title' => 'ارسال نقشه و نمونه', 'description' => 'برای شروع، نقشه و مشخصات قطعه یا اطلاعات نمونهٔ کار را از طریق اپلیکیشنِ هماهنگ‌شده با واحد فنی ارسال کنید. بررسی نمونهٔ فیزیکی نیز با هماهنگی انجام می‌شود.', 'tags' => 'ارسال نقشه، تصویر نمونه، هماهنگی فنی' ),
				array( 'title' => 'طراحی و مهندسی معکوس', 'description' => 'در سفارش‌های مبتنی بر نمونه، طراحی و ساخت قطعه بر اساس بررسی نمونه و نیاز کاربردی آن انجام می‌شود.', 'tags' => 'ساخت از نمونه، طراحی قطعه، مهندسی معکوس' ),
				array( 'title' => 'انتخاب فرآیند متناسب با قطعه', 'description' => 'سنگین‌تراشی، تراش منوال، تراش CNC یا فرز CNC بر اساس شکل قطعه و نیاز سفارش انتخاب می‌شوند. جزئیات فنی و زمان اجرا پس از بررسی اعلام می‌شود.', 'tags' => 'تراش منوال، تراش CNC، فرز CNC' ),
			),
			'facility_eyebrow' => '۰۴ — گالری معرفی ماشین‌کاری',
			'facility_title' => 'تصاویر معرفی تراشکاری و قطعات صنعتی',
			'facility_gallery' => array( $images['drum'], $images['diameter'], $images['lathe'] ),
			'facility_caption_title' => 'سنگین‌تراشی و ساخت قطعه — اهرم صنعت',
			'facility_caption_text' => 'تصاویر ارسالی برای معرفی خدمت؛ مشخصات هر سفارش بر اساس نقشه و نمونه بررسی می‌شود.',
			'faq_eyebrow' => '۰۵ — پرسش‌های متداول سفارش ماشین‌کاری',
			'faq_title' => 'پیش از ارسال سفارش تراشکاری چه بدانیم؟',
			'faqs' => array(
				array( 'question' => 'ظرفیت سنگین‌تراشی چقدر است؟', 'answer' => 'ظرفیت اعلام‌شده تا قطر ۱۴۰۰ میلی‌متر در طول‌های ۳ و ۴ متر است. امکان اجرای هم‌زمان ابعاد و جزئیات هر قطعه پس از بررسی نقشه و شرایط سفارش تأیید می‌شود.' ),
				array( 'question' => 'چه فرآیندهایی برای ساخت قطعه ارائه می‌شود؟', 'answer' => 'سنگین‌تراشی، تراشکاری منوال، تراش CNC و فرز CNC؛ انتخاب فرآیند مناسب و مشخصات اجرایی بر اساس نقشه و نیاز قطعه انجام می‌شود.' ),
				array( 'question' => 'اگر نقشه نداشته باشیم، ساخت از روی نمونه ممکن است؟', 'answer' => 'بله؛ طراحی و ساخت بر اساس نمونهٔ کار و مهندسی معکوس قطعات از خدمات این بخش است. ابتدا اطلاعات نمونه را برای بررسی ارسال کنید.' ),
				array( 'question' => 'چگونه نقشه یا اطلاعات نمونه را ارسال کنیم؟', 'answer' => 'از صفحهٔ تماس با واحد فنی هماهنگ کنید تا نقشه، تصویر و مشخصات نمونه را از طریق اپلیکیشن موردتوافق ارسال کنید. برای تحویل نمونهٔ فیزیکی نیز هماهنگی قبلی لازم است.' ),
			),
			'cta_eyebrow' => 'واحد فنی و فروش اهرم صنعت',
			'cta_title' => 'برای ساخت قطعهٔ صنعتی، نقشه یا نمونه دارید؟',
			'cta_text' => 'ابعاد، نقشه و اطلاعات نمونهٔ قطعه را ارسال کنید تا امکان سنگین‌تراشی، تراش یا فرز CNC و مراحل طراحی و ساخت بررسی شود.',
			'cta_button_label' => 'هماهنگی و ارسال نقشه یا نمونه',
		);
		foreach ( $fields as $name => $value ) { update_field( 'field_ahrom_service_' . $name, $value, $id ); }
		set_post_thumbnail( $id, $images['roller'] );
		// Check real Pro persistence before publishing; leave an incomplete setup as draft.
		$rows = get_field( 'service_industries', $id );
		if ( ! is_array( $rows ) || 4 !== count( $rows ) || ! get_post_thumbnail_id( $id ) || $intro !== get_field( 'service_intro', $id ) ) { return; }
		update_field( 'field_ahrom_service_content_ready', 1, $id );
		$published = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true );
		if ( is_wp_error( $published ) ) { return; }
		$front = (int) get_option( 'page_on_front' );
		if ( $front ) {
			$departments = get_field( 'home_departments', $front );
			$departments = is_array( $departments ) ? $departments : array();
			$department = is_array( $departments['department_2'] ?? null ) ? $departments['department_2'] : array();
			if ( empty( $department['service'] ) || (int) $department['service'] === (int) $id ) {
				add_option( 'ahrom_sanat_department_2_before_machining', $department, '', false );
				$departments['department_2'] = array_merge( $department, array(
					'code' => 'DEPARTMENT // 02', 'eyebrow' => 'HEAVY TURNING & CNC MACHINING', 'title' => 'دپارتمان ۰۲: سنگین‌تراشی و ماشین‌کاری CNC', 'description' => $intro, 'processes' => 'سنگین‌تراشی • تراش منوال و CNC • فرز CNC • مهندسی معکوس', 'image' => $images['roller'],
					'spec_1' => array( 'label' => 'قطر سنگین‌تراشی', 'value' => 'تا ۱۴۰۰ میلی‌متر' ), 'spec_2' => array( 'label' => 'طول سنگین‌تراشی', 'value' => '۳ و ۴ متر' ), 'spec_3' => array( 'label' => 'مبنای ساخت', 'value' => 'نقشه یا نمونه' ),
					'service' => $id, 'service_ready' => 1, 'link_label' => 'ورود به صفحه تخصصی ماشین‌کاری',
				) );
				update_field( 'field_ahrom_home_departments', $departments, $front );
			}
		}
		flush_rewrite_rules( false );
		update_option( 'ahrom_sanat_machining_seed_version', '1', false );
	} finally {
		delete_option( $lock );
	}
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_seed_machining_service', 21 );

/** Replace only the four industry illustrations once; retain all editorial content. */
function ahrom_sanat_maybe_update_machining_industry_photos() {
	$version = 'ahrom_sanat_machining_industry_photos_version';
	if ( get_option( $version ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
	if ( 'muhammademaleki.ir' !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || ! function_exists( 'update_field' ) || ! function_exists( 'acf_get_field_type' ) || ! acf_get_field_type( 'repeater' ) ) { return; }
	$post = get_page_by_path( 'heavy-machining', OBJECT, 'service' );
	if ( ! $post || ! get_post_meta( $post->ID, '_ahrom_machining_seed', true ) ) { return; }
	$lock = $version . '_lock';
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( (int) get_option( $lock ) < time() - 300 ) { delete_option( $lock ); }
		return;
	}
	try {
		$assets = array(
			'IND-01' => array( 'industrial', 'تجهیزات و قطعات صنعتی' ),
			'IND-02' => array( 'construction', 'ماشین‌آلات راهسازی و بیل مکانیکی' ),
			'IND-03' => array( 'agriculture', 'ماشین‌آلات برداشت محصولات کشاورزی' ),
			'IND-04' => array( 'refinery', 'تأسیسات پالایشگاهی و پتروشیمی' ),
		);
		$rows = get_field( 'service_industries', $post->ID );
		if ( ! is_array( $rows ) || 4 !== count( $rows ) || count( array_unique( array_column( $rows, 'code' ) ) ) !== 4 || array_diff( array_keys( $assets ), array_column( $rows, 'code' ) ) ) { return; }
		$images = array();
		foreach ( $assets as $code => $asset ) {
			$slug = 'machining-industry-' . $asset[0];
			$images[$code] = ahrom_sanat_seed_import_image( '/assets/images/services/' . $slug . '.webp', $asset[1], $asset[1] . ' — تصویر آرشیوی برای معرفی حوزهٔ کاربرد، نه نمونه‌کار کارگاه', $slug );
			if ( ! $images[$code] ) { return; }
		}
		add_option( 'ahrom_sanat_machining_industry_photos_before', $rows, '', false );
		foreach ( $rows as &$row ) { $row['image'] = $images[$row['code']]; }
		unset( $row );
		update_field( 'field_ahrom_service_industries', $rows, $post->ID );
		$saved = get_field( 'service_industries', $post->ID );
		if ( ! is_array( $saved ) || count( $saved ) !== count( $rows ) ) { return; }
		foreach ( $saved as $row ) {
			if ( ! isset( $images[$row['code']] ) || (int) $row['image'] !== (int) $images[$row['code']] ) { return; }
		}
		update_option( $version, '1', false );
	} finally {
		delete_option( $lock );
	}
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_update_machining_industry_photos', 22 );
