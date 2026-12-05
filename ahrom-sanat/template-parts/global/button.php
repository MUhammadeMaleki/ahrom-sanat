<?php
/** Geometric action: label, url OR as=button, variant, size, disabled, target, arrow, class, aria_label. */
defined( 'ABSPATH' ) || exit;
$label = ahrom_sanat_component_text( $args['label'] ?? '' );
$url = esc_url( ahrom_sanat_component_text( $args['url'] ?? '' ) );
$is_button = 'button' === ( $args['as'] ?? 'a' );
if ( '' === $label || ( ! $is_button && '' === $url ) ) { return; }
$variant = in_array( $args['variant'] ?? '', array( 'primary', 'outline', 'wire' ), true ) ? $args['variant'] : 'primary';
$size = 'compact' === ( $args['size'] ?? '' ) ? 'compact' : 'regular';
$disabled = ! empty( $args['disabled'] );
$tag = $is_button ? 'button' : ( $disabled ? 'span' : 'a' );
$type = in_array( $args['type'] ?? '', array( 'button', 'submit', 'reset' ), true ) ? $args['type'] : 'button';
$aria_label = ahrom_sanat_component_text( $args['aria_label'] ?? '' );
$class = 'as-button as-button--' . $variant . ' as-button--' . $size . ' ' . ahrom_sanat_component_classes( $args['class'] ?? '' );
?>
<<?php echo $tag; ?> class="<?php echo esc_attr( trim( $class ) ); ?>"<?php if ( $is_button ) : ?> type="<?php echo esc_attr( $type ); ?>"<?php if ( $disabled ) : ?> disabled<?php endif; ?><?php elseif ( $disabled ) : ?> role="link" aria-disabled="true"<?php else : ?> href="<?php echo $url; ?>"<?php if ( '_blank' === ( $args['target'] ?? '' ) ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?><?php endif; ?><?php if ( $aria_label ) : ?> aria-label="<?php echo esc_attr( $aria_label ); ?>"<?php endif; ?>><span><?php echo esc_html( $label ); ?></span><?php if ( ! empty( $args['arrow'] ) ) : ?><span aria-hidden="true">←</span><?php endif; ?></<?php echo $tag; ?>>
