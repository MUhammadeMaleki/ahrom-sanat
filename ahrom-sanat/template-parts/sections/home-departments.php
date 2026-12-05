<?php
/** Two fixed slots with genuinely reversed desktop order; service links are opt-in. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$departments = array();
for ( $i = 1; $i <= 2; $i++ ) {
	$row = is_array( $data[ 'department_' . $i ] ?? null ) ? $data[ 'department_' . $i ] : array();
	$title = ahrom_sanat_component_text( $row['title'] ?? '' );
	if ( '' === $title ) { continue; }
	$departments[] = array( 'slot' => $i, 'data' => $row );
}
if ( ! $departments ) { return; }
$title = ahrom_sanat_component_text( $data['title'] ?? '' );
if ( '' === $title ) { $title = __( 'دپارتمان‌های تولید و ماشین‌کاری', 'ahrom-sanat' ); }
$kicker = ahrom_sanat_component_text( $data['kicker'] ?? '' );
$consultation = ahrom_sanat_home_link( $data['consultation_link'] ?? null );
?>
<section id="services" class="services-section" aria-labelledby="home-departments-title">
	<div class="home-container">
		<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-02 // CORE MANUFACTURING DEPARTMENTS' ) ); ?>
		<div class="department-section-head">
			<?php get_template_part( 'template-parts/global/section-heading', null, array( 'title' => $title, 'kicker' => $kicker, 'id' => 'home-departments-title' ) ); ?>
			<?php if ( $consultation ) { get_template_part( 'template-parts/global/button', null, array_merge( $consultation, array( 'variant' => 'outline', 'size' => 'compact', 'arrow' => true ) ) ); } ?>
		</div>
		<div class="dept-rows-stack">
			<?php foreach ( $departments as $department ) { get_template_part( 'template-parts/cards/department-card', null, $department ); } ?>
		</div>
	</div>
</section>
