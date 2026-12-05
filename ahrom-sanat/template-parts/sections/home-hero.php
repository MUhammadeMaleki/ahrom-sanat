<?php
/** Homepage CNMG hero. All editorial claims come from the supplied data. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$text = array();
foreach ( array( 'kicker', 'title_before', 'title_highlight', 'title_after', 'description', 'dimension', 'badge_title', 'badge_description' ) as $key ) {
	$text[ $key ] = ahrom_sanat_component_text( $data[ $key ] ?? '' );
}
if ( '' === $text['title_before'] . $text['title_highlight'] . $text['title_after'] ) {
	$text['title_before'] = ahrom_sanat_component_text( $args['fallback_title'] ?? '' );
}
if ( '' === $text['title_before'] . $text['title_highlight'] . $text['title_after'] ) { return; }
$links = array();
foreach ( array( 'primary', 'secondary' ) as $variant ) {
	$link = ahrom_sanat_home_link( $data[ $variant . '_link' ] ?? null );
	if ( $link ) { $links[] = array_merge( $link, array( 'variant' => 'primary' === $variant ? 'primary' : 'outline', 'arrow' => 'primary' === $variant ) ); }
}
$benefits = array();
for ( $i = 1; $i <= 3; $i++ ) {
	$row = is_array( $data[ 'benefit_' . $i ] ?? null ) ? $data[ 'benefit_' . $i ] : array();
	$label = ahrom_sanat_component_text( $row['label'] ?? '' );
	if ( '' !== $label ) { $benefits[] = array( 'label' => $label, 'value' => ahrom_sanat_component_text( $row['value'] ?? '' ) ); }
}
ob_start();
get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $data['image'] ?? 0, 'shape' => 'cnmg', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 700px) calc(100vw - 68px), (max-width: 1024px) calc(100vw - 92px), (max-width: 1280px) 44vw, 544px' ) );
$media = ob_get_clean();
?>
<section class="home-hero" aria-labelledby="home-hero-title">
	<svg class="hero-bg-watermark" viewBox="0 0 600 600" fill="none" aria-hidden="true" focusable="false">
		<polygon points="300,24 538,162 538,438 300,576 62,438 62,162" stroke="currentColor" stroke-opacity=".22" stroke-width="1.5"/>
		<polygon points="300,64 504,182 504,418 300,536 96,418 96,182" stroke="currentColor" stroke-opacity=".12"/>
		<circle cx="300" cy="300" r="145" stroke="currentColor" stroke-opacity=".22" stroke-width="1.5"/>
		<circle cx="300" cy="300" r="54" stroke="currentColor" stroke-opacity=".22" stroke-width="1.5"/>
		<path d="M300 10V590 M10 300H590" stroke="currentColor" stroke-opacity=".08" stroke-dasharray="6 6"/>
	</svg>
	<div class="home-container">
		<div class="hero-grid<?php echo $media ? '' : ' hero-grid--text-only'; ?>">
			<div class="hero-copy">
				<?php if ( '' !== $text['kicker'] ) : ?><p class="hero-tag" dir="auto"><?php echo esc_html( $text['kicker'] ); ?></p><?php endif; ?>
				<h1 id="home-hero-title"><?php echo esc_html( $text['title_before'] ); ?><?php if ( '' !== $text['title_highlight'] ) : ?> <span><?php echo esc_html( $text['title_highlight'] ); ?></span><?php endif; ?><?php if ( '' !== $text['title_after'] ) : ?> <?php echo esc_html( $text['title_after'] ); ?><?php endif; ?></h1>
				<?php if ( '' !== $text['description'] ) : ?><p class="hero-lead"><?php echo esc_html( $text['description'] ); ?></p><?php endif; ?>
				<?php if ( $links ) : ?><div class="hero-actions"><?php foreach ( $links as $link ) { get_template_part( 'template-parts/global/button', null, $link ); } ?></div><?php endif; ?>
				<?php if ( $benefits ) : ?><ul class="hero-cert-strip"><?php foreach ( $benefits as $benefit ) : ?><li><?php if ( '' !== $benefit['value'] ) : ?><bdi><?php echo esc_html( $benefit['value'] ); ?></bdi><?php endif; ?> <?php echo esc_html( $benefit['label'] ); ?></li><?php endforeach; ?></ul><?php endif; ?>
			</div>
			<?php if ( $media ) : ?>
				<div class="cnmg-hero-stage">
					<?php if ( '' !== $text['dimension'] ) : ?><div class="cnmg-dim-bar"><span class="dim-line" aria-hidden="true"></span><span class="dim-text" dir="auto"><?php echo esc_html( $text['dimension'] ); ?></span><span class="dim-line" aria-hidden="true"></span></div><?php endif; ?>
					<div class="cnmg-cad-wrapper">
						<svg class="cnmg-dashed-outline" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false"><polygon points="4,0 97,2 100,11 95,99 3,97 0,87" fill="none" stroke="currentColor" stroke-opacity=".45" stroke-width=".35" stroke-dasharray="1.4 1.2"/></svg>
						<?php echo $media; // Escaped shared native attachment component. ?>
					</div>
					<?php if ( '' !== $text['badge_title'] . $text['badge_description'] ) : ?><div class="cnmg-spec-badge"><span class="badge-ring" aria-hidden="true"></span><div><?php if ( '' !== $text['badge_title'] ) : ?><strong><?php echo esc_html( $text['badge_title'] ); ?></strong><?php endif; ?><?php if ( '' !== $text['badge_description'] ) : ?><small dir="auto"><?php echo esc_html( $text['badge_description'] ); ?></small><?php endif; ?></div></div><?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
