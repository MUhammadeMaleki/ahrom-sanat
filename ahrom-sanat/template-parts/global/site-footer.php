<?php
/** Shared three-column footer. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$phone = ahrom_sanat_get_setting( 'site_phone' );
$mobile = ahrom_sanat_get_setting( 'site_mobile' );
$footer_mobile = ahrom_sanat_get_setting( 'site_footer_mobile' );
$email = ahrom_sanat_get_setting( 'site_email' );
$address = ahrom_sanat_get_setting( 'site_address' );
$hours = ahrom_sanat_get_setting( 'site_hours' );
?>
<footer class="site-footer">
	<div class="footer-inner">
		<div class="footer-grid">
			<section aria-labelledby="footer-brand-title">
				<h2 class="footer-title" id="footer-brand-title"><?php echo esc_html( ahrom_sanat_get_setting( 'site_name' ) ); ?></h2>
				<p class="footer-intro"><?php echo esc_html( ahrom_sanat_get_setting( 'site_footer_intro' ) ); ?></p>
			</section>
			<nav aria-labelledby="footer-links-title">
				<h2 class="footer-title" id="footer-links-title"><?php esc_html_e( 'دسترسی سریع', 'ahrom-sanat' ); ?></h2>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'footer-list', 'menu_id' => 'footer-menu', 'depth' => 1, 'fallback_cb' => 'ahrom_sanat_footer_fallback' ) ); ?>
			</nav>
			<section aria-labelledby="footer-contact-title">
				<h2 class="footer-title" id="footer-contact-title"><?php esc_html_e( 'واحد فنی و فروش', 'ahrom-sanat' ); ?></h2>
				<address class="footer-address"><ul class="footer-list">
					<?php if ( $phone ) : ?><li><?php esc_html_e( 'تلفن:', 'ahrom-sanat' ); ?> <a class="footer-value" dir="ltr" href="<?php echo esc_url( ahrom_sanat_phone_uri( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li><?php endif; ?>
					<?php if ( $mobile ) : ?><li><?php esc_html_e( 'موبایل:', 'ahrom-sanat' ); ?> <a class="footer-value" dir="ltr" href="<?php echo esc_url( ahrom_sanat_phone_uri( $mobile ) ); ?>"><?php echo esc_html( $mobile ); ?></a></li><?php endif; ?>
					<?php if ( $footer_mobile ) : ?><li><?php esc_html_e( 'موبایل:', 'ahrom-sanat' ); ?> <a class="footer-value" dir="ltr" href="<?php echo esc_url( ahrom_sanat_phone_uri( $footer_mobile ) ); ?>"><?php echo esc_html( $footer_mobile ); ?></a></li><?php endif; ?>
					<?php if ( $email ) : ?><li><?php esc_html_e( 'ایمیل:', 'ahrom-sanat' ); ?> <a class="footer-value" dir="ltr" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a></li><?php endif; ?>
					<?php if ( $address ) : ?><li><span class="footer-address-label"><?php esc_html_e( 'نشانی دفتر مرکزی:', 'ahrom-sanat' ); ?></span> <?php echo esc_html( $address ); ?></li><?php endif; ?>
					<?php if ( $hours ) : ?><li class="footer-hours"><?php esc_html_e( 'ساعات پاسخگویی:', 'ahrom-sanat' ); ?> <?php echo esc_html( $hours ); ?></li><?php endif; ?>
				</ul></address>
			</section>
		</div>
		<div class="footer-bottom"><span>© <?php echo esc_html( ahrom_sanat_get_setting( 'site_copyright' ) ); ?></span><span class="footer-brand-name"><?php echo esc_html( ahrom_sanat_get_setting( 'site_name' ) ); ?></span></div>
	</div>
</footer>
