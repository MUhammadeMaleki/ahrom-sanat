<?php
/** Presentation primitives: standalone checks and synthetic browser fixture, CI only. */
$test_site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $test_site['host'] ?? '' ) || 8080 !== ( $test_site['port'] ?? 0 ) ) {
	throw new RuntimeException( 'This test requires the disposable CI WordPress site.' );
}
function ahrom_component_assert( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function ahrom_component_capture( $name, $args = array() ) {
	ob_start();
	get_template_part( $name, null, $args );
	return ob_get_clean();
}
$button = 'template-parts/global/button';
$heading = 'template-parts/global/section-heading';
$media = 'template-parts/global/media-frame';
$card = 'template-parts/cards/base-card';
ahrom_component_assert( '' === ahrom_component_capture( $button ) && '' === ahrom_component_capture( $button, array( 'label' => 'بدون مقصد' ) ), 'Empty button/link rendered.' );
ahrom_component_assert( '' === ahrom_component_capture( $button, array( 'label' => 'Unsafe', 'url' => 'javascript:alert(1)' ) ), 'Unsafe button URL rendered.' );
$safe = ahrom_component_capture( $button, array( 'label' => '<img onerror="alert(1)">', 'url' => 'https://example.com/', 'target' => '_blank', 'variant' => 'invalid' ) );
ahrom_component_assert( false !== strpos( $safe, '&lt;img' ) && false !== strpos( $safe, 'rel="noopener noreferrer"' ) && false !== strpos( $safe, 'as-button--primary' ), 'Button escaping/variant/target failed.' );
$disabled = ahrom_component_capture( $button, array( 'label' => 'غیرفعال', 'url' => 'https://example.com/', 'disabled' => true ) );
ahrom_component_assert( false !== strpos( $disabled, 'aria-disabled="true"' ) && false === strpos( $disabled, 'href=' ), 'Disabled link is still actionable.' );
$submit = ahrom_component_capture( $button, array( 'label' => 'ارسال', 'as' => 'button', 'type' => 'submit', 'disabled' => true ) );
ahrom_component_assert( false !== strpos( $submit, '<button' ) && false !== strpos( $submit, 'type="submit"' ) && false !== strpos( $submit, ' disabled' ), 'Native button semantics failed.' );
ahrom_component_assert( '' === ahrom_component_capture( $heading, array( 'description' => 'بدون تیتر' ) ), 'Empty section heading rendered.' );
$title = ahrom_component_capture( $heading, array( 'title' => 'عنوان', 'level' => 'script', 'highlight' => '<b>تأکید</b>' ) );
ahrom_component_assert( false !== strpos( $title, '<h2' ) && false === strpos( $title, '<b>' ) && false === strpos( $title, 'as-kicker' ), 'Heading level/escaping/empty kicker failed.' );
ahrom_component_assert( '' === ahrom_component_capture( $card ) && '' === ahrom_component_capture( $media, array( 'image_id' => 99999999 ) ), 'Missing card title or attachment rendered a frame.' );
$minimal = ahrom_component_capture( $card, array( 'title' => 'کارت بدون مدیا', 'url' => 'javascript:alert(1)', 'meta' => array( array( 'label' => 'ناقص' ), 'bad' ) ) );
ahrom_component_assert( false === strpos( $minimal, '<figure' ) && false === strpos( $minimal, '<dl' ) && false === strpos( $minimal, 'as-card__action' ), 'Optional empty card blocks rendered.' );
$custom_action = ahrom_component_capture( $card, array( 'title' => 'عنوان کارت', 'url' => 'https://example.com/', 'action_label' => 'بررسی پرونده' ) );
ahrom_component_assert( false !== strpos( $custom_action, 'aria-label="بررسی پرونده عنوان کارت"' ), 'Card accessible name omits its visible label.' );

// A synthetic striped test image, not client media or a production theme asset.
$width = 640; $height = 400; $pixels = '';
for ( $y = 0; $y < $height; $y++ ) {
	$pixels .= "\0";
	for ( $x = 0; $x < $width; $x++ ) {
		$pixels .= ( ( $x + $y ) % 80 < 3 ) ? "\x53\xc7\xcc" : pack( 'CCC', 10 + (int) ( $x / 32 ), 54 + (int) ( $y / 8 ), 65 + (int) ( $y / 8 ) );
	}
}
$chunk = static function ( $type, $data ) { return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) ); };
$png = "\x89PNG\r\n\x1a\n" . $chunk( 'IHDR', pack( 'NNCCCCC', $width, $height, 8, 2, 0, 0, 0 ) ) . $chunk( 'IDAT', gzcompress( $pixels ) ) . $chunk( 'IEND', '' );
$upload = wp_upload_bits( 'components-ci-only.png', null, $png );
ahrom_component_assert( empty( $upload['error'] ), 'Component image fixture failed.' );
$image = wp_insert_attachment( array( 'post_title' => 'Synthetic CI-only media', 'post_status' => 'inherit', 'post_mime_type' => 'image/png', 'guid' => $upload['url'] ), $upload['file'] );
update_post_meta( $image, '_wp_attachment_image_alt', 'تصویر مصنوعی محیط تست' );
require_once ABSPATH . 'wp-admin/includes/image.php';
wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $upload['file'] ) );
$rendered = ahrom_component_capture( $media, array( 'image_id' => $image, 'caption' => '<b>عنوان تصویر</b>', 'shape' => 'invalid' ) );
ahrom_component_assert( false !== strpos( $rendered, 'as-media-frame--about' ) && false !== strpos( $rendered, 'loading="lazy"' ) && false !== strpos( $rendered, 'تصویر مصنوعی محیط تست' ) && false !== strpos( $rendered, '&lt;b&gt;' ) && false !== strpos( $rendered, 'srcset=' ), 'Native image, caption escaping or frame fallback failed.' );
$deleted = wp_insert_attachment( array( 'post_title' => 'Deleted CI fixture', 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) );
wp_delete_attachment( $deleted, true );
ahrom_component_assert( '' === ahrom_component_capture( $media, array( 'image_id' => $deleted ) ), 'Deleted attachment rendered a frame.' );

