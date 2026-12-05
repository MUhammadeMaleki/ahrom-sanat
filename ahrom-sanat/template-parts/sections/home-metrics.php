<?php
/** Four editorial metric slots; incomplete rows do not create empty cards. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$metrics = array();
for ( $i = 1; $i <= 4; $i++ ) {
	$row = is_array( $data[ 'metric_' . $i ] ?? null ) ? $data[ 'metric_' . $i ] : array();
	$value = ahrom_sanat_component_text( $row['value'] ?? '' );
	$label = ahrom_sanat_component_text( $row['label'] ?? '' );
	if ( '' !== $value && '' !== $label ) { $metrics[] = array( 'value' => $value, 'label' => $label, 'description' => ahrom_sanat_component_text( $row['description'] ?? '' ) ); }
}
if ( ! $metrics ) { return; }
?>
<section class="metrics-band" aria-label="<?php esc_attr_e( 'شاخص‌های مجموعه', 'ahrom-sanat' ); ?>">
	<div class="home-container"><dl class="metrics-grid metrics-grid--<?php echo count( $metrics ); ?>">
		<?php foreach ( $metrics as $metric ) : ?><div class="metric-tile"><dt class="m-title"><?php echo esc_html( $metric['label'] ); ?></dt><dd class="m-num"><bdi><?php echo esc_html( $metric['value'] ); ?></bdi></dd><?php if ( '' !== $metric['description'] ) : ?><dd class="m-desc"><?php echo esc_html( $metric['description'] ); ?></dd><?php endif; ?></div><?php endforeach; ?>
	</dl></div>
</section>
