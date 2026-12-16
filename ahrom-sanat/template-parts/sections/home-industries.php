<?php
/** Homepage application directory: distinct from service-page photo overlays. */
defined( 'ABSPATH' ) || exit;
$data = is_array( $args['data'] ?? null ) ? $args['data'] : array();
$rows = is_array( $data['items'] ?? null ) ? $data['items'] : array();
$rows = array_filter( $rows, static function( $row ) { return is_array( $row ) && '' !== ahrom_sanat_component_text( $row['title'] ?? '' ); } );
if ( ! $rows ) { return; }
$icons = array(
	'<circle cx="12" cy="12" r="4"/><path d="M9 3h6l1 3 3 1 2 5-2 5-3 1-1 3H9l-1-3-3-1-2-5 2-5 3-1z"/>',
	'<path d="M3 16h12v4H3zM6 16V9h5l3 7M11 9l5-6 4 2-2 7 3 3-4 2-2-4 3-8M6 12h5"/>',
	'<path d="M4 20c1-8 7-13 16-16 0 11-5 16-12 14M4 20 16 8M9 14v-4M13 11h4"/>',
	'<path d="M6 13V4h12v9M4 13h16v4H4zM6 17v4M18 17v4M9 7h6M9 10h6"/>',
	'<path d="M3 21V10l6 4V9l6 4V6h4v15zM16 6V3h2v3M6 17h1M10 17h1M16 17h1"/>',
);
$services = array();
foreach ( array( 'laser-cutting' => 'برش و فرم‌دهی', 'heavy-machining' => 'ماشین‌کاری قطعات' ) as $slug => $label ) {
	$service = get_page_by_path( $slug, OBJECT, 'service' );
	if ( $service && ahrom_sanat_is_service_ready( $service->ID ) ) { $services[$slug] = array( 'url' => get_permalink( $service ), 'label' => $label ); }
}
?>
<section id="industries" class="home-industries" aria-labelledby="home-industries-title">
	<div class="home-container">
		<div class="home-industries-head">
			<div><p class="as-kicker">صنایع هدف و حوزه‌های کاربرد</p><h2 id="home-industries-title"><?php echo esc_html( ahrom_sanat_component_text( $data['title'] ?? '' ) ); ?></h2></div>
			<p><?php echo esc_html( ahrom_sanat_component_text( $data['intro'] ?? '' ) ); ?></p>
		</div>
		<ul class="home-industry-grid" role="list">
			<?php foreach ( array_values( $rows ) as $index => $row ) : ?>
				<li class="home-industry-panel">
					<?php if ( ! empty( $row['image'] ) ) : ?><div class="home-industry-photo"><?php echo wp_get_attachment_image( (int) $row['image'], 'full', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 600px) calc(100vw - 40px), (max-width: 1024px) 46vw, 600px' ) ); ?></div><?php endif; ?>
					<div class="home-industry-copy">
						<span class="home-industry-emblem" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?php echo $icons[$index % count( $icons )]; // Static theme-owned SVG paths. ?></svg></span>
						<h3><?php echo esc_html( ahrom_sanat_component_text( $row['title'] ?? '' ) ); ?></h3>
						<p><?php echo esc_html( ahrom_sanat_component_text( $row['description'] ?? '' ) ); ?></p>
						<?php $processes = array_filter( array_map( 'trim', explode( '•', ahrom_sanat_component_text( $row['processes'] ?? '' ) ) ) ); ?>
						<?php if ( $processes ) : ?><ul class="home-industry-tags" role="list"><?php foreach ( $processes as $process ) : ?><li><?php echo esc_html( $process ); ?></li><?php endforeach; ?></ul><?php endif; ?>
						<?php $process_text = implode( ' ', $processes ); ?>
						<div class="home-industry-links">
						<?php foreach ( $services as $slug => $service ) : ?>
							<?php if ( 'laser-cutting' === $slug && false === strpos( $process_text, 'برش' ) && false === strpos( $process_text, 'فرم‌دهی' ) ) { continue; } ?>
							<?php if ( 'heavy-machining' === $slug && false === strpos( $process_text, 'تراش' ) && false === strpos( $process_text, 'ماشین‌کاری' ) && false === strpos( $process_text, 'فرز' ) ) { continue; } ?>
							<a href="<?php echo esc_url( $service['url'] ); ?>" aria-label="<?php echo esc_attr( $service['label'] . ' — ' . $row['title'] ); ?>"><?php echo esc_html( $service['label'] ); ?><svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M14 6 6 14m0-7v7h7" stroke="currentColor" stroke-width="1.5"/></svg></a>
						<?php endforeach; ?>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="home-industry-note">ساخت بر اساس نقشه یا نمونه؛ انتخاب فرآیند و امکان اجرای قطعه پس از بررسی مشخصات سفارش.</p>
	</div>
</section>
