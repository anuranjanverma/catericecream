<?php
/**
 * Our Treats content optimization (SEO sheet "CaterIceCream.com-Treats Content Optimization.docx",
 * 2026-12-24): page intro, "Not sure" text, the four treat descriptions (product long description)
 * and the new FAQ section on the Our Treats page.
 *
 * Compare-and-set: a field is replaced only while it still holds the previous seed value (or is
 * empty); anything edited in wp-admin is reported "kept" and never overwritten. Safe to re-run.
 * Data: data/treats-20261224.json (new) and data/treats-20261224-old.json (previous seed values).
 * The page H1/eyebrow in the doc already match the live headings (headings-20261117.php).
 *
 * Usage: wp eval-file dev/tools/content/treats-20261224.php [dry-run]
 * Afterwards purge page caches.
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

$cic_dry = in_array( 'dry-run', (array) ( $args ?? array() ), true );
$cic_new = json_decode( (string) file_get_contents( __DIR__ . '/data/treats-20261224.json' ), true );
$cic_old = json_decode( (string) file_get_contents( __DIR__ . '/data/treats-20261224-old.json' ), true );
if ( ! is_array( $cic_new ) || ! is_array( $cic_old ) ) {
	WP_CLI::error( 'Data files unreadable. Nothing changed.' );
}
WP_CLI::log( $cic_dry ? 'DRY RUN: nothing will be changed.' : 'Applying changes.' );

$cic_norm = static fn( $v ) => trim( str_replace( "\r\n", "\n", wp_strip_all_tags( (string) $v ) ) );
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

// 1. Our Treats page fields.
$cic_shop = (int) get_option( 'woocommerce_shop_page_id' );
if ( ! $cic_shop ) {
	WP_CLI::error( 'Shop page not found. Nothing changed.' );
}
foreach ( $cic_new['page'] as $cic_field => $cic_value ) {
	$cic_now  = $cic_norm( get_post_meta( $cic_shop, $cic_field, true ) );
	$cic_olds = array( '' );
	if ( isset( $cic_old['page'][ $cic_field ] ) ) {
		$cic_olds[] = $cic_old['page'][ $cic_field ];
	}
	if ( $cic_step( "page #$cic_shop $cic_field", $cic_now, $cic_olds, $cic_value ) ) {
		update_post_meta( $cic_shop, $cic_field, $cic_value );
		update_post_meta( $cic_shop, '_' . $cic_field, 'field_' . $cic_field );
	}
}

// 2. Treat descriptions (found by cic_key, never by slug).
foreach ( $cic_new['treats'] as $cic_key => $cic_value ) {
	$cic_ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'cic_key', 'meta_value' => $cic_key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( ! $cic_ids ) {
		WP_CLI::log( sprintf( '%-9s treat %s not found', 'skipped', $cic_key ) );
		continue;
	}
	$cic_id  = (int) $cic_ids[0];
	$cic_now = $cic_norm( get_post_field( 'post_content', $cic_id ) );
	if ( $cic_step( "treat #$cic_id $cic_key description", $cic_now, array( '', $cic_old['treats'][ $cic_key ] ), $cic_value ) ) {
		wp_update_post( wp_slash( array( 'ID' => $cic_id, 'post_content' => $cic_value ) ) );
	}
}
WP_CLI::success( $cic_dry ? 'Dry run finished.' : 'Finished. Purge page caches.' );
