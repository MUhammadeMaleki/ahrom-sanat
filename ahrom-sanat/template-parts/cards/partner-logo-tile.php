<?php
/** Visible identity is required; optional native media, never inline untrusted SVG. */
defined( 'ABSPATH' ) || exit;
if ( '' === ( $args['name'] ?? '' ) . ( $args['name_en'] ?? '' ) ) { return; }
// Decorative shapes copied from the supplied reference, never uploaded SVG markup.
$marks = array(
	'<polygon points="28,6 48,17 48,39 28,50 8,39 8,17"/><circle cx="28" cy="28" r="8" fill="currentColor"/>',
	'<rect x="9" y="9" width="38" height="38"/><path d="M9 28 H47 M28 9 V47"/>',
	'<path d="M28 8 L48 46 H8 Z"/><circle cx="28" cy="34" r="5.5" fill="currentColor"/>',
	'<circle cx="28" cy="28" r="19"/><path d="M18 28 L25 35 L39 21"/>',
	'<path d="M11 11 H45 L37 45 H19 Z"/>',
	'<rect x="10" y="13" width="15" height="30" fill="currentColor"/><rect x="31" y="13" width="15" height="30"/>',
	'<polygon points="28,7 49,28 28,49 7,28"/><circle cx="28" cy="28" r="6.5" fill="currentColor"/>',
	'<circle cx="21" cy="28" r="12"/><circle cx="35" cy="28" r="12"/>',
);
?>
<li class="logo-tile">
	<?php if ( $args['logo'] ) { echo wp_get_attachment_image( $args['logo'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '44px' ) ); } else { ?>
		<svg class="partner-mark" viewBox="0 0 56 56" fill="none" aria-hidden="true" focusable="false"><?php echo $marks[ absint( $args['icon_index'] ?? 0 ) % count( $marks ) ]; // Trusted constant markup only. ?></svg>
	<?php } ?>
	<div class="partner-name-box"><?php if ( '' !== $args['name'] ) : ?><strong><?php echo esc_html( $args['name'] ); ?></strong><?php endif; ?><?php if ( '' !== $args['name_en'] ) : ?><span lang="en" dir="ltr"><?php echo esc_html( $args['name_en'] ); ?></span><?php endif; ?></div>
</li>
