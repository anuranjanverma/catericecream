<?php
/**
 * Content update 2026-12-24/25 (SEO sheets: Treats Content, Home Page Content, Images Audit):
 * Our Treats copy + FAQs, Home headings/paragraphs/FAQs/event card text, twelve replacement photos.
 *
 * Part "dots" (2026-12-28): the owner's Dippin' Dots content sheet (data/content-20261228/dots.json).
 *
 * Part "new-year" (2026-12-28): the New Year Party event, its menu link, and Christmas hidden from
 * the website (page, indexing and sitemap unchanged).
 *
 * Part "valentines" (2026-12-29): the Valentine's Day event, hidden from the website from the start
 * (page live, indexable and in the sitemap), and its menu link (appears once it is no longer hidden).
 *
 * One implementation for both entry points: the wp-admin page (ContentUpdatePage) and the CLI
 * wrapper dev/tools/content/update-20261225.php. Compare-and-set: a field or slot is changed only
 * while it still holds the previous default (or is empty); anything edited in wp-admin is reported
 * "kept" and never overwritten. Safe to re-run. Photos are temporary AI recreations
 * (docs/content/PHOTO_INVENTORY.md). Data: core plugin data/content-20261225/*.json and images.
 *
 * Every step returns array( 'result' => done|kept|would set|set|would add|added|skipped|error,
 * 'step' => label, 'note' => detail ).
 *
 * @package CIC
 */

namespace CIC\Content;

defined( 'ABSPATH' ) || exit;

final class ContentUpdate {

	public const PARTS = array( 'treats', 'home', 'images', 'dots', 'new-year', 'valentines' );

	/** @var array<int, array<string, string>> */
	private static array $rows = array();

	private static function dir(): string {
		return dirname( __DIR__, 2 ) . '/data/';
	}

