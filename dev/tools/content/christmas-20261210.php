<?php
/**
 * Christmas event page (2026-12-10), CLI front end of CIC\Content\ChristmasBatch (the browser
 * importer API/import-christmas.php runs the same code on hosts without WP-CLI).
 * Build the media package first: php dev/tools/content/christmas-build-20261210.php …
 *
 * Modes (one at a time):
 *   (none)      create the event (seeder), import its photos/clips, fill empty fields, add the menu link
 *   unpublish   ROLLBACK: set the Christmas event to Draft (nothing is deleted)
 *   publish     set it back to Published
 *   dry-run     with any mode: report only
 *
 * Usage: wp eval-file dev/tools/content/christmas-20261210.php [publish|unpublish] [dry-run]
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

use CIC\Content\BlogBatch;
use CIC\Content\ChristmasBatch;

$cic_args = (array) ( $args ?? array() );
$cic_dry  = in_array( 'dry-run', $cic_args, true );
$cic_mode = in_array( 'publish', $cic_args, true ) ? 'publish' : ( in_array( 'unpublish', $cic_args, true ) ? 'unpublish' : 'install' );
if ( ! class_exists( ChristmasBatch::class ) || null === ChristmasBatch::data() ) {
	WP_CLI::error( 'Christmas package missing: core plugin data/christmas-20261210/.' );
}
WP_CLI::log( ( $cic_dry ? 'DRY RUN. ' : '' ) . 'Mode: ' . $cic_mode );
$cic_rows = 'install' === $cic_mode ? ChristmasBatch::install( $cic_dry ) : array( ChristmasBatch::set_status( 'publish' === $cic_mode ? 'publish' : 'draft', $cic_dry ) );
foreach ( $cic_rows as $cic_r ) {
	WP_CLI::log( sprintf( '%-13s %-28s %s', $cic_r['result'], $cic_r['step'], $cic_r['note'] ?? '' ) );
}
if ( ! $cic_dry ) {
	BlogBatch::purge_page_cache();
}
$cic_errors = array_filter( $cic_rows, static fn( $r ) => 'error' === $r['result'] );
$cic_errors ? WP_CLI::error( count( $cic_errors ) . ' error(s).' ) : WP_CLI::success( $cic_dry ? 'Dry run finished.' : 'Finished.' );
