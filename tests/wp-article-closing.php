<?php
/** Closing recommendations/CTA; all mutations require the disposable CI site. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function article_closing_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function article_closing_query( $id ) { $q = new WP_Query( array( 'p' => $id ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; return $q; }
function article_closing_capture( $id ) { $q = article_closing_query( $id ); $q->the_post(); ob_start(); get_template_part( 'template-parts/article/closing' ); return ob_get_clean(); }
function article_closing_export( $id, $name ) {
	article_closing_query( $id ); $GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
	ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/article/single' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
	article_closing_assert( false !== strpos( $html, '/assets/css/article-cards.css' ) && 1 === substr_count( $html, '<main ' ), 'Shared card CSS or single shell missing.' );
	file_put_contents( ABSPATH . 'article-closing-' . $name . '-ci.html', $html );
}
$saved = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null );
$options = array(); foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts', 'sticky_posts' ) as $key ) { $options[$key] = get_option( $key ); }
$created = array(); $terms = array(); $statuses = array();
try {
	// Isolate counts without altering existing fixtures permanently (CI only).
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $old ) { $statuses[$old->ID] = $old->post_status; wp_update_post( array( 'ID' => $old->ID, 'post_status' => 'draft' ) ); }
	$make = static function ( $args = array() ) use ( &$created ) { $id = wp_insert_post( array_merge( array( 'post_status' => 'publish', 'post_title' => 'یادداشت آزمایشی QC31', 'post_excerpt' => 'خلاصه نمونه برای بررسی کارت یادداشت مرتبط در محیط موقت.', 'post_date' => '2026-11-01 10:00:00' ), $args ), true ); article_closing_assert( ! is_wp_error( $id ), 'Closing fixture insert failed.' ); $created[] = $id; return $id; };
	$front = $make( array( 'post_type' => 'page', 'post_title' => 'Closing front CI' ) ); $notes = $make( array( 'post_type' => 'page', 'post_title' => 'Closing notes CI' ) );
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $front ); update_option( 'page_for_posts', $notes );
	$current = $make( array( 'post_title' => 'بررسی حفظ هم‌محوری قطعات و اجرای کنترل‌های کارگاهی', 'post_content' => '<h2>جمع‌بندی یادداشت</h2><p>این متن فقط نمونه آزمون CTA و مطالب مرتبط است و هیچ ادعای فنی یا تجاری نهایی محسوب نمی‌شود.</p>' ) );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	article_closing_assert( array() === ahrom_sanat_article_related_ids( $current ) && array() === ahrom_sanat_article_cta_data( $current ), 'Empty recommendations or missing contact guard failed.' );
	$html = article_closing_capture( $current ); article_closing_assert( false === strpos( $html, 'related-posts-section' ) && false === strpos( $html, 'article-cta-section' ) && false !== strpos( $html, 'article-archive-link' ), 'Empty state must retain archive, not empty sections.' ); article_closing_export( $current, 'empty' );
	$contact = $make( array( 'post_type' => 'page', 'post_name' => 'contact', 'post_title' => 'تماس نمونه CI' ) );
	$data = ahrom_sanat_article_cta_data( $current ); article_closing_assert( get_permalink( $contact ) === $data['link']['url'] && 0 === $data['image'], 'CTA public contact/no-image fallback failed.' );
	$html = article_closing_capture( $current ); article_closing_assert( false !== strpos( $html, 'photo-cta-box--text-only' ) && false === strpos( $html, 'photo-cta-bg' ), 'No-ACF CTA rendered a fake image.' ); article_closing_export( $current, 'text' );
	foreach ( array( array( 'post_status' => 'draft' ), array( 'post_status' => 'publish', 'post_password' => 'ci-only' ) ) as $bad_contact ) { wp_update_post( array_merge( array( 'ID' => $contact ), $bad_contact ) ); article_closing_assert( array() === ahrom_sanat_article_cta_data( $current ), 'Draft/locked contact linked by CTA.' ); }
	wp_update_post( array( 'ID' => $contact, 'post_password' => '', 'post_status' => 'publish' ) );
	$category_a = wp_insert_term( 'QC31 مشترک', 'category' ); $category_b = wp_insert_term( 'QC31 دیگر', 'category' ); article_closing_assert( ! is_wp_error( $category_a ) && ! is_wp_error( $category_b ), 'Categories failed.' ); $terms = array( $category_a['term_id'], $category_b['term_id'] );
	wp_set_post_categories( $current, array( $terms[0] ) );
	$matching = array();
	foreach ( array( 'انتخاب اینسرت و پارامترهای ماشین‌کاری', 'تفسیر تلرانس‌های هندسی و کنترل کیفیت', 'راهنمای بررسی متریال پیش از ساخت', 'یادداشت قدیمی مشترک' ) as $i => $title ) { $id = $make( array( 'post_title' => $title, 'post_date' => '2026-11-' . sprintf( '%02d', 20 - $i ) . ' 10:00:00', 'post_category' => array( $terms[0] ) ) ); $matching[] = $id; }
	$unrelated = $make( array( 'post_title' => 'تازه‌ترین یادداشت عمومی دیگر', 'post_date' => '2026-11-28 10:00:00', 'post_category' => array( $terms[1] ) ) );
	$blocked = array(); foreach ( array( array( 'post_status' => 'draft' ), array( 'post_status' => 'private' ), array( 'post_password' => 'ci-related' ), array( 'post_type' => 'page' ), array( 'post_type' => 'project' ), array( 'post_status' => 'future', 'post_date' => '2030-01-01 10:00:00' ) ) as $args ) { $blocked[] = $make( array_merge( array( 'post_category' => array( $terms[0] ), 'post_date' => '2026-11-29 10:00:00' ), $args ) ); }
	update_option( 'sticky_posts', array( $unrelated, $matching[3] ) );
	$before = $GLOBALS['post']->ID; $query_before = $GLOBALS['wp_query'];
	$ids = ahrom_sanat_article_related_ids( $current ); article_closing_assert( array_slice( $matching, 0, 3 ) === $ids && $GLOBALS['post']->ID === $before && $GLOBALS['wp_query'] === $query_before, 'Category priority, stable order, sticky/current/visibility guards or loop preservation failed.' );
	wp_set_post_categories( $matching[1], array( $terms[1] ) ); wp_set_post_categories( $matching[2], array( $terms[1] ) ); wp_set_post_categories( $matching[3], array( $terms[1] ) );
	article_closing_assert( array( $matching[0], $unrelated, $matching[1] ) === ahrom_sanat_article_related_ids( $current ), 'Latest-public fallback or duplicate guard failed.' );
	wp_update_post( array( 'ID' => $matching[2], 'post_date' => '2026-11-28 10:00:00' ) ); article_closing_assert( array( $matching[0], $unrelated, $matching[2] ) === ahrom_sanat_article_related_ids( $current ), 'Equal-date ID tiebreaker failed.' );
	// Restore the reference grid's three matching cards with heterogeneous lengths.
	foreach ( array_slice( $matching, 0, 3 ) as $id ) { wp_set_post_categories( $id, array( $terms[0] ) ); }
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); article_closing_assert( ! empty( $images ), 'Synthetic image missing.' );
	foreach ( array_slice( $matching, 0, 3 ) as $i => $id ) { set_post_thumbnail( $id, $images[0]->ID ); if ( function_exists( 'update_field' ) ) { update_field( 'field_ahrom_article_code', 'ART-0' . ( $i + 1 ), $id ); update_field( 'field_ahrom_reading_time', '۶ دقیقه', $id ); } }
	if ( function_exists( 'update_field' ) ) {
		update_field( 'field_ahrom_home_cta', array( 'image' => $images[0]->ID, 'title' => 'متن خانه نباید جایگزین دعوت مقاله شود' ), $front );
		$data = ahrom_sanat_article_cta_data( $current ); article_closing_assert( $images[0]->ID === $data['image'] && false === strpos( $data['title'], 'متن خانه' ), 'Configured home image or article copy failed.' );
		$html = article_closing_capture( $current ); article_closing_assert( false !== strpos( $html, 'class="photo-cta-bg"' ) && false !== strpos( $html, 'aria-hidden="true"' ) && false !== strpos( $html, 'srcset=' ), 'Native decorative CTA image failed.' );
		wp_update_post( array( 'ID' => $front, 'post_password' => 'ci-front' ) ); article_closing_assert( 0 === ahrom_sanat_article_cta_data( $current )['image'], 'Protected front page photo leaked.' ); wp_update_post( array( 'ID' => $front, 'post_password' => '' ) );
		$dead = wp_insert_attachment( array( 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) ); wp_delete_attachment( $dead, true ); update_field( 'field_ahrom_home_cta', array( 'image' => $dead ), $front ); $html = article_closing_capture( $current ); article_closing_assert( false !== strpos( $html, 'photo-cta-box--text-only' ) && false === strpos( $html, 'photo-cta-bg' ), 'Deleted photo left an empty frame.' ); update_field( 'field_ahrom_home_cta', array( 'image' => $images[0]->ID ), $front );
	}
	$html = article_closing_capture( $current ); article_closing_assert( 3 === substr_count( $html, 'class="tech-post-card' ) && 3 === substr_count( $html, '<h3 ' ) && false !== strpos( $html, 'id="article-related-title"' ) && false !== strpos( $html, esc_url( get_permalink( $notes ) ) ), 'Shared card heading levels or archive link failed.' );
	article_closing_export( $current, function_exists( 'get_field' ) ? 'rich' : 'no-acf' );
	wp_update_post( array( 'ID' => $current, 'post_content' => '' ) ); article_closing_export( $current, 'no-body' ); wp_update_post( array( 'ID' => $current, 'post_content' => '<p>بدنه نمونه آزمون پایانی.</p>', 'post_password' => 'ci-current' ) );
	article_closing_assert( array() === ahrom_sanat_article_related_ids( $current ) && array() === ahrom_sanat_article_cta_data( $current ), 'Locked current article leaked closing data.' ); article_closing_export( $current, 'locked' ); wp_update_post( array( 'ID' => $current, 'post_password' => '' ) );
	foreach ( array_merge( array_slice( $matching, 1 ), array( $unrelated ) ) as $id ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); }
	delete_post_thumbnail( $matching[0] ); article_closing_assert( array( $matching[0] ) === ahrom_sanat_article_related_ids( $current ), 'Scarce data created placeholders.' ); article_closing_export( $current, 'one' );
	article_closing_assert( array() === ahrom_sanat_article_related_ids( $front ) && array() === ahrom_sanat_article_cta_data( $front ), 'Wrong post type accepted.' );
	echo "Article closing: category-first public suggestions, latest fallback, deterministic ties/sticky/duplicates/current/visibility guards, zero/one/three cards, loop preservation, contact guards, ACF/no-ACF shared/deleted/protected photo, locked/no-body layouts and shared heading levels passed.\n";
} finally {
	foreach ( $created as $id ) { wp_delete_post( $id, true ); } foreach ( $terms as $term ) { wp_delete_term( $term, 'category' ); }
	foreach ( $statuses as $id => $status ) { wp_update_post( array( 'ID' => $id, 'post_status' => $status ) ); } foreach ( $options as $key => $value ) { update_option( $key, $value ); }
	list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $saved;
}
