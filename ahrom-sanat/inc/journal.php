<?php
/** Public journal controls. No ACF dependency. @package AhromSanat */
defined( 'ABSPATH' ) || exit;

/** Card values are editorial; do not invent codes, reading times or stock media. */
function ahrom_sanat_journal_card_data( $post_id ) {
	if ( ! is_numeric( $post_id ) || (int) $post_id <= 0 || (float) $post_id !== (float) (int) $post_id ) { return array(); }
	$post = get_post( absint( $post_id ) );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) { return array(); }
	$field = static function ( $name ) use ( $post ) { return function_exists( 'get_field' ) ? ahrom_sanat_component_text( get_field( $name, $post->ID ) ) : ''; };
	$summary = $field( 'article_summary' );
	if ( '' === $summary ) { $summary = get_the_excerpt( $post ); }
	$summary = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $summary ) ), 42, '…' );
	$image_id = get_post_thumbnail_id( $post );
	if ( ! $image_id || ! wp_attachment_is_image( $image_id ) || 'trash' === get_post_status( $image_id ) ) { $image_id = 0; }
	$terms = get_the_category( $post->ID );
	$category = $terms ? $terms[0]->name : '';
	$current = is_category() ? get_queried_object_id() : absint( get_query_var( 'cat' ) );
	foreach ( $terms as $term ) { if ( $current === $term->term_id ) { $category = $term->name; break; } }
	return array(
		'id' => $post->ID, 'title' => get_the_title( $post ) ?: 'یادداشت بدون عنوان', 'url' => get_permalink( $post ),
		'code' => $field( 'article_code' ), 'reading_time' => $field( 'reading_time' ), 'summary' => $summary,
		'image_id' => $image_id, 'category' => $category, 'date' => get_the_date( '', $post ), 'datetime' => get_post_time( 'c', false, $post ),
	);
}

function ahrom_sanat_journal_number( $number, $padded = false ) {
	$value = $padded && $number < 10 ? sprintf( '%02d', $number ) : number_format_i18n( $number );
	return strtr( $value, array_combine( str_split( '0123456789' ), preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ) ) );
}

function ahrom_sanat_is_journal_query( $query ) {
	return $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_date() || $query->is_author() || ( $query->is_search() && 'post' === $query->get( 'post_type' ) );
}

/** Use the same public visibility for counters and the main journal query. */
function ahrom_sanat_journal_public_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ahrom_sanat_is_journal_query( $query ) ) {
		$query->set( 'post_type', 'post' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'has_password', false );
		$query->set( 'posts_per_page', 7 );
		$query->set( 'ignore_sticky_posts', true );
		if ( ! $query->get( 'orderby' ) ) { $query->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) ); }
	}
}
add_action( 'pre_get_posts', 'ahrom_sanat_journal_public_query' );
add_filter( 'query_vars', static function ( $vars ) { $vars[] = 'journal_search'; return $vars; } );

/** Explicitly opt in: ordinary site-wide searches retain WordPress's own search. */
function ahrom_sanat_journal_title_search( $search, $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || 'post' !== $query->get( 'post_type' ) || '1' !== (string) $query->get( 'journal_search' ) ) {
		return $search;
	}

	global $wpdb;
	$terms = $query->get( 'search_terms' );
	if ( ! is_array( $terms ) || ! $terms ) {
		return $search;
	}
	$clauses = array();
	$prefix = (string) apply_filters( 'wp_query_search_exclusion_prefix', '-' );
	$wildcard = $query->get( 'exact' ) ? '' : '%';
	foreach ( $terms as $term ) {
		$exclude = '' !== $prefix && 0 === strpos( $term, $prefix );
		if ( $exclude ) { $term = substr( $term, strlen( $prefix ) ); }
		$operator = $exclude ? 'NOT LIKE' : 'LIKE';
		$clauses[] = $wpdb->prepare( "{$wpdb->posts}.post_title {$operator} %s", $wildcard . $wpdb->esc_like( $term ) . $wildcard );
	}
	return ' AND (' . implode( ' AND ', $clauses ) . ") AND {$wpdb->posts}.post_password = '' ";
}
add_filter( 'posts_search', 'ahrom_sanat_journal_title_search', 10, 2 );

