<?php
/** Shared company settings, with ACF Pro and native Settings API interfaces. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_setting_fields() {
	return array(
		'site_name' => array( 'label' => __( 'نام مجموعه', 'ahrom-sanat' ), 'type' => 'text', 'default' => 'اهرم صنعت' ),
		'site_phone' => array( 'label' => __( 'تلفن ثابت', 'ahrom-sanat' ), 'type' => 'tel', 'default' => '021-66140927' ),
		'site_mobile' => array( 'label' => __( 'موبایل', 'ahrom-sanat' ), 'type' => 'tel', 'default' => '09122262187' ),
		'site_footer_mobile' => array( 'label' => __( 'موبایل دوم فوتر', 'ahrom-sanat' ), 'type' => 'tel', 'default' => '09123044518' ),
		'site_email' => array( 'label' => __( 'ایمیل', 'ahrom-sanat' ), 'type' => 'email', 'default' => 'info@ahromsanat.ir' ),
		'site_address' => array( 'label' => __( 'نشانی دفتر مرکزی', 'ahrom-sanat' ), 'type' => 'textarea', 'default' => 'تهران، بازار آهن شاد آباد، بلوار مدائن، میدان شهیدان انصاری و رامندی' ),
		'site_hours' => array( 'label' => __( 'ساعات پاسخگویی', 'ahrom-sanat' ), 'type' => 'text', 'default' => '' ),
		'site_copyright' => array( 'label' => __( 'کپی‌رایت', 'ahrom-sanat' ), 'type' => 'text', 'default' => 'تمامی حقوق برای اهرم صنعت محفوظ است.' ),
		'site_footer_intro' => array( 'label' => __( 'معرفی کوتاه فوتر', 'ahrom-sanat' ), 'type' => 'textarea', 'default' => 'اهرم صنعت با ۲۶ سال سابقه، همراه شما در ساخت قطعات صنعتی است؛ از برش لیزر، خم ورق، جوش و مونتاژ تا سنگین‌تراشی، تراش و فرز CNC. طراحی و ساخت بر اساس نقشه یا نمونه، همراه با مهندسی معکوس قطعات.' ),
	);
}

function ahrom_sanat_sanitize_setting( $name, $value ) {
	$fields = ahrom_sanat_setting_fields();
	if ( ! isset( $fields[ $name ] ) || ! is_string( $value ) ) {
		return '';
	}
	if ( 'email' === $fields[ $name ]['type'] ) {
		$value = sanitize_email( $value );
		return is_email( $value ) ? $value : '';
	}
	if ( 'tel' === $fields[ $name ]['type'] ) {
		$value = strtr( $value, array_combine(
			preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ),
			str_split( '01234567890123456789' )
		) );
		$value = trim( preg_replace( '/[^0-9+(). -]/', '', $value ) );
		return preg_match( '/[0-9]/', $value ) ? $value : '';
	}
	return 'textarea' === $fields[ $name ]['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
}

/** Returns sanitized text; callers must escape for their HTML/attribute/URL context. */
function ahrom_sanat_get_setting( $name ) {
	$fields = ahrom_sanat_setting_fields();
	if ( ! isset( $fields[ $name ] ) ) {
		return '';
	}
	// This is also the default storage used by ACF's options post_id.
	$value = ahrom_sanat_sanitize_setting( $name, get_option( 'options_' . $name, '' ) );
	return '' !== $value ? $value : $fields[ $name ]['default'];
}

function ahrom_sanat_register_acf_options_page() {
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page( array(
			'page_title' => __( 'اهرم صنعت — تنظیمات عمومی', 'ahrom-sanat' ),
			'menu_title' => __( 'تنظیمات اهرم صنعت', 'ahrom-sanat' ),
			'menu_slug' => 'ahrom-sanat-settings',
			'capability' => 'manage_options',
			'redirect' => false,
			'post_id' => 'options',
		) );
	}
}
add_action( 'acf/init', 'ahrom_sanat_register_acf_options_page' );

/** Sanitize writes from ACF as well as native options updates. */
function ahrom_sanat_register_setting_sanitizers() {
	foreach ( ahrom_sanat_setting_fields() as $name => $field ) {
		$sanitize = static function ( $value ) use ( $name ) {
			return ahrom_sanat_sanitize_setting( $name, $value );
		};
		add_filter( 'sanitize_option_options_' . $name, $sanitize );
		add_filter( 'acf/update_value/name=' . $name, $sanitize );
	}
}
add_action( 'init', 'ahrom_sanat_register_setting_sanitizers' );

function ahrom_sanat_register_native_settings() {
	if ( function_exists( 'acf_add_options_page' ) ) {
		return;
	}
	foreach ( ahrom_sanat_setting_fields() as $name => $field ) {
		register_setting( 'ahrom_sanat_settings', 'options_' . $name, array( 'type' => 'string', 'show_in_rest' => false ) );
	}
}
add_action( 'admin_init', 'ahrom_sanat_register_native_settings' );

function ahrom_sanat_add_native_settings_page() {
	if ( ! function_exists( 'acf_add_options_page' ) ) {
		add_menu_page(
			__( 'اهرم صنعت — تنظیمات عمومی', 'ahrom-sanat' ),
			__( 'تنظیمات اهرم صنعت', 'ahrom-sanat' ),
			'manage_options',
			'ahrom-sanat-settings',
			'ahrom_sanat_render_native_settings',
			'dashicons-admin-generic'
		);
	}
}
add_action( 'admin_menu', 'ahrom_sanat_add_native_settings_page' );

function ahrom_sanat_render_native_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'اهرم صنعت — تنظیمات عمومی', 'ahrom-sanat' ); ?></h1>
		<?php settings_errors(); ?>
		<form action="options.php" method="post">
			<?php settings_fields( 'ahrom_sanat_settings' ); ?>
			<table class="form-table" role="presentation">
			<?php foreach ( ahrom_sanat_setting_fields() as $name => $field ) : ?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
					<td>
					<?php if ( 'textarea' === $field['type'] ) : ?>
						<textarea class="large-text" rows="3" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( 'options_' . $name ); ?>"><?php echo esc_textarea( ahrom_sanat_get_setting( $name ) ); ?></textarea>
					<?php else : ?>
						<input class="regular-text" type="<?php echo esc_attr( $field['type'] ); ?>" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( 'options_' . $name ); ?>" value="<?php echo esc_attr( ahrom_sanat_get_setting( $name ) ); ?>" <?php if ( in_array( $field['type'], array( 'tel', 'email' ), true ) ) : ?>dir="ltr"<?php endif; ?>>
					<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
