<?php
/** Complete native article shell. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="single-article" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php get_template_part( 'template-parts/article/header' ); ?>
			<?php get_template_part( 'template-parts/article/body' ); ?>
		</article>
		<?php get_template_part( 'template-parts/article/closing' ); ?>
	<?php endwhile; ?>
</main>
