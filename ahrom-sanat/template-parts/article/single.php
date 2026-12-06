<?php
/** Article shell; rich body/media and related content follow in tasks 30–31. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="single-article" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php get_template_part( 'template-parts/article/header' ); ?>
			<div class="article-container article-body-fallback">
				<?php the_content(); ?>
				<?php wp_link_pages(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
