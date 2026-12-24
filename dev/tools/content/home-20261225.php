<?php
/**
 * Home page content optimization (SEO sheet "CaterIceCream.com-Home Page Content Optimization.docx",
 * 2026-12-25). Section H2s become keyword headings; the former taglines move to eyebrows (small
 * line above, same pattern as headings-20261117.php); new section paragraphs; six event-card
 * descriptions (event excerpts); five new FAQs after the draft Kosher question (slots 5-9).
 * Layout, sections and typography are unchanged.
 *
 * Compare-and-set: a field is replaced only while it still holds the previous seed value (or is
 * empty); admin edits are reported "kept". Safe to re-run. Data: data/home-20261225.json.
 *
 * Usage: wp eval-file dev/tools/content/home-20261225.php [dry-run]   (purge page caches after)
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

$cic_dry = in_array( 'dry-run', (array) ( $args ?? array() ), true );
$cic_d   = json_decode( (string) file_get_contents( __DIR__ . '/data/home-20261225.json' ), true );
if ( ! is_array( $cic_d ) ) {
	WP_CLI::error( 'Data file unreadable. Nothing changed.' );
}
$cic_front = (int) get_option( 'page_on_front' );
if ( ! $cic_front ) {
	WP_CLI::error( 'No static front page. Nothing changed.' );
}
WP_CLI::log( $cic_dry ? 'DRY RUN: nothing will be changed.' : 'Applying changes.' );

$cic_norm = static fn( $v ) => trim( str_replace( "\r\n", "\n", (string) $v ) );
$cic_step = static function ( string $target, string $now, array $olds, string $new ) use ( $cic_dry ): bool {
	if ( $now === $new ) {
		WP_CLI::log( sprintf( '%-9s %s', 'done', $target ) );
		return false;
	}
	if ( ! in_array( $now, $olds, true ) ) {
		WP_CLI::log( sprintf( '%-9s %s (admin value kept)', 'kept', $target ) );
		return false;
	}
	WP_CLI::log( sprintf( '%-9s %s', $cic_dry ? 'would set' : 'set', $target ) );
	return ! $cic_dry;
};

foreach ( $cic_d['new']['page'] as $cic_field => $cic_value ) {
	$cic_olds = array( '' );
	if ( isset( $cic_d['old']['page'][ $cic_field ] ) ) {
		$cic_olds[] = $cic_d['old']['page'][ $cic_field ];
	}
	if ( $cic_step( "home #$cic_front $cic_field", $cic_norm( get_post_meta( $cic_front, $cic_field, true ) ), $cic_olds, $cic_value ) ) {
		update_post_meta( $cic_front, $cic_field, $cic_value );
		update_post_meta( $cic_front, '_' . $cic_field, 'field_' . $cic_field );
	}
}
foreach ( $cic_d['new']['events'] as $cic_key => $cic_value ) {
	$cic_ids = get_posts( array( 'post_type' => 'cic_event', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'cic_key', 'meta_value' => $cic_key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( ! $cic_ids ) {
		WP_CLI::log( sprintf( '%-9s event %s not found', 'skipped', $cic_key ) );
		continue;
	}
	$cic_id = (int) $cic_ids[0];
	if ( $cic_step( "event #$cic_id $cic_key card text", $cic_norm( get_post_field( 'post_excerpt', $cic_id ) ), array( '', $cic_d['old']['events'][ $cic_key ] ), $cic_value ) ) {
		wp_update_post( wp_slash( array( 'ID' => $cic_id, 'post_excerpt' => $cic_value ) ) );
	}
}
WP_CLI::success( $cic_dry ? 'Dry run finished.' : 'Finished. Purge page caches.' );
