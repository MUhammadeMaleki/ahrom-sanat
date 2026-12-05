<?php
/** Routing for the disposable integration server, never shipped with the theme. */
if ( 'cli-server' !== PHP_SAPI || ! getenv( 'WP_CI_ROOT' ) ) { http_response_code( 404 ); exit; }
$root = realpath( getenv( 'WP_CI_ROOT' ) );
$path = rawurldecode( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ?: '/' );
$file = realpath( $root . '/' . ltrim( $path, '/' ) );
if ( $file && 0 === strpos( $file, $root . DIRECTORY_SEPARATOR ) && is_file( $file ) ) { return false; }
require $root . '/index.php';
