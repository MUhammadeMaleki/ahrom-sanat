<?php
/** Shared photo invitation; the caller owns section/container and heading ID. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$title = ahrom_sanat_component_text( $data['title'] ?? '' );
if ( '' === $title ) { return; }
$kicker = ahrom_sanat_component_text( $data['kicker'] ?? '' );
$description = ahrom_sanat_component_text( $data['description'] ?? '' );
$link = ahrom_sanat_home_link( $data['link'] ?? null );
$heading_id = sanitize_html_class( $args['heading_id'] ?? 'photo-cta-title' );
$id = is_numeric( $data['image'] ?? null ) ? absint( $data['image'] ) : 0;
$image = $id && wp_attachment_is_image( $id ) && 'trash' !== get_post_status( $id ) ? wp_get_attachment_image( $id, 'ahrom-banner', false, array( 'class' => 'photo-cta-bg', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) calc(100vw - 40px), (max-width: 1280px) calc(100vw - 64px), 1216px' ) ) : '';
?>
<div class="photo-cta-box<?php echo $image ? '' : ' photo-cta-box--text-only'; ?>">
	<?php echo $image; // Native decorative WordPress attachment markup. ?>
	<div class="photo-cta-content">
		<?php if ( '' !== $kicker ) : ?><span class="photo-cta-pill"><?php echo esc_html( $kicker ); ?></span><?php endif; ?>
		<h2 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $title ); ?></h2>
		<?php if ( '' !== $description ) : ?><p><?php echo esc_html( $description ); ?></p><?php endif; ?>
		<?php if ( $link ) : ?><div class="photo-cta-actions"><?php get_template_part( 'template-parts/global/button', null, array_merge( $link, array( 'arrow' => true ) ) ); ?></div><?php endif; ?>
	</div>
</div>
