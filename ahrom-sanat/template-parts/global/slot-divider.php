<?php
/** Decorative CAD separator; optional plain-text code. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$code = ahrom_sanat_component_text( $args['code'] ?? '' );
?>
<div class="as-slot-divider" aria-hidden="true"><span class="as-slot-divider__slots"><i></i><i></i><i></i></span><span class="as-slot-divider__rule"></span><?php if ( $code ) : ?><span class="as-slot-divider__code" dir="ltr"><?php echo esc_html( $code ); ?></span><?php endif; ?></div>