	/** @return array<string, mixed>|null */
	private static function json( string $name, string $set = 'content-20261225' ): ?array {
		$raw  = is_readable( self::dir() . $set . '/' . $name ) ? file_get_contents( self::dir() . $set . '/' . $name ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = false === $raw ? null : json_decode( $raw, true );
		return is_array( $data ) ? $data : null;
	}

	public static function available(): bool {
		return null !== self::json( 'treats.json' ) && null !== self::json( 'home.json' ) && null !== self::json( 'dots.json', 'content-20261228' ) && is_dir( self::dir() . 'images-20261225' );
	}

	private static function note( string $result, string $step, string $note = '' ): void {
		self::$rows[] = array( 'result' => $result, 'step' => $step, 'note' => $note );
	}

	private static function norm( $v, bool $strip = false ): string {
		$v = str_replace( "\r\n", "\n", (string) $v );
		return trim( $strip ? wp_strip_all_tags( $v ) : $v );
	}

	/** Decide one compare-and-set step; true = write now. */
	private static function decide( string $step, string $now, array $olds, string $new, bool $dry ): bool {
		if ( $now === $new ) {
			self::note( 'done', $step );
			return false;
		}
		if ( ! in_array( $now, $olds, true ) ) {
			self::note( 'kept', $step, 'edited in wp-admin; not overwritten' );
			return false;
		}
		self::note( $dry ? 'would set' : 'set', $step );
		return ! $dry;
	}

	private static function by_key( string $type, string $key ): int {
		$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'cic_key', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * @param string[] $parts Subset of self::PARTS.
	 * @return array<int, array<string, string>>
	 */
	public static function run( bool $dry, array $parts = self::PARTS ): array {
		self::$rows = array();
		if ( ! self::available() ) {
			self::note( 'error', 'package', 'Data files missing (core plugin data/content-20261225/, data/content-20261228/ and data/images-20261225/). Deploy the current Cater Ice Cream Core plugin first.' );
			return self::$rows;
		}
		if ( in_array( 'treats', $parts, true ) ) {
			self::treats( $dry );
		}
		if ( in_array( 'home', $parts, true ) ) {
			self::home( $dry );
		}
		if ( in_array( 'images', $parts, true ) ) {
			self::images( $dry );
		}
		if ( in_array( 'dots', $parts, true ) ) {
			self::dots( $dry );
		}
		if ( in_array( 'new-year', $parts, true ) ) {
			self::new_year( $dry );
		}
		if ( in_array( 'valentines', $parts, true ) ) {
			self::valentines( $dry );
		}
		if ( ! $dry && self::wrote() ) {
			BlogBatch::purge_page_cache();
		}
		return self::$rows;
	}

	private static function wrote(): bool {
		foreach ( self::$rows as $r ) {
			if ( in_array( $r['result'], array( 'set', 'added' ), true ) ) {
				return true;
			}
		}
		return false;
	}

	private static function meta( int $post, string $label, string $field, array $olds, string $new, bool $dry, bool $strip = false ): void {
		if ( self::decide( "$label $field", self::norm( get_post_meta( $post, $field, true ), $strip ), $olds, $new, $dry ) ) {
			update_post_meta( $post, $field, $new );
			update_post_meta( $post, '_' . $field, 'field_' . $field );
		}
	}

	private static function treats( bool $dry ): void {
		$d    = self::json( 'treats.json' );
		$shop = (int) get_option( 'woocommerce_shop_page_id' );
		if ( ! $shop ) {
			self::note( 'error', 'Our Treats page', 'Shop page not found.' );
			return;
		}
		foreach ( $d['new']['page'] as $field => $value ) {
			$olds = array( '' );
			if ( isset( $d['old']['page'][ $field ] ) ) {
				$olds = array_merge( $olds, (array) $d['old']['page'][ $field ] );
			}
			self::meta( $shop, 'Our Treats', $field, $olds, $value, $dry, true );
		}
		foreach ( $d['new']['treats'] as $key => $value ) {
			$id = self::by_key( 'product', $key );
			if ( ! $id ) {
				self::note( 'skipped', "treat $key description", 'treat not found' );
				continue;
			}
			if ( 'dippin-dots' === $key && self::norm( get_post_field( 'post_content', $id ) ) === self::json( 'dots.json', 'content-20261228' )['new']['description'] ) {
				self::note( 'done', "treat $key description", 'replaced by the 2026-12-28 text' );
				continue;
			}
			if ( self::decide( "treat $key description", self::norm( get_post_field( 'post_content', $id ), true ), array( '', $d['old']['treats'][ $key ] ), $value, $dry ) ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $value ) ) );
			}
		}
	}

	/** Dippin' Dots page copy, new sections and FAQs (2026-12-28). */
	private static function dots( bool $dry ): void {
		$d  = self::json( 'dots.json', 'content-20261228' );
		$id = self::by_key( 'product', 'dippin-dots' );
		if ( ! $id ) {
			self::note( 'skipped', "Dippin' Dots page", 'treat not found' );
			return;
		}
		foreach ( $d['new']['fields'] as $field => $value ) {
			$olds = array( '' );
			if ( isset( $d['old']['fields'][ $field ] ) ) {
				$olds[] = $d['old']['fields'][ $field ];
			}
			self::meta( $id, "Dippin' Dots", $field, $olds, $value, $dry );
		}
		$new = $d['new']['description'];
		$raw = self::norm( get_post_field( 'post_content', $id ) );
		if ( $raw !== $new && ! in_array( self::norm( $raw, true ), array_merge( array( '' ), $d['old']['descriptions'] ), true ) ) {
			self::note( 'kept', "Dippin' Dots description", 'edited in wp-admin; not overwritten' );
			return;
		}
		// The Our Treats row keeps its approved text; the new description is for the detail page only.
		self::meta( $id, "Dippin' Dots", 'cic_arch_text', array( '' ), $d['new']['row_text'], $dry );
		if ( self::decide( "Dippin' Dots description", $raw === $new ? $raw : '', array( '' ), $new, $dry ) ) {
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $new ) ) );
		}
	}

	/** Add one seeded event (regular non-destructive seeder). @return int|null Event ID (0 = dry run), null on error. */
	private static function event( string $key, string $title, string $what, bool $dry ): ?int {
		$id = self::by_key( EventType::POST_TYPE, $key );
		if ( $id ) {
			self::note( 'done', $title . ' event', get_post_status( $id ) );
		} elseif ( $dry ) {
			self::note( 'would add', $title . ' event', $what );
		} else {
			$report = ( new Seeder() )->run( false );
			$id     = self::by_key( EventType::POST_TYPE, $key );
			self::note( $id ? 'added' : 'error', $title . ' event', $id ? '#' . $id : implode( ' ', (array) $report['messages'] ) );
			if ( ! $id ) {
				return null;
			}
		}
		return $id;
	}

	/** Valentine's Day: seeded hidden, so its menu link stays out of the menus until the event is shown. */
	private static function valentines( bool $dry ): void {
		$id = self::event( 'valentines', "Valentine's Day", 'page and treat pairings; hidden from menus, lists and quote choices, indexable and in the sitemap', $dry );
		if ( null === $id ) {
			return;
		}
		$menu = ChristmasBatch::menu( $id, $dry, 'valentines-day-ice-cream-catering', "Valentine's Day" );
		self::note( 'in place' === $menu['result'] ? 'done' : $menu['result'], "Valentine's Day menu link", 'would add' === $menu['result'] || 'added' === $menu['result'] ? 'not visible while the event is hidden' : ( $menu['note'] ?? '' ) );
	}

	/** New Year Party event (regular non-destructive seeder), its menu link, and Christmas hidden. */
	private static function new_year( bool $dry ): void {
		$id = self::event( 'new-year', 'New Year Party', 'page, treat pairings and quote choice', $dry );
		if ( null === $id ) {
			return;
		}
		$menu = ChristmasBatch::menu( $id, $dry, 'new-year-party-ice-cream-catering', 'New Year Party' );
		self::note( 'in place' === $menu['result'] ? 'done' : $menu['result'], 'New Year Party menu link', $menu['note'] ?? '' );

		$xmas = self::by_key( EventType::POST_TYPE, 'christmas' );
		if ( ! $xmas ) {
			self::note( 'skipped', 'Christmas hidden from the website', 'no Christmas event on this site' );
			return;
		}
		$now = (string) get_post_meta( $xmas, 'cic_event_hidden', true );
		if ( '' === $now && ! $dry ) {
			update_post_meta( $xmas, 'cic_event_hidden', '1' );
			update_post_meta( $xmas, '_cic_event_hidden', 'field_cic_event_hidden' );
		}
		self::note( '1' === $now ? 'done' : ( '' !== $now ? 'kept' : ( $dry ? 'would set' : 'set' ) ), 'Christmas hidden from the website', '0' === $now ? '"Hide from the website" is switched off on the event; switch it on there to hide it' : 'page, indexing and sitemap unchanged' );
	}

	private static function home( bool $dry ): void {
		$d     = self::json( 'home.json' );
		$front = (int) get_option( 'page_on_front' );
		if ( ! $front ) {
			self::note( 'error', 'Home page', 'No static front page.' );
			return;
		}
		foreach ( $d['new']['page'] as $field => $value ) {
			$olds = array( '' );
			if ( isset( $d['old']['page'][ $field ] ) ) {
				$olds = array_merge( $olds, (array) $d['old']['page'][ $field ] );
			}
			self::meta( $front, 'Home', $field, $olds, $value, $dry );
		}
		foreach ( $d['new']['events'] as $key => $value ) {
			$id = self::by_key( 'cic_event', $key );
			if ( ! $id ) {
				self::note( 'skipped', "event $key card text", 'event not found' );
				continue;
			}
			if ( self::decide( "event $key card text", self::norm( get_post_field( 'post_excerpt', $id ) ), array( '', $d['old']['events'][ $key ] ), $value, $dry ) ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_excerpt' => $value ) ) );
			}
		}
	}

	/** @return array<string, string> asset key => alt text (concise, visible content, max 150 characters). */
	public static function image_alts(): array {
		return array(
			'wedding-card-reception'    => 'A bride and groom laugh as a server hands them cups of ice cream from a flower-covered cart at an evening reception.',
			'corporate-card-rooftop'    => 'Five coworkers hold small cups of ice cream and chat on a sunny rooftop terrace, with a dessert cart behind them.',
			'dots-graduate-friends'     => 'A graduate in a navy cap and gown laughs with two friends, each holding a small cup of pastel ice cream beads.',
			'dots-retro-friends'        => 'Two friends laugh at a pink retro dessert table, one holding a cup of pastel ice cream beads, the other tasting them.',
			'dots-prom-friends'         => 'Four friends in prom outfits laugh together at an evening party, holding small cups of pastel ice cream beads.',
			'yogurt-modern-friends'     => 'Three friends laugh while holding white cups of pink and white frozen yogurt topped with berries and granola.',
			'birthday-first-cake'       => 'A toddler in a party hat laughs in a high chair as his mother feeds him a spoonful of ice cream at a birthday party.',
			'birthday-milestone-family' => 'A three-generation family laughs around a picnic table as a man blows out a candle in a bowl of ice cream.',
			'graduation-cart-cheer'     => 'A graduate in a cap, gown and gold stole accepts a cup of ice cream from a server while family cheers.',
			'anniversary-patio-toast'   => 'A couple laughs over a dessert on a candlelit patio table while family members toast and clap beside them.',
			'classic-couple-portrait'   => 'A young couple laugh at each other among pink and white flowers, each holding a waffle cone of ice cream.',
			'classic-family-portrait'   => 'A grandmother and her granddaughter laugh together at a garden table, sharing cups of ice cream.',
		);
	}

	private static function asset_id( string $key ): int {
		$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_cic_asset_id', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids ? (int) $ids[0] : 0;
	}

	private static function key_of( int $id ): string {
		return $id ? (string) get_post_meta( $id, '_cic_asset_id', true ) : '';
	}

	private static function images( bool $dry ): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$dir = self::dir() . 'images-20261225/';
		$ids = array();
		foreach ( self::image_alts() as $key => $alt ) {
			$id = self::asset_id( $key );
			if ( $id ) {
				if ( ! $dry && (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) !== $alt ) {
					update_post_meta( $id, '_wp_attachment_image_alt', $alt );
					self::note( 'set', "alt text $key" );
				}
				self::note( 'done', "image $key" );
			} elseif ( ! is_readable( $dir . $key . '.webp' ) ) {
				self::note( 'error', "image $key", 'file missing from the package' );
			} elseif ( $dry ) {
				self::note( 'would add', "image $key" );
			} else {
				$tmp = wp_tempnam( $key . '.webp' );
				copy( $dir . $key . '.webp', $tmp );
				$id = media_handle_sideload( array( 'name' => $key . '.webp', 'tmp_name' => $tmp ), 0, null, array( 'post_title' => $key ) );
				if ( is_wp_error( $id ) ) {
					self::note( 'error', "image $key", $id->get_error_message() );
					$id = 0;
				} else {
					update_post_meta( $id, '_cic_asset_id', $key );
					update_post_meta( $id, '_wp_attachment_image_alt', $alt );
					self::note( 'added', "image $key", '#' . $id );
				}
			}
			$ids[ $key ] = (int) $id;
		}

		// Slots: label, type, cic_key, kind, field, old asset key, new asset key.
		$slots = array(
			array( 'wedding card (featured)', 'cic_event', 'wedding', 'thumb', '', 'wedding-couple', 'wedding-card-reception' ),
			array( 'corporate card (featured)', 'cic_event', 'corporate', 'thumb', '', 'corporate-friends', 'corporate-card-rooftop' ),
			array( 'Dippin\' Dots theme 2', 'product', 'dippin-dots', 'meta', 'cic_theme_2_image', 'dots-theme-retro', 'dots-retro-friends' ),
			array( 'Frozen Yogurt theme 2', 'product', 'frozen-yogurt', 'meta', 'cic_theme_2_image', 'yogurt-theme-modern', 'yogurt-modern-friends' ),
			array( 'Classic hero left', 'product', 'classic-ice-cream', 'meta', 'cic_hero_image_2', 'classic-family', 'classic-family-portrait' ),
			array( 'Classic hero right', 'product', 'classic-ice-cream', 'meta', 'cic_hero_image_3', 'classic-couple', 'classic-couple-portrait' ),
			array( 'Birthday story 1', 'cic_event', 'birthday', 'meta', 'cic_story_1_image', 'birthday-child', 'birthday-first-cake' ),
			array( 'Birthday story 2', 'cic_event', 'birthday', 'meta', 'cic_story_2_image', 'birthday-milestone-friends', 'birthday-milestone-family' ),
			array( 'Graduation inset', 'cic_event', 'graduation', 'meta', 'cic_hero_image_2', 'service-garden', 'graduation-cart-cheer' ),
			array( 'Anniversary feature', 'cic_event', 'anniversary', 'meta', 'cic_ev_feature_image', 'anniversary-garden-party', 'anniversary-patio-toast' ),
		);
		foreach ( $slots as list( $label, $type, $rec, $kind, $field, $old, $new ) ) {
			$post = self::by_key( $type, $rec );
			if ( ! $post ) {
				self::note( 'skipped', $label, "record $rec not found" );
				continue;
			}
			$now = 'thumb' === $kind ? (int) get_post_thumbnail_id( $post ) : (int) get_post_meta( $post, $field, true );
			$nid = $ids[ $new ] ?? 0;
			if ( $nid && $now === $nid ) {
				self::note( 'done', $label );
			} elseif ( self::key_of( $now ) !== $old ) {
				self::note( 'kept', $label, 'changed in wp-admin; not overwritten' );
			} elseif ( $dry || ! $nid ) {
				self::note( 'would set', $label, "$old → $new" );
			} else {
				'thumb' === $kind ? set_post_thumbnail( $post, $nid ) : update_post_meta( $post, $field, $nid );
				self::note( 'set', $label, "$old → $new" );
			}
		}

		// Dippin' Dots occasion cards (pairings): written only through Pairings.
		$dots  = self::by_key( 'product', 'dippin-dots' );
		$pairs = array( 'graduation' => array( 'treat-dots-cup', 'dots-graduate-friends' ), 'prom' => array( 'dots-theme-retro', 'dots-prom-friends' ) );
		if ( ! $dots ) {
			return;
		}
		$rows    = Pairings::for_product( $dots );
		$changed = false;
		foreach ( $rows as &$row ) {
			foreach ( $pairs as $event => list( $old, $new ) ) {
				if ( (int) $row['event_id'] !== self::by_key( 'cic_event', $event ) ) {
					continue;
				}
				$label = "Dippin' Dots $event card";
				$nid   = $ids[ $new ] ?? 0;
				if ( $nid && (int) $row['image_id'] === $nid ) {
					self::note( 'done', $label );
				} elseif ( self::key_of( (int) $row['image_id'] ) !== $old ) {
					self::note( 'kept', $label, 'changed in wp-admin; not overwritten' );
				} elseif ( $dry || ! $nid ) {
					self::note( 'would set', $label, "$old → $new" );
				} else {
					$row['image_id'] = $nid;
					$changed         = true;
					self::note( 'set', $label, "$old → $new" );
				}
			}
		}
		unset( $row );
		if ( $changed ) {
			foreach ( Pairings::replace_for_product( $dots, $rows ) as $err ) {
				self::note( 'error', "Dippin' Dots pairings", $err );
			}
		}
	}
}
