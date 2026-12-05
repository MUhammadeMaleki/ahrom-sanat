<?php
/** Functional content fallback until page-specific sections are implemented. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" tabindex="-1">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<h1><?php the_title(); ?></h1>
				<?php the_content(); ?>
				<?php wp_link_pages(); ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'هنوز محتوایی برای نمایش ثبت نشده است.', 'ahrom-sanat' ); ?></p>
	<?php endif; ?>
</main>
