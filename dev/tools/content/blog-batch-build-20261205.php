<?php
/**
 * Builds the deployable data of the 2026-12-05 blog batch from its sources:
 *   docs/content/blog/05-…14-*.md + docs/content/blog/images/*.webp
 *   → wp-content/plugins/cater-ice-cream-core/data/blog-20261205/{posts.json, images/}
 * (docs/ and *.md never deploy; the core plugin does.) Re-run after editing the Markdown.
 * The H1 (= post title) and the "Editor notes" after the last horizontal rule are left out.
 *
 * Usage: wp eval-file dev/tools/content/blog-batch-build-20261205.php
 *
 * @package CIC
 */

defined( 'WP_CLI' ) && WP_CLI || exit;

$cic_src   = dirname( __DIR__, 3 ) . '/docs/content/blog';
$cic_out   = CIC_CORE_DIR . 'data/blog-20261205';
$cic_files = array_values( array_filter( (array) glob( $cic_src . '/*.md' ), static fn( $f ) => (bool) preg_match( '/^(0[5-9]|1[0-4])-/', basename( $f ) ) ) );
if ( 10 !== count( $cic_files ) ) {
	WP_CLI::error( 'Expected 10 drafts (05–14), found ' . count( $cic_files ) . '.' );
}
wp_mkdir_p( $cic_out . '/images' );
$cic_keys  = array( 'title', 'slug', 'yoast_title', 'meta_description', 'focus_keyword', 'excerpt', 'featured_image', 'featured_alt', 'featured_caption' );
$cic_posts = array();
$cic_imgs  = array();
foreach ( $cic_files as $cic_file ) {
	$cic_raw = (string) file_get_contents( $cic_file );
	if ( ! preg_match( '/^---\R(.*?)\R---\R(.*)$/s', $cic_raw, $cic_m ) ) {
		WP_CLI::error( basename( $cic_file ) . ': no front matter.' );
	}
	$cic_meta = array();
	foreach ( preg_split( '/\R/', $cic_m[1] ) as $cic_row ) {
		if ( preg_match( '/^([a-z_]+):\s*"?(.*?)"?\s*$/', $cic_row, $cic_kv ) ) {
			$cic_meta[ $cic_kv[1] ] = $cic_kv[2];
		}
	}
	foreach ( $cic_keys as $cic_k ) {
		if ( '' === trim( (string) ( $cic_meta[ $cic_k ] ?? '' ) ) ) {
			WP_CLI::error( basename( $cic_file ) . ": front matter \"{$cic_k}\" is empty." );
		}
	}
	$cic_body = preg_replace( '/^#\s+.+\R/m', '', $cic_m[2], 1 );
	$cic_body = trim( (string) preg_replace( '/\R---\R\s*\*\*Editor notes.*$/s', '', (string) $cic_body ) );
	$cic_post = array_intersect_key( $cic_meta, array_flip( $cic_keys ) );
	$cic_post['body'] = $cic_body;
	$cic_posts[]      = $cic_post;
	$cic_imgs[]       = $cic_meta['featured_image'];
	preg_match_all( '/^!\[[^\]]+\]\(images\/([a-z0-9-]+\.webp)\s/m', $cic_body, $cic_in );
	$cic_imgs = array_merge( $cic_imgs, $cic_in[1] );
}
foreach ( array_unique( $cic_imgs ) as $cic_img ) {
	if ( ! copy( $cic_src . '/images/' . $cic_img, $cic_out . '/images/' . $cic_img ) ) {
		WP_CLI::error( "Could not copy {$cic_img}." );
	}
}
file_put_contents( $cic_out . '/posts.json', wp_json_encode( array( 'batch' => '20261205', 'built' => gmdate( 'c' ), 'posts' => $cic_posts ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );
WP_CLI::success( sprintf( 'Built %d posts and %d images into %s', count( $cic_posts ), count( array_unique( $cic_imgs ) ), $cic_out ) );
