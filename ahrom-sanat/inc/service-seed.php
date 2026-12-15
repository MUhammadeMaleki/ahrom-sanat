<?php
/** One-time idempotent live-host setup for Service 1 (Laser Cutting). Skipped in WP-CLI/CI. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

/** Import a bundled theme image into the native WordPress Media Library once. */
function ahrom_sanat_seed_import_image( $relative_path, $title, $alt, $slug ) {
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_ahrom_seed_asset',
			'meta_value'     => $slug,
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $existing ) && wp_attachment_is_image( $existing[0] ) ) {
		return (int) $existing[0];
	}
	$source = get_theme_file_path( $relative_path );
	if ( ! is_file( $source ) || ! is_readable( $source ) ) {
		return 0;
	}
	$bytes = file_get_contents( $source );
	if ( false === $bytes ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$upload = wp_upload_bits( basename( $source ), null, $bytes );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return 0;
	}
	$filetype = wp_check_filetype( basename( $upload['file'] ), null );
	$att_id   = wp_insert_attachment(
		array(
			'post_mime_type' => $filetype['type'] ? $filetype['type'] : 'image/jpeg',
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	if ( is_wp_error( $att_id ) || ! $att_id ) {
		return 0;
	}
	$meta = wp_generate_attachment_metadata( $att_id, $upload['file'] );
	if ( is_array( $meta ) ) {
		wp_update_attachment_metadata( $att_id, $meta );
	}
	update_post_meta( $att_id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $att_id, '_ahrom_seed_asset', $slug );
	return (int) $att_id;
}

/** Seed Service 1 (Laser Cutting) once on live/staging hosts after ACF and CPTs load. */
function ahrom_sanat_maybe_seed_laser_service() {
	$version = '2';
	$current = (string) get_option( 'ahrom_sanat_laser_service_seed_version', '' );
	if ( $version === $current ) {
		return;
	}
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! is_string( $host ) || in_array( $host, array( '127.0.0.1', 'localhost', '' ), true ) ) {
		return;
	}
	if ( ! post_type_exists( 'service' ) || ! function_exists( 'update_field' ) ) {
		return;
	}
	if ( get_transient( 'ahrom_sanat_laser_seed_lock' ) ) {
		return;
	}
	set_transient( 'ahrom_sanat_laser_seed_lock', '1', 60 );

	$img_ind_industrial = ahrom_sanat_seed_import_image(
		'/assets/images/services/ind-industrial-parts.jpg',
		'برش لیزر قطعات صنعتی و ماشین‌سازی',
		'فلنج‌ها، پلیت‌ها و قطعات فلزی برش‌خورده با لیزر برای صنایع و ماشین‌سازی',
		'ind-industrial-parts'
	);
	$img_ind_road = ahrom_sanat_seed_import_image(
		'/assets/images/services/ind-road-construction.jpg',
		'برش لیزر قطعات ماشین‌آلات راهسازی و سنگین',
		'پلیت‌های ضخیم و اتصالات فولادی ماشین‌آلات راهسازی برش‌خورده با لیزر',
		'ind-road-construction'
	);
	$img_ind_agri = ahrom_sanat_seed_import_image(
		'/assets/images/services/ind-agriculture.jpg',
		'برش لیزر و خم‌کاری قطعات ادوات کشاورزی',
		'شاسی و قطعات فولادی ادوات و ماشین‌آلات کشاورزی تولیدشده در اهرم صنعت',
		'ind-agriculture'
	);
	$img_ind_furniture = ahrom_sanat_seed_import_image(
		'/assets/images/services/ind-furniture-metal.jpg',
		'برش لیزر قطعات صنعت مبلمان و فلزات ظریف',
		'فریم‌های فلزی مبلمان و پنل‌های ظریف برش‌خورده با لیزر در اهرم صنعت',
		'ind-furniture-metal'
	);

	$industries_fields = array(
		'field_ahrom_service_industries_eyebrow'      => '۰۱ — صنایع مشتری و حوزه‌های کاربرد',
		'field_ahrom_service_industries_title'        => 'کدام صنایع از خدمات برش لیزر اهرم صنعت استفاده می‌کنند؟',
		'field_ahrom_service_industries_title_accent' => 'برش لیزر',
		'field_ahrom_service_industries_intro'        => 'برش دقیق فلزات از ضخامت ۰.۰۵ تا ۲۰ میلی‌متر همراه با خم برک ۳ متری، جوش و مونتاژ کامل برای حوزه‌های تخصصی صنعت.',
		'field_ahrom_service_industries_badge'        => 'تک‌قطعه تا تیراژ بالا • مطابق نقشه و نمونه',
		'field_ahrom_service_industries'              => array(
			array(
				'code'        => 'IND-01',
				'title'       => 'قطعات صنعتی و ماشین‌سازی',
				'description' => 'برش فلنج، پلیت، شاسی و بدنه خطوط تولید دقیقاً طبق تلرانس نقشه.',
				'tags'        => 'فلنج و پلیت، شاسی صنعتی',
				'image'       => $img_ind_industrial,
			),
			array(
				'code'        => 'IND-02',
				'title'       => 'ماشین‌آلات راهسازی و سنگین',
				'description' => 'برش ورق‌های ضخیم تا ۲۰ میل، براکت‌ها و اتصالات سنگین همراه با جوش.',
				'tags'        => 'ورق تا ۲۰ میل، اتصالات سنگین',
				'image'       => $img_ind_road,
			),
			array(
				'code'        => 'IND-03',
				'title'       => 'ادوات و ماشین‌آلات کشاورزی',
				'description' => 'ساخت شاسی، کاور و قطعات یدکی ادوات کشاورزی مطابق نقشه یا نمونه.',
				'tags'        => 'شاسی ادوات، تولید از نمونه',
				'image'       => $img_ind_agri,
			),
			array(
				'code'        => 'IND-04',
				'title'       => 'صنعت مبلمان و قطعات ظریف',
				'description' => 'برش تمیز ورق‌های ظریف از ۰.۰۵ میل برای پایه‌ها، یراق و پنل‌های دکوراتیو.',
				'tags'        => 'از ۰.۰۵ میل، پایه و دکوراتیو',
				'image'       => $img_ind_furniture,
			),
		),
		'field_ahrom_service_industries_cta_title'    => 'صنعت یا قطعهٔ خاص دیگری مدنظر دارید؟',
		'field_ahrom_service_industries_cta_text'     => 'تابلو برق، سازه‌های فلزی و هر نوع سفارش اختصاصی دیگر را مطابق نقشه یا نمونه از صفر تا صد اجرا می‌کنیم.',
		'field_ahrom_service_industries_cta_label'    => 'استعلام و ارسال نقشه',
		'field_ahrom_service_machinery_eyebrow'       => '۰۲ — تجهیزات و ماشین‌آلات خط برش و فرم‌دهی',
		'field_ahrom_service_matrix_eyebrow'          => '۰۳ — ظرفیت متریال‌ها، روند فعالیت و صنایع مشتری',
		'field_ahrom_service_facility_eyebrow'        => '۰۴ — تصاویر خط برش لیزر و تجهیزات کارگاه',
		'field_ahrom_service_faq_eyebrow'             => '۰۶ — سوالات متداول فنی',
	);

	// Incremental v1 -> v2 upgrade: only add the new photo-based industries section without overwriting edits.
	if ( '1' === $current ) {
		$existing_svc = get_page_by_path( 'laser-cutting', OBJECT, 'service' );
		if ( $existing_svc && 'service' === $existing_svc->post_type ) {
			foreach ( $industries_fields as $key => $value ) {
				update_field( $key, $value, $existing_svc->ID );
			}
			update_option( 'ahrom_sanat_laser_service_seed_version', $version, false );
		}
		delete_transient( 'ahrom_sanat_laser_seed_lock' );
		return;
	}

	$img_hero    = ahrom_sanat_seed_import_image(
		'/assets/images/services/laser-hero-action.jpg',
		'برش لیزر فلزات در مجموعه اهرم صنعت',
		'دستگاه برش لیزر فایبر اهرم صنعت در حال برش دقیق ورق فلزی',
		'laser-hero-action'
	);
	$img_hall    = ahrom_sanat_seed_import_image(
		'/assets/images/services/laser-two-machines.jpg',
		'دو دستگاه برش لیزر فایبر اهرم صنعت',
		'دو دستگاه برش لیزر فایبر صنعتی مستقر در کارگاه اهرم صنعت',
		'laser-two-machines'
	);
	$img_closeup = ahrom_sanat_seed_import_image(
		'/assets/images/services/laser-cutting-closeup.jpg',
		'نمای نزدیک برش لیزر دقیق قطعات فلزی',
		'نمای نزدیک هد دستگاه برش لیزر هنگام برش دقیق قطعه فلزی در اهرم صنعت',
		'laser-cutting-closeup'
	);

	$existing = get_page_by_path( 'laser-cutting', OBJECT, 'service' );
	if ( $existing && 'service' === $existing->post_type ) {
		$service_id = (int) $existing->ID;
		if ( 'publish' !== $existing->post_status ) {
			wp_update_post( array( 'ID' => $service_id, 'post_status' => 'publish' ) );
		}
	} else {
		$service_id = wp_insert_post(
			array(
				'post_type'    => 'service',
				'post_status'  => 'publish',
				'post_name'    => 'laser-cutting',
				'post_title'   => 'برش لیزر فلزات و فرم‌دهی ورق',
				'post_excerpt' => 'برش لیزر فلزات برای قطعات صنعتی، راهسازی، کشاورزی و صنعت مبل با ضخامت ۰.۰۵ تا ۲۰ میلی‌متر، خم برک ۳ متری و ساخت صفر تا صد.',
				'post_content' => '',
			),
			true
		);
	}
	if ( is_wp_error( $service_id ) || ! $service_id ) {
		delete_transient( 'ahrom_sanat_laser_seed_lock' );
		return;
	}

	if ( $img_hero ) {
		set_post_thumbnail( $service_id, $img_hero );
	}

	$contact_url = ahrom_sanat_contact_url();
	$projects    = get_posts(
		array(
			'post_type'      => 'project',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
		)
	);

	$fields = array(
		'field_ahrom_service_content_ready'          => 1,
		'field_ahrom_service_eyebrow'                => 'خدمات تخصصی ساخت فلزات // کد خدمت: SRV-LASER-01',
		'field_ahrom_service_title_accent'           => 'لیزر فلزات',
		'field_ahrom_service_intro'                  => 'برش لیزر فلزات برای قطعات صنعتی، ماشین‌آلات راهسازی، ادوات کشاورزی، صنعت مبل و سفارش‌های خاص — با دقت مطابق تلرانس‌های نقشه و نمونه و اجرای کامل از برش‌کاری و خم‌کاری تا جوش و مونتاژ صفر تا صد.',
		'field_ahrom_service_cta'                    => array(
			'url'    => $contact_url,
			'title'  => 'ارسال نقشه و شروع همکاری',
			'target' => '',
		),
		'field_ahrom_service_hero_badge_title'       => '۲ دستگاه برش لیزر فایبر',
		'field_ahrom_service_hero_badge_meta'        => 'برش ۰.۰۵ تا ۲۰ میلی‌متر • خم برک ۳ متری',
		'field_ahrom_service_highlights'             => array(
			array( 'value' => '۰.۰۵ تا ۲۰ میل', 'label' => 'بازه ضخامت برش‌کاری فلزات' ),
			array( 'value' => '۲ دستگاه لیزر', 'label' => 'دقت و سرعت بالا در تحویل قطعات' ),
			array( 'value' => 'خم برک ۳ متری', 'label' => 'فرم‌دهی دقیق ورق پس از برش' ),
			array( 'value' => 'ساخت صفر تا صد', 'label' => 'برش، خم، جوش و مونتاژ کامل' ),
		),
		'field_ahrom_service_machinery_eyebrow'      => '۰۱ — تجهیزات و ماشین‌آلات خط برش و فرم‌دهی',
		'field_ahrom_service_machinery_title'        => 'ماشین‌آلات مستقر در واحد برش لیزر و خم‌کاری اهرم صنعت',
		'field_ahrom_service_machinery_intro'        => 'بهره‌گیری هم‌زمان از دو دستگاه برش لیزر دقیق و پرسرعت در کنار دستگاه خم برک ۳ متری، امکان اجرای سریع سفارش‌ها و ساخت کامل قطعات را از مرحله برش تا مونتاژ نهایی فراهم کرده است.',
		'field_ahrom_service_machinery'              => array(
			array(
				'code'         => 'UNIT-01 // FIBER LASER ×2',
				'title'        => '۲ دستگاه برش لیزر فایبر صنعتی',
				'description'  => 'دو دستگاه برش لیزر فعال با دقت و سرعت بالا در تحویل قطعات فلزی؛ مناسب برش ورق‌های بسیار ظریف از ضخامت ۵ صدم میلی‌متر تا ورق‌های ضخیم ۲۰ میلی‌متری برای صنایع مختلف.',
				'bullets'      => "برش‌کاری دقیق فلزات از ضخامت ۰.۰۵ میلی‌متر (۵ صدم) تا ۲۰ میلی‌متر\nدقت قطعات کاملاً مطابق تلرانس‌های نقشه فنی و قطعه نمونه کارفرما\nسرعت بالای تحویل قطعات با فعالیت هم‌زمان دو دستگاه برش لیزر",
				'image'        => $img_hall ? $img_hall : $img_hero,
				'spec_1_label' => 'تعداد دستگاه',
				'spec_1_value' => '۲ دستگاه فعال',
				'spec_2_label' => 'بازه ضخامت برش',
				'spec_2_value' => '۰.۰۵ تا ۲۰ میل',
				'spec_3_label' => 'دقت اجرا',
				'spec_3_value' => 'مطابق نقشه و نمونه',
			),
			array(
				'code'         => 'UNIT-02 // PRESS BRAKE 3M',
				'title'        => 'دستگاه خم برک صنعتی به طول ۳ متر و واحد مونتاژ',
				'description'  => 'تکمیل فرآیند ساخت قطعات پس از برش لیزر با دستگاه خم برک به طول ۳ متر، جوشکاری تخصصی و مونتاژ کامل برای تحویل قطعه آماده از صفر تا صد پس از سفارش.',
				'bullets'      => "اجرای خم‌های دقیق ورق فلزی با دستگاه خم برک تا طول ۳ متر\nانجام کامل مراحل جوشکاری، پرداخت و مونتاژ مجموعه‌های فلزی\nساخت و تحویل قطعات از صفر تا صد بدون نیاز به پیمانکار واسط",
				'image'        => $img_closeup ? $img_closeup : $img_hero,
				'spec_1_label' => 'طول خم برک',
				'spec_1_value' => '۳ متر',
				'spec_2_label' => 'خدمات تکمیلی',
				'spec_2_value' => 'خم، جوش و مونتاژ',
				'spec_3_label' => 'چرخه تولید',
				'spec_3_value' => 'صفر تا صد سفارش',
			),
		),
		'field_ahrom_service_matrix_eyebrow'         => '۰۲ — ظرفیت متریال‌ها، روند فعالیت و صنایع مشتری',
		'field_ahrom_service_matrix_title'           => 'جدول مشخصات برش لیزر و استانداردهای اجرای سفارش',
		'field_ahrom_service_matrix_rows'            => array(
			array(
				'material'      => 'قطعات صنعتی و سازه‌ای',
				'industries'    => 'ماشین‌سازی و خطوط تولید',
				'thickness'     => '۰.۰۵ تا ۲۰ میلی‌متر',
				'precision'     => 'طبق تلرانس نقشه و نمونه',
				'secondary_ops' => 'خم برک ۳ متری، جوش و مونتاژ',
			),
			array(
				'material'      => 'قطعات ماشین‌آلات راهسازی',
				'industries'    => 'صنایع راهسازی و سنگین',
				'thickness'     => 'تا ضخامت ۲۰ میلی‌متر',
				'precision'     => 'طبق تلرانس نقشه و نمونه',
				'secondary_ops' => 'خم‌کاری، جوشکاری و مونتاژ کامل',
			),
			array(
				'material'      => 'قطعات و ادوات کشاورزی',
				'industries'    => 'ماشین‌آلات و ادوات کشاورزی',
				'thickness'     => '۰.۰۵ تا ۲۰ میلی‌متر',
				'precision'     => 'انطباق کامل با نمونه و نقشه',
				'secondary_ops' => 'برش، خم و ساخت صفر تا صد',
			),
			array(
				'material'      => 'قطعات ظریف صنعت مبل و دکوراتیو',
				'industries'    => 'صنعت مبلمان و قطعات خاص',
				'thickness'     => 'از ۰.۰۵ میلی‌متر (۵ صدم)',
				'precision'     => 'برش تمیز و دقت تکرارپذیر',
				'secondary_ops' => 'خم‌کاری، مونتاژ و تحویل آماده',
			),
		),
		'field_ahrom_service_pillars'                => array(
			array(
				'title'       => 'روند فعالیت و ساخت صفر تا صد',
				'description' => 'پس از ثبت سفارش و دریافت نقشه یا نمونه، تمامی مراحل از برش‌کاری لیزر و خم‌کاری تا جوشکاری و مونتاژ کامل به‌صورت یکپارچه در اهرم صنعت انجام و تحویل داده می‌شود.',
				'tags'        => 'دریافت نقشه و نمونه، برش لیزر، خم برک ۳ متری، جوش و مونتاژ کامل',
			),
			array(
				'title'       => 'دقت ابعادی و انطباق با نقشه و نمونه',
				'description' => 'ساخت و برش قطعات دقیقاً طبق تلرانس‌های فنی نقشه یا قطعه نمونه کارفرما با دو دستگاه برش لیزر دقیق و سرعت تحویل بالا انجام می‌شود.',
				'tags'        => 'تلرانس نقشه فنی، انطباق با نمونه، ۲ دستگاه پرسرعت، تحویل به‌موقع',
			),
			array(
				'title'       => 'صنایع مشتری و حوزه‌های کاربرد',
				'description' => 'تأمین و ساخت قطعات فلزی برش‌خورده و مونتاژشده برای طیف گسترده‌ای از کارخانه‌ها، تولیدکنندگان و کارگاه‌های فعال در کشور.',
				'tags'        => 'قطعات صنعتی، راهسازی، کشاورزی، صنعت مبل و غیره',
			),
		),
		'field_ahrom_service_facility_eyebrow'       => '۰۳ — تصاویر خط برش لیزر و تجهیزات کارگاه',
		'field_ahrom_service_facility_title'         => 'نمای واقعی دستگاه‌های برش لیزر فعال در مجموعه اهرم صنعت',
		'field_ahrom_service_facility_gallery'       => array_values( array_filter( array( $img_hall, $img_hero, $img_closeup ) ) ),
		'field_ahrom_service_facility_caption_title' => 'واحد برش لیزر فایبر — اهرم صنعت',
		'field_ahrom_service_facility_caption_text'  => 'فعالیت هم‌زمان ۲ دستگاه برش لیزر دقیق و پرسرعت در کنار واحد خم برک ۳ متری، جوشکاری و مونتاژ قطعات',
		'field_ahrom_service_related_projects'       => $projects,
		'field_ahrom_service_faq_eyebrow'            => '۰۵ — سوالات متداول فنی',
		'field_ahrom_service_faq_title'              => 'پاسخ به پرسش‌های متداول سفارش برش لیزر و ساخت قطعه',
		'field_ahrom_service_faqs'                   => array(
			array(
				'question' => 'حداقل و حداکثر ضخامت قابل برش با دستگاه‌های لیزر چقدر است؟',
				'answer'   => 'در واحد برش لیزر اهرم صنعت امکان برش‌کاری انواع فلزات از ضخامت بسیار ظریف ۰.۰۵ میلی‌متر (۵ صدم) تا ضخامت ۲۰ میلی‌متر فراهم است.',
			),
			array(
				'question' => 'اگر نقشه آماده نداشته باشیم و فقط قطعه نمونه موجود باشد، امکان اجرا هست؟',
				'answer'   => 'بله؛ علاوه بر اجرای سفارش بر اساس نقشه فنی، امکان تولید دقیق قطعات مطابق تلرانس‌های قطعه نمونه کارفرما نیز وجود دارد.',
			),
			array(
				'question' => 'آیا پس از برش لیزر، خدمات خم‌کاری، جوشکاری و مونتاژ هم انجام می‌شود؟',
				'answer'   => 'بله؛ مجموعه اهرم صنعت مجهز به دستگاه خم برک به طول ۳ متر و واحد جوش و مونتاژ است و قطعات را پس از ثبت سفارش از صفر تا صد به‌صورت کامل تحویل می‌دهد.',
			),
			array(
				'question' => 'چه صنایعی می‌توانند سفارش برش لیزر و ساخت قطعه ثبت کنند؟',
				'answer'   => 'واحد لیزر اهرم صنعت آماده همکاری با فعالان حوزه قطعات صنعتی، ماشین‌آلات راهسازی، ادوات کشاورزی، صنعت مبل و سایر سفارش‌های تخصصی فلزی است.',
			),
		),
		'field_ahrom_service_cta_eyebrow'            => 'واحد فنی و فروش اهرم صنعت',
		'field_ahrom_service_cta_title'              => 'سفارش برش لیزر یا ساخت کامل قطعه دارید؟ نقشه یا نمونه خود را برای بررسی فنی ارسال کنید.',
		'field_ahrom_service_cta_text'               => 'مشخصات فنی، نقشه یا نمونه قطعه خود را ارسال کنید تا تیم فنی اهرم صنعت مراحل برش‌کاری، خم برک، جوشکاری و مونتاژ را بررسی و زمان تحویل را اعلام کند.',
		'field_ahrom_service_cta_button_label'       => 'ثبت درخواست و ارسال نقشه',
	);

	$fields = array_merge( $fields, $industries_fields );
	foreach ( $fields as $key => $value ) {
		update_field( $key, $value, $service_id );
	}

	// Link Home Page Department 1 to the newly published Laser Cutting service.
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id && 'page' === get_post_type( $front_id ) ) {
		$departments = get_field( 'home_departments', $front_id );
		if ( ! is_array( $departments ) ) {
			$departments = array();
		}
		$dept1 = is_array( $departments['department_1'] ?? null ) ? $departments['department_1'] : array();
		$dept1['title']         = 'دپارتمان ۰۱: برش لیزر فلزات و فرم‌دهی ورق';
		$dept1['code']          = ! empty( $dept1['code'] ) ? $dept1['code'] : 'DEPARTMENT // 01';
		$dept1['eyebrow']       = ! empty( $dept1['eyebrow'] ) ? $dept1['eyebrow'] : 'FIBER LASER CUTTING & 3M PRESS BRAKE';
		$dept1['description']   = 'برش لیزر فلزات برای قطعات صنعتی، راهسازی، کشاورزی و صنعت مبل با دو دستگاه لیزر دقیق و پرسرعت، دستگاه خم برک ۳ متری و ساخت کامل قطعات از برش و خم تا جوش و مونتاژ صفر تا صد.';
		$dept1['processes']     = 'برش لیزر • خم برک ۳ متری • جوش و مونتاژ';
		$dept1['link_label']    = 'ورود به صفحه تخصصی برش لیزر';
		$dept1['service']       = $service_id;
		$dept1['service_ready'] = 1;
		if ( $img_hero ) {
			$dept1['image'] = $img_hero;
		}
		$dept1['spec_1'] = array( 'label' => 'بازه ضخامت برش', 'value' => '۰.۰۵ تا ۲۰ میل' );
		$dept1['spec_2'] = array( 'label' => 'تجهیزات فعال', 'value' => '۲ لیزر + خم ۳ متری' );
		$dept1['spec_3'] = array( 'label' => 'دقت قطعات', 'value' => 'طبق نقشه و نمونه' );
		$departments['department_1'] = $dept1;
		update_field( 'field_ahrom_home_departments', $departments, $front_id );
	}

	flush_rewrite_rules( false );
	update_option( 'ahrom_sanat_laser_service_seed_version', $version, false );
	delete_transient( 'ahrom_sanat_laser_seed_lock' );
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_seed_laser_service', 20 );
