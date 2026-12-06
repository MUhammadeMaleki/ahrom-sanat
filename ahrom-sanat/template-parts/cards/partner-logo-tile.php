<?php
/** Visible identity is required; optional native media, never inline untrusted SVG. */
defined( 'ABSPATH' ) || exit;
if ( '' === ( $args['name'] ?? '' ) . ( $args['name_en'] ?? '' ) ) { return; }
?>
<li class="logo-tile">
	<?php if ( $args['logo'] ) { echo wp_get_attachment_image( $args['logo'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '44px' ) ); } else { ?>
		<svg class="partner-mark" viewBox="0 0 56 56" fill="none" aria-hidden="true" focusable="false"><polygon points="28,6 48,17 48,39 28,50 8,39 8,17"/><circle cx="28" cy="28" r="8"/></svg>
	<?php } ?>
	<div class="partner-name-box"><?php if ( '' !== $args['name'] ) : ?><strong><?php echo esc_html( $args['name'] ); ?></strong><?php endif; ?><?php if ( '' !== $args['name_en'] ) : ?><span lang="en" dir="ltr"><?php echo esc_html( $args['name_en'] ); ?></span><?php endif; ?></div>
</li>
