<?php
/** Ordered native figures with progressively enhanced thumbnail links. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$ids = array_values( array_unique( array_filter( array_map( 'ahrom_sanat_project_image_id', is_array( $args['ids'] ?? null ) ? $args['ids'] : array() ) ) ) );
if ( ! $ids ) { return; }
$post_id = absint( $args['post_id'] ?? get_the_ID() ); $count = count( $ids );
$sizes = '(max-width: 700px) calc(100vw - 82px), (max-width: 1024px) calc(100vw - 106px), 600px';
?>
<div class="project-gallery" data-project-gallery role="group" aria-label="<?php esc_attr_e( 'گالری تصاویر پروژه', 'ahrom-sanat' ); ?>">
	<div class="project-gallery-stage">
		<?php foreach ( $ids as $index => $image_id ) : $caption = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $image_id ) ) ); ?>
			<figure id="project-slide-<?php echo $post_id . '-' . $image_id; ?>" class="project-gallery-slide"<?php if ( $index ) : ?> hidden<?php endif; ?>>
				<div class="gallery-cnmg-mask"><?php echo wp_get_attachment_image( $image_id, 'ahrom-feature', false, array( 'class' => 'project-gallery-image', 'loading' => $index ? 'lazy' : 'eager', 'fetchpriority' => $index ? 'auto' : 'high', 'decoding' => 'async', 'sizes' => $sizes ) ); ?></div>
				<?php if ( '' !== $caption ) : ?><figcaption><?php echo esc_html( $caption ); ?></figcaption><?php endif; ?>
			</figure>
		<?php endforeach; ?>
	</div>
	<?php if ( $count > 1 ) : ?>
		<div class="thumbs-strip" role="group" aria-label="<?php esc_attr_e( 'انتخاب تصویر پروژه', 'ahrom-sanat' ); ?>">
			<?php foreach ( $ids as $index => $image_id ) : $slide_id = 'project-slide-' . $post_id . '-' . $image_id; ?>
				<a class="thumb-tile<?php echo $index ? '' : ' active'; ?>" href="<?php echo esc_url( wp_get_attachment_image_url( $image_id, 'full' ) ); ?>" data-gallery-target="<?php echo esc_attr( $slide_id ); ?>" aria-controls="<?php echo esc_attr( $slide_id ); ?>"<?php if ( ! $index ) : ?> aria-current="true"<?php endif; ?> aria-label="<?php echo esc_attr( sprintf( __( 'نمایش تصویر %1$d از %2$d', 'ahrom-sanat' ), $index + 1, $count ) ); ?>"><?php echo wp_get_attachment_image( $image_id, 'medium', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) 20vw, 140px' ) ); ?></a>
			<?php endforeach; ?>
		</div>
		<p class="project-gallery-status sr-only" role="status" aria-live="polite"></p>
	<?php endif; ?>
</div>
