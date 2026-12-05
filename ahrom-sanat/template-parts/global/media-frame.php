<?php
/** Native attachment frame: image_id, shape, ratio, caption, alt, size, loading. */
defined( 'ABSPATH' ) || exit;
$image_id = is_numeric( $args['image_id'] ?? null ) ? (int) $args['image_id'] : 0;
if ( $image_id <= 0 || ! wp_attachment_is_image( $image_id ) ) { return; }
$shapes = array( 'about', 'cnmg', 'department', 'department-reverse', 'project-card', 'article', 'project', 'cta' );
$shape = in_array( $args['shape'] ?? '', $shapes, true ) ? $args['shape'] : 'about';
$ratio = in_array( $args['ratio'] ?? '', array( 'landscape', 'square', 'portrait', 'wide' ), true ) ? $args['ratio'] : 'landscape';
$attributes = array( 'loading' => 'eager' === ( $args['loading'] ?? '' ) ? 'eager' : 'lazy', 'decoding' => 'async' );
if ( in_array( $args['fetchpriority'] ?? '', array( 'high', 'low', 'auto' ), true ) ) { $attributes['fetchpriority'] = $args['fetchpriority']; }
if ( ! empty( $args['sizes'] ) ) { $attributes['sizes'] = ahrom_sanat_component_text( $args['sizes'] ); }
if ( isset( $args['alt'] ) ) { $attributes['alt'] = ahrom_sanat_component_text( $args['alt'] ); }
$size = ahrom_sanat_component_text( $args['size'] ?? 'ahrom-feature' );
$image = wp_get_attachment_image( $image_id, $size, false, $attributes );
if ( '' === $image ) { return; }
$caption = ahrom_sanat_component_text( $args['caption'] ?? '' );
?>
<figure class="as-media-frame as-media-frame--<?php echo esc_attr( $shape ); ?> as-media-frame--<?php echo esc_attr( $ratio ); ?>">
	<div class="as-media-frame__visual"><?php echo $image; // Native WP attachment markup with escaped attributes/srcset. ?></div>
	<?php if ( $caption ) : ?><figcaption><?php echo esc_html( $caption ); ?></figcaption><?php endif; ?>
</figure>
