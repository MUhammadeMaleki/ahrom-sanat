<?php
/** Reference photo/collage hero and shared-settings contact dock. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$data = ahrom_sanat_contact_hero_data();
if ( ! $data ) { return; }
?>
<header class="contact-hero-wrap<?php echo $data['dock'] ? ' has-dock' : ''; ?>">
	<div class="contact-container">
		<nav class="contact-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'ahrom-sanat' ); ?>"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحه اصلی', 'ahrom-sanat' ); ?></a><span aria-hidden="true">/</span><span aria-current="page"><?php echo esc_html( $data['page_title'] ); ?></span></nav>
		<?php if ( $data['locked'] ) : ?>
			<h1 class="contact-locked-title"><?php echo esc_html( $data['title'] ); ?></h1>
		<?php else : ?>
			<div class="hero-visual-banner<?php echo ! $data['image'] && ! $data['collage'] ? ' is-text-only' : ''; ?>">
				<?php if ( $data['image'] ) { echo wp_get_attachment_image( $data['image'], 'ahrom-banner', false, array( 'class' => 'hero-banner-img', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 700px) calc(100vw - 40px), (max-width: 1280px) calc(100vw - 64px), 1216px' ) ); } ?>
				<div class="hero-banner-inner<?php echo $data['collage'] ? '' : ' is-single-column'; ?>">
					<div class="hero-banner-copy">
						<?php if ( '' !== $data['eyebrow'] ) : ?><div class="hero-banner-chip"><?php echo esc_html( $data['eyebrow'] ); ?></div><?php endif; ?>
						<h1><?php echo esc_html( $data['title'] ); ?><?php if ( '' !== $data['highlight'] ) : ?><?php echo '' !== $data['title'] ? ' ' : ''; ?><span><?php echo esc_html( $data['highlight'] ); ?></span><?php endif; ?></h1>
						<?php if ( '' !== $data['description'] ) : ?><p><?php echo esc_html( $data['description'] ); ?></p><?php endif; ?>
					</div>
					<?php if ( $data['collage'] ) : ?>
						<div class="hero-mini-collage<?php echo 1 === count( $data['collage'] ) ? ' is-single-image' : ''; ?>">
							<?php foreach ( $data['collage'] as $row ) : ?>
								<figure class="collage-tile"><?php echo wp_get_attachment_image( $row['image'], 'ahrom-card', false, array( 'loading' => 'eager', 'decoding' => 'async', 'sizes' => '(max-width: 700px) 40vw, (max-width: 1024px) 40vw, 240px' ) ); ?><?php if ( '' !== $row['caption'] ) : ?><figcaption><?php echo esc_html( $row['caption'] ); ?></figcaption><?php endif; ?></figure>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( $data['dock'] ) : ?>
				<dl class="floating-contact-dock<?php echo 4 !== count( $data['dock'] ) ? ' is-partial' : ''; ?>" aria-label="<?php esc_attr_e( 'اطلاعات تماس دفتر مرکزی', 'ahrom-sanat' ); ?>">
					<?php foreach ( $data['dock'] as $row ) : ?><div class="dock-cell dock-<?php echo esc_attr( $row['key'] ); ?>"><dt class="dock-lbl"><?php echo esc_html( $row['label'] ); ?></dt><dd class="dock-val"><?php if ( $row['url'] ) : ?><a dir="ltr" class="mono" href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['value'] ); ?></a><?php else : ?><?php echo esc_html( $row['value'] ); ?><?php endif; ?></dd></div><?php endforeach; ?>
				</dl>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</header>
