<?php
/** Section title: title, kicker, highlight (appended), description, level=h2..h4, id. */
defined( 'ABSPATH' ) || exit;
$title = ahrom_sanat_component_text( $args['title'] ?? '' );
if ( '' === $title ) { return; }
$tag = in_array( $args['level'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['level'] : 'h2';
$kicker = ahrom_sanat_component_text( $args['kicker'] ?? '' );
$highlight = ahrom_sanat_component_text( $args['highlight'] ?? '' );
$description = ahrom_sanat_component_text( $args['description'] ?? '' );
$id = ahrom_sanat_component_text( $args['id'] ?? '' );
?>
<div class="as-section-heading">
	<?php if ( $kicker ) : ?><p class="as-kicker"><?php echo esc_html( $kicker ); ?></p><?php endif; ?>
	<<?php echo $tag; ?> class="as-section-title"<?php if ( $id ) : ?> id="<?php echo esc_attr( $id ); ?>"<?php endif; ?>><?php echo esc_html( $title ); ?><?php if ( $highlight ) : ?> <span><?php echo esc_html( $highlight ); ?></span><?php endif; ?></<?php echo $tag; ?>>
	<?php if ( $description ) : ?><p class="as-section-description"><?php echo esc_html( $description ); ?></p><?php endif; ?>
</div>
