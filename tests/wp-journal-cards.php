<?php
/** Article cards and real query layouts; disposable CI site only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function journal_cards_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function journal_cards_capture( $id ) { ob_start(); get_template_part( 'template-parts/cards/article-card', null, array( 'post_id' => $id ) ); return ob_get_clean(); }
function journal_cards_query( $args ) { $q = new WP_Query(); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; $q->query( $args ); return $q; }
$saved_query = $GLOBALS['wp_query']; $saved_main = $GLOBALS['wp_the_query']; $saved_post = $GLOBALS['post'] ?? null;
$options = array(); foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts' ) as $key ) { $options[$key] = get_option( $key ); }
$created = array(); $articles = array();
try {
	$create = static function ( $data ) use ( &$created ) { $id = wp_insert_post( array_merge( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'یادداشت آزمایشی QC27', 'post_excerpt' => 'خلاصه بومی یادداشت برای آزمون کارت، فقط در محیط موقت وردپرس.' ), $data ), true ); journal_cards_assert( ! is_wp_error( $id ), 'Article fixture failed.' ); $created[] = $id; return $id; };
	$front = $create( array( 'post_type' => 'page', 'post_title' => 'Front cards CI' ) ); $notes = $create( array( 'post_type' => 'page', 'post_title' => 'Notes cards CI' ) );
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $front ); update_option( 'page_for_posts', $notes );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); journal_cards_assert( ! empty( $images ), 'Synthetic media missing.' );
	$titles = array( 'اصول کنترل هم‌محوری و بررسی قطعات دوار', 'بررسی کیفیت لبه برش و آماده‌سازی قطعات', 'راهنمای تفسیر تلرانس‌های هندسی در نقشه ساخت', 'انتخاب ابزار و پارامترهای ماشین‌کاری', 'اهمیت بررسی متریال پیش از شروع ساخت', 'گسترده‌گیری و طراحی قطعات ورق‌کاری', 'توالی ساخت و کنترل قطعات پیچیده' );
	foreach ( $titles as $index => $title ) {
		$id = $create( array( 'post_title' => $title . ' QC27', 'post_date' => '2026-11-' . sprintf( '%02d', 20 - $index ) . ' 10:00:00' ) ); $articles[] = $id; set_post_thumbnail( $id, $images[0]->ID );
		if ( function_exists( 'update_field' ) ) { update_field( 'field_ahrom_article_code', 'ART // ' . sprintf( '%02d', $index + 1 ), $id ); update_field( 'field_ahrom_reading_time', '۶ دقیقه', $id ); update_field( 'field_ahrom_article_summary', 'خلاصه تحریریه آزمایشی برای بررسی کارت‌های یادداشت، هندسه تصویر، چیدمان واکنش‌گرا و خوانایی متن. این محتوا فقط در محیط موقت تست است.', $id ); }
	}
	$rich = journal_cards_capture( $articles[0] );
	journal_cards_assert( false !== strpos( $rich, 'srcset=' ) && false !== strpos( $rich, 'loading="lazy"' ) && false !== strpos( $rich, '<time' ) && false !== strpos( $rich, '<h2 ' ) && 1 === substr_count( $rich, '<a ' ) && false !== strpos( $rich, 'aria-labelledby=' ), 'Native card media, metadata, heading or accessible link failed.' );
	if ( function_exists( 'get_field' ) ) {
		$data = ahrom_sanat_journal_card_data( $articles[0] ); journal_cards_assert( 'ART // 01' === $data['code'] && '۶ دقیقه' === $data['reading_time'] && false !== strpos( $data['summary'], 'خلاصه تحریریه' ), 'Editorial ACF values not preferred.' );
		update_field( 'field_ahrom_article_code', '<img src=x onerror=alert(1)>', $articles[0] );
		journal_cards_assert( false === strpos( journal_cards_capture( $articles[0] ), '<img src=x' ), 'Article code was not escaped.' ); update_field( 'field_ahrom_article_code', 'ART // 01', $articles[0] );
	} else { journal_cards_assert( false === strpos( $rich, 'tpc-read-badge' ) && false === strpos( $rich, 'tpc-doc-id' ) && false !== strpos( $rich, 'خلاصه بومی' ), 'No-ACF optional metadata/native summary fallback failed.' ); }
	$minimal = $create( array( 'post_title' => '', 'post_excerpt' => '', 'post_content' => '<p></p>' ) );
	$plain = journal_cards_capture( $minimal ); journal_cards_assert( false !== strpos( $plain, 'is-text-only' ) && false !== strpos( $plain, 'یادداشت بدون عنوان' ) && false === strpos( $plain, 'tpc-media-wrap' ) && false === strpos( $plain, '<p>' ) && false !== strpos( $plain, 'tpc-text-meta' ), 'Minimal card has empty media/body or lacks native date/title fallback.' );
	$deleted = wp_insert_attachment( array( 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) ); update_post_meta( $minimal, '_thumbnail_id', $deleted ); wp_delete_attachment( $deleted, true ); journal_cards_assert( false === strpos( journal_cards_capture( $minimal ), 'tpc-media-wrap' ), 'Deleted thumbnail rendered an empty frame.' );
	$draft = $create( array( 'post_status' => 'draft' ) ); $protected = $create( array( 'post_password' => 'ci-only' ) );
	$long = $create( array( 'post_excerpt' => implode( ' ', array_fill( 0, 60, 'word' ) ) ) ); $long_data = ahrom_sanat_journal_card_data( $long );
	journal_cards_assert( '…' === substr( $long_data['summary'], -3 ) && false === strpos( $long_data['summary'], '&hellip;' ), 'Long summary renders a literal HTML entity instead of an ellipsis.' );
	journal_cards_assert( '' === journal_cards_capture( $draft ) && '' === journal_cards_capture( $protected ) && '' === journal_cards_capture( $front ) && '' === journal_cards_capture( 99999999 ), 'Private/wrong-type/missing cards rendered.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$export = static function ( $file, $query_args, $expected, $editorial ) {
		journal_cards_query( $query_args ); $GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
		ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/journal/archive' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
		journal_cards_assert( $expected === substr_count( $html, 'class="tech-post-card ' ) && $editorial === ( false !== strpos( $html, 'journal-results innovative-posts-grid is-editorial-mode' ) ), 'Wrong article count or editorial/filtered mode.' );
		file_put_contents( ABSPATH . $file, $html );
	};
	$base = array( 'posts_per_page' => 7, 'post__in' => $articles, 'orderby' => 'post__in' );
	$export( 'journal-cards-ci.html', array_merge( $base, array( 'page_id' => $notes ) ), 7, true );
	$export( 'journal-cards-filtered-ci.html', array_merge( $base, array( 's' => 'QC27', 'post_type' => 'post', 'journal_search' => '1' ) ), 7, false );
	$export( 'journal-cards-minimal-ci.html', array( 'page_id' => $notes, 'post__in' => array( $minimal ) ), 1, true );
	$export( 'journal-cards-empty-ci.html', array( 'page_id' => $notes, 'post__in' => array( 99999999 ) ), 0, true );
	$export( 'journal-cards-no-match-ci.html', array( 's' => 'NO-MATCH-27', 'post_type' => 'post', 'journal_search' => '1' ), 0, false );
	echo "Journal cards: public guards, native media/date/excerpt, optional ACF values, escaping, minimal/deleted image, seven-card editorial/filtered queries and both empty states passed.\n";
} finally {
	foreach ( $created as $id ) { wp_delete_post( $id, true ); } foreach ( $options as $key => $value ) { update_option( $key, $value ); }
	$GLOBALS['wp_query'] = $saved_query; $GLOBALS['wp_the_query'] = $saved_main; $GLOBALS['post'] = $saved_post;
}
