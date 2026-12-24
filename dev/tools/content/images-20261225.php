<?php
/**
 * Images audit fixes (SEO sheet "CaterIceCream.com-Images Audit.docx", 2026-12-25): twelve new
 * photos of people replace images that repeated on a page or sat in the wrong context.
 * Photos are temporary AI recreations (docs/content/PHOTO_INVENTORY.md); never present them as
 * real events. Files: core plugin data/images-20261225/<asset key>.webp (imported by asset key,
 * idempotent via _cic_asset_id; local IDs never travel).
 *
 * Compare-and-set: a slot is switched only while it still holds the image it held before
 * (by asset key); a slot changed in wp-admin is reported "kept". Safe to re-run.
 *
 * Usage: wp eval-file dev/tools/content/images-20261225.php [dry-run]   (purge page caches after)
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

use CIC\Content\Pairings;

$cic_dry = in_array( 'dry-run', (array) ( $args ?? array() ), true );
$cic_dir = WP_PLUGIN_DIR . '/cater-ice-cream-core/data/images-20261225/';
WP_CLI::log( $cic_dry ? 'DRY RUN: nothing will be changed.' : 'Applying changes.' );

$cic_images = array(
	'wedding-card-reception'    => 'A bride and groom laugh as a server hands them cups of ice cream from a flower-covered cart at an evening reception.',
	'corporate-card-rooftop'    => 'Five coworkers hold small cups of ice cream and chat on a sunny rooftop terrace, with a dessert cart behind them.',
	'dots-graduate-friends'     => 'A graduate in a navy cap and gown laughs with two friends, each holding a small cup of pastel ice cream beads.',
	'dots-retro-friends'        => 'Two friends laugh at a pink retro dessert table, one holding a cup of pastel ice cream beads, the other tasting them.',
	'dots-prom-friends'         => 'Four friends in prom outfits laugh together at an evening party, holding small cups of pastel ice cream beads.',
	'yogurt-modern-friends'     => 'Three friends laugh while holding white cups of pink and white frozen yogurt topped with berries and granola.',
	'birthday-first-cake'       => 'A toddler in a party hat laughs in a high chair as his mother feeds him a spoonful of ice cream at a birthday party.',
	'birthday-milestone-family' => 'A three-generation family laughs around a picnic table as a man blows out a candle in a bowl of ice cream.',
	'graduation-cart-cheer'     => 'A graduate in a cap, gown and gold stole accepts a cup of ice cream from a server while family cheers.',
	'classic-couple-portrait'   => 'A young couple laugh at each other among pink and white flowers, each holding a waffle cone of ice cream.',
	'classic-family-portrait'   => 'A grandmother and her granddaughter laugh together at a garden table, sharing cups of ice cream.',
	'anniversary-patio-toast'   => 'A couple laughs over a dessert on a candlelit patio table while family members toast and clap beside them.',
);

$cic_find = static function ( string $key ): int {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_cic_asset_id', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return $ids ? (int) $ids[0] : 0;
};
$cic_key_of = static fn( int $id ): string => $id ? (string) get_post_meta( $id, '_cic_asset_id', true ) : '';

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$cic_ids = array();
foreach ( $cic_images as $cic_key => $cic_alt ) {
	$cic_id = $cic_find( $cic_key );
	if ( $cic_id ) {
		$cic_cur = (string) get_post_meta( $cic_id, '_wp_attachment_image_alt', true );
		if ( $cic_cur !== $cic_alt && ! $cic_dry ) {
			update_post_meta( $cic_id, '_wp_attachment_image_alt', $cic_alt );
			WP_CLI::log( sprintf( '%-9s alt text %s', 'set', $cic_key ) );
		}
		WP_CLI::log( sprintf( '%-9s image %s (#%d)', 'done', $cic_key, $cic_id ) );
	} elseif ( $cic_dry ) {
		WP_CLI::log( sprintf( '%-9s image %s', 'would add', $cic_key ) );
	} else {
		$cic_tmp = wp_tempnam( $cic_key . '.webp' );
		copy( $cic_dir . $cic_key . '.webp', $cic_tmp );
		$cic_id = media_handle_sideload( array( 'name' => $cic_key . '.webp', 'tmp_name' => $cic_tmp ), 0, null, array( 'post_title' => $cic_key ) );
		if ( is_wp_error( $cic_id ) ) {
			WP_CLI::error( $cic_key . ': ' . $cic_id->get_error_message() );
		}
		update_post_meta( $cic_id, '_cic_asset_id', $cic_key );
		update_post_meta( $cic_id, '_wp_attachment_image_alt', $cic_alt );
		WP_CLI::log( sprintf( '%-9s image %s (#%d)', 'added', $cic_key, $cic_id ) );
	}
	$cic_ids[ $cic_key ] = (int) $cic_id;
}

$cic_by_key = static function ( string $type, string $key ): int {
	$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'cic_key', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return $ids ? (int) $ids[0] : 0;
};

// Slots: [ label, post type, cic_key, kind (thumb|meta), field, old asset key, new asset key ].
$cic_slots = array(
	array( 'wedding card (featured)', 'cic_event', 'wedding', 'thumb', '', 'wedding-couple', 'wedding-card-reception' ),
	array( 'corporate card (featured)', 'cic_event', 'corporate', 'thumb', '', 'corporate-friends', 'corporate-card-rooftop' ),
	array( 'dots theme 2', 'product', 'dippin-dots', 'meta', 'cic_theme_2_image', 'dots-theme-retro', 'dots-retro-friends' ),
	array( 'yogurt theme 2', 'product', 'frozen-yogurt', 'meta', 'cic_theme_2_image', 'yogurt-theme-modern', 'yogurt-modern-friends' ),
	array( 'birthday story 1', 'cic_event', 'birthday', 'meta', 'cic_story_1_image', 'birthday-child', 'birthday-first-cake' ),
	array( 'birthday story 2', 'cic_event', 'birthday', 'meta', 'cic_story_2_image', 'birthday-milestone-friends', 'birthday-milestone-family' ),
	array( 'graduation inset', 'cic_event', 'graduation', 'meta', 'cic_hero_image_2', 'service-garden', 'graduation-cart-cheer' ),
	array( 'classic hero left', 'product', 'classic-ice-cream', 'meta', 'cic_hero_image_2', 'classic-family', 'classic-family-portrait' ),
	array( 'classic hero right', 'product', 'classic-ice-cream', 'meta', 'cic_hero_image_3', 'classic-couple', 'classic-couple-portrait' ),
	array( 'anniversary feature', 'cic_event', 'anniversary', 'meta', 'cic_ev_feature_image', 'anniversary-garden-party', 'anniversary-patio-toast' ),
);
foreach ( $cic_slots as list( $cic_label, $cic_type, $cic_rec, $cic_kind, $cic_field, $cic_old, $cic_new ) ) {
	$cic_post = $cic_by_key( $cic_type, $cic_rec );
	if ( ! $cic_post ) {
		WP_CLI::log( sprintf( '%-9s %s: record %s not found', 'skipped', $cic_label, $cic_rec ) );
		continue;
	}
	$cic_now = 'thumb' === $cic_kind ? (int) get_post_thumbnail_id( $cic_post ) : (int) get_post_meta( $cic_post, $cic_field, true );
	$cic_nid = $cic_ids[ $cic_new ] ?? 0;
	if ( $cic_nid && $cic_now === $cic_nid ) {
		WP_CLI::log( sprintf( '%-9s %s', 'done', $cic_label ) );
	} elseif ( $cic_key_of( $cic_now ) !== $cic_old ) {
		WP_CLI::log( sprintf( '%-9s %s (admin choice, now "%s")', 'kept', $cic_label, $cic_key_of( $cic_now ) ) );
	} elseif ( $cic_dry || ! $cic_nid ) {
		WP_CLI::log( sprintf( '%-9s %s: %s -> %s', 'would set', $cic_label, $cic_old, $cic_new ) );
	} else {
		'thumb' === $cic_kind ? set_post_thumbnail( $cic_post, $cic_nid ) : update_post_meta( $cic_post, $cic_field, $cic_nid );
		WP_CLI::log( sprintf( '%-9s %s: %s -> %s', 'set', $cic_label, $cic_old, $cic_new ) );
	}
}

// Dippin' Dots pairings (Graduation, Prom): written only through Pairings.
$cic_dots = $cic_by_key( 'product', 'dippin-dots' );
$cic_pair = array( 'graduation' => array( 'treat-dots-cup', 'dots-graduate-friends' ), 'prom' => array( 'dots-theme-retro', 'dots-prom-friends' ) );
if ( $cic_dots ) {
	$cic_rows = Pairings::for_product( $cic_dots );
	$cic_chg  = false;
	foreach ( $cic_rows as &$cic_row ) {
		foreach ( $cic_pair as $cic_ev => list( $cic_old, $cic_new ) ) {
			if ( (int) $cic_row['event_id'] !== $cic_by_key( 'cic_event', $cic_ev ) ) {
				continue;
			}
			$cic_nid = $cic_ids[ $cic_new ] ?? 0;
			if ( $cic_nid && (int) $cic_row['image_id'] === $cic_nid ) {
				WP_CLI::log( sprintf( '%-9s dots pairing %s', 'done', $cic_ev ) );
			} elseif ( $cic_key_of( (int) $cic_row['image_id'] ) !== $cic_old ) {
				WP_CLI::log( sprintf( '%-9s dots pairing %s (admin choice)', 'kept', $cic_ev ) );
			} elseif ( $cic_dry || ! $cic_nid ) {
				WP_CLI::log( sprintf( '%-9s dots pairing %s: %s -> %s', 'would set', $cic_ev, $cic_old, $cic_new ) );
			} else {
				$cic_row['image_id'] = $cic_nid;
				$cic_chg             = true;
				WP_CLI::log( sprintf( '%-9s dots pairing %s: %s -> %s', 'set', $cic_ev, $cic_old, $cic_new ) );
			}
		}
	}
	unset( $cic_row );
	if ( $cic_chg ) {
		$cic_err = Pairings::replace_for_product( $cic_dots, $cic_rows );
		$cic_err && WP_CLI::warning( implode( ' | ', $cic_err ) );
	}
}
WP_CLI::success( $cic_dry ? 'Dry run finished.' : 'Finished. Purge page caches.' );
