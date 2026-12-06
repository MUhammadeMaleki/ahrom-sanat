<?php
/** Project shell with optional engineering narratives and native editor content. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="single-project-dossier" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php get_template_part( 'template-parts/project/intro' ); ?>
			<?php get_template_part( 'template-parts/project/narrative' ); ?>
			<?php
			$content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
			if ( ahrom_sanat_article_has_body( $content ) ) : ?>
				<div class="project-container project-native-content"><?php echo $content; // Native filtered editor content or password form. ?><?php wp_link_pages(); ?></div>
			<?php endif; ?>
			<?php get_template_part( 'template-parts/project/results' ); ?>
		</article>
	<?php endwhile; ?>
</main>
