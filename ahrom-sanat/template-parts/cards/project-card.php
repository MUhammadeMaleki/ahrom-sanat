<?php
/** Specialized reference card; all project values are editorial, not inferred. */
defined( 'ABSPATH' ) || exit;
$card = ahrom_sanat_project_card_data( $args['post_id'] ?? 0 );
if ( ! $card ) { return; }
ob_start();
get_template_part( 'template-parts/global/media-frame', null, array( 'image_id' => $card['image_id'], 'shape' => 'project-card', 'size' => 'ahrom-card', 'sizes' => '(max-width: 700px) calc(100vw - 42px), (max-width: 1024px) calc(100vw - 66px), (max-width: 1280px) 30vw, 388px' ) );
$media = ob_get_clean();
$action = __( 'بررسی پرونده فنی پروژه', 'ahrom-sanat' );
?>
<article class="project-card" aria-labelledby="project-card-title-<?php echo (int) $card['id']; ?>">
	<?php if ( $media ) : ?><div class="prj-media"><?php echo $media; // Native escaped image component. ?><?php if ( '' !== $card['code'] ) : ?><span class="prj-code-badge" dir="auto"><?php echo esc_html( $card['code'] ); ?></span><?php endif; ?></div><?php endif; ?>
	<div class="prj-content">
		<?php if ( ! $media && '' !== $card['code'] ) : ?><span class="prj-code-fallback" dir="auto"><?php echo esc_html( $card['code'] ); ?></span><?php endif; ?>
		<?php if ( '' !== $card['category_label'] ) : ?><p class="prj-cat"><?php echo esc_html( $card['category_label'] ); ?></p><?php endif; ?>
		<h3 id="project-card-title-<?php echo (int) $card['id']; ?>"><?php echo esc_html( $card['title'] ); ?></h3>
		<?php if ( $card['meta'] ) : ?><dl class="prj-meta-mini"><?php foreach ( $card['meta'] as $row ) : ?><div><dt><?php echo esc_html( $row['label'] ); ?></dt><dd><bdi><?php echo esc_html( $row['value'] ); ?></bdi></dd></div><?php endforeach; ?></dl><?php endif; ?>
	</div>
	<a class="prj-link-bar" href="<?php echo esc_url( $card['url'] ); ?>" aria-label="<?php echo esc_attr( $action . ' — ' . $card['title'] ); ?>"><span><?php echo esc_html( $action ); ?></span><span aria-hidden="true">←</span></a>
</article>
