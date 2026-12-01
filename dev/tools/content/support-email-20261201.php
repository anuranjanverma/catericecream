<?php
/**
 * Public email → support@catericecream.com (owner request, 2026-12-01: the company mailbox is
 * supplied). Content and settings only; the code default in CIC\Config ships separately.
 *
 * What it changes (WordPress APIs only, any table prefix; serialized settings are read and written
 * as PHP arrays, never edited as text; no SQL REPLACE):
 *   1. Header, Footer & Contact → Public email (`cic_core_settings[business_email]`), ONLY when it
 *      is still the old address or not saved yet. Any other admin choice is kept and reported.
 *   2. The exact old address inside public-content posts (pages, posts, products, events, reusable
 *      blocks: title, content, excerpt), e.g. the Privacy Policy draft text. Slugs, status, dates
 *      and authors are unchanged.
 *
 * Never touched: inquiries (Flamingo messages/contacts are not even queried), the enquiry
 * notification recipient, sender and Reply-To (Enquiries → Settings; independent settings),
 * revisions, CF7 forms, Yoast settings/indexables, URLs, users, WooCommerce/admin email.
 *
 * Usage: wp eval-file dev/tools/content/support-email-20261201.php [dry-run]
 * Prints every change. Safe to re-run: a second run finds nothing to change.
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

$cic_dry = in_array( 'dry-run', (array) ( $args ?? array() ), true );
$cic_old = 'ceo.frostyyummy@gmail.com';
$cic_new = 'support@catericecream.com';
kses_remove_filters();

$cic_changed = 0;
$cic_say     = static function ( string $line ) use ( $cic_dry ): void {
	WP_CLI::log( ( $cic_dry ? '[dry-run] ' : '' ) . $line );
};

// 1. Public email setting.
$cic_opt   = \CIC\Config::OPTION_SETTINGS;
$cic_saved = get_option( $cic_opt, array() );
$cic_saved = is_array( $cic_saved ) ? $cic_saved : array();
$cic_cur   = isset( $cic_saved['business_email'] ) ? strtolower( trim( (string) $cic_saved['business_email'] ) ) : '';
if ( $cic_new === $cic_cur ) {
	WP_CLI::log( 'Public email: already ' . $cic_new );
} elseif ( '' === $cic_cur || $cic_old === $cic_cur ) {
	$cic_say( 'Public email: ' . ( '' === $cic_cur ? '(default)' : $cic_cur ) . ' → ' . $cic_new );
	if ( ! $cic_dry ) {
		$cic_saved['business_email'] = $cic_new;
		update_option( $cic_opt, $cic_saved );
	}
	++$cic_changed;
} else {
	WP_CLI::warning( 'Public email is set to another address by an admin (' . $cic_cur . '); left unchanged.' );
}

// 2. Old address in public content (inquiries are a different post type and never queried).
$cic_types = array_values( array_intersect( array( 'page', 'post', 'product', 'cic_event', 'wp_block' ), get_post_types() ) );
$cic_ids   = get_posts(
	array(
		'post_type'        => $cic_types,
		'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'suppress_filters' => true,
		's'                => $cic_old,
	)
);
foreach ( $cic_ids as $cic_id ) {
	$cic_post = get_post( $cic_id );
	$cic_upd  = array();
	foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $cic_field ) {
		$cic_val = (string) $cic_post->$cic_field;
		if ( false !== stripos( $cic_val, $cic_old ) ) {
			$cic_upd[ $cic_field ] = str_ireplace( $cic_old, $cic_new, $cic_val );
		}
	}
	if ( ! $cic_upd ) {
		continue;
	}
	$cic_say( sprintf( '#%d %s (%s) "%s": %s', $cic_id, $cic_post->post_type, $cic_post->post_status, $cic_post->post_title, implode( ', ', array_keys( $cic_upd ) ) ) );
	if ( ! $cic_dry ) {
		$cic_res = wp_update_post( wp_slash( array( 'ID' => $cic_id ) + $cic_upd ), true );
		if ( is_wp_error( $cic_res ) ) {
			WP_CLI::warning( "#{$cic_id}: " . $cic_res->get_error_message() );
			continue;
		}
	}
	++$cic_changed;
}

WP_CLI::success( $cic_changed ? ( $cic_dry ? "{$cic_changed} change(s) would be made." : "{$cic_changed} change(s) made." ) : 'Nothing to change.' );
