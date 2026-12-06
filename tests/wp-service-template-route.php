<?php
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
$file = ABSPATH . 'service-template-route-ci.json'; $data = json_decode( file_get_contents( $file ), true ); $post = get_post( $data['id'] ?? 0 );
if ( ! $post || 'service' !== $post->post_type || 'draft' !== $post->post_status || 'service-template-ci' !== $post->post_name ) { throw new RuntimeException( 'Unexpected service fixture.' ); }
wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'publish' ) ); file_put_contents( $file, wp_json_encode( array( 'id' => $post->ID, 'url' => get_permalink( $post->ID ) ) ) );
echo "Service HTTP route published after isolated tests.\n";
