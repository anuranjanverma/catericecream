<?php
/**
 * Central configuration defaults. Saved values (from later admin screens) are merged over
 * these defaults at read time; reading never writes to the database.
 *
 * @package CIC
 */

namespace CIC;

defined( 'ABSPATH' ) || exit;

final class Config {

	public const OPTION_SETTINGS          = 'cic_core_settings';
	public const OPTION_SCHEMA_VERSION    = 'cic_core_schema_version';
	public const OPTION_ACTIVATED_VERSION = 'cic_core_activated_version';

	/**
	 * Spec-confirmed starting values (BUILD_SPECIFICATION §1, §13). All are admin-editable later.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'business_name'      => 'CaterIceCream.com',
			'legal_entity'       => 'Frosty Yummy, LLC',
			// Public contact name: the client's public business name "Alex Frost" (2026-10-22). The
			// legal company stays Frosty Yummy, LLC; WordPress accounts and records are unchanged.
			'business_contact'   => 'Alex Frost',
			'business_phone'     => '424-235-4942',
			// Public email: the company mailbox (owner, 2026-12-01).
			// Independent of the enquiry recipient, sender and Reply-To (Enquiries → Settings).
			'business_email'     => 'support@catericecream.com',
			'business_location'  => 'Los Angeles, California',
			// Notification recipient, not a sender or login identity. Local/staging mail is captured.
			'operator_recipient' => 'anuranjan.verma25@gmail.com',
			'event_timezone'     => 'America/Los_Angeles',
			// Public CTA labels and recurring text (Phase 02). Edited on Header, Footer & Contact.
			'quote_label'        => 'Get a Quote',
			'quote_url'          => '/get-a-quote/',
			'call_label'         => 'Call',
			'availability_note'  => 'Your date and service availability will be confirmed with your quote.',
			'website_label'      => 'CaterIceCream.com',
			// Social profiles stay empty until real URLs are supplied; empty ones are never displayed.
			'social_instagram'   => '',
			'social_facebook'    => '',
			'social_tiktok'      => '',
			'social_yelp'        => '',
			// Google Business Profile (owner, 2026-12-01; Knowledge Graph id /g/11z_3bh6y9). Used only
			// as schema sameAs (search-engine data); never displayed on pages, so the footer is unchanged.
			'profile_google'     => 'https://www.google.com/search?kgmid=/g/11z_3bh6y9',
		);
	}

	/**
	 * Defaults merged with saved values.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? array_intersect_key( $saved, self::defaults() ) : array() );
	}

	/**
	 * @return mixed
	 */
	public static function get( string $key ) {
		$saved    = get_option( self::OPTION_SETTINGS, array() );
		$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		return $settings[ $key ] ?? null;
	}
}
