<?php
/** Shared CTA, public related cards and an always-usable archive return. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$cta = ahrom_sanat_article_cta_data();
$related = ahrom_sanat_article_related_ids();
// Revalidate at output in case a visibility filter changes a suggested post.
$related = array_values( array_filter( $related, static function ( $id ) { return (bool) ahrom_sanat_journal_card_data( $id ); } ) );
$archive = ahrom_sanat_notes_url();
?>
<?php if ( $cta ) : ?>
	<section class="article-cta-section article-container" aria-labelledby="article-cta-title">
		<?php get_template_part( 'template-parts/global/photo-cta', null, array( 'data' => $cta, 'heading_id' => 'article-cta-title' ) ); ?>
	</section>
<?php endif; ?>
<?php if ( $related ) : ?>
	<section class="related-posts-section article-container" aria-labelledby="article-related-title">
		<?php get_template_part( 'template-parts/global/slot-divider', null, array( 'code' => 'SEC-02 // RELATED TECHNICAL ARTICLES' ) ); ?>
		<div class="related-head">
			<?php get_template_part( 'template-parts/global/section-heading', null, array( 'id' => 'article-related-title', 'kicker' => 'CONTINUE READING', 'title' => __( 'مطالب مرتبط', 'ahrom-sanat' ) ) ); ?>
			<?php get_template_part( 'template-parts/global/button', null, array( 'label' => __( 'مشاهده همه یادداشت‌ها', 'ahrom-sanat' ), 'url' => $archive, 'variant' => 'wire', 'arrow' => true, 'class' => 'article-archive-link' ) ); ?>
		</div>
		<div class="related-grid">
			<?php foreach ( $related as $related_id ) { get_template_part( 'template-parts/cards/article-card', null, array( 'post_id' => $related_id, 'heading_level' => 3, 'related' => true ) ); } ?>
		</div>
	</section>
<?php else : ?>
	<div class="article-return article-container">
		<?php get_template_part( 'template-parts/global/button', null, array( 'label' => __( 'بازگشت به آرشیو یادداشت‌ها', 'ahrom-sanat' ), 'url' => $archive, 'variant' => 'wire', 'arrow' => true, 'class' => 'article-archive-link' ) ); ?>
	</div>
<?php endif; ?>
