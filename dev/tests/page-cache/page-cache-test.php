<?php
/** Page cache purge: wp eval-file dev/tests/page-cache/page-cache-test.php (no site data is changed). */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit; }

use CIC\Site\PageCache;

$cic_fail = 0;
$cic_ok   = static function ( string $name, bool $pass ) use ( &$cic_fail ) {
	echo ( $pass ? 'PASS ' : 'FAIL ' ) . $name . "\n";
	$cic_fail += $pass ? 0 : 1;
};
$cic_ok( 'C1 no socket (not SiteGround) = unavailable', PageCache::UNAVAILABLE === PageCache::purge() );

foreach ( array( 'ok' => PageCache::PURGED, 'error' => PageCache::FAILED, 'empty' => PageCache::FAILED ) as $cic_reply => $cic_want ) {
	$cic_port = random_int( 42000, 49000 );
	$cic_file = wp_tempnam( 'cic-cache' );
	$cic_proc = proc_open( array( PHP_BINARY, __DIR__ . '/stand-in.php', (string) $cic_port, $cic_file, $cic_reply ), array(), $cic_pipes );
	$cic_addr = static fn() => "tcp://127.0.0.1:$cic_port";
	add_filter( 'cic_page_cache_socket', $cic_addr );
	try {
		for ( $cic_i = 0; $cic_i < 100 && ! file_exists( "$cic_file.ready" ); $cic_i++ ) { usleep( 50000 ); }
		$cic_ok( "C2 reply '$cic_reply' = $cic_want", $cic_want === PageCache::purge() );
		$cic_req = json_decode( (string) file_get_contents( $cic_file ), true );
		$cic_ok( "C3 request flushes every path of this site ($cic_reply)", 'domain-all' === ( $cic_req['api'] ?? '' ) && 'update' === $cic_req['cmd'] && array( 'flush_cache' => '1', 'id' => 'catericecream.test', 'path' => '/(.*)' ) === $cic_req['params'] );
	} finally {
		remove_filter( 'cic_page_cache_socket', $cic_addr );
		proc_terminate( $cic_proc );
		proc_close( $cic_proc );
		@unlink( $cic_file );
		@unlink( "$cic_file.ready" );
	}
}
$cic_dead = static fn() => 'tcp://127.0.0.1:1';
add_filter( 'cic_page_cache_socket', $cic_dead );
$cic_ok( 'C4 refused connection = failed, no exception', PageCache::FAILED === PageCache::purge() );
remove_filter( 'cic_page_cache_socket', $cic_dead );
echo $cic_fail ? "$cic_fail FAILED\n" : "ALL PASSED\n";
exit( $cic_fail ? 1 : 0 );
