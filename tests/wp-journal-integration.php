<?php
/** Retained HTTP fixtures, only in the disposable 127.0.0.1 CI WordPress. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function journal_integration_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function journal_integration_query( $args ) { $q = new WP_Query(); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; $q->query( $args ); return $q; }
$create = static function ( $args ) { $id = wp_insert_post( array_merge( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_content' => 'متن موقت فقط برای آزمون یکپارچه آرشیو.' ), $args ), true ); journal_integration_assert( ! is_wp_error( $id ), 'Integration fixture failed.' ); return $id; };
$front = $create( array( 'post_type' => 'page', 'post_title' => 'Journal integration front' ) );
$notes = $create( array( 'post_type' => 'page', 'post_title' => 'یادداشت‌های آزمون ۲۸', 'post_name' => 'journal28' ) );
update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $front ); update_option( 'page_for_posts', $notes );
$a = wp_insert_term( 'آزمون دسته الف۲۸', 'category', array( 'slug' => 'journal28-a' ) );
$b = wp_insert_term( 'آزمون دسته ب۲۸', 'category', array( 'slug' => 'journal28-b' ) );
$child = wp_insert_term( 'زیرشاخه آزمون۲۸', 'category', array( 'slug' => 'journal28-child', 'parent' => $a['term_id'] ) );
$ids = array();
for ( $i = 0; $i < 15; $i++ ) {
	$category = $i < 2 ? $child['term_id'] : ( $i < 9 ? $a['term_id'] : $b['term_id'] );
	$ids[] = $create( array( 'post_title' => 'AHROM28 یادداشت مهندسی آزمایشی ' . $i . ( 0 === $i ? ' EXCLUDE28' : '' ), 'post_date' => '2026-11-20 10:00:00', 'post_category' => array( $category ) ) );
}
$create( array( 'post_title' => 'فقط متن آزمایشی', 'post_content' => 'BODYONLY28 AHROM28', 'post_category' => array( $a['term_id'] ) ) );
foreach ( array( array( 'post_status' => 'draft' ), array( 'post_status' => 'private' ), array( 'post_password' => 'ci-only' ), array( 'post_type' => 'project' ) ) as $extra ) { $create( array_merge( array( 'post_title' => 'AHROM28 hidden' ), $extra ) ); }
$base = array( 's' => 'AHROM28', 'post_type' => 'post', 'journal_search' => '1' );
$first = journal_integration_query( $base ); $first_ids = wp_list_pluck( $first->posts, 'ID' );
journal_integration_assert( 15 === $first->found_posts && 7 === $first->post_count && 3 === (int) $first->max_num_pages && array_reverse( array_slice( $ids, 8 ) ) === $first_ids, 'Seven-item page, public visibility, title search or ID tiebreak failed.' );
$second = journal_integration_query( array_merge( $base, array( 'paged' => 2 ) ) ); $second_ids = wp_list_pluck( $second->posts, 'ID' );
$third = journal_integration_query( array_merge( $base, array( 'paged' => 3 ) ) );
journal_integration_assert( 7 === $second->post_count && 1 === $third->post_count && ! array_intersect( $first_ids, $second_ids ), 'Duplicate/missing records across pages.' );
$selected = journal_integration_query( array_merge( $base, array( 'cat' => $a['term_id'], 'paged' => 2 ) ) );
journal_integration_assert( 9 === $selected->found_posts && 2 === $selected->post_count && 10 === ahrom_sanat_journal_count( $a['term_id'] ), 'Combined filter or child-term pagination/count mismatch.' );
$excluded = journal_integration_query( array_merge( $base, array( 's' => 'AHROM28 -EXCLUDE28' ) ) );
journal_integration_assert( 14 === $excluded->found_posts, 'Native exclusion-prefix semantics were lost.' );
$body = journal_integration_query( array_merge( $base, array( 's' => 'BODYONLY28' ) ) ); journal_integration_assert( 0 === $body->post_count, 'Body-only match leaked into title search.' );
foreach ( array( '', '/%postname%/' ) as $structure ) {
	update_option( 'permalink_structure', $structure ); $GLOBALS['wp_rewrite']->init(); flush_rewrite_rules( false );
	journal_integration_query( array_merge( $base, array( 'cat' => $a['term_id'], 'paged' => 2 ) ) );
	$_SERVER['REQUEST_URI'] = '/?s=AHROM28&post_type=post&journal_search=1&cat=' . $a['term_id'] . '&paged=2';
	ob_start(); ahrom_sanat_journal_pagination(); $html = ob_get_clean();
	journal_integration_assert( false !== strpos( $html, 'aria-current="page"' ) && false !== strpos( $html, '۲' ), 'Pagination active page or Persian numeral missing.' );
	preg_match_all( '/href="([^"]+)"/', $html, $matches );
	foreach ( $matches[1] as $href ) { parse_str( wp_parse_url( html_entity_decode( $href ), PHP_URL_QUERY ), $query ); journal_integration_assert( 'AHROM28' === ( $query['s'] ?? '' ) && (string) $a['term_id'] === (string) ( $query['cat'] ?? '' ) && '1' === ( $query['journal_search'] ?? '' ), 'Native pagination lost filters.' ); }
}
update_option( 'permalink_structure', '/%postname%/' ); $GLOBALS['wp_rewrite']->init(); flush_rewrite_rules( false );
update_option( 'blogname', 'اهرم صنعت — آزمون یکپارچه' ); update_option( 'WPLANG', 'fa_IR' );
file_put_contents( ABSPATH . 'journal-integration.json', wp_json_encode( array( 'root' => home_url( '/' ), 'index' => get_permalink( $notes ), 'notes_id' => $notes, 'category_a' => $a['term_id'], 'category_b' => $b['term_id'], 'category_url' => get_category_link( $a['term_id'] ) ) ) );
echo "Journal integration: public 7/7/1 pages, stable tie order, no duplicates, category descendants, title-only/exclusion search, plain/pretty links passed. CI-only HTTP fixtures retained until job disposal.\n";
