<?php
/**
 * Event "Photos and videos" (Christmas, 2026-12-10): the treat media section (authentic photos and
 * click-to-play clips, factual captions) reused with the event prefix. See treat/section-media.php.
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

get_template_part( 'template-parts/treat/section-media', null, array_merge( $args, array( 'prefix' => 'cic-event' ) ) );
