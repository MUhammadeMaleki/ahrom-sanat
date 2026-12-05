<?php
/** Photo-backed closing invitation; no capacity/technical claim is defaulted. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$title = ahrom_sanat_component_text( $data['title'] ?? '' );
if ( '' === $title ) { return; }
$kicker = ahrom_sanat_component_text( $data['kicker'] ?? '' );
$description = ahrom_sanat_component_text( $data['description'] ?? '' );
$link = ahrom_sanat_home_link( $data['link'] ?? null );
$id = is_numeric( $data['image'] ?? null ) ? (int) $data['image'] : 0;
$image = $id > 0 && wp_attachment_is_image( $id ) ? wp_get_attachment_image( $id, 'ahrom-banner', false, array( 'class' => 'photo-cta-bg', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) calc(100vw - 40px), (max-width: 1280px) calc(100vw - 64px), 1216px' ) ) : '';
?>
<section id="cta" class="photo-cta-section" aria-labelledby="home-cta-title">
	<div class="home-container"><div class="photo-cta-box<?php echo $image ? '' : ' photo-cta-box--text-only'; ?>">
		<?php echo $image; // Escaped native WP image markup, decorative behind the invitation. ?>
		<div class="photo-cta-content">
			<?php if ( '' !== $kicker ) : ?><span class="photo-cta-pill"><?php echo esc_html( $kicker ); ?></span><?php endif; ?>
			<h2 id="home-cta-title"><?php echo esc_html( $title ); ?></h2>
			<?php if ( '' !== $description ) : ?><p><?php echo esc_html( $description ); ?></p><?php endif; ?>
			<?php if ( $link ) : ?><div class="photo-cta-actions"><?php get_template_part( 'template-parts/global/button', null, array_merge( $link, array( 'arrow' => true ) ) ); ?></div><?php endif; ?>
		</div>
	</div></div>
</section>
