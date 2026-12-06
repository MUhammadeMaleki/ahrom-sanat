<?php
/** Document opening and shared header entry point. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php get_template_part( 'template-parts/global/site-header' ); ?>
<?php if ( function_exists( 'ahrom_sanat_print_navigation' ) ) { ahrom_sanat_print_navigation(); } ?>
