<?php
/**
 * CLI wrapper for CIC\Content\ContentUpdate (Treats + Home content and images audit, 2026-12-24/25).
 * The same update runs from wp-admin: Events → Content update (CIC\Content\ContentUpdatePage).
 *
 * Usage: wp eval-file dev/tools/content/update-20261225.php [dry-run] [only=treats|home|images|dots|new-year|valentines]
 * Compare-and-set (wp-admin edits are kept); safe to re-run. Purge page caches afterwards (done
 * automatically after a write).
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

use CIC\Content\ContentUpdate;

$cic_args  = (array) ( $args ?? array() );
$cic_dry   = in_array( 'dry-run', $cic_args, true );
$cic_parts = ContentUpdate::PARTS;
foreach ( $cic_args as $cic_arg ) {
	if ( 0 === strpos( $cic_arg, 'only=' ) && in_array( substr( $cic_arg, 5 ), ContentUpdate::PARTS, true ) ) {
		$cic_parts = array( substr( $cic_arg, 5 ) );
	}
}
WP_CLI::log( $cic_dry ? 'DRY RUN: nothing will be changed.' : 'Applying changes.' );
$cic_bad = 0;
foreach ( ContentUpdate::run( $cic_dry, $cic_parts ) as $cic_r ) {
	WP_CLI::log( sprintf( '%-9s %s %s', $cic_r['result'], $cic_r['step'], $cic_r['note'] ? '(' . $cic_r['note'] . ')' : '' ) );
	$cic_bad += 'error' === $cic_r['result'] ? 1 : 0;
}
$cic_bad ? WP_CLI::error( "$cic_bad error(s)." ) : WP_CLI::success( $cic_dry ? 'Dry run finished.' : 'Finished.' );
