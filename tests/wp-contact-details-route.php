<?php
/** Publish only the validated CI draft, after isolation-sensitive tests. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
$file = ABSPATH . 'contact-details-route-ci.json'; $data = json_decode( file_get_contents( $file ), true ); $post = get_post( $data['id'] ?? 0 );
if ( ! $post || 'draft' !== $post->post_status || 'contact-details-rich-ci' !== $post->post_name || 'page-contact.php' !== get_page_template_slug( $post ) ) { throw new RuntimeException( 'Unexpected contact details fixture.' ); }
wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'publish' ) ); file_put_contents( $file, wp_json_encode( array( 'id' => $post->ID, 'url' => get_permalink( $post->ID ) ) ) );
$dir = WP_CONTENT_DIR . '/mu-plugins'; wp_mkdir_p( $dir );
file_put_contents( $dir . '/contact-details-ci.php', <<<'PHP'
<?php
$site = wp_parse_url( get_option( 'home' ) );
if ( '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { return; }
foreach ( array( 'partners', 'location', 'faq' ) as $key ) {
 add_filter( 'acf/format_value/name=contact_' . $key, static function ( $value, $id ) use ( $key ) { $fixture = get_post_meta( $id, '_ci_contact_details', true ); return is_array( $fixture ) && isset( $fixture[$key] ) ? $fixture[$key] : $value; }, 99, 2 );
}
PHP
);
echo "Contact details real HTTP fixture ready; formatted row contract only, not Pro persistence.\n";
