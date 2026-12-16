<?php
/** Homepage application directory: distinct from service-page photo overlays. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$rows = is_array( $data['items'] ?? null ) ? $data['items'] : array();
$rows = array_filter( $rows, static function( $row ) { return is_array( $row ) && '' !== ahrom_sanat_component_text( $row['title'] ?? '' ); } );
if ( ! $rows ) { return; }
?>
<section id="industries" class="home-industries" aria-labelledby="home-industries-title">
	<div class="home-container">
		<div class="home-industries-head">
			<div><p class="as-kicker">صنایع هدف و حوزه‌های کاربرد</p><h2 id="home-industries-title"><?php echo esc_html( ahrom_sanat_component_text( $data['title'] ?? '' ) ); ?></h2></div>
			<p><?php echo esc_html( ahrom_sanat_component_text( $data['intro'] ?? '' ) ); ?></p>
		</div>
		<ul class="home-industry-grid" role="list">
			<?php foreach ( $rows as $row ) : ?>
				<li class="home-industry-panel">
					<?php if ( ! empty( $row['image'] ) ) : ?><div class="home-industry-photo"><?php echo wp_get_attachment_image( (int) $row['image'], 'medium_large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 600px) 112px, 160px' ) ); ?></div><?php endif; ?>
					<div class="home-industry-copy"><h3><?php echo esc_html( ahrom_sanat_component_text( $row['title'] ?? '' ) ); ?></h3><p><?php echo esc_html( ahrom_sanat_component_text( $row['description'] ?? '' ) ); ?></p><span><?php echo esc_html( ahrom_sanat_component_text( $row['processes'] ?? '' ) ); ?></span></div>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="home-industry-note">ساخت بر اساس نقشه یا نمونه؛ انتخاب فرآیند و امکان اجرای قطعه پس از بررسی مشخصات سفارش.</p>
	</div>
</section>
