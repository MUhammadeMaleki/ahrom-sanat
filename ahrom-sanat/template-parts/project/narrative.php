<?php
/** Optional input/output dossier and informational standard workflow. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$items = ahrom_sanat_project_narratives();
if ( ! $items ) { return; }
$prefix = 'project-narrative-' . get_the_ID();
$steps = array( 'دریافت نقشه', 'طراحی ورودی دستگاه', 'تست نمونه اولیه', 'تولید تیراژ' );
?>
<section class="project-flow-section" id="path" aria-labelledby="<?php echo esc_attr( $prefix . '-title' ); ?>">
	<div class="project-container">
		<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-02 // PROJECT INPUT & OUTPUT DOSSIER' ) ); ?>
		<p class="project-sec-kicker"><?php esc_html_e( 'روایت مهندسی پروژه', 'ahrom-sanat' ); ?></p>
		<h2 class="project-sec-heading" id="<?php echo esc_attr( $prefix . '-title' ); ?>"><?php esc_html_e( 'از دریافت نقشه تا تایید نهایی در خط تولید', 'ahrom-sanat' ); ?></h2>
		<div class="narrative-sticky-grid" data-project-narrative>
			<div class="io-boxes-stack">
				<?php foreach ( $items as $item ) : $id = $prefix . '-' . $item['key']; ?>
					<section class="io-rich-box <?php echo esc_attr( $item['key'] ); ?>-box" aria-labelledby="<?php echo esc_attr( $id ); ?>" data-narrative-box>
						<div class="io-box-head"><span class="io-box-code" dir="ltr"><?php echo esc_html( ( 'input' === $item['key'] ? 'STEP 01 // ' : 'STEP 02 // ' ) . $item['code'] ); ?></span><span class="io-box-tag"><?php echo esc_html( $item['tag'] ); ?></span></div>
						<h3 id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item['title'] ); ?></h3>
						<div class="io-prose-body"><?php echo $item['html']; // Sanitized rich text from the narrative helper. ?></div>
					</section>
				<?php endforeach; ?>
			</div>
			<aside class="sticky-timeline-aside" aria-labelledby="<?php echo esc_attr( $prefix . '-workflow' ); ?>" aria-describedby="<?php echo esc_attr( $prefix . '-note' ); ?>">
				<span class="st-kicker" dir="ltr">STANDARD WORKFLOW</span>
				<h3 id="<?php echo esc_attr( $prefix . '-workflow' ); ?>"><?php esc_html_e( 'روند استاندارد اجرا در مجموعه', 'ahrom-sanat' ); ?></h3>
				<p class="sr-only" id="<?php echo esc_attr( $prefix . '-note' ); ?>"><?php esc_html_e( 'این روند استاندارد است؛ برجسته‌سازی مراحل نشانگر موقعیت مطالعه است، نه وضعیت واقعی اجرای پروژه.', 'ahrom-sanat' ); ?></p>
				<ol class="decor-tl-track">
					<?php foreach ( $steps as $index => $label ) : ?>
						<li class="decor-step"><span class="decor-step-dot" aria-hidden="true"><?php echo esc_html( ahrom_sanat_journal_number( $index + 1, true ) ); ?></span><span class="decor-step-title"><?php echo esc_html( $label ); ?></span></li>
					<?php endforeach; ?>
				</ol>
			</aside>
		</div>
	</div>
</section>
