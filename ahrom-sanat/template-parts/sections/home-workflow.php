<?php
/** Four editorial stages; incomplete slots do not become blank steps. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$steps = array();
for ( $i = 1; $i <= 4; $i++ ) {
	$row = is_array( $data[ 'step_' . $i ] ?? null ) ? $data[ 'step_' . $i ] : array();
	$title = ahrom_sanat_component_text( $row['title'] ?? '' );
	if ( '' !== $title ) { $steps[] = array( 'slot' => $i, 'title' => $title, 'description' => ahrom_sanat_component_text( $row['description'] ?? '' ) ); }
}
if ( ! $steps ) { return; }
$title = ahrom_sanat_component_text( $data['title'] ?? '' );
if ( '' === $title ) { $title = __( 'روند همکاری و اجرای سفارش‌ها', 'ahrom-sanat' ); }
?>
<section id="workflow" class="workflow-section" aria-labelledby="home-workflow-title">
	<div class="home-container"><div class="workflow-band">
		<?php get_template_part( 'template-parts/global/section-heading', null, array( 'title' => $title, 'kicker' => 'STANDARD WORKFLOW // PROCESS OVERVIEW', 'id' => 'home-workflow-title' ) ); ?>
		<ol class="wf-steps-grid wf-steps-grid--<?php echo count( $steps ); ?>" role="list">
			<?php foreach ( $steps as $step ) : ?><li class="wf-step-card" value="<?php echo (int) $step['slot']; ?>"><span class="wf-step-num" aria-hidden="true"><?php echo esc_html( strtr( sprintf( '%02d', $step['slot'] ), array_combine( str_split( '0123456789' ), preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ) ) ) ); ?></span><h3><?php echo esc_html( $step['title'] ); ?></h3><?php if ( '' !== $step['description'] ) : ?><p><?php echo esc_html( $step['description'] ); ?></p><?php endif; ?></li><?php endforeach; ?>
		</ol>
	</div></div>
</section>
