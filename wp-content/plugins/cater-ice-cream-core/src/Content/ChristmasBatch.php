<?php
/**
 * Christmas event page (2026-12-10, owner request): creates the seasonal "Christmas Party" event
 * with the regular non-destructive seeder, imports its real event photos and clips by asset key,
 * fills the page's empty photo fields and adds the menu link under "Events". Used by the CLI tool
 * (dev/tools/content/christmas-20261210.php) and the browser importer (API/import-christmas.php),
 * so local and live run the same code.
 *
 * Data: data/christmas-20261210/media.json (placements, alt text, captions) and media/ (WebP
 * photos and posters, MP4 clips, SHA256SUMS), built by dev/tools/content/christmas-build-20261210.php.
 *
 * Safety: add-only. The seeder never overwrites edits or recreates removed records; attachments
 * are found by asset key (_cic_asset_id), never by database ID, so retries never duplicate; a photo
 * field, caption or featured image is filled only while it is empty (an editor's choice is kept
 * and reported); the menu link is added only when no link to the page exists. Nothing is deleted.
 * The menu link shows only in season (cic_event_season, Catalog::in_season()).
 *
 * @package CIC
 */

namespace CIC\Content;

defined( 'ABSPATH' ) || exit;

final class ChristmasBatch {

	public const KEY = 'christmas';

	public static function dir(): string {
		return CIC_CORE_DIR . 'data/christmas-20261210';
	}

	/** @return array<string, mixed>|null */
	public static function data(): ?array {
		$file = self::dir() . '/media.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		return is_array( $data['items'] ?? null ) ? $data : null;
	}

	/**
	 * Package problems (missing files or checksum mismatches); empty when the package is complete.
	 *
	 * @return string[]
	 */
	public static function check(): array {
		$data = self::data();
		if ( null === $data ) {
			return array( 'media.json is missing or unreadable.' );
		}
		$sums = array();
		$file = self::dir() . '/media/SHA256SUMS';
		foreach ( is_readable( $file ) ? (array) file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : array() as $line ) {
			if ( preg_match( '/^([0-9a-f]{64}) \*?(.+)$/', trim( (string) $line ), $m ) ) {
				$sums[ $m[2] ] = $m[1];
			}
		}
		$problems = array();
		foreach ( array_keys( $data['items'] ) as $key ) {
			$name = self::file( $key );
			$path = self::dir() . '/media/' . $name;
			if ( ! is_readable( $path ) ) {
				$problems[] = "Missing file {$name}.";
			} elseif ( ( $sums[ $name ] ?? '' ) !== hash_file( 'sha256', $path ) ) {
				$problems[] = "Checksum mismatch for {$name}.";
			}
		}
		return $problems;
	}

	/** Package file name for an asset key (clips are MP4, everything else WebP). */
	private static function file( string $key ): string {
		$item = self::data()['items'][ $key ] ?? array();
		return $key . ( isset( $item['video'] ) ? '.mp4' : '.webp' );
	}

	public static function event_id(): int {
		return Catalog::find_by_key( EventType::POST_TYPE, self::KEY );
	}

	/**
	 * Create the event (seeder), import the media, fill empty fields, add the menu link.
	 * Dry run reports what would happen and changes nothing.
	 *
	 * @return array<int, array{step: string, result: string, note?: string}>
	 */
	public static function install( bool $dry ): array {
		$rows = array();
		$data = self::data();
		if ( null === $data ) {
			return array( array( 'step' => 'package', 'result' => 'error', 'note' => 'media.json is missing.' ) );
		}
		foreach ( self::check() as $problem ) {
			$rows[] = array( 'step' => 'package', 'result' => 'error', 'note' => $problem );
		}
		if ( $rows ) {
			return $rows;
		}

		/* 1. The event and its treat pairings: the regular, non-destructive seeder. */
		$event = self::event_id();
		if ( $event ) {
			$rows[] = array( 'step' => 'event', 'result' => 'exists', 'note' => get_the_title( $event ) . ' (#' . $event . ', ' . get_post_status( $event ) . ')' );
		} elseif ( $dry ) {
			$rows[] = array( 'step' => 'event', 'result' => 'would create', 'note' => 'Christmas Party event and its treat pairings (seeder; nothing else is overwritten)' );
		} else {
			$report = ( new Seeder() )->run( false );
			$event  = self::event_id();
			$rows[] = array( 'step' => 'event', 'result' => $event ? 'created' : 'error', 'note' => 'Seeder: ' . wp_json_encode( $report['report'] ) . ( $report['messages'] ? ' · ' . implode( ' · ', array_slice( $report['messages'], 0, 5 ) ) : '' ) );
			if ( ! $event ) {
				return $rows;
			}
		}

		/* 2. Media by asset key, 3. empty fields only. */
		$ids = array();
		foreach ( $data['items'] as $key => $item ) {
			$found = Media::find( $key );
			if ( $found ) {
				$ids[ $key ] = $found;
				continue;
			}
			if ( $dry ) {
				$rows[] = array( 'step' => 'media ' . $key, 'result' => 'would import' );
				continue;
			}
			$id = self::import( $key, $item );
			$ids[ $key ] = $id;
			$rows[]      = array( 'step' => 'media ' . $key, 'result' => $id ? 'imported' : 'error', 'note' => $id ? '#' . $id : 'could not import ' . self::file( $key ) );
		}
		foreach ( $data['items'] as $key => $item ) {
			$id = (int) ( $ids[ $key ] ?? 0 );
			foreach ( (array) ( $item['fields'] ?? array() ) as $field ) {
				$rows[] = self::fill( $event, $field, $id, $dry );
			}
			if ( isset( $item['caption_field'], $item['caption'] ) ) {
				$rows[] = self::fill( $event, (string) $item['caption_field'], (string) $item['caption'], $dry );
			}
		}

		/* 4. Menu link under "Events" (shown only in season). */
		$rows[] = self::menu( $event, $dry );
		return $rows;
	}