/** Canonical empty search also works with JavaScript disabled. */
function ahrom_sanat_journal_empty_search_redirect() {
	if ( ! is_search() || 'post' !== get_query_var( 'post_type' ) || '1' !== (string) get_query_var( 'journal_search' ) || '' !== trim( get_search_query( false ) ) ) { return; }
	$category = absint( get_query_var( 'cat' ) );
	$url = $category ? get_category_link( $category ) : ahrom_sanat_notes_url();
	if ( is_wp_error( $url ) ) { return; }
	$page = max( 1, (int) get_query_var( 'paged' ) );
	if ( $page > 1 ) { $url = add_query_arg( 'paged', $page, $url ); }
	wp_safe_redirect( $url, 302 );
	exit;
}
add_action( 'template_redirect', 'ahrom_sanat_journal_empty_search_redirect', 9 );

/** Native links preserve the entire current query on both plain and pretty permalinks. */
function ahrom_sanat_journal_pagination() {
	global $wp_query;
	$links = paginate_links( array( 'total' => (int) $wp_query->max_num_pages, 'current' => max( 1, (int) get_query_var( 'paged' ) ), 'type' => 'array', 'mid_size' => 1, 'prev_text' => 'قبلی', 'next_text' => 'بعدی', 'before_page_number' => '<span class="sr-only">صفحه </span>' ) );
	if ( ! $links ) { return; }
	echo '<nav class="pagination-bar" aria-label="صفحه‌بندی یادداشت‌ها">';
	foreach ( $links as $link ) {
		$link = preg_replace_callback( '/>([0-9]+)</', static function ( $match ) { return '>' . ahrom_sanat_journal_number( (int) $match[1] ) . '<'; }, $link );
		echo wp_kses_post( $link );
	}
	echo '</nav>';
}

function ahrom_sanat_journal_count( $category_id = 0 ) {
	$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 1, 'fields' => 'ids', 'ignore_sticky_posts' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false );
	if ( $category_id ) {
		$args['cat'] = absint( $category_id ); // Native category query includes descendants.
	}
	$query = new WP_Query( $args );
	return (int) $query->found_posts;
}

function ahrom_sanat_journal_categories() {
	$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$categories = array();
	$seed_slugs = array( 'machining-cnc', 'laser-cutting-forming', 'metallurgy-qc' );
	foreach ( $terms as $term ) {
		$count = ahrom_sanat_journal_count( $term->term_id );
		if ( $count || in_array( $term->slug, $seed_slugs, true ) || is_category( $term->term_id ) ) {
			$categories[] = array( 'term' => $term, 'count' => $count );
		}
	}
	usort( $categories, static function ( $a, $b ) use ( $seed_slugs ) {
		$a_order = array_search( $a['term']->slug, $seed_slugs, true );
		$b_order = array_search( $b['term']->slug, $seed_slugs, true );
		return ( false === $a_order ? 3 : $a_order ) <=> ( false === $b_order ? 3 : $b_order );
	} );
	return $categories;
}

/** Search and category controls preserve one another and reset pagination. */
function ahrom_sanat_journal_filter_url( $category_id = 0 ) {
	$search = get_search_query( false );
	if ( is_search() && '' !== $search ) {
		$args = array( 's' => $search, 'post_type' => 'post', 'journal_search' => '1' );
		if ( $category_id ) { $args['cat'] = absint( $category_id ); }
		return add_query_arg( $args, home_url( '/' ) );
	}
	return $category_id ? get_category_link( $category_id ) : ahrom_sanat_notes_url();
}
