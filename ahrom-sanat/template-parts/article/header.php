<?php
/** Native article title/date/image and optional editorial metadata. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$data = ahrom_sanat_article_header_data();
if ( ! $data ) { return; }
$title = trim( get_the_title() );
$title = '' !== $title ? $title : __( 'یادداشت بدون عنوان', 'ahrom-sanat' );
$image = $data['image_id'] ? wp_get_attachment_image( $data['image_id'], 'ahrom-feature', false, array( 'class' => 'article-cover-image', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1024px) 100vw, 50vw' ) ) : '';
?>
<header class="post-hero-section">
	<div class="article-container">
		<nav class="article-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'ahrom-sanat' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحه اصلی', 'ahrom-sanat' ); ?></a>
			<span aria-hidden="true">/</span>
			<a href="<?php echo esc_url( ahrom_sanat_notes_url() ); ?>"><?php esc_html_e( 'بلاگ و یادداشت‌های فنی', 'ahrom-sanat' ); ?></a>
			<span aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $title ); ?></span>
		</nav>
		<div class="post-header-card<?php echo $image ? '' : ' is-text-only'; ?>">
			<div class="hero-info-pane">
				<div>
					<div class="meta-line-top">
						<?php if ( $data['code'] ) : ?><span class="post-doc-code" dir="ltr">ARTICLE // <?php echo esc_html( $data['code'] ); ?></span><?php endif; ?>
						<div class="post-info-txt">
							<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
							<?php if ( $data['reading_time'] ) : ?><span><?php echo esc_html( sprintf( __( 'زمان مطالعه: %s', 'ahrom-sanat' ), $data['reading_time'] ) ); ?></span><?php endif; ?>
						</div>
					</div>
					<h1><?php echo esc_html( $title ); ?></h1>
				</div>
				<?php if ( $data['summary'] ) : ?>
					<div class="excerpt-summary-box">
						<span class="excerpt-label"><?php esc_html_e( 'خلاصه یادداشت فنی', 'ahrom-sanat' ); ?></span>
						<p><?php echo esc_html( $data['summary'] ); ?></p>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $image ) : ?>
				<div class="hero-cover-pane">
					<div class="cover-cad-stage">
						<svg class="cover-cad-outline" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false"><polygon points="8,0 98,0 100,2 100,92 92,100 2,100 0,98 0,8" fill="none" stroke="currentColor" stroke-opacity="0.45" stroke-width="0.45" stroke-dasharray="1.6 1.3"/></svg>
						<figure class="cover-insert-frame">
							<?php if ( $data['category'] ) : ?><span class="cover-top-tag"><?php echo esc_html( $data['category']->name ); ?></span><?php endif; ?>
							<?php echo $image; // Native WordPress attachment markup. ?>
							<?php if ( $data['caption'] || $data['code'] ) : ?>
								<figcaption class="cover-bottom-bar">
									<?php if ( $data['caption'] ) : ?><span><?php echo esc_html( $data['caption'] ); ?></span><?php endif; ?>
									<?php if ( $data['code'] ) : ?><small dir="ltr">FIG-COVER // <?php echo esc_html( $data['code'] ); ?></small><?php endif; ?>
								</figcaption>
							<?php endif; ?>
						</figure>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</header>
