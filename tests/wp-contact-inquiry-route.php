<?php
/** HTTP-only fixtures and intercepted mail, restricted to the disposable loopback installation. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'inquiry-browser-ci', 'post_title' => 'فرم نمونه آزمون' ) ); update_post_meta( $id, '_wp_page_template', 'page-contact.php' );
update_option( 'ahrom_sanat_inquiry_recipient', 'intake@example.test', false );
$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) );
if ( function_exists( 'update_field' ) && $images ) { update_field( 'field_ahrom_contact_form', array( 'eyebrow' => 'CI ONLY', 'title' => 'فرم ارسال درخواست و پیام', 'description' => 'این اطلاعات فقط نمونه آزمون است.', 'image' => $images[0]->ID, 'panel_title' => 'بررسی نیاز فنی شما', 'panel_description' => 'نمونه آزمایشی چیدمان مرجع' ), $id ); }
file_put_contents( ABSPATH . 'contact-inquiry-route-ci.json', wp_json_encode( array( 'id' => $id, 'url' => get_permalink( $id ) ) ) );
$dir = WP_CONTENT_DIR . '/mu-plugins'; wp_mkdir_p( $dir );
file_put_contents( $dir . '/inquiry-ci-mail.php', <<<'PHP'
<?php
$site = wp_parse_url( get_option( 'home' ) );
if ( '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { return; }
add_filter( 'pre_wp_mail', static function ( $unused, $args ) { return false === strpos( $args['message'], 'CI_MAIL_FAIL' ); }, 10, 2 );
PHP
);
echo "Contact intake HTTP fixture and loopback-only mail interceptor ready.\n";
