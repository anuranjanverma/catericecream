<?php
/**
 * Clears SiteGround's page cache (NGINX dynamic cache) for this site, with or without the Speed
 * Optimizer plugin. Uses the same local Site Tools socket request as Speed Optimizer's own
 * Supercacher::flush_dynamic_cache(). Used by the deploy workflow (WP-CLI) and by content updates.
 * Outside SiteGround (local) there is no socket, so nothing happens.
 *
 * @package CIC
 */

namespace CIC\Site;

defined( 'ABSPATH' ) || exit;

final class PageCache {

	public const PURGED      = 'purged';
	public const UNAVAILABLE = 'unavailable';
	public const FAILED      = 'failed';

	private const SOCKET = 'unix:///chroot/tmp/site-tools.sock';

	/** @return string One of the class constants. Never throws and never blocks for long. */
	public static function purge(): string {
		// Speed Optimizer also keeps a file cache; its own function clears that as well.
		if ( function_exists( 'sg_cachepress_purge_everything' ) ) {
			sg_cachepress_purge_everything();
		}

		/** Filter: the Site Tools socket address (tests use a local stand-in). */
		$address = (string) apply_filters( 'cic_page_cache_socket', self::SOCKET );
		if ( str_starts_with( $address, 'unix://' ) && ! @file_exists( substr( $address, 7 ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- open_basedir hosts.
			return self::UNAVAILABLE;
		}

		$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( '' === $host ) {
			return self::FAILED;
		}
		$request = array(
			'api'      => 'domain-all',
			'cmd'      => 'update',
			'params'   => array( 'flush_cache' => '1', 'id' => $host, 'path' => '/(.*)' ),
			'settings' => array( 'json' => 1 ),
		);

		$socket = @stream_socket_client( $address, $errno, $error, 5 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $socket ) {
			return self::FAILED;
		}
		stream_set_timeout( $socket, 15 );
		fwrite( $socket, wp_json_encode( $request, JSON_FORCE_OBJECT ) . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$reply = json_decode( (string) fgets( $socket, 32768 ), true );
		fclose( $socket ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		return is_array( $reply ) && ! isset( $reply['err_code'] ) ? self::PURGED : self::FAILED;
	}
}
