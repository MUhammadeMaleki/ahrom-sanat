<?php
/** Real editor/media rendering; disposable CI site only. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function article_body_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function article_body_query( $id, $page = 1 ) { $q = new WP_Query( array( 'p' => $id, 'page' => $page ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; return $q; }
function article_body_capture( $id, $page = 1 ) { $q = article_body_query( $id, $page ); $q->the_post(); ob_start(); get_template_part( 'template-parts/article/body' ); return ob_get_clean(); }
function article_body_export( $id, $name, $page = 1 ) {
	article_body_query( $id, $page ); $GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
	ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/article/single' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
	article_body_assert( false !== strpos( $html, '/assets/css/article-prose.css' ) && 1 === substr_count( $html, '<main ' ), 'Body stylesheet or single shell missing.' );
	file_put_contents( ABSPATH . 'article-body-' . $name . '-ci.html', $html );
}
$saved = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null ); $created = array();
try {
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	foreach ( array( '', '<p> </p>', '<p>&nbsp;</p>', '<!-- wp:paragraph --><p></p><!-- /wp:paragraph -->' ) as $empty ) { article_body_assert( ! ahrom_sanat_article_has_body( $empty ), 'Empty editor content counted as body.' ); }
	foreach ( array( '<img src="x">', '<iframe src="x"></iframe>', '<hr>', 'متن' ) as $body ) { article_body_assert( ahrom_sanat_article_has_body( $body ), 'Meaningful body omitted.' ); }
	$styles = WP_Block_Styles_Registry::get_instance(); article_body_assert( $styles->is_registered( 'core/group', 'tech-callout' ) && $styles->is_registered( 'core/image', 'inline-figure' ) && current_theme_supports( 'editor-styles' ), 'Native editor style registration missing.' );
	$make = static function ( $args = array() ) use ( &$created ) { $id = wp_insert_post( array_merge( array( 'post_status' => 'publish', 'post_title' => 'یادداشت کنترل کیفیت بدنه و رسانه، فقط محیط آزمون' ), $args ), true ); article_body_assert( ! is_wp_error( $id ), 'Body fixture failed.' ); $created[] = $id; return $id; };
	$id = $make();
	article_body_assert( '' === article_body_capture( $id ), 'Completely empty body emitted a card/divider/section.' );
	wp_update_post( array( 'ID' => $id, 'post_content' => '<!-- wp:paragraph --><p>&nbsp;</p><!-- /wp:paragraph -->' ) ); article_body_assert( '' === article_body_capture( $id ), 'Empty paragraph emitted body shell.' );
	article_body_export( $id, 'empty' );
	$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); article_body_assert( ! empty( $images ), 'Synthetic image missing.' );
	$image = wp_get_attachment_image( $images[0]->ID, 'large', false, array( 'alt' => 'تصویر مصنوعی کنترل کیفیت' ) );
	$content = '<!-- wp:heading --><h2 class="wp-block-heading">۱. کنترل تکیه‌گاه و دقت ماشین‌کاری</h2><!-- /wp:heading -->';
	$content .= '<!-- wp:paragraph --><p>این محتوای آزمایشی برای بررسی خوانایی متن فنی، فاصله خطوط و قاب تصویر در محیط موقت وردپرس است. هیچ ادعای تجاری یا محتوای نهایی مشتری محسوب نمی‌شود. <a href="#body-details">رفتن به جزئیات بررسی</a></p><!-- /wp:paragraph -->';
	$content .= '<!-- wp:image {"id":' . $images[0]->ID . ',"sizeSlug":"large","className":"is-style-inline-figure"} --><figure class="wp-block-image size-large is-style-inline-figure">' . $image . '<figcaption class="wp-element-caption">تصویر مصنوعی برای آزمون قاب اینسرتی و کپشن</figcaption></figure><!-- /wp:image -->';
	$content .= '<!-- wp:group {"className":"is-style-tech-callout"} --><div class="wp-block-group is-style-tech-callout"><!-- wp:paragraph --><p><strong>نکته اجرایی کارگاه</strong></p><!-- /wp:paragraph --><!-- wp:paragraph --><p>اطلاعات فنی و دستورالعمل‌ها باید توسط مسئول محتوا بررسی و تکمیل شوند.</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
	$content .= '<h2 id="body-details">۲. جزئیات و جمع‌بندی</h2><ul><li>کنترل ابعادی</li><li>ثبت نتایج</li></ul><ol><li>آماده‌سازی</li><li>بازبینی</li></ol><blockquote><p>نقل قول آزمایشی برای بررسی ظاهر محتوای ویرایشگر.</p><cite>واحد کنترل کیفیت — نمونه تست</cite></blockquote>';
	$content .= '<figure class="wp-block-table"><table><thead><tr><th>مرحله</th><th>معیار بررسی</th></tr></thead><tbody><tr><td>اندازه‌گیری</td><td>مطابقت با نقشه</td></tr></tbody></table><figcaption>جدول بومی وردپرس</figcaption></figure><pre class="wp-block-code"><code>G01 X10 Y20\nLONG_' . str_repeat( 'CODE', 80 ) . '</code></pre>';
	$content .= '<p>[article_ci_note]</p>';
	add_shortcode( 'article_ci_note', static function () { return '<strong>SHORTCODE-RENDERED</strong>'; } );
	wp_update_post( array( 'ID' => $id, 'post_content' => $content ) );
	$html = article_body_capture( $id ); article_body_assert( false !== strpos( $html, 'article-prose' ) && false !== strpos( $html, 'SHORTCODE-RENDERED' ) && false !== strpos( $html, 'is-style-tech-callout' ) && false === strpos( $html, 'intro-media-stack' ) && false === strpos( $html, 'media-file-box' ), 'Native blocks/shortcodes or no-media guard failed.' );
	if ( function_exists( 'update_field' ) ) {
		// Native upload retained only in this disposable site for browser download checks.
		$upload = wp_upload_bits( 'article-ci-attachment.txt', null, "CI article attachment only.\n" ); article_body_assert( empty( $upload['error'] ), 'Attachment upload failed.' );
		$file = wp_insert_attachment( array( 'post_title' => 'چک‌لیست نمونه کنترل کیفیت', 'post_status' => 'inherit', 'post_mime_type' => 'text/plain' ), $upload['file'] );
		foreach ( range( 0, 7 ) as $mask ) {
			update_field( 'field_ahrom_article_video_url', $mask & 1 ? home_url( '/article-ci.webm' ) : '', $id ); update_field( 'field_ahrom_article_audio_url', $mask & 2 ? home_url( '/article-ci.wav' ) : '', $id ); update_field( 'field_ahrom_article_attachment_file', $mask & 4 ? $file : '', $id );
			$html = article_body_capture( $id );
			article_body_assert( (bool) ( $mask & 1 ) === ( false !== strpos( $html, '<video ' ) ) && (bool) ( $mask & 2 ) === ( false !== strpos( $html, '<audio ' ) ) && (bool) ( $mask & 4 ) === ( false !== strpos( $html, 'class="media-file-box"' ) ) && (bool) ( $mask & 3 ) === ( false !== strpos( $html, 'intro-media-stack' ) ), 'Wrong optional wrapper presence for mask ' . $mask );
			article_body_export( $id, 'mask-' . $mask );
		}
		article_body_assert( strpos( $html, '<video ' ) < strpos( $html, 'class="article-prose"' ) && strpos( $html, 'class="media-file-box"' ) > strpos( $html, 'class="article-prose"' ), 'Media/body/attachment order wrong.' );
		update_field( 'field_ahrom_article_video_poster', $images[0]->ID, $id ); update_field( 'field_ahrom_article_attachment_label', 'دریافت چک‌لیست', $id ); article_body_export( $id, 'rich' );
		article_body_assert( false !== strpos( article_body_capture( $id ), ' poster=' ), 'Optional poster missing.' );
		wp_update_post( array( 'ID' => $id, 'post_password' => 'ci-article-body' ) ); article_body_assert( array() === ahrom_sanat_get_article_media( $id ), 'Locked helper leaked media.' );
		$html = article_body_capture( $id ); article_body_assert( false !== strpos( $html, 'post-password-form' ) && false === strpos( $html, '<video ' ) && false === strpos( $html, 'media-file-box' ) && false === strpos( $html, 'SHORTCODE-RENDERED' ), 'Locked article leaks media/body.' ); article_body_export( $id, 'locked' );
		wp_update_post( array( 'ID' => $id, 'post_password' => '' ) );
		update_field( 'field_ahrom_article_video_url', '', $id ); update_field( 'field_ahrom_article_audio_url', '', $id ); update_field( 'field_ahrom_article_attachment_file', '', $id ); article_body_assert( false === strpos( article_body_capture( $id ), 'intro-media-stack' ) && false === strpos( article_body_capture( $id ), 'media-file-box' ), 'Orphan poster/label rendered wrappers.' );
		update_field( 'field_ahrom_article_video_url', 'javascript:alert(1)', $id ); update_field( 'field_ahrom_article_audio_url', '/relative.wav', $id ); article_body_assert( false === strpos( article_body_capture( $id ), 'intro-media-stack' ), 'Unsafe/relative source rendered.' );
		update_field( 'field_ahrom_article_video_url', '', $id ); update_field( 'field_ahrom_article_audio_url', '', $id );
		$dead = wp_insert_attachment( array( 'post_status' => 'inherit', 'post_mime_type' => 'text/plain', 'guid' => home_url( '/deleted-ci.txt' ) ) ); update_field( 'field_ahrom_article_attachment_file', $dead, $id ); wp_delete_attachment( $dead, true ); article_body_assert( false === strpos( article_body_capture( $id ), 'media-file-box' ), 'Deleted attachment emitted a file box.' ); update_field( 'field_ahrom_article_attachment_file', '', $id );
		wp_update_post( array( 'ID' => $id, 'post_content' => '' ) ); update_field( 'field_ahrom_article_video_url', home_url( '/article-ci.webm' ), $id ); update_field( 'field_ahrom_article_video_poster', '', $id ); article_body_export( $id, 'media-only' );
		$html = article_body_capture( $id ); article_body_assert( false !== strpos( $html, '<video ' ) && false === strpos( $html, 'article-prose' ), 'Media-only post emitted empty prose.' ); update_field( 'field_ahrom_article_video_url', '', $id );
	} else { article_body_export( $id, 'no-acf' ); }

	wp_update_post( array( 'ID' => $id, 'post_content' => '<p>FIRST-PAGE-CONTENT</p><!--nextpage--><p>SECOND-PAGE-CONTENT</p>' ) );
	$html = article_body_capture( $id ); article_body_assert( false !== strpos( $html, 'FIRST-PAGE-CONTENT' ) && false === strpos( $html, 'SECOND-PAGE-CONTENT' ) && false !== strpos( $html, 'article-page-links' ), 'Native multi-page first page failed.' );
	$html = article_body_capture( $id, 2 ); article_body_assert( false !== strpos( $html, 'SECOND-PAGE-CONTENT' ) && false === strpos( $html, 'FIRST-PAGE-CONTENT' ), 'Native multi-page second page failed.' ); article_body_export( $id, 'multipage', 2 );
	echo "Article body: empty/meaningful content, native block styles, filters/shortcodes, all eight media DOM combinations, poster/orphans/deleted/unsafe sources, locked and media-only content, native multi-page content passed.\n";
} finally {
	remove_shortcode( 'article_ci_note' ); foreach ( $created as $post_id ) { wp_delete_post( $post_id, true ); }
	list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $saved;
}
