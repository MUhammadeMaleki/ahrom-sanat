<?php
/** Asymmetric project introduction and technical matrix. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$data = ahrom_sanat_project_intro_data();
if ( ! $data ) { return; }
$title = trim( get_the_title() ); $title = '' !== $title ? $title : __( 'پرونده بدون عنوان', 'ahrom-sanat' );
$has_panel = $data['gallery'] || $data['specs'];
?>
<header class="dossier-hero">
	<div class="project-container">
		<nav class="project-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'ahrom-sanat' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحه اصلی', 'ahrom-sanat' ); ?></a><span aria-hidden="true">/</span>
			<?php if ( '' !== $data['category'] ) : ?><span><?php echo esc_html( $data['category'] ); ?></span><span aria-hidden="true">/</span><?php endif; ?>
			<span aria-current="page"><?php echo esc_html( $title ); ?></span>
		</nav>
		<div class="asymmetric-top<?php echo $has_panel ? '' : ' is-intro-only'; ?>">
			<div class="left-dossier-col">
				<div>
					<?php if ( '' !== $data['code'] ) : ?><div class="case-badge" dir="ltr">PROJECT DOSSIER // <?php echo esc_html( $data['code'] ); ?></div><?php endif; ?>
					<h1><?php echo esc_html( $title ); ?></h1>
					<?php if ( '' !== $data['summary'] ) : ?><p class="lead-copy"><?php echo esc_html( $data['summary'] ); ?></p><?php endif; ?>
				</div>
				<?php if ( $data['video_url'] ) : $poster = $data['poster_id'] ? wp_get_attachment_image_url( $data['poster_id'], 'ahrom-feature' ) : ''; ?>
					<div class="video-dock">
						<video class="video-frame" controls playsinline preload="none" src="<?php echo esc_url( $data['video_url'] ); ?>"<?php if ( $poster ) : ?> poster="<?php echo esc_url( $poster ); ?>"<?php endif; ?> aria-label="<?php esc_attr_e( 'ویدئوی فرآیند پروژه', 'ahrom-sanat' ); ?>"><?php esc_html_e( 'مرورگر شما از پخش ویدئو پشتیبانی نمی‌کند.', 'ahrom-sanat' ); ?></video>
						<div class="video-caption-row"><strong><?php esc_html_e( 'ویدئوی فرآیند پروژه', 'ahrom-sanat' ); ?></strong><a href="<?php echo esc_url( $data['video_url'] ); ?>"><?php esc_html_e( 'دریافت فایل ویدئو', 'ahrom-sanat' ); ?></a></div>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $has_panel ) : ?>
				<div class="right-gallery-col">
					<?php if ( $data['gallery'] ) { get_template_part( 'template-parts/project/gallery', null, array( 'ids' => $data['gallery'], 'post_id' => $data['id'] ) ); } ?>
					<?php if ( $data['specs'] ) : ?>
						<dl class="meta-matrix<?php echo $data['gallery'] ? '' : ' is-specs-only'; ?>" aria-label="<?php esc_attr_e( 'مشخصات فنی پروژه', 'ahrom-sanat' ); ?>">
							<?php foreach ( $data['specs'] as $spec ) : ?><div class="m-cell"><dt><?php echo esc_html( $spec['label'] ); ?></dt><dd<?php echo in_array( $spec['key'], array( 'tolerance', 'status' ), true ) ? ' class="petrol"' : ''; ?>><bdi><?php echo esc_html( $spec['value'] ); ?></bdi></dd></div><?php endforeach; ?>
						</dl>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</header>
