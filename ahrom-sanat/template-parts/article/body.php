<?php
/** Render only usable optional media and the native filtered editor body. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
// Match the_content(), including password forms, shortcodes, blocks and <!--nextpage-->.
$content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
$has_body = ahrom_sanat_article_has_body( $content );
$media = ahrom_sanat_get_article_media();
if ( ! $has_body && ! $media ) { return; }
?>
<section class="post-body-section" aria-label="<?php esc_attr_e( 'متن و رسانه‌های یادداشت', 'ahrom-sanat' ); ?>">
	<div class="article-container">
		<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-01 // TECHNICAL ARTICLE BODY & MEDIA' ) ); ?>
		<div class="fullwidth-article-card">
			<?php if ( isset( $media['video'] ) || isset( $media['audio'] ) ) : ?>
				<div class="intro-media-stack">
					<?php if ( isset( $media['video'] ) ) :
						$poster = $media['video']['poster_id'] ? wp_get_attachment_image_url( $media['video']['poster_id'], 'ahrom-feature' ) : '';
						?>
						<div class="media-video-box">
							<div class="mv-head"><span><?php esc_html_e( 'ویدیوی این یادداشت فنی', 'ahrom-sanat' ); ?></span><small dir="ltr">VIDEO</small></div>
							<video class="mv-player-frame" controls playsinline preload="none"<?php if ( $poster ) : ?> poster="<?php echo esc_url( $poster ); ?>"<?php endif; ?> src="<?php echo esc_url( $media['video']['url'] ); ?>" aria-label="<?php esc_attr_e( 'ویدیوی یادداشت فنی', 'ahrom-sanat' ); ?>">
								<?php esc_html_e( 'مرورگر شما از پخش ویدئو پشتیبانی نمی‌کند.', 'ahrom-sanat' ); ?>
							</video>
							<a class="article-media-source" href="<?php echo esc_url( $media['video']['url'] ); ?>"><?php esc_html_e( 'دریافت فایل ویدئو', 'ahrom-sanat' ); ?></a>
						</div>
					<?php endif; ?>
					<?php if ( isset( $media['audio'] ) ) : ?>
						<div class="media-audio-box">
							<div class="ma-top"><strong><?php esc_html_e( 'نسخه صوتی یادداشت فنی', 'ahrom-sanat' ); ?></strong><span dir="ltr">AUDIO</span></div>
							<audio controls preload="none" src="<?php echo esc_url( $media['audio']['url'] ); ?>" aria-label="<?php esc_attr_e( 'نسخه صوتی یادداشت فنی', 'ahrom-sanat' ); ?>"><?php esc_html_e( 'مرورگر شما از پخش صوت پشتیبانی نمی‌کند.', 'ahrom-sanat' ); ?></audio>
							<a class="article-media-source" href="<?php echo esc_url( $media['audio']['url'] ); ?>"><?php esc_html_e( 'دریافت فایل صوتی', 'ahrom-sanat' ); ?></a>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ( $has_body ) : ?>
				<div class="article-prose"><?php echo $content; // Native the_content filters; do not strip valid editor blocks/embeds. ?></div>
				<?php wp_link_pages( array( 'before' => '<nav class="article-page-links" aria-label="' . esc_attr__( 'صفحه‌های یادداشت', 'ahrom-sanat' ) . '">', 'after' => '</nav>' ) ); ?>
			<?php endif; ?>
			<?php if ( isset( $media['attachment'] ) ) :
				$file = $media['attachment'];
				$file_title = trim( wp_strip_all_tags( get_the_title( $file['id'] ) ) );
				$file_title = $file_title ? $file_title : __( 'فایل ضمیمه یادداشت', 'ahrom-sanat' );
				?>
				<div class="media-file-box">
					<div class="mf-info"><strong><?php echo esc_html( $file_title ); ?></strong><span dir="ltr">ATTACHMENT</span></div>
					<?php get_template_part( 'template-parts/global/button', null, array( 'label' => $file['label'], 'url' => $file['url'], 'arrow' => true ) ); ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
