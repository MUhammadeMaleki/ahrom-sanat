<?php
/** Single content routing. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( is_singular( 'post' ) ? 'template-parts/article/single' : 'template-parts/global/content-loop' );
get_footer();
