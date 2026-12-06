<?php
/** Reference journal card with native media and a single descriptive link. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$card = ahrom_sanat_journal_card_data( $args['post_id'] ?? 0 );
if ( ! $card ) { return; }
$heading = 3 === ( $args['heading_level'] ?? 2 ) ? 'h3' : 'h2';
$sizes = ! empty( $args['related'] ) ? '(max-width: 700px) calc(100vw - 42px), (max-width: 1024px) calc(100vw - 66px), 390px' : '(max-width: 700px) calc(100vw - 42px), (max-width: 1024px) calc((100vw - 92px) / 2), (max-width: 1280px) 40vw, 500px';
$image = $card['image_id'] ? wp_get_attachment_image( $card['image_id'], 'ahrom-card', false, array( 'class' => 'tpc-image', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => $sizes ) ) : '';
?>
<article class="tech-post-card<?php echo $image ? ' has-media' : ' is-text-only'; ?>" aria-labelledby="article-card-title-<?php echo (int) $card['id']; ?>">
	<?php if ( '' !== $card['category'] || '' !== $card['code'] ) : ?>
		<div class="tpc-header-strip"><?php if ( '' !== $card['category'] ) : ?><span class="tpc-cat-chip"><?php echo esc_html( $card['category'] ); ?></span><?php endif; ?><?php if ( '' !== $card['code'] ) : ?><bdi class="tpc-doc-id"><?php echo esc_html( $card['code'] ); ?></bdi><?php endif; ?></div>
	<?php endif; ?>
	<?php if ( $image ) : ?><div class="tpc-media-wrap"><?php echo $image; // Native WordPress image HTML. ?><div class="tpc-media-meta"><time class="tpc-date-badge" datetime="<?php echo esc_attr( $card['datetime'] ); ?>"><?php echo esc_html( $card['date'] ); ?></time><?php if ( '' !== $card['reading_time'] ) : ?><span class="tpc-read-badge"><?php echo esc_html( $card['reading_time'] ); ?></span><?php endif; ?></div></div><?php endif; ?>
	<div class="tpc-body">
		<?php if ( ! $image ) : ?><div class="tpc-text-meta"><time datetime="<?php echo esc_attr( $card['datetime'] ); ?>"><?php echo esc_html( $card['date'] ); ?></time><?php if ( '' !== $card['reading_time'] ) : ?><span><?php echo esc_html( $card['reading_time'] ); ?></span><?php endif; ?></div><?php endif; ?>
		<<?php echo $heading; ?> id="article-card-title-<?php echo (int) $card['id']; ?>"><?php echo esc_html( $card['title'] ); ?></<?php echo $heading; ?>>
		<?php if ( '' !== $card['summary'] ) : ?><p><?php echo esc_html( $card['summary'] ); ?></p><?php endif; ?>
	</div>
	<a class="tpc-footer" href="<?php echo esc_url( $card['url'] ); ?>" aria-labelledby="article-card-action-<?php echo (int) $card['id']; ?> article-card-title-<?php echo (int) $card['id']; ?>"><span id="article-card-action-<?php echo (int) $card['id']; ?>">ادامه مطلب و بررسی فنی</span><span class="tpc-arrow" aria-hidden="true">←</span></a>
</article>
