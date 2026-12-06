<?php
defined( 'ABSPATH' ) || exit;
if ( empty( $args['faq'] ) ) { return; }
?>
<section id="faq" class="faq-section" aria-labelledby="contact-faq-title"><div class="contact-container">
	<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-04 // FREQUENTLY ASKED QUESTIONS' ) ); ?>
	<div class="faq-layout"><div class="faq-intro"><p class="as-kicker">FAQ // راهنمای همکاری</p><h2 id="contact-faq-title" class="as-section-title"><?php echo esc_html( '' !== $args['faq_title'] ? $args['faq_title'] : 'سوالات متداول پیش از ثبت سفارش' ); ?></h2><?php if ( '' !== $args['faq_description'] ) : ?><p><?php echo esc_html( $args['faq_description'] ); ?></p><?php endif; ?></div>
		<div class="faq-list"><?php foreach ( $args['faq'] as $index => $item ) : ?><details class="faq-item" name="contact-faq-<?php echo (int) get_the_ID(); ?>"<?php echo 0 === $index ? ' open' : ''; ?>>
			<summary class="faq-question"><span><?php echo esc_html( $item['question'] ); ?></span><span class="faq-icon" aria-hidden="true">+</span></summary><div class="faq-answer"><?php echo esc_html( $item['answer'] ); ?></div>
		</details><?php endforeach; ?></div>
	</div>
</div></section>
