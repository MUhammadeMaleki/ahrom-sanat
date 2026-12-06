<?php
/** Shared footer menu and contact formatting. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_phone_uri( $number ) {
	$digits = preg_replace( '/[^0-9]/', '', $number );
	return $digits ? 'tel:' . ( 0 === strpos( $number, '+' ) ? '+' : '' ) . $digits : '';
}

function ahrom_sanat_footer_fallback( $args = array() ) {
	$links = array(
		array( __( 'معرفی مجموعه', 'ahrom-sanat' ), home_url( '/#about' ) ),
		array( __( 'خدمات', 'ahrom-sanat' ), home_url( '/#services' ) ),
		array( __( 'یادداشت', 'ahrom-sanat' ), ahrom_sanat_notes_url() ),
		array( __( 'تماس با ما', 'ahrom-sanat' ), ahrom_sanat_contact_url() ),
	);
	$html = '<ul class="footer-list">';
	foreach ( $links as $link ) {
		$html .= '<li><a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a></li>';
	}
	$html .= '</ul>';
	if ( isset( $args['echo'] ) && ! $args['echo'] ) {
		return $html;
	}
	echo $html; // All variable fragments escaped above.
}

function ahrom_sanat_filter_footer_menu( $items, $args ) {
	if ( 'footer' !== ( $args->theme_location ?? '' ) ) {
		return $items;
	}
	$items = ahrom_sanat_filter_header_menu( $items, (object) array( 'theme_location' => 'primary', 'preserve_contact' => true ) );
	return array_values( array_filter( $items, static function ( $item ) {
		if ( 'post_type_archive' === $item->type && 'project' === $item->object ) {
			return false;
		}
		if ( 'custom' !== $item->type ) {
			return true;
		}
		$host = wp_parse_url( $item->url, PHP_URL_HOST );
		if ( $host && $host !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return true;
		}
		$query = array();
		parse_str( wp_parse_url( $item->url, PHP_URL_QUERY ) ?? '', $query );
		if ( 'project' === ( $query['post_type'] ?? '' ) && empty( $query['p'] ) && empty( $query['project'] ) ) {
			return false;
		}
		$archive = get_post_type_archive_link( 'project' );
		$path = untrailingslashit( wp_parse_url( $item->url, PHP_URL_PATH ) ?? '' );
		$archive_path = $archive ? untrailingslashit( wp_parse_url( $archive, PHP_URL_PATH ) ?? '' ) : '';
		return ! ( '' !== $archive_path && $path === $archive_path );
	} ) );
}
add_filter( 'wp_nav_menu_objects', 'ahrom_sanat_filter_footer_menu', 10, 2 );
