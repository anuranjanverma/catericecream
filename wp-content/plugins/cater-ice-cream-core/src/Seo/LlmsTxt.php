<?php
/**
 * /llms.txt (GEO audit, 2026-12-01): a short Markdown guide to the site for AI tools
 * (https://llmstxt.org). Built on request from published, indexable content only:
 *   - business summary from the homepage's reviewed meta description and the public contact
 *     details (Header, Footer & Contact);
 *   - main pages (published, not set to noindex, never Woo cart/checkout/account), treats,
 *     events (central order), guides (published posts).
 * Never lists venues, city pages, coverage claims beyond the approved wording, prices, ratings or
 * private data. Yoast's own llms.txt feature stays off; if it is ever switched on, its physical
 * file is served by the web server first and this route is simply not reached.
 *
 * @package CIC
 */

namespace CIC\Seo;

use CIC\Content\Catalog;
use CIC\Site\Contact;

defined( 'ABSPATH' ) || exit;

final class LlmsTxt {

	public function register(): void {
		add_action( 'parse_request', array( $this, 'maybe_serve' ), 0 );
	}

	/** Serves the file when the request path is exactly /llms.txt (below the site's home path). */
	public function maybe_serve(): void {
		$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
		$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( $home . '/llms.txt' !== $path || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		if ( 'HEAD' !== $_SERVER['REQUEST_METHOD'] ) {
			echo self::build(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text, built from sanitized values.
		}
		exit;
	}

	public static function build(): string {
		$contact = Contact::get();
		$front   = (int) get_option( 'page_on_front' );
		$summary = self::text( $front ? (string) get_post_meta( $front, '_yoast_wpseo_metadesc', true ) : '' );

		$out   = array( '# ' . self::text( $contact['business_name'] ), '' );
		$out[] = '> ' . ( '' !== $summary ? $summary : self::text( get_bloginfo( 'description' ) ) );
		$out[] = '';
		$facts = array_filter(
			array(
				sprintf( '%s is a staffed ice cream catering service in Southern California, operated by %s.', self::text( $contact['business_name'] ), self::text( $contact['legal_entity'] ) ),
				'Service is available in selected ZIP codes in Los Angeles, Ventura and Santa Barbara counties, California; coverage is confirmed for each event ZIP code.',
				'Every event is quoted individually; a request is not a booking until the date and details are confirmed with the quote.',
				'' !== $contact['phone'] ? 'Phone: ' . self::text( $contact['phone'] ) : '',
				'' !== $contact['email'] ? 'Email: ' . self::text( $contact['email'] ) : '',
			)
		);
		foreach ( $facts as $fact ) {
			$out[] = '- ' . $fact;
		}

		// Main pages: published, indexable, not the front page or Woo utility pages.
		$skip  = array_merge( array( $front ), Service::utility_page_ids() );
		$pages = array( self::item( home_url( '/' ), __( 'Home', 'cater-ice-cream-core' ), $summary ) );
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order title', 'order' => 'ASC', 'suppress_filters' => false ) ) as $page ) {
			if ( in_array( (int) $page->ID, $skip, true ) || self::noindex( (int) $page->ID ) ) {
				continue;
			}
			$pages[] = self::item( (string) get_permalink( $page ), get_the_title( $page ), self::desc( (int) $page->ID ) );
		}
		self::section( $out, __( 'Main pages', 'cater-ice-cream-core' ), $pages );

		$treats = array();
		foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $product ) {
			if ( ! self::noindex( (int) $product->ID ) ) {
				$treats[] = self::item( (string) get_permalink( $product ), get_the_title( $product ), self::desc( (int) $product->ID ) );
			}
		}
		self::section( $out, __( 'Treats', 'cater-ice-cream-core' ), $treats );

		$events = array();
		foreach ( Catalog::selectable_events() as $event ) {
			$id = (int) ( $event['id'] ?? 0 );
			if ( $id && 'publish' === get_post_status( $id ) && ! self::noindex( $id ) ) {
				$seo      = (string) get_post_meta( $id, 'cic_seo_description', true );
				$events[] = self::item( (string) get_permalink( $id ), get_the_title( $id ), self::text( '' !== $seo ? $seo : self::desc( $id ) ) );
			}
		}
		self::section( $out, __( 'Events', 'cater-ice-cream-core' ), $events );

		$guides = array();
		foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 50 ) ) as $post ) {
			if ( ! self::noindex( (int) $post->ID ) ) {
				$guides[] = self::item( (string) get_permalink( $post ), get_the_title( $post ), self::desc( (int) $post->ID ) );
			}
		}
		self::section( $out, __( 'Guides', 'cater-ice-cream-core' ), $guides );

		return implode( "\n", $out ) . "\n";
	}

	/** @param string[] $out */
	private static function section( array &$out, string $title, array $items ): void {
		$items = array_filter( $items );
		if ( $items ) {
			array_push( $out, '', '## ' . $title, '', ...$items );
		}
	}

	private static function item( string $url, string $title, string $desc ): string {
		$title = self::text( $title );
		if ( '' === $url || '' === $title ) {
			return '';
		}
		return sprintf( '- [%s](%s)%s', str_replace( array( '[', ']' ), '', $title ), esc_url_raw( $url ), '' !== $desc ? ': ' . $desc : '' );
	}

	private static function desc( int $id ): string {
		$meta = (string) get_post_meta( $id, '_yoast_wpseo_metadesc', true );
		return self::text( false === strpos( $meta, '%%' ) ? $meta : '' );
	}

	private static function noindex( int $id ): bool {
		return '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true );
	}

	/** One line of plain text (no tags, entities decoded, whitespace collapsed). */
	private static function text( string $value ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}
}
