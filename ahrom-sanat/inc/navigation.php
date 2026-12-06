<?php
/** Shared header routes and accessible WordPress menu enhancement. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

function ahrom_sanat_contact_url() {
	$page = get_page_by_path( 'contact' );
	if ( $page && 'publish' === $page->post_status ) {
		return get_permalink( $page );
	}
	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 1, 'meta_key' => '_wp_page_template', 'meta_value' => 'page-contact.php', 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	return $pages ? get_permalink( $pages[0] ) : home_url( '/contact/' );
}

function ahrom_sanat_notes_url() {
	$page = (int) get_option( 'page_for_posts' );
	if ( $page && 'publish' === get_post_status( $page ) ) {
		return get_permalink( $page );
	}
	return 'posts' === get_option( 'show_on_front' ) ? home_url( '/' ) : add_query_arg( 'post_type', 'post', home_url( '/' ) );
}

/** Resolve both pretty service URLs and WordPress's plain ?service=slug URLs. */
function ahrom_sanat_service_id_from_url( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( $host && $host !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return 0;
	}
	$id = url_to_postid( $url );
	if ( $id && 'service' === get_post_type( $id ) ) {
		return $id;
	}
	$query = array();
	parse_str( wp_parse_url( $url, PHP_URL_QUERY ) ?? '', $query );
	$type = get_post_type_object( 'service' );
	$slug = $type && is_string( $type->query_var ) ? ( $query[ $type->query_var ] ?? null ) : null;
	$post = is_string( $slug ) ? get_page_by_path( $slug, OBJECT, 'service' ) : null;
	return $post && 'service' === $post->post_type ? $post->ID : 0;
}

/** Apply readiness to both service-type items and local custom links, only in primary navigation. */
function ahrom_sanat_filter_header_menu( $items, $args ) {
	if ( 'primary' !== ( $args->theme_location ?? '' ) ) {
		return $items;
	}
	$removed = array();
	$contact_url = untrailingslashit( ahrom_sanat_contact_url() );
	foreach ( $items as $item ) {
		// Keep the dedicated header CTA; omit its duplicate from primary navigation only.
		$contact_item = ( 'post_type' === $item->type && 'page' === $item->object && ( 'page-contact.php' === get_page_template_slug( $item->object_id ) || 'contact' === get_post_field( 'post_name', $item->object_id ) ) ) || untrailingslashit( $item->url ) === $contact_url;
		if ( $contact_item && empty( $args->preserve_contact ) ) { $removed[ $item->ID ] = true; }
		$id = 'post_type' === $item->type && 'service' === $item->object ? (int) $item->object_id : 0;
		if ( ! $id && 'custom' === $item->type ) {
			$id = ahrom_sanat_service_id_from_url( $item->url );
		}
		if ( $id && ! ahrom_sanat_is_service_ready( $id ) ) {
			$removed[ $item->ID ] = true;
		}
	}
	// Remove descendants too: do not promote children of a hidden destination.
	do {
		$changed = false;
		foreach ( $items as $item ) {
			if ( isset( $removed[ $item->menu_item_parent ] ) && ! isset( $removed[ $item->ID ] ) ) {
				$removed[ $item->ID ] = true;
				$changed = true;
			}
		}
	} while ( $changed );
	return array_values( array_filter( $items, static function ( $item ) use ( $removed ) { return ! isset( $removed[ $item->ID ] ); } ) );
}
add_filter( 'wp_nav_menu_objects', 'ahrom_sanat_filter_header_menu', 10, 2 );

class Ahrom_Sanat_Header_Walker extends Walker_Nav_Menu {
	private $submenu_id = '';

	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		parent::start_el( $output, $data_object, $depth, $args, $current_object_id );
		if ( 0 === $depth && $this->has_children ) {
			$this->submenu_id = 'header-submenu-' . $data_object->ID;
			$output .= ahrom_sanat_submenu_button( $this->submenu_id, wp_strip_all_tags( $data_object->title ) );
		}
	}

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="sub-menu" id="' . esc_attr( $this->submenu_id ) . '">';
	}
}

function ahrom_sanat_submenu_button( $id, $title ) {
	return '<button class="submenu-toggle" type="button" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr( sprintf( __( 'زیرمنوی %s', 'ahrom-sanat' ), $title ) ) . '"><svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4"/></svg></button>';
}

/** No database writes: three navigation items; contact remains the separate CTA. */
function ahrom_sanat_header_fallback( $args = array() ) {
	$services = get_posts( array( 'post_type' => 'service', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'meta_key' => 'service_content_ready', 'meta_value' => '1' ) );
	$services = array_filter( $services, static function ( $post ) { return ahrom_sanat_is_service_ready( $post->ID ); } );
	$items = array(
		array( __( 'صفحه اصلی', 'ahrom-sanat' ), home_url( '/' ), is_front_page() ),
		array( __( 'خدمات', 'ahrom-sanat' ), home_url( '/#services' ), is_singular( 'service' ) ),
		array( __( 'یادداشت', 'ahrom-sanat' ), ahrom_sanat_notes_url(), ( is_home() && ! is_front_page() ) || is_singular( 'post' ) || is_category() || is_tag() ),
	);
	echo '<ul id="header-menu" class="header-links">';
	foreach ( $items as $index => $item ) {
		echo '<li' . ( $item[2] ? ' class="current-menu-item"' : '' ) . '><a href="' . esc_url( $item[1] ) . '"' . ( $item[2] ? ' aria-current="page"' : '' ) . '>' . esc_html( $item[0] ) . '</a>';
		if ( 1 === $index && $services ) {
			echo ahrom_sanat_submenu_button( 'header-services', $item[0] ); // Escaped by helper.
			echo '<ul class="sub-menu" id="header-services">';
			foreach ( $services as $service ) {
				echo '<li><a href="' . esc_url( get_permalink( $service ) ) . '"' . ( get_queried_object_id() === $service->ID ? ' aria-current="page"' : '' ) . '>' . esc_html( $service->post_title ) . '</a></li>';
			}
			echo '</ul>';
		}
		echo '</li>';
	}
	echo '</ul>';
}
