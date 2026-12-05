<?php
/**
 * Blog listing (category, tag, author and date archives of posts).
 * Other archives keep their own templates (archive-cic_event.php, woocommerce.php).
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

if ( ! cic_theme_is_blog() ) {
	require get_template_directory() . '/index.php';
	return;
}

get_header();
get_template_part( 'template-parts/blog/listing' );
get_footer();
