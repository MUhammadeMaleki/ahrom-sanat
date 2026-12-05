<?php
/** Reopen after permalink changes so taxonomy rewrite registration uses the new mode. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
$file = ABSPATH . 'journal-integration.json';
$config = json_decode( file_get_contents( $file ), true );
$config['index'] = get_permalink( $config['notes_id'] );
$config['category_url'] = get_category_link( $config['category_a'] );
if ( is_wp_error( $config['category_url'] ) || false === strpos( $config['category_url'], '/category/' ) ) { throw new RuntimeException( 'Pretty category route not registered after fresh bootstrap.' ); }
file_put_contents( $file, wp_json_encode( $config ) );
echo "Fresh-bootstrap pretty taxonomy/index routes exported for HTTP checks.\n";