	/**
	 * Fill one field while it is empty. $value is an attachment ID or a caption.
	 *
	 * @param int|string $value Value to set.
	 * @return array{step: string, result: string, note?: string}
	 */
	private static function fill( int $event, string $field, $value, bool $dry ): array {
		$step = 'field ' . $field;
		if ( ! $event ) {
			return array( 'step' => $step, 'result' => $dry ? 'would set' : 'error', 'note' => 'after the event is created' );
		}
		if ( '_thumbnail_id' === $field ) {
			$current = (int) get_post_thumbnail_id( $event );
		} else {
			$current = get_post_meta( $event, $field, true );
		}
		if ( '' !== (string) $current && '0' !== (string) $current ) {
			$same = (string) $current === (string) $value;
			return array( 'step' => $step, 'result' => $same ? 'in place' : 'kept', 'note' => $same ? '' : 'already set by someone; not changed' );
		}
		if ( ! $value && ! $dry ) {
			return array( 'step' => $step, 'result' => 'error', 'note' => 'media missing' );
		}
		if ( $dry ) {
			return array( 'step' => $step, 'result' => 'would set' );
		}
		if ( '_thumbnail_id' === $field ) {
			set_post_thumbnail( $event, (int) $value );
		} else {
			update_post_meta( $event, $field, is_int( $value ) ? (string) $value : sanitize_textarea_field( $value ) );
		}
		return array( 'step' => $step, 'result' => 'set' );
	}

	/**
	 * Import one package file as an attachment tagged with its asset key.
	 *
	 * @param array<string, mixed> $item Manifest entry.
	 */
	private static function import( string $key, array $item ): int {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$name = self::file( $key );
		$src  = self::dir() . '/media/' . $name;
		$type = wp_check_filetype( $src )['type'];
		if ( ! in_array( $type, array( 'image/webp', 'video/mp4' ), true ) ) {
			return 0;
		}
		$tmp = wp_tempnam( $name );
		copy( $src, $tmp );
		$title = ucwords( str_replace( array( 'xmas-', '-' ), array( 'Christmas ', ' ' ), $key ) );
		$id    = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $title, array( 'post_excerpt' => (string) ( $item['caption'] ?? '' ) ) );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return 0;
		}
		update_post_meta( $id, Media::META, $key );
		update_post_meta( $id, '_cic_asset_sha256', hash_file( 'sha256', $src ) );
		if ( isset( $item['alt'] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( (string) $item['alt'] ) );
		}
		if ( isset( $item['video'] ) ) {
			update_post_meta( $id, '_cic_video_display', sanitize_text_field( (string) $item['video'] ) );
		}
		return (int) $id;
	}

	/**
	 * Roll back / restore: set the Christmas event to Draft (hidden everywhere, its menu link is left
	 * out automatically) or back to Published. Nothing is deleted.
	 *
	 * @return array{step: string, result: string, note?: string}
	 */
	public static function set_status( string $to, bool $dry ): array {
		$event = self::event_id();
		$to    = 'publish' === $to ? 'publish' : 'draft';
		if ( ! $event ) {
			return array( 'step' => 'status', 'result' => 'skipped', 'note' => 'no Christmas event on this site' );
		}
		if ( get_post_status( $event ) === $to ) {
			return array( 'step' => 'status', 'result' => 'in place', 'note' => $to );
		}
		if ( ! $dry ) {
			wp_update_post( array( 'ID' => $event, 'post_status' => $to ) );
		}
		return array( 'step' => 'status', 'result' => $dry ? 'would set' : 'set', 'note' => $to );
	}

	/** @return array{step: string, result: string, note?: string} */
	public static function menu( int $event, bool $dry, string $slug = 'christmas-party-ice-cream-catering', string $title = 'Christmas Party' ): array {
		$menu = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
		if ( ! $menu ) {
			return array( 'step' => 'menu', 'result' => 'skipped', 'note' => 'no primary menu' );
		}
		$parent = 0;
		$target = $event ? trim( (string) wp_parse_url( (string) get_permalink( $event ), PHP_URL_PATH ), '/' ) : 'events/' . $slug;
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
			$path = trim( (string) wp_parse_url( (string) $item->url, PHP_URL_PATH ), '/' );
			if ( 'events' === $path && ! $item->menu_item_parent ) {
				$parent = (int) $item->ID;
			}
			if ( $path === $target || ( $event && 'cic_event' === $item->object && (int) $item->object_id === $event ) ) {
				return array( 'step' => 'menu', 'result' => 'in place', 'note' => 'link exists (#' . (int) $item->ID . ')' );
			}
		}
		if ( ! $parent ) {
			return array( 'step' => 'menu', 'result' => 'skipped', 'note' => 'no "Events" item in the primary menu' );
		}
		if ( $dry || ! $event ) {
			return array( 'step' => 'menu', 'result' => 'would add', 'note' => $title . ' under Events (shown only in season)' );
		}
		$id = wp_update_nav_menu_item(
			$menu,
			0,
			array(
				'menu-item-title'     => get_the_title( $event ),
				'menu-item-url'       => (string) get_permalink( $event ),
				'menu-item-type'      => 'custom',
				'menu-item-parent-id' => $parent,
				'menu-item-status'    => 'publish',
			)
		);
		return array( 'step' => 'menu', 'result' => is_wp_error( $id ) ? 'error' : 'added', 'note' => is_wp_error( $id ) ? $id->get_error_message() : 'under Events (#' . (int) $id . ')' );
	}
}
