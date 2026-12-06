<?php
defined( 'ABSPATH' ) || exit;
if ( empty( $args['partners'] ) ) { return; }
?>
<section id="partners" class="partners-band" aria-labelledby="contact-partners-title"><div class="contact-container">
	<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-02 // PARTNER ORGANIZATIONS' ) ); ?>
	<div class="partners-top"><div><p class="as-kicker" lang="en" dir="ltr">TRUSTED PARTNERS</p><h2 id="contact-partners-title" class="as-section-title"><?php echo esc_html( '' !== $args['partners_title'] ? $args['partners_title'] : 'مجموعه‌های همکار' ); ?></h2><?php if ( '' !== $args['partners_description'] ) : ?><p class="as-section-description"><?php echo esc_html( $args['partners_description'] ); ?></p><?php endif; ?></div></div>
	<ul class="logos-grid"><?php foreach ( $args['partners'] as $index => $partner ) { get_template_part( 'template-parts/cards/partner-logo-tile', null, array_merge( $partner, array( 'icon_index' => $index ) ) ); } ?></ul>
</div></section>
