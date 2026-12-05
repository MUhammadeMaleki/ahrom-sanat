<?php
/** Presentation-only card: title, eyebrow, excerpt, image_id, url, action_label, level, meta[]. */
defined( 'ABSPATH' ) || exit;
$title = ahrom_sanat_component_text( $args['title'] ?? '' );
if ( '' === $title ) { return; }
$eyebrow = ahrom_sanat_component_text( $args['eyebrow'] ?? '' );
$excerpt = ahrom_sanat_component_text( $args['excerpt'] ?? '' );
$url = esc_url( ahrom_sanat_component_text( $args['url'] ?? '' ) );
$action_label = ahrom_sanat_component_text( $args['action_label'] ?? '' );
if ( '' === $action_label ) { $action_label = __( 'مشاهده جزئیات', 'ahrom-sanat' ); }
$tag = in_array( $args['level'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['level'] : 'h3';
$meta = array();
foreach ( is_array( $args['meta'] ?? null ) ? $args['meta'] : array() as $row ) {
	$label = is_array( $row ) ? ahrom_sanat_component_text( $row['label'] ?? '' ) : '';
	$value = is_array( $row ) ? ahrom_sanat_component_text( $row['value'] ?? '' ) : '';
	if ( '' !== $label && '' !== $value ) { $meta[] = array( 'label' => $label, 'value' => $value ); }
}
?>
<article class="as-card">
	<?php get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $args['image_id'] ?? 0, 'shape' => 'project-card', 'size' => 'ahrom-card' ) ); ?>
	<div class="as-card__body">
		<?php if ( $eyebrow ) : ?><p class="as-card__eyebrow"><?php echo esc_html( $eyebrow ); ?></p><?php endif; ?>
		<<?php echo $tag; ?> class="as-card__title"><?php echo esc_html( $title ); ?></<?php echo $tag; ?>>
		<?php if ( $excerpt ) : ?><p class="as-card__excerpt"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
		<?php if ( $meta ) : ?><dl class="as-card__meta"><?php foreach ( $meta as $row ) : ?><div><dt><?php echo esc_html( $row['label'] ); ?></dt><dd><?php echo esc_html( $row['value'] ); ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
	</div>
	<?php if ( $url ) : ?><div class="as-card__action"><?php get_template_part( 'template-parts/global/button', null, array( 'label' => $action_label, 'url' => $url, 'variant' => 'wire', 'arrow' => true, 'aria_label' => $action_label . ' ' . $title ) ); ?></div><?php endif; ?>
</article>
