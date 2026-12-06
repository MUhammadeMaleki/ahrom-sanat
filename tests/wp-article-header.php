<?php
/** Header rendering fixtures; disposable CI WordPress only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function article_header_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function article_header_capture( $id ) { $GLOBALS['post'] = get_post( $id ); setup_postdata( $GLOBALS['post'] ); ob_start(); get_template_part( 'template-parts/article/header' ); return ob_get_clean(); }
$saved_query = $GLOBALS['wp_query']; $saved_main = $GLOBALS['wp_the_query']; $saved_post = $GLOBALS['post'] ?? null;
$created = array();
try {
	$make = static function ( $args ) use ( &$created ) { $id = wp_insert_post( array_merge( array( 'post_status' => 'publish', 'post_title' => 'اصول حفظ هم‌محوری و جلوگیری از تابیدگی در تراشکاری شفت‌های طویل فولادی', 'post_content' => '<p>بدنه مستقل مقاله، فقط برای آزمون محیط موقت.</p>' ), $args ), true ); article_header_assert( ! is_wp_error( $id ), 'Article insert failed.' ); $created[] = $id; return $id; };
	$id = $make( array( 'post_excerpt' => 'خلاصه بومی تحریریه برای آزمون هدر یادداشت فنی.' ) );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); article_header_assert( ! empty( $images ), 'Synthetic image required.' );
	set_post_thumbnail( $id, $images[0]->ID );
	$old_caption = $images[0]->post_excerpt; wp_update_post( array( 'ID' => $images[0]->ID, 'post_excerpt' => 'تصویر مصنوعی کنترل کیفیت، فقط محیط تست' ) );
	if ( function_exists( 'update_field' ) ) {
		update_field( 'field_ahrom_article_code', 'ART-01', $id ); update_field( 'field_ahrom_reading_time', '۶ دقیقه', $id ); update_field( 'field_ahrom_article_summary', 'در ماشین‌کاری قطعات دوار، ترکیب خطاهای ناشی از وزن قطعه و نیروهای براده‌برداری می‌تواند هم‌محوری نشیمنگاه‌ها را از محدوده تلرانس خارج کند. در این یادداشت فنی، راهکارهای اجرایی بررسی می‌شوند.', $id );
	}
	$html = article_header_capture( $id );
	article_header_assert( 1 === substr_count( $html, '<h1>' ) && false !== strpos( $html, '<time datetime=' ) && false !== strpos( $html, 'srcset=' ) && false !== strpos( $html, 'fetchpriority="high"' ) && false !== strpos( $html, 'cover-cad-outline' ) && false !== strpos( $html, '<figcaption' ), 'Native title/date/responsive image/CAD/caption missing.' );
	if ( function_exists( 'get_field' ) ) {
		article_header_assert( false !== strpos( $html, 'ARTICLE // ART-01' ) && false !== strpos( $html, 'زمان مطالعه: ۶ دقیقه' ) && false !== strpos( $html, 'در ماشین‌کاری' ), 'ACF header values missing.' );
		update_field( 'field_ahrom_article_code', '<script>alert(1)</script>CODE & test', $id ); update_field( 'field_ahrom_article_summary', '<img src=x onerror=alert(1)>خلاصه امن & تست', $id );
		$safe = article_header_capture( $id ); article_header_assert( false === strpos( $safe, '<script>' ) && false === strpos( $safe, '<img src=x' ) && false !== strpos( $safe, '&amp; test' ), 'Unsafe metadata output.' );
		update_field( 'field_ahrom_article_code', 'ART-01', $id ); update_field( 'field_ahrom_article_summary', 'در ماشین‌کاری قطعات دوار با طول بیش از ۲ متر، ترکیب خطاهای ناشی از وزن قطعه، نیروهای براده‌برداری و تنش‌های پسماند حرارتی می‌تواند هم‌محوری نشیمنگاه‌ها را از محدوده تلرانس خارج کند. در این یادداشت فنی، راهکارهای اجرایی بررسی می‌شوند.', $id );
	} else { article_header_assert( false === strpos( $html, 'post-doc-code' ) && false !== strpos( $html, 'خلاصه بومی' ), 'No-ACF fallback failed.' ); }
	$minimal = $make( array( 'post_title' => '' ) ); $plain = article_header_capture( $minimal );
	article_header_assert( false !== strpos( $plain, 'is-text-only' ) && false !== strpos( $plain, 'یادداشت بدون عنوان' ) && false === strpos( $plain, 'hero-cover-pane' ) && false === strpos( $plain, 'excerpt-summary-box' ), 'Empty fields produce placeholders or missing title fallback.' );
	$locked = $make( array( 'post_password' => 'ci-header-only', 'post_excerpt' => 'SECRET-HEADER' ) ); set_post_thumbnail( $locked, $images[0]->ID );
	if ( function_exists( 'update_field' ) ) { update_field( 'field_ahrom_article_summary', 'SECRET-ACF', $locked ); }
	$locked_html = article_header_capture( $locked ); article_header_assert( false === strpos( $locked_html, 'SECRET' ) && false === strpos( $locked_html, 'hero-cover-pane' ), 'Locked content leaks header metadata/image.' );
	$draft = $make( array( 'post_status' => 'draft', 'post_excerpt' => 'Preview summary' ) ); article_header_assert( 'Preview summary' === ahrom_sanat_article_header_data( $draft )['summary'], 'Editorial preview values unavailable.' );
	$wrong = $make( array( 'post_type' => 'page' ) ); article_header_assert( array() === ahrom_sanat_article_header_data( $wrong ), 'Non-post header accepted.' );
	$dead = wp_insert_attachment( array( 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) ); update_post_meta( $minimal, '_thumbnail_id', $dead ); wp_delete_attachment( $dead, true ); article_header_assert( 0 === ahrom_sanat_article_header_data( $minimal )['image_id'], 'Deleted image not omitted.' );
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	foreach ( array( 'rich' => $id, 'minimal' => $minimal, 'locked' => $locked ) as $name => $post_id ) {
		$q = new WP_Query( array( 'p' => $post_id, 'post_type' => 'post' ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q;
		$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
		ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/article/single' ); load_template( get_template_directory() . '/footer.php', false ); $full = ob_get_clean();
		article_header_assert( 1 === substr_count( $full, '<main ' ) && 1 === substr_count( $full, '<h1>' ) && false !== strpos( $full, '/assets/css/single-blog.css' ), 'Article shell/enqueue failed.' );
		if ( 'locked' === $name ) { article_header_assert( false !== strpos( $full, 'post-password-form' ) && false === strpos( $full, 'بدنه مستقل' ), 'Native password form/body protection failed.' ); }
		file_put_contents( ABSPATH . 'article-header-' . $name . '-ci.html', $full );
	}
	echo "Article header: native title/date/image/caption/category, ACF/no-ACF values, explicit excerpt, empty/deleted media, escaping, draft preview, locked content, post-only routing and full shell passed.\n";
} finally {
	if ( isset( $old_caption ) ) { wp_update_post( array( 'ID' => $images[0]->ID, 'post_excerpt' => $old_caption ) ); }
	foreach ( $created as $post_id ) { wp_delete_post( $post_id, true ); }
	$GLOBALS['wp_query'] = $saved_query; $GLOBALS['wp_the_query'] = $saved_main; $GLOBALS['post'] = $saved_post;
}
