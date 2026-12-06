<?php
/** Contact shell; native editor/password/multipage content preserved. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="contact-page" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php get_template_part( 'template-parts/contact/hero' ); ?>
			<?php if ( ! post_password_required() ) { get_template_part( 'template-parts/contact/form' ); } ?>
			<?php $details = ahrom_sanat_contact_details_data(); if ( $details ) { foreach ( array( 'partners', 'location', 'faq' ) as $section ) { get_template_part( 'template-parts/contact/' . $section, null, $details ); } } ?>
			<?php $content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ); if ( ahrom_sanat_article_has_body( $content ) ) : ?>
				<div class="contact-container contact-native-content"><?php echo $content; // Native filtered content or password form. ?><?php wp_link_pages(); ?></div>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>
</main>
