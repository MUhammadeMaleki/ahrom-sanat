<?php
/** Preserve generic search while supporting post-only journal searches. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( ahrom_sanat_is_journal_query( $GLOBALS['wp_query'] ) ? 'template-parts/journal/archive' : 'template-parts/global/content-loop' );
get_footer();
