<?php
/** Journal controls and visibility, disposable WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function journal_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function journal_query( $args ) { $query = new WP_Query(); $GLOBALS['wp_query'] = $query; $GLOBALS['wp_the_query'] = $query; $query->query( $args ); return $query; }
$old_query = $GLOBALS['wp_query']; $old_main = $GLOBALS['wp_the_query']; $old_post = $GLOBALS['post'] ?? null;
$ids = array(); $terms = array(); $options = array();
foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts' ) as $key ) { $options[$key] = get_option( $key ); }
try {
	journal_assert( '۰۳' === ahrom_sanat_journal_number( 3, true ) && '۰' === ahrom_sanat_journal_number( 0 ), 'Persian reference numerals failed.' );
	$before = ahrom_sanat_journal_count();
	$parent = wp_insert_term( 'کنترل کیفیت آزمایشی', 'category', array( 'slug' => 'journal-ci-parent' ) ); $terms[] = $parent['term_id'];
	$child = wp_insert_term( 'اندازه‌گیری آزمایشی', 'category', array( 'parent' => $parent['term_id'], 'slug' => 'journal-ci-child' ) ); $terms[] = $child['term_id'];
	$create = static function ( $data ) use ( &$ids ) { $id = wp_insert_post( array_merge( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'یادداشت آزمایشی', 'post_content' => 'متن آزمایشی برای بررسی چیدمان؛ این مطلب فقط در محیط آزمون ساخته می‌شود.' ), $data ), true ); journal_assert( ! is_wp_error( $id ), 'Post creation failed.' ); $ids[] = $id; return $id; };
	$title = $create( array( 'post_title' => 'کنترل کیفیت و اندازه‌گیری AHROMTITLE26', 'post_category' => array( $child['term_id'] ) ) );
	$body = $create( array( 'post_content' => 'AHROMTITLE26 فقط در متن و نه عنوان.', 'post_category' => array( $parent['term_id'] ) ) );
	$protected = $create( array( 'post_title' => 'AHROMTITLE26 protected', 'post_password' => 'ci-secret', 'post_category' => array( $parent['term_id'] ) ) );
	$create( array( 'post_status' => 'draft', 'post_category' => array( $parent['term_id'] ) ) );
	$create( array( 'post_status' => 'private', 'post_category' => array( $parent['term_id'] ) ) );
	$create( array( 'post_type' => 'project' ) );
	$front = $create( array( 'post_type' => 'page', 'post_title' => 'Front CI' ) );
	$notes = $create( array( 'post_type' => 'page', 'post_title' => 'Notes CI' ) );
	$page = $create( array( 'post_type' => 'page', 'post_title' => 'AHROMTITLE26 page' ) );
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $front ); update_option( 'page_for_posts', $notes );
	journal_assert( $before + 2 === ahrom_sanat_journal_count() && 2 === ahrom_sanat_journal_count( $parent['term_id'] ) && 1 === ahrom_sanat_journal_count( $child['term_id'] ), 'Counters leaked protected/draft/private/wrong-type posts or lost descendant categories.' );
	$query = journal_query( array( 's' => 'AHROMTITLE26', 'post_type' => 'post', 'journal_search' => '1' ) );
	journal_assert( array( $title ) === wp_list_pluck( $query->posts, 'ID' ), 'Title search included body-only, protected or page matches.' );
	$query = journal_query( array( 's' => 'AHROMTITLE26', 'post_type' => 'post' ) );
	journal_assert( 2 === $query->post_count, 'Non-opted-in search changed.' );
	$query = journal_query( array( 's' => 'AHROMTITLE26' ) );
	journal_assert( in_array( $page, wp_list_pluck( $query->posts, 'ID' ), true ), 'Site-wide search lost pages.' );
	$query = journal_query( array( 'post_type' => 'project' ) );
	journal_assert( ! ahrom_sanat_is_journal_query( $query ), 'Project archive treated as journal.' );
	$query = journal_query( array( 'cat' => $parent['term_id'], 's' => 'AHROMTITLE26', 'post_type' => 'post', 'journal_search' => '1' ) );
	journal_assert( 1 === $query->post_count && $title === $query->posts[0]->ID, 'Combined category/search failed.' );
	parse_str( wp_parse_url( ahrom_sanat_journal_filter_url( $child['term_id'] ), PHP_URL_QUERY ), $url_args );
	journal_assert( (string) $child['term_id'] === (string) $url_args['cat'] && 'AHROMTITLE26' === $url_args['s'] && ! isset( $url_args['paged'] ), 'Filter did not preserve search/reset page.' );
	$query = journal_query( array( 's' => "%' OR 1=1 --", 'post_type' => 'post', 'journal_search' => '1' ) );
	journal_assert( 0 === $query->post_count, 'Unsafe wildcard search matched posts.' );
	$export = static function ( $name, $args ) {
		journal_query( $args ); $GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
		ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/journal/archive' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
		journal_assert( 1 === substr_count( $html, '<main ' ) && 1 === substr_count( $html, '<h1 ' ) && false !== strpos( $html, '/assets/css/archive-blog.css' ) && false === strpos( $html, '/assets/css/home.css' ), 'Journal structure or asset isolation failed.' );
		journal_assert( false === strpos( $html, 'ci-secret' ) && false !== strpos( $html, 'role="search"' ) && false !== strpos( $html, 'aria-current="page"' ), 'Controls or visibility failed.' );
		file_put_contents( ABSPATH . $name, $html );
	};
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$export( 'journal-ci.html', array( 'page_id' => $notes ) );
	$export( 'journal-search-ci.html', array( 's' => 'AHROMTITLE26', 'post_type' => 'post', 'journal_search' => '1', 'cat' => $parent['term_id'] ) );
	$export( 'journal-empty-ci.html', array( 's' => 'هیچ‌نتیجه‌ای۲۶', 'post_type' => 'post', 'journal_search' => '1' ) );
	$query = journal_query( array( 'page_id' => $notes ) );
	journal_assert( ! in_array( $protected, wp_list_pluck( $query->posts, 'ID' ), true ) && get_permalink( $notes ) === ahrom_sanat_notes_url(), 'Index privacy or canonical route failed.' );
	echo "Journal: native routes, public counts including child terms, title-only opt-in, escaping, category/search preservation, project isolation and header fixtures passed.\n";
} finally {
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	foreach ( array_reverse( $terms ) as $id ) { wp_delete_term( $id, 'category' ); }
	foreach ( $options as $key => $value ) { update_option( $key, $value ); }
	$GLOBALS['wp_query'] = $old_query; $GLOBALS['wp_the_query'] = $old_main; $GLOBALS['post'] = $old_post;
}
