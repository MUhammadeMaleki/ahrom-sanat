<?php
/** Static homepage; preserve the posts/password fallback. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
get_header();
if ( 'page' !== get_option( 'show_on_front' ) || post_password_required() ) {
	get_template_part( 'template-parts/global/content-loop' );
} else {
	?>
	<main id="main-content" tabindex="-1">
		<?php while ( have_posts() ) : the_post(); ?>
			<?php
			$hero = ahrom_sanat_home_group( 'home_hero', get_the_ID() );
			get_template_part( 'template-parts/sections/home-hero', null, array( 'data' => $hero, 'fallback_title' => get_the_title() ) );
			get_template_part( 'template-parts/sections/home-metrics', null, array( 'data' => ahrom_sanat_home_group( 'home_metrics', get_the_ID() ) ) );
			get_template_part( 'template-parts/sections/home-about', null, array( 'data' => ahrom_sanat_home_group( 'home_about', get_the_ID() ) ) );
			get_template_part( 'template-parts/sections/home-industries', null, array( 'data' => ahrom_sanat_home_group( 'home_industries', get_the_ID() ) ) );
			get_template_part( 'template-parts/sections/home-departments', null, array( 'data' => ahrom_sanat_home_group( 'home_departments', get_the_ID() ) ) );
			get_template_part( 'template-parts/sections/home-projects', null, array( 'data' => ahrom_sanat_home_group( 'home_projects', get_the_ID() ) ) );
			get_template_part( 'template-parts/sections/home-workflow', null, array( 'data' => ahrom_sanat_home_group( 'home_workflow', get_the_ID() ) ) );
			get_template_part( 'template-parts/sections/home-photo-cta', null, array( 'data' => ahrom_sanat_home_group( 'home_cta', get_the_ID() ) ) );
			if ( '' !== trim( get_the_content() ) ) : ?>
				<div class="home-container home-editor-content"><?php the_content(); wp_link_pages(); ?></div>
			<?php endif; ?>
		<?php endwhile; ?>
	</main>
	<?php
}
get_footer();
