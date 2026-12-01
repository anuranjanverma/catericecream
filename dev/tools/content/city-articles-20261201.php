<?php
/**
 * City pages: "a Azusa" → "an Azusa" (GEO audit 2026-12-01). The city copy template wrote "a {city}"
 * for every city; for names starting with a vowel sound that reads wrong ("a Oak Park event").
 *
 * What it changes: on each city content record (`cic_city_editorial`), in its text fields
 * (`cic_city_*`), the article "a"/"A" directly before THAT city's own name, when the name starts
 * with a vowel sound (A, E, I, O; U except "Uni…", "Usa/Use…", "Ura…", "Utah…"). Nothing else:
 * no other words, no other city names, no status, Reviewed flag, slug, URL or SEO setting.
 * Admin edits are kept apart from the article fix. Location cache is bumped once after writes.
 *
 * Usage (WordPress APIs only, any table prefix):
 *   wp eval-file dev/tools/content/city-articles-20261201.php dry-run
 *   wp eval-file dev/tools/content/city-articles-20261201.php backup=/dir      (outside the web root)
 *   wp eval-file dev/tools/content/city-articles-20261201.php rollback=/dir/city-articles-backup-….jsonl
 *   wp eval-file dev/tools/content/city-articles-20261201.php data-file   (local only: fix the JSON data file too)
 * Safe to re-run: a second run finds nothing to change.
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

use CIC\Locations\CityStore;
use CIC\Locations\Editorial;
use CIC\Locations\Tables;

$cic_opt = array( 'dry' => false, 'backup' => '', 'rollback' => '', 'data' => false );
foreach ( (array) ( $args ?? array() ) as $cic_arg ) {
	if ( 'dry-run' === $cic_arg ) {
		$cic_opt['dry'] = true;
	} elseif ( 'data-file' === $cic_arg ) {
		$cic_opt['data'] = true;
	} elseif ( preg_match( '/^(backup|rollback)=(.+)$/', (string) $cic_arg, $cic_m ) ) {
		$cic_opt[ $cic_m[1] ] = $cic_m[2];
	}
}
if ( ! class_exists( CityStore::class ) ) {
	WP_CLI::error( 'The Cater Ice Cream core plugin is not active. Nothing changed.' );
}

/** Fixes "a {city}" in one text; returns it unchanged when the city needs "a". */
$cic_fix = static function ( string $text, string $city ): string {
	if ( '' === $city || ! preg_match( '/^(?:[AEIO]|U(?!ni|s[ae]|ra|tah))/', $city ) ) {
		return $text;
	}
	return (string) preg_replace( '/\b([Aa]) (?=' . preg_quote( $city, '/' ) . '\b)/u', '$1n ', $text );
};

