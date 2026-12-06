<?php
/** Photo-backed closing invitation; no capacity/technical claim is defaulted. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$title = ahrom_sanat_component_text( $data['title'] ?? '' );
if ( '' === $title ) { return; }
?>
<section id="cta" class="photo-cta-section" aria-labelledby="home-cta-title">
	<div class="home-container"><?php get_template_part( 'template-parts/global/photo-cta', null, array( 'data' => $data, 'heading_id' => 'home-cta-title' ) ); ?></div>
</section>
