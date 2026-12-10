<?php
/**
 * Builds the Christmas media package (2026-12-10) into the core plugin's data/christmas-20261210/
 * folder from the owner's event photos and clips (handoff folder, read only). Plain PHP + GD, no
 * WordPress: php dev/tools/content/christmas-build-20261210.php <photo folder> <clip folder> <poster folder>
 *
 * - Photos: JPEG → WebP (quality 82), EXIF orientation applied, never enlarged. The hero and story
 *   photos are cropped to the 4:3 frames they are shown in (crop rows chosen by hand so faces and
 *   cups stay in view); every other photo keeps its full frame.
 * - Clips: the original H.264/AAC clips are copied unchanged as .mp4 (click-to-play only); their
 *   posters are frames from the same footage (captured in a browser, WebP).
 * - Writes SHA256SUMS. Captions/alt text live in media.json (hand-written: visible content only,
 *   no names, venue, business or date).
 *
 * @package CIC
 */

if ( PHP_SAPI !== 'cli' ) {
	exit;
}
$src     = rtrim( (string) ( $argv[1] ?? '' ), '/\\' );
$clipdir = rtrim( (string) ( $argv[2] ?? '' ), '/\\' );
$posters = rtrim( (string) ( $argv[3] ?? '' ), '/\\' );
$out     = dirname( __DIR__, 3 ) . '/wp-content/plugins/cater-ice-cream-core/data/christmas-20261210/media';
if ( ! is_dir( $src ) || ! is_dir( $clipdir ) || ! is_dir( $posters ) ) {
	fwrite( STDERR, "Usage: php christmas-build-20261210.php <photo folder> <clip folder> <poster folder>\n" );
	exit( 1 );
}
is_dir( $out ) || mkdir( $out, 0775, true );

/* Output key => [source file, crop: null | [top row fraction, aspect w/h]]. */
$photos = array(
	'xmas-hero-friends'     => array( 'IMG_0668.jpeg', array( 0.08, 4 / 3 ) ),
	'xmas-hero-two-cups'    => array( 'IMG_0665.jpeg', array( 0.13, 4 / 3 ) ),
	'xmas-feature-elf'      => array( 'IMG_5133.JPG', array( 0.0, 4 / 3 ) ),
	'xmas-media-santa'      => array( 'IMG_6691.jpeg', null ),
	'xmas-media-server'     => array( 'IMG_0632.jpeg', null ),
	'xmas-gallery-collage'  => array( 'IMG_5131.JPEG', null ),
	'xmas-gallery-trio'     => array( 'IMG_0667.jpeg', null ),
	'xmas-gallery-cup'      => array( 'IMG_0648.jpeg', null ),
	'xmas-gallery-line'     => array( 'IMG_6695.jpeg', null ),
	'xmas-gallery-hat'      => array( 'IMG_6697.jpeg', null ),
	'xmas-gallery-freezer'  => array( 'IMG_0650.jpeg', null ),
	'xmas-gallery-scoop'    => array( 'IMG_5132.JPEG', null ),
	'xmas-gallery-station'  => array( 'IMG_0637.jpeg', null ),
);
$clips  = array(
	'xmas-clip-line'  => array( 'LA Dance XMas.MOV', 'poster-video-1.webp' ),
);

$sums = array();
foreach ( $photos as $key => list( $file, $crop ) ) {
	$path = $src . '/' . $file;
	$img  = @imagecreatefromjpeg( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $img ) {
		fwrite( STDERR, "Cannot read $file\n" );
		exit( 1 );
	}
	$exif = function_exists( 'exif_read_data' ) ? @exif_read_data( $path ) : array(); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	switch ( (int) ( $exif['Orientation'] ?? 1 ) ) {
		case 3:
			$img = imagerotate( $img, 180, 0 );
			break;
		case 6:
			$img = imagerotate( $img, -90, 0 );
			break;
		case 8:
			$img = imagerotate( $img, 90, 0 );
			break;
	}
	if ( $crop ) {
		$w   = imagesx( $img );
		$h   = (int) round( $w / $crop[1] );
		$top = min( (int) round( imagesy( $img ) * $crop[0] ), imagesy( $img ) - $h );
		$img = imagecrop( $img, array( 'x' => 0, 'y' => max( 0, $top ), 'width' => $w, 'height' => $h ) );
	}
	$dest = "$out/$key.webp";
	imagewebp( $img, $dest, 82 );
	$sums[ "$key.webp" ] = hash_file( 'sha256', $dest );
	printf( "%-24s %4dx%-4d %6.1f KB  <- %s\n", $key, imagesx( $img ), imagesy( $img ), filesize( $dest ) / 1024, $file );
}
foreach ( $clips as $key => list( $file, $poster ) ) {
	copy( $clipdir . '/' . $file, "$out/$key.mp4" ) || exit( "Cannot copy $file\n" );
	copy( $posters . '/' . $poster, "$out/$key-poster.webp" ) || exit( "Cannot copy $poster\n" );
	foreach ( array( "$key.mp4", "$key-poster.webp" ) as $f ) {
		$sums[ $f ] = hash_file( 'sha256', "$out/$f" );
	}
	printf( "%-24s %6.1f MB  <- %s\n", $key, filesize( "$out/$key.mp4" ) / 1048576, $file );
}
ksort( $sums );
file_put_contents( "$out/SHA256SUMS", implode( '', array_map( static fn( $f, $h ) => "$h *$f\n", array_keys( $sums ), $sums ) ) );
echo count( $sums ) . " files written to $out\n";