/* Rollback: restore exactly the recorded fields (only where they still hold our value). */
if ( '' !== $cic_opt['rollback'] ) {
	$cic_lines = is_readable( $cic_opt['rollback'] ) ? file( $cic_opt['rollback'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : false;
	if ( ! $cic_lines ) {
		WP_CLI::error( 'Backup file not readable. Nothing changed.' );
	}
	$cic_n = 0;
	foreach ( array_reverse( $cic_lines ) as $cic_line ) {
		$cic_r = json_decode( $cic_line, true );
		if ( ! is_array( $cic_r ) || empty( $cic_r['post'] ) || empty( $cic_r['key'] ) ) {
			continue;
		}
		if ( (string) get_post_meta( (int) $cic_r['post'], $cic_r['key'], true ) === (string) $cic_r['after'] ) {
			update_post_meta( (int) $cic_r['post'], $cic_r['key'], wp_slash( (string) $cic_r['before'] ) );
			++$cic_n;
		} else {
			WP_CLI::warning( "#{$cic_r['post']} {$cic_r['key']}: edited since the fix; left as is." );
		}
	}
	Tables::bump_cache();
	WP_CLI::success( "{$cic_n} field(s) restored." );
	return;
}

if ( ! $cic_opt['dry'] && ! $cic_opt['data'] && '' === $cic_opt['backup'] ) {
	WP_CLI::error( 'Applying needs backup=<folder outside the web root> (or run dry-run first). Nothing changed.' );
}
$cic_backup_file = '';
if ( ! $cic_opt['dry'] && '' !== $cic_opt['backup'] ) {
	if ( ! wp_mkdir_p( $cic_opt['backup'] ) || ! is_writable( $cic_opt['backup'] ) ) {
		WP_CLI::error( 'Backup folder not writable. Nothing changed.' );
	}
	$cic_backup_file = trailingslashit( $cic_opt['backup'] ) . 'city-articles-backup-' . gmdate( 'Ymd-His' ) . '.jsonl';
}

/* 1. City content records in the database. */
$cic_changed = 0;
if ( '' !== $cic_backup_file || $cic_opt['dry'] ) {
	$cic_posts = get_posts(
		array(
			'post_type'        => Editorial::POST_TYPE,
			'post_status'      => 'any',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	foreach ( $cic_posts as $cic_pid ) {
		$cic_row  = CityStore::row( CityStore::city_for_editorial( (int) $cic_pid ) );
		$cic_city = $cic_row ? (string) $cic_row['city_name'] : '';
		foreach ( get_post_meta( (int) $cic_pid ) as $cic_key => $cic_vals ) {
			if ( 0 !== strpos( $cic_key, 'cic_city_' ) || ! is_string( $cic_vals[0] ?? null ) ) {
				continue;
			}
			$cic_before = (string) $cic_vals[0];
			$cic_after  = $cic_fix( $cic_before, $cic_city );
			if ( $cic_after === $cic_before ) {
				continue;
			}
			preg_match( '/.{0,25}\ban? ' . preg_quote( $cic_city, '/' ) . '.{0,20}/u', $cic_after, $cic_ctx );
			WP_CLI::log( sprintf( '%s#%d %s · %s: …%s…', $cic_opt['dry'] ? '[dry-run] ' : '', $cic_pid, $cic_city, substr( $cic_key, 9 ), $cic_ctx[0] ?? '' ) );
			if ( ! $cic_opt['dry'] ) {
				file_put_contents( $cic_backup_file, wp_json_encode( array( 'post' => (int) $cic_pid, 'key' => $cic_key, 'before' => $cic_before, 'after' => $cic_after ) ) . "\n", FILE_APPEND | LOCK_EX );
				update_post_meta( (int) $cic_pid, $cic_key, wp_slash( $cic_after ) );
			}
			++$cic_changed;
		}
	}
	if ( $cic_changed && ! $cic_opt['dry'] ) {
		Tables::bump_cache();
		WP_CLI::log( 'Backup: ' . $cic_backup_file );
	}
}

/* 2. Optional (local): the JSON data file, so it matches the records. */
if ( $cic_opt['data'] ) {
	$cic_path = __DIR__ . '/data/city-content-20261116.json';
	$cic_json = json_decode( (string) file_get_contents( $cic_path ), true );
	$cic_n    = 0;
	foreach ( $cic_json['cities'] ?? array() as $cic_key => $cic_c ) {
		foreach ( (array) ( $cic_c['fields'] ?? array() ) as $cic_f => $cic_v ) {
			if ( is_string( $cic_v ) ) {
				$cic_new = $cic_fix( $cic_v, (string) ( $cic_c['city'] ?? '' ) );
				if ( $cic_new !== $cic_v ) {
					$cic_json['cities'][ $cic_key ]['fields'][ $cic_f ] = $cic_new;
					++$cic_n;
				}
			}
		}
	}
	if ( $cic_n && ! $cic_opt['dry'] ) {
		// Edit the raw text (the file mixes escaping styles, so re-encoding would rewrite unrelated
		// lines), then save only if it decodes to exactly the expected data.
		$cic_raw = (string) file_get_contents( $cic_path );
		foreach ( $cic_json['cities'] as $cic_c ) {
			$cic_raw = $cic_fix( $cic_raw, (string) ( $cic_c['city'] ?? '' ) );
		}
		if ( json_decode( $cic_raw, true ) !== $cic_json ) {
			WP_CLI::error( 'Data file: the text edit did not match the expected result. File unchanged.' );
		}
		file_put_contents( $cic_path, $cic_raw );
	}
	WP_CLI::log( sprintf( 'Data file: %d field(s) %s.', $cic_n, $cic_opt['dry'] ? 'would change' : 'changed' ) );
}

WP_CLI::success( $cic_changed ? sprintf( '%d field(s) %s.', $cic_changed, $cic_opt['dry'] ? 'would change' : 'changed' ) : 'Nothing to change in the city records.' );