add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
add_action( 'wp_head', static function () {
	echo '<style>.ci-library{max-width:1280px;margin:auto;padding:40px 32px}.ci-library>section{margin-bottom:40px}.ci-controls{display:flex;flex-wrap:wrap;gap:16px;align-items:center}.ci-frames,.ci-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}.ci-frames{grid-template-columns:repeat(4,minmax(0,1fr))}@media(max-width:1024px){.ci-frames{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){.ci-library{padding:32px 20px}.ci-frames,.ci-cards{grid-template-columns:1fr}}</style>';
} );
$GLOBALS['wp_styles'] = new WP_Styles();
$GLOBALS['wp_scripts'] = new WP_Scripts();
ahrom_sanat_enqueue_assets();
ob_start();
load_template( get_template_directory() . '/header.php', false );
echo '<main id="main-content" tabindex="-1" class="ci-library">';
echo '<section id="ci-heading">';
echo ahrom_component_capture( $heading, array( 'title' => 'کتابخانه اجزای بصری', 'highlight' => 'اهرم صنعت', 'kicker' => 'COMPONENTS // CI ONLY', 'description' => 'این صفحه فقط در محیط تست ساخته می‌شود.' ) );
echo ahrom_component_capture( 'template-parts/global/slot-divider', array( 'code' => 'SEC-01 // ACTIONS' ) );
echo '</section><section id="ci-buttons" class="ci-controls">';
foreach ( array( 'primary' => 'ارسال نقشه و استعلام فنی', 'outline' => 'مشاهده خدمات', 'wire' => 'بررسی پرونده' ) as $variant => $label ) {
	echo ahrom_component_capture( $button, array( 'label' => $label, 'url' => '#ci-cards', 'variant' => $variant, 'arrow' => true ) );
}
echo ahrom_component_capture( $button, array( 'label' => 'دکمه بومی', 'as' => 'button', 'class' => 'ci-native-button' ) );
echo ahrom_component_capture( $button, array( 'label' => 'غیرفعال', 'as' => 'button', 'disabled' => true ) );
echo ahrom_component_capture( $button, array( 'label' => 'لینک غیرفعال', 'url' => '#ci-cards', 'disabled' => true ) );
echo '</section><section id="ci-frames" class="ci-frames">';
foreach ( array( 'about', 'cnmg', 'department', 'department-reverse', 'project-card', 'article', 'project', 'cta' ) as $shape ) {
	echo ahrom_component_capture( $media, array( 'image_id' => $image, 'shape' => $shape, 'caption' => $shape ) );
}
echo '</section><section id="ci-cards" class="ci-cards">';
echo ahrom_component_capture( $card, array( 'title' => 'کارت پایه با تصویر', 'eyebrow' => 'CI-01 // TEST ONLY', 'image_id' => $image, 'excerpt' => 'محتوای آزمایشی، بدون ادعای فنی واقعی.', 'meta' => array( array( 'label' => 'ویژگی', 'value' => 'مقدار آزمایشی' ), array( 'label' => 'صفر معتبر', 'value' => '0' ) ), 'url' => '#ci-buttons', 'action_label' => 'بررسی پرونده' ) );
echo ahrom_component_capture( $card, array( 'title' => 'کارت بدون مدیا', 'excerpt' => 'نبود تصویر نباید قاب خالی بسازد.', 'url' => '#ci-buttons' ) );
echo ahrom_component_capture( $card, array( 'title' => 'کارت حداقلی بدون لینک' ) );
echo '</section></main>';
load_template( get_template_directory() . '/footer.php', false );
file_put_contents( ABSPATH . 'components-ci.html', ob_get_clean() );
echo 'Component semantics, escaping, variants, empty states, native media/srcset and CI-only library fixture passed.' . PHP_EOL;
