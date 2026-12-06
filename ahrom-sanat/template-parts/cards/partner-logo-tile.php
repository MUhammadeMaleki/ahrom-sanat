<?php
/** Visible identity is required; optional native media, never inline untrusted SVG. */
defined( 'ABSPATH' ) || exit;
if ( '' === ( $args['name'] ?? '' ) . ( $args['name_en'] ?? '' ) ) { return; }
?>
<li class="logo-tile">
	<?php if ( $args['logo'] ) { echo wp_get_attachment_image( $args['logo'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '44px' ) ); } ?>
	<div class="partner-name-box"><?php if ( '' !== $args['name'] ) : ?><strong><?php echo esc_html( $args['name'] ); ?></strong><?php endif; ?><?php if ( '' !== $args['name_en'] ) : ?><span lang="en" dir="ltr"><?php echo esc_html( $args['name_en'] ); ?></span><?php endif; ?></div>
</li>
