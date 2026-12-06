<?php
/** Real comparison media, optional outcomes and a public contact CTA. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$data = ahrom_sanat_project_results_data();
if ( ! $data ) { return; }
$prefix = 'project-results-' . get_the_ID();
$images = array_filter( array( 'before' => $data['before'], 'after' => $data['after'] ) );
?>
<?php if ( $images ) : ?>
	<section class="project-compare-band" id="compare" aria-labelledby="<?php echo esc_attr( $prefix . '-compare' ); ?>">
		<div class="project-container">
			<div class="compare-frame-card">
				<div class="compare-toolbar"><p class="project-sec-kicker" dir="ltr">BEFORE / AFTER INSPECTION</p><h2 id="<?php echo esc_attr( $prefix . '-compare' ); ?>"><?php echo esc_html( 2 === count( $images ) ? __( 'مقایسه وضعیت سطح و ماشین‌کاری قطعه', 'ahrom-sanat' ) : __( 'تصویر ثبت‌شده از قطعه', 'ahrom-sanat' ) ); ?></h2></div>
				<div class="project-comparison"<?php if ( 2 === count( $images ) ) : ?> data-project-comparison<?php endif; ?>>
					<div class="ba-stage<?php echo 1 === count( $images ) ? ' is-single-image' : ''; ?>">
						<?php foreach ( $images as $key => $image_id ) : $label = 'before' === $key ? __( 'قبل از عملیات', 'ahrom-sanat' ) : __( 'پس از عملیات', 'ahrom-sanat' ); ?>
							<figure class="ba-figure ba-<?php echo esc_attr( $key ); ?>">
								<?php echo wp_get_attachment_image( $image_id, 'ahrom-feature', false, array( 'class' => 'ba-photo', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) calc(100vw - 98px), (max-width: 1280px) calc(100vw - 122px), 1158px' ) ); ?>
								<figcaption class="ba-tag"><a href="<?php echo esc_url( wp_get_attachment_image_url( $image_id, 'full' ) ); ?>"><?php echo esc_html( $label ); ?><span class="sr-only"> — <?php esc_html_e( 'باز کردن فایل تصویر', 'ahrom-sanat' ); ?></span></a></figcaption>
							</figure>
						<?php endforeach; ?>
						<?php if ( 2 === count( $images ) ) : ?>
							<div class="ba-split-line" aria-hidden="true" hidden><span class="ba-knob">↔</span></div>
							<input class="ba-range" type="range" min="0" max="100" step="1" value="50" dir="ltr" aria-label="<?php esc_attr_e( 'میزان نمایش تصویر قبل از عملیات', 'ahrom-sanat' ); ?>" aria-describedby="<?php echo esc_attr( $prefix . '-help' ); ?>" hidden>
						<?php endif; ?>
					</div>
					<?php if ( 2 === count( $images ) ) : ?>
						<p class="sr-only" id="<?php echo esc_attr( $prefix . '-help' ); ?>"><?php esc_html_e( 'دستگیره را افقی جابه‌جا کنید یا از کلیدهای پیکان، Home و End استفاده کنید. تصویر قبل در سمت چپ و تصویر بعد در سمت راست است. پیوند فایل هر دو تصویر نیز در دسترس است.', 'ahrom-sanat' ); ?></p>
						<p class="ba-status sr-only" role="status"></p><button class="ba-retry" type="button" hidden><?php esc_html_e( 'تلاش دوباره برای بارگذاری تصاویر', 'ahrom-sanat' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>
<?php if ( $data['outcomes'] || $data['contact_url'] ) : ?>
	<div class="project-container project-results-end" id="cta">
		<?php if ( $data['outcomes'] ) : ?>
			<section aria-label="<?php esc_attr_e( 'دستاوردهای پروژه', 'ahrom-sanat' ); ?>">
				<dl class="outcomes-strip">
					<?php foreach ( $data['outcomes'] as $row ) : ?><div class="outcome-box"><dt class="o-lbl"><?php echo esc_html( $row['label'] ); ?></dt><dd class="o-val"><bdi><?php echo esc_html( $row['value'] ); ?></bdi></dd></div><?php endforeach; ?>
				</dl>
			</section>
		<?php endif; ?>
		<?php if ( $data['contact_url'] ) : ?>
			<section class="project-cta-banner" aria-labelledby="<?php echo esc_attr( $prefix . '-cta' ); ?>">
				<div><h2 id="<?php echo esc_attr( $prefix . '-cta' ); ?>"><?php esc_html_e( 'نیاز به ساخت قطعات دقیق و سفارشی دارید؟', 'ahrom-sanat' ); ?></h2><p><?php esc_html_e( 'برای بررسی نقشه فنی و هماهنگی سفارش با تیم مجموعه در ارتباط باشید.', 'ahrom-sanat' ); ?></p></div>
				<?php get_template_part( 'template-parts/global/button', null, array( 'label' => __( 'درخواست بررسی نقشه', 'ahrom-sanat' ), 'url' => $data['contact_url'], 'arrow' => true ) ); ?>
			</section>
		<?php endif; ?>
	</div>
<?php endif; ?>
