<?php
/** Narrative rendering on disposable WordPress, with and without ACF. */
$site = wp_parse_url( get_option( 'home' ) );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '127.0.0.1' !== ( $site['host'] ?? '' ) || 8080 !== ( $site['port'] ?? 0 ) ) { throw new RuntimeException( 'Disposable CI site required.' ); }
function project_narrative_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
function project_narrative_query( $id ) { $q = new WP_Query( array( 'post_type' => 'project', 'p' => $id ) ); $GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q; return $q; }
function project_narrative_export( $id, $name ) {
	project_narrative_query( $id );
	$GLOBALS['wp_styles'] = new WP_Styles(); $GLOBALS['wp_scripts'] = new WP_Scripts(); ahrom_sanat_enqueue_assets();
	ob_start(); load_template( get_template_directory() . '/header.php', false ); get_template_part( 'template-parts/project/single' ); load_template( get_template_directory() . '/footer.php', false ); $html = ob_get_clean();
	file_put_contents( ABSPATH . 'project-narrative-' . $name . '-ci.html', $html ); return $html;
}
$saved = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null ); $created = array(); $keep = 0;
try {
	add_filter( 'language_attributes', static function () { return 'lang="fa-IR" dir="rtl"'; } );
	$make = static function ( $type = 'project' ) use ( &$created ) { $id = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'روایت نمونه آزمون — پروژه محیط موقت' ), true ); project_narrative_assert( ! is_wp_error( $id ), 'Narrative insert failed.' ); $created[] = $id; return $id; };
	$id = $make(); $html = project_narrative_export( $id, 'empty' ); project_narrative_assert( ! ahrom_sanat_project_narratives( $id ) && false === strpos( $html, 'data-project-narrative' ), 'Empty narrative wrapper emitted.' );
	$wrong = $make( 'post' ); project_narrative_assert( array() === ahrom_sanat_project_narratives( $wrong ), 'Wrong post type accepted.' );
	if ( ! function_exists( 'update_field' ) ) {
		update_post_meta( $id, 'project_input_narrative', '<p>Unavailable without ACF</p>' );
		project_narrative_assert( array() === ahrom_sanat_project_narratives( $id ), 'Without ACF narrative leaked.' ); project_narrative_export( $id, 'no-acf' );
	} else {
		$set = static function ( $key, $value ) use ( $id ) { update_field( 'field_ahrom_project_' . $key . '_narrative', $value, $id ); };
		$set( 'input', '<p>&nbsp; </p><p><br></p>' ); $set( 'output', '<p> </p>' ); project_narrative_assert( ! ahrom_sanat_project_narratives( $id ), 'Blank editor content treated as narrative.' );
		$set( 'input', '<p>ورودی نمونه؛ بدون ادعای فنی واقعی.</p>' ); $html = project_narrative_export( $id, 'input' ); project_narrative_assert( 1 === count( ahrom_sanat_project_narratives( $id ) ) && false !== strpos( $html, 'io-rich-box input-box' ) && false === strpos( $html, 'io-rich-box output-box' ), 'Input-only state failed.' );
		$set( 'input', '' ); $set( 'output', '<p>خروجی نمونه آزمون</p>' ); $html = project_narrative_export( $id, 'output' ); project_narrative_assert( false === strpos( $html, 'io-rich-box input-box' ) && false !== strpos( $html, 'io-rich-box output-box' ), 'Output-only state failed.' );
		$set( 'input', '<p onclick="alert(1)">متن امن <a href="javascript:alert(1)">پیوند</a><script>alert(1)</script><strong>تأکید</strong></p>' );
		$data = ahrom_sanat_project_narratives( $id ); project_narrative_assert( false === strpos( $data[0]['html'], '<script' ) && false === strpos( $data[0]['html'], 'onclick=' ) && false === strpos( $data[0]['html'], 'javascript:' ) && false !== strpos( $data[0]['html'], '<strong>' ), 'Narrative sanitization/formatting failed.' );
		add_shortcode( 'narrative_ci_forbidden', static function () { throw new RuntimeException( 'Unexpected narrative shortcode execution.' ); } ); $set( 'input', '[narrative_ci_forbidden]' ); ahrom_sanat_project_narratives( $id ); remove_shortcode( 'narrative_ci_forbidden' );
		$images = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Synthetic CI-only media', 'numberposts' => 1 ) ); project_narrative_assert( ! empty( $images ), 'Synthetic image missing.' );
		$image = wp_get_attachment_image( $images[0]->ID, 'medium', false, array( 'alt' => 'تصویر مصنوعی آزمون روایت' ) );
		$set( 'input', '<figure>' . $image . '<figcaption>کپشن نمونه</figcaption></figure>' ); project_narrative_assert( false !== strpos( ahrom_sanat_project_narratives( $id )[0]['html'], '<img' ), 'Media-only narrative lost.' );
		$paragraph = '<p>این متن فقط برای آزمون رابط پروژه در محیط موقت است و داده واقعی تولید نیست. بررسی نقشه، الزامات ورودی و کنترل نتیجه در این بخش شرح داده می‌شود. <strong>تأکید متنی</strong> و <em>توضیح تکمیلی</em> حفظ می‌شوند.</p>';
		$set( 'input', str_repeat( $paragraph, 8 ) . '<p><a href="#project-output-test">رفتن به توضیح خروجی آزمون</a></p><ul><li>ورودی آزمون اول</li><li>ورودی آزمون دوم</li></ul>' );
		$set( 'output', '<p id="project-output-test">خروجی نمونه آزمون، نه دستاورد واقعی.</p>' . str_repeat( $paragraph, 7 ) . '<blockquote>یادداشت آزمون خوانایی</blockquote><figure>' . $image . '<figcaption>کپشن تصویر آزمون</figcaption></figure><table><thead><tr><th>معیار</th><th>توضیح</th></tr></thead><tbody><tr><td>آزمون</td><td>داده نمونه</td></tr></tbody></table><pre><code>sample_output = true;</code></pre>' );
		$html = project_narrative_export( $id, 'rich' ); project_narrative_assert( 2 === count( ahrom_sanat_project_narratives( $id ) ) && 4 === substr_count( $html, 'class="decor-step"' ) && false !== strpos( $html, '<ol class="decor-tl-track"' ) && 1 === substr_count( $html, '<h1>' ), 'Rich narrative/ordered workflow failed.' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); project_narrative_assert( 2 === count( ahrom_sanat_project_narratives( $id ) ), 'Authorized draft data unavailable.' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_password' => 'ci-lock', 'post_content' => '<p>SECRET-NARRATIVE-BODY</p>' ) ); $html = project_narrative_export( $id, 'locked' ); project_narrative_assert( ! ahrom_sanat_project_narratives( $id ) && false === strpos( $html, 'data-project-narrative' ) && false === strpos( $html, 'SECRET-NARRATIVE-BODY' ) && false !== strpos( $html, 'post-password-form' ), 'Protected narrative leaked.' );
		wp_update_post( array( 'ID' => $id, 'post_password' => '', 'post_content' => '<p>NATIVE-EDITOR-CONTENT</p>' ) ); $html = project_narrative_export( $id, 'native' ); project_narrative_assert( false !== strpos( $html, 'NATIVE-EDITOR-CONTENT' ) && false !== strpos( $html, 'data-project-narrative' ), 'Native editor content lost.' );
		$keep = $id; file_put_contents( ABSPATH . 'project-narrative-route-ci.json', wp_json_encode( array( 'url' => add_query_arg( array( 'post_type' => 'project', 'p' => $id ), home_url( '/' ) ) ) ) );
	}
	echo "Project narratives: optional sanitized rich text, empty/input/output/media-only/native states, ordered standard workflow, no shortcode execution, draft/password/no-ACF guards passed.\n";
} finally {
	foreach ( $created as $id ) { if ( $id !== $keep ) { wp_delete_post( $id, true ); } }
	list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $saved;
}
