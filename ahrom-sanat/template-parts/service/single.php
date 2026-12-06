<?php
defined( 'ABSPATH' ) || exit;
?>
<main id="main-content" class="single-service-page" tabindex="-1"><div class="service-container">
	<?php while ( have_posts() ) : the_post(); $service = ahrom_sanat_service_data(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="service-hero">
				<nav class="service-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a><span aria-hidden="true">/</span><span aria-current="page"><?php echo esc_html( $service['title'] ); ?></span></nav>
				<div class="service-hero-grid<?php echo $service['image'] ? '' : ' is-text-only'; ?>"><div class="service-hero-copy">
					<?php if ( '' !== $service['eyebrow'] ) : ?><p class="as-kicker"><?php echo esc_html( $service['eyebrow'] ); ?></p><?php endif; ?>
					<h1><?php echo esc_html( $service['title'] ); ?></h1>
					<?php if ( '' !== $service['intro'] ) : ?><p class="service-intro"><?php echo esc_html( $service['intro'] ); ?></p><?php endif; ?>
					<?php if ( $service['cta'] ) { get_template_part( 'template-parts/global/button', null, array_merge( $service['cta'], array( 'arrow' => true ) ) ); } ?>
				</div><?php if ( $service['image'] ) : ?><div class="service-hero-media"><?php get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $service['image'], 'shape' => 'cnmg', 'ratio' => 'portrait', 'size' => 'ahrom-feature', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1024px) calc(100vw - 64px), 580px' ) ); ?></div><?php endif; ?></div>
			</header>
			<?php if ( ! $service['locked'] && ! $service['ready'] ) : ?><aside class="service-pending" aria-labelledby="service-pending-title"><h2 id="service-pending-title">اطلاعات در حال تکمیل</h2><p>اطلاعات تخصصی این خدمت هنوز نهایی نشده است. برای دریافت اطلاعات تأییدشده با مجموعه تماس بگیرید.</p><?php if ( $service['contact_url'] ) : ?><a href="<?php echo esc_url( $service['contact_url'] ); ?>">تماس با ما ←</a><?php endif; ?></aside><?php endif; ?>
			<?php $content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ); if ( ahrom_sanat_article_has_body( $content ) ) : ?><div class="service-native-body article-prose"><?php echo $content; // Native editor, password form, blocks and shortcodes preserved. ?><?php wp_link_pages(); ?></div><?php endif; ?>
			<?php foreach ( $service['sections'] as $index => $section ) : ?><section class="service-section<?php echo $section['image'] && ( '' !== $section['title'] || '' !== $section['html'] ) ? ' has-media' : ''; ?><?php echo $index % 2 ? ' is-reversed' : ''; ?>"<?php if ( '' !== $section['title'] ) : ?> aria-labelledby="service-section-<?php echo (int) $service['id']; ?>-<?php echo (int) $index; ?>"<?php endif; ?>>
				<?php if ( '' !== $section['title'] || '' !== $section['html'] ) : ?><div class="service-section-copy"><?php if ( '' !== $section['title'] ) : ?><h2 id="service-section-<?php echo (int) $service['id']; ?>-<?php echo (int) $index; ?>"><?php echo esc_html( $section['title'] ); ?></h2><?php endif; ?><?php if ( '' !== $section['html'] ) : ?><div class="article-prose"><?php echo $section['html']; // KSES-sanitized editorial HTML. ?></div><?php endif; ?></div><?php endif; ?>
				<?php if ( $section['image'] ) : ?><div class="service-section-media"><?php get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $section['image'], 'shape' => $index % 2 ? 'department-reverse' : 'department', 'size' => 'ahrom-feature', 'sizes' => '(max-width: 1024px) calc(100vw - 64px), 580px' ) ); ?></div><?php endif; ?>
			</section><?php endforeach; ?>
			<?php if ( $service['projects'] ) : ?><section class="service-projects" aria-labelledby="service-projects-title"><?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'RELATED PROJECTS' ) ); ?><h2 id="service-projects-title" class="as-section-title">پرونده‌های مرتبط این خدمت</h2><div class="service-projects-grid"><?php foreach ( $service['projects'] as $project_id ) { get_template_part( 'template-parts/cards/project-card', null, array( 'post_id' => $project_id ) ); } ?></div></section><?php endif; ?>
		</article>
	<?php endwhile; ?>
</div></main>
