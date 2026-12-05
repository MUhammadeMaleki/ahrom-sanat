<?php
/** Editorial department card; no technical claims or destination are defaulted. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$title = ahrom_sanat_component_text( $data['title'] ?? '' );
if ( '' === $title ) { return; }
$slot = 2 === ( $args['slot'] ?? 1 ) ? 2 : 1;
$text = array();
foreach ( array( 'code', 'eyebrow', 'description', 'processes', 'link_label' ) as $key ) { $text[ $key ] = ahrom_sanat_component_text( $data[ $key ] ?? '' ); }
$specs = array();
for ( $i = 1; $i <= 3; $i++ ) {
	$row = is_array( $data[ 'spec_' . $i ] ?? null ) ? $data[ 'spec_' . $i ] : array();
	$label = ahrom_sanat_component_text( $row['label'] ?? '' ); $value = ahrom_sanat_component_text( $row['value'] ?? '' );
	if ( '' !== $label && '' !== $value ) { $specs[] = array( 'label' => $label, 'value' => $value ); }
}
$service = is_numeric( $data['service'] ?? null ) ? (int) $data['service'] : 0;
$url = in_array( $data['service_ready'] ?? false, array( true, 1, '1' ), true ) && ahrom_sanat_is_service_ready( $service ) ? get_permalink( $service ) : '';
ob_start();
get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $data['image'] ?? 0, 'size' => 'ahrom-feature', 'sizes' => '(max-width: 700px) calc(100vw - 46px), (max-width: 1024px) calc(100vw - 70px), (max-width: 1280px) 44vw, 553px' ) );
$media = ob_get_clean();
?>
<article class="dept-horizontal-card<?php echo 2 === $slot ? ' is-reversed' : ''; ?><?php echo $media ? '' : ' dept-card--text-only'; ?>" aria-labelledby="department-title-<?php echo $slot; ?>">
	<?php if ( $media ) : ?><div class="dept-media"><?php echo $media; // Escaped shared native image component. ?><?php if ( '' !== $text['code'] ) : ?><span class="dept-badge-tag" dir="auto"><?php echo esc_html( $text['code'] ); ?></span><?php endif; ?></div><?php endif; ?>
	<div class="dept-content">
		<div>
			<?php if ( ! $media && '' !== $text['code'] ) : ?><p class="dept-code-fallback" dir="auto"><?php echo esc_html( $text['code'] ); ?></p><?php endif; ?>
			<?php if ( '' !== $text['eyebrow'] ) : ?><p class="dept-sub-en" dir="auto"><?php echo esc_html( $text['eyebrow'] ); ?></p><?php endif; ?>
			<h3 id="department-title-<?php echo $slot; ?>"><?php echo esc_html( $title ); ?></h3>
			<?php if ( '' !== $text['description'] ) : ?><p class="dept-description"><?php echo esc_html( $text['description'] ); ?></p><?php endif; ?>
		</div>
		<?php if ( $specs ) : ?><dl class="dept-specs-grid dept-specs-grid--<?php echo count( $specs ); ?>"><?php foreach ( $specs as $spec ) : ?><div class="d-spec-box"><dt><?php echo esc_html( $spec['label'] ); ?></dt><dd><bdi><?php echo esc_html( $spec['value'] ); ?></bdi></dd></div><?php endforeach; ?></dl><?php endif; ?>
		<?php if ( $url || '' !== $text['processes'] ) : ?><div class="dept-action-row"><?php if ( $url ) { get_template_part( 'template-parts/global/button', null, array( 'url' => $url, 'label' => '' !== $text['link_label'] ? $text['link_label'] : __( 'ورود به صفحه تخصصی دپارتمان', 'ahrom-sanat' ), 'arrow' => true, 'aria_label' => ( '' !== $text['link_label'] ? $text['link_label'] : __( 'ورود به صفحه تخصصی دپارتمان', 'ahrom-sanat' ) ) . ' — ' . $title ) ); } ?><?php if ( '' !== $text['processes'] ) : ?><span class="dept-processes" dir="auto"><?php echo esc_html( $text['processes'] ); ?></span><?php endif; ?></div><?php endif; ?>
	</div>
</article>
