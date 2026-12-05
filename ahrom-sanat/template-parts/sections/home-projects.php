<?php
/** At most three explicitly selected public projects, in editorial order. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$ids = ahrom_sanat_selected_projects( $data['selected'] ?? null );
if ( ! $ids ) { return; }
$title = ahrom_sanat_component_text( $data['title'] ?? '' );
if ( '' === $title ) { $title = __( 'پرونده‌های منتخب اجرایی', 'ahrom-sanat' ); }
?>
<section id="projects" class="projects-section" aria-labelledby="home-projects-title">
	<div class="home-container">
		<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-03 // FEATURED ENGINEERING DOSSIERS' ) ); ?>
		<div class="projects-section-head"><?php get_template_part( 'template-parts/global/section-heading', null, array( 'title' => $title, 'kicker' => $data['kicker'] ?? '', 'id' => 'home-projects-title' ) ); ?></div>
		<div class="projects-grid projects-grid--<?php echo count( $ids ); ?>"><?php foreach ( $ids as $id ) { get_template_part( 'template-parts/cards/project-card', null, array( 'post_id' => $id ) ); } ?></div>
	</div>
</section>
