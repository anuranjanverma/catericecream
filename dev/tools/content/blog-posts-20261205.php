<?php
/**
 * Blog batch of 2026-12-05 (posts 05–14), CLI front end of CIC\Content\BlogBatch (the browser
 * importer API/import-blog-posts.php runs the same code on hosts without WP-CLI).
 * Build the data first: wp eval-file dev/tools/content/blog-batch-build-20261205.php
 *
 * Modes (one at a time):
 *   (none)      add missing posts as Drafts with their featured images (add-only)
 *   publish     publish this batch's Drafts in order, each verified before the next
 *   unpublish   ROLLBACK: return this batch's published posts to Draft (nothing is deleted)
 *   dry-run     with any mode: report only
 * Options: report=/path/report.json
 *
 * Usage: wp eval-file dev/tools/content/blog-posts-20261205.php [publish|unpublish] [dry-run] [report=…]
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

use CIC\Content\BlogBatch;

$cic_args   = (array) ( $args ?? array() );
$cic_dry    = in_array( 'dry-run', $cic_args, true );
$cic_mode   = in_array( 'publish', $cic_args, true ) ? 'publish' : ( in_array( 'unpublish', $cic_args, true ) ? 'unpublish' : 'add' );
$cic_report = '';
foreach ( $cic_args as $cic_arg ) {
	if ( 0 === strpos( $cic_arg, 'report=' ) ) {
		$cic_report = substr( $cic_arg, 7 );
	}
}
if ( ! class_exists( BlogBatch::class ) || null === BlogBatch::data() ) {
	WP_CLI::error( 'BlogBatch data missing: run dev/tools/content/blog-batch-build-20261205.php first.' );
}
WP_CLI::log( ( $cic_dry ? 'DRY RUN. ' : '' ) . 'Mode: ' . $cic_mode );
$cic_rows = 'add' === $cic_mode ? BlogBatch::add( $cic_dry ) : BlogBatch::set_status( 'publish' === $cic_mode ? 'publish' : 'draft', $cic_dry );
foreach ( $cic_rows as $cic_r ) {
	WP_CLI::log( sprintf( '%-14s %s%s%s', $cic_r['result'], isset( $cic_r['post'] ) ? '#' . $cic_r['post'] . ' ' : '', $cic_r['slug'], isset( $cic_r['url'] ) && 'publish' === $cic_mode ? ' ' . $cic_r['url'] : ( isset( $cic_r['media'] ) ? ' (featured #' . $cic_r['media'] . ')' : '' ) ) );
}
if ( ! $cic_dry && 'add' !== $cic_mode ) {
	BlogBatch::purge_page_cache();
}
if ( '' !== $cic_report ) {
	file_put_contents( $cic_report, wp_json_encode( array( 'run' => gmdate( 'c' ), 'site' => home_url( '/' ), 'mode' => $cic_mode, 'dry_run' => $cic_dry, 'posts' => $cic_rows ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	WP_CLI::log( 'Report: ' . $cic_report );
}
$cic_errors = array_filter( $cic_rows, static fn( $r ) => 'error' === $r['result'] );
$cic_errors ? WP_CLI::error( count( $cic_errors ) . ' error(s).' ) : WP_CLI::success( $cic_dry ? 'Dry run finished.' : 'Finished.' );
