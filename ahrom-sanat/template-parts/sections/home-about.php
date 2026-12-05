<?php
/** Facility and narrative, with no manufactured statistics or empty image frame. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$text = array();
foreach ( array( 'kicker', 'title_before', 'title_highlight', 'title_after', 'paragraph_1', 'paragraph_2' ) as $key ) {
	$text[ $key ] = ahrom_sanat_component_text( $data[ $key ] ?? '' );
}
$stats = array();
for ( $i = 1; $i <= 3; $i++ ) {
	$row = is_array( $data[ 'stat_' . $i ] ?? null ) ? $data[ 'stat_' . $i ] : array();
	$value = ahrom_sanat_component_text( $row['value'] ?? '' );
	$label = ahrom_sanat_component_text( $row['label'] ?? '' );
	if ( '' !== $value && '' !== $label ) { $stats[] = array( 'value' => $value, 'label' => $label ); }
}
$pillars = array();
for ( $i = 1; $i <= 2; $i++ ) {
	$row = is_array( $data[ 'pillar_' . $i ] ?? null ) ? $data[ 'pillar_' . $i ] : array();
	$title = ahrom_sanat_component_text( $row['title'] ?? '' );
	if ( '' !== $title ) { $pillars[] = array( 'title' => $title, 'code' => ahrom_sanat_component_text( $row['code'] ?? '' ), 'description' => ahrom_sanat_component_text( $row['description'] ?? '' ) ); }
}
ob_start();
get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $data['image'] ?? 0, 'shape' => 'about', 'sizes' => '(max-width: 700px) calc(100vw - 78px), (max-width: 1024px) calc(100vw - 102px), (max-width: 1280px) 42vw, 522px' ) );
$media = ob_get_clean();
$title = $text['title_before'] . $text['title_highlight'] . $text['title_after'];
if ( '' === $title . $text['paragraph_1'] . $text['paragraph_2'] && ! $media && ! $stats && ! $pillars ) { return; }
if ( '' === $title ) { $text['title_before'] = __( 'معرفی مجموعه', 'ahrom-sanat' ); }
?>
<section id="about" class="about-section" aria-labelledby="home-about-title">
	<div class="home-container">
		<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-01 // COMPANY & FACILITY PROFILE' ) ); ?>
		<div class="about-grid<?php echo $media || $stats ? '' : ' about-grid--text-only'; ?>">
			<?php if ( $media || $stats ) : ?>
				<div class="facility-showcase">
					<?php echo $media; // Escaped shared native attachment markup. ?>
					<?php if ( $stats ) : ?><dl class="facility-stats-bar facility-stats-bar--<?php echo count( $stats ); ?>"><?php foreach ( $stats as $stat ) : ?><div class="f-stat"><dt><?php echo esc_html( $stat['label'] ); ?></dt><dd><bdi><?php echo esc_html( $stat['value'] ); ?></bdi></dd></div><?php endforeach; ?></dl><?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="about-narrative">
				<?php if ( '' !== $text['kicker'] ) : ?><p class="as-kicker"><?php echo esc_html( $text['kicker'] ); ?></p><?php endif; ?>
				<h2 id="home-about-title"><?php echo esc_html( $text['title_before'] ); ?><?php if ( '' !== $text['title_highlight'] ) : ?> <span><?php echo esc_html( $text['title_highlight'] ); ?></span><?php endif; ?><?php if ( '' !== $text['title_after'] ) : ?> <?php echo esc_html( $text['title_after'] ); ?><?php endif; ?></h2>
				<?php foreach ( array( 'paragraph_1', 'paragraph_2' ) as $key ) : ?><?php if ( '' !== $text[ $key ] ) : ?><p class="about-paragraph"><?php echo esc_html( $text[ $key ] ); ?></p><?php endif; ?><?php endforeach; ?>
				<?php if ( $pillars ) : ?><ul class="about-pillars"><?php foreach ( $pillars as $pillar ) : ?><li class="pillar-row"><?php if ( '' !== $pillar['code'] ) : ?><span class="pillar-badge" dir="auto"><?php echo esc_html( $pillar['code'] ); ?></span><?php endif; ?><div><h3><?php echo esc_html( $pillar['title'] ); ?></h3><?php if ( '' !== $pillar['description'] ) : ?><p><?php echo esc_html( $pillar['description'] ); ?></p><?php endif; ?></div></li><?php endforeach; ?></ul><?php endif; ?>
			</div>
		</div>
	</div>
</section>
