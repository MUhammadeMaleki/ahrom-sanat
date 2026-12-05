<?php
/** Shared industrial header. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
?>
<a class="skip-link" href="#main-content"><?php esc_html_e( 'رفتن به محتوا', 'ahrom-sanat' ); ?></a>
<header class="site-header" data-site-header>
	<div class="header-inner">
		<a class="header-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<svg class="brand-insert-svg" viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false">
				<path d="M9 3 L32 8 L27 33 L4 28 Z" stroke="currentColor" stroke-width="2.4" fill="currentColor" fill-opacity="0.12"/>
				<circle cx="18" cy="18" r="5" stroke="currentColor" stroke-width="2.2"/>
			</svg>
			<span><?php echo esc_html( ahrom_sanat_get_setting( 'site_name' ) ); ?></span>
		</a>
		<button class="header-menu-toggle" type="button" aria-label="<?php esc_attr_e( 'منوی اصلی', 'ahrom-sanat' ); ?>" aria-controls="header-navigation" aria-expanded="false" hidden>
			<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
			<span><?php esc_html_e( 'منو', 'ahrom-sanat' ); ?></span>
		</button>
		<nav class="header-navigation" id="header-navigation" aria-label="<?php esc_attr_e( 'منوی اصلی', 'ahrom-sanat' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_id' => 'header-menu', 'menu_class' => 'header-links', 'depth' => 2, 'fallback_cb' => 'ahrom_sanat_header_fallback', 'walker' => new Ahrom_Sanat_Header_Walker() ) ); ?>
		</nav>
		<?php get_template_part( 'template-parts/global/button', null, array( 'label' => __( 'تماس با ما', 'ahrom-sanat' ), 'url' => ahrom_sanat_contact_url(), 'size' => 'compact', 'class' => 'header-cta', 'arrow' => true ) ); ?>
	</div>
</header>
