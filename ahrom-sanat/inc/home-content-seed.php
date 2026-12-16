<?php
/** One-time replacement of homepage demo claims with the supplied service facts. */
defined( 'ABSPATH' ) || exit;
function ahrom_sanat_maybe_update_home_content() {
	$version = 'ahrom_sanat_home_service_content_version';
	if ( get_option( $version ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
	if ( 'muhammademaleki.ir' !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || ! function_exists( 'update_field' ) || ! function_exists( 'acf_get_field_type' ) || ! acf_get_field_type( 'repeater' ) || ! acf_get_field( 'field_ahrom_home_industries' ) ) { return; }
	$id = (int) get_option( 'page_on_front' );
	if ( ! $id || 'page' !== get_post_type( $id ) ) { return; }
	$lock = $version . '_lock';
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( (int) get_option( $lock ) < time() - 300 ) { delete_option( $lock ); }
		return;
	}
	try {
		$images = array();
		foreach ( array( 'industrial', 'construction', 'agriculture', 'refinery' ) as $name ) {
			$slug = 'machining-industry-' . $name;
			$images[$name] = ahrom_sanat_seed_import_image( '/assets/images/services/' . $slug . '.webp', 'تصویر معرفی صنعت', 'تصویر آرشیوی برای معرفی حوزهٔ کاربرد، نه نمونه‌کار کارگاه', $slug );
			if ( ! $images[$name] ) { return; }
		}
		$images['furniture'] = ahrom_sanat_seed_import_image( '/assets/images/services/ind-furniture-metal.jpg', 'مبلمان و سازه‌های فلزی', 'تصویر نمایشی کاربرد قطعات در مبلمان فلزی', 'ind-furniture-metal' );
		if ( ! $images['furniture'] ) { return; }
		$groups = array( 'hero', 'metrics', 'about', 'departments', 'industries', 'workflow', 'cta' );
		$before = array();
		foreach ( $groups as $group ) { $before[$group] = ahrom_sanat_home_group( 'home_' . $group, $id ); }
		add_option( 'ahrom_sanat_home_before_service_content', array( 'groups' => $before, 'content' => get_post_field( 'post_content', $id ) ), '', false );
		$patches = array(
			'hero' => array(
				'kicker' => 'اهرم صنعت — برش، فرم‌دهی و ماشین‌کاری قطعات',
				'title_before' => 'از برش ورق تا', 'title_highlight' => 'سنگین‌تراشی', 'title_after' => 'و ساخت قطعات صنعتی',
				'description' => 'برش لیزر فلزات، خم برک، جوش و مونتاژ در کنار سنگین‌تراشی، تراش منوال و CNC و فرز CNC؛ طراحی و ساخت قطعات صنعتی طبق نقشه یا نمونه، همراه با مهندسی معکوس.',
				'dimension' => 'برش لیزر فلزات // سنگین‌تراشی و ماشین‌کاری CNC',
				'badge_title' => 'دو دپارتمان برای ساخت قطعه', 'badge_description' => 'برش و فرم‌دهی ورق • تراشکاری و فرز CNC',
				'benefit_1' => array( 'value' => 'نقشه یا نمونه', 'label' => 'مبنای ساخت' ),
				'benefit_2' => array( 'value' => 'طراحی قطعه', 'label' => 'و مهندسی معکوس' ),
				'benefit_3' => array( 'value' => 'برش تا مونتاژ', 'label' => 'ساخت قطعات ورقی' ),
			),
			'metrics' => array(
				'metric_1' => array( 'value' => '۰.۰۵ تا ۲۰ میل', 'label' => 'بازه ضخامت برش لیزر', 'description' => 'پس از بررسی جنس و نقشهٔ قطعه' ),
				'metric_2' => array( 'value' => '۳ متر', 'label' => 'دستگاه خم برک', 'description' => 'فرم‌دهی ورق در کنار برش لیزر' ),
				'metric_3' => array( 'value' => 'تا ۱۴۰۰ میلی‌متر', 'label' => 'قطر سنگین‌تراشی', 'description' => 'امکان اجرا پس از بررسی مشخصات قطعه' ),
				'metric_4' => array( 'value' => '۳ و ۴ متر', 'label' => 'طول سنگین‌تراشی', 'description' => 'ظرفیت اعلام‌شده برای سنگین‌تراشی' ),
			),
			'about' => array(
				'kicker' => 'معرفی مجموعه اهرم صنعت', 'title_before' => 'همراه ساخت', 'title_highlight' => 'قطعات صنعتی', 'title_after' => 'از نقشه تا اجرا',
				'paragraph_1' => 'اهرم صنعت در دو دپارتمان برش و فرم‌دهی ورق و ماشین‌کاری فعالیت می‌کند. برش لیزر فلزات با دو دستگاه لیزر، خم برک ۳ متری، جوش و مونتاژ برای ساخت قطعات ورقی ارائه می‌شود؛ سنگین‌تراشی، تراش منوال و CNC و فرز CNC نیز به ساخت قطعات صنعتی اختصاص دارند.',
				'paragraph_2' => 'قطعات صنعتی، راهسازی و کشاورزی، غلتک، وینچ و درام و قطعات موردنیاز پالایشگاه، پتروشیمی، ذوب فولاد و صنعت مبلمان بر اساس نقشه یا نمونه بررسی و ساخته می‌شوند. در سفارش‌های مبتنی بر نمونه، طراحی و مهندسی معکوس قطعه نیز قابل بررسی است.',
				'stat_1' => array( 'value' => '۲ دپارتمان', 'label' => 'برش و ماشین‌کاری' ),
				'stat_2' => array( 'value' => '۲ دستگاه', 'label' => 'لیزر برش فلزات' ),
				'stat_3' => array( 'value' => 'نقشه یا نمونه', 'label' => 'مبنای ساخت قطعات' ),
				'pillar_1' => array( 'code' => 'برش و فرم‌دهی', 'title' => 'ساخت قطعات ورقی از برش تا مونتاژ', 'description' => 'برش لیزر فلزات، خم برک، جوش و مونتاژ قطعات.' ),
				'pillar_2' => array( 'code' => 'تراش و فرز', 'title' => 'ماشین‌کاری و ساخت قطعات سفارشی', 'description' => 'سنگین‌تراشی، تراش منوال و CNC، فرز CNC و مهندسی معکوس.' ),
			),
			'departments' => array( 'kicker' => 'دو مسیر تخصصی برای ساخت قطعات صنعتی' ),
			'industries' => array(
				'title' => 'قطعات شما، در صنایع مختلف',
				'intro' => 'ترکیبی از برش و فرم‌دهی ورق و ماشین‌کاری برای نیازهای متفاوت صنعت؛ از قطعات ماشین‌آلات تا تجهیزات و سازه‌های فلزی.',
				'items' => array(
					array( 'title' => 'قطعات صنعتی و ماشین‌سازی', 'description' => 'ساخت قطعات صنعتی، غلتک، وینچ و درام بر اساس نقشه یا نمونه.', 'processes' => 'برش لیزر • تراش و فرز • مونتاژ', 'image' => $images['industrial'] ),
					array( 'title' => 'ماشین‌آلات راهسازی', 'description' => 'برش و ماشین‌کاری قطعات موردنیاز ماشین‌آلات و تجهیزات راهسازی.', 'processes' => 'برش و خم • تراشکاری', 'image' => $images['construction'] ),
					array( 'title' => 'ادوات و ماشین‌آلات کشاورزی', 'description' => 'ساخت قطعات کشاورزی از نقشه یا نمونه و بازطراحی قطعات.', 'processes' => 'برش لیزر • ماشین‌کاری • مهندسی معکوس', 'image' => $images['agriculture'] ),
					array( 'title' => 'مبلمان و سازه‌های فلزی', 'description' => 'ساخت قطعات فلزی صنعت مبل از برش و خم تا جوش و مونتاژ.', 'processes' => 'برش و فرم‌دهی • جوش و مونتاژ', 'image' => $images['furniture'] ),
					array( 'title' => 'پالایشگاه، پتروشیمی و ذوب فولاد', 'description' => 'ساخت قطعات موردنیاز این صنایع طبق نقشه و مشخصات سفارش.', 'processes' => 'سنگین‌تراشی • تراش CNC • فرز CNC', 'image' => $images['refinery'] ),
				),
			),
			'workflow' => array(
				'title' => 'از ارسال نقشه و نمونه تا ساخت قطعه',
				'step_1' => array( 'title' => 'ارسال نقشه یا نمونه', 'description' => 'نقشه، تصویر و مشخصات قطعه را از طریق اپلیکیشنِ هماهنگ‌شده با واحد فنی ارسال کنید.' ),
				'step_2' => array( 'title' => 'بررسی امکان ساخت', 'description' => 'ابعاد، جنس و کاربرد قطعه برای انتخاب برش، فرم‌دهی یا ماشین‌کاری بررسی می‌شود.' ),
				'step_3' => array( 'title' => 'طراحی و هماهنگی اجرا', 'description' => 'در صورت نیاز، طراحی یا مهندسی معکوس نمونه و جزئیات اجرای سفارش هماهنگ می‌شود.' ),
				'step_4' => array( 'title' => 'ساخت و تحویل', 'description' => 'قطعه با فرآیند موردتوافق ساخته می‌شود و زمان و نحوهٔ تحویل با شما هماهنگ خواهد شد.' ),
			),
			'cta' => array( 'kicker' => 'ارتباط با واحد فنی اهرم صنعت', 'title' => 'برای ساخت قطعه، نقشه یا نمونه دارید؟', 'description' => 'نقشه، تصویر نمونه و ابعاد قطعه را برای بررسی اولیه ارسال کنید. برای هماهنگی روش ارسال، انتخاب فرآیند ساخت و بررسی امکان اجرا با ما در ارتباط باشید.' ),
		);
		foreach ( $patches as $group => $patch ) {
			$value = array_merge( $before[$group], $patch );
			if ( 'departments' === $group ) {
				$value['department_1']['eyebrow'] = 'FIBER LASER CUTTING & FORMING';
				$value['department_2']['description'] = 'سنگین‌تراشی تا قطر ۱۴۰۰ میلی‌متر در طول‌های ۳ و ۴ متر؛ تراش منوال، تراش و فرز CNC و ساخت غلتک، وینچ و درام طبق نقشه یا نمونه، همراه با مهندسی معکوس قطعات.';
				$value['department_2']['processes'] = 'سنگین‌تراشی • تراش و فرز CNC • ساخت از نمونه';
			}
			update_field( 'field_ahrom_home_' . $group, $value, $id );
		}
		// Remove only the old standalone preview disclaimer, never arbitrary editor content.
		$content = (string) get_post_field( 'post_content', $id );
		$plain = trim( wp_strip_all_tags( $content ) );
		if ( 0 === strpos( $plain, 'پیش‌نمایش طراحی: تصاویر، آمار، ظرفیت‌ها' ) && mb_strlen( $plain ) < 250 ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_content' => '' ), true );
			if ( is_wp_error( $result ) ) { return; }
		}
		$saved = get_field( 'home_industries', $id );
		if ( ! is_array( $saved ) || count( $saved['items'] ?? array() ) !== 5 || get_field( 'home_hero', $id )['kicker'] !== $patches['hero']['kicker'] ) { return; }
		update_option( $version, '1', false );
	} finally { delete_option( $lock ); }
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_update_home_content', 24 );

/** Apply the supplied workshop visual only to the three requested placements. */
function ahrom_sanat_maybe_update_workshop_visual() {
	$option = 'ahrom_sanat_workshop_visual_version';
	if ( get_option( $option ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
	if ( 'muhammademaleki.ir' !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || ! function_exists( 'update_field' ) ) { return; }
	$home = (int) get_option( 'page_on_front' );
	$contact = get_page_by_path( 'contact', OBJECT, 'page' );
	if ( ! $home || ! $contact || ! acf_get_field( 'field_ahrom_contact_hero' ) ) { return; }
	$lock = $option . '_lock';
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( (int) get_option( $lock ) < time() - 300 ) { delete_option( $lock ); }
		return;
	}
	try {
		$image = ahrom_sanat_seed_import_image( '/assets/images/services/workshop-overview.webp', 'نمای مجموعه اهرم صنعت', 'نمای معرفی کارگاه با دستگاه‌های برش و ماشین‌کاری — تصویر ارائه‌شده', 'workshop-overview' );
		if ( ! $image ) { return; }
		$cta = get_field( 'home_cta', $home );
		$about = get_field( 'home_about', $home );
		$hero = get_field( 'contact_hero', $contact->ID );
		if ( ! is_array( $cta ) || ! is_array( $about ) || ! is_array( $hero ) ) { return; }
		add_option( 'ahrom_sanat_before_workshop_visual', array( 'cta' => $cta, 'about' => $about, 'contact_hero' => $hero ), '', false );
		$cta['image'] = $image;
		$about['image'] = $image;
		$about['stat_2'] = array( 'value' => '۲۶ سال', 'label' => 'سابقه' );
		$hero['image'] = $image;
		update_field( 'field_ahrom_home_cta', $cta, $home );
		update_field( 'field_ahrom_home_about', $about, $home );
		update_field( 'field_ahrom_contact_hero', $hero, $contact->ID );
		$saved_cta = get_field( 'home_cta', $home );
		$saved_about = get_field( 'home_about', $home );
		$saved_hero = get_field( 'contact_hero', $contact->ID );
		if ( (int) ( $saved_cta['image'] ?? 0 ) === $image && (int) ( $saved_about['image'] ?? 0 ) === $image && (int) ( $saved_hero['image'] ?? 0 ) === $image && '۲۶ سال' === ( $saved_about['stat_2']['value'] ?? '' ) ) { update_option( $option, '1', false ); }
	} finally { delete_option( $lock ); }
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_update_workshop_visual', 25 );

/** Additional requested placement; preserve address, routing and the existing overlay. */
function ahrom_sanat_maybe_update_contact_location_visual() {
	$option = 'ahrom_sanat_contact_location_workshop_version';
	if ( get_option( $option ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
	if ( 'muhammademaleki.ir' !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || ! function_exists( 'update_field' ) ) { return; }
	$contact = get_page_by_path( 'contact', OBJECT, 'page' );
	if ( ! $contact ) { return; }
	$location = get_field( 'contact_location', $contact->ID );
	if ( ! is_array( $location ) ) { return; }
	$image = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'meta_key' => '_ahrom_seed_asset', 'meta_value' => 'workshop-overview', 'fields' => 'ids' ) );
	if ( empty( $image ) || ! wp_attachment_is_image( $image[0] ) ) { return; }
	add_option( 'ahrom_sanat_contact_location_before_workshop', $location, '', false );
	$location['map_image'] = (int) $image[0];
	update_field( 'field_ahrom_contact_location', $location, $contact->ID );
	$saved = get_field( 'contact_location', $contact->ID );
	if ( (int) ( $saved['map_image'] ?? 0 ) === (int) $image[0] ) { update_option( $option, '1', false ); }
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_update_contact_location_visual', 26 );

/** Replace the five inset contact photos, keeping banner backgrounds/overlays intact. */
function ahrom_sanat_maybe_update_contact_inset_photos() {
	$option = 'ahrom_sanat_contact_inset_photos_version';
	if ( get_option( $option ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
	if ( 'muhammademaleki.ir' !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) || ! function_exists( 'update_field' ) ) { return; }
	$contact = get_page_by_path( 'contact', OBJECT, 'page' );
	if ( ! $contact ) { return; }
	$lock = $option . '_lock';
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( (int) get_option( $lock ) < time() - 300 ) { delete_option( $lock ); }
		return;
	}
	try {
		$images = array();
		foreach ( array( 'entrance' => 'درب فلزی با طرح اسلیمی', 'rotor' => 'تراشکاری قطعهٔ صنعتی', 'cnc' => 'ماشین‌کاری غلتک روی CNC', 'cad' => 'طراحی سه‌بعدی قطعه در اتوکد' ) as $name => $title ) {
			$images[$name] = ahrom_sanat_seed_import_image( '/assets/images/services/contact-' . $name . '.webp', $title, $title, 'contact-supplied-' . $name );
			if ( ! $images[$name] ) { return; }
		}
		$hero = get_field( 'contact_hero', $contact->ID );
		$location = get_field( 'contact_location', $contact->ID );
		$form = get_field( 'contact_form', $contact->ID );
		if ( ! is_array( $hero ) || ! is_array( $location ) || ! is_array( $form ) ) { return; }
		add_option( 'ahrom_sanat_before_contact_inset_photos', array( 'hero' => $hero, 'location' => $location, 'form' => $form ), '', false );
		$hero['collage_1'] = array( 'image' => $images['entrance'], 'caption' => '' );
		$hero['collage_2'] = array( 'image' => $images['rotor'], 'caption' => '' );
		$location['workshop_1'] = array( 'image' => $images['cad'], 'caption' => '' );
		$location['workshop_2'] = array( 'image' => $images['rotor'], 'caption' => '' );
		$form['image'] = $images['cnc'];
		foreach ( array( 'eyebrow', 'panel_eyebrow', 'panel_title', 'panel_description' ) as $key ) {
			if ( false !== strpos( (string) ( $form[$key] ?? '' ), 'آرشیوی' ) ) { $form[$key] = ''; }
		}
		update_field( 'field_ahrom_contact_hero', $hero, $contact->ID );
		update_field( 'field_ahrom_contact_location', $location, $contact->ID );
		update_field( 'field_ahrom_contact_form', $form, $contact->ID );
		$saved = get_field( 'contact_form', $contact->ID );
		$saved_hero = get_field( 'contact_hero', $contact->ID );
		$saved_location = get_field( 'contact_location', $contact->ID );
		if ( (int) ( $saved['image'] ?? 0 ) !== $images['cnc'] || (int) ( $saved_hero['collage_1']['image'] ?? 0 ) !== $images['entrance'] || (int) ( $saved_hero['collage_2']['image'] ?? 0 ) !== $images['rotor'] || (int) ( $saved_location['workshop_1']['image'] ?? 0 ) !== $images['cad'] || (int) ( $saved_location['workshop_2']['image'] ?? 0 ) !== $images['rotor'] ) { return; }
		update_option( $option, '1', false );
	} finally { delete_option( $lock ); }
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_update_contact_inset_photos', 27 );

/** Replace the placeholder footer introduction once; keep it editable in settings. */
function ahrom_sanat_maybe_update_footer_intro() {
	if ( get_option( 'ahrom_sanat_footer_intro_version' ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'muhammademaleki.ir' !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) { return; }
	$fields = ahrom_sanat_setting_fields();
	add_option( 'ahrom_sanat_footer_intro_before', get_option( 'options_site_footer_intro', '' ), '', false );
	update_option( 'options_site_footer_intro', $fields['site_footer_intro']['default'] );
	update_option( 'ahrom_sanat_footer_intro_version', '1', false );
}
add_action( 'wp_loaded', 'ahrom_sanat_maybe_update_footer_intro', 28 );
