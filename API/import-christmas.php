<?php
/**
 * Old address of the Christmas page installer (2026-12-10). The installer now lives in wp-admin
 * (Events → Christmas page, CIC\Content\ChristmasPage): on staging the front-end login check here
 * looped back to the login screen. This file only forwards there; wp-admin handles the login,
 * capability check, nonce and writes. It never writes anything itself.
 *
 * @package CIC
 */

// Load WordPress from the site root (this file lives in /API/).
require_once dirname( __DIR__ ) . '/wp-load.php';

nocache_headers();
header( 'X-Robots-Tag: noindex, nofollow', true );

wp_safe_redirect( class_exists( '\CIC\Content\ChristmasPage' ) ? \CIC\Content\ChristmasPage::url() : admin_url() );
exit;
