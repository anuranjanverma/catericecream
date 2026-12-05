<?php
/**
 * Blog listing (the "Posts page" from Settings → Reading).
 * Other archives keep their own templates (archive-cic_event.php, woocommerce.php).
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/blog/listing' );
get_footer();
