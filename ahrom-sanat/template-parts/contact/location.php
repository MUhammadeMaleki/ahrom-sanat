<?php
defined( 'ABSPATH' ) || exit;
$has_map_card = '' !== $args['address'] || '' !== $args['map'] || $args['directions'];
$map_image = $args['map_image'] ?? 0;
if ( ! $has_map_card && ! $args['photos'] ) { return; }
?>
<section class="location-gallery-section" aria-labelledby="contact-location-title"><div class="contact-container">
	<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-03 // OFFICE LOCATION & WORKSHOP' ) ); ?>
	<div class="loc-grid<?php echo $has_map_card && $args['photos'] ? '' : ' is-single-column'; ?>">
		<?php if ( $has_map_card ) : ?><div class="map-frame-box<?php echo $args['map'] || $map_image ? '' : ' is-address-only'; ?>">
			<div class="map-top-bar"><div><?php if ( '' !== $args['location_eyebrow'] ) : ?><p class="as-kicker"><?php echo esc_html( $args['location_eyebrow'] ); ?></p><?php endif; ?><h2 id="contact-location-title"><?php echo esc_html( '' !== $args['location_title'] ? $args['location_title'] : 'نشانی دفتر مرکزی' ); ?></h2></div>
			<?php if ( $args['directions'] ) { get_template_part( 'template-parts/global/button', null, array_merge( $args['directions'], array( 'label' => $args['directions']['title'] ?: 'باز کردن در مسیریاب ↗', 'variant' => 'outline', 'size' => 'compact' ) ) ); } ?></div>
			<?php if ( '' !== $args['location_description'] ) : ?><p class="location-description"><?php echo esc_html( $args['location_description'] ); ?></p><?php endif; ?>
			<?php if ( $args['map'] ) : ?><div class="map-canvas" data-contact-map data-map-url="<?php echo esc_url( $args['map'] ); ?>">
				<div class="map-pin-card"><strong><?php echo esc_html( $args['brand'] ); ?></strong><p>برای نمایش نقشه، ارتباط با ارائه‌دهنده نقشه برقرار می‌شود.</p><button type="button" class="as-button as-button--primary as-button--compact" data-map-load hidden>نمایش نقشه</button></div>
			</div><p class="map-external-link"><a href="<?php echo esc_url( $args['map'] ); ?>" target="_blank" rel="noopener noreferrer">مشاهده نقشه در پنجره جدا ↗</a></p><?php endif; ?>
			<?php if ( ! $args['map'] && $map_image ) : ?><div class="map-canvas is-location-visual">
				<?php echo wp_get_attachment_image( $map_image, 'ahrom-feature', false, array( 'class' => 'map-bg-photo', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 1024px) calc(100vw - 64px), 740px' ) ); ?>
				<div class="map-pin-card"><strong><?php echo esc_html( $args['brand'] ); ?></strong><p><?php echo esc_html( $args['address'] ); ?></p></div>
			</div><p class="location-visual-note">تصویر نمایشی است؛ برای یافتن نشانی از دکمهٔ مسیریابی استفاده کنید.</p><?php endif; ?>
			<?php if ( '' !== $args['address'] && ( $args['map'] || ! $map_image ) ) : ?><address class="office-address"><?php echo esc_html( $args['address'] ); ?></address><?php endif; ?>
		</div><?php endif; ?>
		<?php if ( $args['photos'] ) : ?><div class="facility-side-stack"><?php if ( ! $has_map_card ) : ?><h2 id="contact-location-title"><?php echo esc_html( '' !== $args['location_title'] ? $args['location_title'] : 'تصاویر کارگاه' ); ?></h2><?php endif; ?><?php foreach ( $args['photos'] as $photo ) : ?><figure class="side-photo-card"><?php echo wp_get_attachment_image( $photo['image'], 'ahrom-feature', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 1024px) calc(100vw - 64px), 480px' ) ); ?><?php if ( '' !== $photo['caption'] ) : ?><figcaption class="side-photo-label"><?php echo esc_html( $photo['caption'] ); ?></figcaption><?php endif; ?></figure><?php endforeach; ?></div><?php endif; ?>
	</div>
</div></section>
