<?php
/** Structured service presentation aligned with Day-Petrol reference and empty-state guards. */
defined( 'ABSPATH' ) || exit;
$highlight_icons = array(
	'<svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M10 4 L34 10 L30 36 L6 30 Z"/><circle cx="20" cy="20" r="5"/></svg>',
	'<svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><polygon points="20,4 35,32 5,32"/><circle cx="20" cy="23" r="4.5"/></svg>',
	'<svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><polygon points="20,4 34,12 34,28 20,36 6,28 6,12"/><circle cx="20" cy="20" r="6"/></svg>',
	'<svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><rect x="6" y="14" width="28" height="12" rx="6"/><line x1="20" y1="6" x2="20" y2="34" stroke-dasharray="3 3"/></svg>',
);
?>
<main id="main-content" class="single-service-page" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); $service = ahrom_sanat_service_data(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="service-hero">
				<svg class="service-toolpath-bg" viewBox="0 0 600 600" fill="none" aria-hidden="true" focusable="false">
					<polygon points="300,30 530,165 530,435 300,570 70,435 70,165" stroke="currentColor" stroke-width="1"/>
					<polygon points="300,80 488,190 488,410 300,520 112,410 112,190" stroke="currentColor" stroke-width="1" stroke-dasharray="8 6"/>
					<polygon points="300,135 442,218 442,382 300,465 158,382 158,218" stroke="currentColor" stroke-width="1"/>
					<circle cx="300" cy="300" r="85" stroke="currentColor" stroke-width="1.2"/>
				</svg>
				<div class="service-container">
					<nav class="service-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a><span aria-hidden="true">/</span><span aria-current="page"><?php echo esc_html( $service['title'] ); ?></span></nav>
					<div class="service-hero-grid<?php echo $service['image'] ? '' : ' is-text-only'; ?>">
						<div class="service-hero-copy">
							<?php if ( '' !== $service['eyebrow'] ) : ?>
								<p class="service-eyebrow"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" focusable="false"><path d="M6 2 L21 6 L18 22 L3 18 Z"/><circle cx="12" cy="12" r="3"/></svg><span><?php echo esc_html( $service['eyebrow'] ); ?></span></p>
							<?php endif; ?>
							<h1><?php echo ahrom_sanat_service_title_html( $service['title'], $service['title_accent'] ); // Escaped inside helper. ?></h1>
							<?php if ( '' !== $service['intro'] ) : ?><p class="service-intro"><?php echo esc_html( $service['intro'] ); ?></p><?php endif; ?>
							<?php
							$secondary_href  = $service['projects'] ? '#service-projects' : ( $service['machinery'] ? '#service-machinery' : '' );
							$secondary_label = $service['projects'] ? 'مشاهده پروژه‌های انجام‌شده' : 'مشاهده ماشین‌آلات و تجهیزات';
							if ( $service['cta'] || ( $service['ready'] && '' !== $secondary_href && ( $service['highlights'] || $service['machinery'] ) ) ) :
							?>
								<div class="service-hero-actions">
									<?php if ( $service['cta'] ) { get_template_part( 'template-parts/global/button', null, array_merge( $service['cta'], array( 'arrow' => true ) ) ); } ?>
									<?php if ( $service['ready'] && '' !== $secondary_href && ( $service['highlights'] || $service['machinery'] ) ) : ?>
										<a class="as-button as-button--wire" href="<?php echo esc_url( $secondary_href ); ?>"><span><?php echo esc_html( $secondary_label ); ?></span><span aria-hidden="true">↓</span></a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
						<?php if ( $service['image'] ) : ?>
							<div class="service-hero-media">
								<svg class="service-wire-echo" viewBox="0 0 600 500" preserveAspectRatio="none" fill="none" aria-hidden="true" focusable="false"><polygon points="104,4 580,4 596,30 500,496 24,496 4,470" stroke="currentColor" stroke-width="1.5" stroke-dasharray="10 6"/></svg>
								<?php get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $service['image'], 'shape' => 'cnmg', 'ratio' => 'portrait', 'size' => 'ahrom-feature', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1024px) calc(100vw - 64px), 580px' ) ); ?>
								<?php if ( $service['hero_badge'] ) : ?>
									<div class="service-bore-badge">
										<span class="service-bore-ring" aria-hidden="true"></span>
										<div>
											<?php if ( '' !== $service['hero_badge']['title'] ) : ?><strong><?php echo esc_html( $service['hero_badge']['title'] ); ?></strong><?php endif; ?>
											<?php if ( '' !== $service['hero_badge']['meta'] ) : ?><small><?php echo esc_html( $service['hero_badge']['meta'] ); ?></small><?php endif; ?>
										</div>
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( $service['highlights'] ) : ?>
						<ul class="service-highlights" aria-label="شاخص‌های کلان خدمت">
							<?php foreach ( $service['highlights'] as $index => $chip ) : ?>
								<li class="service-tool-chip">
									<?php echo $highlight_icons[ $index % 4 ]; // Static inline decorative SVG. ?>
									<div>
										<strong><?php echo esc_html( $chip['value'] ); ?></strong>
										<span><?php echo esc_html( $chip['label'] ); ?></span>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</header>

			<div class="service-container">
				<?php if ( ! $service['locked'] && ! $service['ready'] ) : ?>
					<aside class="service-pending" aria-labelledby="service-pending-title">
						<h2 id="service-pending-title">اطلاعات در حال تکمیل</h2>
						<p>اطلاعات تخصصی این خدمت هنوز نهایی نشده است. برای دریافت اطلاعات تأییدشده با مجموعه تماس بگیرید.</p>
						<?php if ( $service['contact_url'] ) : ?><a href="<?php echo esc_url( $service['contact_url'] ); ?>">تماس با ما ←</a><?php endif; ?>
					</aside>
				<?php endif; ?>

				<?php $content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ); if ( ahrom_sanat_article_has_body( $content ) ) : ?>
					<div class="service-native-body article-prose"><?php echo $content; // Native editor, password form, blocks and shortcodes preserved. ?><?php wp_link_pages(); ?></div>
				<?php endif; ?>

				<?php if ( $service['industries'] ) : ?>
					<section class="service-industries" id="service-industries" aria-labelledby="service-industries-title">
						<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-01 // TARGET INDUSTRIES' ) ); ?>
						<div class="service-industries-head">
							<div class="service-industries-head-copy">
								<?php if ( '' !== $service['industries_head']['eyebrow'] ) : ?><p class="as-kicker"><?php echo esc_html( $service['industries_head']['eyebrow'] ); ?></p><?php endif; ?>
								<h2 id="service-industries-title" class="as-section-title"><?php echo ahrom_sanat_service_title_html( '' !== $service['industries_head']['title'] ? $service['industries_head']['title'] : 'صنایع هدف و حوزه‌های کاربرد', $service['industries_head']['accent'] ); // Escaped inside helper. ?></h2>
								<?php if ( '' !== $service['industries_head']['intro'] ) : ?><p class="as-section-description"><?php echo esc_html( $service['industries_head']['intro'] ); ?></p><?php endif; ?>
							</div>
							<?php if ( '' !== $service['industries_head']['badge'] ) : ?><p class="service-industries-badge"><?php echo esc_html( $service['industries_head']['badge'] ); ?></p><?php endif; ?>
						</div>
						<div class="service-industries-grid">
							<?php foreach ( $service['industries'] as $ind ) : ?>
								<article class="service-ind-card<?php echo $ind['image'] ? '' : ' is-no-photo'; ?>">
									<?php if ( $ind['image'] ) : ?>
										<?php echo wp_get_attachment_image( $ind['image'], 'ahrom-feature', false, array( 'class' => 'service-ind-card__img', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) calc(100vw - 40px), (max-width: 1024px) calc(50vw - 44px), 310px' ) ); ?>
									<?php endif; ?>
									<?php if ( '' !== $ind['code'] ) : ?><span class="service-ind-card__code" dir="ltr"><?php echo esc_html( $ind['code'] ); ?></span><?php endif; ?>
									<div class="service-ind-card__body">
										<?php if ( '' !== $ind['title'] ) : ?><h3><?php echo esc_html( $ind['title'] ); ?></h3><?php endif; ?>
										<?php if ( '' !== $ind['description'] ) : ?><p><?php echo esc_html( $ind['description'] ); ?></p><?php endif; ?>
										<?php if ( $ind['tags'] ) : ?>
											<ul class="service-ind-card__tags">
												<?php foreach ( $ind['tags'] as $tag ) : ?><li><?php echo esc_html( $tag ); ?></li><?php endforeach; ?>
											</ul>
										<?php endif; ?>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
						<?php if ( $service['industries_cta'] ) :
							$ind_cta_url   = ! empty( $service['cta']['url'] ) ? $service['cta']['url'] : $service['contact_url'];
							$ind_cta_label = '' !== $service['industries_cta']['label'] ? $service['industries_cta']['label'] : 'استعلام و ارسال نقشه';
						?>
							<div class="service-ind-strip">
								<div class="service-ind-strip__text">
									<?php if ( '' !== $service['industries_cta']['title'] ) : ?><strong><?php echo esc_html( $service['industries_cta']['title'] ); ?></strong><?php endif; ?>
									<?php if ( '' !== $service['industries_cta']['text'] ) : ?><p><?php echo esc_html( $service['industries_cta']['text'] ); ?></p><?php endif; ?>
								</div>
								<?php if ( $ind_cta_url ) { get_template_part( 'template-parts/global/button', null, array( 'url' => $ind_cta_url, 'label' => $ind_cta_label, 'size' => 'compact', 'arrow' => true ) ); } ?>
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ( $service['machinery'] ) : ?>
					<section class="service-machinery" id="service-machinery" aria-labelledby="service-machinery-title">
						<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => $service['industries'] ? 'SEC-02 // MACHINERY & CAPACITY' : 'SEC-01 // MACHINERY & CAPACITY' ) ); ?>
						<div class="service-band-intro">
							<?php if ( '' !== $service['machinery_head']['eyebrow'] ) : ?><p class="as-kicker"><?php echo esc_html( $service['machinery_head']['eyebrow'] ); ?></p><?php endif; ?>
							<h2 id="service-machinery-title" class="as-section-title"><?php echo esc_html( '' !== $service['machinery_head']['title'] ? $service['machinery_head']['title'] : 'تجهیزات و ماشین‌آلات این خدمت' ); ?></h2>
							<?php if ( '' !== $service['machinery_head']['intro'] ) : ?><p class="as-section-description"><?php echo esc_html( $service['machinery_head']['intro'] ); ?></p><?php endif; ?>
						</div>
						<div class="service-machine-chapters">
							<?php foreach ( $service['machinery'] as $m_idx => $machine ) : ?>
								<article class="service-machine-chapter<?php echo $m_idx % 2 ? ' is-reversed' : ''; ?><?php echo $machine['image'] ? '' : ' is-text-only'; ?>">
									<?php if ( $machine['image'] ) : ?>
										<div class="service-machine-media">
											<?php if ( '' !== $machine['code'] ) : ?><span class="service-float-code" dir="ltr"><?php echo esc_html( $machine['code'] ); ?></span><?php endif; ?>
											<div class="service-machine-visual service-machine-visual--<?php echo $m_idx % 2 ? 'wnmg' : 'snmg'; ?>">
												<?php echo wp_get_attachment_image( $machine['image'], 'ahrom-feature', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 1024px) calc(100vw - 48px), 580px' ) ); ?>
											</div>
										</div>
									<?php endif; ?>
									<div class="service-machine-copy">
										<span class="service-machine-num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $m_idx + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
										<?php if ( '' !== $machine['title'] ) : ?><h3><?php echo esc_html( $machine['title'] ); ?></h3><?php endif; ?>
										<?php if ( '' !== $machine['description'] ) : ?><p><?php echo esc_html( $machine['description'] ); ?></p><?php endif; ?>
										<?php if ( $machine['bullets'] ) : ?>
											<ul class="service-insert-list">
												<?php foreach ( $machine['bullets'] as $bullet ) : ?><li><?php echo esc_html( $bullet ); ?></li><?php endforeach; ?>
											</ul>
										<?php endif; ?>
										<?php if ( $machine['specs'] ) : ?>
											<dl class="service-machine-specs">
												<?php foreach ( $machine['specs'] as $spec ) : ?>
													<div><dt><?php echo esc_html( $spec['label'] ); ?></dt><dd><?php echo esc_html( $spec['value'] ); ?></dd></div>
												<?php endforeach; ?>
											</dl>
										<?php endif; ?>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( $service['matrix_rows'] || $service['pillars'] ) : ?>
					<section class="service-matrix" id="service-specs" aria-labelledby="service-matrix-title">
						<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-02 // MATERIALS & STANDARDS' ) ); ?>
						<div class="service-band-intro">
							<?php if ( '' !== $service['matrix_head']['eyebrow'] ) : ?><p class="as-kicker"><?php echo esc_html( $service['matrix_head']['eyebrow'] ); ?></p><?php endif; ?>
							<h2 id="service-matrix-title" class="as-section-title"><?php echo esc_html( '' !== $service['matrix_head']['title'] ? $service['matrix_head']['title'] : 'جدول مشخصات، ظرفیت و استانداردهای اجرایی' ); ?></h2>
						</div>

						<?php if ( $service['matrix_rows'] ) : ?>
							<div class="service-table-card">
								<div class="service-table-scroll" tabindex="0" role="region" aria-label="جدول مشخصات متریال و ظرفیت">
									<table class="service-tool-table">
										<thead>
											<tr>
												<th scope="col">مواد اولیه / نوع قطعه</th>
												<th scope="col">صنایع هدف</th>
												<th scope="col">ظرفیت / ابعاد قابل اجرا</th>
												<th scope="col">دقت و انطباق</th>
												<th scope="col">خدمات تکمیلی</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $service['matrix_rows'] as $row ) : ?>
												<tr>
													<td><strong><?php echo esc_html( $row['material'] ); ?></strong></td>
													<td><?php echo esc_html( $row['industries'] ); ?></td>
													<td><?php echo esc_html( $row['thickness'] ); ?></td>
													<td><?php echo esc_html( $row['precision'] ); ?></td>
													<td><?php echo esc_html( $row['secondary_ops'] ); ?></td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( $service['pillars'] ) : ?>
							<div class="service-pillars-grid">
								<?php foreach ( $service['pillars'] as $pillar ) : ?>
									<div class="service-pillar-box">
										<?php if ( '' !== $pillar['title'] ) : ?><h3><?php echo esc_html( $pillar['title'] ); ?></h3><?php endif; ?>
										<?php if ( '' !== $pillar['description'] ) : ?><p><?php echo esc_html( $pillar['description'] ); ?></p><?php endif; ?>
										<?php if ( $pillar['tags'] ) : ?>
											<ul class="service-tag-row">
												<?php foreach ( $pillar['tags'] as $tag ) : ?><li class="service-spec-tag"><?php echo esc_html( $tag ); ?></li><?php endforeach; ?>
											</ul>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ( $service['facility_gallery'] ) : ?>
					<section class="service-facility" id="service-facility" aria-labelledby="service-facility-title">
						<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-03 // WORKSHOP & EQUIPMENT GALLERY' ) ); ?>
						<div class="service-band-intro">
							<?php if ( '' !== $service['facility_head']['eyebrow'] ) : ?><p class="as-kicker"><?php echo esc_html( $service['facility_head']['eyebrow'] ); ?></p><?php endif; ?>
							<h2 id="service-facility-title" class="as-section-title"><?php echo esc_html( '' !== $service['facility_head']['title'] ? $service['facility_head']['title'] : 'تصاویر تجهیزات و فضای کارگاه' ); ?></h2>
						</div>
						<div class="service-facility-grid<?php echo count( $service['facility_gallery'] ) < 2 ? ' is-single' : ''; ?>">
							<div class="service-fac-main">
								<?php echo wp_get_attachment_image( $service['facility_gallery'][0], 'ahrom-feature', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 1024px) calc(100vw - 48px), 780px' ) ); ?>
								<?php if ( '' !== $service['facility_caption']['title'] || '' !== $service['facility_caption']['text'] ) : ?>
									<div class="service-fac-caption">
										<?php if ( '' !== $service['facility_caption']['title'] ) : ?><strong><?php echo esc_html( $service['facility_caption']['title'] ); ?></strong><?php endif; ?>
										<?php if ( '' !== $service['facility_caption']['text'] ) : ?><p><?php echo esc_html( $service['facility_caption']['text'] ); ?></p><?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
							<?php if ( count( $service['facility_gallery'] ) > 1 ) : ?>
								<div class="service-fac-side">
									<?php foreach ( array_slice( $service['facility_gallery'], 1, 2 ) as $sub_id ) : ?>
										<div class="service-fac-sub">
											<?php echo wp_get_attachment_image( $sub_id, 'ahrom-feature', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 1024px) calc(100vw - 48px), 420px' ) ); ?>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php foreach ( $service['sections'] as $index => $section ) : ?>
					<section class="service-section<?php echo $section['image'] && ( '' !== $section['title'] || '' !== $section['html'] ) ? ' has-media' : ''; ?><?php echo $index % 2 ? ' is-reversed' : ''; ?>"<?php if ( '' !== $section['title'] ) : ?> aria-labelledby="service-section-<?php echo (int) $service['id']; ?>-<?php echo (int) $index; ?>"<?php endif; ?>>
						<?php if ( '' !== $section['title'] || '' !== $section['html'] ) : ?><div class="service-section-copy"><?php if ( '' !== $section['title'] ) : ?><h2 id="service-section-<?php echo (int) $service['id']; ?>-<?php echo (int) $index; ?>"><?php echo esc_html( $section['title'] ); ?></h2><?php endif; ?><?php if ( '' !== $section['html'] ) : ?><div class="article-prose"><?php echo $section['html']; // KSES-sanitized editorial HTML. ?></div><?php endif; ?></div><?php endif; ?>
						<?php if ( $section['image'] ) : ?><div class="service-section-media"><?php get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $section['image'], 'shape' => $index % 2 ? 'department-reverse' : 'department', 'size' => 'ahrom-feature', 'sizes' => '(max-width: 1024px) calc(100vw - 64px), 580px' ) ); ?></div><?php endif; ?>
					</section>
				<?php endforeach; ?>

				<?php if ( $service['projects'] ) : ?>
					<section class="service-projects" id="service-projects" aria-labelledby="service-projects-title">
						<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-04 // RELATED PROJECTS' ) ); ?>
						<h2 id="service-projects-title" class="as-section-title">پرونده‌های مرتبط این خدمت</h2>
						<div class="service-projects-grid">
							<?php foreach ( $service['projects'] as $project_id ) { get_template_part( 'template-parts/cards/project-card', null, array( 'post_id' => $project_id ) ); } ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( $service['faqs'] || $service['cta_panel'] ) : ?>
					<section class="service-faq-cta" id="service-faq" aria-label="سوالات متداول و ثبت درخواست">
						<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-05 // TECHNICAL FAQ & INQUIRY' ) ); ?>
						<div class="service-faq-cta-grid<?php echo ( $service['faqs'] && $service['cta_panel'] ) ? '' : ' is-single'; ?>">
							<?php if ( $service['faqs'] ) : ?>
								<div class="service-faq-col">
									<?php if ( '' !== $service['faq_head']['eyebrow'] ) : ?><p class="as-kicker"><?php echo esc_html( $service['faq_head']['eyebrow'] ); ?></p><?php endif; ?>
									<h2 class="as-section-title service-faq-heading"><?php echo esc_html( '' !== $service['faq_head']['title'] ? $service['faq_head']['title'] : 'سوالات متداول فنی' ); ?></h2>
									<?php foreach ( $service['faqs'] as $f_idx => $faq ) : ?>
										<details class="service-faq-item"<?php echo 0 === $f_idx ? ' open' : ''; ?>>
											<summary><?php echo esc_html( $faq['question'] ); ?></summary>
											<p><?php echo esc_html( $faq['answer'] ); ?></p>
										</details>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>

							<?php if ( $service['cta_panel'] ) :
								$panel_url   = ! empty( $service['cta']['url'] ) ? $service['cta']['url'] : $service['contact_url'];
								$panel_label = '' !== $service['cta_panel']['button'] ? $service['cta_panel']['button'] : 'ثبت درخواست و ارسال نقشه';
								$site_phone  = ahrom_sanat_get_setting( 'site_phone' );
								$site_mobile = ahrom_sanat_get_setting( 'site_mobile' );
								$site_email  = ahrom_sanat_get_setting( 'site_email' );
							?>
								<aside class="service-cta-panel" id="service-cta" aria-labelledby="service-cta-title">
									<?php if ( '' !== $service['cta_panel']['eyebrow'] ) : ?><p class="service-cta-eyebrow"><?php echo esc_html( $service['cta_panel']['eyebrow'] ); ?></p><?php endif; ?>
									<?php if ( '' !== $service['cta_panel']['title'] ) : ?><h2 id="service-cta-title"><?php echo esc_html( $service['cta_panel']['title'] ); ?></h2><?php endif; ?>
									<?php if ( '' !== $service['cta_panel']['text'] ) : ?><p class="service-cta-copy"><?php echo esc_html( $service['cta_panel']['text'] ); ?></p><?php endif; ?>
									<?php if ( $panel_url ) { get_template_part( 'template-parts/global/button', null, array( 'url' => $panel_url, 'label' => $panel_label, 'arrow' => true, 'class' => 'service-cta-btn' ) ); } ?>
									<?php if ( $site_phone || $site_mobile || $site_email ) : ?>
										<div class="service-cta-contact">
											<?php if ( $site_phone ) : ?><div>تلفن دفتر مرکزی: <a dir="ltr" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $site_phone ) ); ?>"><?php echo esc_html( $site_phone ); ?></a></div><?php endif; ?>
											<?php if ( $site_mobile ) : ?><div>موبایل واحد فنی: <a dir="ltr" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $site_mobile ) ); ?>"><?php echo esc_html( $site_mobile ); ?></a></div><?php endif; ?>
											<?php if ( $site_email ) : ?><div>ایمیل سازمانی: <a dir="ltr" href="<?php echo esc_url( 'mailto:' . $site_email ); ?>"><?php echo esc_html( $site_email ); ?></a></div><?php endif; ?>
										</div>
									<?php endif; ?>
								</aside>
							<?php endif; ?>
						</div>
					</section>
				<?php endif; ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
